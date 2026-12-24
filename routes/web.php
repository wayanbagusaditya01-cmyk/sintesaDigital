<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Modules\ModuleController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::middleware(['auth', 'user.settings'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('home');

    Route::get('/profile', [SettingsController::class, 'show'])->defaults('section', 'profile')->name('profile.edit');
    Route::put('/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
    Route::get('/profile/security', [SettingsController::class, 'show'])->defaults('section', 'security')->name('profile.security');
    Route::put('/profile/security', [SettingsController::class, 'updatePassword'])->name('profile.password');

    Route::middleware('administrator')->group(function (): void {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/settings/{section}', [SettingsController::class, 'show'])
            ->whereIn('section', [
                'school-settings', 'school', 'general', 'modules', 'access', 'admissions',
                'attendance', 'student-affairs', 'internships', 'academics', 'exams',
            ])
            ->name('settings.show');
        Route::put('/settings/school', [SettingsController::class, 'updateSchool'])->name('settings.school.update');
        Route::put('/settings/general', [SettingsController::class, 'updateGeneral'])->name('settings.general.update');
        Route::put('/settings/modules/{module}', [SettingsController::class, 'updateModuleStatus'])->name('settings.modules.update');
        Route::put('/settings/attendance', [SettingsController::class, 'updateAttendance'])->name('settings.attendance.update');
        Route::put('/settings/student-affairs', [SettingsController::class, 'updateStudentAffairsSettings'])->name('settings.student-affairs.update');
        Route::put('/core/academic-period', [SettingsController::class, 'updateAcademicPeriod'])->name('core.academic-period.update');

        Route::prefix('modules')->name('modules.')->controller(ModuleController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/{module}', 'show')->name('show');

            Route::prefix('{module}/{table}')->name('records.')->group(function (): void {
                Route::get('/', 'records')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{record}', 'record')->name('show');
                Route::get('/{record}/edit', 'edit')->name('edit');
                Route::put('/{record}', 'update')->name('update');
            });
        });
    });
});
