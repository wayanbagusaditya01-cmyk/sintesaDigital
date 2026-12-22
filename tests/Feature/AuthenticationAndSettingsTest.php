<?php

namespace Tests\Feature;

use App\Models\Core\Role;
use App\Models\Core\SchoolSetting;
use App\Models\User;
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

    public function test_only_administrators_can_change_school_settings(): void
    {
        $user = $this->createUser('operator@example.test');
        $role = Role::create(['name' => 'Operator', 'is_active' => true]);
        $user->roles()->attach($role);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profil saya');
    }

    public function test_administrators_can_open_each_settings_section(): void
    {
        $this->actingAs($this->createAdministrator());

        foreach (['school', 'general', 'access', 'admissions', 'attendance'] as $section) {
            $this->get(route('settings.show', $section))->assertOk();
        }

        $this->get(route('profile.security'))->assertOk()->assertSee('Kata sandi saat ini');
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
            'academic_year_id' => null,
            'semester_id' => null,
            'enabled_modules' => ['core', 'student-affairs', 'academics'],
        ])->assertRedirect();

        $this->assertSame('Asia/Jakarta', SchoolSetting::query()->where('setting_key', 'timezone')->first()->setting_value);
        $academicModuleId = DB::table('modules')->where('module_key', 'academics')->value('id');
        $this->assertDatabaseHas('school_modules', [
            'module_id' => $academicModuleId,
            'is_enabled' => true,
        ]);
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
        ])->assertRedirect();

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'preference_key' => 'date_format',
            'value' => '"Y-m-d"',
        ]);
        $this->get(route('home'))->assertOk();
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
