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
        'school-settings' => ['title' => 'Pengaturan sekolah', 'description' => 'Daftar opsi tetap sekolah akan ditentukan.'],
        'school' => ['title' => 'Identitas sekolah', 'description' => 'Ubah identitas dan informasi kontak sekolah.'],
        'general' => ['title' => 'Umum', 'description' => 'Atur zona waktu dan format tanggal aplikasi.'],
        'modules' => ['title' => 'Aktivasi modul', 'description' => 'Aktifkan atau nonaktifkan modul bawaan.'],
        'access' => ['title' => 'Akun dan hak akses', 'description' => 'Kelola data akun, peran, dan hak akses yang tersedia.'],
        'admissions' => ['title' => 'Penerimaan siswa', 'description' => 'Atur periode, jalur, program, dan kuota penerimaan.'],
        'attendance' => ['title' => 'Presensi harian', 'description' => 'Atur metode, jadwal, hari aktif, dan koreksi presensi.'],
        'profile' => ['title' => 'Pengaturan pribadi', 'description' => 'Ubah profil dan preferensi akun Anda.'],
        'security' => ['title' => 'Ubah kata sandi', 'description' => 'Ganti kata sandi akun Anda.'],
    ];

    public function index(): RedirectResponse
    {
        return redirect()->route('settings.show', 'school-settings');
    }

    public function show(string $section): View
    {
        abort_unless(isset(self::SETTING_SECTIONS[$section]), 404);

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

        if ($section === 'school') {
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
        } elseif ($section === 'attendance') {
            $data['settings'] = $this->settingsByKey();
            $data['weekDays'] = self::WEEK_DAYS;
        } elseif ($section === 'profile') {
            $data['preferences'] = auth()->user()->preferences()
                ->get()
                ->mapWithKeys(fn ($preference): array => [$preference->preference_key => $preference->value])
                ->all();
            $data['timezones'] = timezone_identifiers_list();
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
        if ($moduleRecord->is_core && ! $isEnabled) {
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

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $values = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'timezone' => ['required', Rule::in(timezone_identifiers_list())],
            'date_format' => ['required', Rule::in(self::DATE_FORMATS)],
        ], self::VALIDATION_MESSAGES);

        DB::transaction(function () use ($user, $values): void {
            $user->update([
                'name' => $values['name'],
                'email' => $values['email'],
            ]);

            foreach (['timezone', 'date_format'] as $key) {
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
                'is_core' => (bool) $module->is_core,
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
            : ['school-settings', 'school', 'general', 'modules', 'access', 'admissions', 'attendance'];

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
            'profile' => [
                ['id' => 'name', 'label' => 'Nama'],
                ['id' => 'email', 'label' => 'Email'],
                ['id' => 'timezone', 'label' => 'Zona waktu pribadi'],
                ['id' => 'date_format', 'label' => 'Format tanggal pribadi'],
            ],
            'security' => [
                ['id' => 'current_password', 'label' => 'Kata sandi saat ini'],
                ['id' => 'password', 'label' => 'Kata sandi baru'],
                ['id' => 'password_confirmation', 'label' => 'Konfirmasi kata sandi'],
            ],
            default => [],
        };
    }
}
