@extends('layouts.app')
@section('title', 'Hasil dan Penilaian')
@section('content')
    @include('partials.page-header', [
        'title' => 'Hasil dan Penilaian',
        'description' => 'Tinjau pengerjaan siswa, beri nilai pada jawaban esai, dan ekspor rekap.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian', 'url' => route('teacher.exams.dashboard')], ['label' => 'Hasil']],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.route('teacher.exams.results.export').'">Ekspor CSV</a>'),
    ])
    @include('teacher.exams.partials.navigation')
    <section class="panel module-record-panel">
        @if ($attempts->isEmpty()) <x-ui.empty-state title="Belum ada hasil ujian" description="Hasil peserta pada jadwal yang Anda kelola akan tercatat di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Ujian</th><th>Mata pelajaran</th><th>Status</th><th>Nilai</th><th>Dikirim</th><th></th></tr></thead><tbody>
                @foreach ($attempts as $attempt)
                    <tr><td>{{ trim($attempt->first_name.' '.($attempt->middle_name ?? '').' '.($attempt->last_name ?? '')) }}<small class="table-secondary-text">{{ $attempt->student_number }}</small></td><td>{{ $attempt->title }}</td><td>{{ $attempt->name }}</td><td>{{ $attempt->status }}</td><td>{{ $attempt->final_score ?? 'Belum dinilai' }}</td><td>{{ $attempt->submitted_at ? \Illuminate\Support\Carbon::parse($attempt->submitted_at)->format('d/m/Y H:i') : '—' }}</td><td><a class="button button-small button-secondary" href="{{ route('teacher.exams.results.detail', $attempt->id) }}">Periksa</a></td></tr>
                @endforeach
            </tbody></table></div>
            {{ $attempts->links() }}
        @endif
    </section>
@endsection
