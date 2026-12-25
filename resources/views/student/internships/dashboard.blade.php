@extends('layouts.app')
@section('title', 'PKL Saya')
@section('content')
    @include('partials.page-header', [
        'title' => 'PKL Saya',
        'description' => 'Pantau penempatan, presensi, jurnal harian, dan nilai praktik kerja lapangan.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL']],
    ])
    @include('student.internships.partials.navigation')
    <section class="stats-grid mb-4">
        <x-ui.stat-card label="Hari presensi" :value="$attendanceCount" note="Tercatat pada penempatan" icon="✓" />
        <x-ui.stat-card label="Hadir" :value="$presentCount" note="Hari kerja tercatat" icon="◷" />
        <x-ui.stat-card label="Jurnal" :value="$journalCount" note="Draf dan terkirim" icon="▤" />
        <x-ui.stat-card label="Menunggu review" :value="$pendingJournals" note="Diperiksa pembimbing" icon="!" />
    </section>
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>Penempatan aktif</h2><p>Detail lokasi kerja dan pembimbing praktik.</p></div><a class="button button-secondary" href="{{ route('student.pkl.placement') }}">Detail penempatan</a></div>
        @if ($placement)
            <dl class="exam-review-grid">
                <div><dt>Periode</dt><dd>{{ $placement->period_name }}</dd></div>
                <div><dt>Tempat</dt><dd>{{ $placement->place_name }}</dd></div>
                <div><dt>Alamat</dt><dd>{{ $placement->place_address ?: 'Belum dicatat' }}</dd></div>
                <div><dt>Pembimbing sekolah</dt><dd>{{ trim(implode(' ', array_filter([$placement->school_first_name, $placement->school_middle_name, $placement->school_last_name]))) ?: 'Belum ditentukan' }}</dd></div>
                <div><dt>Pembimbing industri</dt><dd>{{ trim(implode(' ', array_filter([$placement->industry_first_name, $placement->industry_middle_name, $placement->industry_last_name]))) ?: 'Belum ditentukan' }}</dd></div>
            </dl>
        @else <x-ui.empty-state title="Belum ada penempatan aktif" description="Informasi penempatan PKL akan tampil setelah sekolah menetapkannya." /> @endif
    </section>
@endsection
