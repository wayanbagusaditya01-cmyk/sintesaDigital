<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherExamFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('email', 'teacher@sintesadigital.test')->firstOrFail());
    }

    public function test_teacher_can_access_their_exam_workspace_and_is_not_given_admin_routes(): void
    {
        $this->get(route('home'))->assertRedirect(route('teacher.exams.dashboard'));
        $this->get(route('teacher.exams.dashboard'))->assertOk()->assertSee('Ujian Matematika Demo');
        $this->get(route('teacher.exams.schedules'))->assertOk()->assertSee('Ujian Matematika Demo');
        $this->get(route('teacher.exams.questions'))->assertOk()->assertSee('Berapakah hasil 7 x 8?');
        $this->get(route('teacher.exams.packages', ['paket' => DB::table('question_packages')->value('id')]))
            ->assertOk()->assertSee('Paket Soal Demo')->assertSee('Berapakah hasil 7 x 8?');
        $this->get(route('teacher.exams.questions.create'))->assertOk();
        $this->get(route('teacher.exams.schedules.create'))->assertOk();
        $this->get(route('teacher.exams.monitoring'))->assertOk()->assertSee('Ujian Matematika Demo');
        $this->get(route('teacher.exams.results'))->assertOk();
        $this->get(route('teacher.exams.access'))->assertOk();
        $this->get(route('modules.exams.schedules'))->assertForbidden();
    }

    public function test_teacher_can_activate_start_and_stop_only_owned_schedule(): void
    {
        $now = now();
        $scheduleId = DB::table('exam_schedules')->insertGetId([
            'created_by' => DB::table('teacher_profiles')->value('id'),
            'subject_id' => DB::table('subjects')->value('id'),
            'academic_year_id' => DB::table('academic_years')->where('status', 'active')->value('id'),
            'semester_id' => DB::table('semesters')->value('id'),
            'title' => 'Jadwal Ujian Guru Test',
            'exam_type' => 'STS',
            'delivery_type' => 'reguler',
            'starts_at' => $now->copy()->addDay(),
            'ends_at' => $now->copy()->addDay()->addHour(),
            'duration_minutes' => 60,
            'visibility_status' => 'active',
            'execution_status' => 'belum_dimulai',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->patch(route('teacher.exams.schedules.visibility', $scheduleId), [
            'visibility_status' => 'nonaktif',
        ])->assertRedirect(route('teacher.exams.schedules'));
        $this->assertDatabaseHas('exam_schedules', ['id' => $scheduleId, 'visibility_status' => 'nonaktif']);

        $this->patch(route('teacher.exams.schedules.visibility', $scheduleId), [
            'visibility_status' => 'active',
        ])->assertRedirect(route('teacher.exams.schedules'));
        $this->post(route('teacher.exams.schedules.start', $scheduleId))
            ->assertRedirect(route('teacher.exams.monitoring'));
        $this->assertDatabaseHas('exam_schedules', ['id' => $scheduleId, 'execution_status' => 'berlangsung']);

        $this->post(route('teacher.exams.schedules.stop', $scheduleId))
            ->assertRedirect(route('teacher.exams.monitoring'));
        $this->assertDatabaseHas('exam_schedules', ['id' => $scheduleId, 'execution_status' => 'dihentikan']);
    }

    public function test_teacher_question_creation_uses_authenticated_profile(): void
    {
        $subjectId = DB::table('questions')->value('subject_id');
        $teacherId = DB::table('teacher_profiles')->value('id');

        $this->post(route('teacher.exams.questions.store'), [
            'subject_id' => $subjectId,
            'created_by' => 999999,
            'question_type' => 'esai',
            'content' => 'Pertanyaan esai dari guru.',
        ])->assertRedirect(route('teacher.exams.questions'));

        $this->assertDatabaseHas('questions', [
            'content' => 'Pertanyaan esai dari guru.',
            'created_by' => $teacherId,
            'subject_id' => $subjectId,
            'question_type' => 'esai',
        ]);
    }

    public function test_teacher_portal_is_unavailable_when_exam_module_is_disabled(): void
    {
        DB::table('school_modules')
            ->whereIn('module_id', DB::table('modules')->where('module_key', 'exams')->select('id'))
            ->update(['is_enabled' => false]);

        $this->get(route('teacher.exams.dashboard'))->assertNotFound();
    }
}
