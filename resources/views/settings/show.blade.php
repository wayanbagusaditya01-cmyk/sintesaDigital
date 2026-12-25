@extends('layouts.app')

@section('title', $sectionInfo['title'])

@section('content')
    @include('partials.page-header', [
        'title' => $sectionInfo['title'],
        'description' => $sectionInfo['description'],
        'breadcrumbs' => $breadcrumbs,
    ])

    @if ($section !== 'school-settings')
    <nav class="workspace-tabs settings-tabs" aria-label="{{ in_array($section, ['profile', 'security'], true) ? 'Pengaturan pribadi' : 'Kategori pengaturan' }}">
        @foreach ($sectionNavigation as $navigationItem)
            <a href="{{ $navigationItem['url'] }}" @if ($navigationItem['key'] === $section) aria-current="page" @endif>
                {{ $navigationItem['title'] }}
            </a>
        @endforeach
    </nav>
    @endif

    <div class="settings-workspace-layout">
        <div class="settings-workspace-main">
    @if ($section === 'school-settings')
        <section class="panel settings-panel unified-settings-section" id="settings-general">
            <div class="section-heading"><div><h2>Umum</h2><p>Pengaturan wilayah dan tampilan waktu aplikasi.</p></div></div>
            <form method="post" action="{{ route('settings.general.update') }}" class="module-form">
                @csrf @method('PUT')
                <div class="form-field">
                    <label for="timezone">Zona waktu</label>
                    <select id="timezone" name="timezone" required>
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" @selected(old('timezone', $settings['timezone'] ?? config('app.timezone')) === $timezone)>{{ $timezone }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field">
                    <label for="date_format">Format tanggal</label>
                    <select id="date_format" name="date_format" required>
                        @foreach (['d/m/Y' => 'Tanggal/Bulan/Tahun', 'd-m-Y' => 'Tanggal-Bulan-Tahun', 'Y-m-d' => 'Tahun-Bulan-Tanggal'] as $format => $label)
                            <option value="{{ $format }}" @selected(old('date_format', $settings['date_format'] ?? 'd/m/Y') === $format)>{{ $label }} ({{ now()->format($format) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="module-form-actions"><x-ui.button type="submit">Simpan pengaturan umum</x-ui.button></div>
            </form>
        </section>

        <section class="panel settings-panel unified-settings-section" id="settings-school">
            <div class="section-heading"><div><h2>Sekolah</h2><p>Identitas dan informasi utama sekolah.</p></div></div>
            <form method="post" action="{{ route('settings.school.update') }}" class="module-form" enctype="multipart/form-data">
                @csrf @method('PUT')
                <input type="hidden" name="is_active" value="1">
                <div class="form-field"><label for="school-name">Nama sekolah</label><input id="school-name" name="name" value="{{ old('name', $profile->name) }}" required></div>
                <div class="form-field"><label for="school-npsn">NPSN</label><input id="school-npsn" name="npsn" value="{{ old('npsn', $profile->npsn) }}"></div>
                <div class="form-field"><label for="school-level">Jenjang pendidikan</label><input id="school-level" name="education_level" value="{{ old('education_level', $profile->education_level) }}"></div>
                <div class="form-field"><label for="school-phone">Nomor telepon</label><input id="school-phone" name="phone" value="{{ old('phone', $profile->phone) }}"></div>
                <div class="form-field"><label for="school-email">Email sekolah</label><input id="school-email" name="email" type="email" value="{{ old('email', $profile->email) }}"></div>
                <div class="form-field"><label for="school-website">Situs web</label><input id="school-website" name="website" type="url" value="{{ old('website', $profile->website) }}"></div>
                <div class="form-field"><label for="school-logo">Logo sekolah</label><input id="school-logo" name="logo" type="file" accept="image/*"></div>
                <div class="form-field"><label for="school-address">Alamat</label><textarea id="school-address" name="address" rows="3">{{ old('address', $profile->address) }}</textarea></div>
                <div class="form-field"><label for="principal_person_id">Kepala sekolah dari data warga sekolah</label><select id="principal_person_id" name="principal_person_id"><option value="">Tidak ditautkan</option>@foreach ($people as $person)@php($personName = collect([$person->first_name, $person->middle_name, $person->last_name])->filter()->implode(' '))<option value="{{ $person->id }}" @selected((string) old('principal_person_id', $profile->principal_person_id) === (string) $person->id)>{{ $personName }}</option>@endforeach</select></div>
                <div class="form-field"><label for="school-principal">Nama kepala sekolah</label><input id="school-principal" name="principal_name" value="{{ old('principal_name', $profile->principal_name) }}"></div>
                <div class="form-field"><label for="principal_nip">NIP kepala sekolah</label><input id="principal_nip" name="principal_nip" value="{{ old('principal_nip', $profile->principal_nip) }}"></div>
                <div class="form-field"><label for="principal_email">Email kepala sekolah</label><input id="principal_email" name="principal_email" type="email" value="{{ old('principal_email', $profile->principal_email) }}"></div>
                <div class="module-form-actions"><x-ui.button type="submit">Simpan identitas sekolah</x-ui.button></div>
            </form>
        </section>

        <section class="panel settings-panel unified-settings-section" id="settings-access">
            <div class="section-heading"><div><h2>Akses</h2><p>Status peran dan daftar hak akses yang diberikan.</p></div></div>
            <div class="role-settings-list">
                @foreach ($roles as $role)
                    <article class="role-settings-row">
                        <div class="role-settings-header">
                            <div>
                                <strong>{{ ['Administrator' => 'Admin', 'Teacher' => 'Guru', 'Student' => 'Siswa'][$role['name']] ?? $role['name'] }}</strong>
                                @if ($role['description'])<small>{{ $role['description'] }}</small>@endif
                            </div>
                            @if ($role['is_protected'])
                                <small class="role-protected">Tidak dapat dinonaktifkan</small>
                            @else
                                <form method="post" action="{{ route('settings.access.update', $role['id']) }}" class="role-status-form">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="is_active" value="{{ $role['is_active'] ? '0' : '1' }}">
                                    <button class="toggle-switch {{ $role['is_active'] ? 'is-on' : '' }}" type="submit" role="switch" aria-checked="{{ $role['is_active'] ? 'true' : 'false' }}" aria-label="Status peran {{ $role['name'] }}"><span></span></button>
                                </form>
                            @endif
                        </div>
                        @if ($role['permissions'])
                            <ul class="role-permission-list">
                                @foreach ($role['permissions'] as $permission)
                                    <li>{{ $permission }}</li>
                                @endforeach
                            </ul>
                        @else
                            <small class="text-muted">Belum ada akses yang diberikan.</small>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="panel settings-panel unified-settings-section" id="settings-modules">
            <div class="section-heading"><div><h2>Modul</h2><p>Aktifkan modul dan kelola pengaturannya pada halaman ini.</p></div></div>
            <div class="module-settings-list">
                @foreach ($modules as $module)
                    <article class="module-settings-row" id="module-status-{{ $module['key'] }}">
                        <div class="module-settings-header">
                            <div><strong>{{ $module['name'] }}</strong><small>{{ $module['description'] }}</small></div>
                            @if ($module['is_core'] && $module['key'] !== 'exams')
                                <span class="role-protected">Modul inti</span>
                            @else
                                <form method="post" action="{{ route('settings.modules.update', $module['key']) }}" class="role-status-form">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="is_enabled" value="{{ $module['is_enabled'] ? '0' : '1' }}">
                                    <button class="toggle-switch {{ $module['is_enabled'] ? 'is-on' : '' }}" type="submit" role="switch" aria-checked="{{ $module['is_enabled'] ? 'true' : 'false' }}" aria-label="Status modul {{ $module['name'] }}"><span></span></button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="module-settings-details">
                <article class="module-settings-detail" id="module-attendance">
                    <h3>Presensi</h3>
                    <form method="post" action="{{ route('settings.attendance.update') }}" class="module-form">
                        @csrf @method('PUT')
                        <div class="form-field"><label for="attendance_method">Metode presensi</label><select id="attendance_method" name="attendance_method"><option value="manual" @selected(($settings['attendance_method'] ?? 'manual') === 'manual')>Pencatatan manual</option><option value="qr" @selected(($settings['attendance_method'] ?? '') === 'qr')>Kode QR</option><option value="gps" @selected(($settings['attendance_method'] ?? '') === 'gps')>Lokasi GPS</option></select></div>
                        <div class="form-field"><label for="late_tolerance_minutes">Toleransi keterlambatan (menit)</label><input id="late_tolerance_minutes" name="late_tolerance_minutes" type="number" min="0" max="180" value="{{ old('late_tolerance_minutes', $settings['late_tolerance_minutes'] ?? 0) }}"></div>
                        <div class="form-field"><label for="start_time">Jam mulai presensi</label><input id="start_time" name="start_time" type="time" value="{{ old('start_time', $settings['start_time'] ?? '') }}"></div>
                        <div class="form-field"><label for="end_time">Jam akhir presensi</label><input id="end_time" name="end_time" type="time" value="{{ old('end_time', $settings['end_time'] ?? '') }}"></div>
                        <fieldset class="settings-module-fieldset" id="work_days"><legend>Hari aktif</legend><div class="settings-day-list">@foreach ($weekDays as $day => $label)<label class="settings-day-option"><input type="checkbox" name="work_days[]" value="{{ $day }}" @checked(in_array($day, old('work_days', $settings['work_days'] ?? []), true) )><span>{{ $label }}</span></label>@endforeach</div></fieldset>
                        <div class="form-field"><label for="correction_policy">Kebijakan koreksi</label><select id="correction_policy" name="correction_policy"><option value="admin_only" @selected(($settings['correction_policy'] ?? 'admin_only') === 'admin_only')>Hanya administrator</option><option value="request_required" @selected(($settings['correction_policy'] ?? '') === 'request_required')>Memerlukan permohonan</option><option value="same_day" @selected(($settings['correction_policy'] ?? '') === 'same_day')>Koreksi pada hari yang sama</option></select></div>
                        <div class="form-field"><label for="radius_meters">Radius GPS (meter)</label><input id="radius_meters" name="radius_meters" type="number" min="10" max="10000" value="{{ old('radius_meters', $settings['radius_meters'] ?? '') }}"></div>
                        <div class="form-field"><label for="latitude">Lintang (latitude)</label><input id="latitude" name="latitude" type="number" step="any" value="{{ old('latitude', $settings['latitude'] ?? '') }}"></div>
                        <div class="form-field"><label for="longitude">Bujur (longitude)</label><input id="longitude" name="longitude" type="number" step="any" value="{{ old('longitude', $settings['longitude'] ?? '') }}"></div>
                        <div class="module-form-actions"><x-ui.button type="submit">Simpan pengaturan presensi</x-ui.button></div>
                    </form>
                </article>

                <article class="module-settings-detail" id="module-student-affairs">
                    <h3>Kesiswaan</h3>
                    <form method="post" action="{{ route('settings.student-affairs.update') }}" class="module-form">
                        @csrf @method('PUT')
                        <div class="form-field"><label for="location_name">Nama lokasi sekolah</label><input id="location_name" name="location_name" value="{{ old('location_name', $settings['student_attendance_location_name'] ?? $schoolName) }}" required></div>
                        <div class="form-field"><label for="student_latitude">Latitude</label><input id="student_latitude" name="latitude" type="number" step="any" value="{{ old('latitude', $settings['student_attendance_latitude'] ?? '') }}"></div>
                        <div class="form-field"><label for="student_longitude">Longitude</label><input id="student_longitude" name="longitude" type="number" step="any" value="{{ old('longitude', $settings['student_attendance_longitude'] ?? '') }}"></div>
                        <div class="form-field"><label for="radius_meter">Radius presensi (meter)</label><input id="radius_meter" name="radius_meter" type="number" min="10" max="10000" value="{{ old('radius_meter', $settings['student_attendance_radius_meter'] ?? 1000) }}" required></div>
                        <div class="form-field"><label for="check_in_start">Jam mulai presensi masuk</label><input id="check_in_start" name="check_in_start" type="time" value="{{ old('check_in_start', substr((string) ($settings['student_attendance_check_in_start'] ?? '07:05'), 0, 5)) }}" required></div>
                        <div class="form-field"><label for="check_in_deadline">Batas tepat waktu</label><input id="check_in_deadline" name="check_in_deadline" type="time" value="{{ old('check_in_deadline', substr((string) ($settings['student_attendance_check_in_deadline'] ?? '07:05'), 0, 5)) }}" required></div>
                        <div class="form-field"><label for="check_out_start">Jam mulai presensi pulang</label><input id="check_out_start" name="check_out_start" type="time" value="{{ old('check_out_start', substr((string) ($settings['student_attendance_check_out_start'] ?? '12:25'), 0, 5)) }}" required></div>
                        <div class="form-field settings-toggle"><input type="hidden" name="geofence_active" value="0"><label class="switch-field" for="geofence_active"><input id="geofence_active" name="geofence_active" type="checkbox" value="1" @checked((bool) old('geofence_active', $settings['student_attendance_geofence_active'] ?? false))><span>Aktifkan validasi radius GPS</span></label></div>
                        <div class="form-field"><label for="notes">Keterangan</label><textarea id="notes" name="notes" rows="3">{{ old('notes', $settings['student_attendance_notes'] ?? '') }}</textarea></div>
                        <div class="module-form-actions"><x-ui.button type="submit">Simpan pengaturan Kesiswaan</x-ui.button></div>
                    </form>
                </article>

                <article class="module-settings-detail" id="module-academics">
                    <h3>Akademik</h3>
                    <form method="post" action="{{ route('core.academic-period.update') }}" class="module-form">
                        @csrf @method('PUT')
                        <div class="form-field"><label for="active_academic_year_id">Tahun ajaran</label><select id="active_academic_year_id" name="academic_year_id"><option value="">Tidak ditentukan</option>@foreach ($academicYears as $academicYear)<option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $activeAcademicYearId) === (string) $academicYear->id)>{{ $academicYear->name }}</option>@endforeach</select></div>
                        <div class="form-field"><label for="active_semester_id">Semester</label><select id="active_semester_id" name="semester_id"><option value="">Tidak ditentukan</option>@foreach ($semesters as $semester)<option value="{{ $semester->id }}" @selected((string) old('semester_id', $activeSemesterId) === (string) $semester->id)>{{ $semester->academic_year_name }} · {{ $semester->name }}</option>@endforeach</select></div>
                        <div class="module-form-actions"><x-ui.button type="submit">Simpan periode aktif</x-ui.button></div>
                    </form>
                </article>

                <article class="module-settings-detail" id="module-admissions">
                    <h3>SPMB / Penerimaan siswa</h3>
                    <div class="alert alert-warning">
                        <span class="alert-icon">!</span>
                        <div class="alert-copy"><strong>Pengaturan melekat pada data penerimaan</strong>Pengaturan siklus, periode, jalur, program, dan kuota dikelola pada record masing-masing. Tidak ada shortcut yang akan membuka halaman lain dari pengaturan ini.</div>
                    </div>
                </article>

                <article class="module-settings-detail" id="module-internships">
                    <h3>PKL</h3>
                    <div class="alert alert-warning">
                        <span class="alert-icon">!</span>
                        <div class="alert-copy"><strong>Pengaturan melekat pada tempat praktik</strong>Koordinat, radius GPS, hari kerja, dan jam presensi dikonfigurasi pada setiap tempat praktik. Tidak ada shortcut yang akan membuka halaman lain dari pengaturan ini.</div>
                    </div>
                </article>

                <article class="module-settings-detail" id="module-exams">
                    <h3>Ujian</h3>
                    <p class="settings-module-description">Tentukan perilaku umum pelaksanaan ujian. Jadwal yang dibuat atau diperbarui akan menggunakan pilihan waktu di bawah.</p>
                    <form method="post" action="{{ route('settings.exams.update') }}" class="module-form exam-settings-form">
                        @csrf @method('PUT')
                        <div class="form-field">
                            <label for="exam_start_mode">Mulai ujian</label>
                            <select id="exam_start_mode" name="exam_start_mode" required>
                                <option value="jadwal" @selected(old('exam_start_mode', $settings['exam_start_mode'] ?? 'jadwal') === 'jadwal')>Otomatis berdasarkan jadwal</option>
                                <option value="manual" @selected(old('exam_start_mode', $settings['exam_start_mode'] ?? 'jadwal') === 'manual')>Manual oleh guru/pengawas</option>
                            </select>
                            <small class="field-hint">Ujian dapat dimulai otomatis berdasarkan jadwal yang ditetapkan atau dimulai secara manual oleh guru/pengawas.</small>
                            @error('exam_start_mode')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-field">
                            <label for="exam_end_mode">Akhiri ujian</label>
                            <select id="exam_end_mode" name="exam_end_mode" required>
                                <option value="jadwal" @selected(old('exam_end_mode', $settings['exam_end_mode'] ?? 'jadwal') === 'jadwal')>Otomatis berdasarkan jadwal</option>
                                <option value="manual" @selected(old('exam_end_mode', $settings['exam_end_mode'] ?? 'jadwal') === 'manual')>Manual oleh guru/pengawas</option>
                            </select>
                            <small class="field-hint">Ujian dapat ditutup otomatis berdasarkan jadwal yang ditetapkan atau secara manual oleh guru/pengawas.</small>
                            @error('exam_end_mode')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-field">
                            <label for="exam_countdown_mode">Mulai hitung mundur</label>
                            <select id="exam_countdown_mode" name="exam_countdown_mode" required>
                                <option value="siswa" @selected(old('exam_countdown_mode', $settings['exam_countdown_mode'] ?? 'jadwal') === 'siswa')>Saat siswa memulai ujian</option>
                                <option value="jadwal" @selected(old('exam_countdown_mode', $settings['exam_countdown_mode'] ?? 'jadwal') === 'jadwal')>Saat jadwal ujian dibuka</option>
                            </select>
                            <small class="field-hint">Jika hitung mundur dimulai saat siswa memulai ujian, siswa dapat tetap mengerjakan setelah jadwal ujian berakhir.</small>
                            @error('exam_countdown_mode')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-field">
                            <label for="exam_violation_tolerance">Jumlah toleransi pelanggaran</label>
                            <input id="exam_violation_tolerance" name="exam_violation_tolerance" type="number" min="0" max="10" step="1" value="{{ old('exam_violation_tolerance', $settings['exam_violation_tolerance'] ?? 3) }}" required>
                            <small class="field-hint">Masukkan angka 0–10. Nilai 0 berarti tidak ada toleransi dan siswa diblokir pada pelanggaran pertama.</small>
                            @error('exam_violation_tolerance')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="exam-settings-actions"><x-ui.button type="submit">Simpan Pengaturan Ujian</x-ui.button></div>
                    </form>
                </article>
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
                    <label for="language">Bahasa</label>
                    <select id="language" name="language" required>
                        @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $language => $label)
                            <option value="{{ $language }}" @selected(old('language', $preferences['language'] ?? 'id') === $language)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('language')<small class="field-error">{{ $message }}</small>@enderror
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
                        @if (isset($item['children']))
                            <details class="settings-index-dropdown" open>
                                <summary>{{ $item['label'] }}</summary>
                                <a class="settings-index-parent" href="#{{ $item['id'] }}">{{ $item['label'] }} (umum)</a>
                                <div class="settings-index-children">
                                    @foreach ($item['children'] as $child)
                                        <a href="#{{ $child['id'] }}">{{ $child['label'] }}</a>
                                    @endforeach
                                </div>
                            </details>
                        @else
                            <a href="#{{ $item['id'] }}">{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                </nav>
            </aside>
        @endif
    </div>
@endsection
