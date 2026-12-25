<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAffairsPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DemoDataSeeder::class);
    }

    public function test_student_can_open_all_student_affairs_pages_and_submit_leave(): void
    {
        $student = User::query()->where('email', 'student@sintesadigital.test')->firstOrFail();
        $this->actingAs($student);

        foreach ([
            'student.affairs.dashboard',
            'student.affairs.attendance',
            'student.affairs.schedule',
            'student.affairs.leaves',
            'student.affairs.assignments',
            'student.affairs.guidance',
            'student.affairs.announcements',
            'student.affairs.activities',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        $profileId = DB::table('student_profiles')->where('person_id', $student->person_id)->value('id');
        $this->post(route('student.affairs.leaves.store'), [
            'leave_type' => 'permission',
            'starts_on' => today()->addDays(3)->toDateString(),
            'ends_on' => today()->addDays(4)->toDateString(),
            'reason' => 'Keperluan keluarga.',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_leave_requests', [
            'student_profile_id' => $profileId,
            'leave_type' => 'permission',
            'status' => 'pending',
        ]);
    }

    public function test_teacher_and_counselor_can_open_their_student_affairs_workspaces(): void
    {
        $teacher = User::query()->where('email', 'teacher@sintesadigital.test')->firstOrFail();
        $this->actingAs($teacher);
        foreach ([
            'teacher.affairs.dashboard',
            'teacher.affairs.attendance',
            'teacher.affairs.journals',
            'teacher.affairs.assignments',
            'teacher.affairs.violations',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->actingAs(User::query()->where('email', 'counselor@sintesadigital.test')->firstOrFail());
        $this->get(route('home'))->assertRedirect(route('counselor.affairs.dashboard'));
        foreach ([
            'counselor.affairs.dashboard',
            'counselor.affairs.leaves',
            'counselor.affairs.violations',
            'counselor.affairs.counseling',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_students_cannot_access_teacher_workflows(): void
    {
        $this->actingAs(User::query()->where('email', 'student@sintesadigital.test')->firstOrFail())
            ->get(route('teacher.affairs.dashboard'))
            ->assertForbidden();
    }

    public function test_student_attendance_requires_photo_and_records_check_in_and_check_out(): void
    {
        $student = User::query()->where('email', 'student@sintesadigital.test')->firstOrFail();
        $profileId = DB::table('student_profiles')->where('person_id', $student->person_id)->value('id');
        DB::table('student_attendance_records')->where('student_profile_id', $profileId)
            ->whereDate('recorded_on', today())->delete();
        $this->actingAs($student);

        $this->post(route('student.affairs.attendance.check-in'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHasErrors(['photo']);

        $this->post(route('student.affairs.attendance.check-in'), [
            'latitude' => 0,
            'longitude' => 0,
            'photo' => UploadedFile::fake()->image('presensi.jpg'),
        ])->assertRedirect();
        $this->assertTrue(DB::table('student_attendance_records')
            ->where('student_profile_id', $profileId)->whereDate('recorded_on', today())->exists());
        $this->assertDatabaseHas('file_assets', ['uploaded_by' => $student->id]);

        $this->post(route('student.affairs.attendance.check-out'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertRedirect();
        $this->assertNotNull(DB::table('student_attendance_records')
            ->where('student_profile_id', $profileId)
            ->whereDate('recorded_on', today())->value('check_out_at'));
    }

    public function test_student_can_submit_assignment_request_counseling_and_read_announcements(): void
    {
        $student = User::query()->where('email', 'student@sintesadigital.test')->firstOrFail();
        $profileId = DB::table('student_profiles')->where('person_id', $student->person_id)->value('id');
        $this->actingAs($student);

        $assignmentId = DB::table('student_assignments')->where('title', 'Latihan Matematika Demo')->value('id');
        $this->post(route('student.affairs.assignments.submit', $assignmentId), [
            'student_notes' => 'Tugas sudah dikerjakan.',
        ])->assertRedirect();
        $this->assertDatabaseHas('student_assignment_submissions', [
            'student_assignment_id' => $assignmentId,
            'student_profile_id' => $profileId,
            'student_notes' => 'Tugas sudah dikerjakan.',
        ]);

        $counselor = User::query()->where('email', 'counselor@sintesadigital.test')->firstOrFail();
        $teacherProfileId = DB::table('teacher_profiles')->where('person_id', $counselor->person_id)->value('id');
        $this->post(route('student.affairs.guidance.request'), [
            'counselor_user_id' => $counselor->id,
            'counselor_teacher_profile_id' => $teacherProfileId,
            'scheduled_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'service_type' => 'personal',
            'discussion_topic' => 'Permohonan konsultasi siswa.',
        ])->assertRedirect();
        $this->assertDatabaseHas('counseling_sessions', [
            'student_profile_id' => $profileId,
            'counselor_user_id' => $counselor->id,
            'is_confidential' => true,
        ]);

        $announcementId = DB::table('announcements')->where('title', 'Pengumuman Demo Sekolah')->value('id');
        $this->post(route('student.affairs.announcements.read', $announcementId))->assertRedirect();
        $this->assertDatabaseHas('announcement_reads', [
            'announcement_id' => $announcementId,
            'user_id' => $student->id,
        ]);
    }

    public function test_teacher_can_write_journal_and_report_a_class_violation(): void
    {
        $teacher = User::query()->where('email', 'teacher@sintesadigital.test')->firstOrFail();
        $teacherProfileId = DB::table('teacher_profiles')->where('person_id', $teacher->person_id)->value('id');
        $studentProfileId = DB::table('student_profiles')->where('student_number', 'DEMO-SIS-001')->value('id');
        $scheduleId = DB::table('academic_schedules')->where('teacher_profile_id', $teacherProfileId)->value('id');
        $typeId = DB::table('violation_types')->where('name', 'Keterlambatan Demo')->value('id');
        $this->actingAs($teacher);

        $this->post(route('teacher.affairs.journals.store'), [
            'academic_schedule_id' => $scheduleId,
            'journal_date' => today()->toDateString(),
            'meeting_number' => 3,
            'competency_summary' => 'Materi pengujian.',
            'notes' => 'Catatan jurnal pengujian.',
        ])->assertRedirect();
        $this->assertDatabaseHas('academic_teaching_journals', [
            'teacher_profile_id' => $teacherProfileId,
            'academic_schedule_id' => $scheduleId,
            'competency_summary' => 'Materi pengujian.',
        ]);

        $this->post(route('teacher.affairs.violations.store'), [
            'student_profile_id' => $studentProfileId,
            'violation_type_id' => $typeId,
            'occurred_on' => today()->toDateString(),
            'description' => 'Catatan untuk pengujian alur pelaporan.',
        ])->assertRedirect();
        $this->assertDatabaseHas('student_violations', [
            'student_profile_id' => $studentProfileId,
            'reported_by_user_id' => $teacher->id,
            'description' => 'Catatan untuk pengujian alur pelaporan.',
        ]);
    }

    public function test_counselor_can_review_leave_and_update_confidential_session(): void
    {
        $counselor = User::query()->where('email', 'counselor@sintesadigital.test')->firstOrFail();
        $leaveId = DB::table('student_leave_requests')->where('status', 'pending')->value('id');
        $sessionId = DB::table('counseling_sessions')->where('counselor_user_id', $counselor->id)->value('id');
        $this->actingAs($counselor);

        $this->put(route('counselor.affairs.leaves.review', $leaveId), [
            'status' => 'approved',
            'review_notes' => 'Permohonan disetujui.',
        ])->assertRedirect();
        $this->assertDatabaseHas('student_leave_requests', [
            'id' => $leaveId,
            'status' => 'approved',
            'reviewed_by_user_id' => $counselor->id,
        ]);

        $this->put(route('counselor.affairs.counseling.update', $sessionId), [
            'status' => 'in_progress',
            'counseling_result' => 'Catatan rahasia untuk pengujian.',
        ])->assertRedirect();
        $this->assertDatabaseHas('counseling_sessions', [
            'id' => $sessionId,
            'status' => 'in_progress',
            'counseling_result' => 'Catatan rahasia untuk pengujian.',
        ]);
    }
}
