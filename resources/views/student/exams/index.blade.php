@extends('layouts.app')

@section('title', 'Ujian Saya')

@section('content')
    @include('partials.page-header', [
        'title' => 'Ujian Saya',
        'description' => 'Lihat jadwal ujian, lanjutkan sesi, dan periksa status pengerjaan.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ujian'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.route('student.exams.results').'">Riwayat hasil</a>'),
    ])

    @if (session('success'))
        <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
    @endif
    @if (session('info'))
        <x-ui.alert type="info">{{ session('info') }}</x-ui.alert>
    @endif

    <section class="stats-grid mb-4" aria-label="Ringkasan ujian">
        <x-ui.stat-card label="Sesi berlangsung" :value="$inProgressCount" note="Dapat dilanjutkan" icon="▶" />
        <x-ui.stat-card label="Ujian selesai" :value="$historyCount" note="Tersimpan di riwayat" icon="✓" />
    </section>

    <section class="panel module-record-panel">
        <div class="section-heading">
            <div><h2>Jadwal dan sesi</h2><p>Ujian yang ditujukan untuk kelas atau akun peserta Anda.</p></div>
        </div>
        @if ($schedules->isEmpty())
            <x-ui.empty-state title="Belum ada jadwal ujian" description="Jadwal yang dibagikan untuk kelas Anda akan tampil di sini." />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Ujian</th><th>Mata pelajaran</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            @php
                                $start = \Illuminate\Support\Carbon::parse($schedule->starts_at);
                                $end = \Illuminate\Support\Carbon::parse($schedule->ends_at);
                                $isOpen = $start->lte(now()) && $end->gte(now()) && (
                                    $schedule->start_time_mode !== 'manual'
                                    || in_array($schedule->execution_status, ['berlangsung', 'in_progress'], true)
                                );
                            @endphp
                            <tr>
                                <td><strong>{{ $schedule->title }}</strong><small class="table-secondary-text">{{ $schedule->exam_type }} · {{ $schedule->duration_minutes }} menit</small></td>
                                <td>{{ $schedule->subject_name }}</td>
                                <td>{{ $start->format('d/m/Y H:i') }}–{{ $end->format('H:i') }}</td>
                                <td>
                                    @if ($schedule->attempt_status === 'submitted')
                                        <x-ui.status-badge status="completed">Selesai</x-ui.status-badge>
                                    @elseif ($schedule->attempt_status === 'blocked')
                                        <x-ui.status-badge status="revision">Akses diblokir</x-ui.status-badge>
                                    @elseif ($schedule->attempt_status === 'in_progress')
                                        <x-ui.status-badge status="active">Sedang dikerjakan</x-ui.status-badge>
                                    @elseif ($isOpen)
                                        <x-ui.status-badge status="active">Sedang dibuka</x-ui.status-badge>
                                    @elseif ($start->isFuture())
                                        <x-ui.status-badge status="waiting">Terjadwal</x-ui.status-badge>
                                    @else
                                        <x-ui.status-badge status="inactive">Belum tersedia</x-ui.status-badge>
                                    @endif
                                </td>
                                <td>
                                    @if ($schedule->attempt_status === 'in_progress')
                                        <a class="button button-small" href="{{ route('student.exams.attempt', $schedule->attempt_id) }}">Lanjutkan</a>
                                    @elseif ($schedule->attempt_status === 'blocked')
                                        <a class="button button-secondary button-small" href="{{ route('student.exams.access') }}">Pulihkan akses</a>
                                    @elseif ($schedule->attempt_status === 'submitted')
                                        @if ($schedule->show_scores)
                                            <a class="button button-secondary button-small" href="{{ route('student.exams.result', $schedule->attempt_id) }}">Lihat hasil</a>
                                        @else
                                            <span class="text-muted">Nilai ditahan</span>
                                        @endif
                                    @elseif ($isOpen)
                                        <form method="post" action="{{ route('student.exams.start', $schedule->id) }}">
                                            @csrf
                                            <button class="button button-small" type="submit">Mulai ujian</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
