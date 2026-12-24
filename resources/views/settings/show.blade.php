@extends('layouts.app')

@section('title', $sectionInfo['title'])

@section('content')
    @include('partials.page-header', [
        'title' => $sectionInfo['title'],
        'description' => $sectionInfo['description'],
        'breadcrumbs' => $breadcrumbs,
    ])

    <nav class="workspace-tabs settings-tabs" aria-label="{{ in_array($section, ['profile', 'security'], true) ? 'Pengaturan pribadi' : 'Kategori pengaturan' }}">
        @foreach ($sectionNavigation as $navigationItem)
            <a href="{{ $navigationItem['url'] }}" @if ($navigationItem['key'] === $section) aria-current="page" @endif>
                {{ $navigationItem['title'] }}
            </a>
        @endforeach
    </nav>

    <div class="settings-workspace-layout">
        <div class="settings-workspace-main">
    @if ($section === 'school-settings')
        <section class="panel settings-panel">
            <div class="section-heading">
                <div>
                    <h2>Pengaturan dari aplikasi modul</h2>
                    <p>Pengaturan yang sebelumnya tersebar pada aplikasi sekolah kini dikelola dari satu tempat.</p>
                </div>
            </div>
            <div class="settings-module-grid">
                @foreach ($moduleSettings as $item)
                    <a class="settings-module-card" href="{{ $item['url'] }}">
                        <span class="settings-module-card-mark" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <strong>{{ $item['title'] }}</strong>
                        <small>{{ $item['description'] }}</small>
                        <span class="settings-module-card-action">{{ $item['action'] }} <span aria-hidden="true">→</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @elseif ($section === 'school')
        <section class="panel settings-panel">
            @if ($errors->has('school'))
                <x-ui.alert type="error" title="Identitas sekolah tidak dapat disimpan">{{ $errors->first('school') }}</x-ui.alert>
            @endif
            <form method="post" action="{{ route('settings.school.update') }}" class="module-form" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="form-field">
                    <label for="name">Nama sekolah <span class="required-mark">*</span></label>
                    <input id="name" name="name" value="{{ old('name', $profile->name) }}" maxlength="255" required>
                    @error('name')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="npsn">NPSN</label>
                    <input id="npsn" name="npsn" value="{{ old('npsn', $profile->npsn) }}" maxlength="10">
                    @error('npsn')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="education_level">Jenjang pendidikan</label>
                    <input id="education_level" name="education_level" value="{{ old('education_level', $profile->education_level) }}" maxlength="30">
                </div>
                <div class="form-field">
                    <label for="phone">Nomor telepon</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $profile->phone) }}" maxlength="30">
                </div>
                <div class="form-field">
                    <label for="email">Email sekolah</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $profile->email) }}" maxlength="255">
                    @error('email')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="website">Situs web</label>
                    <input id="website" name="website" type="url" value="{{ old('website', $profile->website) }}" maxlength="255">
                    @error('website')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="logo">Logo sekolah</label>
                    @if ($profile->logo_path)
                        <img class="school-logo-preview" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profile->logo_path) }}" alt="Logo {{ $profile->name }}">
                    @endif
                    <input id="logo" name="logo" type="file" accept="image/*">
                    <small class="field-hint">Unggah berkas gambar hingga 4 MB.</small>
                    @error('logo')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="address">Alamat</label>
                    <textarea id="address" name="address" rows="3">{{ old('address', $profile->address) }}</textarea>
                </div>
                <div class="form-field">
                    <label for="principal_person_id">Kepala sekolah dari data warga sekolah</label>
                    <select id="principal_person_id" name="principal_person_id">
                        <option value="">Tidak ditautkan</option>
                        @foreach ($people as $person)
                            @php($personName = collect([$person->first_name, $person->middle_name, $person->last_name])->filter()->implode(' '))
                            <option value="{{ $person->id }}" @selected((string) old('principal_person_id', $profile->principal_person_id) === (string) $person->id)>{{ $personName }}</option>
                        @endforeach
                    </select>
                    @error('principal_person_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="principal_name">Nama kepala sekolah</label>
                    <input id="principal_name" name="principal_name" value="{{ old('principal_name', $profile->principal_name) }}" maxlength="255">
                </div>
                <div class="form-field">
                    <label for="principal_nip">NIP kepala sekolah</label>
                    <input id="principal_nip" name="principal_nip" value="{{ old('principal_nip', $profile->principal_nip) }}" maxlength="30">
                </div>
                <div class="form-field">
                    <label for="principal_email">Email kepala sekolah</label>
                    <input id="principal_email" name="principal_email" type="email" value="{{ old('principal_email', $profile->principal_email) }}" maxlength="255">
                    @error('principal_email')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field settings-toggle">
                    <input type="hidden" name="is_active" value="0">
                    <label class="switch-field" for="is_active">
                        <input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $profile->exists ? $profile->is_active : true))>
                        <span>Sekolah aktif</span>
                    </label>
                    @error('is_active')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="module-form-actions">
                    <x-ui.button type="submit">Simpan identitas</x-ui.button>
                </div>
            </form>
        </section>
    @elseif ($section === 'general')
        <section class="panel settings-panel">
            <form method="post" action="{{ route('settings.general.update') }}" class="module-form">
                @csrf
                @method('PUT')
                <div class="form-field">
                    <label for="timezone">Zona waktu</label>
                    <select id="timezone" name="timezone" required>
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" @selected(old('timezone', $settings['timezone'] ?? config('app.timezone')) === $timezone)>{{ $timezone }}</option>
                        @endforeach
                    </select>
                    @error('timezone')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="date_format">Format tanggal</label>
                    <select id="date_format" name="date_format" required>
                        @foreach (['d/m/Y' => 'Tanggal/Bulan/Tahun', 'd-m-Y' => 'Tanggal-Bulan-Tahun', 'Y-m-d' => 'Tahun-Bulan-Tanggal'] as $format => $label)
                            <option value="{{ $format }}" @selected(old('date_format', $settings['date_format'] ?? 'd/m/Y') === $format)>{{ $label }} ({{ now()->format($format) }})</option>
                        @endforeach
                    </select>
                    @error('date_format')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="module-form-actions">
                    <x-ui.button type="submit">Simpan pengaturan umum</x-ui.button>
                </div>
            </form>
        </section>
    @elseif ($section === 'modules')
        @if ($errors->has('is_enabled'))
            <x-ui.alert type="error" title="Status modul tidak dapat diubah">{{ $errors->first('is_enabled') }}</x-ui.alert>
        @endif
        <section class="panel settings-panel">
            <div class="table-wrap">
                <table class="data-table module-status-table">
                    <thead>
                        <tr>
                            <th scope="col">Modul</th>
                            <th scope="col">Fungsi</th>
                            <th scope="col">Status</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $module)
                            <tr id="module-{{ $module['key'] }}">
                                <th scope="row">
                                    <span class="module-status-name"><x-ui.module-icon :name="$module['icon']" class="module-status-icon" />{{ $module['name'] }}</span>
                                    @if ($module['is_core'])
                                        <small class="module-status-note">Modul inti</small>
                                    @endif
                                </th>
                                <td>{{ $module['description'] }}</td>
                                <td>
                                    <x-ui.status-badge :status="$module['is_enabled'] ? 'active' : 'inactive'">
                                        {{ $module['is_enabled'] ? 'Aktif' : 'Nonaktif' }}
                                    </x-ui.status-badge>
                                </td>
                                <td class="table-actions">
                                    @if ($module['is_core'])
                                        <span class="text-muted">Selalu aktif</span>
                                    @elseif ($module['is_enabled'])
                                        <x-ui.confirm-dialog
                                            :id="'disable-module-'.$module['key']"
                                            :title="'Nonaktifkan '.$module['name'].'?'"
                                            confirm-label="Nonaktifkan modul"
                                        >
                                            <x-slot:trigger>
                                                <button class="button button-danger button-small" type="button">Nonaktifkan</button>
                                            </x-slot:trigger>
                                            <p>Modul tidak lagi tersedia melalui navigasi. Data yang sudah tersimpan tidak dihapus.</p>
                                            <x-slot:action>
                                                <form method="post" action="{{ route('settings.modules.update', $module['key']) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="is_enabled" value="0">
                                                    <button class="button button-danger" type="submit">Nonaktifkan modul</button>
                                                </form>
                                            </x-slot:action>
                                        </x-ui.confirm-dialog>
                                    @else
                                        <form method="post" action="{{ route('settings.modules.update', $module['key']) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="is_enabled" value="1">
                                            <button class="button button-secondary button-small" type="submit">Aktifkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @elseif (in_array($section, ['access', 'admissions'], true))
        @if ($section === 'admissions' && $resources === [])
            <section class="panel">
                <x-ui.empty-state
                    title="Modul penerimaan nonaktif"
                    description="Aktifkan modul ini untuk membuka data dan pengelolaannya."
                    action="Buka aktivasi modul"
                    :href="route('settings.show', 'modules')"
                />
            </section>
        @else
            <div class="settings-resource-list">
                @foreach ($resources as $resource)
                    <a class="panel settings-resource" id="resource-{{ $resource['table'] }}" href="{{ $resource['url'] }}">
                        <span><strong>{{ $resource['label'] }}</strong></span>
                        <span class="settings-resource-count">{{ number_format($resource['count']) }} data</span>
                        <span class="settings-card-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        @endif
    @elseif ($section === 'student-affairs')
        <section class="panel settings-panel">
            @if ($errors->any())
                <x-ui.alert type="error" title="Pengaturan presensi belum tersimpan">Periksa kembali nilai yang ditandai dan lengkapi koordinat jika validasi geofence diaktifkan.</x-ui.alert>
            @endif
            <form method="post" action="{{ route('settings.student-affairs.update') }}" class="module-form">
                @csrf
                @method('PUT')
                <div class="form-field">
                    <label for="location_name">Nama lokasi sekolah</label>
                    <input id="location_name" name="location_name" value="{{ old('location_name', $settings['student_attendance_location_name'] ?? $schoolName) }}" maxlength="255" required>
                    @error('location_name')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="latitude">Latitude</label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $settings['student_attendance_latitude'] ?? '') }}">
                    @error('latitude')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="longitude">Longitude</label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $settings['student_attendance_longitude'] ?? '') }}">
                    @error('longitude')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="radius_meter">Radius presensi (meter)</label>
                    <input id="radius_meter" name="radius_meter" type="number" min="10" max="10000" value="{{ old('radius_meter', $settings['student_attendance_radius_meter'] ?? 1000) }}" required>
                    @error('radius_meter')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="check_in_start">Jam mulai presensi masuk</label>
                    <input id="check_in_start" name="check_in_start" type="time" value="{{ old('check_in_start', substr((string) ($settings['student_attendance_check_in_start'] ?? '07:05'), 0, 5)) }}" required>
                    @error('check_in_start')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="check_in_deadline">Batas tepat waktu</label>
                    <input id="check_in_deadline" name="check_in_deadline" type="time" value="{{ old('check_in_deadline', substr((string) ($settings['student_attendance_check_in_deadline'] ?? '07:05'), 0, 5)) }}" required>
                    @error('check_in_deadline')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="check_out_start">Jam mulai presensi pulang</label>
                    <input id="check_out_start" name="check_out_start" type="time" value="{{ old('check_out_start', substr((string) ($settings['student_attendance_check_out_start'] ?? '12:25'), 0, 5)) }}" required>
                    @error('check_out_start')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field settings-toggle">
                    <input type="hidden" name="geofence_active" value="0">
                    <label class="switch-field" for="geofence_active">
                        <input id="geofence_active" name="geofence_active" type="checkbox" value="1" @checked((bool) old('geofence_active', $settings['student_attendance_geofence_active'] ?? false))>
                        <span>Aktifkan validasi radius GPS</span>
                    </label>
                    @error('geofence_active')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="notes">Keterangan</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000">{{ old('notes', $settings['student_attendance_notes'] ?? '') }}</textarea>
                    @error('notes')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="module-form-actions">
                    <x-ui.button type="submit">Simpan pengaturan Kesiswaan</x-ui.button>
                </div>
            </form>
        </section>
    @elseif (in_array($section, ['internships', 'exams'], true))
        @if ($resources === [])
            <section class="panel">
                <x-ui.empty-state
                    title="Modul belum aktif"
                    description="Aktifkan modul ini terlebih dahulu untuk membuka pengaturan dan data terkait."
                    action="Buka aktivasi modul"
                    :href="route('settings.show', 'modules')"
                />
            </section>
        @else
            @if ($section === 'internships')
                <div class="alert alert-info">
                    <span class="alert-icon">i</span>
                    <div class="alert-copy"><strong>Pengaturan tempat praktik</strong>Koordinat, radius GPS, hari kerja, dan jam presensi dikelola per tempat di data Tempat praktik.</div>
                </div>
            @else
                <div class="alert alert-info">
                    <span class="alert-icon">i</span>
                    <div class="alert-copy"><strong>Pengaturan jadwal ujian</strong>Visibilitas, waktu, durasi, ruang, toleransi keterlambatan, serta publikasi nilai diatur pada masing-masing jadwal.</div>
                </div>
            @endif
            <div class="settings-resource-list">
                @foreach ($resources as $resource)
                    <a class="panel settings-resource" id="resource-{{ $resource['table'] }}" href="{{ $resource['url'] }}">
                        <span><strong>{{ $resource['label'] }}</strong></span>
                        <span class="settings-resource-count">{{ number_format($resource['count']) }} data</span>
                        <span class="settings-card-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        @endif
    @elseif ($section === 'academics')
        <section class="panel settings-panel">
            <div class="section-heading">
                <div>
                    <h2>Periode akademik aktif</h2>
                    <p>Tahun ajaran dan semester ini digunakan pada ringkasan serta alur akademik lintas modul.</p>
                </div>
            </div>
            <form method="post" action="{{ route('core.academic-period.update') }}" class="module-form">
                @csrf
                @method('PUT')
                <div class="form-field" id="academic_year_id">
                    <label for="active_academic_year_id">Tahun ajaran</label>
                    <select id="active_academic_year_id" name="academic_year_id">
                        <option value="">Tidak ditentukan</option>
                        @foreach ($academicYears as $academicYear)
                            <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $activeAcademicYearId) === (string) $academicYear->id)>{{ $academicYear->name }} · {{ \Illuminate\Support\Str::headline($academicYear->status) }}</option>
                        @endforeach
                    </select>
                    @error('academic_year_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field" id="semester_id">
                    <label for="active_semester_id">Semester</label>
                    <select id="active_semester_id" name="semester_id">
                        <option value="">Tidak ditentukan</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected((string) old('semester_id', $activeSemesterId) === (string) $semester->id)>{{ $semester->academic_year_name }} · {{ $semester->name }}</option>
                        @endforeach
                    </select>
                    @error('semester_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="module-form-actions">
                    <x-ui.button type="submit">Simpan periode aktif</x-ui.button>
                </div>
            </form>
        </section>
        <div class="settings-resource-list settings-academic-resources">
            @foreach ($resources as $resource)
                <a class="panel settings-resource" id="resource-{{ $resource['table'] }}" href="{{ $resource['url'] }}">
                    <span><strong>{{ $resource['label'] }}</strong></span>
                    <span class="settings-resource-count">{{ number_format($resource['count']) }} data</span>
                    <span class="settings-card-arrow" aria-hidden="true">→</span>
                </a>
            @endforeach
        </div>
    @elseif ($section === 'attendance')
        <section class="panel settings-panel">
            <form method="post" action="{{ route('settings.attendance.update') }}" class="module-form">
                @csrf
                @method('PUT')
                <div class="form-field">
                    <label for="attendance_method">Metode presensi</label>
                    <select id="attendance_method" name="attendance_method" required>
                        @foreach (['manual' => 'Pencatatan manual', 'qr' => 'Kode QR', 'gps' => 'Lokasi GPS'] as $method => $label)
                            <option value="{{ $method }}" @selected(old('attendance_method', $settings['attendance_method'] ?? 'manual') === $method)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('attendance_method')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="late_tolerance_minutes">Toleransi keterlambatan (menit)</label>
                    <input id="late_tolerance_minutes" name="late_tolerance_minutes" type="number" min="0" max="180" value="{{ old('late_tolerance_minutes', $settings['late_tolerance_minutes'] ?? 0) }}" required>
                    @error('late_tolerance_minutes')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="start_time">Jam mulai presensi</label>
                    <input id="start_time" name="start_time" type="time" value="{{ old('start_time', $settings['start_time'] ?? '') }}">
                    @error('start_time')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="end_time">Jam akhir presensi</label>
                    <input id="end_time" name="end_time" type="time" value="{{ old('end_time', $settings['end_time'] ?? '') }}">
                    @error('end_time')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <fieldset class="settings-module-fieldset" id="work_days">
                    <legend>Hari aktif</legend>
                    @php($selectedDays = old('work_days', $settings['work_days'] ?? []))
                    <div class="settings-day-list">
                        @foreach ($weekDays as $day => $label)
                            <label class="settings-day-option">
                                <input type="checkbox" name="work_days[]" value="{{ $day }}" @checked(in_array($day, $selectedDays, true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('work_days')<small class="field-error">{{ $message }}</small>@enderror
                    @error('work_days.*')<small class="field-error">{{ $message }}</small>@enderror
                </fieldset>
                <div class="form-field">
                    <label for="correction_policy">Kebijakan koreksi</label>
                    <select id="correction_policy" name="correction_policy" required>
                        @foreach (['admin_only' => 'Hanya administrator', 'request_required' => 'Memerlukan permohonan', 'same_day' => 'Koreksi pada hari yang sama'] as $policy => $label)
                            <option value="{{ $policy }}" @selected(old('correction_policy', $settings['correction_policy'] ?? 'admin_only') === $policy)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('correction_policy')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="radius_meters">Radius GPS (meter)</label>
                    <input id="radius_meters" name="radius_meters" type="number" min="10" max="10000" value="{{ old('radius_meters', $settings['radius_meters'] ?? '') }}">
                    @error('radius_meters')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="latitude">Lintang (latitude)</label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $settings['latitude'] ?? '') }}">
                    @error('latitude')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="longitude">Bujur (longitude)</label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $settings['longitude'] ?? '') }}">
                    @error('longitude')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field settings-toggle">
                    <input type="hidden" name="service_enabled" value="0">
                    <label class="switch-field" for="service_enabled">
                        <input id="service_enabled" name="service_enabled" type="checkbox" value="1" @checked((bool) old('service_enabled', $settings['service_enabled'] ?? false))>
                        <span>Layanan presensi aktif</span>
                    </label>
                    @error('service_enabled')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="module-form-actions">
                    <x-ui.button type="submit">Simpan pengaturan presensi</x-ui.button>
                </div>
            </form>
        </section>
    @elseif ($section === 'profile')
        <section class="panel settings-panel">
            <form method="post" action="{{ route('profile.update') }}" class="module-form">
                @csrf
                @method('PUT')
                <div class="form-field">
                    <label for="name">Nama</label>
                    <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="255" required>
                    @error('name')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255" required>
                    @error('email')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="timezone">Zona waktu pribadi</label>
                    <select id="timezone" name="timezone" required>
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" @selected(old('timezone', $preferences['timezone'] ?? config('app.timezone')) === $timezone)>{{ $timezone }}</option>
                        @endforeach
                    </select>
                    @error('timezone')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="date_format">Format tanggal pribadi</label>
                    <select id="date_format" name="date_format" required>
                        @foreach (['d/m/Y' => 'Tanggal/Bulan/Tahun', 'd-m-Y' => 'Tanggal-Bulan-Tahun', 'Y-m-d' => 'Tahun-Bulan-Tanggal'] as $format => $label)
                            <option value="{{ $format }}" @selected(old('date_format', $preferences['date_format'] ?? 'd/m/Y') === $format)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('date_format')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="appearance_mode">Mode tampilan</label>
                    <select id="appearance_mode" name="appearance_mode" required>
                        @foreach ($appearanceModes as $mode => $label)
                            <option value="{{ $mode }}" @selected(old('appearance_mode', $preferences['appearance_mode'] ?? 'light') === $mode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('appearance_mode')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="appearance_density">Kerapatan tampilan</label>
                    <select id="appearance_density" name="appearance_density" required>
                        @foreach ($appearanceDensities as $density => $label)
                            <option value="{{ $density }}" @selected(old('appearance_density', $preferences['appearance_density'] ?? 'comfortable') === $density)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('appearance_density')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="appearance_theme">Tema warna</label>
                    <select id="appearance_theme" name="appearance_theme" required>
                        @foreach ($appearanceThemes as $theme => $label)
                            <option value="{{ $theme }}" @selected(old('appearance_theme', $preferences['appearance_theme'] ?? 'default') === $theme)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('appearance_theme')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="module-form-actions">
                    <x-ui.button type="submit">Simpan profil</x-ui.button>
                </div>
            </form>
        </section>
    @elseif ($section === 'security')
        <section class="panel settings-panel">
            <form method="post" action="{{ route('profile.password') }}" class="module-form">
                @csrf
                @method('PUT')
                <div class="form-field">
                    <label for="current_password">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    @error('current_password')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="password">Kata sandi baru (minimal 12 karakter)</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
                    @error('password')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                </div>
                <div class="module-form-actions">
                    <x-ui.button type="submit">Perbarui kata sandi</x-ui.button>
                </div>
            </form>
        </section>
    @endif
        </div>
        @if ($settingItems !== [])
            <aside class="settings-index-panel" aria-label="Pengaturan di halaman ini">
                <div class="settings-index-heading">Di halaman ini</div>
                <nav class="settings-index-list">
                    @foreach ($settingItems as $item)
                        <a href="#{{ $item['id'] }}">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            </aside>
        @endif
    </div>
@endsection
