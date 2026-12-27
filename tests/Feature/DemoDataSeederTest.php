<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_populates_all_modules_and_is_safe_to_run_again(): void
    {
        Storage::fake('public');

        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseHas('school_profile', ['name' => 'SMA Contoh Sintesa']);
        $this->assertDatabaseHas('admission_applications', ['registration_number' => 'DEMO-SPMB-001']);
        $this->assertDatabaseHas('questions', ['content' => 'Berapakah hasil 7 x 8?']);
        $this->assertDatabaseHas('exam_attempts', ['status' => 'submitted', 'final_score' => 82]);
        $this->assertDatabaseHas('student_leave_requests', ['reason' => 'Keperluan keluarga contoh.']);
        $this->assertDatabaseHas('pkl_journal_entries', ['title' => 'Mempelajari alur kerja demo']);
        $this->assertDatabaseHas('academic_teaching_journals', ['competency_summary' => 'Menerapkan konsep operasi bilangan.']);
        $this->assertDatabaseHas('school_modules', ['is_enabled' => true]);
        $this->assertDatabaseHas('file_assets', ['storage_path' => 'demo/berkas-contoh-pendaftaran.pdf']);
        Storage::disk('public')->assertExists('demo/berkas-contoh-pendaftaran.pdf');

        $this->actingAs(User::where('email', 'administrator@sintesadigital.test')->firstOrFail());
        foreach (['core', 'admissions', 'exams', 'internships', 'student-affairs', 'academics'] as $module) {
            $this->get(route('modules.show', $module))->assertOk();
        }
        $this->get(route('modules.records.index', ['exams', 'questions']))
            ->assertOk()
            ->assertSee('Paket Soal')
            ->assertSee('Berapakah hasil 7 x 8?');

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(2, DB::table('questions')->count());
        $this->assertSame(1, DB::table('admission_applications')->where('registration_number', 'DEMO-SPMB-001')->count());
        $this->assertSame(1, DB::table('file_assets')->where('storage_path', 'demo/berkas-contoh-pendaftaran.pdf')->count());
    }

    public function test_exam_subpages_render_with_demo_records(): void
    {
        Storage::fake('public');
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('email', 'administrator@sintesadigital.test')->firstOrFail());

        $scheduleId = DB::table('exam_schedules')->where('title', 'Ujian Matematika Demo')->value('id');
        $cardId = DB::table('exam_cards')->value('id');
        $attemptId = DB::table('exam_attempts')->value('id');

        foreach ([
            route('modules.exams.packages'),
            route('modules.exams.cards'),
            route('modules.exams.schedules'),
            route('modules.exams.schedules.create'),
            route('modules.exams.rooms', ['exam_schedule_id' => $scheduleId]),
            route('modules.exams.supervision'),
            route('modules.exams.access-requests'),
            route('modules.exams.recap'),
            route('modules.exams.recap.detail', $attemptId),
            route('modules.exams.recap.print'),
        ] as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->status(), $url);
        }

        $this->get(route('modules.exams.cards.print', ['ids' => [$cardId], 'schedule_id' => $scheduleId]))
            ->assertOk()
            ->assertSee('DEMO-EXAM-TOKEN');
        $this->get(route('modules.exams.recap.export'))->assertOk();
        $this->get(route('modules.exams.recap', ['exam_schedule_id' => $scheduleId]))
            ->assertOk()
            ->assertSee('Laporan Nilai per Kelas')
            ->assertSee('Nadia Putri');
        $this->get(route('modules.exams.recap.print', ['exam_schedule_id' => $scheduleId]))
            ->assertOk()
            ->assertSee('Rekap Nilai Peserta per Kelas');
        $this->get(route('modules.exams.recap.export', ['exam_schedule_id' => $scheduleId]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_question_import_template_and_safe_bulk_delete(): void
    {
        Storage::fake('public');
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('email', 'administrator@sintesadigital.test')->firstOrFail());

        $this->get(route('modules.exams.questions.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Tipe Soal', 'Soal', 'Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Pilihan E', 'Jawaban Benar', 'Pedoman Penilaian'],
            ['pilihan_ganda', '2 + 2 = ?', '3', '4', '5', '6', '7', 'B', ''],
            ['benar_salah', 'Bumi mengelilingi Matahari.', '', '', '', '', '', 'Benar', ''],
            ['esai', 'Jelaskan singkat.', '', '', '', '', '', '', 'Kejelasan jawaban'],
        ]);
        $temporaryFile = tempnam(sys_get_temp_dir(), 'exam-import-');
        try {
            (new Xlsx($spreadsheet))->save($temporaryFile);
            $spreadsheet->disconnectWorksheets();
            $teacherId = DB::table('teacher_profiles')->value('id');
            $subjectId = DB::table('subjects')->value('id');
            $this->post(route('modules.exams.questions.import'), [
                'created_by' => $teacherId,
                'subject_id' => $subjectId,
                'package_name' => 'Batch Import Demo',
                'import_file' => new UploadedFile(
                    $temporaryFile,
                    'soal-demo.xlsx',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    null,
                    true,
                ),
            ])->assertRedirect(route('modules.records.index', ['exams', 'questions']));
        } finally {
            @unlink($temporaryFile);
        }

        $this->assertDatabaseHas('questions', ['content' => '2 + 2 = ?', 'question_type' => 'pilihan_ganda']);
        $this->assertDatabaseHas('questions', ['content' => 'Bumi mengelilingi Matahari.', 'question_type' => 'benar_salah']);
        $this->assertDatabaseHas('questions', ['content' => 'Jelaskan singkat.', 'grading_guide' => 'Kejelasan jawaban']);
        $this->assertDatabaseHas('question_packages', [
            'teacher_profile_id' => $teacherId,
            'subject_id' => $subjectId,
            'normalized_name' => 'batch import demo',
        ]);
        $multipleChoiceId = DB::table('questions')->where('content', '2 + 2 = ?')->value('id');
        $this->assertSame(5, DB::table('answer_options')->where('question_id', $multipleChoiceId)->count());
        $this->assertSame('4', DB::table('answer_options')->where('question_id', $multipleChoiceId)->where('is_correct', true)->value('content'));

        $protectedQuestionId = DB::table('questions')->where('content', 'Berapakah hasil 7 x 8?')->value('id');
        $this->post(route('modules.exams.questions.bulk-destroy'), [
            'ids' => [$multipleChoiceId, $protectedQuestionId],
        ])->assertRedirect(route('modules.records.index', ['exams', 'questions']));

        $this->assertDatabaseMissing('questions', ['id' => $multipleChoiceId]);
        $this->assertDatabaseHas('questions', ['id' => $protectedQuestionId]);
        $this->get(route('modules.records.create', ['exams', 'questions']))->assertOk()->assertSee('Pilihan jawaban');
    }

    public function test_schedule_creation_room_placement_and_essay_grading_are_persisted(): void
    {
        Storage::fake('public');
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('email', 'administrator@sintesadigital.test')->firstOrFail());

        $scheduleId = DB::table('exam_schedules')->where('title', 'Ujian Matematika Demo')->value('id');
        $questionIds = DB::table('questions')->whereIn('content', [
            'Berapakah hasil 7 x 8?',
            'Jelaskan langkah menghitung luas persegi panjang.',
        ])->pluck('id')->all();
        $this->put(route('settings.exams.update'), [
            'exam_start_mode' => 'manual',
            'exam_end_mode' => 'manual',
            'exam_countdown_mode' => 'siswa',
            'exam_violation_tolerance' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $scheduleData = [
            'created_by' => DB::table('teacher_profiles')->value('id'),
            'subject_id' => DB::table('subjects')->value('id'),
            'academic_year_id' => DB::table('academic_years')->value('id'),
            'semester_id' => DB::table('semesters')->value('id'),
            'question_package_id' => DB::table('question_packages')->value('id'),
            'package_mode' => 'seluruh',
            'title' => 'Ujian Jadwal Test',
            'exam_type' => 'SAS',
            'delivery_type' => 'reguler',
            'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(3)->addHour()->format('Y-m-d H:i:s'),
            'duration_minutes' => 60,
            'late_tolerance_minutes' => 5,
            'class_ids' => [DB::table('classes')->value('id')],
            'question_ids' => $questionIds,
            'weights' => [$questionIds[0] => 50, $questionIds[1] => 50],
            'show_scores' => 1,
        ];
        $this->from(route('modules.exams.schedules.create'))
            ->post(route('modules.exams.schedules.store'), [...$scheduleData, 'weights' => [$questionIds[0] => 40, $questionIds[1] => 40]])
            ->assertRedirect(route('modules.exams.schedules.create'))
            ->assertSessionHasErrors('weights');
        $this->post(route('modules.exams.schedules.store'), $scheduleData)
            ->assertRedirect(route('modules.exams.schedules'));

        $createdScheduleId = DB::table('exam_schedules')->where('title', 'Ujian Jadwal Test')->value('id');
        $this->assertNotNull($createdScheduleId);
        $this->assertDatabaseHas('exam_schedules', ['id' => $createdScheduleId, 'visibility_status' => 'nonaktif']);
        $this->assertDatabaseHas('exam_schedules', ['id' => $createdScheduleId, 'duration_minutes' => 60]);
        $this->assertDatabaseHas('exam_schedules', [
            'id' => $createdScheduleId,
            'start_time_mode' => 'manual',
            'end_time_mode' => 'manual',
            'duration_calculation_mode' => 'siswa',
        ]);
        $this->assertDatabaseCount('exam_classes', 2);
        $this->assertDatabaseCount('exam_question_items', 4);
        $this->assertDatabaseHas('exam_question_items', ['exam_schedule_id' => $createdScheduleId, 'score_weight' => 50]);

        $enrollmentId = DB::table('student_enrollments')->value('id');
        $roomId = DB::table('rooms')->value('id');
        $this->put(route('modules.exams.rooms.save'), [
            'exam_schedule_id' => $createdScheduleId,
            'room_ids' => [$roomId],
            'assignments' => [$enrollmentId => $roomId],
        ])->assertRedirect(route('modules.exams.rooms', ['exam_schedule_id' => $createdScheduleId]));
        $this->assertDatabaseHas('exam_room_students', [
            'exam_schedule_id' => $createdScheduleId,
            'student_enrollment_id' => $enrollmentId,
        ]);

        $essayAttemptQuestionId = DB::table('exam_attempt_questions')
            ->where('question_type_snapshot', 'esai')
            ->value('id');
        $this->patch(route('modules.exams.answers.grade', $essayAttemptQuestionId), [
            'manual_score' => 35,
            'teacher_feedback' => 'Uraian sudah jelas.',
        ])->assertRedirect(route('modules.exams.recap.detail', DB::table('exam_attempt_questions')
            ->where('id', $essayAttemptQuestionId)
            ->value('exam_attempt_id')));
        $this->assertDatabaseHas('exam_answers', [
            'exam_attempt_question_id' => $essayAttemptQuestionId,
            'manual_score' => 35,
            'teacher_feedback' => 'Uraian sudah jelas.',
        ]);
        $this->assertDatabaseHas('exam_attempts', ['id' => DB::table('exam_attempt_questions')
            ->where('id', $essayAttemptQuestionId)
            ->value('exam_attempt_id'), 'final_score' => 85]);

        $this->patch(route('modules.exams.schedules.status', $createdScheduleId), [
            'visibility_status' => 'active',
        ])->assertRedirect(route('modules.exams.schedules'));
        $this->assertDatabaseHas('exam_schedules', ['id' => $createdScheduleId, 'visibility_status' => 'active']);
        $this->assertNotNull($scheduleId);
    }

    public function test_makeup_schedule_inherits_parent_exam_details_and_questions(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('email', 'administrator@sintesadigital.test')->firstOrFail());

        $parentId = DB::table('exam_schedules')->where('title', 'Ujian Matematika Demo')->value('id');
        $candidateId = DB::table('student_enrollments')->value('id');
        $this->post(route('modules.exams.schedules.store'), [
            'delivery_type' => 'susulan',
            'makeup_of_schedule_id' => $parentId,
            'starts_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(5)->addMinutes(90)->format('Y-m-d H:i:s'),
            'candidate_enrollment_ids' => [$candidateId],
        ])->assertRedirect(route('modules.exams.schedules'));

        $makeupId = DB::table('exam_schedules')
            ->where('makeup_of_schedule_id', $parentId)
            ->orderByDesc('id')
            ->value('id');
        $this->assertNotNull($makeupId);
        $this->assertDatabaseHas('exam_schedules', [
            'id' => $makeupId,
            'title' => 'Ujian Matematika Demo',
            'subject_id' => DB::table('exam_schedules')->where('id', $parentId)->value('subject_id'),
            'duration_minutes' => 90,
            'delivery_type' => 'susulan',
        ]);
        $this->assertSame(
            DB::table('exam_question_items')->where('exam_schedule_id', $parentId)->orderBy('question_number')->pluck('question_id')->all(),
            DB::table('exam_question_items')->where('exam_schedule_id', $makeupId)->orderBy('question_number')->pluck('question_id')->all(),
        );
        $this->assertDatabaseHas('exam_classes', [
            'exam_schedule_id' => $makeupId,
            'class_id' => DB::table('exam_classes')->where('exam_schedule_id', $parentId)->value('class_id'),
        ]);
        $this->assertDatabaseHas('makeup_exam_candidates', [
            'parent_exam_schedule_id' => $parentId,
            'makeup_exam_schedule_id' => $makeupId,
            'student_enrollment_id' => $candidateId,
        ]);
    }
}
