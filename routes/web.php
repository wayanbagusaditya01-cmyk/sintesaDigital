<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Modules\ExamPagesController;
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
        Route::put('/settings/access/{role}', [SettingsController::class, 'updateRoleStatus'])->name('settings.access.update');
        Route::put('/settings/attendance', [SettingsController::class, 'updateAttendance'])->name('settings.attendance.update');
        Route::put('/settings/student-affairs', [SettingsController::class, 'updateStudentAffairsSettings'])->name('settings.student-affairs.update');
        Route::put('/settings/exams', [SettingsController::class, 'updateExamSettings'])->name('settings.exams.update');
        Route::put('/core/academic-period', [SettingsController::class, 'updateAcademicPeriod'])->name('core.academic-period.update');

        Route::prefix('modules/exams')->name('modules.exams.')->controller(ExamPagesController::class)->group(function (): void {
            Route::get('/bank-soal/tambah', 'questionForm')->name('questions.create');
            Route::post('/bank-soal', 'storeQuestion')->name('questions.store');
            Route::get('/bank-soal/template', 'downloadQuestionTemplate')->name('questions.template');
            Route::post('/bank-soal/import', 'importQuestions')->name('questions.import');
            Route::post('/bank-soal/aksi-massal', 'bulkDeleteQuestions')->name('questions.bulk-destroy');
            Route::get('/bank-soal/{question}/edit', 'questionForm')->whereNumber('question')->name('questions.edit');
            Route::put('/bank-soal/{question}', 'updateQuestion')->whereNumber('question')->name('questions.update');
            Route::delete('/bank-soal/{question}', 'deleteQuestion')->whereNumber('question')->name('questions.destroy');
            Route::get('/bank-soal/{question}', 'showQuestion')->whereNumber('question')->name('questions.show');

            Route::get('/paket-soal', 'questionPackages')->name('packages');
            Route::post('/paket-soal', 'storeQuestionPackage')->name('packages.store');
            Route::post('/paket-soal/aksi-massal', 'bulkDeleteQuestionPackages')->name('packages.bulk-destroy');
            Route::put('/paket-soal/{package}', 'updateQuestionPackage')->whereNumber('package')->name('packages.update');
            Route::post('/paket-soal/{package}/soal', 'attachPackageQuestions')->whereNumber('package')->name('packages.questions.store');
            Route::delete('/paket-soal/{package}/soal/{question}', 'detachPackageQuestion')->whereNumber('package')->whereNumber('question')->name('packages.questions.destroy');
            Route::delete('/paket-soal/{package}', 'destroyQuestionPackage')->whereNumber('package')->name('packages.destroy');

            Route::get('/kartu-ujian', 'examCards')->name('cards');
            Route::post('/kartu-ujian', 'createExamCards')->name('cards.store');
            Route::post('/kartu-ujian/aksi-massal', 'bulkDeleteExamCards')->name('cards.bulk-destroy');
            Route::get('/kartu-ujian/cetak', 'printExamCards')->name('cards.print');
            Route::delete('/kartu-ujian/{card}', 'destroyExamCard')->whereNumber('card')->name('cards.destroy');

            Route::get('/kelola-ujian', 'schedules')->name('schedules');
            Route::get('/kelola-ujian/tambah', 'scheduleForm')->name('schedules.create');
            Route::post('/kelola-ujian', 'storeSchedule')->name('schedules.store');
            Route::post('/kelola-ujian/aksi-massal', 'bulkScheduleAction')->name('schedules.bulk');
            Route::get('/kelola-ujian/{schedule}/edit', 'scheduleForm')->whereNumber('schedule')->name('schedules.edit');
            Route::put('/kelola-ujian/{schedule}', 'updateSchedule')->whereNumber('schedule')->name('schedules.update');
            Route::patch('/kelola-ujian/{schedule}/status', 'updateScheduleStatus')->whereNumber('schedule')->name('schedules.status');
            Route::delete('/kelola-ujian/{schedule}', 'deleteSchedule')->whereNumber('schedule')->name('schedules.destroy');

            Route::get('/penempatan-ruangan', 'roomPlacement')->name('rooms');
            Route::put('/penempatan-ruangan', 'saveRoomPlacement')->name('rooms.save');
            Route::get('/pengawasan', 'supervision')->name('supervision');
            Route::put('/pengawasan/{teacher}', 'updateSupervision')->whereNumber('teacher')->name('supervision.update');
            Route::get('/buka-akses', 'accessRequests')->name('access-requests');
            Route::put('/buka-akses/{accessRequest}', 'reviewAccessRequest')->whereNumber('accessRequest')->name('access-requests.review');

            Route::get('/rekapitulasi', 'recap')->name('recap');
            Route::get('/rekapitulasi/cetak', 'recapPrint')->name('recap.print');
            Route::get('/rekapitulasi/ekspor', 'recapExport')->name('recap.export');
            Route::get('/rekapitulasi/{attempt}', 'recapDetail')->whereNumber('attempt')->name('recap.detail');
            Route::patch('/jawaban/{question}/penilaian', 'gradeEssayAnswer')->whereNumber('question')->name('answers.grade');
        });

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
