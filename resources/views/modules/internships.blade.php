@extends('layouts.app')

@section('title', 'Beranda PKL')

@section('content')
    @php
        $isCoordinator = auth()->user()->roles()->where('name', 'PklCoordinator')->where('roles.is_active', true)->exists();
        $placementsUrl = $isCoordinator
            ? route('modules.internships.index', 'placements')
            : route('modules.records.index', ['internships', 'pkl_placements']);
        $periodsUrl = $isCoordinator
            ? route('modules.internships.index', 'periods')
            : route('modules.records.index', ['internships', 'pkl_periods']);
        $journalsUrl = $isCoordinator
            ? route('modules.internships.index', 'journals')
            : route('modules.records.index', ['internships', 'pkl_journal_entries']);
    @endphp
    @include('partials.page-header', [
        'title' => 'Beranda PKL',
        'description' => 'Ringkasan operasional penempatan, pembimbing, jurnal, dan presensi praktik kerja lapangan.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ...($isCoordinator ? [] : [['label' => 'Ruang kerja', 'url' => route('modules.index')]]),
            ['label' => 'PKL'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button" href="'.$placementsUrl.'">Kelola penempatan</a>'),
    ])

    @include('modules.internships.partials.navigation')

    <section class="domain-dashboard-hero panel internship-dashboard-hero">
        <div>
            <span class="domain-dashboard-eyebrow">KOORDINASI PRAKTIK KERJA LAPANGAN</span>
            <h2>{{ $activePeriod?->name ?? 'Periode PKL belum diaktifkan' }}</h2>
            @if ($activePeriod)
                <p>
                    {{ \Illuminate\Support\Carbon::parse($activePeriod->starts_on)->format(config('app.date_format', 'd/m/Y')) }}
                    – {{ \Illuminate\Support\Carbon::parse($activePeriod->ends_on)->format(config('app.date_format', 'd/m/Y')) }}
                    <span aria-hidden="true">·</span> Periode aktif
                </p>
            @else
                <p>Aktifkan periode PKL agar penempatan dan kegiatan peserta dapat dipantau.</p>
            @endif
        </div>
        @if ($activePeriod)
            <x-ui.status-badge status="active">Periode aktif</x-ui.status-badge>
        @else
            <a class="domain-hero-action" href="{{ $periodsUrl }}">
                Kelola periode <span aria-hidden="true">→</span>
            </a>
        @endif
    </section>

    <section class="stats-grid domain-dashboard-stats" aria-label="Ringkasan PKL">
        <x-ui.stat-card label="Penempatan aktif" :value="$activePlacementCount" note="Siswa pada periode aktif" icon="✓" />
        <x-ui.stat-card label="Belum ditempatkan" :value="$unplacedStudents" note="Siswa dengan enrollment aktif" icon="!" />
        <x-ui.stat-card label="Tempat praktik aktif" :value="$placeCount" note="Mitra yang dapat dipilih" icon="⌖" />
        <x-ui.stat-card label="Jurnal menunggu" :value="$pendingJournalCount" note="Menunggu tinjauan pembimbing" icon="▤" />
    </section>

    <div class="domain-dashboard-grid">
        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Prioritas penempatan</h2>
                    <p>Siswa peserta yang belum memiliki penempatan aktif{{ $activePeriod ? ' pada periode ini' : '' }}.</p>
                </div>
                <a class="admission-text-link" href="{{ $placementsUrl }}">Kelola <span aria-hidden="true">→</span></a>
            </div>
            @if ($unplacedStudentList->isNotEmpty())
                <div class="domain-priority-list">
                    @foreach ($unplacedStudentList as $student)
                        <article class="domain-priority-row">
                            <span class="domain-priority-icon is-amber">!</span>
                            <span><strong>{{ $student->student_name !== '' ? $student->student_name : 'Siswa' }}</strong><small>{{ $student->student_number ?: 'Nomor siswa belum dicatat' }} <span aria-hidden="true">·</span> {{ $student->class_name }}</small></span>
                            <a class="button button-secondary button-small" href="{{ $placementsUrl }}">Tempatkan</a>
                        </article>
                    @endforeach
                </div>
                @if ($unplacedStudents > $unplacedStudentList->count())
                    <a class="domain-more-link" href="{{ $placementsUrl }}">Lihat {{ number_format($unplacedStudents - $unplacedStudentList->count(), 0, ',', '.') }} siswa lainnya <span aria-hidden="true">→</span></a>
                @endif
            @else
                <x-ui.empty-state
                    title="Semua siswa sudah ditempatkan"
                    description="Tidak ada siswa dengan enrollment aktif yang menunggu penempatan."
                />
            @endif

            <div class="domain-subsection-heading">
                <h3>Penempatan terbaru</h3>
                <span>{{ $recentPlacements->count() }} data</span>
            </div>
            @if ($recentPlacements->isNotEmpty())
                <div class="domain-schedule-list">
                    @foreach ($recentPlacements as $placement)
                        <article class="domain-schedule-row">
                            <span class="domain-schedule-mark"><x-ui.module-icon name="briefcase" /></span>
                            <div class="domain-schedule-copy">
                                <strong>{{ $placement->student_name !== '' ? $placement->student_name : 'Siswa' }}</strong>
                                <small>{{ $placement->place_name }} <span aria-hidden="true">·</span> {{ $placement->period_name }}</small>
                            </div>
                            <x-ui.status-badge :status="$placement->status">{{ \Illuminate\Support\Str::headline($placement->status) }}</x-ui.status-badge>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="domain-inline-empty">Penempatan yang dibuat akan muncul di sini.</p>
            @endif
        </section>

        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Akses cepat</h2>
                    <p>Area kerja koordinator PKL.</p>
                </div>
            </div>
            <div class="domain-shortcut-list">
                @foreach ($shortcuts as $shortcut)
                    <a class="domain-shortcut" href="{{ route('modules.internships.index', $shortcut['page']) }}">
                        <span class="domain-shortcut-mark">{{ $shortcut['icon'] }}</span>
                        <span><strong>{{ $shortcut['label'] }}</strong><small>{{ $shortcut['note'] }}</small></span>
                        <span class="domain-shortcut-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
            <div class="domain-supporting-stats">
                <span>Pembimbing aktif <strong>{{ number_format($mentorCount, 0, ',', '.') }}</strong></span>
                <span>Presensi hari ini <strong>{{ number_format($attendanceToday, 0, ',', '.') }}</strong></span>
                <span>Nilai belum diterbitkan <strong>{{ number_format($gradeQueueCount, 0, ',', '.') }}</strong></span>
            </div>
        </section>
    </div>

    <section class="panel domain-schedule-panel">
        <div class="section-heading">
            <div>
                <h2>Jurnal menunggu tinjauan</h2>
                <p>Kiriman terbaru yang perlu diperiksa pembimbing.</p>
            </div>
            <a class="admission-text-link" href="{{ $journalsUrl }}">Semua jurnal <span aria-hidden="true">→</span></a>
        </div>
        @if ($journalQueue->isNotEmpty())
            <div class="domain-schedule-list">
                @foreach ($journalQueue as $journal)
                    <a class="domain-schedule-row" href="{{ route('modules.records.show', ['internships', 'pkl_journal_entries', $journal->id]) }}">
                        <span class="domain-schedule-mark"><x-ui.module-icon name="book" /></span>
                        <span class="domain-schedule-copy">
                            <strong>{{ $journal->title }}</strong>
                            <small>{{ $journal->student_name !== '' ? $journal->student_name : 'Siswa' }} <span aria-hidden="true">·</span> {{ $journal->place_name }} <span aria-hidden="true">·</span> {{ \Illuminate\Support\Carbon::parse($journal->activity_date)->format(config('app.date_format', 'd/m/Y')) }}</small>
                        </span>
                        <x-ui.status-badge :status="$journal->status">{{ \Illuminate\Support\Str::headline($journal->status) }}</x-ui.status-badge>
                    </a>
                @endforeach
            </div>
        @else
            <x-ui.empty-state title="Tidak ada jurnal menunggu" description="Jurnal yang dikirim siswa pada periode ini akan muncul di sini." />
        @endif
    </section>
@endsection
