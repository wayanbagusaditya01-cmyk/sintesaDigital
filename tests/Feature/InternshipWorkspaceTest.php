<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternshipWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('email', 'administrator@sintesadigital.test')->firstOrFail());
    }

    public function test_all_internship_pages_and_existing_placement_editor_render(): void
    {
        foreach (['periods', 'places', 'mentors', 'placements', 'attendance', 'journals', 'grades'] as $page) {
            $this->get(route('modules.internships.index', $page))->assertOk();
        }

        $placementId = DB::table('pkl_placements')->value('id');
        $this->get(route('modules.internships.edit', ['placements', $placementId]))
            ->assertOk()
            ->assertSee('DEMO-SIS-001')
            ->assertSee('Periode PKL Demo');
        $this->get(route('modules.internships.index', 'grades'))
            ->assertOk()
            ->assertSee('88,00')
            ->assertSee('Terbit');
    }

    public function test_period_place_journal_and_grade_actions_persist(): void
    {
        $this->post(route('modules.internships.store', 'periods'), [
            'name' => 'Periode PKL Pengujian',
            'starts_on' => now()->addMonths(3)->toDateString(),
            'ends_on' => now()->addMonths(6)->toDateString(),
            'status' => 'active',
        ])->assertRedirect(route('modules.internships.index', 'periods'));
        $this->assertDatabaseHas('pkl_periods', ['name' => 'Periode PKL Pengujian', 'status' => 'active']);

        $this->post(route('modules.internships.store', 'places'), [
            'name' => 'Mitra PKL Pengujian',
            'attendance_radius_meters' => 250,
            'work_days' => [1, 2, 5],
            'is_active' => 1,
        ])->assertRedirect(route('modules.internships.index', 'places'));
        $this->assertDatabaseHas('pkl_places', [
            'name' => 'Mitra PKL Pengujian',
            'attendance_radius_meters' => 250,
            'work_days' => '[1,2,5]',
            'is_active' => true,
        ]);

        $journalId = DB::table('pkl_journal_entries')->value('id');
        $this->put(route('modules.internships.journals.review', $journalId), [
            'status' => 'approved',
            'mentor_note' => 'Kegiatan sudah sesuai.',
        ])->assertRedirect();
        $this->assertDatabaseHas('pkl_journal_entries', ['id' => $journalId, 'status' => 'approved']);
        $this->assertDatabaseHas('pkl_journal_reviews', [
            'pkl_journal_entry_id' => $journalId,
            'status' => 'approved',
            'notes' => 'Kegiatan sudah sesuai.',
        ]);

        $placementId = DB::table('pkl_placements')->value('id');
        $this->put(route('modules.internships.grades.save', $placementId), [
            'score' => 92.5,
            'feedback' => 'Perkembangan sangat baik.',
            'status' => 'published',
        ])->assertRedirect();
        $this->assertDatabaseHas('pkl_grades', [
            'pkl_placement_id' => $placementId,
            'pkl_mentor_id' => null,
            'score' => 92.5,
            'status' => 'published',
        ]);
    }

    public function test_pkl_coordinator_can_use_operational_workspace(): void
    {
        $coordinator = User::where('email', 'pkl-coordinator@sintesadigital.test')->firstOrFail();
        $this->actingAs($coordinator);

        $this->get(route('home'))->assertRedirect(route('modules.internships.home'));
        $this->get(route('modules.internships.home'))
            ->assertOk()
            ->assertSee('Ringkasan operasional penempatan')
            ->assertSee(route('modules.internships.index', 'placements'));
        $this->get(route('modules.internships.index', 'placements'))
            ->assertOk()
            ->assertSee('Penempatan Siswa');
        $this->get(route('modules.internships.create', 'places'))->assertOk();
        $this->post(route('modules.internships.store', 'places'), [
            'name' => 'Mitra Koordinator',
            'attendance_radius_meters' => 300,
            'is_active' => 1,
        ])->assertRedirect(route('modules.internships.index', 'places'));
        $this->assertDatabaseHas('pkl_places', ['name' => 'Mitra Koordinator']);
    }

    public function test_pkl_coordinator_access_requires_enabled_module_but_admin_can_still_manage_it(): void
    {
        $moduleId = DB::table('modules')->where('module_key', 'internships')->value('id');
        DB::table('school_modules')->where('module_id', $moduleId)->update(['is_enabled' => false]);

        $coordinator = User::where('email', 'pkl-coordinator@sintesadigital.test')->firstOrFail();
        $this->actingAs($coordinator)
            ->get(route('modules.internships.index', 'placements'))
            ->assertForbidden();

        $administrator = User::where('email', 'administrator@sintesadigital.test')->firstOrFail();
        $this->actingAs($administrator)
            ->get(route('modules.internships.index', 'placements'))
            ->assertOk();
    }

    public function test_non_coordinator_cannot_open_pkl_management_workspace(): void
    {
        $student = User::where('email', 'student@sintesadigital.test')->firstOrFail();

        $this->actingAs($student)
            ->get(route('modules.internships.index', 'placements'))
            ->assertForbidden();
    }
}
