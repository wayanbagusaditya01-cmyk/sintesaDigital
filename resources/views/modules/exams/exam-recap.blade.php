@extends('layouts.app')

@section('title', 'Rekapitulasi Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Rekapitulasi Ujian',
        'description' => 'Tinjau hasil pengerjaan siswa per ujian atau kelas, lalu cetak maupun ekspor.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Rekapitulasi'],
        ],
        'actions' => new \Illuminate\Support\HtmlString(
            '<a class="button button-secondary" href="'.route('modules.exams.recap.print', request()->query()).'" target="_blank">Cetak</a>'.
            '<a class="button" href="'.route('modules.exams.recap.export', request()->query()).'">Ekspor Excel</a>'
        ),
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel module-record-panel">
        <form method="get" action="{{ route('modules.exams.recap') }}" class="exam-filter-bar">
            <label>Ujian
                <select name="exam_schedule_id">
                    <option value="">Semua ujian</option>
                    @foreach ($schedules as $schedule)
                        <option value="{{ $schedule->id }}" @selected((string) $selectedScheduleId === (string) $schedule->id)>{{ $schedule->title }}</option>
                    @endforeach
                </select>
            </label>
            <label>Kelas
                <select name="class_id">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) ($filters['class_id'] ?? '') === (string) $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Penilaian
                <select name="belum_dinilai">
                    <option value="">Semua jawaban</option>
                    <option value="1" @selected(($filters['belum_dinilai'] ?? '') == '1')>Esai belum dinilai</option>
                </select>
            </label>
            <label>Per halaman
                <select name="per_page">@foreach ([10, 25, 50, 100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select>
            </label>
            <a class="button button-secondary button-small" href="{{ route('modules.exams.recap') }}">Hapus Filter</a>
            <x-ui.button type="submit">Tampilkan</x-ui.button>
            <span class="record-total">{{ number_format($attempts->total(), 0, ',', '.') }} pengerjaan</span>
        </form>
        @if ($reportSchedule)
            <section class="border-b border-slate-200 bg-slate-50 p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="font-semibold">Laporan Nilai per Kelas</h2>
                        <p class="mt-1 text-sm text-muted">{{ $reportSchedule->title }} · Peserta aktif termasuk yang belum mengerjakan.</p>
                    </div>
                    @if ($reportClasses->isNotEmpty())
                        <nav aria-label="Navigasi kelas laporan" class="flex items-center gap-2 text-sm">
                            @if ($previousReportClassId !== null)
                                <a class="button button-secondary button-small" href="{{ route('modules.exams.recap', ['exam_schedule_id' => $reportSchedule->id, 'class_id' => $previousReportClassId]) }}">Sebelumnya</a>
                            @else
                                <span class="button button-secondary button-small" aria-disabled="true">Sebelumnya</span>
                            @endif
                            <span class="whitespace-nowrap text-muted">Kelas {{ $reportClassPosition }} dari {{ $reportClasses->count() }}</span>
                            @if ($nextReportClassId !== null)
                                <a class="button button-secondary button-small" href="{{ route('modules.exams.recap', ['exam_schedule_id' => $reportSchedule->id, 'class_id' => $nextReportClassId]) }}">Berikutnya</a>
                            @else
                                <span class="button button-secondary button-small" aria-disabled="true">Berikutnya</span>
                            @endif
                        </nav>
                    @endif
                </div>
                @if ($reportClasses->isNotEmpty())
                    <form method="get" action="{{ route('modules.exams.recap') }}" class="exam-filter-bar mt-4">
                        <input type="hidden" name="exam_schedule_id" value="{{ $reportSchedule->id }}">
                        <label>Kelas laporan
                            <select name="class_id" required>
                                @foreach ($reportClasses as $class)
                                    <option value="{{ $class->id }}" @selected((int) $reportClass?->id === (int) $class->id)>{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-ui.button type="submit">Tampilkan Kelas</x-ui.button>
                    </form>
                    <h3 class="mt-5 text-sm font-semibold">{{ $reportClass->name }}</h3>
                    <div class="table-wrap mt-2">
                        <table class="data-table exam-data-table">
                            <thead><tr><th>No.</th><th>NIS</th><th>Nama Siswa</th><th>Nilai</th><th>Keterangan</th></tr></thead>
                            <tbody>
                                @forelse ($reportStudents as $student)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $student->student_number ?: '—' }}</td>
                                        <td>{{ $student->student_name }}</td>
                                        <td>{{ $student->final_score !== null ? number_format((float) $student->final_score, 1, ',', '.') : 'Belum tersedia' }}</td>
                                        <td>
                                            {{ $student->remark }}
                                            @if ($student->attempt_id)
                                                <a class="button button-secondary button-small ml-2" href="{{ route('modules.exams.recap.detail', $student->attempt_id) }}">Lihat Jawaban</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5">Belum ada siswa aktif pada kelas ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="mt-4 text-sm text-muted">Jadwal ini belum memiliki kelas peserta.</p>
                @endif
            </section>
        @endif
        <div class="table-wrap">
            <table class="data-table exam-data-table">
                <thead><tr><th>Siswa</th><th>Ujian</th><th>Mata Pelajaran</th><th>Mulai</th><th>Status</th><th>Nilai</th><th><span class="sr-only">Detail</span></th></tr></thead>
                <tbody>
                    @forelse ($attempts as $attempt)
                        <tr>
                            <td><strong>{{ $attempt->student_name ?: ($attempt->student_number ?: 'Siswa') }}</strong><small class="table-secondary-text">{{ $attempt->student_number }}</small></td>
                            <td>{{ $attempt->title }}</td><td>{{ $attempt->subject_name }}</td>
                            <td>{{ $attempt->started_at ? \Illuminate\Support\Carbon::parse($attempt->started_at)->format('d/m/Y H:i') : 'Belum dimulai' }}</td>
                            <td><x-ui.status-badge :status="$attempt->status">{{ \Illuminate\Support\Str::headline($attempt->status) }}</x-ui.status-badge></td>
                            <td>{{ $attempt->submitted_at && $attempt->final_score !== null ? number_format((float) $attempt->final_score, 2, ',', '.') : '—' }}</td>
                            <td class="table-actions"><a class="button button-secondary button-small" href="{{ route('modules.exams.recap.detail', $attempt->id) }}">Lihat Jawaban</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Belum ada hasil pengerjaan yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $attempts->links() }}</div>
    </section>
@endsection
