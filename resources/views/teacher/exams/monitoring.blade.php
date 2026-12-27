@extends('layouts.app')
@section('title', 'Pemantauan Ujian')
@section('content')
    @include('partials.page-header', [
        'title' => 'Pemantauan Ujian',
        'description' => 'Pantau progres, pelanggaran, dan status sesi ujian yang menjadi tanggung jawab Anda.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian', 'url' => route('teacher.exams.dashboard')], ['label' => 'Pemantauan']],
    ])
    @include('teacher.exams.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>Kontrol ujian</h2><p>Mulai dan hentikan hanya jadwal yang Anda kelola.</p></div></div>
        @if ($schedules->isEmpty())
            <x-ui.empty-state title="Tidak ada ujian aktif untuk dipantau" description="Ujian aktif dan sesi pengawasan yang ditugaskan akan muncul di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Ujian</th><th>Mata pelajaran</th><th>Waktu</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($schedules as $schedule)
                    <tr><td>{{ $schedule->title }}</td><td>{{ $schedule->subject_name }}</td><td>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d/m/Y H:i') }}–{{ \Illuminate\Support\Carbon::parse($schedule->ends_at)->format('H:i') }}</td><td>{{ $schedule->execution_status }}</td><td>
                        @if ($schedule->is_owner)
                            @if (in_array($schedule->execution_status, ['belum_dimulai', 'dihentikan'], true))
                                <form method="post" action="{{ route('teacher.exams.schedules.start', $schedule->id) }}">@csrf<button class="button button-small" type="submit">Mulai</button></form>
                            @elseif (in_array($schedule->execution_status, ['berlangsung', 'in_progress'], true))
                                <form method="post" action="{{ route('teacher.exams.schedules.stop', $schedule->id) }}">@csrf<button class="button button-small button-danger" type="submit">Hentikan</button></form>
                            @endif
                        @else <span class="text-muted">Pengawasan</span> @endif
                    </td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
    <section class="panel module-record-panel mt-4">
        <div class="section-heading"><div><h2>Sesi peserta</h2><p>Progres jawaban dan riwayat pelanggaran tercatat per sesi.</p></div></div>
        @if ($attempts->isEmpty())
            <x-ui.empty-state title="Belum ada sesi peserta" description="Sesi siswa akan tampil setelah ujian dimulai." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Kelas</th><th>Jawaban</th><th>Status</th><th>Pelanggaran</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($attempts as $attempt)
                    <tr><td>{{ $attempt->student_name }}<small class="table-secondary-text">{{ $attempt->student_number }}</small></td><td>{{ $attempt->class_name ?? '—' }}</td><td>{{ $attempt->answered_count }}/{{ $attempt->question_count }}</td><td>{{ $attempt->status }}</td><td>{{ $attempt->focus_violation_count }}<details><summary>Riwayat</summary>@forelse ($attempt->violations as $violation)<p>{{ $violation->occurred_at }} — {{ $violation->event_type }}: {{ $violation->details }}</p>@empty<p>Tidak ada riwayat.</p>@endforelse</details></td><td>
                        @if ($attempt->status === 'in_progress')
                            <form method="post" action="{{ route('teacher.exams.attempts.block', $attempt->id) }}" onsubmit="return confirm('Blokir sesi siswa ini?')">@csrf<label class="sr-only" for="block-reason-{{ $attempt->id }}">Alasan blokir</label><input id="block-reason-{{ $attempt->id }}" name="reason" required maxlength="5000" placeholder="Alasan"><button class="button button-small button-danger" type="submit">Blokir</button></form>
                        @else — @endif
                    </td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
@endsection
