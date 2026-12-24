@extends('layouts.app')

@section('title', 'Beranda Kesiswaan')

@section('content')
    @include('partials.page-header', [
        'title' => 'Beranda Kesiswaan',
        'description' => 'Pantau presensi, layanan siswa, dan tindak lanjut kegiatan sekolah.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Kesiswaan'],
        ],
    ])

    <section class="module-domain-welcome student-affairs-welcome panel">
        <div>
            <span class="module-domain-eyebrow">RUANG KERJA KESISWAAN</span>
            <h2>Halo, {{ auth()->user()->name }}</h2>
            <p>Ringkasan layanan dan aktivitas siswa untuk membantu tindak lanjut harian.</p>
        </div>
        <div class="module-domain-welcome-mark" aria-hidden="true">KS</div>
    </section>

    <section class="module-domain-stats-grid" aria-label="Ringkasan kesiswaan">
        <x-ui.stat-card label="Siswa aktif" :value="$stats['students']" note="Profil siswa aktif" icon="01" />
        <x-ui.stat-card label="Presensi hari ini" :value="$stats['attendance']" note="Siswa tercatat hadir" icon="02" />
        <x-ui.stat-card label="Permohonan izin" :value="$stats['pendingLeaves']" note="Menunggu persetujuan" icon="03" />
        <x-ui.stat-card label="Tugas aktif" :value="$stats['activeAssignments']" note="Tugas yang sedang berjalan" icon="04" />
    </section>

    <div class="module-domain-grid">
        <section class="panel module-domain-panel">
            <div class="section-heading">
                <div>
                    <h2>Presensi hari ini</h2>
                    <p>Jumlah siswa aktif yang sudah memiliki catatan presensi hari ini.</p>
                </div>
                <a class="module-domain-text-link" href="{{ route('modules.records.index', ['student-affairs', 'student_attendance_records']) }}">Lihat presensi <span aria-hidden="true">→</span></a>
            </div>
            <div class="module-domain-progress-copy">
                <strong>{{ $stats['attendanceRate'] }}%</strong>
                <span>{{ number_format($stats['attendance'], 0, ',', '.') }} dari {{ number_format($stats['students'], 0, ',', '.') }} siswa</span>
            </div>
            <div class="module-domain-progress-track" role="progressbar" aria-label="Persentase siswa dengan catatan presensi" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $stats['attendanceRate'] }}">
                <span style="width: {{ $stats['attendanceRate'] }}%"></span>
            </div>

            <div class="module-domain-followup">
                <h3>Perlu perhatian</h3>
                <a href="{{ route('modules.records.index', ['student-affairs', 'student_leave_requests']) }}">
                    <span>Permohonan izin menunggu</span>
                    <strong>{{ number_format($stats['pendingLeaves'], 0, ',', '.') }}</strong>
                </a>
                <a href="{{ route('modules.records.index', ['student-affairs', 'student_violations']) }}">
                    <span>Kasus dalam tindak lanjut</span>
                    <strong>{{ number_format($stats['processingViolations'], 0, ',', '.') }}</strong>
                </a>
                <a href="{{ route('modules.records.index', ['student-affairs', 'student_assignment_submissions']) }}">
                    <span>Pengumpulan tugas menunggu penilaian</span>
                    <strong>{{ number_format($stats['pendingSubmissions'], 0, ',', '.') }}</strong>
                </a>
            </div>
        </section>

        <section class="panel module-domain-panel">
            <div class="section-heading">
                <div>
                    <h2>Akses cepat</h2>
                    <p>Buka data utama pengelolaan kesiswaan.</p>
                </div>
            </div>
            @include('modules.partials.shortcuts', ['moduleKey' => $moduleKey, 'shortcuts' => $shortcuts])
        </section>
    </div>

    <section class="panel module-domain-panel module-domain-bottom-panel">
        <div class="section-heading">
            <div>
                <h2>Pengumuman terbaru</h2>
                <p>Informasi sekolah yang sedang dipublikasikan.</p>
            </div>
            <a class="module-domain-text-link" href="{{ route('modules.records.index', ['student-affairs', 'announcements']) }}">Semua pengumuman <span aria-hidden="true">→</span></a>
        </div>
        @if ($announcements->isNotEmpty())
            <div class="module-domain-announcements">
                @foreach ($announcements as $announcement)
                    <a href="{{ route('modules.records.show', ['student-affairs', 'announcements', $announcement->id]) }}">
                        <span class="module-domain-announcement-mark" aria-hidden="true">↗</span>
                        <span>
                            <strong>{{ $announcement->title }}</strong>
                            <small>{{ \Illuminate\Support\Carbon::parse($announcement->published_at)->format(config('app.date_format', 'd/m/Y')) }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <x-ui.empty-state title="Belum ada pengumuman aktif" description="Pengumuman yang dipublikasikan akan muncul di sini." />
        @endif
    </section>
@endsection
