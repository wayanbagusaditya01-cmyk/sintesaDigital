@extends('layouts.app')

@section('title', 'Beranda Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Beranda Ujian',
        'description' => 'Pantau jadwal asesmen, sesi yang berlangsung, penilaian, dan permintaan akses.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button" href="'.route('modules.exams.schedules').'">Kelola jadwal</a>'),
    ])

    @include('modules.exams.partials.navigation')

    <section class="domain-dashboard-hero panel exam-dashboard-hero">
        <div>
            <span class="domain-dashboard-eyebrow">RUANG KERJA ASESMEN</span>
            <h2>Jadwal, peserta, dan penilaian dalam satu tempat</h2>
            <p>Prioritaskan ujian mendatang, jawaban esai yang belum dinilai, dan permintaan pemulihan akses.</p>
        </div>
        <div class="exam-dashboard-actions">
            <div class="exam-period-card">
                <span>Tahun ajaran dan semester aktif</span>
                <strong>{{ $activeAcademicYear?->name ?? 'Belum ditentukan' }}</strong>
                <small>{{ $activeSemester?->name ?? 'Semester belum dipilih' }}</small>
                @unless ($activeAcademicYear)
                    <a href="{{ route('modules.show', 'core').'?group=tahun-ajaran' }}">Atur periode akademik <span aria-hidden="true">→</span></a>
                @endunless
            </div>
            <a class="domain-hero-action" href="{{ route('modules.exams.access-requests') }}">
                Tinjau permintaan akses <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    <section class="stats-grid domain-dashboard-stats" aria-label="Ringkasan ujian">
        @foreach ($stats as $stat)
            <x-ui.stat-card :label="$stat['label']" :value="$stat['value']" :note="$stat['note']" :icon="$stat['icon']" />
        @endforeach
    </section>

    <section class="panel domain-schedule-panel">
        <div class="section-heading">
            <div>
                <h2>Jadwal asesmen terdekat</h2>
                <p>Jadwal aktif yang akan segera dimulai.</p>
            </div>
            <a class="admission-text-link" href="{{ route('modules.exams.schedules') }}">Semua jadwal <span aria-hidden="true">→</span></a>
        </div>

        @if ($schedules->isNotEmpty())
            <div class="domain-schedule-list">
                @foreach ($schedules as $schedule)
                    <article class="domain-schedule-row">
                        <span class="domain-schedule-mark"><x-ui.module-icon name="pencil" /></span>
                        <div class="domain-schedule-copy">
                            <strong>{{ $schedule->title }}</strong>
                            <small>{{ $schedule->subject_name }} <span aria-hidden="true">·</span> {{ $schedule->exam_type ?: 'Jenis ujian belum ditentukan' }}</small>
                        </div>
                        <div class="domain-schedule-time">
                            <strong>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format(config('app.date_format', 'd/m/Y').' H:i') }}</strong>
                            <small>{{ \Illuminate\Support\Str::headline($schedule->execution_status) }}</small>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <x-ui.empty-state
                title="Belum ada jadwal mendatang"
                description="Jadwal asesmen aktif akan muncul di sini setelah dibuat."
                action="Buat jadwal"
                :href="route('modules.exams.schedules.create')"
            />
        @endif
    </section>

    <div class="domain-dashboard-grid">
        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Perlu ditindaklanjuti</h2>
                    <p>Daftar pemeriksaan yang menjadi prioritas operasional ujian.</p>
                </div>
            </div>
            <div class="domain-priority-list">
                <a class="domain-priority-row" href="{{ route('modules.exams.recap', ['belum_dinilai' => 1]) }}">
                    <span class="domain-priority-icon is-purple">✎</span>
                    <span><strong>Penilaian jawaban esai</strong><small>Jawaban yang belum diberi nilai manual</small></span>
                    <span class="domain-priority-count">{{ number_format($stats[2]['value'], 0, ',', '.') }}</span>
                </a>
                <a class="domain-priority-row" href="{{ route('modules.exams.access-requests') }}">
                    <span class="domain-priority-icon is-amber">⌑</span>
                    <span><strong>Permintaan pemulihan akses</strong><small>Permintaan yang menunggu keputusan</small></span>
                    <span class="domain-priority-count">{{ number_format($stats[3]['value'], 0, ',', '.') }}</span>
                </a>
            </div>
        </section>

        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Akses cepat</h2>
                    <p>Menu utama pengelolaan asesmen.</p>
                </div>
            </div>
            <div class="domain-shortcut-list">
                @foreach ($shortcuts as $shortcut)
                    <a class="domain-shortcut" href="{{ route($shortcut['route']) }}">
                        <span class="domain-shortcut-mark">{{ $shortcut['icon'] }}</span>
                        <span><strong>{{ $shortcut['label'] }}</strong><small>{{ $shortcut['note'] }}</small></span>
                        <span class="domain-shortcut-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
            <div class="domain-supporting-stats">
                <span>Soal di bank <strong>{{ number_format($questionCount, 0, ',', '.') }}</strong></span>
                <span>Paket soal <strong>{{ number_format($questionPackageCount, 0, ',', '.') }}</strong></span>
                <span>Siswa aktif <strong>{{ number_format($studentCount, 0, ',', '.') }}</strong></span>
                <span>Guru aktif <strong>{{ number_format($teacherCount, 0, ',', '.') }}</strong></span>
            </div>
        </section>
    </div>

    <section class="panel domain-schedule-panel">
        <div class="section-heading">
            <div>
                <h2>Aktivitas pengerjaan terbaru</h2>
                <p>Pengerjaan siswa terbaru di seluruh jadwal asesmen.</p>
            </div>
            <a class="admission-text-link" href="{{ route('modules.exams.recap') }}">Semua pengerjaan <span aria-hidden="true">→</span></a>
        </div>
        @if ($recentAttempts->isNotEmpty())
            <div class="table-wrap">
                <table class="data-table exam-data-table">
                    <thead>
                        <tr>
                            <th scope="col">Siswa</th>
                            <th scope="col">Asesmen</th>
                            <th scope="col">Mulai</th>
                            <th scope="col">Status</th>
                            <th scope="col">Nilai</th>
                            <th scope="col"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentAttempts as $attempt)
                            <tr>
                                <td>{{ $attempt->student_name !== '' ? $attempt->student_name : ($attempt->student_number ?: 'Siswa') }}</td>
                                <td>{{ $attempt->exam_title }}</td>
                                <td>{{ $attempt->started_at ? \Illuminate\Support\Carbon::parse($attempt->started_at)->format(config('app.date_format', 'd/m/Y H:i')) : 'Belum dimulai' }}</td>
                                <td><x-ui.status-badge :status="$attempt->status">{{ \Illuminate\Support\Str::headline($attempt->status) }}</x-ui.status-badge></td>
                                <td>{{ $attempt->submitted_at && $attempt->final_score !== null ? number_format((float) $attempt->final_score, 2, ',', '.') : '—' }}</td>
                                <td class="table-actions"><a class="button button-tertiary button-small" href="{{ route('modules.exams.recap.detail', $attempt->id) }}">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-ui.empty-state title="Belum ada aktivitas pengerjaan" description="Sesi asesmen siswa akan muncul di sini." />
        @endif
    </section>
@endsection
