<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Modules\ExamPagesController;
use App\Http\Controllers\Modules\InternshipPagesController;
use App\Http\Controllers\Modules\ModuleController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\InternshipController as StudentInternshipController;
use App\Http\Controllers\Student\PklNotificationController;
use App\Http\Controllers\Teacher\ExamController as TeacherExamController;
use App\Http\Controllers\Mentor\InternshipController as MentorInternshipController;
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

    Route::middleware('pkl.manager')->prefix('modules/internships')->name('modules.internships.')->controller(InternshipPagesController::class)->group(function (): void {
        Route::get('/notifications/{notification}/export', [\App\Http\Controllers\Modules\PklCoverLetterExportController::class, '__invoke'])->whereNumber('notification')->name('notifications.export');
        Route::post('/notifications/{notification}/action', [\App\Http\Controllers\Modules\PklCoverLetterActionController::class, 'store'])->whereNumber('notification')->name('notifications.action');
        Route::get('/', [ModuleController::class, 'internshipHome'])->name('home');
        Route::get('/{page}/create', 'create')->whereIn('page', ['periods', 'places', 'mentors', 'placements'])->name('create');
        Route::get('/{page}/{record}/edit', 'edit')->whereIn('page', ['periods', 'places', 'mentors', 'placements'])->whereNumber('record')->name('edit');
        Route::post('/{page}', 'store')->whereIn('page', ['periods', 'places', 'mentors', 'placements'])->name('store');
        Route::put('/{page}/{record}', 'update')->whereIn('page', ['periods', 'places', 'mentors', 'placements'])->whereNumber('record')->name('update');
        Route::put('/journals/{journal}/review', 'reviewJournal')->whereNumber('journal')->name('journals.review');
        Route::put('/grades/{placement}', 'saveGrade')->whereNumber('placement')->name('grades.save');
        Route::post('/places/{place}/holidays', 'storeHoliday')->whereNumber('place')->name('holidays.store');
        Route::delete('/places/{place}/holidays/{holiday}', 'deleteHoliday')->whereNumber('place')->whereNumber('holiday')->name('holidays.destroy');
        Route::get('/attendance/{attendance}/evidence', 'downloadLeaveEvidence')->whereNumber('attendance')->name('attendance.evidence');
        Route::get('/{page}', 'index')->whereIn('page', ['periods', 'places', 'mentors', 'placements', 'attendance', 'journals', 'grades'])->name('index');
    });

    Route::middleware(['role.profile:Student', 'module.enabled:student-affairs'])
        ->prefix('student/affairs')->name('student.affairs.')
        ->controller(\App\Http\Controllers\StudentAffairs\StudentController::class)
        ->group(function (): void {
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('/attendance', 'attendance')->name('attendance');
            Route::get('/schedule', 'schedule')->name('schedule');
            Route::post('/attendance/check-in', 'checkIn')->name('attendance.check-in');
            Route::post('/attendance/check-out', 'checkOut')->name('attendance.check-out');
            Route::get('/leaves', 'leaves')->name('leaves');
            Route::post('/leaves', 'storeLeave')->name('leaves.store');
            Route::get('/leaves/{leave}/evidence', 'leaveEvidence')->whereNumber('leave')->name('leaves.evidence');
            Route::get('/assignments', 'assignments')->name('assignments');
            Route::post('/assignments/{assignment}/submissions', 'submitAssignment')->whereNumber('assignment')->name('assignments.submit');
            Route::get('/assignments/{assignment}/material', 'assignmentMaterial')->whereNumber('assignment')->name('assignments.material');
            Route::get('/guidance', 'guidance')->name('guidance');
            Route::post('/guidance', 'requestCounseling')->name('guidance.request');
            Route::post('/violations/{violation}/response', 'respondToViolation')->whereNumber('violation')->name('violations.response');
            Route::get('/announcements', 'announcements')->name('announcements');
            Route::get('/activities', 'activities')->name('activities');
            Route::post('/announcements/{announcement}/read', 'markAnnouncementRead')->whereNumber('announcement')->name('announcements.read');
        });

    Route::middleware(['role.profile:Teacher', 'module.enabled:student-affairs'])
        ->prefix('teacher/affairs')->name('teacher.affairs.')
        ->controller(\App\Http\Controllers\StudentAffairs\TeacherController::class)
        ->group(function (): void {
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('/attendance', 'attendance')->name('attendance');
            Route::get('/journals', 'journals')->name('journals');
            Route::post('/journals', 'storeJournal')->name('journals.store');
            Route::put('/journals/{journal}', 'updateJournal')->whereNumber('journal')->name('journals.update');
            Route::delete('/journals/{journal}', 'deleteJournal')->whereNumber('journal')->name('journals.delete');
            Route::get('/assignments', 'assignments')->name('assignments');
            Route::post('/assignments', 'storeAssignment')->name('assignments.store');
            Route::get('/assignments/{assignment}/submissions', 'submissions')->whereNumber('assignment')->name('assignments.submissions');
            Route::get('/submissions/{submission}/file', 'submissionFile')->whereNumber('submission')->name('submissions.file');
            Route::put('/submissions/{submission}/grade', 'gradeSubmission')->whereNumber('submission')->name('submissions.grade');
            Route::get('/violations', 'violations')->name('violations');
            Route::post('/violations', 'storeViolation')->name('violations.store');
        });

    Route::middleware(['role.profile:Counselor', 'module.enabled:student-affairs'])
        ->prefix('counselor/affairs')->name('counselor.affairs.')
        ->controller(\App\Http\Controllers\StudentAffairs\CounselorController::class)
        ->group(function (): void {
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('/leaves', 'leaves')->name('leaves');
            Route::get('/leaves/{leave}/evidence', 'leaveEvidence')->whereNumber('leave')->name('leaves.evidence');
            Route::put('/leaves/{leave}', 'reviewLeave')->whereNumber('leave')->name('leaves.review');
            Route::get('/violations', 'violations')->name('violations');
            Route::put('/violations/{violation}', 'updateViolation')->whereNumber('violation')->name('violations.update');
            Route::get('/counseling', 'counseling')->name('counseling');
            Route::put('/counseling/{session}', 'updateCounseling')->whereNumber('session')->name('counseling.update');
        });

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

    Route::middleware(['role.profile:Student', 'module.enabled:exams'])->prefix('student')->name('student.')->controller(StudentExamController::class)->group(function (): void {
        Route::get('/exams', 'index')->name('exams.index');
        Route::get('/results', 'results')->name('exams.results');
        Route::get('/access-requests', 'accessRequests')->name('exams.access');
        Route::post('/exams/{schedule}/start', 'start')->whereNumber('schedule')->name('exams.start');
        Route::get('/attempts/{attempt}', 'attempt')->whereNumber('attempt')->name('exams.attempt');
        Route::get('/attempts/{attempt}/status', 'status')->whereNumber('attempt')->name('exams.status');
        Route::put('/attempts/{attempt}/questions/{question}/answer', 'saveAnswer')->whereNumber('attempt')->whereNumber('question')->name('exams.answers');
        Route::put('/attempts/{attempt}/questions/{question}/mark', 'markQuestion')->whereNumber('attempt')->whereNumber('question')->name('exams.mark');
        Route::post('/attempts/{attempt}/focus-violation', 'reportFocusViolation')->whereNumber('attempt')->name('exams.focus');
        Route::post('/attempts/{attempt}/submit', 'submit')->whereNumber('attempt')->name('exams.submit');
        Route::post('/access-requests', 'requestAccess')->name('exams.access.store');
        Route::get('/results/{attempt}', 'result')->whereNumber('attempt')->name('exams.result');
    });
    Route::middleware(['role.profile:Student', 'module.enabled:internships'])->prefix('student/pkl')->name('student.pkl.')->controller(StudentInternshipController::class)->group(function (): void {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/surat-pengantar', 'coverLetter')->name('cover-letter');
        Route::post('/surat-pengantar', 'saveCoverLetter')->name('cover-letter.store');
        Route::get('/template-cv', 'cvTemplate')->name('cv-template');
        Route::get('/template-cv/{template}/download', 'downloadCvTemplate')->where('template', '[a-z0-9-]+')->name('cv-template.download');
        Route::get('/penempatan', 'placement')->name('placement');
        Route::get('/presensi', 'attendance')->name('attendance');
        Route::post('/presensi/masuk', 'checkIn')->middleware('throttle:30,1')->name('attendance.check-in');
        Route::post('/presensi/pulang', 'checkOut')->middleware('throttle:30,1')->name('attendance.check-out');
        Route::post('/presensi/izin', 'leave')->middleware('throttle:30,1')->name('attendance.leave');
        Route::get('/presensi/{attendance}/bukti', 'downloadLeaveEvidence')->whereNumber('attendance')->name('attendance.evidence');
        Route::get('/jurnal', 'journals')->name('journals');
        Route::post('/jurnal', 'saveJournal')->middleware('throttle:20,1')->name('journals.store');
        Route::put('/jurnal/{journal}', 'saveJournal')->whereNumber('journal')->name('journals.update');
        Route::delete('/jurnal/{journal}', 'deleteJournal')->whereNumber('journal')->name('journals.delete');
        Route::get('/nilai', 'grades')->name('grades');
        Route::get('/nilai/form', 'gradeForm')->name('grades.form');
        Route::get('/notifikasi', [PklNotificationController::class, 'index'])->name('notifications');
        Route::get('/notifikasi/{notification}/surat', [PklNotificationController::class, 'downloadLetter'])->whereNumber('notification')->name('notifications.letter');
        Route::patch('/notifikasi/{notification}/baca', [PklNotificationController::class, 'read'])->whereNumber('notification')->name('notifications.read');
        Route::post('/notifikasi/baca-semua', [PklNotificationController::class, 'readAll'])->name('notifications.read-all');
    });
    Route::middleware(['pkl.mentor', 'module.enabled:internships'])->prefix('mentor/pkl')->name('mentor.pkl.')->controller(MentorInternshipController::class)->group(function (): void {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/siswa', 'students')->name('students');
        Route::get('/presensi', 'attendance')->name('attendance');
        Route::get('/presensi/{attendance}/bukti', 'downloadLeaveEvidence')->whereNumber('attendance')->name('attendance.evidence');
        Route::get('/jurnal', 'journals')->name('journals');
        Route::put('/jurnal/{journal}/review', 'reviewJournal')->whereNumber('journal')->name('journals.review');
        Route::get('/nilai', 'grades')->name('grades');
        Route::get('/nilai/{placement}/form', 'exportGrade')->whereNumber('placement')->name('grades.export');
        Route::post('/nilai', 'saveGrade')->name('grades.save');
        Route::get('/jadwal', 'schedule')->name('schedule');
        Route::put('/jadwal', 'updateSchedule')->name('schedule.update');
        Route::post('/jadwal/libur', 'storeHoliday')->name('schedule.holidays.store');
        Route::delete('/jadwal/libur/{holiday}', 'deleteHoliday')->whereNumber('holiday')->name('schedule.holidays.delete');
    });

    Route::middleware(['role.profile:Teacher', 'module.enabled:exams'])->prefix('teacher/exams')->name('teacher.exams.')->group(function (): void {
        Route::controller(TeacherExamController::class)->group(function (): void {
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('/schedules', 'schedules')->name('schedules');
            Route::get('/questions', 'questions')->name('questions');
            Route::get('/monitoring', 'monitoring')->name('monitoring');
            Route::post('/schedules/{schedule}/start', 'startSchedule')->whereNumber('schedule')->name('schedules.start');
            Route::post('/schedules/{schedule}/stop', 'stopSchedule')->whereNumber('schedule')->name('schedules.stop');
            Route::patch('/schedules/{schedule}/visibility', 'setScheduleVisibility')->whereNumber('schedule')->name('schedules.visibility');
            Route::post('/attempts/{attempt}/block', 'blockAttempt')->whereNumber('attempt')->name('attempts.block');
            Route::get('/results', 'results')->name('results');
            Route::get('/results/export', 'exportResults')->name('results.export');
            Route::get('/results/{attempt}', 'resultDetail')->whereNumber('attempt')->name('results.detail');
            Route::patch('/answers/{question}/grade', 'gradeEssay')->whereNumber('question')->name('answers.grade');
            Route::get('/access-requests', 'accessRequests')->name('access');
            Route::put('/access-requests/{accessRequest}', 'reviewAccessRequest')->whereNumber('accessRequest')->name('access.review');
        });
        Route::controller(ExamPagesController::class)->group(function (): void {
            Route::get('/questions/create', 'questionForm')->name('questions.create');
            Route::get('/questions/template', 'downloadQuestionTemplate')->name('questions.template');
            Route::post('/questions', 'storeQuestion')->name('questions.store');
            Route::post('/questions/import', 'importQuestions')->name('questions.import');
            Route::post('/questions/bulk-delete', 'bulkDeleteQuestions')->name('questions.bulk-destroy');
            Route::get('/questions/{question}/edit', 'questionForm')->whereNumber('question')->name('questions.edit');
            Route::put('/questions/{question}', 'updateQuestion')->whereNumber('question')->name('questions.update');
            Route::delete('/questions/{question}', 'deleteQuestion')->whereNumber('question')->name('questions.destroy');
            Route::get('/packages', 'questionPackages')->name('packages');
            Route::post('/packages', 'storeQuestionPackage')->name('packages.store');
            Route::put('/packages/{package}', 'updateQuestionPackage')->whereNumber('package')->name('packages.update');
            Route::post('/packages/{package}/questions', 'attachPackageQuestions')->whereNumber('package')->name('packages.questions.store');
            Route::delete('/packages/{package}/questions/{question}', 'detachPackageQuestion')->whereNumber('package')->whereNumber('question')->name('packages.questions.destroy');
            Route::delete('/packages/{package}', 'destroyQuestionPackage')->whereNumber('package')->name('packages.destroy');
            Route::get('/schedules/create', 'scheduleForm')->name('schedules.create');
            Route::post('/schedules', 'storeSchedule')->name('schedules.store');
            Route::get('/schedules/{schedule}/edit', 'scheduleForm')->whereNumber('schedule')->name('schedules.edit');
            Route::put('/schedules/{schedule}', 'updateSchedule')->whereNumber('schedule')->name('schedules.update');
        });
    });
});
