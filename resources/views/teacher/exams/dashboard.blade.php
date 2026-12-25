@extends('layouts.app')
@section('title', 'Ruang Ujian Guru')
@section('content')
    @include('partials.page-header', [
        'title' => 'Ruang Ujian Guru',
        'description' => 'Kelola jadwal dan materi ujian, pantau peserta, lalu tinjau hasil.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian']],
    ])
    @include('teacher.exams.partials.navigation')
    <section class="stats-grid mb-4" aria-label="Ringkasan ujian">
        <x-ui.stat-card label="Jadwal saya" :value="$scheduleCount" note="Dikelola oleh Anda" icon="▣" />
        <x-ui.stat-card label="Sedang berlangsung" :value="$ongoingCount" note="Jadwal ujian aktif" icon="▶" />
        <x-ui.stat-card label="Sesi peserta" :value="$pendingAttempts" note="Perlu dipantau atau dinilai" icon="◷" />
        <x-ui.stat-card label="Permintaan akses" :value="$pendingAccess" note="Menunggu keputusan" icon="!" />
    </section>
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>Jadwal terbaru</h2><p>Jadwal yang Anda buat.</p></div><a class="button button-secondary" href="{{ route('teacher.exams.schedules') }}">Semua jadwal</a></div>
        @if ($schedules->isEmpty())
            <x-ui.empty-state title="Belum ada jadwal ujian" description="Buat jadwal setelah menyiapkan soal dan paket." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Ujian</th><th>Mata pelajaran</th><th>Jadwal</th><th>Status</th></tr></thead><tbody>
                @foreach ($schedules as $schedule)
                    <tr><td>{{ $schedule->title }}</td><td>{{ $schedule->subject_name }}</td><td>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d/m/Y H:i') }}</td><td>{{ $schedule->execution_status }} · {{ $schedule->visibility_status }}</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
@endsection
