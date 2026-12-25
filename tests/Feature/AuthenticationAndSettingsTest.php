<?php

namespace Tests\Feature;

use App\Models\Core\Role;
use App\Models\Core\SchoolSetting;
use App\Models\User;
use Database\Seeders\RoleAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthenticationAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_login_but_not_administrative_pages(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke SintesaDigital')
            ->assertSee('Satu Akses untuk Layanan Sekolah')
            ->assertDontSee('<header', false)
            ->assertDontSee('<footer', false);

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('settings.index'))->assertRedirect(route('login'));
    }

    public function test_active_accounts_can_sign_in_and_sign_out(): void
    {
        $user = $this->createUser('operator@example.test');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        $user = $this->createUser('inactive@example.test', false);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_role_account_seeder_creates_one_repeatable_account_per_role(): void
    {
        $seeder = new RoleAccountSeeder;
        $seeder->run();
        $seeder->run();

        $accounts = [
            'Administrator' => 'administrator@sintesadigital.test',
            'Teacher' => 'teacher@sintesadigital.test',
            'Counselor' => 'counselor@sintesadigital.test',
            'Student' => 'student@sintesadigital.test',
            'Staff' => 'staff@sintesadigital.test',
            'Guardian' => 'guardian@sintesadigital.test',
            'PklMentor' => 'industry-mentor@sintesadigital.test',
            'PklCoordinator' => 'pkl-coordinator@sintesadigital.test',
        ];

        $this->assertSame(count($accounts), User::query()->count());
        $this->assertSame(count($accounts), Role::query()->count());

        foreach ($accounts as $roleName => $email) {
            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertTrue(password_verify('Sintesa-Local-Only-2026!', $user->password));
            $this->assertSame([$roleName], $user->roles()->pluck('name')->all());
        }
    }

    public function test_only_administrators_can_change_school_settings(): void
    {
        $user = $this->createUser('operator@example.test');
        $role = Role::create(['name' => 'Operator', 'is_active' => true]);
        $user->roles()->attach($role);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('modules.show', 'core'))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('settings.modules.update', 'academics'), ['is_enabled' => '1'])
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profil saya');
    }

    public function test_administrators_can_open_each_settings_section(): void
    {
        $this->actingAs($this->createAdministrator());

        $this->get(route('settings.index'))
            ->assertOk();

        $this->get(route('settings.show', 'school-settings'))->assertOk();

        foreach ([
            'school', 'general', 'modules', 'access', 'admissions',
            'attendance', 'student-affairs', 'internships', 'academics', 'exams',
        ] as $section) {
            $this->get(route('settings.show', $section))->assertRedirect();
        }

        $this->get(route('profile.security'))->assertOk()->assertSee('Kata sandi saat ini');
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Ubah kata sandi')
            ->assertDontSee('Keamanan akun');
    }

    public function test_unified_settings_page_uses_right_side_navigation(): void
    {
        $this->actingAs($this->createAdministrator());

        $this->get(route('settings.show', 'school-settings'))
            ->assertOk()
            ->assertSee('Pengaturan di halaman ini')
            ->assertSee('href="#settings-general"', false)
            ->assertSee('href="#settings-school"', false)
            ->assertSee('href="#settings-access"', false)
            ->assertSee('href="#settings-modules"', false)
            ->assertSee('settings-index-dropdown', false)
            ->assertSee('href="#module-attendance"', false)
            ->assertSee('href="#module-admissions"', false)
            ->assertSee('Jumlah toleransi pelanggaran')
            ->assertSee('Simpan Pengaturan Ujian')
            ->assertDontSee('Pengaturan melekat pada jadwal ujian');

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Pengaturan pribadi')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('English')
            ->assertSee('href="#name"', false)
            ->assertSee('href="#email"', false);
    }

    public function test_flash_messages_render_as_bottom_corner_toasts(): void
    {
        $this->actingAs($this->createAdministrator())
            ->withSession(['success' => 'Modul berhasil diaktifkan.'])
            ->get(route('settings.show', 'school-settings'))
            ->assertOk()
            ->assertSee('toast-region', false)
            ->assertSee('toast-success', false)
            ->assertSee('Modul berhasil diaktifkan.')
            ->assertDontSee('alert-success', false);
    }

    public function test_administrators_can_save_school_identity_and_general_settings(): void
    {
        $user = $this->createAdministrator();
        $this->actingAs($user);

        $this->put(route('settings.school.update'), [
            'name' => 'SMK Contoh',
            'npsn' => '12345678',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('school_profile', [
            'name' => 'SMK Contoh',
            'npsn' => '12345678',
            'is_active' => true,
        ]);

        $this->put(route('settings.general.update'), [
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'd/m/Y',
        ])->assertRedirect();

        $this->assertSame('Asia/Jakarta', SchoolSetting::query()->where('setting_key', 'timezone')->first()->setting_value);
    }

    public function test_administrators_can_save_exam_settings_and_violation_tolerance_is_bounded(): void
    {
        $this->actingAs($this->createAdministrator());

        $this->put(route('settings.exams.update'), [
            'exam_start_mode' => 'manual',
            'exam_end_mode' => 'jadwal',
            'exam_countdown_mode' => 'siswa',
            'exam_violation_tolerance' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('manual', SchoolSetting::query()->where('setting_key', 'exam_start_mode')->firstOrFail()->setting_value);
        $this->assertSame('jadwal', SchoolSetting::query()->where('setting_key', 'exam_end_mode')->firstOrFail()->setting_value);
        $this->assertSame('siswa', SchoolSetting::query()->where('setting_key', 'exam_countdown_mode')->firstOrFail()->setting_value);
        $this->assertSame(0, SchoolSetting::query()->where('setting_key', 'exam_violation_tolerance')->firstOrFail()->setting_value);

        $this->put(route('settings.exams.update'), [
            'exam_start_mode' => 'jadwal',
            'exam_end_mode' => 'manual',
            'exam_countdown_mode' => 'jadwal',
            'exam_violation_tolerance' => '11',
        ])->assertSessionHasErrors('exam_violation_tolerance');

        $this->assertSame(0, SchoolSetting::query()->where('setting_key', 'exam_violation_tolerance')->firstOrFail()->setting_value);
    }

    public function test_active_academic_period_is_managed_from_core_and_must_match(): void
    {
        $this->actingAs($this->createAdministrator());
        $firstYear = DB::table('academic_years')->insertGetId([
            'name' => '2026/2027',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $secondYear = DB::table('academic_years')->insertGetId([
            'name' => '2027/2028',
            'starts_on' => '2027-07-01',
            'ends_on' => '2028-06-30',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $semester = DB::table('semesters')->insertGetId([
            'academic_year_id' => $firstYear,
            'name' => 'Ganjil',
            'starts_on' => '2026-07-01',
            'ends_on' => '2026-12-31',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('modules.show', 'core').'?group=tahun-ajaran')
            ->assertOk()
            ->assertSee('Tahun ajaran aktif')
            ->assertSee('Semester aktif');

        $this->put(route('core.academic-period.update'), [
            'academic_year_id' => $firstYear,
            'semester_id' => $semester,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            $firstYear,
            json_decode(DB::table('school_settings')->where('setting_key', 'academic_year_id')->value('setting_value'), true),
        );

        $this->put(route('core.academic-period.update'), [
            'academic_year_id' => $secondYear,
            'semester_id' => $semester,
        ])->assertRedirect()->assertSessionHasErrors('semester_id');

        $this->assertSame(
            $firstYear,
            json_decode(DB::table('school_settings')->where('setting_key', 'academic_year_id')->value('setting_value'), true),
        );
    }

    public function test_administrators_can_activate_and_deactivate_optional_modules(): void
    {
        $this->actingAs($this->createAdministrator());
        $moduleId = DB::table('modules')->where('module_key', 'academics')->value('id');

        $this->put(route('settings.modules.update', 'academics'), [
            'is_enabled' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('school_modules', [
            'module_id' => $moduleId,
            'is_enabled' => true,
        ]);
        $this->get(route('modules.show', 'academics'))->assertOk();

        $this->put(route('settings.modules.update', 'academics'), [
            'is_enabled' => '0',
        ])->assertRedirect();

        $this->assertDatabaseHas('school_modules', [
            'module_id' => $moduleId,
            'is_enabled' => false,
        ]);
        $this->get(route('modules.show', 'academics'))->assertForbidden();

        $this->put(route('settings.modules.update', 'core'), [
            'is_enabled' => '0',
        ])->assertRedirect()->assertSessionHasErrors('is_enabled');

        $this->assertDatabaseHas('school_modules', [
            'module_id' => DB::table('modules')->where('module_key', 'core')->value('id'),
            'is_enabled' => true,
        ]);
    }

    public function test_module_activation_list_hides_core_data_and_exams_can_be_toggled(): void
    {
        $this->actingAs($this->createAdministrator());
        $examModuleId = DB::table('modules')->where('module_key', 'exams')->value('id');

        DB::table('modules')->where('id', $examModuleId)->update(['is_core' => true]);
        DB::table('school_modules')->where('module_id', $examModuleId)->update(['is_enabled' => false]);

        $this->get(route('settings.show', 'modules'))
            ->assertRedirect();

        $this->get(route('settings.show', 'school-settings'))
            ->assertOk()
            ->assertSee('id="module-exams"', false)
            ->assertSee('Aktifkan', false);

        $this->put(route('settings.modules.update', 'exams'), [
            'is_enabled' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('school_modules', [
            'module_id' => $examModuleId,
            'is_enabled' => true,
        ]);
        $this->get(route('modules.show', 'exams'))->assertOk();

        $this->put(route('settings.modules.update', 'exams'), [
            'is_enabled' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('school_modules', [
            'module_id' => $examModuleId,
            'is_enabled' => false,
        ]);
        $this->get(route('modules.show', 'exams'))->assertForbidden();
    }

    public function test_school_settings_workspace_links_to_imported_module_settings(): void
    {
        $this->actingAs($this->createAdministrator())
            ->get(route('settings.show', 'school-settings'))
            ->assertOk()
            ->assertSee('Umum')
            ->assertSee('Sekolah')
            ->assertSee('Akses')
            ->assertSee('Modul')
            ->assertSee('Zona waktu')
            ->assertSee('Identitas dan informasi utama sekolah');
    }

    public function test_personal_profile_preferences_and_password_are_saved(): void
    {
        $user = $this->createUser('personal@example.test');
        $this->actingAs($user);

        $this->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'timezone' => 'Asia/Makassar',
            'date_format' => 'Y-m-d',
            'language' => 'en',
            'appearance_mode' => 'dark',
            'appearance_density' => 'compact',
            'appearance_theme' => 'emerald',
        ])->assertRedirect();

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'preference_key' => 'date_format',
            'value' => '"Y-m-d"',
        ]);
        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'preference_key' => 'appearance_theme',
            'value' => '"emerald"',
        ]);
        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'preference_key' => 'language',
            'value' => '"en"',
        ]);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-appearance-mode="dark"', false)
            ->assertSee('data-appearance-density="compact"', false)
            ->assertSee('data-appearance-theme="emerald"', false)
            ->assertSee('--canvas: #101d19', false);
        $this->assertSame('en', app()->getLocale());
        $this->assertSame('Y-m-d', config('app.date_format'));
        $this->assertSame('Asia/Makassar', date_default_timezone_get());

        $this->put(route('profile.password'), [
            'current_password' => 'correct-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect();

        $this->assertTrue(password_verify('new-secure-password', $user->fresh()->password));
    }

    public function test_attendance_settings_accept_valid_zero_gps_coordinates(): void
    {
        $this->actingAs($this->createAdministrator())
            ->put(route('settings.attendance.update'), [
                'attendance_method' => 'gps',
                'start_time' => '07:00',
                'end_time' => '16:00',
                'late_tolerance_minutes' => 10,
                'work_days' => ['monday', 'tuesday'],
                'correction_policy' => 'admin_only',
                'service_enabled' => '1',
                'latitude' => '0',
                'longitude' => '0',
                'radius_meters' => 100,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(0, SchoolSetting::query()->where('setting_key', 'latitude')->first()->setting_value);
        $this->assertSame(['monday', 'tuesday'], SchoolSetting::query()->where('setting_key', 'work_days')->first()->setting_value);
    }

    public function test_student_affairs_geofence_settings_are_saved_and_require_coordinates_when_enabled(): void
    {
        $this->actingAs($this->createAdministrator())
            ->put(route('settings.student-affairs.update'), [
                'location_name' => 'Kampus Utama',
                'latitude' => '0',
                'longitude' => '0',
                'radius_meter' => 500,
                'check_in_start' => '06:45',
                'check_in_deadline' => '07:15',
                'check_out_start' => '14:00',
                'geofence_active' => '1',
                'notes' => 'Gunakan titik gerbang utama.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(0, SchoolSetting::query()
            ->where('setting_key', 'student_attendance_latitude')
            ->firstOrFail()
            ->setting_value);
        $this->assertSame(500, SchoolSetting::query()
            ->where('setting_key', 'student_attendance_radius_meter')
            ->firstOrFail()
            ->setting_value);
        $this->assertTrue(SchoolSetting::query()
            ->where('setting_key', 'student_attendance_geofence_active')
            ->firstOrFail()
            ->setting_value);

        $this->put(route('settings.student-affairs.update'), [
            'location_name' => 'Kampus Utama',
            'radius_meter' => 500,
            'check_in_start' => '06:45',
            'check_in_deadline' => '07:15',
            'check_out_start' => '14:00',
            'geofence_active' => '1',
        ])->assertSessionHasErrors(['latitude', 'longitude']);
    }

    private function createAdministrator(): User
    {
        $user = $this->createUser('administrator@example.test');
        $role = Role::create(['name' => 'Administrator', 'is_active' => true]);
        $user->roles()->attach($role);

        return $user;
    }

    private function createUser(string $email, bool $isActive = true): User
    {
        return User::create([
            'name' => 'Pengguna Tes',
            'email' => $email,
            'password' => 'correct-password',
            'is_active' => $isActive,
        ]);
    }
}
