<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InternshipUserFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-03-16 08:00:00'));
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DemoDataSeeder::class);
    }

    public function test_student_can_use_pkl_portal_and_manage_own_journals(): void
    {
        $this->actingAs(User::where('email', 'student@sintesadigital.test')->firstOrFail());
        $this->get(route('student.pkl.dashboard'))->assertOk()->assertSee('Mitra Teknologi Demo');
        $this->get(route('student.pkl.placement'))->assertOk()->assertSee('Periode PKL Demo');
        $this->get(route('student.pkl.attendance'))->assertOk()->assertSee('Riwayat presensi');
        $this->get(route('student.pkl.journals'))->assertOk()->assertSee('Mempelajari alur kerja demo');
        $this->get(route('student.pkl.grades'))->assertOk()->assertSee('88.00');

        $placementId = DB::table('pkl_placements')->value('id');
        $this->post(route('student.pkl.journals.store'), [
            'activity_date' => today()->toDateString(),
            'title' => 'Catatan harian saya',
            'activity' => 'Mempelajari proses kerja dan membuat catatan.',
            'action' => 'draft',
        ])->assertRedirect(route('student.pkl.journals'));
        $journalId = DB::table('pkl_journal_entries')->where('title', 'Catatan harian saya')->value('id');
        $this->assertDatabaseHas('pkl_journal_entries', [
            'id' => $journalId,
            'pkl_placement_id' => $placementId,
            'status' => 'draft',
        ]);
        $this->put(route('student.pkl.journals.update', $journalId), [
            'activity_date' => today()->toDateString(),
            'title' => 'Catatan terkirim',
            'activity' => 'Sudah selesai dan dikirim.',
            'action' => 'submit',
        ])->assertRedirect(route('student.pkl.journals'));
        $this->assertDatabaseHas('pkl_journal_entries', ['id' => $journalId, 'status' => 'submitted']);
        $this->get(route('modules.internships.index', 'journals'))->assertForbidden();
    }

    public function test_student_can_submit_cover_letter_request_and_open_cv_template(): void
    {
        $this->actingAs(User::where('email', 'student@sintesadigital.test')->firstOrFail());

        $this->get(route('student.pkl.cover-letter'))
            ->assertOk()
            ->assertSee('Surat Pengantar PKL')
            ->assertSee('Nama lengkap siswa');
        $this->get(route('student.pkl.cv-template'))
            ->assertOk()
            ->assertSee('Template CV');

        $this->post(route('student.pkl.cover-letter.store'), [
            'full_name' => 'Nadia Putri',
            'student_number' => 'DEMO-SIS-001',
            'class_name' => 'XI RPL 1',
            'major_name' => 'Rekayasa Perangkat Lunak',
            'company_name' => 'PT Contoh Teknologi',
            'company_address' => 'Jl. Contoh No. 20, Kota Contoh',
            'company_leader_name' => 'Sinta Teknologi',
            'industry_mentor_name' => 'Rudi Pembimbing',
            'starts_on' => '2026-04-01',
            'ends_on' => '2026-06-30',
            'principal_name' => 'Budi Santoso',
            'school_mentor_name' => 'Ayu Pratama',
            'letter_number' => '421/PKL/001',
            'letter_date' => '2026-03-16',
            'purpose' => 'Permohonan Praktik Kerja Lapangan',
            'company_phone' => '0215550102',
            'company_email' => 'hr@contoh.test',
            'work_position' => 'Pengembangan perangkat lunak',
            'student_count' => 1,
            'additional_notes' => 'Mohon konfirmasi kesediaan menerima siswa PKL.',
        ])->assertRedirect(route('student.pkl.cover-letter'));

        $this->assertDatabaseHas('pkl_cover_letter_requests', [
            'student_number' => 'DEMO-SIS-001',
            'company_name' => 'PT Contoh Teknologi',
            'status' => 'submitted',
        ]);
    }

    public function test_student_can_view_and_download_all_cv_templates(): void
    {
        $this->actingAs(User::where('email', 'student@sintesadigital.test')->firstOrFail());

        $response = $this->get(route('student.pkl.cv-template'));
        $response->assertOk()->assertSee('Navy Sidebar')->assertSee('Bold Header')->assertSee('Unduh .docx');

        foreach (['navy-sidebar', 'teal-modern', 'monochrome', 'executive-serif', 'coral-creative', 'blue-ats', 'academic-grid', 'forest-profile', 'bold-header'] as $template) {
            $this->get(route('student.pkl.cv-template.download', $template))
                ->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        }
    }

    public function test_student_gps_check_in_and_check_out_enforce_location_radius(): void
    {
        $this->actingAs(User::where('email', 'student@sintesadigital.test')->firstOrFail());
        $placementId = DB::table('pkl_placements')->value('id');
        DB::table('pkl_attendance_records')->where('pkl_placement_id', $placementId)->whereDate('attendance_date', today())->delete();
        $location = [
            'latitude' => -6.2,
            'longitude' => 106.816666,
            'accuracy' => 10,
        ];
        $this->post(route('student.pkl.attendance.check-in'), $location)
            ->assertRedirect(route('student.pkl.attendance'));
        $this->assertDatabaseHas('pkl_attendance_records', [
            'pkl_placement_id' => $placementId,
            'status' => 'present',
            'check_in_distance_meters' => 0,
        ]);

        $this->travelTo(Carbon::parse('2026-03-16 16:00:00'));
        $this->post(route('student.pkl.attendance.check-out'), $location)
            ->assertRedirect(route('student.pkl.attendance'));
        $this->assertDatabaseHas('pkl_attendance_records', [
            'pkl_placement_id' => $placementId,
            'time_out' => '16:00:00',
        ]);
    }

    public function test_student_can_attach_photo_evidence_to_leave_request(): void
    {
        $this->actingAs(User::where('email', 'student@sintesadigital.test')->firstOrFail());
        $photo = UploadedFile::fake()->image('izin.png');
        $this->post(route('student.pkl.attendance.leave'), [
            'attendance_date' => '2026-03-13',
            'notes' => 'Sakit dan beristirahat di rumah.',
            'leave_photo' => $photo,
        ])->assertRedirect(route('student.pkl.attendance'));

        $record = DB::table('pkl_attendance_records')
            ->where('status', 'leave')
            ->whereDate('attendance_date', '2026-03-13')
            ->first();
        $this->assertNotNull($record);
        $this->assertNotNull($record->photo_file_asset_id);
        $asset = DB::table('file_assets')->where('id', $record->photo_file_asset_id)->first();
        $this->assertSame('local', $asset->disk);
        Storage::disk('local')->assertExists($asset->storage_path);

        $this->actingAs(User::where('email', 'student@sintesadigital.test')->firstOrFail())
            ->get(route('student.pkl.attendance.evidence', $record->id))
            ->assertOk()
            ->assertDownload('izin.png');
        $this->actingAs(User::where('email', 'industry-mentor@sintesadigital.test')->firstOrFail())
            ->get(route('mentor.pkl.attendance'))
            ->assertOk()
            ->assertSee('Unduh bukti izin');
        $this->get(route('mentor.pkl.attendance.evidence', $record->id))
            ->assertOk()
            ->assertDownload('izin.png');
    }

    public function test_industry_mentor_can_review_assigned_work_and_manage_schedule(): void
    {
        $this->actingAs(User::where('email', 'industry-mentor@sintesadigital.test')->firstOrFail());
        $this->get(route('home'))->assertRedirect(route('mentor.pkl.dashboard'));
        $this->get(route('mentor.pkl.dashboard'))->assertOk()->assertSee('Ruang Pembimbing PKL');
        $this->get(route('mentor.pkl.students'))->assertOk()->assertSee('DEMO-SIS-001');
        $this->get(route('mentor.pkl.attendance'))->assertOk();
        $this->get(route('mentor.pkl.journals'))->assertOk()->assertSee('Mempelajari alur kerja demo');
        $this->get(route('mentor.pkl.grades'))->assertOk();
        $this->get(route('mentor.pkl.schedule'))->assertOk()->assertSee('Mitra Teknologi Demo');

        $journalId = DB::table('pkl_journal_entries')->value('id');
        $this->put(route('mentor.pkl.journals.review', $journalId), [
            'decision' => 'revision',
            'notes' => 'Tambahkan hasil pekerjaan secara lebih rinci.',
        ])->assertRedirect(route('mentor.pkl.journals'));
        $this->assertDatabaseHas('pkl_journal_entries', ['id' => $journalId, 'status' => 'revision']);
        $placementId = DB::table('pkl_placements')->value('id');
        $scores = [
            'kemandirian' => 91,
            'gotong_royong' => 91,
            'kejujuran' => 91,
            'kedisiplinan' => 91,
            'komunikasi' => 91,
            'k3lh' => 91,
            'kewirausahaan' => 91,
        ];
        $this->post(route('mentor.pkl.grades.save'), [
            'pkl_placement_id' => $placementId,
            'scores' => $scores,
            'feedback' => 'Kemajuan sangat baik.',
            'action' => 'publish',
        ])->assertRedirect(route('mentor.pkl.grades'));
        $this->assertDatabaseHas('pkl_grades', [
            'pkl_placement_id' => $placementId,
            'pkl_mentor_id' => DB::table('pkl_mentors')->where('user_id', auth()->id())->value('id'),
            'score' => 91,
            'scores' => json_encode($scores),
            'status' => 'published',
        ]);

        $student = User::where('email', 'student@sintesadigital.test')->firstOrFail();
        $this->assertSame(2, DB::table('notifications')->where('user_id', $student->id)->where('type', 'pkl')->count());
        $this->actingAs($student)
            ->get(route('student.pkl.notifications'))
            ->assertOk()
            ->assertSee('Jurnal PKL perlu revisi')
            ->assertSee('Nilai PKL diterbitkan');
        $notificationId = DB::table('notifications')->where('user_id', $student->id)->where('type', 'pkl')->value('id');
        $this->patch(route('student.pkl.notifications.read', $notificationId))
            ->assertRedirect(route('student.pkl.journals'));
        $this->assertDatabaseHas('notifications', ['id' => $notificationId]);
        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_school_mentor_assesses_two_examiners_and_rejects_incomplete_rubric(): void
    {
        $teacher = User::where('email', 'teacher@sintesadigital.test')->firstOrFail();
        $this->actingAs($teacher);
        $placementId = DB::table('pkl_placements')->value('id');
        $this->get(route('mentor.pkl.grades', ['placement' => $placementId]))
            ->assertOk()
            ->assertSee('Penguji I')
            ->assertSee('Siswa binaan');
        $scores = [
            'kerapian' => [80, 100],
            'isi_laporan' => [80, 100],
            'kelengkapan' => [80, 100],
            'teknik_penulisan' => [80, 100],
            'project' => [80, 100],
            'absensi' => [80, 100],
        ];

        $this->post(route('mentor.pkl.grades.save'), [
            'pkl_placement_id' => $placementId,
            'scores' => [...$scores, 'absensi' => [80]],
            'action' => 'publish',
        ])->assertSessionHasErrors('scores.absensi');
        $this->assertDatabaseMissing('pkl_grades', [
            'pkl_placement_id' => $placementId,
            'pkl_mentor_id' => DB::table('pkl_mentors')->where('teacher_profile_id', DB::table('teacher_profiles')->value('id'))->value('id'),
        ]);

        $this->post(route('mentor.pkl.grades.save'), [
            'pkl_placement_id' => $placementId,
            'scores' => $scores,
            'action' => 'publish',
        ])->assertRedirect(route('mentor.pkl.grades'));
        $this->assertDatabaseHas('pkl_grades', [
            'pkl_placement_id' => $placementId,
            'pkl_mentor_id' => DB::table('pkl_mentors')->where('teacher_profile_id', DB::table('teacher_profiles')->value('id'))->value('id'),
            'score' => 90,
            'status' => 'published',
        ]);
    }

    public function test_complete_published_rubrics_allow_student_and_mentor_to_download_word_form(): void
    {
        $placementId = DB::table('pkl_placements')->value('id');
        $industryScores = [
            'kemandirian' => 90,
            'gotong_royong' => 90,
            'kejujuran' => 90,
            'kedisiplinan' => 90,
            'komunikasi' => 90,
            'k3lh' => 90,
            'kewirausahaan' => 90,
        ];
        $schoolScores = [
            'kerapian' => [80, 100],
            'isi_laporan' => [80, 100],
            'kelengkapan' => [80, 100],
            'teknik_penulisan' => [80, 100],
            'project' => [80, 100],
            'absensi' => [80, 100],
        ];

        $this->actingAs(User::where('email', 'industry-mentor@sintesadigital.test')->firstOrFail())
            ->post(route('mentor.pkl.grades.save'), [
                'pkl_placement_id' => $placementId,
                'scores' => $industryScores,
                'action' => 'publish',
            ])->assertRedirect();
        $this->actingAs(User::where('email', 'teacher@sintesadigital.test')->firstOrFail())
            ->post(route('mentor.pkl.grades.save'), [
                'pkl_placement_id' => $placementId,
                'scores' => $schoolScores,
                'action' => 'publish',
            ])->assertRedirect();

        $student = User::where('email', 'student@sintesadigital.test')->firstOrFail();
        $this->actingAs($student)
            ->get(route('student.pkl.grades'))
            ->assertOk()
            ->assertSee('Formulir penilaian lengkap');
        $this->get(route('student.pkl.grades.form'))
            ->assertOk()
            ->assertDownload('Form-Penilaian-PKL-demo-sis-001-nadia-putri.docx');

        $this->actingAs(User::where('email', 'industry-mentor@sintesadigital.test')->firstOrFail())
            ->get(route('mentor.pkl.grades.export', $placementId))
            ->assertOk()
            ->assertDownload('Form-Penilaian-PKL-demo-sis-001-nadia-putri.docx');
    }

    public function test_coordinator_can_create_an_industry_mentor_login(): void
    {
        $this->actingAs(User::where('email', 'pkl-coordinator@sintesadigital.test')->firstOrFail());
        $placeId = DB::table('pkl_places')->value('id');
        $this->post(route('modules.internships.store', 'mentors'), [
            'mentor_type' => 'industry',
            'create_account' => 1,
            'account_name' => 'Pembimbing Baru',
            'account_email' => 'pembimbing.baru@sintesadigital.test',
            'account_password' => 'LocalMentor-Password-2026',
            'account_password_confirmation' => 'LocalMentor-Password-2026',
            'pkl_place_id' => $placeId,
            'employee_number' => 'MITRA-NEW-001',
            'position' => 'Pembimbing Industri',
            'phone' => '081234567890',
            'is_active' => 1,
        ])->assertRedirect(route('modules.internships.index', 'mentors'));
        $user = User::where('email', 'pembimbing.baru@sintesadigital.test')->firstOrFail();
        $this->assertDatabaseHas('pkl_mentors', ['user_id' => $user->id, 'mentor_type' => 'industry', 'pkl_place_id' => $placeId]);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role_id' => DB::table('roles')->where('name', 'PklMentor')->value('id'),
        ]);

        $this->actingAs($user)->get(route('mentor.pkl.dashboard'))->assertOk();
    }
}
