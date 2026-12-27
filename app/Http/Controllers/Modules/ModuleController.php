<?php

namespace App\Http\Controllers\Modules;

use App\Models\Admissions\AdmissionApplication;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleController
{
    private const DISPLAY_COLUMN_PRIORITIES = [
        'student_attendance_records' => ['id', 'student_profile_id', 'recorded_on', 'status', 'check_in_at', 'check_out_at'],
        'student_leave_requests' => ['id', 'student_profile_id', 'leave_type', 'starts_on', 'ends_on', 'status'],
        'violation_types' => ['id', 'name', 'category', 'points', 'sanction', 'is_active'],
        'student_violations' => ['id', 'student_profile_id', 'violation_type_id', 'occurred_on', 'handling_status', 'reported_by_user_id'],
        'counseling_sessions' => ['id', 'student_profile_id', 'counselor_user_id', 'scheduled_at', 'service_type', 'status'],
        'extracurricular_activities' => ['id', 'name', 'advisor_teacher_profile_id', 'meeting_day', 'meeting_start_at', 'meeting_end_at'],
        'extracurricular_memberships' => ['id', 'student_profile_id', 'extracurricular_activity_id', 'role', 'member_status'],
        'student_achievements' => ['id', 'student_profile_id', 'name', 'level', 'achieved_on'],
        'duty_reports' => ['id', 'class_id', 'student_profile_id', 'recorded_by_user_id', 'duty_date', 'day_name'],
        'student_assignments' => ['id', 'teacher_profile_id', 'subject_id', 'class_id', 'title', 'deadline_at'],
        'student_assignment_submissions' => ['id', 'student_assignment_id', 'student_profile_id', 'status', 'submitted_at', 'score'],
        'announcements' => ['id', 'published_by_user_id', 'title', 'status', 'published_at', 'expires_at'],
        'announcement_role_targets' => ['id', 'announcement_id', 'role_id'],
        'announcement_reads' => ['id', 'announcement_id', 'user_id', 'read_at'],
    ];

    private const FIELD_LABELS = [
        'id' => 'ID',
        'name' => 'Nama',
        'title' => 'Judul',
        'description' => 'Deskripsi',
        'code' => 'Kode',
        'status' => 'Status',
        'is_active' => 'Aktif',
        'is_enabled' => 'Aktif',
        'is_core' => 'Modul inti',
        'email' => 'Email',
        'phone' => 'Telepon',
        'address' => 'Alamat',
        'website' => 'Situs web',
        'content' => 'Isi',
        'recorded_on' => 'Tanggal presensi',
        'check_in_at' => 'Jam masuk',
        'check_out_at' => 'Jam pulang',
        'leave_type' => 'Jenis izin',
        'review_notes' => 'Catatan tinjauan',
        'category' => 'Kategori',
        'points' => 'Poin',
        'sanction' => 'Sanksi',
        'occurred_on' => 'Tanggal kejadian',
        'follow_up' => 'Tindak lanjut',
        'handling_status' => 'Status penanganan',
        'points_before' => 'Poin sebelumnya',
        'points_deducted' => 'Poin dikurangi',
        'points_after' => 'Poin sesudah',
        'student_response' => 'Tanggapan siswa',
        'response_completed_at' => 'Tanggapan selesai',
        'scheduled_at' => 'Jadwal',
        'service_type' => 'Jenis layanan',
        'discussion_topic' => 'Topik pembahasan',
        'counseling_result' => 'Hasil konseling',
        'is_confidential' => 'Rahasia',
        'advisor_teacher_profile_id' => 'Guru pembina',
        'meeting_day' => 'Hari pertemuan',
        'meeting_start_at' => 'Jam mulai pertemuan',
        'meeting_end_at' => 'Jam selesai pertemuan',
        'location' => 'Lokasi',
        'role' => 'Peran',
        'member_status' => 'Status keanggotaan',
        'level' => 'Tingkat',
        'achieved_on' => 'Tanggal prestasi',
        'notes' => 'Catatan',
        'duty_date' => 'Tanggal piket',
        'day_name' => 'Hari',
        'reported_on' => 'Dilaporkan pada',
        'joined_on' => 'Bergabung pada',
        'report_type' => 'Jenis laporan',
        'report_content' => 'Isi laporan',
        'handover_notes' => 'Catatan serah terima',
        'deadline_at' => 'Batas waktu',
        'assignment_nature' => 'Sifat tugas',
        'submission_type' => 'Jenis pengumpulan',
        'submission_status' => 'Status pengumpulan',
        'submitted_at' => 'Dikirim pada',
        'student_notes' => 'Catatan siswa',
        'score' => 'Nilai',
        'feedback' => 'Umpan balik',
        'graded_at' => 'Dinilai pada',
        'published_at' => 'Diterbitkan pada',
        'expires_at' => 'Berakhir pada',
        'read_at' => 'Dibaca pada',
        'first_name' => 'Nama depan',
        'middle_name' => 'Nama tengah',
        'last_name' => 'Nama belakang',
        'date_of_birth' => 'Tanggal lahir',
        'place_of_birth' => 'Tempat lahir',
        'gender' => 'Jenis kelamin',
        'religion' => 'Agama',
        'password' => 'Kata sandi',
        'created_at' => 'Dibuat pada',
        'updated_at' => 'Diperbarui pada',
        'created_by' => 'Dibuat oleh',
        'updated_by' => 'Diperbarui oleh',
        'user_id' => 'Akun pengguna',
        'role_id' => 'Peran',
        'student_assignment_id' => 'Tugas',
        'violation_type_id' => 'Jenis pelanggaran',
        'extracurricular_activity_id' => 'Kegiatan ekstrakurikuler',
        'subject_id' => 'Mata pelajaran',
        'class_id' => 'Rombongan belajar',
        'academic_schedule_id' => 'Jadwal pembelajaran',
        'announcement_id' => 'Pengumuman',
        'answer_file_asset_id' => 'Berkas jawaban',
        'attachment_file_asset_id' => 'Lampiran tugas',
        'evidence_file_asset_id' => 'Berkas bukti',
        'counselor_user_id' => 'Konselor',
        'counselor_teacher_profile_id' => 'Profil konselor',
        'reported_by_user_id' => 'Dilaporkan oleh',
        'handled_by_user_id' => 'Ditangani oleh',
        'reviewed_by_user_id' => 'Ditinjau oleh',
        'published_by_user_id' => 'Diterbitkan oleh',
        'graded_by_teacher_profile_id' => 'Dinilai oleh',
        'recorded_by_user_id' => 'Dicatat oleh',
        'module_id' => 'Modul',
        'person_id' => 'Warga sekolah',
        'student_profile_id' => 'Siswa',
        'student_enrollment_id' => 'Enrolmen siswa',
        'teacher_profile_id' => 'Guru',
        'staff_profile_id' => 'Staf',
        'academic_year_id' => 'Tahun ajaran',
        'semester_id' => 'Semester',
        'department_id' => 'Jurusan',
        'starts_on' => 'Tanggal mulai',
        'ends_on' => 'Tanggal selesai',
        'opens_on' => 'Tanggal dibuka',
        'closes_on' => 'Tanggal ditutup',
        'is_primary' => 'Utama',
        'settings' => 'Pengaturan',
        'metadata' => 'Metadata',
    ];

    private const FIELD_WORDS = [
        'academic' => 'Akademik',
        'account' => 'Akun',
        'active' => 'Aktif',
        'admission' => 'Penerimaan',
        'applicant' => 'Pendaftar',
        'application' => 'Pendaftaran',
        'attendance' => 'Presensi',
        'attempt' => 'Pengerjaan',
        'answer' => 'Jawaban',
        'birth' => 'Lahir',
        'class' => 'Kelas',
        'created' => 'Dibuat',
        'date' => 'Tanggal',
        'department' => 'Jurusan',
        'document' => 'Dokumen',
        'enabled' => 'Aktif',
        'end' => 'Selesai',
        'exam' => 'Ujian',
        'file' => 'Berkas',
        'grade' => 'Nilai',
        'guardian' => 'Wali',
        'internship' => 'PKL',
        'location' => 'Lokasi',
        'mentor' => 'Pembimbing',
        'module' => 'Modul',
        'number' => 'Nomor',
        'option' => 'Pilihan',
        'order' => 'Urutan',
        'path' => 'Jalur',
        'payment' => 'Pembayaran',
        'period' => 'Periode',
        'permission' => 'Hak akses',
        'person' => 'Warga sekolah',
        'photo' => 'Foto',
        'place' => 'Tempat',
        'program' => 'Program',
        'question' => 'Soal',
        'record' => 'Data',
        'review' => 'Tinjauan',
        'role' => 'Peran',
        'room' => 'Ruang',
        'schedule' => 'Jadwal',
        'score' => 'Nilai',
        'semester' => 'Semester',
        'staff' => 'Staf',
        'start' => 'Mulai',
        'student' => 'Siswa',
        'submitted' => 'Dikirim',
        'teacher' => 'Guru',
        'time' => 'Waktu',
        'type' => 'Jenis',
        'updated' => 'Diperbarui',
        'user' => 'Pengguna',
        'year' => 'Tahun',
    ];

    private array $relationLabelCache = [];

    public function index(): View
    {
        abort_unless(Schema::hasTable('modules') && Schema::hasTable('school_modules'), 503, 'Status modul belum tersedia.');

        $activeModuleKeys = DB::table('modules')
            ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
            ->where('school_modules.is_enabled', true)
            ->pluck('modules.module_key')
            ->all();

        $modules = collect(config('modules.domains'))
            ->except('system')
            ->only($activeModuleKeys)
            ->map(fn (array $module, string $key): array => [
                'key' => $key,
                'name' => $module['name'],
                'description' => $module['description'],
                'icon' => $module['icon'] ?? 'grid',
            ])
            ->values();

        return view('modules.index', compact('modules'));
    }

    public function show(Request $request, string $module): View
    {
        $definition = $this->moduleDefinition($module);
        if ($module === 'exams') {
            return $this->examDashboard($definition);
        }

        $groupDefinitions = config("modules.table_groups.{$module}", [
            $definition['name'] => array_keys($definition['tables']),
        ]);
        $tableDefinitions = $definition['tables'];
        if ($module === 'core') {
            $workspaceTableKeys = collect($groupDefinitions)->flatten()->unique()->all();
            $tableDefinitions = collect($definition['tables'])->only($workspaceTableKeys)->all();
        }

        $tables = collect($tableDefinitions)
            ->map(fn (string $label, string $table): array => [
                'key' => $table,
                'label' => $label,
                'available' => Schema::hasTable($table),
                'count' => Schema::hasTable($table) ? DB::table($table)->count() : null,
                'editable' => Schema::hasTable($table) && $this->isEditable($table),
            ])
            ->values();
        $tableIndex = $tables->keyBy('key');
        $tableGroups = collect($groupDefinitions)
            ->map(fn (array $tableKeys, string $name): array => [
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => config("modules.table_group_descriptions.{$module}.{$name}"),
                'tables' => collect($tableKeys)
                    ->map(fn (string $table): ?array => $tableIndex->get($table))
                    ->filter()
                    ->values(),
            ])
            ->filter(fn (array $group): bool => $group['tables']->isNotEmpty())
            ->values();
        $activeGroupSlug = $this->workspaceGroup($module, null, $request->query('group'));

        if ($module === 'core') {
            $periodSettings = DB::table('school_settings')
                ->whereIn('setting_key', ['academic_year_id', 'semester_id'])
                ->get(['setting_key', 'setting_value'])
                ->mapWithKeys(fn (object $setting): array => [
                    $setting->setting_key => json_decode($setting->setting_value, true),
                ]);

            return view('modules.core', [
                'moduleKey' => $module,
                'module' => $definition,
                'tableGroups' => $tableGroups,
                'activeGroupSlug' => $activeGroupSlug,
                'activeGroup' => $tableGroups->firstWhere('slug', $activeGroupSlug),
                'academicYears' => DB::table('academic_years')->orderByDesc('starts_on')->get(['id', 'name']),
                'semesters' => DB::table('semesters')
                    ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
                    ->orderByDesc('semesters.starts_on')
                    ->get([
                        'semesters.id',
                        'semesters.name',
                        'semesters.academic_year_id',
                        'academic_years.name as academic_year_name',
                    ]),
                'activeAcademicYearId' => $periodSettings->get('academic_year_id'),
                'activeSemesterId' => $periodSettings->get('semester_id'),
            ]);
        }

        if ($module === 'admissions' && ! $request->query->has('group')) {
            $stats = [
                'total' => AdmissionApplication::query()->count(),
                'submitted' => AdmissionApplication::query()->where('status', 'submitted')->count(),
                'accepted' => AdmissionApplication::query()->where('status', 'accepted')->count(),
                'needsRevision' => AdmissionApplication::query()->where('status', 'needs_revision')->count(),
            ];
            $latestCycle = DB::table('admission_cycles')
                ->orderByDesc('opens_on')
                ->orderByDesc('id')
                ->first();
            $programStats = DB::table('admission_programs')
                ->join('departments', 'departments.id', '=', 'admission_programs.department_id')
                ->join('admission_cycles', 'admission_cycles.id', '=', 'admission_programs.admission_cycle_id')
                ->leftJoin('admission_applications', function ($join): void {
                    $join->on('admission_applications.admission_program_id', '=', 'admission_programs.id')
                        ->on('admission_applications.admission_cycle_id', '=', 'admission_programs.admission_cycle_id');
                })
                ->where('admission_programs.is_active', true)
                ->groupBy(
                    'admission_programs.id',
                    'admission_programs.quota',
                    'departments.code',
                    'departments.name',
                    'admission_cycles.name',
                )
                ->select([
                    'admission_programs.id',
                    'admission_programs.quota',
                    'departments.code as department_code',
                    'departments.name as department_name',
                    'admission_cycles.name as cycle_name',
                ])
                ->selectRaw('COUNT(admission_applications.id) as applicant_count')
                ->selectRaw("SUM(CASE WHEN admission_applications.status = 'accepted' THEN 1 ELSE 0 END) as accepted_count")
                ->orderByDesc('applicant_count')
                ->limit(6)
                ->get()
                ->map(function (object $program): object {
                    $program->fill_percent = $program->quota > 0
                        ? min(100, (int) round(($program->applicant_count / $program->quota) * 100))
                        : ($program->applicant_count > 0 ? 100 : 0);

                    return $program;
                });
            $statusLabels = [
                'draft' => 'Draf',
                'submitted' => 'Menunggu verifikasi',
                'under_review' => 'Sedang ditinjau',
                'verified' => 'Terverifikasi',
                'needs_revision' => 'Perlu perbaikan',
                'accepted' => 'Diterima',
                'rejected' => 'Ditolak',
            ];
            $recentApplications = AdmissionApplication::query()
                ->with([
                    'admissionApplicant.person',
                    'admissionProgram.department',
                ])
                ->orderByDesc('applied_on')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
                ->map(function (AdmissionApplication $application) use ($statusLabels): AdmissionApplication {
                    $person = $application->admissionApplicant?->person;
                    $applicantName = $person
                        ? trim(implode(' ', array_filter([$person->first_name, $person->middle_name, $person->last_name])))
                        : ($application->applicant_snapshot['name'] ?? '');
                    $status = strtolower($application->status);

                    $application->setAttribute(
                        'display_name',
                        $applicantName !== '' ? $applicantName : $application->registration_number,
                    );
                    $application->setAttribute('status_label', $statusLabels[$status] ?? Str::headline($status));

                    return $application;
                });
            $pendingDocumentCount = DB::table('admission_application_documents')
                ->whereIn('status', ['submitted', 'pending', 'menunggu', 'under_review'])
                ->count();
            $pendingDocuments = DB::table('admission_application_documents')
                ->join('admission_applications', 'admission_applications.id', '=', 'admission_application_documents.admission_application_id')
                ->join('admission_applicants', 'admission_applicants.id', '=', 'admission_applications.admission_applicant_id')
                ->join('people', 'people.id', '=', 'admission_applicants.person_id')
                ->whereIn('admission_application_documents.status', ['submitted', 'pending', 'menunggu', 'under_review'])
                ->orderBy('admission_application_documents.submitted_at')
                ->orderBy('admission_application_documents.id')
                ->limit(5)
                ->get([
                    'admission_application_documents.id',
                    'admission_application_documents.document_type',
                    'admission_application_documents.status',
                    'admission_application_documents.submitted_at',
                    'admission_applications.registration_number',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $document): object {
                    $document->applicant_name = trim(implode(' ', array_filter([
                        $document->first_name,
                        $document->middle_name,
                        $document->last_name,
                    ])));

                    return $document;
                });
            $pendingReenrollmentCount = DB::table('admission_fee_summaries')
                ->whereIn('reenrollment_status', ['pending', 'menunggu'])
                ->count();
            $recentPayments = DB::table('admission_payments')
                ->join('admission_applications', 'admission_applications.id', '=', 'admission_payments.admission_application_id')
                ->join('admission_applicants', 'admission_applicants.id', '=', 'admission_applications.admission_applicant_id')
                ->join('people', 'people.id', '=', 'admission_applicants.person_id')
                ->orderByDesc('admission_payments.paid_on')
                ->orderByDesc('admission_payments.id')
                ->limit(5)
                ->get([
                    'admission_payments.id',
                    'admission_payments.receipt_number',
                    'admission_payments.transaction_type',
                    'admission_payments.total_amount',
                    'admission_payments.paid_on',
                    'admission_applications.registration_number',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $payment): object {
                    $payment->applicant_name = trim(implode(' ', array_filter([
                        $payment->first_name,
                        $payment->middle_name,
                        $payment->last_name,
                    ])));

                    return $payment;
                });
            $paymentCount = DB::table('admission_payments')->count();
            $shortcuts = [
                ['table' => 'admission_applications', 'label' => 'Data pendaftar', 'note' => 'Tinjau pendaftaran masuk', 'icon' => '01'],
                ['table' => 'admission_cycles', 'label' => 'Siklus penerimaan', 'note' => 'Atur periode penerimaan', 'icon' => '02'],
                ['table' => 'admission_periods', 'label' => 'Gelombang', 'note' => 'Kelola jadwal pendaftaran', 'icon' => '03'],
                ['table' => 'admission_programs', 'label' => 'Program dan kuota', 'note' => 'Atur daya tampung', 'icon' => '04'],
                ['table' => 'admission_application_documents', 'label' => 'Berkas verifikasi', 'note' => 'Tinjau dokumen pendaftar', 'icon' => '05'],
                ['table' => 'admission_fee_summaries', 'label' => 'Daftar ulang dan biaya', 'note' => 'Pantau kewajiban daftar ulang', 'icon' => '06'],
                ['table' => 'admission_payments', 'label' => 'Keuangan dan kuitansi', 'note' => 'Lihat transaksi penerimaan', 'icon' => '07'],
            ];

            return view('modules.admissions', [
                'moduleKey' => $module,
                'module' => $definition,
                'tableGroups' => $tableGroups,
                'stats' => $stats,
                'latestCycle' => $latestCycle,
                'programStats' => $programStats,
                'recentApplications' => $recentApplications,
                'pendingDocumentCount' => $pendingDocumentCount,
                'pendingDocuments' => $pendingDocuments,
                'pendingReenrollmentCount' => $pendingReenrollmentCount,
                'recentPayments' => $recentPayments,
                'paymentCount' => $paymentCount,
                'shortcuts' => $shortcuts,
            ]);
        }

        if ($module === 'internships' && ! $request->query->has('group')) {
            return $this->internshipDashboard($definition, $tableGroups);
        }

        if ($module === 'student-affairs' && ! $request->query->has('group')) {
            return $this->studentAffairsDashboard($definition, $tableGroups);
        }

        if ($module === 'academics' && ! $request->query->has('group')) {
            return $this->academicDashboard($definition, $tableGroups);
        }

        return view('modules.show', [
            'moduleKey' => $module,
            'module' => $definition,
            'tableGroups' => $tableGroups,
            'activeGroupSlug' => $activeGroupSlug,
            'activeGroup' => $tableGroups->firstWhere('slug', $activeGroupSlug),
        ]);
    }

    public function internshipHome(Request $request): View
    {
        return $this->show($request, 'internships');
    }

    public function examRecap(Request $request): View
    {
        $module = $this->moduleDefinition('exams');
        $filters = $request->validate([
            'exam_schedule_id' => ['nullable', 'integer', 'exists:exam_schedules,id'],
        ]);
        $schedules = DB::table('exam_schedules')
            ->orderByDesc('starts_at')
            ->get(['id', 'title']);
        $attemptQuery = DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->select([
                'exam_attempts.status',
                'exam_attempts.started_at',
                'exam_attempts.submitted_at',
                'exam_attempts.final_score',
                'exam_schedules.title',
                'subjects.name as subject_name',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ])
            ->when(
                isset($filters['exam_schedule_id']),
                fn (Builder $query) => $query->where('exam_schedules.id', $filters['exam_schedule_id']),
            )
            ->orderByDesc('exam_attempts.updated_at')
            ->orderByDesc('exam_attempts.id');
        $attempts = $attemptQuery
            ->paginate(25)
            ->withQueryString()
            ->through(function (object $attempt): object {
                $attempt->student_name = trim(implode(' ', array_filter([
                    $attempt->first_name,
                    $attempt->middle_name,
                    $attempt->last_name,
                ])));

                return $attempt;
            });

        return view('modules.exams.exam-recap', [
            'moduleKey' => 'exams',
            'module' => $module,
            'schedules' => $schedules,
            'attempts' => $attempts,
            'selectedScheduleId' => $filters['exam_schedule_id'] ?? null,
        ]);
    }

    private function examDashboard(array $module): View
    {
        $activeStatuses = ['active', 'aktif', 'published'];
        $periodSettings = DB::table('school_settings')
            ->whereIn('setting_key', ['academic_year_id', 'semester_id'])
            ->get(['setting_key', 'setting_value'])
            ->mapWithKeys(fn (object $setting): array => [
                $setting->setting_key => json_decode($setting->setting_value, true),
            ]);
        $activeAcademicYear = $periodSettings->get('academic_year_id')
            ? DB::table('academic_years')->where('id', $periodSettings->get('academic_year_id'))->first()
            : DB::table('academic_years')
                ->where('status', 'active')
                ->orderByDesc('starts_on')
                ->first();
        $activeSemester = $periodSettings->get('semester_id')
            ? DB::table('semesters')->where('id', $periodSettings->get('semester_id'))->first()
            : null;
        $schedules = DB::table('exam_schedules')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->whereIn('exam_schedules.visibility_status', $activeStatuses)
            ->where('exam_schedules.starts_at', '>=', now())
            ->orderBy('exam_schedules.starts_at')
            ->limit(5)
            ->get([
                'exam_schedules.id',
                'exam_schedules.title',
                'exam_schedules.exam_type',
                'exam_schedules.starts_at',
                'exam_schedules.ends_at',
                'exam_schedules.execution_status',
                'subjects.name as subject_name',
            ]);
        $pendingEssayCount = DB::table('exam_answers')
            ->join('exam_attempt_questions', 'exam_attempt_questions.id', '=', 'exam_answers.exam_attempt_question_id')
            ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_attempt_questions.exam_attempt_id')
            ->whereIn('exam_attempt_questions.question_type_snapshot', ['essay', 'esai', 'uraian'])
            ->whereNotNull('exam_attempts.submitted_at')
            ->whereNull('exam_answers.manual_score')
            ->count();
        $recentAttempts = DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->orderByDesc('exam_attempts.updated_at')
            ->orderByDesc('exam_attempts.id')
            ->limit(5)
            ->get([
                'exam_attempts.id',
                'exam_attempts.status',
                'exam_attempts.started_at',
                'exam_attempts.submitted_at',
                'exam_attempts.final_score',
                'exam_schedules.title as exam_title',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'student_profiles.student_number',
            ])
            ->map(function (object $attempt): object {
                $attempt->student_name = trim(implode(' ', array_filter([
                    $attempt->first_name,
                    $attempt->middle_name,
                    $attempt->last_name,
                ])));

                return $attempt;
            });

        return view('modules.exams.dashboard', [
            'moduleKey' => 'exams',
            'module' => $module,
            'activeAcademicYear' => $activeAcademicYear,
            'activeSemester' => $activeSemester,
            'questionCount' => DB::table('questions')->count(),
            'questionPackageCount' => DB::table('question_packages')->count(),
            'studentCount' => DB::table('student_profiles')->where('status', 'active')->count(),
            'teacherCount' => DB::table('teacher_profiles')->where('employment_status', 'active')->count(),
            'stats' => [
                [
                    'label' => 'Jadwal ditampilkan',
                    'value' => DB::table('exam_schedules')->whereIn('visibility_status', $activeStatuses)->count(),
                    'note' => 'Jadwal ujian yang aktif',
                    'icon' => '▣',
                ],
                [
                    'label' => 'Ujian berlangsung',
                    'value' => DB::table('exam_attempts')->whereIn('status', ['in_progress', 'berlangsung', 'started'])->count(),
                    'note' => 'Sesi siswa yang sedang berjalan',
                    'icon' => '◷',
                ],
                [
                    'label' => 'Esai perlu dinilai',
                    'value' => $pendingEssayCount,
                    'note' => 'Jawaban belum diberi nilai manual',
                    'icon' => '✎',
                ],
                [
                    'label' => 'Permintaan akses',
                    'value' => DB::table('exam_access_requests')->whereIn('status', ['menunggu', 'pending'])->count(),
                    'note' => 'Menunggu keputusan panitia',
                    'icon' => '⌑',
                ],
            ],
            'schedules' => $schedules,
            'recentAttempts' => $recentAttempts,
            'shortcuts' => [
                ['route' => 'modules.exams.schedules', 'label' => 'Jadwal ujian', 'note' => 'Atur asesmen dan peserta', 'icon' => '01'],
                ['route' => 'modules.exams.packages', 'label' => 'Paket soal', 'note' => 'Siapkan paket asesmen', 'icon' => '02'],
                ['route' => 'modules.exams.cards', 'label' => 'Kartu ujian', 'note' => 'Buat dan cetak token siswa', 'icon' => '03'],
                ['route' => 'modules.exams.rooms', 'label' => 'Penempatan ruangan', 'note' => 'Atur ruang peserta ujian', 'icon' => '04'],
                ['route' => 'modules.exams.supervision', 'label' => 'Pengawasan', 'note' => 'Atur izin guru pemantau', 'icon' => '05'],
                ['route' => 'modules.exams.access-requests', 'label' => 'Permintaan akses', 'note' => 'Tinjau pemulihan akses', 'icon' => '06'],
                ['route' => 'modules.exams.recap', 'label' => 'Rekapitulasi', 'note' => 'Lihat hasil dan nilai siswa', 'icon' => '07'],
            ],
        ]);
    }

    private function internshipDashboard(array $module, $tableGroups): View
    {
        $activePeriod = DB::table('pkl_periods')
            ->whereRaw('LOWER(status) IN (?, ?)', ['active', 'aktif'])
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->first();

        $unplacedStudentsQuery = DB::table('student_profiles')
            ->join('student_enrollments', 'student_enrollments.student_profile_id', '=', 'student_profiles.id')
            ->where('student_profiles.status', 'active')
            ->where('student_enrollments.status', 'active')
            ->whereNotExists(function ($query) use ($activePeriod): void {
                $query->selectRaw('1')
                    ->from('pkl_placements')
                    ->whereColumn('pkl_placements.student_profile_id', 'student_profiles.id')
                    ->whereRaw('LOWER(pkl_placements.status) IN (?, ?)', ['active', 'aktif']);
                if ($activePeriod) {
                    $query->where('pkl_placements.pkl_period_id', $activePeriod->id);
                }
            });
        $unplacedStudents = (clone $unplacedStudentsQuery)
            ->distinct()
            ->count('student_profiles.id');
        $unplacedStudentList = (clone $unplacedStudentsQuery)
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->orderBy('people.last_name')
            ->orderBy('people.first_name')
            ->limit(5)
            ->distinct()
            ->get([
                'student_profiles.id',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'classes.name as class_name',
            ])
            ->map(function (object $student): object {
                $student->student_name = trim(implode(' ', array_filter([
                    $student->first_name,
                    $student->middle_name,
                    $student->last_name,
                ])));

                return $student;
            });
        $activePlacementsQuery = DB::table('pkl_placements')
            ->whereRaw('LOWER(status) IN (?, ?)', ['active', 'aktif']);
        if ($activePeriod) {
            $activePlacementsQuery->where('pkl_period_id', $activePeriod->id);
        }
        $activePlacementCount = $activePlacementsQuery->count();
        $journalQueueQuery = DB::table('pkl_journal_entries')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_journal_entries.pkl_placement_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->whereRaw('LOWER(pkl_journal_entries.status) IN (?, ?, ?)', ['submitted', 'pending', 'menunggu']);
        if ($activePeriod) {
            $journalQueueQuery->where('pkl_placements.pkl_period_id', $activePeriod->id);
        }
        $journalQueue = $journalQueueQuery
            ->orderBy('pkl_journal_entries.activity_date')
            ->orderBy('pkl_journal_entries.id')
            ->limit(5)
            ->get([
                'pkl_journal_entries.id',
                'pkl_journal_entries.title',
                'pkl_journal_entries.activity_date',
                'pkl_journal_entries.status',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'pkl_places.name as place_name',
            ])
            ->map(function (object $journal): object {
                $journal->student_name = trim(implode(' ', array_filter([
                    $journal->first_name,
                    $journal->middle_name,
                    $journal->last_name,
                ])));

                return $journal;
            });
        $attendanceTodayQuery = DB::table('pkl_attendance_records')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_attendance_records.pkl_placement_id')
            ->whereDate('pkl_attendance_records.attendance_date', now()->toDateString());
        $gradeQueueQuery = DB::table('pkl_grades')->whereNull('published_at');
        if ($activePeriod) {
            $attendanceTodayQuery->where('pkl_placements.pkl_period_id', $activePeriod->id);
            $gradeQueueQuery->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_grades.pkl_placement_id')
                ->where('pkl_placements.pkl_period_id', $activePeriod->id);
        }
        $recentPlacements = DB::table('pkl_placements')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->join('pkl_periods', 'pkl_periods.id', '=', 'pkl_placements.pkl_period_id')
            ->orderByDesc('pkl_placements.created_at')
            ->orderByDesc('pkl_placements.id')
            ->limit(5)
            ->get([
                'pkl_placements.id',
                'pkl_placements.status',
                'pkl_placements.starts_on',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'pkl_places.name as place_name',
                'pkl_periods.name as period_name',
            ])
            ->map(function (object $placement): object {
                $placement->student_name = trim(implode(' ', array_filter([
                    $placement->first_name,
                    $placement->middle_name,
                    $placement->last_name,
                ])));

                return $placement;
            });

        return view('modules.internships', [
            'moduleKey' => 'internships',
            'module' => $module,
            'tableGroups' => $tableGroups,
            'activePeriod' => $activePeriod,
            'unplacedStudents' => $unplacedStudents,
            'unplacedStudentList' => $unplacedStudentList,
            'activePlacementCount' => $activePlacementCount,
            'placeCount' => DB::table('pkl_places')->where('is_active', true)->count(),
            'mentorCount' => DB::table('pkl_mentors')->where('is_active', true)->count(),
            'pendingJournalCount' => (clone $journalQueueQuery)->count('pkl_journal_entries.id'),
            'journalQueue' => $journalQueue,
            'attendanceToday' => $attendanceTodayQuery->count(),
            'gradeQueueCount' => $gradeQueueQuery->count(),
            'recentPlacements' => $recentPlacements,
            'shortcuts' => [
                ['page' => 'placements', 'label' => 'Penempatan siswa', 'note' => 'Atur peserta, mitra, dan pembimbing', 'icon' => '01'],
                ['page' => 'periods', 'label' => 'Periode PKL', 'note' => 'Kelola rentang kegiatan', 'icon' => '02'],
                ['page' => 'places', 'label' => 'Tempat praktik', 'note' => 'Kelola mitra dan jadwal praktik', 'icon' => '03'],
                ['page' => 'journals', 'label' => 'Jurnal kegiatan', 'note' => 'Tinjau jurnal siswa', 'icon' => '04'],
            ],
        ]);
    }

    private function studentAffairsDashboard(array $module, $tableGroups): View
    {
        $today = now()->toDateString();
        $studentCount = DB::table('student_profiles')->where('status', 'active')->count();
        $presentCount = DB::table('student_attendance_records')
            ->whereDate('recorded_on', $today)
            ->whereIn('status', ['present', 'late', 'hadir', 'terlambat'])
            ->distinct()
            ->count('student_profile_id');
        $teacherCount = DB::table('teacher_profiles')->where('employment_status', 'active')->count();
        $classCount = DB::table('classes')->where('status', 'active')->count();
        $classesWithoutHomeroom = DB::table('classes')
            ->where('status', 'active')
            ->whereNotExists(function ($query) use ($today): void {
                $query->selectRaw('1')
                    ->from('homeroom_assignments')
                    ->whereColumn('homeroom_assignments.class_id', 'classes.id')
                    ->where('homeroom_assignments.status', 'active')
                    ->where('homeroom_assignments.starts_on', '<=', $today)
                    ->where(function ($query) use ($today): void {
                        $query->whereNull('homeroom_assignments.ends_on')
                            ->orWhere('homeroom_assignments.ends_on', '>=', $today);
                    });
            })
            ->count();
        $teachersWithoutAccount = DB::table('teacher_profiles')
            ->where('employment_status', 'active')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('users')
                    ->whereColumn('users.person_id', 'teacher_profiles.person_id');
            })
            ->count();
        $inactiveUserCount = DB::table('users')->where('is_active', false)->count();
        $activeAssignmentCount = DB::table('student_assignments')
            ->where('status', 'active')
            ->where('deadline_at', '>=', now())
            ->count();
        $pendingLeaveCount = DB::table('student_leave_requests')
            ->whereIn('status', ['pending', 'menunggu'])
            ->count();
        $pendingViolationCount = DB::table('student_violations')
            ->whereIn('handling_status', ['processing', 'pending', 'menunggu'])
            ->count();
        $pendingSubmissionCount = DB::table('student_assignment_submissions')
            ->whereIn('status', ['submitted', 'pending', 'menunggu'])
            ->count();
        $pendingLeaves = DB::table('student_leave_requests')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_leave_requests.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->whereIn('student_leave_requests.status', ['pending', 'menunggu'])
            ->orderBy('student_leave_requests.starts_on')
            ->orderBy('student_leave_requests.id')
            ->limit(5)
            ->get([
                'student_leave_requests.id',
                'student_leave_requests.leave_type',
                'student_leave_requests.starts_on',
                'student_leave_requests.ends_on',
                'student_leave_requests.status',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ])
            ->map(function (object $request): object {
                $request->student_name = trim(implode(' ', array_filter([
                    $request->first_name,
                    $request->middle_name,
                    $request->last_name,
                ])));

                return $request;
            });
        $attendanceRate = $studentCount > 0
            ? (int) round(($presentCount / $studentCount) * 100)
            : 0;

        return view('modules.student-affairs', [
            'moduleKey' => 'student-affairs',
            'module' => $module,
            'tableGroups' => $tableGroups,
            'stats' => [
                ['label' => 'Siswa aktif', 'value' => $studentCount, 'note' => 'Profil siswa aktif', 'icon' => '♙'],
                ['label' => 'Hadir hari ini', 'value' => $presentCount, 'note' => $attendanceRate.'% dari siswa aktif', 'icon' => '✓'],
                ['label' => 'Izin menunggu', 'value' => $pendingLeaveCount, 'note' => 'Perlu ditinjau petugas', 'icon' => '◷'],
                ['label' => 'Tindak lanjut kasus', 'value' => $pendingViolationCount, 'note' => 'Catatan pembinaan terbuka', 'icon' => '!'],
            ],
            'attendanceRate' => $attendanceRate,
            'teacherCount' => $teacherCount,
            'classCount' => $classCount,
            'activeAssignmentCount' => $activeAssignmentCount,
            'pendingSubmissionCount' => $pendingSubmissionCount,
            'priorities' => [
                [
                    'label' => 'Kelas tanpa wali kelas',
                    'count' => $classesWithoutHomeroom,
                    'note' => 'Periksa penugasan wali kelas yang berlaku.',
                    'module' => 'core',
                    'table' => 'classes',
                ],
                [
                    'label' => 'Guru aktif tanpa akun',
                    'count' => $teachersWithoutAccount,
                    'note' => 'Hubungkan akun agar guru dapat mengakses layanan.',
                    'module' => 'core',
                    'table' => 'teacher_profiles',
                ],
                [
                    'label' => 'Akun nonaktif',
                    'count' => $inactiveUserCount,
                    'note' => 'Tinjau status akses akun warga sekolah.',
                    'module' => 'core',
                    'table' => 'users',
                ],
                [
                    'label' => 'Pengumpulan menunggu penilaian',
                    'count' => $pendingSubmissionCount,
                    'note' => 'Tinjau tugas yang sudah dikumpulkan siswa.',
                    'module' => 'student-affairs',
                    'table' => 'student_assignment_submissions',
                ],
            ],
            'activeAnnouncements' => DB::table('announcements')
                ->where('status', 'published')
                ->where(function ($query) use ($today): void {
                    $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today);
                })
                ->orderByDesc('published_at')
                ->limit(3)
                ->get(['id', 'title', 'published_at']),
            'pendingLeaves' => $pendingLeaves,
            'shortcuts' => [
                ['table' => 'student_attendance_records', 'label' => 'Presensi siswa', 'note' => 'Pantau kehadiran harian', 'icon' => '01'],
                ['table' => 'student_leave_requests', 'label' => 'Permohonan izin', 'note' => 'Tinjau pengajuan siswa', 'icon' => '02'],
                ['table' => 'student_violations', 'label' => 'Pembinaan siswa', 'note' => 'Tindak lanjuti pelanggaran', 'icon' => '03'],
                ['table' => 'student_assignments', 'label' => 'Tugas siswa', 'note' => 'Kelola tugas dan pengumpulan', 'icon' => '04'],
            ],
        ]);
    }

    private function academicDashboard(array $module, $tableGroups): View
    {
        $periodSettings = DB::table('school_settings')
            ->whereIn('setting_key', ['academic_year_id', 'semester_id'])
            ->get(['setting_key', 'setting_value'])
            ->mapWithKeys(fn (object $setting): array => [
                $setting->setting_key => json_decode($setting->setting_value, true),
            ]);
        $activeAcademicYear = $periodSettings->get('academic_year_id')
            ? DB::table('academic_years')->where('id', $periodSettings->get('academic_year_id'))->first()
            : DB::table('academic_years')
                ->where('status', 'active')
                ->orderByDesc('starts_on')
                ->first();
        $activeSemester = $periodSettings->get('semester_id')
            ? DB::table('semesters')->where('id', $periodSettings->get('semester_id'))->first()
            : null;
        $today = now()->toDateString();
        $todaySchedules = DB::table('academic_schedules')
            ->join('subjects', 'subjects.id', '=', 'academic_schedules.subject_id')
            ->join('classes', 'classes.id', '=', 'academic_schedules.class_id')
            ->join('teacher_profiles', 'teacher_profiles.id', '=', 'academic_schedules.teacher_profile_id')
            ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'academic_schedules.room_id')
            ->where('academic_schedules.day_of_week', now()->dayOfWeekIso)
            ->where('academic_schedules.status', 'active')
            ->orderBy('academic_schedules.starts_at')
            ->orderBy('academic_schedules.lesson_period')
            ->limit(6)
            ->get([
                'academic_schedules.id',
                'academic_schedules.starts_at',
                'academic_schedules.ends_at',
                'academic_schedules.time_label',
                'academic_schedules.lesson_period',
                'subjects.name as subject_name',
                'classes.name as class_name',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'rooms.name as room_name',
            ])
            ->map(function (object $schedule): object {
                $schedule->teacher_name = trim(implode(' ', array_filter([
                    $schedule->first_name,
                    $schedule->middle_name,
                    $schedule->last_name,
                ])));

                return $schedule;
            });
        $journalCount = DB::table('academic_teaching_journals')
            ->whereDate('journal_date', $today)
            ->count();
        $studentAttendanceCount = DB::table('academic_student_attendance_records')
            ->whereDate('recorded_on', $today)
            ->count();
        $teacherAttendanceCount = DB::table('academic_teacher_attendance_records')
            ->whereDate('recorded_on', $today)
            ->count();
        $activeDutyCount = DB::table('academic_duty_rosters')
            ->where('day_of_week', now()->dayOfWeekIso)
            ->where('status', 'active')
            ->count();
        $recentJournals = DB::table('academic_teaching_journals')
            ->join('teacher_profiles', 'teacher_profiles.id', '=', 'academic_teaching_journals.teacher_profile_id')
            ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
            ->join('classes', 'classes.id', '=', 'academic_teaching_journals.class_id')
            ->join('subjects', 'subjects.id', '=', 'academic_teaching_journals.subject_id')
            ->orderByDesc('academic_teaching_journals.journal_date')
            ->orderByDesc('academic_teaching_journals.id')
            ->limit(5)
            ->get([
                'academic_teaching_journals.id',
                'academic_teaching_journals.journal_date',
                'academic_teaching_journals.competency_summary',
                'classes.name as class_name',
                'subjects.name as subject_name',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ]);

        return view('modules.academics', [
            'moduleKey' => 'academics',
            'module' => $module,
            'tableGroups' => $tableGroups,
            'activeAcademicYear' => $activeAcademicYear,
            'activeSemester' => $activeSemester,
            'todaySchedules' => $todaySchedules,
            'recentJournals' => $recentJournals,
            'stats' => [
                ['label' => 'Jadwal hari ini', 'value' => $todaySchedules->count(), 'note' => 'Kelas dan mata pelajaran', 'icon' => '◷'],
                ['label' => 'Presensi pembelajaran', 'value' => $studentAttendanceCount, 'note' => 'Catatan siswa hari ini', 'icon' => '✓'],
                ['label' => 'Presensi guru', 'value' => $teacherAttendanceCount, 'note' => 'Catatan kehadiran hari ini', 'icon' => '♙'],
                ['label' => 'Jurnal mengajar', 'value' => $journalCount, 'note' => 'Jurnal tercatat hari ini', 'icon' => '▤'],
            ],
            'activeDutyCount' => $activeDutyCount,
            'shortcuts' => [
                ['table' => 'academic_schedules', 'label' => 'Jadwal pembelajaran', 'note' => 'Kelola jadwal kelas dan guru', 'icon' => '01'],
                ['table' => 'academic_student_attendance_records', 'label' => 'Presensi siswa', 'note' => 'Catatan kehadiran pembelajaran', 'icon' => '02'],
                ['table' => 'academic_teacher_attendance_records', 'label' => 'Presensi guru', 'note' => 'Pantau kehadiran guru', 'icon' => '03'],
                ['table' => 'academic_teaching_journals', 'label' => 'Jurnal mengajar', 'note' => 'Lihat pelaksanaan pembelajaran', 'icon' => '04'],
                ['table' => 'academic_duty_rosters', 'label' => 'Piket guru', 'note' => 'Kelola jadwal piket dan pengganti', 'icon' => '05'],
            ],
        ]);
    }

    public function records(Request $request, string $module, string $table): View
    {
        $resource = $this->resourceDefinition($module, $table);
        if ($module === 'exams' && $table === 'questions') {
            return $this->examQuestions($request, $resource);
        }

        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $columns = $this->displayColumns($table);
        $primaryKey = $this->primaryKey($table);
        $searchColumns = collect($columns)
            ->filter(fn (array $column): bool => in_array($column['type_name'], ['varchar', 'char', 'text'], true))
            ->pluck('name')
            ->all();
        $query = DB::table($table);
        $search = trim((string) $request->query('q', ''));

        if ($search !== '' && $searchColumns !== []) {
            $query->where(function (Builder $builder) use ($searchColumns, $search): void {
                foreach ($searchColumns as $column) {
                    $builder->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        $records = $query->orderByDesc($primaryKey)->paginate(15)->withQueryString();
        $records->getCollection()->transform(function (object $record) use ($table, $columns): object {
            $record->display_values = collect($columns)
                ->mapWithKeys(fn (array $column): array => [
                    $column['name'] => $this->displayValue($table, $column['name'], $record->{$column['name']} ?? null),
                ])
                ->all();

            return $record;
        });

        return view('modules.records.index', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'columns' => $columns,
            'primaryKey' => $primaryKey,
            'records' => $records,
            'search' => $search,
            'workspaceGroup' => $workspaceGroup,
            'groupSubpages' => $this->groupSubpages($module, $workspaceGroup, $table),
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'createUrl' => $this->resourceUrl('modules.records.create', $module, $table, $workspaceGroup),
        ]);
    }

    private function examQuestions(Request $request, array $resource): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'id_bidang' => ['nullable', 'integer', 'exists:subjects,id'],
            'id_pembuat' => ['nullable', 'integer', 'exists:teacher_profiles,id'],
            'tipe_soal' => ['nullable', Rule::in(['pilihan_ganda', 'esai', 'benar_salah'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 10);
        $questionsQuery = DB::table('questions')
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->join('teacher_profiles', 'teacher_profiles.id', '=', 'questions.created_by')
            ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
            ->select([
                'questions.id',
                'questions.content',
                'questions.question_type',
                'subjects.name as subject_name',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ])
            ->when(
                $filters['cari'] ?? null,
                fn (Builder $query, string $search) => $query->where('questions.content', 'like', '%'.$search.'%'),
            )
            ->when(
                $filters['id_bidang'] ?? null,
                fn (Builder $query, int $subjectId) => $query->where('questions.subject_id', $subjectId),
            )
            ->when(
                $filters['id_pembuat'] ?? null,
                fn (Builder $query, int $teacherId) => $query->where('questions.created_by', $teacherId),
            )
            ->when(
                $filters['tipe_soal'] ?? null,
                fn (Builder $query, string $type) => $query->whereIn('questions.question_type', match ($type) {
                    'pilihan_ganda' => ['pilihan_ganda', 'multiple_choice'],
                    'esai' => ['esai', 'essay'],
                    'benar_salah' => ['benar_salah', 'true_false'],
                }),
            );
        $questions = $questionsQuery
            ->orderByDesc('questions.id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (object $question): object {
                $question->teacher_name = trim(implode(' ', array_filter([
                    $question->first_name,
                    $question->middle_name,
                    $question->last_name,
                ])));

                return $question;
            });

        return view('modules.exams.exam-questions', [
            'module' => $this->moduleDefinition('exams'),
            'moduleKey' => 'exams',
            'resource' => $resource,
            'questions' => $questions,
            'subjects' => DB::table('subjects')->orderBy('name')->get(['id', 'name']),
            'teachers' => DB::table('teacher_profiles')
                ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->orderBy('people.first_name')
                ->get([
                    'teacher_profiles.id',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(fn (object $teacher): object => tap($teacher, function (object $teacher): void {
                    $teacher->name = trim(implode(' ', array_filter([
                        $teacher->first_name,
                        $teacher->middle_name,
                        $teacher->last_name,
                    ])));
                })),
            'filters' => $filters,
            'hasFilters' => collect($filters)->contains(fn (mixed $value): bool => $value !== null && $value !== ''),
            'perPage' => $perPage,
            'stats' => [
                'total' => DB::table('questions')->count(),
                'multiple_choice' => DB::table('questions')->whereIn('question_type', ['pilihan_ganda', 'multiple_choice'])->count(),
                'essay' => DB::table('questions')->whereIn('question_type', ['esai', 'essay'])->count(),
                'true_false' => DB::table('questions')->whereIn('question_type', ['benar_salah', 'true_false'])->count(),
            ],
            'indexUrl' => route('modules.records.index', ['exams', 'questions']),
            'createUrl' => route('modules.exams.questions.create'),
            'packageUrl' => route('modules.exams.packages'),
        ]);
    }

    public function create(Request $request, string $module, string $table): View
    {
        if ($module === 'exams' && $table === 'questions') {
            return app(ExamPagesController::class)->questionForm();
        }
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));

        return view('modules.records.form', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'fields' => $this->formFields($table),
            'record' => null,
            'recordKey' => null,
            'workspaceGroup' => $workspaceGroup,
            'groupSubpages' => $this->groupSubpages($module, $workspaceGroup, $table),
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'formAction' => $this->resourceUrl('modules.records.store', $module, $table, $workspaceGroup),
        ]);
    }

    public function store(Request $request, string $module, string $table): RedirectResponse
    {
        if ($module === 'exams' && $table === 'questions') {
            return app(ExamPagesController::class)->storeQuestion($request);
        }
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $values = $this->validatedValues($request, $table);

        if ($table === 'school_profile' && DB::table($table)->exists()) {
            return back()->withInput()->withErrors([
                'record' => 'Identitas sekolah hanya dapat memiliki satu data.',
            ]);
        }

        try {
            $this->persist($table, $values);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'record' => 'Data tidak dapat disimpan. Periksa nilai unik dan relasi yang dipilih.',
            ]);
        }

        return redirect()
            ->to($this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup))
            ->with('success', $resource['label'].' berhasil ditambahkan.');
    }

    public function record(Request $request, string $module, string $table, string $record): View
    {
        if ($module === 'exams' && $table === 'questions') {
            return app(ExamPagesController::class)->showQuestion((int) $record);
        }
        $resource = $this->resourceDefinition($module, $table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $data = $this->findRecord($table, $record);

        return view('modules.records.show', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'fields' => $this->recordFields($table, $data),
            'record' => $data,
            'recordKey' => $record,
            'editable' => $this->isEditable($table),
            'workspaceGroup' => $workspaceGroup,
            'groupSubpages' => $this->groupSubpages($module, $workspaceGroup, $table),
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'editUrl' => $this->resourceUrl('modules.records.edit', $module, $table, $workspaceGroup, $record),
        ]);
    }

    public function edit(Request $request, string $module, string $table, string $record): View
    {
        if ($module === 'exams' && $table === 'questions') {
            return app(ExamPagesController::class)->questionForm((int) $record);
        }
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $data = $this->findRecord($table, $record);

        return view('modules.records.form', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'fields' => $this->formFields($table, $data),
            'record' => $data,
            'recordKey' => $record,
            'workspaceGroup' => $workspaceGroup,
            'groupSubpages' => $this->groupSubpages($module, $workspaceGroup, $table),
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'formAction' => $this->resourceUrl('modules.records.update', $module, $table, $workspaceGroup, $record),
        ]);
    }

    public function update(Request $request, string $module, string $table, string $record): RedirectResponse
    {
        if ($module === 'exams' && $table === 'questions') {
            return app(ExamPagesController::class)->updateQuestion($request, (int) $record);
        }
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $this->findRecord($table, $record);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $values = $this->validatedValues($request, $table, $record);

        try {
            $this->persist($table, $values, $record);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'record' => 'Perubahan tidak dapat disimpan. Periksa nilai unik dan relasi yang dipilih.',
            ]);
        }

        return redirect()
            ->to($this->resourceUrl('modules.records.show', $module, $table, $workspaceGroup, $record))
            ->with('success', $resource['label'].' berhasil diperbarui.');
    }

    private function workspaceGroup(string $module, ?string $table = null, mixed $requestedGroup = null): ?string
    {
        $groups = config("modules.table_groups.{$module}", []);
        if ($groups === []) {
            return null;
        }

        $groupSlugs = collect($groups)->keys()->map(fn (string $name): string => Str::slug($name));

        if (is_string($requestedGroup) && $groupSlugs->contains($requestedGroup)) {
            return $requestedGroup;
        }

        if ($table !== null) {
            foreach ($groups as $name => $tables) {
                if (in_array($table, $tables, true)) {
                    return Str::slug($name);
                }
            }
        }

        return $groupSlugs->first();
    }

    private function groupSubpages(string $module, ?string $groupSlug, string $table): array
    {
        $groups = config("modules.table_groups.{$module}", []);
        $groupName = collect(array_keys($groups))
            ->first(fn (string $name): bool => Str::slug($name) === $groupSlug);
        $tableKeys = $groupName ? $groups[$groupName] : [];
        $tableLabels = config("modules.domains.{$module}.tables", []);

        if (! in_array($table, $tableKeys, true)) {
            return ['name' => null, 'items' => collect()];
        }

        return [
            'name' => $groupName,
            'items' => collect($tableKeys)
                ->filter(fn (string $table): bool => isset($tableLabels[$table]))
                ->map(fn (string $table): array => [
                    'table' => $table,
                    'label' => $tableLabels[$table],
                ])
                ->values(),
        ];
    }

    private function workspaceUrl(string $module, ?string $group): string
    {
        $url = route('modules.show', $module);

        return $group
            ? $url.'?'.http_build_query(['group' => $group])
            : $url;
    }

    private function resourceUrl(
        string $routeName,
        string $module,
        string $table,
        ?string $group,
        ?string $record = null,
    ): string {
        $parameters = [$module, $table];
        if ($record !== null) {
            $parameters[] = $record;
        }

        $url = route($routeName, $parameters);

        return $group
            ? $url.'?'.http_build_query(['group' => $group])
            : $url;
    }

    private function moduleDefinition(string $module): array
    {
        $definition = config("modules.domains.{$module}");
        abort_unless(is_array($definition), 404);

        if ($module !== 'system') {
            abort_unless(Schema::hasTable('modules') && Schema::hasTable('school_modules'), 503, 'Status modul belum tersedia.');
            $isEnabled = DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('modules.module_key', $module)
                ->where('school_modules.is_enabled', true)
                ->exists();
            abort_unless($isEnabled, 403, 'Modul ini sedang nonaktif.');
        }

        return $definition;
    }

    private function resourceDefinition(string $module, string $table): array
    {
        $definition = $this->moduleDefinition($module);
        abort_unless(isset($definition['tables'][$table]), 404);
        abort_if(in_array($table, config("modules.domains.{$module}.internal_tables", []), true), 404);
        abort_unless(Schema::hasTable($table), 503, 'Struktur basis data belum tersedia. Jalankan migrasi sebelum membuka modul ini.');

        return [
            'table' => $table,
            'label' => $definition['tables'][$table],
            'editable' => $this->isEditable($table),
        ];
    }

    private function isEditable(string $table): bool
    {
        if (! in_array($table, config('modules.editable_tables', []), true)) {
            return false;
        }

        return ! collect(Schema::getForeignKeys($table))
            ->contains(fn (array $foreignKey): bool => count($foreignKey['columns']) > 1);
    }

    private function ensureEditable(string $table): void
    {
        abort_unless($this->isEditable($table), 403, 'Data pada bagian ini hanya dapat dilihat.');
    }

    private function primaryKey(string $table): string
    {
        $primaryIndex = collect(Schema::getIndexes($table))
            ->first(fn (array $index): bool => $index['primary']);

        abort_unless(
            $primaryIndex && count($primaryIndex['columns']) === 1,
            500,
            'Data modul memerlukan primary key satu kolom.',
        );

        return $primaryIndex['columns'][0];
    }

    private function findRecord(string $table, string $record): object
    {
        $data = DB::table($table)->where($this->primaryKey($table), $record)->first();
        abort_unless($data, 404);

        return $data;
    }

    private function displayColumns(string $table): array
    {
        $columns = collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], config('modules.hidden_columns', []), true))
            ->reject(fn (array $column): bool => in_array($column['name'], ['created_at', 'updated_at'], true))
            ->map(fn (array $column): array => $column + [
                'is_boolean' => $this->isBooleanColumn($column),
                'label' => $this->fieldLabel($column['name']),
            ]);
        $priorities = self::DISPLAY_COLUMN_PRIORITIES[$table] ?? [];
        if ($priorities !== []) {
            $ordered = collect($priorities)
                ->map(fn (string $name): ?array => $columns->first(fn (array $column): bool => $column['name'] === $name))
                ->filter()
                ->values();
            $columns = $ordered->concat($columns->reject(
                fn (array $column): bool => in_array($column['name'], $priorities, true),
            ));
        }

        return $columns
            ->take($priorities === [] ? 5 : 6)
            ->values()
            ->all();
    }

    private function displayValue(string $table, string $column, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $translated = $this->translatedDisplayValue($column, $value);
        if ($translated !== null) {
            return $translated;
        }

        $foreignKey = $this->foreignKeyForColumn($table, $column);
        if (! $foreignKey) {
            return $value;
        }

        $foreignTable = $foreignKey['foreign_table'];
        $foreignColumnIndex = array_search($column, $foreignKey['columns'], true);
        $foreignKeyColumn = $foreignKey['foreign_columns'][$foreignColumnIndex] ?? $foreignKey['foreign_columns'][0];
        $label = $this->relationLabel($foreignTable, $foreignKeyColumn, $value);

        return $label ?? 'Data tidak ditemukan (#'.$value.')';
    }

    private function translatedDisplayValue(string $column, mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $key = Str::lower((string) $value);
        $translations = [
            'leave_type' => [
                'permission' => 'Izin',
                'sick' => 'Sakit',
                'dispensation' => 'Dispensasi',
            ],
            'category' => [
                'minor' => 'Ringan',
                'moderate' => 'Sedang',
                'major' => 'Berat',
            ],
            'role' => [
                'member' => 'Anggota',
                'leader' => 'Ketua',
                'chair' => 'Ketua',
                'secretary' => 'Sekretaris',
                'treasurer' => 'Bendahara',
            ],
            'level' => [
                'school' => 'Sekolah',
                'district' => 'Kabupaten/Kota',
                'province' => 'Provinsi',
                'national' => 'Nasional',
                'international' => 'Internasional',
            ],
            'handling_status' => [
                'processing' => 'Diproses',
                'referred' => 'Dirujuk',
                'resolved' => 'Selesai',
                'completed' => 'Selesai',
            ],
            'assignment_nature' => [
                'individual' => 'Individu',
                'group' => 'Kelompok',
            ],
            'submission_type' => [
                'online' => 'Daring',
                'offline' => 'Luring',
            ],
            'service_type' => [
                'academic' => 'Akademik',
                'career' => 'Karier',
                'personal' => 'Pribadi',
                'social' => 'Sosial',
                'individual_counseling' => 'Konseling individual',
            ],
            'status' => [
                'active' => 'Aktif',
                'inactive' => 'Tidak aktif',
                'pending' => 'Menunggu',
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                'draft' => 'Draf',
                'published' => 'Diterbitkan',
                'present' => 'Hadir',
                'late' => 'Terlambat',
                'absent' => 'Alpa',
                'scheduled' => 'Terjadwal',
                'in_progress' => 'Berlangsung',
                'submitted' => 'Dikirim',
                'graded' => 'Dinilai',
                'completed' => 'Selesai',
                'cancelled' => 'Dibatalkan',
                'processing' => 'Diproses',
                'resolved' => 'Selesai',
                'referred' => 'Dirujuk',
            ],
        ];

        return $translations[$column][$key] ?? null;
    }

    private function foreignKeyForColumn(string $table, string $column): ?array
    {
        $foreignKeys = collect(Schema::getForeignKeys($table));
        $single = $foreignKeys
            ->first(fn (array $key): bool => count($key['columns']) === 1 && $key['columns'][0] === $column);
        if ($single) {
            return $single;
        }

        return $foreignKeys
            ->first(fn (array $key): bool => in_array($column, $key['columns'], true));
    }

    private function relationLabel(string $table, string $key, mixed $value): ?string
    {
        $cacheKey = $table.'.'.$key.'.'.$value;
        if (array_key_exists($cacheKey, $this->relationLabelCache)) {
            return $this->relationLabelCache[$cacheKey];
        }

        $row = $this->relationQuery($table, $key)
            ->where($table.'.'.$key, $value)
            ->first();
        $label = $row ? $this->relationLabelFromRow($table, $row, $key) : null;
        $this->relationLabelCache[$cacheKey] = $label;

        return $label;
    }

    private function relationQuery(string $table, string $key): Builder
    {
        if ($table === 'student_profiles') {
            return DB::table('student_profiles')
                ->leftJoin('people as student_people', 'student_people.id', '=', 'student_profiles.person_id')
                ->select([
                    'student_profiles.id',
                    'student_profiles.student_number',
                    'student_people.first_name',
                    'student_people.middle_name',
                    'student_people.last_name',
                ]);
        }

        if ($table === 'teacher_profiles') {
            return DB::table('teacher_profiles')
                ->leftJoin('people as teacher_people', 'teacher_people.id', '=', 'teacher_profiles.person_id')
                ->select([
                    'teacher_profiles.id',
                    'teacher_profiles.employee_number',
                    'teacher_people.first_name',
                    'teacher_people.middle_name',
                    'teacher_people.last_name',
                ]);
        }

        if ($table === 'staff_profiles') {
            return DB::table('staff_profiles')
                ->leftJoin('people as staff_people', 'staff_people.id', '=', 'staff_profiles.person_id')
                ->select([
                    'staff_profiles.id',
                    'staff_profiles.employee_number',
                    'staff_people.first_name',
                    'staff_people.middle_name',
                    'staff_people.last_name',
                ]);
        }

        if ($table === 'student_enrollments') {
            return DB::table('student_enrollments')
                ->leftJoin('student_profiles as enrollment_students', 'enrollment_students.id', '=', 'student_enrollments.student_profile_id')
                ->leftJoin('people as enrollment_people', 'enrollment_people.id', '=', 'enrollment_students.person_id')
                ->leftJoin('classes as enrollment_classes', 'enrollment_classes.id', '=', 'student_enrollments.class_id')
                ->select([
                    'student_enrollments.id',
                    'student_enrollments.student_profile_id',
                    'enrollment_students.student_number',
                    'enrollment_people.first_name',
                    'enrollment_people.middle_name',
                    'enrollment_people.last_name',
                    'enrollment_classes.name as class_name',
                ]);
        }

        $columns = Schema::getColumnListing($table);
        $labelColumns = collect(['name', 'title', 'code', 'email', 'original_name', 'first_name', 'leave_type', 'status', 'recorded_on', 'scheduled_at', 'service_type', 'description', 'occurred_on'])
            ->filter(fn (string $column): bool => in_array($column, $columns, true))
            ->all();

        return DB::table($table)->select(array_values(array_unique([$key, ...$labelColumns])));
    }

    private function relationLabelFromRow(string $table, object $row, string $key): string
    {
        $personName = trim(implode(' ', array_filter([
            $row->first_name ?? null,
            $row->middle_name ?? null,
            $row->last_name ?? null,
        ])));

        if (in_array($table, ['student_profiles', 'teacher_profiles', 'staff_profiles'], true)) {
            $identifier = $table === 'student_profiles'
                ? ($row->student_number ?? null)
                : ($row->employee_number ?? null);

            return trim($personName.($identifier ? ' · '.$identifier : ''));
        }

        if ($table === 'student_enrollments') {
            return trim($personName.($row->class_name ? ' · '.$row->class_name : '').($row->student_number ? ' · '.$row->student_number : ''));
        }

        if ($table === 'users') {
            return trim(($row->name ?? '').($row->email ? ' · '.$row->email : ''));
        }

        if ($table === 'roles') {
            $roleLabels = [
                'Administrator' => 'Administrator',
                'Teacher' => 'Guru',
                'Student' => 'Siswa',
                'Counselor' => 'Konselor',
                'PklMentor' => 'Pembimbing PKL',
                'PklCoordinator' => 'Koordinator PKL',
            ];

            return $roleLabels[$row->name ?? ''] ?? ($row->name ?? '#'.$row->{$key});
        }

        if ($table === 'counseling_sessions') {
            $scheduled = $row->scheduled_at ? Carbon::parse($row->scheduled_at)->format(config('app.date_format', 'd/m/Y').' H:i') : '';

            return trim($scheduled.($row->service_type ? ' · '.$row->service_type : ''));
        }

        foreach (['name', 'title', 'code', 'email', 'original_name', 'leave_type', 'status', 'description'] as $candidate) {
            if (! empty($row->{$candidate})) {
                $label = (string) $row->{$candidate};
                if ($candidate === 'description') {
                    $label = Str::limit($label, 70);
                }

                return $label;
            }
        }

        return '#'.$row->{$key};
    }

    private function recordFields(string $table, object $record): array
    {
        return collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], config('modules.hidden_columns', []), true))
            ->map(fn (array $column): array => [
                'name' => $column['name'],
                'label' => $this->fieldLabel($column['name']),
                'value' => $this->displayValue($table, $column['name'], $record->{$column['name']} ?? null),
                'json' => $this->isJsonColumn($column),
                'type_name' => strtolower($column['type_name']),
            ])
            ->values()
            ->all();
    }

    private function formFields(string $table, ?object $record = null): array
    {
        $foreignKeys = collect(Schema::getForeignKeys($table))
            ->filter(fn (array $key): bool => count($key['columns']) === 1)
            ->keyBy(fn (array $key): string => $key['columns'][0]);

        return collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], [
                'id',
                'created_at',
                'updated_at',
                ...config('modules.hidden_columns', []),
            ], true))
            ->reject(fn (array $column): bool => ! empty($column['generation']))
            ->map(function (array $column) use ($record, $foreignKeys): array {
                $name = $column['name'];
                $foreignKey = $foreignKeys->get($name);
                $default = $this->normaliseDefault($column['default']);
                $value = $record !== null ? $record->{$name} : $default;
                if ($record && in_array($column['type_name'], ['datetime', 'timestamp'], true) && $value) {
                    $value = Carbon::parse($value)->format('Y-m-d\TH:i');
                }

                if ($this->isJsonColumn($column) && is_string($value)) {
                    $decoded = json_decode($value, true);
                    $value = json_last_error() === JSON_ERROR_NONE
                        ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                        : $value;
                }

                return [
                    'name' => $name,
                    'label' => $this->fieldLabel($name),
                    'required' => ! $column['nullable'] && $column['default'] === null && ! $column['auto_increment'],
                    'type' => $this->inputType($column),
                    'value' => $value,
                    'json' => $this->isJsonColumn($column),
                    'foreign' => $foreignKey ? $this->foreignOptions($foreignKey) : null,
                    'nullable' => $column['nullable'],
                    'default' => $column['default'],
                    'length' => $this->columnLength($column),
                ];
            })
            ->values()
            ->all();
    }

    private function foreignOptions(array $foreignKey): array
    {
        $table = $foreignKey['foreign_table'];
        $key = $foreignKey['foreign_columns'][0];
        return [
            'table' => $table,
            'key' => $key,
            'rows' => $this->relationQuery($table, $key)
                ->orderBy($table.'.'.$key)
                ->limit(200)
                ->get()
                ->map(fn (object $row): array => [
                    'value' => $row->{$key},
                    'label' => $this->relationLabelFromRow($table, $row, $key),
                ])
                ->all(),
        ];
    }

    private function inputType(array $column): string
    {
        $type = strtolower($column['type']);
        $typeName = strtolower($column['type_name']);

        if ($this->isBooleanColumn($column)) {
            return 'boolean';
        }

        if ($this->isJsonColumn($column)) {
            return 'json';
        }

        if (in_array($typeName, ['date'], true)) {
            return 'date';
        }

        if ($typeName === 'time') {
            return 'time';
        }

        if (in_array($typeName, ['datetime', 'timestamp'], true)) {
            return 'datetime-local';
        }

        if (in_array($typeName, ['text', 'mediumtext', 'longtext'], true)) {
            return 'textarea';
        }

        if (in_array($typeName, ['integer', 'bigint', 'smallint', 'tinyint'], true)) {
            return 'number';
        }

        if (in_array($typeName, ['decimal', 'numeric', 'float', 'double', 'real'], true)) {
            return 'decimal';
        }

        return 'text';
    }

    private function isBooleanColumn(array $column): bool
    {
        return str_contains(strtolower($column['type']), 'tinyint(1)')
            || in_array(strtolower($column['type_name']), ['boolean', 'bool'], true)
            || (strtolower($column['type_name']) === 'tinyint' && $column['name'] !== 'day_of_week');
    }

    private function isJsonColumn(array $column): bool
    {
        return str_contains(strtolower($column['type']), 'json')
            || in_array($column['name'], [
                'setting_value',
                'settings',
                'before_data',
                'after_data',
                'metadata',
                'work_days',
                'checklist',
                'applicant_snapshot',
            ], true);
    }

    private function columnLength(array $column): ?int
    {
        if (preg_match('/\((\d+)\)/', $column['type'], $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private function normaliseDefault(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        if (strlen($value) > 1 && $value[0] === "'" && str_ends_with($value, "'")) {
            return str_replace("''", "'", substr($value, 1, -1));
        }

        return $value;
    }

    private function fieldLabel(string $name): string
    {
        if (isset(self::FIELD_LABELS[$name])) {
            return self::FIELD_LABELS[$name];
        }

        $label = Str::headline($name);
        foreach (self::FIELD_WORDS as $word => $translation) {
            $label = preg_replace('/\b'.preg_quote($word, '/').'\b/i', $translation, $label);
        }

        return $label;
    }

    private function validatedValues(Request $request, string $table, ?string $record = null): array
    {
        $fields = $this->formFields($table);
        $rules = [];

        foreach ($fields as $field) {
            $fieldRules = [$field['required'] ? 'required' : 'nullable'];

            if ($field['foreign']) {
                $fieldRules[] = 'integer';
                $fieldRules[] = 'exists:'.$field['foreign']['table'].','.$field['foreign']['key'];
            } elseif ($field['type'] === 'boolean') {
                $fieldRules[] = 'boolean';
            } elseif ($field['type'] === 'number') {
                $fieldRules[] = 'integer';
            } elseif ($field['type'] === 'decimal') {
                $fieldRules[] = 'numeric';
            } elseif ($field['type'] === 'date') {
                $fieldRules[] = 'date';
            } elseif ($field['type'] === 'time') {
                $fieldRules[] = 'date_format:H:i';
            } elseif ($field['type'] === 'datetime-local') {
                $fieldRules[] = 'date';
            } elseif ($field['json']) {
                $fieldRules[] = 'json';
            } else {
                $fieldRules[] = 'string';
                if ($field['length']) {
                    $fieldRules[] = 'max:'.$field['length'];
                }
            }

            $rules[$field['name']] = $fieldRules;
        }

        $attributes = collect($fields)
            ->mapWithKeys(fn (array $field): array => [$field['name'] => $field['label']])
            ->all();
        $validator = Validator::make($request->all(), $rules, [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
            'numeric' => 'Kolom :attribute harus berupa angka.',
            'date' => 'Kolom :attribute harus berupa tanggal yang valid.',
            'date_format' => 'Format :attribute tidak valid.',
            'boolean' => 'Kolom :attribute harus bernilai aktif atau tidak aktif.',
            'json' => 'Kolom :attribute harus berisi JSON yang valid.',
            'exists' => 'Pilihan pada :attribute tidak tersedia.',
            'max' => 'Kolom :attribute melebihi batas yang diizinkan.',
            'min' => 'Nilai :attribute berada di bawah batas minimum.',
            'between' => 'Nilai :attribute di luar batas yang diizinkan.',
        ], $attributes);
        $validator->after(function ($validator) use ($table, $request, $record): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach (Schema::getIndexes($table) as $index) {
                if (! $index['unique'] || count($index['columns']) === 0) {
                    continue;
                }

                $values = [];
                foreach ($index['columns'] as $column) {
                    $value = $request->input($column);
                    if (! $request->has($column) || $value === null || ! is_scalar($value)) {
                        continue 2;
                    }

                    $values[$column] = $value;
                }

                $query = DB::table($table);
                foreach ($values as $column => $value) {
                    $query->where($column, $value);
                }

                if ($record !== null) {
                    $query->where($this->primaryKey($table), '<>', $record);
                }

                if ($query->exists()) {
                    $validator->errors()->add(
                        array_key_first($values),
                        'Kombinasi nilai ini sudah digunakan.',
                    );
                }
            }
        });

        $values = $validator->validate();
        foreach ($fields as $field) {
            $name = $field['name'];
            if (! array_key_exists($name, $values)) {
                continue;
            }

            if ($values[$name] === null && $field['default'] !== null) {
                unset($values[$name]);
            } elseif ($values[$name] !== null && $field['type'] === 'datetime-local') {
                $values[$name] = Carbon::parse($values[$name])->format('Y-m-d H:i:s');
            } elseif ($values[$name] !== null && $field['type'] === 'time') {
                $values[$name] = Carbon::parse($values[$name])->format('H:i:s');
            }
        }

        return $values;
    }

    private function persist(string $table, array $values, ?string $record = null): void
    {
        $now = now();

        if (Schema::hasColumn($table, 'updated_at')) {
            $values['updated_at'] = $now;
        }

        if ($record === null) {
            if (Schema::hasColumn($table, 'created_at')) {
                $values['created_at'] = $now;
            }

            DB::table($table)->insert($values);

            return;
        }

        DB::table($table)->where($this->primaryKey($table), $record)->update($values);
    }
}
