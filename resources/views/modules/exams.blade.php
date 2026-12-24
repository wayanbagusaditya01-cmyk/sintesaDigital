@extends('layouts.app')

@section('title', 'Beranda Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Beranda Ujian',
        'description' => 'Pantau jadwal ujian, bank soal, dan permintaan akses pengerjaan.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian'],
        ],
    ])

    <section class="module-domain-welcome exam-welcome panel">
        <div>
            <span class="module-domain-eyebrow">RUANG KERJA UJIAN</span>
            <h2>Siapkan dan pantau ujian</h2>
            <p>Atur jadwal, soal, dan akses siswa dari satu ringkasan operasional.</p>
        </div>
        <div class="module-domain-period-card">
            <span>Tahun ajaran aktif</span>
            @if ($activeAcademicYear)
                <strong>{{ $activeAcademicYear->name }}</strong>
                <small>
                    {{ $activeAcademicYear->starts_on ? \Illuminate\Support\Carbon::parse($activeAcademicYear->starts_on)->format(config('app.date_format', 'd/m/Y')) : 'Tanggal belum ditentukan' }}
                    –
                    {{ $activeAcademicYear->ends_on ? \Illuminate\Support\Carbon::parse($activeAcademicYear->ends_on)->format(config('app.date_format', 'd/m/Y')) : 'Tanggal belum ditentukan' }}
                </small>
            @else
                <strong>Belum ditentukan</strong>
                <a href="{{ route('modules.records.index', ['core', 'academic_years']) }}">Atur tahun ajaran <span aria-hidden="true">→</span></a>
            @endif
        </div>
    </section>

    <section class="module-domain-stats-grid" aria-label="Ringkasan ujian">
        <x-ui.stat-card label="Jadwal aktif" :value="$stats['activeSchedules']" note="Dapat diakses peserta" icon="01" />
        <x-ui.stat-card label="Jadwal mendatang" :value="$upcomingSchedules->count()" note="Belum dimulai" icon="02" />
        <x-ui.stat-card label="Permintaan akses" :value="$stats['pendingAccess']" note="Menunggu pemeriksaan" icon="03" />
        <x-ui.stat-card label="Soal tersedia" :value="$stats['questions']" note="Dalam bank soal" icon="04" />
    </section>

    <div class="module-domain-grid">
        <section class="panel module-domain-panel">
            <div class="section-heading">
                <div>
                    <h2>Jadwal ujian terdekat</h2>
                    <p>Jadwal aktif berikutnya yang belum dimulai.</p>
                </div>
                <a class="module-domain-text-link" href="{{ route('modules.records.index', ['exams', 'exam_schedules']) }}">Semua jadwal <span aria-hidden="true">→</span></a>
            </div>
            @if ($upcomingSchedules->isNotEmpty())
                <div class="module-domain-list">
                    @foreach ($upcomingSchedules as $schedule)
                        <a class="module-domain-list-row" href="{{ route('modules.records.show', ['exams', 'exam_schedules', $schedule->id]) }}">
                            <span class="module-domain-list-icon" aria-hidden="true">U</span>
                            <span class="module-domain-list-copy">
                                <strong>{{ $schedule->title }}</strong>
                                <small>{{ $schedule->subject_name }} · {{ \Illuminate\Support\Str::headline($schedule->exam_type) }} · {{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format(config('app.date_format', 'd/m/Y H:i')) }}</small>
                            </span>
                            <span class="module-domain-list-arrow" aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state title="Belum ada jadwal terdekat" description="Jadwal ujian aktif yang akan datang akan muncul di sini." />
            @endif
        </section>

        <section class="panel module-domain-panel">
            <div class="section-heading">
                <div>
                    <h2>Permintaan akses</h2>
                    <p>Permintaan siswa yang perlu diperiksa administrator.</p>
                </div>
            </div>
            <div class="module-domain-request-count">
                <strong>{{ number_format($stats['pendingAccess'], 0, ',', '.') }}</strong>
                <span>permintaan menunggu keputusan</span>
            </div>
            <a class="button module-domain-request-button" href="{{ route('modules.records.index', ['exams', 'exam_access_requests']) }}">Tinjau permintaan <span aria-hidden="true">→</span></a>
            <div class="module-domain-exam-note">
                <strong>{{ number_format($stats['students'], 0, ',', '.') }} siswa</strong>
                <span>dan {{ number_format($stats['teachers'], 0, ',', '.') }} guru aktif di data sekolah.</span>
            </div>
        </section>
    </div>

    <section class="panel module-domain-panel module-domain-bottom-panel">
        <div class="section-heading">
            <div>
                <h2>Akses cepat</h2>
                <p>Kelola jadwal, konten soal, dan proses pengerjaan.</p>
            </div>
        </div>
        @include('modules.partials.shortcuts', ['moduleKey' => $moduleKey, 'shortcuts' => $shortcuts])
    </section>
@endsection
