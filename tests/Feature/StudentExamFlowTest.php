<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentExamFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('email', 'student@sintesadigital.test')->firstOrFail());
    }

    public function test_student_dashboard_history_and_admin_isolation(): void
    {
        $this->get(route('home'))->assertRedirect(route('student.exams.index'));
        $this->get(route('student.exams.index'))->assertOk()->assertSee('Ujian Matematika Demo');
        $this->get(route('student.exams.results'))->assertOk()->assertSee('Ujian Matematika Demo');
        $this->get(route('modules.exams.schedules'))->assertForbidden();
    }

    public function test_student_starts_exam_saves_answers_marks_questions_and_submits(): void
    {
        $scheduleId = $this->createOpenSchedule();
        $response = $this->post(route('student.exams.start', $scheduleId));
        $attemptId = DB::table('exam_attempts')->where('exam_schedule_id', $scheduleId)->value('id');

        $response->assertRedirect(route('student.exams.attempt', $attemptId));
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attemptId,
            'status' => 'in_progress',
            'student_enrollment_id' => DB::table('student_enrollments')
                ->where('student_profile_id', DB::table('student_profiles')->where('student_number', 'DEMO-SIS-001')->value('id'))
                ->where('status', 'active')->value('id'),
        ]);
        $this->assertSame(2, DB::table('exam_attempt_questions')->where('exam_attempt_id', $attemptId)->count());

        $this->get(route('student.exams.attempt', $attemptId))
            ->assertOk()
            ->assertSee('Berapakah hasil 7 x 8?')
            ->assertSee('54')
            ->assertDontSee('is_correct_snapshot');

        $questionId = DB::table('exam_attempt_questions')
            ->where('exam_attempt_id', $attemptId)
            ->where('question_number', 1)
            ->value('id');
        $correctOptionId = DB::table('exam_attempt_options')
            ->where('exam_attempt_question_id', $questionId)
            ->where('is_correct_snapshot', true)
            ->value('id');
        $this->putJson(route('student.exams.answers', [$attemptId, $questionId]), [
            'selected_option_id' => $correctOptionId,
        ])->assertOk()->assertJson(['saved' => true]);
        $this->putJson(route('student.exams.mark', [$attemptId, $questionId]), [
            'marked' => true,
        ])->assertOk()->assertJson(['marked' => true]);
        $this->assertDatabaseHas('exam_answers', [
            'exam_attempt_question_id' => $questionId,
            'selected_option_id' => $correctOptionId,
            'automatic_score' => 50,
        ]);
        $this->assertDatabaseHas('exam_marked_questions', ['exam_attempt_question_id' => $questionId]);

        $this->post(route('student.exams.submit', $attemptId))
            ->assertRedirect(route('student.exams.result', $attemptId));
        $this->assertDatabaseHas('exam_attempts', ['id' => $attemptId, 'status' => 'submitted']);
    }

    public function test_zero_focus_tolerance_blocks_student_and_allows_access_request(): void
    {
        DB::table('school_settings')->updateOrInsert(
            ['setting_key' => 'exam_violation_tolerance'],
            [
                'setting_value' => json_encode(0, JSON_THROW_ON_ERROR),
                'group_name' => 'exams',
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
        $scheduleId = $this->createOpenSchedule();
        $this->post(route('student.exams.start', $scheduleId));
        $attemptId = DB::table('exam_attempts')->where('exam_schedule_id', $scheduleId)->value('id');

        $this->postJson(route('student.exams.focus', $attemptId))
            ->assertStatus(423)
            ->assertJson(['blocked' => true]);
        $this->assertDatabaseHas('exam_attempts', ['id' => $attemptId, 'status' => 'blocked']);

        $this->post(route('student.exams.access.store'), [
            'attempt_id' => $attemptId,
            'reason' => 'Tab tertutup secara tidak sengaja.',
        ])->assertRedirect(route('student.exams.access'));
        $this->assertDatabaseHas('exam_access_requests', [
            'exam_attempt_id' => $attemptId,
            'status' => 'menunggu',
        ]);
    }

    public function test_teacher_stopping_exam_prevents_further_student_answers(): void
    {
        $scheduleId = $this->createOpenSchedule();
        $this->post(route('student.exams.start', $scheduleId));
        $attemptId = DB::table('exam_attempts')->where('exam_schedule_id', $scheduleId)->value('id');
        $questionId = DB::table('exam_attempt_questions')
            ->where('exam_attempt_id', $attemptId)
            ->where('question_number', 1)
            ->value('id');
        $optionId = DB::table('exam_attempt_options')
            ->where('exam_attempt_question_id', $questionId)
            ->value('id');
        DB::table('exam_schedules')->where('id', $scheduleId)->update(['execution_status' => 'dihentikan']);

        $this->putJson(route('student.exams.answers', [$attemptId, $questionId]), [
            'selected_option_id' => $optionId,
        ])->assertStatus(409)->assertJsonFragment(['message' => 'Ujian sedang dihentikan.']);
    }

    private function createOpenSchedule(): int
    {
        $now = now();
        $scheduleId = DB::table('exam_schedules')->insertGetId([
            'created_by' => DB::table('teacher_profiles')->value('id'),
            'subject_id' => DB::table('subjects')->value('id'),
            'academic_year_id' => DB::table('academic_years')->where('status', 'active')->value('id'),
            'semester_id' => DB::table('semesters')->value('id'),
            'title' => 'Jadwal Ujian Siswa Test',
            'exam_type' => 'STS',
            'delivery_type' => 'reguler',
            'starts_at' => $now->copy()->subMinutes(5),
            'ends_at' => $now->copy()->addHour(),
            'duration_minutes' => 60,
            'visibility_status' => 'active',
            'execution_status' => 'belum_dimulai',
            'start_time_mode' => 'jadwal',
            'end_time_mode' => 'jadwal',
            'duration_calculation_mode' => 'siswa',
            'show_scores' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('exam_classes')->insert([
            'exam_schedule_id' => $scheduleId,
            'class_id' => DB::table('student_enrollments')->where('status', 'active')->value('class_id'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            ['Berapakah hasil 7 x 8?', 1, 50],
            ['Jelaskan langkah menghitung luas persegi panjang.', 2, 50],
        ] as [$content, $number, $weight]) {
            $questionId = DB::table('questions')->where('content', $content)->value('id');
            DB::table('exam_question_items')->insert([
                'exam_schedule_id' => $scheduleId,
                'question_id' => $questionId,
                'question_number' => $number,
                'score_weight' => $weight,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $scheduleId;
    }
}
