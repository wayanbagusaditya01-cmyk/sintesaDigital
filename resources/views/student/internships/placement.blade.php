@extends('layouts.app')
@section('title', 'Penempatan PKL Saya')
@section('content')
    @include('partials.page-header', [
        'title' => 'Penempatan PKL Saya',
        'description' => 'Informasi tempat praktik, periode, dan pembimbing yang ditetapkan.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('student.pkl.dashboard')], ['label' => 'Penempatan']],
    ])
    @include('student.internships.partials.navigation')
    <section class="panel module-record-panel">
        @if ($placement)
            <dl class="exam-review-grid">
                <div><dt>Periode</dt><dd>{{ $placement->period_name }} ({{ $placement->period_starts_on }} – {{ $placement->period_ends_on }})</dd></div>
                <div><dt>Tempat praktik</dt><dd>{{ $placement->place_name }}</dd></div>
                <div><dt>Alamat</dt><dd>{{ $placement->place_address ?: 'Belum dicatat' }}</dd></div>
                <div><dt>Mulai penempatan</dt><dd>{{ $placement->starts_on ?: $placement->period_starts_on }}</dd></div>
                <div><dt>Selesai penempatan</dt><dd>{{ $placement->ends_on ?: $placement->period_ends_on }}</dd></div>
                <div><dt>Pembimbing sekolah</dt><dd>{{ trim(implode(' ', array_filter([$placement->school_first_name, $placement->school_middle_name, $placement->school_last_name]))) ?: 'Belum ditentukan' }}</dd></div>
                <div><dt>Pembimbing industri</dt><dd>{{ trim(implode(' ', array_filter([$placement->industry_first_name, $placement->industry_middle_name, $placement->industry_last_name]))) ?: 'Belum ditentukan' }}</dd></div>
                <div><dt>Radius presensi</dt><dd>{{ $placement->attendance_radius_meters }} meter</dd></div>
            </dl>
        @else <x-ui.empty-state title="Belum ada penempatan" description="Hubungi koordinator PKL untuk informasi penempatan." /> @endif
    </section>
@endsection
