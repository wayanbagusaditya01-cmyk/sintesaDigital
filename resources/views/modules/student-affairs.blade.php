@extends('layouts.app')

@section('title', 'Beranda Kesiswaan')

@section('content')
    <div class="student-affairs-admin">
    @include('modules.partials.student-affairs-admin-header', [
        'adminTitle' => 'Beranda Kesiswaan',
        'adminDescription' => 'Pantau presensi, permohonan izin, pembinaan, tugas, dan informasi siswa.',
        'adminEyebrow' => 'OPERASIONAL KESISWAAN · ADMINISTRATOR',
        'adminActions' => [
            ['label' => 'Lihat presensi', 'url' => route('modules.records.index', ['student-affairs', 'student_attendance_records'])],
        ],
        'adminMetrics' => collect($stats)->map(fn (array $stat, int $index): array => [
            'label' => $index === 1 ? 'Presensi hari ini' : $stat['label'],
            'value' => number_format($stat['value'], 0, ',', '.'),
            'note' => $stat['note'],
        ])->all(),
    ])

    @include('modules.partials.student-affairs-navigation', [
        'moduleKey' => $moduleKey,
        'tableGroups' => $tableGroups,
    ])

    <section class="panel student-affairs-attendance-panel">
        <div class="section-heading">
            <div>
                <h2>Cakupan presensi harian</h2>
                <p>Siswa aktif yang tercatat hadir hari ini.</p>
            </div>
            <strong>{{ $attendanceRate }}%</strong>
        </div>
        <div class="student-affairs-progress-track" role="progressbar" aria-label="Persentase siswa aktif yang tercatat hadir" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $attendanceRate }}">
            <span style="width: {{ $attendanceRate }}%"></span>
        </div>
        <div class="student-affairs-progress-meta">
            <span>{{ number_format($stats[1]['value'], 0, ',', '.') }} siswa tercatat hadir</span>
            <span>{{ number_format($stats[0]['value'], 0, ',', '.') }} siswa aktif</span>
        </div>
    </section>

    <div class="domain-dashboard-grid">
        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Izin menunggu verifikasi</h2>
                    <p>Pengajuan izin terdekat yang perlu diperiksa.</p>
                </div>
                <a class="admission-text-link" href="{{ route('modules.records.index', ['student-affairs', 'student_leave_requests']) }}">Semua pengajuan <span aria-hidden="true">→</span></a>
            </div>
            @if ($pendingLeaves->isNotEmpty())
                <div class="domain-schedule-list">
                    @foreach ($pendingLeaves as $leave)
                        <article class="domain-schedule-row">
                            <span class="domain-schedule-mark is-amber">◷</span>
                            <div class="domain-schedule-copy">
                                <strong>{{ $leave->student_name !== '' ? $leave->student_name : 'Siswa' }}</strong>
                                <small>{{ \Illuminate\Support\Str::headline($leave->leave_type) }} <span aria-hidden="true">·</span> {{ \Illuminate\Support\Carbon::parse($leave->starts_on)->format(config('app.date_format', 'd/m/Y')) }}–{{ \Illuminate\Support\Carbon::parse($leave->ends_on)->format(config('app.date_format', 'd/m/Y')) }}</small>
                            </div>
                            <x-ui.status-badge status="pending">Menunggu</x-ui.status-badge>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state
                    title="Tidak ada permohonan izin tertunda"
                    description="Pengajuan baru yang memerlukan verifikasi akan muncul di sini."
                />
            @endif
        </section>

        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Akses cepat</h2>
                    <p>Menu operasional harian dan tindak lanjut.</p>
                </div>
            </div>
            <div class="domain-shortcut-list">
                @foreach ($shortcuts as $shortcut)
                    <a class="domain-shortcut" href="{{ route('modules.records.index', ['student-affairs', $shortcut['table']]) }}">
                        <span class="domain-shortcut-mark">{{ $shortcut['icon'] }}</span>
                        <span><strong>{{ $shortcut['label'] }}</strong><small>{{ $shortcut['note'] }}</small></span>
                        <span class="domain-shortcut-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
            <div class="domain-supporting-stats">
                <span>Guru aktif <strong>{{ number_format($teacherCount, 0, ',', '.') }}</strong></span>
                <span>Kelas aktif <strong>{{ number_format($classCount, 0, ',', '.') }}</strong></span>
                <span>Tugas aktif <strong>{{ number_format($activeAssignmentCount, 0, ',', '.') }}</strong></span>
                <span>Pengumpulan perlu ditinjau <strong>{{ number_format($pendingSubmissionCount, 0, ',', '.') }}</strong></span>
            </div>
        </section>
    </div>

    <section class="panel domain-schedule-panel">
        <div class="section-heading">
            <div>
                <h2>Administrasi dan tindak lanjut</h2>
                <p>Data sekolah atau pekerjaan yang perlu ditinjau oleh petugas.</p>
            </div>
        </div>
        <div class="domain-priority-list">
            @foreach ($priorities as $priority)
                <a class="domain-priority-row" href="{{ route('modules.records.index', [$priority['module'], $priority['table']]) }}">
                    <span class="domain-priority-icon {{ $priority['count'] > 0 ? 'is-amber' : 'is-purple' }}">{{ $priority['count'] > 0 ? '!' : '✓' }}</span>
                    <span><strong>{{ $priority['label'] }}</strong><small>{{ $priority['note'] }}</small></span>
                    <span class="domain-priority-count">{{ number_format($priority['count'], 0, ',', '.') }}</span>
                </a>
            @endforeach
        </div>
        <p class="student-affairs-privacy-note">Ringkasan ini tidak menampilkan isi sesi konseling atau catatan rahasia.</p>
    </section>

    <section class="panel domain-announcements-panel">
        <div class="section-heading">
            <div>
                <h2>Pengumuman aktif</h2>
                <p>Informasi yang sedang disampaikan kepada warga sekolah.</p>
            </div>
            <a class="admission-text-link" href="{{ route('modules.records.index', ['student-affairs', 'announcements']) }}">Kelola pengumuman <span aria-hidden="true">→</span></a>
        </div>
        @if ($activeAnnouncements->isNotEmpty())
            <div class="domain-announcement-list">
                @foreach ($activeAnnouncements as $announcement)
                    <article>
                        <span class="domain-announcement-mark"><x-ui.module-icon name="users" /></span>
                        <div>
                            <strong>{{ $announcement->title }}</strong>
                            <small>{{ $announcement->published_at ? \Illuminate\Support\Carbon::parse($announcement->published_at)->format(config('app.date_format', 'd/m/Y H:i')) : 'Tanggal terbit tidak tersedia' }}</small>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <x-ui.empty-state
                title="Belum ada pengumuman aktif"
                description="Pengumuman yang diterbitkan akan muncul di sini."
            />
        @endif
    </section>
    </div>
@endsection
