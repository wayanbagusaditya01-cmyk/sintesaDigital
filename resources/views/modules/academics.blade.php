@extends('layouts.app')

@section('title', 'Beranda Akademik')

@section('content')
    @include('partials.page-header', [
        'title' => 'Beranda Akademik',
        'description' => 'Kelola jadwal pembelajaran, presensi kelas, jurnal mengajar, dan piket guru.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Akademik'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button" href="'.route('modules.records.index', ['academics', 'academic_schedules']).'">Kelola jadwal</a>'),
    ])

    @include('modules.partials.subpage-navigation', ['moduleKey' => $moduleKey, 'tableGroups' => $tableGroups])

    <section class="domain-dashboard-hero panel academic-dashboard-hero">
        <div>
            <span class="domain-dashboard-eyebrow">RUANG KERJA AKADEMIK</span>
            <h2>{{ $activeAcademicYear?->name ?? 'Tahun ajaran belum ditetapkan' }}</h2>
            <p>
                {{ $activeSemester?->name ? $activeSemester->name.' · ' : '' }}
                Jadwal, kehadiran, dan catatan pembelajaran sekolah.
            </p>
        </div>
        <div class="academic-period-card">
            <span>Jadwal piket hari ini</span>
            <strong>{{ number_format($activeDutyCount, 0, ',', '.') }} guru</strong>
            <a href="{{ route('modules.records.index', ['academics', 'academic_duty_rosters']) }}">Lihat jadwal piket <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <section class="stats-grid domain-dashboard-stats" aria-label="Ringkasan akademik">
        @foreach ($stats as $stat)
            <x-ui.stat-card :label="$stat['label']" :value="$stat['value']" :note="$stat['note']" :icon="$stat['icon']" />
        @endforeach
    </section>

    <div class="domain-dashboard-grid">
        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Jadwal pembelajaran hari ini</h2>
                    <p>Jadwal aktif menurut hari dan periode yang berlaku.</p>
                </div>
                <a class="admission-text-link" href="{{ route('modules.records.index', ['academics', 'academic_schedules']) }}">Semua jadwal <span aria-hidden="true">→</span></a>
            </div>
            @if ($todaySchedules->isNotEmpty())
                <div class="domain-schedule-list">
                    @foreach ($todaySchedules as $schedule)
                        <article class="domain-schedule-row">
                            <span class="domain-schedule-mark"><x-ui.module-icon name="book" /></span>
                            <div class="domain-schedule-copy">
                                <strong>{{ $schedule->subject_name }} <span aria-hidden="true">·</span> {{ $schedule->class_name }}</strong>
                                <small>{{ $schedule->teacher_name !== '' ? $schedule->teacher_name : 'Guru belum ditentukan' }} <span aria-hidden="true">·</span> {{ $schedule->room_name ?: 'Ruang belum ditentukan' }}</small>
                            </div>
                            <div class="domain-schedule-time">
                                <strong>{{ $schedule->starts_at ? \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('H:i') : ($schedule->time_label ?: 'Waktu belum ditentukan') }}</strong>
                                @if ($schedule->ends_at)
                                    <small>Sampai {{ \Illuminate\Support\Carbon::parse($schedule->ends_at)->format('H:i') }}</small>
                                @elseif ($schedule->lesson_period)
                                    <small>Jam pelajaran {{ $schedule->lesson_period }}</small>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state
                    title="Belum ada jadwal untuk hari ini"
                    description="Atur jadwal berdasarkan hari, kelas, mata pelajaran, dan guru pada data jadwal pembelajaran."
                    action="Atur jadwal"
                    :href="route('modules.records.index', ['academics', 'academic_schedules'])"
                />
            @endif
        </section>

        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Akses cepat</h2>
                    <p>Kelola kegiatan pembelajaran dan kebutuhan administrasi.</p>
                </div>
            </div>
            <div class="domain-shortcut-list">
                @foreach ($shortcuts as $shortcut)
                    <a class="domain-shortcut" href="{{ route('modules.records.index', ['academics', $shortcut['table']]) }}">
                        <span class="domain-shortcut-mark">{{ $shortcut['icon'] }}</span>
                        <span><strong>{{ $shortcut['label'] }}</strong><small>{{ $shortcut['note'] }}</small></span>
                        <span class="domain-shortcut-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
                <a class="domain-shortcut" href="{{ route('modules.show', 'core').'?group=struktur-akademik' }}">
                    <span class="domain-shortcut-mark">06</span>
                    <span><strong>Struktur akademik</strong><small>Kelas, mata pelajaran, dan enrollment bersama</small></span>
                    <span class="domain-shortcut-arrow" aria-hidden="true">→</span>
                </a>
            </div>
        </section>
    </div>

    <section class="panel domain-schedule-panel">
        <div class="section-heading">
            <div>
                <h2>Jurnal mengajar terbaru</h2>
                <p>Catatan guru tentang pelaksanaan pembelajaran.</p>
            </div>
            <a class="admission-text-link" href="{{ route('modules.records.index', ['academics', 'academic_teaching_journals']) }}">Semua jurnal <span aria-hidden="true">→</span></a>
        </div>
        @if ($recentJournals->isNotEmpty())
            <div class="domain-schedule-list">
                @foreach ($recentJournals as $journal)
                    @php
                        $teacherName = trim(implode(' ', array_filter([
                            $journal->first_name,
                            $journal->middle_name,
                            $journal->last_name,
                        ])));
                    @endphp
                    <article class="domain-schedule-row">
                        <span class="domain-schedule-mark"><x-ui.module-icon name="clipboard" /></span>
                        <div class="domain-schedule-copy">
                            <strong>{{ $journal->subject_name }} <span aria-hidden="true">·</span> {{ $journal->class_name }}</strong>
                            <small>{{ $teacherName !== '' ? $teacherName : 'Guru' }} <span aria-hidden="true">·</span> {{ $journal->competency_summary ?: 'Ringkasan materi belum diisi' }}</small>
                        </div>
                        <div class="domain-schedule-time">
                            <strong>{{ \Illuminate\Support\Carbon::parse($journal->journal_date)->format(config('app.date_format', 'd/m/Y')) }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <x-ui.empty-state
                title="Belum ada jurnal mengajar"
                description="Jurnal guru akan muncul setelah pelaksanaan pembelajaran dicatat."
                action="Lihat jurnal"
                :href="route('modules.records.index', ['academics', 'academic_teaching_journals'])"
            />
        @endif
    </section>
@endsection
