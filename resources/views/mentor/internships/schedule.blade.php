@extends('layouts.app')
@section('title', 'Jadwal & Lokasi Presensi')
@section('content')
    @include('partials.page-header', [
        'title' => 'Jadwal & Lokasi Presensi',
        'description' => 'Atur titik GPS, radius, hari kerja, waktu absensi, dan hari libur di tempat praktik Anda.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('mentor.pkl.dashboard')], ['label' => 'Jadwal']],
    ])
    @include('mentor.internships.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    @if ($errors->any()) <x-ui.alert type="error">{{ $errors->first() }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <h2>{{ $place->name }}</h2>
        <form method="post" action="{{ route('mentor.pkl.schedule.update') }}" class="exam-schedule-form">@csrf @method('PUT')
            <div class="exam-form-grid">
                <label>Latitude<input type="number" step="any" min="-90" max="90" name="latitude" value="{{ $place->latitude }}"></label>
                <label>Longitude<input type="number" step="any" min="-180" max="180" name="longitude" value="{{ $place->longitude }}"></label>
                <label>Radius presensi (meter)<input type="number" min="10" max="10000" name="attendance_radius_meters" value="{{ $place->attendance_radius_meters }}" required></label>
                <label>Masuk dibuka<input type="time" name="check_in_start" value="{{ substr((string) $place->check_in_start, 0, 5) }}" required></label>
                <label>Batas tepat waktu<input type="time" name="check_in_end" value="{{ substr((string) $place->check_in_end, 0, 5) }}" required></label>
                <label>Pulang dibuka<input type="time" name="check_out_start" value="{{ substr((string) $place->check_out_start, 0, 5) }}" required></label>
                <label>Batas pulang (opsional)<input type="time" name="check_out_end" value="{{ substr((string) $place->check_out_end, 0, 5) }}"></label>
            </div>
            @php($workDays = json_decode($place->work_days ?: '[1,2,3,4,5]', true) ?: [])
            <fieldset class="exam-selection-field"><legend>Hari kerja</legend><div class="exam-option-grid">@foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $day => $label)<label><input type="checkbox" name="work_days[]" value="{{ $day }}" @checked(in_array($day, array_map('intval', $workDays), true))>{{ $label }}</label>@endforeach</div></fieldset>
            <button class="button" type="submit">Simpan jadwal</button>
        </form>
    </section>
    <section class="panel module-record-panel mt-4">
        <h2>Hari libur</h2>
        <form method="post" action="{{ route('mentor.pkl.schedule.holidays.store') }}" class="filter-bar">@csrf
            <label>Nama hari libur<input name="name" maxlength="150" required></label><label>Mulai<input type="date" name="starts_on" required></label><label>Selesai<input type="date" name="ends_on" required></label><button class="button" type="submit">Tambah libur</button>
        </form>
        @forelse ($holidays as $holiday)
            <div class="exam-question-row"><span><strong>{{ $holiday->name }}</strong> · {{ $holiday->starts_on }} – {{ $holiday->ends_on }}</span><form method="post" action="{{ route('mentor.pkl.schedule.holidays.delete', $holiday->id) }}">@csrf @method('DELETE')<button class="button button-small button-danger" type="submit">Hapus</button></form></div>
        @empty <p>Belum ada hari libur yang diatur.</p> @endforelse
    </section>
@endsection
