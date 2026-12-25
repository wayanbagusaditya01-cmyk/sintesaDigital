@extends('layouts.app')
@section('title', 'Presensi Siswa PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Presensi Siswa PKL',
        'description' => 'Pantau catatan hadir, izin, keterlambatan, dan lokasi presensi siswa binaan.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('mentor.pkl.dashboard')], ['label' => 'Presensi']],
    ])
    @include('mentor.internships.partials.navigation')
    <section class="panel module-record-panel">
        <form method="get" class="filter-bar">
            <label>Cari siswa<input name="q" value="{{ $filters['q'] ?? '' }}"></label>
            <label>Status<select name="status"><option value="">Semua</option><option value="present" @selected(($filters['status'] ?? '') === 'present')>Hadir</option><option value="leave" @selected(($filters['status'] ?? '') === 'leave')>Izin</option></select></label>
            <label>Dari<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label><label>Sampai<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <button class="button button-secondary" type="submit">Filter</button>
        </form>
        @if ($records->isEmpty()) <x-ui.empty-state title="Belum ada catatan presensi" description="Catatan presensi siswa binaan akan muncul di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Tanggal</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Jarak GPS</th><th>Catatan</th></tr></thead><tbody>
                @foreach ($records as $record)
                    <tr><td>{{ trim($record->first_name.' '.($record->middle_name ?? '').' '.($record->last_name ?? '')) }}<small class="table-secondary-text">{{ $record->student_number }}</small></td><td>{{ $record->attendance_date }}</td><td>{{ $record->status === 'present' ? 'Hadir' : 'Izin' }}</td><td>{{ $record->time_in ?: '—' }}<small class="table-secondary-text">{{ $record->check_in_distance_meters !== null ? $record->check_in_distance_meters.' m' : '' }}</small></td><td>{{ $record->time_out ?: '—' }}<small class="table-secondary-text">{{ $record->check_out_distance_meters !== null ? $record->check_out_distance_meters.' m' : '' }}</small></td><td>{{ $record->check_in_latitude ?? '—' }}, {{ $record->check_in_longitude ?? '' }}</td><td>{{ $record->notes ?: '—' }}@if ($record->leave_photo_path)<small><a href="{{ route('mentor.pkl.attendance.evidence', $record->id) }}">Unduh bukti izin</a></small>@endif</td></tr>
                @endforeach
            </tbody></table></div>{{ $records->links() }}
        @endif
    </section>
@endsection
