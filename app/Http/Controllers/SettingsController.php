<?php

namespace App\Http\Controllers;

use App\Models\Core\SchoolProfile;
use App\Models\Core\SchoolSetting;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController
{
    private const VALIDATION_MESSAGES = [
        'required' => 'Kolom :attribute wajib diisi.',
        'required_if' => 'Kolom :attribute wajib diisi.',
        'required_with' => 'Kolom :attribute wajib diisi.',
        'email' => 'Format email tidak valid.',
        'url' => 'Format URL tidak valid.',
        'unique' => 'Nilai :attribute sudah digunakan.',
        'exists' => 'Pilihan pada :attribute tidak tersedia.',
        'in' => 'Pilihan pada :attribute tidak valid.',
        'boolean' => 'Kolom :attribute harus aktif atau tidak aktif.',
        'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
        'numeric' => 'Kolom :attribute harus berupa angka.',
        'array' => 'Kolom :attribute tidak valid.',
        'image' => 'Berkas :attribute harus berupa gambar.',
        'max' => 'Kolom :attribute melebihi batas yang diizinkan.',
        'min' => 'Nilai :attribute berada di bawah batas minimum.',
        'between' => 'Nilai :attribute di luar batas yang diizinkan.',
        'date_format' => 'Format :attribute tidak valid.',
        'after' => 'Waktu :attribute harus lebih akhir.',
        'confirmed' => 'Konfirmasi kata sandi tidak sama.',
        'current_password' => 'Kata sandi saat ini tidak sesuai.',
    ];

    private const DATE_FORMATS = ['d/m/Y', 'd-m-Y', 'Y-m-d'];

    private const WEEK_DAYS = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu',
    ];

    private const SETTING_SECTIONS = [
        'school-settings' => ['title' => 'Pengaturan', 'description' => 'Kelola identitas sekolah, akun dan akses, serta konfigurasi aplikasi.'],
        'school' => ['title' => 'Identitas sekolah', 'description' => 'Ubah identitas dan informasi kontak sekolah.'],
        'general' => ['title' => 'Umum', 'description' => 'Atur zona waktu dan format tanggal aplikasi.'],
        'modules' => ['title' => 'Aktivasi modul', 'description' => 'Aktifkan atau nonaktifkan modul bawaan.'],
        'access' => ['title' => 'Akun dan hak akses', 'description' => 'Kelola data akun, peran, dan hak akses yang tersedia.'],
        'admissions' => ['title' => 'Penerimaan siswa', 'description' => 'Atur periode, jalur, program, dan kuota penerimaan.'],
        'attendance' => ['title' => 'Presensi harian', 'description' => 'Atur metode, jadwal, hari aktif, dan koreksi presensi.'],
        'student-affairs' => ['title' => 'Kesiswaan', 'description' => 'Atur lokasi, jadwal, dan validasi radius presensi siswa.'],
        'internships' => ['title' => 'PKL', 'description' => 'Atur periode PKL dan lokasi praktik, termasuk radius serta jadwal presensi per tempat.'],
        'academics' => ['title' => 'Akademik', 'description' => 'Tentukan periode akademik aktif dan kelola pengaturan pembelajaran.'],
        'exams' => ['title' => 'Ujian', 'description' => 'Atur cara memulai dan mengakhiri ujian, hitung mundur, serta toleransi pelanggaran.'],
        'profile' => ['title' => 'Pengaturan pribadi', 'description' => 'Ubah profil dan preferensi akun Anda.'],
        'security' => ['title' => 'Ubah kata sandi', 'description' => 'Ganti kata sandi akun Anda.'],
    ];

    public function index(): View|RedirectResponse
    {
        return $this->show('school-settings');
    }

    public function show(string $section): View|RedirectResponse
    {
        abort_unless(isset(self::SETTING_SECTIONS[$section]), 404);

        if (! in_array($section, ['school-settings', 'profile', 'security'], true)) {
            $anchors = [
                'school' => 'settings-school',
                'general' => 'settings-general',
                'modules' => 'settings-modules',
                'access' => 'settings-access',
                'admissions' => 'module-admissions',
                'attendance' => 'module-attendance',
                'student-affairs' => 'module-student-affairs',
                'internships' => 'module-internships',
                'academics' => 'module-academics',
                'exams' => 'module-exams',
            ];

            return redirect()->to(route('settings.index').'#'.$anchors[$section]);
        }

        $data = [
            'section' => $section,
            'sectionInfo' => self::SETTING_SECTIONS[$section],
            'sectionNavigation' => $this->sectionNavigation($section),
            'breadcrumbs' => in_array($section, ['profile', 'security'], true)
                ? [
                    ['label' => 'Beranda', 'url' => route('home')],
                    ['label' => self::SETTING_SECTIONS[$section]['title']],
                ]
                : [
                    ['label' => 'Pengaturan', 'url' => route('settings.index')],
                    ['label' => self::SETTING_SECTIONS[$section]['title']],
                ],
        ];

        if ($section === 'school-settings') {
            $data['profile'] = SchoolProfile::query()->first() ?? new SchoolProfile;
            $data['people'] = DB::table('people')
                ->orderBy('first_name')
                ->get(['id', 'first_name', 'middle_name', 'last_name']);
            $data['settings'] = $this->settingsByKey();
            $data['timezones'] = timezone_identifiers_list();
            $data['modules'] = $this->moduleRows();
            $data['weekDays'] = self::WEEK_DAYS;
            $data['schoolName'] = SchoolProfile::query()->value('name') ?? 'Sekolah';
            $periodSettings = DB::table('school_settings')
                ->whereIn('setting_key', ['academic_year_id', 'semester_id'])
                ->get(['setting_key', 'setting_value'])
                ->mapWithKeys(fn (object $setting): array => [
                    $setting->setting_key => json_decode($setting->setting_value, true),
                ]);
            $data['academicYears'] = DB::table('academic_years')
                ->orderByDesc('starts_on')
                ->get(['id', 'name', 'status']);
            $data['semesters'] = DB::table('semesters')
                ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
                ->orderByDesc('semesters.starts_on')
                ->get([
                    'semesters.id',
                    'semesters.name',
                    'semesters.academic_year_id',
                    'academic_years.name as academic_year_name',
                ]);
            $data['activeAcademicYearId'] = $periodSettings->get('academic_year_id');
            $data['activeSemesterId'] = $periodSettings->get('semester_id');
            $data['admissionResources'] = $this->resourceRows('admissions', [
                'admission_cycles', 'admission_periods', 'admission_paths',
                'admission_programs', 'admission_committee_members',
            ]);
            $data['internshipResources'] = $this->resourceRows('internships', [
                'pkl_periods', 'pkl_places', 'pkl_mentors',
            ]);
            $data['examResources'] = $this->resourceRows('exams', [
                'exam_schedules', 'question_packages', 'questions', 'exam_room_sessions',
            ]);
            $data['moduleSettings'] = $this->moduleSettingsSections();
            $data['roles'] = DB::table('roles')
                ->orderBy('name')
                ->get()
                ->map(function (object $role): array {
                    $permissions = DB::table('role_permissions')
                        ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                        ->where('role_permissions.role_id', $role->id)
                        ->orderBy('permissions.name')
                        ->pluck('permissions.name')
                        ->all();

                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'description' => $role->description,
                        'is_active' => (bool) $role->is_active,
                        'is_protected' => in_array($role->name, ['Administrator', 'Teacher', 'Student'], true),
                        'permissions' => $permissions,
                    ];
                })
                ->all();
        } elseif ($section === 'school') {
            $data['profile'] = SchoolProfile::query()->first() ?? new SchoolProfile;
            $data['people'] = DB::table('people')
                ->orderBy('first_name')
                ->get(['id', 'first_name', 'middle_name', 'last_name']);
        } elseif ($section === 'general') {
            $data['settings'] = $this->settingsByKey();
            $data['timezones'] = timezone_identifiers_list();
        } elseif ($section === 'modules') {
            $data['modules'] = $this->moduleRows();
        } elseif ($section === 'access') {
            $data['resources'] = $this->resourceRows('core', [
                'users', 'roles', 'permissions', 'user_roles', 'role_permissions',
            ]);
        } elseif ($section === 'admissions') {
            $data['resources'] = $this->resourceRows('admissions', [
                'admission_cycles', 'admission_periods', 'admission_paths',
                'admission_programs', 'admission_committee_members',
            ]);
        } elseif ($section === 'student-affairs') {
            $data['settings'] = $this->settingsByKey();
            $data['schoolName'] = SchoolProfile::query()->value('name') ?? 'Sekolah';
        } elseif ($section === 'internships') {
            $data['resources'] = $this->resourceRows('internships', [
                'pkl_periods', 'pkl_places', 'pkl_mentors',
            ]);
        } elseif ($section === 'academics') {
            $periodSettings = DB::table('school_settings')
                ->whereIn('setting_key', ['academic_year_id', 'semester_id'])
                ->get(['setting_key', 'setting_value'])
                ->mapWithKeys(fn (object $setting): array => [
                    $setting->setting_key => json_decode($setting->setting_value, true),
                ]);
            $data['academicYears'] = DB::table('academic_years')
                ->orderByDesc('starts_on')
                ->get(['id', 'name', 'status']);
            $data['semesters'] = DB::table('semesters')
                ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
                ->orderByDesc('semesters.starts_on')
                ->get([
                    'semesters.id',
                    'semesters.name',
                    'semesters.academic_year_id',
                    'academic_years.name as academic_year_name',
                ]);
            $data['activeAcademicYearId'] = $periodSettings->get('academic_year_id');
            $data['activeSemesterId'] = $periodSettings->get('semester_id');
            $data['resources'] = $this->resourceRows('core', [
                'academic_years', 'semesters', 'classes', 'subjects', 'rooms',
            ]);
        } elseif ($section === 'exams') {
            $data['resources'] = $this->resourceRows('exams', [
                'exam_schedules', 'question_packages', 'questions', 'exam_room_sessions',
            ]);
        } elseif ($section === 'attendance') {
            $data['settings'] = $this->settingsByKey();
            $data['weekDays'] = self::WEEK_DAYS;
        } elseif ($section === 'profile') {
            $data['preferences'] = auth()->user()->preferences()
                ->get()
                ->mapWithKeys(fn ($preference): array => [$preference->preference_key => $preference->value])
                ->all();
            $data['timezones'] = timezone_identifiers_list();
            $data['appearanceModes'] = config('appearance.modes');
            $data['appearanceDensities'] = config('appearance.densities');
            $data['appearanceThemes'] = collect(config('appearance.themes'))
                ->map(fn (array $theme): string => $theme['name'])
                ->all();
        }
        $data['settingItems'] = $this->settingItems($section, $data);

        return view('settings.show', $data);
    }

    public function updateSchool(Request $request): RedirectResponse
    {
        $profile = SchoolProfile::query()->first();
        $oldLogoPath = $profile?->logo_path;
        $values = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:10', Rule::unique('school_profile', 'npsn')->ignore($profile?->id)],
            'education_level' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'principal_nip' => ['nullable', 'string', 'max:30'],
            'principal_email' => ['nullable', 'email', 'max:255'],
            'principal_person_id' => ['nullable', 'integer', 'exists:people,id'],
            'is_active' => ['required', 'boolean'],
            'logo' => ['nullable', 'image', 'max:4096'],
        ], self::VALIDATION_MESSAGES);
        $logo = $request->file('logo');
        unset($values['logo']);
        $newLogoPath = null;
        if ($logo) {
            $newLogoPath = $logo->store('school/logos', 'public');
            abort_if(! $newLogoPath, 500, 'Logo sekolah gagal disimpan.');
            $values['logo_path'] = $newLogoPath;
        }

        try {
            DB::transaction(function () use ($profile, $values): void {
                if ($profile) {
                    $profile->update($values);
                } else {
                    SchoolProfile::query()->create($values);
                }
            });
        } catch (QueryException $exception) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }
            report($exception);

            return back()->withInput()->withErrors([
                'school' => 'Identitas sekolah tidak dapat disimpan. Periksa kembali data unik dan relasinya.',
            ]);
        }

        if ($newLogoPath && $oldLogoPath && $oldLogoPath !== $newLogoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return back()->with('success', 'Identitas sekolah berhasil disimpan.');
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'timezone' => ['required', Rule::in(timezone_identifiers_list())],
            'date_format' => ['required', Rule::in(self::DATE_FORMATS)],
        ], self::VALIDATION_MESSAGES);

        DB::transaction(function () use ($values): void {
            foreach ([
                'timezone' => $values['timezone'],
                'date_format' => $values['date_format'],
            ] as $key => $value) {
                $this->saveSetting($key, $value, 'general');
            }
        });

        return back()->with('success', 'Pengaturan umum berhasil disimpan.');
    }

    public function updateAcademicPeriod(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ], self::VALIDATION_MESSAGES);

        if (! empty($values['semester_id'])) {
            validator($values, [
                'academic_year_id' => ['required'],
                'semester_id' => [
                    Rule::exists('semesters', 'id')->where('academic_year_id', $values['academic_year_id'] ?? 0),
                ],
            ], self::VALIDATION_MESSAGES)->validate();
        }

        DB::transaction(function () use ($values): void {
            $this->saveSetting('academic_year_id', $values['academic_year_id'] ?? null, 'academic');
            $this->saveSetting('semester_id', $values['semester_id'] ?? null, 'academic');
        });

        return back()->with('success', 'Periode akademik aktif berhasil diperbarui.');
    }

    public function updateModuleStatus(Request $request, string $module): RedirectResponse
    {
        abort_unless(isset(config('modules.domains')[$module]) && $module !== 'system', 404);

        $values = $request->validate([
            'is_enabled' => ['required', 'boolean'],
        ], self::VALIDATION_MESSAGES);

        $moduleRecord = DB::table('modules')->where('module_key', $module)->first();
        abort_unless($moduleRecord, 404);

        $isEnabled = $request->boolean('is_enabled');
        if ($moduleRecord->is_core && $module !== 'exams' && ! $isEnabled) {
            return back()->withErrors([
                'is_enabled' => 'Modul inti harus tetap aktif.',
            ]);
        }

        $current = DB::table('school_modules')->where('module_id', $moduleRecord->id)->first();
        abort_unless($current, 500, 'Status aktivasi modul belum tersedia.');

        $now = now();
        DB::table('school_modules')
            ->where('module_id', $moduleRecord->id)
            ->update([
                'is_enabled' => $isEnabled,
                'activated_at' => $isEnabled ? ($current->activated_at ?? $now) : null,
                'updated_at' => $now,
            ]);

        return back()->with(
            'success',
            $isEnabled
                ? 'Modul '.$moduleRecord->name.' berhasil diaktifkan.'
                : 'Modul '.$moduleRecord->name.' dinonaktifkan. Data yang sudah tersimpan tidak dihapus.',
        );
    }

    public function updateRoleStatus(Request $request, int $role): RedirectResponse
    {
        $roleRecord = DB::table('roles')->where('id', $role)->first();
        abort_unless($roleRecord, 404);

        if (in_array($roleRecord->name, ['Administrator', 'Teacher', 'Student'], true)) {
            return back()->withErrors(['is_active' => 'Peran Administrator, Guru, dan Siswa tidak dapat dinonaktifkan.']);
        }

        $values = $request->validate([
            'is_active' => ['required', 'boolean'],
        ], self::VALIDATION_MESSAGES);

        DB::table('roles')->where('id', $role)->update([
            'is_active' => $request->boolean('is_active'),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status peran berhasil diperbarui.');
    }

    public function updateAttendance(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'attendance_method' => ['required', Rule::in(['manual', 'qr', 'gps'])],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'between:0,180'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['required', Rule::in(array_keys(self::WEEK_DAYS))],
            'correction_policy' => ['required', Rule::in(['admin_only', 'request_required', 'same_day'])],
            'service_enabled' => ['required', 'boolean'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'radius_meters' => ['nullable', 'required_if:attendance_method,gps', 'integer', 'between:10,10000'],
        ], self::VALIDATION_MESSAGES);

        if ($values['attendance_method'] === 'gps' && ($values['latitude'] === null || $values['longitude'] === null)) {
            return back()->withInput()->withErrors([
                'latitude' => 'Metode GPS memerlukan koordinat lintang dan bujur.',
            ]);
        }
        if (! empty($values['start_time']) && ! empty($values['end_time']) && $values['end_time'] <= $values['start_time']) {
            return back()->withInput()->withErrors([
                'end_time' => 'Jam akhir harus lebih lambat dari jam mulai.',
            ]);
        }
        $values['late_tolerance_minutes'] = (int) $values['late_tolerance_minutes'];
        $values['radius_meters'] = isset($values['radius_meters']) ? (int) $values['radius_meters'] : null;
        $values['latitude'] = isset($values['latitude']) ? (float) $values['latitude'] : null;
        $values['longitude'] = isset($values['longitude']) ? (float) $values['longitude'] : null;
        $values['service_enabled'] = $request->boolean('service_enabled');

        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                $this->saveSetting($key, $value, 'attendance');
            }
        });

        return back()->with('success', 'Pengaturan presensi harian berhasil disimpan.');
    }

    public function updateStudentAffairsSettings(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'location_name' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_if:geofence_active,1', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_if:geofence_active,1', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'between:10,10000'],
            'check_in_start' => ['required', 'date_format:H:i'],
            'check_in_deadline' => ['required', 'date_format:H:i'],
            'check_out_start' => ['required', 'date_format:H:i'],
            'geofence_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], self::VALIDATION_MESSAGES);

        $values['latitude'] = isset($values['latitude']) ? (float) $values['latitude'] : null;
        $values['longitude'] = isset($values['longitude']) ? (float) $values['longitude'] : null;
        $values['radius_meter'] = (int) $values['radius_meter'];
        $values['geofence_active'] = $request->boolean('geofence_active');

        $settingKeys = [
            'location_name' => 'student_attendance_location_name',
            'latitude' => 'student_attendance_latitude',
            'longitude' => 'student_attendance_longitude',
            'radius_meter' => 'student_attendance_radius_meter',
            'check_in_start' => 'student_attendance_check_in_start',
            'check_in_deadline' => 'student_attendance_check_in_deadline',
            'check_out_start' => 'student_attendance_check_out_start',
            'geofence_active' => 'student_attendance_geofence_active',
            'notes' => 'student_attendance_notes',
        ];

        DB::transaction(function () use ($values, $settingKeys): void {
            foreach ($settingKeys as $input => $key) {
                $this->saveSetting($key, $values[$input] ?? null, 'student-affairs');
            }
        });

        return back()->with('success', 'Pengaturan presensi Kesiswaan berhasil disimpan.');
    }

    public function updateExamSettings(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'exam_start_mode' => ['required', Rule::in(['jadwal', 'manual'])],
            'exam_end_mode' => ['required', Rule::in(['jadwal', 'manual'])],
            'exam_countdown_mode' => ['required', Rule::in(['siswa', 'jadwal'])],
            'exam_violation_tolerance' => ['required', 'integer', 'between:0,10'],
        ], self::VALIDATION_MESSAGES);

        $values['exam_violation_tolerance'] = (int) $values['exam_violation_tolerance'];

        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                $this->saveSetting($key, $value, 'exams');
            }
        });

        return back()->with('success', 'Pengaturan Ujian berhasil disimpan.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $values = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'timezone' => ['required', Rule::in(timezone_identifiers_list())],
            'date_format' => ['required', Rule::in(self::DATE_FORMATS)],
            'language' => ['required', Rule::in(['id', 'en'])],
            'appearance_mode' => ['sometimes', 'required', Rule::in(array_keys(config('appearance.modes')))],
            'appearance_density' => ['sometimes', 'required', Rule::in(array_keys(config('appearance.densities')))],
            'appearance_theme' => ['sometimes', 'required', Rule::in(array_keys(config('appearance.themes')))],
        ], self::VALIDATION_MESSAGES);

        DB::transaction(function () use ($user, $values): void {
            $user->update([
                'name' => $values['name'],
                'email' => $values['email'],
            ]);

            foreach (['timezone', 'date_format', 'language', 'appearance_mode', 'appearance_density', 'appearance_theme'] as $key) {
                if (! array_key_exists($key, $values)) {
                    continue;
                }

                $user->preferences()->updateOrCreate(
                    ['preference_key' => $key],
                    ['value' => $values[$key]],
                );
            }
        });

        return back()->with('success', 'Profil dan preferensi Anda berhasil disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ], self::VALIDATION_MESSAGES);

        $request->user()->update([
            'password' => Hash::make($values['password']),
        ]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    private function settingsByKey(): array
    {
        return SchoolSetting::query()
            ->get()
            ->mapWithKeys(fn (SchoolSetting $setting): array => [$setting->setting_key => $setting->setting_value])
            ->all();
    }

    private function saveSetting(string $key, mixed $value, string $group): void
    {
        SchoolSetting::query()->updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value, 'group_name' => $group],
        );
    }

    private function moduleRows(): array
    {
        return DB::table('modules')
            ->leftJoin('school_modules', 'school_modules.module_id', '=', 'modules.id')
            ->where('modules.module_key', '!=', 'core')
            ->orderBy('modules.name')
            ->get([
                'modules.module_key as key',
                'modules.name',
                'modules.description',
                'modules.is_core',
                'school_modules.is_enabled',
            ])
            ->map(fn (object $module): array => [
                'key' => $module->key,
                'name' => config("modules.domains.{$module->key}.name", $module->name),
                'description' => config("modules.domains.{$module->key}.description", $module->description),
                'icon' => config("modules.domains.{$module->key}.icon", 'grid'),
                'is_core' => $module->key !== 'exams' && (bool) $module->is_core,
                'is_enabled' => (bool) $module->is_enabled,
            ])
            ->all();
    }

    private function resourceRows(string $module, array $tables): array
    {
        if ($module !== 'core') {
            $isEnabled = DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('modules.module_key', $module)
                ->where('school_modules.is_enabled', true)
                ->exists();
            if (! $isEnabled) {
                return [];
            }
        }

        return collect(config("modules.domains.{$module}.tables"))
            ->only($tables)
            ->map(fn (string $label, string $table): array => [
                'table' => $table,
                'label' => $label,
                'count' => DB::table($table)->count(),
                'url' => route('modules.records.index', [$module, $table]),
            ])
            ->values()
            ->all();
    }

    private function sectionNavigation(string $section): array
    {
        $keys = in_array($section, ['profile', 'security'], true)
            ? ['profile', 'security']
            : [
                'school-settings', 'school', 'general', 'modules', 'access', 'admissions',
                'attendance', 'student-affairs', 'internships', 'academics', 'exams',
            ];

        return collect(self::SETTING_SECTIONS)
            ->only($keys)
            ->map(fn (array $info, string $key): array => [
                'key' => $key,
                'title' => $key === 'profile' ? 'Profil saya' : $info['title'],
                'url' => in_array($key, ['profile', 'security'], true)
                    ? route($key === 'profile' ? 'profile.edit' : 'profile.security')
                    : route('settings.show', $key),
            ])
            ->values()
            ->all();
    }

    private function settingItems(string $section, array $data): array
    {
        return match ($section) {
            'school-settings' => [
                ['id' => 'settings-general', 'label' => 'Umum'],
                ['id' => 'settings-school', 'label' => 'Sekolah'],
                ['id' => 'settings-access', 'label' => 'Akses'],
                [
                    'id' => 'settings-modules',
                    'label' => 'Modul',
                    'children' => [
                        ['id' => 'module-attendance', 'label' => 'Presensi'],
                        ['id' => 'module-student-affairs', 'label' => 'Kesiswaan'],
                        ['id' => 'module-academics', 'label' => 'Akademik'],
                        ['id' => 'module-admissions', 'label' => 'SPMB'],
                        ['id' => 'module-internships', 'label' => 'PKL'],
                        ['id' => 'module-exams', 'label' => 'Ujian'],
                    ],
                ],
            ],
            'school' => [
                ['id' => 'name', 'label' => 'Nama sekolah'],
                ['id' => 'npsn', 'label' => 'NPSN'],
                ['id' => 'education_level', 'label' => 'Jenjang pendidikan'],
                ['id' => 'phone', 'label' => 'Nomor telepon'],
                ['id' => 'email', 'label' => 'Email sekolah'],
                ['id' => 'website', 'label' => 'Situs web'],
                ['id' => 'logo', 'label' => 'Logo sekolah'],
                ['id' => 'address', 'label' => 'Alamat'],
                ['id' => 'principal_person_id', 'label' => 'Kepala sekolah'],
                ['id' => 'principal_name', 'label' => 'Nama kepala sekolah'],
                ['id' => 'principal_nip', 'label' => 'NIP kepala sekolah'],
                ['id' => 'principal_email', 'label' => 'Email kepala sekolah'],
                ['id' => 'is_active', 'label' => 'Status sekolah'],
            ],
            'general' => [
                ['id' => 'timezone', 'label' => 'Zona waktu'],
                ['id' => 'date_format', 'label' => 'Format tanggal'],
            ],
            'modules' => collect($data['modules'] ?? [])
                ->map(fn (array $module): array => [
                    'id' => 'module-'.$module['key'],
                    'label' => $module['name'],
                ])
                ->all(),
            'access', 'admissions' => collect($data['resources'] ?? [])
                ->map(fn (array $resource): array => [
                    'id' => 'resource-'.$resource['table'],
                    'label' => $resource['label'],
                ])
                ->all(),
            'attendance' => [
                ['id' => 'attendance_method', 'label' => 'Metode presensi'],
                ['id' => 'late_tolerance_minutes', 'label' => 'Toleransi keterlambatan'],
                ['id' => 'start_time', 'label' => 'Jam mulai'],
                ['id' => 'end_time', 'label' => 'Jam akhir'],
                ['id' => 'work_days', 'label' => 'Hari aktif'],
                ['id' => 'correction_policy', 'label' => 'Kebijakan koreksi'],
                ['id' => 'radius_meters', 'label' => 'Radius GPS'],
                ['id' => 'latitude', 'label' => 'Lintang'],
                ['id' => 'longitude', 'label' => 'Bujur'],
                ['id' => 'service_enabled', 'label' => 'Layanan presensi'],
            ],
            'student-affairs' => [
                ['id' => 'location_name', 'label' => 'Nama lokasi'],
                ['id' => 'latitude', 'label' => 'Latitude'],
                ['id' => 'longitude', 'label' => 'Longitude'],
                ['id' => 'radius_meter', 'label' => 'Radius presensi'],
                ['id' => 'check_in_start', 'label' => 'Jam mulai masuk'],
                ['id' => 'check_in_deadline', 'label' => 'Batas tepat waktu'],
                ['id' => 'check_out_start', 'label' => 'Jam mulai pulang'],
                ['id' => 'geofence_active', 'label' => 'Validasi geofence'],
                ['id' => 'notes', 'label' => 'Keterangan'],
            ],
            'academics' => [
                ['id' => 'academic_year_id', 'label' => 'Tahun ajaran aktif'],
                ['id' => 'semester_id', 'label' => 'Semester aktif'],
            ],
            'profile' => [
                ['id' => 'name', 'label' => 'Nama'],
                ['id' => 'email', 'label' => 'Email'],
                ['id' => 'timezone', 'label' => 'Zona waktu pribadi'],
                ['id' => 'date_format', 'label' => 'Format tanggal pribadi'],
                ['id' => 'language', 'label' => 'Bahasa'],
                ['id' => 'appearance_mode', 'label' => 'Mode tampilan'],
                ['id' => 'appearance_density', 'label' => 'Kerapatan tampilan'],
                ['id' => 'appearance_theme', 'label' => 'Tema warna'],
            ],
            'security' => [
                ['id' => 'current_password', 'label' => 'Kata sandi saat ini'],
                ['id' => 'password', 'label' => 'Kata sandi baru'],
                ['id' => 'password_confirmation', 'label' => 'Konfirmasi kata sandi'],
            ],
            default => [],
        };
    }

    /**
     * @return array<int, array{title: string, description: string, url: string, action: string}>
     */
    private function moduleSettingsSections(): array
    {
        return [
            [
                'title' => 'Preferensi tampilan',
                'description' => 'Mode terang/gelap, kerapatan, dan tema warna untuk akun Anda.',
                'url' => route('profile.edit'),
                'action' => 'Atur tampilan',
            ],
            [
                'title' => 'Identitas dan logo sekolah',
                'description' => 'Logo yang digunakan bersama oleh SPMB dan portal sekolah.',
                'url' => route('settings.show', 'school'),
                'action' => 'Atur identitas',
            ],
            [
                'title' => 'SPMB',
                'description' => 'Siklus, periode, jalur penerimaan, program, dan kuota.',
                'url' => route('settings.show', 'admissions'),
                'action' => 'Atur penerimaan',
            ],
            [
                'title' => 'Kesiswaan',
                'description' => 'Lokasi sekolah, jam presensi, dan validasi radius GPS siswa.',
                'url' => route('settings.show', 'student-affairs'),
                'action' => 'Atur presensi siswa',
            ],
            [
                'title' => 'PKL',
                'description' => 'Periode dan lokasi praktik; radius serta jadwal presensi diatur per tempat.',
                'url' => route('settings.show', 'internships'),
                'action' => 'Atur PKL',
            ],
            [
                'title' => 'Akademik',
                'description' => 'Tahun ajaran, semester aktif, dan data pembelajaran.',
                'url' => route('settings.show', 'academics'),
                'action' => 'Atur akademik',
            ],
            [
                'title' => 'Ujian',
                'description' => 'Cara mulai dan mengakhiri ujian, hitung mundur, serta toleransi pelanggaran.',
                'url' => route('settings.show', 'exams'),
                'action' => 'Atur ujian',
            ],
        ];
    }
}
