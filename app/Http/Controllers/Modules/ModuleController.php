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
use Illuminate\View\View;

class ModuleController
{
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
        'module_id' => 'Modul',
        'person_id' => 'Warga sekolah',
        'student_profile_id' => 'Profil siswa',
        'teacher_profile_id' => 'Profil guru',
        'staff_profile_id' => 'Profil staf',
        'academic_year_id' => 'Tahun ajaran',
        'semester_id' => 'Semester',
        'department_id' => 'Jurusan',
        'class_id' => 'Rombongan belajar',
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
            $shortcuts = [
                ['table' => 'admission_applications', 'label' => 'Data pendaftar', 'note' => 'Tinjau pendaftaran masuk', 'icon' => '01'],
                ['table' => 'admission_cycles', 'label' => 'Siklus penerimaan', 'note' => 'Atur periode penerimaan', 'icon' => '02'],
                ['table' => 'admission_periods', 'label' => 'Gelombang', 'note' => 'Kelola jadwal pendaftaran', 'icon' => '03'],
                ['table' => 'admission_programs', 'label' => 'Program dan kuota', 'note' => 'Atur daya tampung', 'icon' => '04'],
            ];

            return view('modules.admissions', [
                'moduleKey' => $module,
                'module' => $definition,
                'tableGroups' => $tableGroups,
                'stats' => $stats,
                'latestCycle' => $latestCycle,
                'programStats' => $programStats,
                'recentApplications' => $recentApplications,
                'shortcuts' => $shortcuts,
            ]);
        }

        if ($module === 'student-affairs' && ! $request->query->has('group')) {
            $today = now()->toDateString();
            $totalStudents = DB::table('student_profiles')
                ->where('status', 'active')
                ->count();
            $attendanceToday = DB::table('student_attendance_records')
                ->join('student_profiles', 'student_profiles.id', '=', 'student_attendance_records.student_profile_id')
                ->where('student_profiles.status', 'active')
                ->whereDate('student_attendance_records.recorded_on', $today)
                ->whereIn('student_attendance_records.status', ['present', 'late'])
                ->distinct()
                ->count('student_attendance_records.student_profile_id');
            $pendingLeaves = DB::table('student_leave_requests')
                ->where('status', 'pending')
                ->count();
            $processingViolations = DB::table('student_violations')
                ->where('handling_status', 'processing')
                ->count();
            $activeAssignments = DB::table('student_assignments')
                ->where('status', 'active')
                ->count();
            $pendingSubmissions = DB::table('student_assignment_submissions')
                ->where('status', 'submitted')
                ->count();
            $attendanceRate = $totalStudents > 0
                ? min(100, (int) round(($attendanceToday / $totalStudents) * 100))
                : 0;
            $announcements = DB::table('announcements')
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->where(function ($query): void {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                })
                ->orderByDesc('published_at')
                ->limit(4)
                ->get(['id', 'title', 'published_at']);
            $shortcuts = [
                ['table' => 'student_attendance_records', 'label' => 'Presensi harian', 'note' => 'Pantau catatan kehadiran', 'icon' => '01'],
                ['table' => 'student_leave_requests', 'label' => 'Permohonan izin', 'note' => 'Tinjau permohonan masuk', 'icon' => '02'],
                ['table' => 'student_violations', 'label' => 'Pembinaan siswa', 'note' => 'Kelola tindak lanjut', 'icon' => '03'],
                ['table' => 'announcements', 'label' => 'Pengumuman', 'note' => 'Kelola informasi sekolah', 'icon' => '04'],
            ];

            return view('modules.student-affairs', [
                'moduleKey' => $module,
                'module' => $definition,
                'stats' => [
                    'students' => $totalStudents,
                    'attendance' => $attendanceToday,
                    'pendingLeaves' => $pendingLeaves,
                    'activeAssignments' => $activeAssignments,
                    'processingViolations' => $processingViolations,
                    'pendingSubmissions' => $pendingSubmissions,
                    'attendanceRate' => $attendanceRate,
                ],
                'announcements' => $announcements,
                'shortcuts' => $shortcuts,
            ]);
        }

        if ($module === 'internships' && ! $request->query->has('group')) {
            $activePlacements = DB::table('pkl_placements')
                ->whereIn('status', ['active', 'aktif', 'Aktif']);
            $pendingJournalStatuses = ['submitted', 'pending_review', 'menunggu', 'Menunggu'];
            $pendingJournalCount = DB::table('pkl_journal_entries')
                ->whereIn('status', $pendingJournalStatuses)
                ->count();
            $today = now()->toDateString();
            $activePeriod = DB::table('pkl_periods')
                ->whereIn('status', ['active', 'aktif', 'Aktif'])
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->first();
            $attendanceToday = DB::table('pkl_attendance_records')
                ->whereDate('attendance_date', $today)
                ->count();
            $journalQueue = DB::table('pkl_journal_entries as journals')
                ->join('pkl_placements as placements', 'placements.id', '=', 'journals.pkl_placement_id')
                ->join('pkl_places as places', 'places.id', '=', 'placements.pkl_place_id')
                ->join('student_profiles', 'student_profiles.id', '=', 'placements.student_profile_id')
                ->join('people', 'people.id', '=', 'student_profiles.person_id')
                ->whereIn('journals.status', $pendingJournalStatuses)
                ->orderByDesc('journals.activity_date')
                ->orderByDesc('journals.id')
                ->limit(5)
                ->get([
                    'journals.id',
                    'journals.title',
                    'journals.activity_date',
                    'journals.status',
                    'places.name as place_name',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $journal): object {
                    $journal->student_name = trim(implode(' ', array_filter([
                        $journal->first_name,
                        $journal->middle_name,
                        $journal->last_name,
                    ])));

                    return $journal;
                });
            $recentPlacements = DB::table('pkl_placements as placements')
                ->join('pkl_places as places', 'places.id', '=', 'placements.pkl_place_id')
                ->join('pkl_periods as periods', 'periods.id', '=', 'placements.pkl_period_id')
                ->join('student_profiles', 'student_profiles.id', '=', 'placements.student_profile_id')
                ->join('people', 'people.id', '=', 'student_profiles.person_id')
                ->orderByDesc('placements.updated_at')
                ->orderByDesc('placements.id')
                ->limit(5)
                ->get([
                    'placements.id',
                    'placements.status',
                    'places.name as place_name',
                    'periods.name as period_name',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $placement): object {
                    $placement->student_name = trim(implode(' ', array_filter([
                        $placement->first_name,
                        $placement->middle_name,
                        $placement->last_name,
                    ])));

                    return $placement;
                });
            $shortcuts = [
                ['table' => 'pkl_placements', 'label' => 'Penempatan siswa', 'note' => 'Kelola peserta dan lokasi', 'icon' => '01'],
                ['table' => 'pkl_journal_entries', 'label' => 'Jurnal kegiatan', 'note' => 'Tinjau jurnal yang dikirim', 'icon' => '02'],
                ['table' => 'pkl_periods', 'label' => 'Periode PKL', 'note' => 'Atur rentang pelaksanaan', 'icon' => '03'],
                ['table' => 'pkl_places', 'label' => 'Tempat praktik', 'note' => 'Kelola mitra dan lokasi', 'icon' => '04'],
            ];

            return view('modules.internships', [
                'moduleKey' => $module,
                'module' => $definition,
                'stats' => [
                    'placements' => (clone $activePlacements)->count(),
                    'pendingJournals' => $pendingJournalCount,
                    'attendanceToday' => $attendanceToday,
                    'activePlaces' => DB::table('pkl_places')->where('is_active', true)->count(),
                ],
                'activePeriod' => $activePeriod,
                'journalQueue' => $journalQueue,
                'recentPlacements' => $recentPlacements,
                'shortcuts' => $shortcuts,
            ]);
        }

        if ($module === 'exams' && ! $request->query->has('group')) {
            $visibleStatuses = ['aktif', 'active'];
            $activeScheduleCount = DB::table('exam_schedules')
                ->whereIn('visibility_status', $visibleStatuses)
                ->count();
            $pendingAccessCount = DB::table('exam_access_requests')
                ->where('status', 'menunggu')
                ->count();
            $upcomingSchedules = DB::table('exam_schedules')
                ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
                ->whereIn('exam_schedules.visibility_status', $visibleStatuses)
                ->where('exam_schedules.execution_status', 'belum_dimulai')
                ->where('exam_schedules.starts_at', '>=', now())
                ->orderBy('exam_schedules.starts_at')
                ->limit(5)
                ->get([
                    'exam_schedules.id',
                    'exam_schedules.title',
                    'exam_schedules.exam_type',
                    'exam_schedules.starts_at',
                    'subjects.name as subject_name',
                ]);
            $activeAcademicYear = DB::table('academic_years')
                ->where('status', 'active')
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->first(['id', 'name', 'starts_on', 'ends_on']);
            $shortcuts = [
                ['table' => 'exam_schedules', 'label' => 'Jadwal ujian', 'note' => 'Atur ujian dan peserta', 'icon' => '01'],
                ['table' => 'questions', 'label' => 'Bank soal', 'note' => 'Kelola paket dan soal', 'icon' => '02'],
                ['table' => 'exam_access_requests', 'label' => 'Permintaan akses', 'note' => 'Tinjau permintaan siswa', 'icon' => '03'],
                ['table' => 'exam_attempts', 'label' => 'Hasil pengerjaan', 'note' => 'Pantau pengerjaan ujian', 'icon' => '04'],
            ];

            return view('modules.exams', [
                'moduleKey' => $module,
                'module' => $definition,
                'stats' => [
                    'teachers' => DB::table('teacher_profiles')->where('employment_status', 'active')->count(),
                    'students' => DB::table('student_profiles')->where('status', 'active')->count(),
                    'activeSchedules' => $activeScheduleCount,
                    'pendingAccess' => $pendingAccessCount,
                    'questions' => DB::table('questions')->count(),
                ],
                'activeAcademicYear' => $activeAcademicYear,
                'upcomingSchedules' => $upcomingSchedules,
                'shortcuts' => $shortcuts,
            ]);
        }

        return view('modules.show', [
            'moduleKey' => $module,
            'module' => $definition,
            'tableGroups' => $tableGroups,
            'activeGroupSlug' => $activeGroupSlug,
            'activeGroup' => $tableGroups->firstWhere('slug', $activeGroupSlug),
        ]);
    }

    public function records(Request $request, string $module, string $table): View
    {
        $resource = $this->resourceDefinition($module, $table);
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

        return view('modules.records.index', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'columns' => $columns,
            'primaryKey' => $primaryKey,
            'records' => $records,
            'search' => $search,
            'workspaceGroup' => $workspaceGroup,
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'createUrl' => $this->resourceUrl('modules.records.create', $module, $table, $workspaceGroup),
        ]);
    }

    public function create(Request $request, string $module, string $table): View
    {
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
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'formAction' => $this->resourceUrl('modules.records.store', $module, $table, $workspaceGroup),
        ]);
    }

    public function store(Request $request, string $module, string $table): RedirectResponse
    {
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
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'editUrl' => $this->resourceUrl('modules.records.edit', $module, $table, $workspaceGroup, $record),
        ]);
    }

    public function edit(Request $request, string $module, string $table, string $record): View
    {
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
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'formAction' => $this->resourceUrl('modules.records.update', $module, $table, $workspaceGroup, $record),
        ]);
    }

    public function update(Request $request, string $module, string $table, string $record): RedirectResponse
    {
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
        return collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], config('modules.hidden_columns', []), true))
            ->reject(fn (array $column): bool => in_array($column['name'], ['created_at', 'updated_at'], true))
            ->map(fn (array $column): array => $column + [
                'is_boolean' => $this->isBooleanColumn($column),
                'label' => $this->fieldLabel($column['name']),
            ])
            ->take(5)
            ->values()
            ->all();
    }

    private function recordFields(string $table, object $record): array
    {
        return collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], config('modules.hidden_columns', []), true))
            ->map(fn (array $column): array => [
                'name' => $column['name'],
                'label' => $this->fieldLabel($column['name']),
                'value' => $record->{$column['name']} ?? null,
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
        $columns = Schema::getColumnListing($table);
        $labelColumn = collect(['name', 'title', 'code', 'email', 'first_name'])
            ->first(fn (string $candidate): bool => in_array($candidate, $columns, true))
            ?? $key;
        $select = array_values(array_unique([$key, $labelColumn]));

        return [
            'table' => $table,
            'key' => $key,
            'rows' => DB::table($table)
                ->orderBy($key)
                ->limit(200)
                ->get($select)
                ->map(fn (object $row): array => [
                    'value' => $row->{$key},
                    'label' => $row->{$labelColumn}.' (#'.$row->{$key}.')',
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
