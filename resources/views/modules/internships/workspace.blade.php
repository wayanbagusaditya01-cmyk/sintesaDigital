@extends('layouts.app')

@php
    $editing = isset($form) && $form && $record;
    $pageUrl = route('modules.internships.index', $page);
    $title = $editing ? 'Ubah '.$pageInfo['title'] : (isset($form) && $form ? 'Tambah '.$pageInfo['title'] : $pageInfo['title']);
    $weekdayLabels = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $selectedWorkdays = isset($form) && $form && $record && $page === 'places' ? json_decode($record->work_days ?: '[]', true) : [1, 2, 3, 4, 5];
@endphp

@section('title', $title.' · PKL')

@section('content')
    @include('partials.page-header', [
        'title' => $title,
        'description' => match ($page) {
            'periods' => 'Atur periode, tahun ajaran, dan masa pelaksanaan PKL.',
            'places' => 'Kelola data mitra, lokasi presensi, jadwal kerja, dan hari libur.',
            'mentors' => 'Kelola pembimbing sekolah dan pembimbing dari tempat praktik.',
            'placements' => 'Tempatkan siswa ke mitra dan periode, lalu tetapkan pembimbingnya.',
            'attendance' => 'Pantau catatan masuk, pulang, keterlambatan, dan izin siswa PKL.',
            'journals' => 'Tinjau kegiatan yang dikirim siswa dan berikan keputusan beserta catatan.',
            'grades' => 'Simpan draf atau terbitkan nilai akhir praktik kerja lapangan.',
        },
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'PKL', 'url' => route('modules.show', 'internships')],
            ['label' => $pageInfo['title']],
        ],
        'actions' => isset($form) && $form
            ? new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.$pageUrl.'">Kembali</a>')
            : (in_array($page, ['periods', 'places', 'mentors', 'placements'], true)
                ? new \Illuminate\Support\HtmlString('<a class="button" href="'.route('modules.internships.create', $page).'">Tambah data</a>')
                : null),
    ])
    @include('modules.internships.partials.navigation', ['page' => $page])

    @if (session('success'))
        <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Periksa kembali data yang dimasukkan">
            <ul class="mb-0 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </x-ui.alert>
    @endif

    @if (isset($form) && $form)
        <section class="panel module-record-panel">
            <form method="post" action="{{ $editing ? route('modules.internships.update', [$page, $record->id]) : route('modules.internships.store', $page) }}" class="module-form internship-form">
                @csrf
                @if ($editing) @method('PUT') @endif
                @if ($page === 'periods')
                    <div class="form-field"><label for="name">Nama periode</label><input id="name" name="name" maxlength="150" value="{{ old('name', $record->name ?? '') }}" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="academic_year_id">Tahun ajaran</label><select id="academic_year_id" name="academic_year_id"><option value="">Tidak ditautkan</option>@foreach ($academicYears as $year)<option value="{{ $year->id }}" @selected(old('academic_year_id', $record->academic_year_id ?? '') == $year->id)>{{ $year->name }}</option>@endforeach</select></div>
                    <div class="form-field"><label for="starts_on">Tanggal mulai</label><input id="starts_on" name="starts_on" type="date" value="{{ old('starts_on', $record->starts_on ?? '') }}" required>@error('starts_on')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="ends_on">Tanggal selesai</label><input id="ends_on" name="ends_on" type="date" value="{{ old('ends_on', $record->ends_on ?? '') }}" required>@error('ends_on')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="status">Status periode</label><select id="status" name="status"><option value="waiting" @selected(old('status', $record->status ?? 'waiting') === 'waiting')>Menunggu</option><option value="active" @selected(old('status', $record->status ?? '') === 'active')>Aktif</option><option value="completed" @selected(old('status', $record->status ?? '') === 'completed')>Selesai</option></select><small class="field-hint">Hanya satu periode dapat aktif. Mengaktifkan periode ini akan menutup periode aktif sebelumnya.</small></div>
                @elseif ($page === 'places')
                    <div class="form-field"><label for="name">Nama tempat praktik</label><input id="name" name="name" maxlength="150" value="{{ old('name', $record->name ?? '') }}" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="contact">Kontak</label><input id="contact" name="contact" maxlength="100" value="{{ old('contact', $record->contact ?? '') }}"></div>
                    <div class="form-field"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $record->email ?? '') }}"></div>
                    <div class="form-field internship-form-wide"><label for="address">Alamat</label><textarea id="address" name="address" rows="3">{{ old('address', $record->address ?? '') }}</textarea></div>
                    <div class="form-field"><label for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $record->latitude ?? '') }}"></div>
                    <div class="form-field"><label for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $record->longitude ?? '') }}"></div>
                    <div class="form-field"><label for="attendance_radius_meters">Radius presensi (meter)</label><input id="attendance_radius_meters" name="attendance_radius_meters" type="number" min="10" max="10000" value="{{ old('attendance_radius_meters', $record->attendance_radius_meters ?? 150) }}" required></div>
                    <fieldset class="settings-module-fieldset internship-form-wide"><legend>Hari kerja</legend><div class="settings-day-list">@foreach ($weekdayLabels as $number => $label)<label class="settings-day-option"><input type="checkbox" name="work_days[]" value="{{ $number }}" @checked(in_array($number, array_map('intval', old('work_days', $selectedWorkdays)), true))><span>{{ $label }}</span></label>@endforeach</div></fieldset>
                    <div class="form-field"><label for="check_in_start">Absen masuk dibuka</label><input id="check_in_start" name="check_in_start" type="time" value="{{ old('check_in_start', isset($record) ? substr((string) $record->check_in_start, 0, 5) : '') }}"></div>
                    <div class="form-field"><label for="check_in_end">Batas tepat waktu</label><input id="check_in_end" name="check_in_end" type="time" value="{{ old('check_in_end', isset($record) ? substr((string) $record->check_in_end, 0, 5) : '') }}"></div>
                    <div class="form-field"><label for="check_out_start">Absen pulang dibuka</label><input id="check_out_start" name="check_out_start" type="time" value="{{ old('check_out_start', isset($record) ? substr((string) $record->check_out_start, 0, 5) : '') }}"></div>
                    <div class="form-field"><label for="check_out_end">Batas absen pulang</label><input id="check_out_end" name="check_out_end" type="time" value="{{ old('check_out_end', isset($record) ? substr((string) $record->check_out_end, 0, 5) : '') }}"></div>
                    <div class="form-field internship-form-wide"><input type="hidden" name="is_active" value="0"><label class="switch-field" for="is_active"><input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $record->is_active ?? true))><span>Tempat praktik aktif dan dapat digunakan untuk penempatan</span></label></div>
                @elseif ($page === 'mentors')
                    <div class="form-field"><label for="mentor_type">Jenis pembimbing</label><select id="mentor_type" name="mentor_type" data-mentor-type><option value="school" @selected(old('mentor_type', $record->mentor_type ?? 'school') === 'school')>Pembimbing sekolah</option><option value="industry" @selected(old('mentor_type', $record->mentor_type ?? '') === 'industry')>Pembimbing industri</option></select></div>
                    <div class="form-field" data-school-mentor><label for="teacher_profile_id">Profil guru</label><select id="teacher_profile_id" name="teacher_profile_id"><option value="">Pilih guru</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(old('teacher_profile_id', $record->teacher_profile_id ?? '') == $teacher->id)>{{ trim($teacher->first_name.' '.$teacher->middle_name.' '.$teacher->last_name) }}</option>@endforeach</select>@error('teacher_profile_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field" data-industry-mentor data-industry-identity><label for="person_id">Identitas pembimbing yang sudah ada</label><select id="person_id" name="person_id"><option value="">Pilih identitas (atau buat akun baru)</option>@foreach ($people as $person)<option value="{{ $person->id }}" @selected(old('person_id', $record->person_id ?? '') == $person->id)>{{ trim($person->first_name.' '.$person->middle_name.' '.$person->last_name) }}</option>@endforeach</select>@error('person_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field" data-industry-mentor><label for="pkl_place_id">Tempat praktik binaan</label><select id="pkl_place_id" name="pkl_place_id"><option value="">Pilih tempat</option>@foreach ($places as $place)<option value="{{ $place->id }}" @selected(old('pkl_place_id', $record->pkl_place_id ?? '') == $place->id)>{{ $place->name }}</option>@endforeach</select>@error('pkl_place_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field" data-industry-mentor data-account-existing><label for="user_id">Akun pembimbing yang sudah ada</label><select id="user_id" name="user_id"><option value="">Pilih akun yang sudah ada</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected(old('user_id', $record->user_id ?? '') == $user->id)>{{ $user->name }} · {{ $user->email }}</option>@endforeach</select></div>
                    <div class="form-field internship-form-wide" data-industry-mentor><label class="switch-field" for="create_account"><input id="create_account" name="create_account" type="checkbox" value="1" data-create-mentor-account @checked(old('create_account'))><span>Buat akun baru untuk pembimbing industri ini</span></label></div>
                    <div class="form-field" data-new-mentor-account><label for="account_name">Nama pembimbing</label><input id="account_name" name="account_name" maxlength="255" value="{{ old('account_name') }}"></div>
                    <div class="form-field" data-new-mentor-account><label for="account_email">Email login</label><input id="account_email" name="account_email" type="email" maxlength="255" value="{{ old('account_email') }}"></div>
                    <div class="form-field" data-new-mentor-account><label for="account_password">Kata sandi awal (minimal 12 karakter)</label><input id="account_password" name="account_password" type="password" minlength="12" autocomplete="new-password"></div>
                    <div class="form-field" data-new-mentor-account><label for="account_password_confirmation">Ulangi kata sandi</label><input id="account_password_confirmation" name="account_password_confirmation" type="password" minlength="12" autocomplete="new-password"></div>
                    <div class="form-field"><label for="employee_number">NIP / nomor pegawai</label><input id="employee_number" name="employee_number" maxlength="32" value="{{ old('employee_number', $record->employee_number ?? '') }}"></div>
                    <div class="form-field"><label for="position">Jabatan</label><input id="position" name="position" maxlength="150" value="{{ old('position', $record->position ?? '') }}"></div>
                    <div class="form-field"><label for="phone">Nomor telepon</label><input id="phone" name="phone" maxlength="32" value="{{ old('phone', $record->phone ?? '') }}"></div>
                    <div class="form-field internship-form-wide"><input type="hidden" name="is_active" value="0"><label class="switch-field" for="mentor_active"><input id="mentor_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $record->is_active ?? true))><span>Pembimbing aktif</span></label></div>
                @elseif ($page === 'placements')
                    <div class="form-field internship-form-wide"><label for="student_profile_id">Siswa peserta</label><select id="student_profile_id" name="student_profile_id" data-student-profile required><option value="">Pilih siswa</option>@foreach ($students as $student)<option value="{{ $student->student_profile_id }}" @selected(old('student_profile_id', $record->student_profile_id ?? '') == $student->student_profile_id)>{{ $student->student_number ?: 'NIS belum dicatat' }} · {{ trim($student->first_name.' '.$student->middle_name.' '.$student->last_name) }} · {{ $student->class_name ?? 'Kelas belum diatur' }}</option>@endforeach</select>@error('student_profile_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="student_enrollment_id">Kelas aktif</label><select id="student_enrollment_id" name="student_enrollment_id" data-student-enrollment required><option value="">Pilih kelas aktif</option>@foreach ($students as $student)<option value="{{ $student->enrollment_id }}" data-profile="{{ $student->student_profile_id }}" @selected(old('student_enrollment_id', $record->student_enrollment_id ?? '') == $student->enrollment_id)>{{ trim($student->first_name.' '.$student->middle_name.' '.$student->last_name) }} · {{ $student->class_name ?? 'Kelas' }}</option>@endforeach</select>@error('student_enrollment_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="pkl_period_id">Periode aktif</label><select id="pkl_period_id" name="pkl_period_id" required><option value="">Pilih periode</option>@foreach ($periods as $period)<option value="{{ $period->id }}" @selected(old('pkl_period_id', $record->pkl_period_id ?? '') == $period->id)>{{ $period->name }}</option>@endforeach</select>@error('pkl_period_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="pkl_place_id">Tempat praktik</label><select id="pkl_place_id" name="pkl_place_id" data-placement-place required><option value="">Pilih tempat</option>@foreach ($places as $place)<option value="{{ $place->id }}" @selected(old('pkl_place_id', $record->pkl_place_id ?? '') == $place->id)>{{ $place->name }}</option>@endforeach</select>@error('pkl_place_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="form-field"><label for="school_mentor_id">Pembimbing sekolah</label><select id="school_mentor_id" name="school_mentor_id"><option value="">Belum ditentukan</option>@foreach ($mentors->where('mentor_type', 'school') as $mentor)<option value="{{ $mentor->id }}" @selected(old('school_mentor_id', $record->school_mentor_id ?? '') == $mentor->id)>{{ $mentor->name }}</option>@endforeach</select></div>
                    <div class="form-field"><label for="industry_mentor_id">Pembimbing industri</label><select id="industry_mentor_id" name="industry_mentor_id" data-industry-mentor-select><option value="">Belum ditentukan</option>@foreach ($mentors->where('mentor_type', 'industry') as $mentor)<option value="{{ $mentor->id }}" data-place="{{ $mentor->pkl_place_id }}" @selected(old('industry_mentor_id', $record->industry_mentor_id ?? '') == $mentor->id)>{{ $mentor->name }}</option>@endforeach</select></div>
                    <div class="form-field"><label for="placement_starts_on">Tanggal mulai penempatan</label><input id="placement_starts_on" name="starts_on" type="date" value="{{ old('starts_on', $record->starts_on ?? '') }}"></div>
                    <div class="form-field"><label for="placement_ends_on">Tanggal selesai penempatan</label><input id="placement_ends_on" name="ends_on" type="date" value="{{ old('ends_on', $record->ends_on ?? '') }}"></div>
                    <div class="form-field"><label for="placement_status">Status penempatan</label><select id="placement_status" name="status"><option value="active" @selected(old('status', $record->status ?? 'active') === 'active')>Aktif</option><option value="completed" @selected(old('status', $record->status ?? '') === 'completed')>Selesai</option><option value="cancelled" @selected(old('status', $record->status ?? '') === 'cancelled')>Dibatalkan</option></select></div>
                @endif
                <div class="module-form-actions"><a class="button button-secondary" href="{{ $pageUrl }}">Batal</a><x-ui.button type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan' }}</x-ui.button></div>
            </form>
        </section>

        @if ($page === 'places' && $editing)
            <section class="panel module-record-panel mt-4">
                <div class="section-heading"><div><h2>Hari libur tempat praktik</h2><p>Tanggal libur tidak dapat digunakan untuk presensi siswa.</p></div></div>
                <form method="post" action="{{ route('modules.internships.holidays.store', $record->id) }}" class="exam-filter-bar">
                    @csrf
                    <label class="form-field"><span>Nama libur</span><input name="name" maxlength="150" required></label>
                    <label class="form-field"><span>Mulai</span><input name="starts_on" type="date" required></label>
                    <label class="form-field"><span>Selesai</span><input name="ends_on" type="date" required></label>
                    <x-ui.button type="submit">Tambah hari libur</x-ui.button>
                </form>
                @forelse ($holidays as $holiday)
                    <div class="internship-holiday-row"><span><strong>{{ $holiday->name }}</strong><small>{{ $holiday->starts_on }} – {{ $holiday->ends_on }}</small></span><form method="post" action="{{ route('modules.internships.holidays.destroy', [$record->id, $holiday->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form></div>
                @empty
                    <p class="text-muted">Belum ada hari libur khusus.</p>
                @endforelse
            </section>
        @endif
    @else
        <section class="panel module-record-panel">
            @if ($page !== 'grades')
                <form method="get" action="{{ $pageUrl }}" class="exam-filter-bar internship-filter-bar">
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari {{ mb_strtolower($pageInfo['title']) }}...">
                    @if (in_array($page, ['periods', 'places', 'mentors', 'placements', 'attendance', 'journals'], true))
                        <select name="status" aria-label="Filter status">
                            <option value="">Semua status</option>
                            @foreach (match ($page) {
                                'periods' => ['active' => 'Aktif', 'waiting' => 'Menunggu', 'completed' => 'Selesai'],
                                'places' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
                                'mentors' => ['school' => 'Pembimbing sekolah', 'industry' => 'Pembimbing industri'],
                                'placements' => ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'],
                                'attendance' => ['present' => 'Hadir', 'leave' => 'Izin'],
                                default => ['submitted' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'revision' => 'Perlu revisi', 'draft' => 'Draf'],
                            } as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if (in_array($page, ['attendance', 'journals'], true))
                        <label class="internship-filter-date"><span>Dari</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
                        <label class="internship-filter-date"><span>Sampai</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
                    @endif
                    <div class="exam-filter-actions"><a class="button button-secondary button-small" href="{{ $pageUrl }}">Hapus filter</a><x-ui.button type="submit">Terapkan</x-ui.button></div>
                </form>
            @endif

            @if ($records->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table internship-data-table">
                        @if ($page === 'periods')
                            <thead><tr><th>Periode</th><th>Tahun ajaran</th><th>Rentang waktu</th><th>Penempatan</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>@foreach ($records as $item)<tr><td><strong>{{ $item->name }}</strong></td><td>{{ $item->academic_year_name ?? '—' }}</td><td>{{ \Illuminate\Support\Carbon::parse($item->starts_on)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($item->ends_on)->format('d/m/Y') }}</td><td>{{ $item->placements_count }}</td><td><x-ui.status-badge :status="$item->status">{{ ['active' => 'Aktif', 'waiting' => 'Menunggu', 'completed' => 'Selesai'][$item->status] ?? $item->status }}</x-ui.status-badge></td><td class="table-actions"><a class="button button-secondary button-small" href="{{ route('modules.internships.edit', ['periods', $item->id]) }}">Ubah</a></td></tr>@endforeach</tbody>
                        @elseif ($page === 'places')
                            <thead><tr><th>Tempat praktik</th><th>Kontak</th><th>Alamat</th><th>Radius presensi</th><th>Penempatan</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>@foreach ($records as $item)<tr><td><strong>{{ $item->name }}</strong></td><td>{{ $item->contact ?: '—' }}<small class="table-secondary-text">{{ $item->email }}</small></td><td>{{ $item->address ?: '—' }}</td><td>{{ $item->attendance_radius_meters }} m</td><td>{{ $item->placements_count }}</td><td><x-ui.status-badge :status="$item->is_active ? 'active' : 'inactive'">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.status-badge></td><td class="table-actions"><a class="button button-secondary button-small" href="{{ route('modules.internships.edit', ['places', $item->id]) }}">Ubah</a></td></tr>@endforeach</tbody>
                        @elseif ($page === 'mentors')
                            <thead><tr><th>Pembimbing</th><th>Jenis</th><th>Nomor pegawai</th><th>Tempat binaan</th><th>Kontak</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>@foreach ($records as $item)<tr><td><strong>{{ $item->mentor_name }}</strong></td><td>{{ $item->mentor_type === 'school' ? 'Sekolah' : 'Industri' }}</td><td>{{ $item->employee_number ?: '—' }}</td><td>{{ $item->place_name ?: '—' }}</td><td>{{ $item->phone ?: '—' }}</td><td><x-ui.status-badge :status="$item->is_active ? 'active' : 'inactive'">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.status-badge></td><td class="table-actions"><a class="button button-secondary button-small" href="{{ route('modules.internships.edit', ['mentors', $item->id]) }}">Ubah</a></td></tr>@endforeach</tbody>
                        @elseif ($page === 'placements')
                            <thead><tr><th>Siswa</th><th>Kelas</th><th>Tempat praktik</th><th>Periode</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>@foreach ($records as $item)<tr><td><strong>{{ trim($item->first_name.' '.$item->middle_name.' '.$item->last_name) }}</strong><small class="table-secondary-text">{{ $item->student_number ?: 'NIS belum dicatat' }}</small></td><td>{{ $item->class_name ?: '—' }}</td><td>{{ $item->place_name }}</td><td>{{ $item->period_name }}</td><td>{{ $item->starts_on ? \Illuminate\Support\Carbon::parse($item->starts_on)->format('d/m/Y') : '—' }}{{ $item->ends_on ? ' – '.\Illuminate\Support\Carbon::parse($item->ends_on)->format('d/m/Y') : '' }}</td><td><x-ui.status-badge :status="$item->status">{{ ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$item->status] ?? $item->status }}</x-ui.status-badge></td><td class="table-actions"><a class="button button-secondary button-small" href="{{ route('modules.internships.edit', ['placements', $item->id]) }}">Ubah</a></td></tr>@endforeach</tbody>
                        @elseif ($page === 'attendance')
                            <thead><tr><th>Siswa</th><th>Tempat praktik</th><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Catatan</th></tr></thead>
                            <tbody>@foreach ($records as $item)<tr><td><strong>{{ trim($item->first_name.' '.$item->middle_name.' '.$item->last_name) }}</strong><small class="table-secondary-text">{{ $item->student_number ?: '—' }}</small></td><td>{{ $item->place_name }}</td><td>{{ \Illuminate\Support\Carbon::parse($item->attendance_date)->format('d/m/Y') }}</td><td>{{ $item->time_in ?: '—' }}{{ $item->late_minutes ? ' · terlambat '.$item->late_minutes.' mnt' : '' }}</td><td>{{ $item->time_out ?: '—' }}</td><td><x-ui.status-badge :status="$item->status">{{ \Illuminate\Support\Str::headline($item->status) }}</x-ui.status-badge></td><td>{{ $item->notes ?: '—' }}@if ($item->leave_photo_path)<small><a href="{{ route('modules.internships.attendance.evidence', $item->id) }}">Unduh bukti izin</a></small>@endif</td></tr>@endforeach</tbody>
                        @elseif ($page === 'journals')
                            <thead><tr><th>Siswa dan kegiatan</th><th>Tempat</th><th>Tanggal</th><th>Status</th><th>Tinjauan</th></tr></thead>
                            <tbody>@foreach ($records as $item)<tr><td><strong>{{ trim($item->first_name.' '.$item->middle_name.' '.$item->last_name) }}</strong><small class="table-secondary-text">{{ $item->title }}</small><details class="internship-journal-detail"><summary>Baca uraian kegiatan</summary><p>{{ $item->activity }}</p>@if ($item->documentation_url)<a href="{{ $item->documentation_url }}" target="_blank" rel="noopener noreferrer">Buka dokumentasi</a>@endif</details></td><td>{{ $item->place_name }}</td><td>{{ \Illuminate\Support\Carbon::parse($item->activity_date)->format('d/m/Y') }}</td><td><x-ui.status-badge :status="$item->status">{{ ['submitted' => 'Menunggu', 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'revision' => 'Perlu revisi', 'draft' => 'Draf'][$item->status] ?? \Illuminate\Support\Str::headline($item->status) }}</x-ui.status-badge></td><td>@if (in_array($item->status, ['submitted', 'pending', 'revision'], true))<form method="post" action="{{ route('modules.internships.journals.review', $item->id) }}" class="internship-review-form">@csrf @method('PUT')<textarea name="mentor_note" rows="2" maxlength="3000" placeholder="Catatan untuk siswa" required>{{ old('mentor_note') }}</textarea><div><button class="button button-secondary button-small" name="status" value="revision" type="submit">Minta revisi</button><button class="button button-small" name="status" value="approved" type="submit">Setujui</button></div></form>@else{{ $item->mentor_note ?: '—' }}@endif</td></tr>@endforeach</tbody>
                        @else
                            <thead><tr><th>Siswa</th><th>Tempat praktik</th><th>Penempatan</th><th>Nilai akhir</th><th>Status nilai</th><th>Catatan</th><th>Simpan nilai</th></tr></thead>
                            <tbody>@foreach ($records as $item)<tr><td><strong>{{ trim($item->first_name.' '.$item->middle_name.' '.$item->last_name) }}</strong><small class="table-secondary-text">{{ $item->student_number ?: '—' }}</small></td><td>{{ $item->place_name }}</td><td><x-ui.status-badge :status="$item->placement_status">{{ $item->placement_status === 'active' ? 'Aktif' : \Illuminate\Support\Str::headline($item->placement_status) }}</x-ui.status-badge></td><td>{{ $item->score !== null ? number_format((float) $item->score, 2, ',', '.') : 'Belum dinilai' }}</td><td>{{ $item->grade_status ? ($item->grade_status === 'published' ? 'Terbit' : 'Draf') : 'Belum dinilai' }}</td><td>{{ $item->feedback ?: '—' }}</td><td><form method="post" action="{{ route('modules.internships.grades.save', $item->placement_id) }}" class="internship-grade-form">@csrf @method('PUT')<label><span class="sr-only">Nilai 0 sampai 100</span><input name="score" type="number" min="0" max="100" step="0.01" value="{{ old('score', $item->score) }}" placeholder="0–100" required></label><label><span class="sr-only">Catatan nilai</span><textarea name="feedback" rows="2" maxlength="3000" placeholder="Umpan balik">{{ old('feedback', $item->feedback) }}</textarea></label><div><button class="button button-secondary button-small" name="status" value="draft" type="submit">Simpan draf</button><button class="button button-small" name="status" value="published" type="submit">Terbitkan</button></div></form></td></tr>@endforeach</tbody>
                        @endif
                    </table>
                </div>
                <div class="pagination-wrap">{{ $records->links() }}</div>
            @else
                <x-ui.empty-state :title="($filters['q'] ?? '') !== '' ? 'Data tidak ditemukan' : 'Belum ada '.$pageInfo['title']" :description="($filters['q'] ?? '') !== '' ? 'Ubah pencarian atau filter, lalu coba kembali.' : 'Data operasional PKL akan muncul di sini setelah dicatat.'">
                    @if (in_array($page, ['periods', 'places', 'mentors', 'placements'], true))
                        <a class="button" href="{{ route('modules.internships.create', $page) }}">Tambah data</a>
                    @endif
                </x-ui.empty-state>
            @endif
        </section>
    @endif

    @if ($page === 'placements' && isset($form) && $form)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const student = document.querySelector('[data-student-profile]');
                const enrollment = document.querySelector('[data-student-enrollment]');
                const place = document.querySelector('[data-placement-place]');
                const industryMentor = document.querySelector('[data-industry-mentor-select]');
                if (student && enrollment) {
                    const filterEnrollments = function () {
                        Array.from(enrollment.options).forEach(function (option) {
                            if (!option.value) return;
                            option.hidden = option.dataset.profile !== student.value;
                            option.disabled = option.hidden;
                        });
                        if (enrollment.selectedOptions[0] && enrollment.selectedOptions[0].disabled) enrollment.value = '';
                    };
                    student.addEventListener('change', filterEnrollments);
                    filterEnrollments();
                }
                if (place && industryMentor) {
                    const filterMentors = function () {
                        Array.from(industryMentor.options).forEach(function (option) {
                            if (!option.value) return;
                            option.hidden = option.dataset.place !== place.value;
                            option.disabled = option.hidden;
                        });
                        if (industryMentor.selectedOptions[0] && industryMentor.selectedOptions[0].disabled) industryMentor.value = '';
                    };
                    place.addEventListener('change', filterMentors);
                    filterMentors();
                }
            });
        </script>
    @elseif ($page === 'mentors' && isset($form) && $form)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const type = document.querySelector('[data-mentor-type]');
                const createAccount = document.querySelector('[data-create-mentor-account]');
                const update = function () {
                    const school = type.value === 'school';
                    const creating = !school && createAccount.checked;
                    document.querySelectorAll('[data-school-mentor]').forEach(function (field) { field.hidden = !school; });
                    document.querySelectorAll('[data-industry-mentor]').forEach(function (field) { field.hidden = school; });
                    document.querySelectorAll('[data-new-mentor-account]').forEach(function (field) {
                        field.hidden = !creating;
                        field.querySelectorAll('input').forEach(function (input) { input.required = creating; });
                    });
                    document.querySelectorAll('[data-industry-identity], [data-account-existing]').forEach(function (field) {
                        field.hidden = school || creating;
                        field.querySelectorAll('select').forEach(function (input) { input.disabled = school || creating; });
                    });
                };
                type.addEventListener('change', update);
                createAccount.addEventListener('change', update);
                update();
            });
        </script>
    @endif
@endsection
