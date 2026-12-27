@extends('layouts.app')

@section('title', 'Cetak Rekapitulasi')

@section('content')
    <section class="exam-print-page">
        <header class="exam-print-header">
            <div>
                <h1>Rekapitulasi Hasil Ujian</h1>
                <p>{{ $schedule->title ?? 'Semua ujian' }} · {{ $class->name ?? 'Semua kelas' }}</p>
            </div>
            <button type="button" class="button button-secondary no-print" onclick="window.print()">Cetak</button>
        </header>
        @if ($schedule)
            <h2>Rekap Nilai Peserta per Kelas</h2>
            @forelse ($reportGroups as $group)
                <h3>{{ $group->name }}</h3>
                <table class="data-table exam-print-table">
                    <thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Nilai</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        @forelse ($group->participants as $participant)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $participant->student_number ?: '—' }}</td>
                                <td>{{ $participant->student_name }}</td>
                                <td>{{ $participant->final_score !== null ? number_format((float) $participant->final_score, 1, ',', '.') : 'Belum tersedia' }}</td>
                                <td>{{ $participant->remark }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Belum ada siswa aktif pada kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @empty
                <p>Jadwal ini belum memiliki kelas peserta.</p>
            @endforelse
        @endif
        <h2>Rincian Sesi Pengerjaan</h2>
        <table class="data-table exam-print-table">
            <thead><tr><th>No</th><th>Nama Siswa</th><th>NIS</th><th>Ujian</th><th>Mata Pelajaran</th><th>Status</th><th>Nilai</th></tr></thead>
            <tbody>
                @foreach ($attempts as $attempt)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $attempt->student_name }}</td><td>{{ $attempt->student_number }}</td><td>{{ $attempt->title }}</td><td>{{ $attempt->subject_name }}</td><td>{{ \Illuminate\Support\Str::headline($attempt->status) }}</td><td>{{ $attempt->final_score !== null ? number_format((float) $attempt->final_score, 2, ',', '.') : '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
