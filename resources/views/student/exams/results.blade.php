@extends('layouts.app')

@section('title', 'Riwayat Hasil Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Riwayat Hasil Ujian',
        'description' => 'Periksa ujian yang telah dikirim dan nilai yang sudah diterbitkan.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ujian Saya', 'url' => route('student.exams.index')],
            ['label' => 'Hasil'],
        ],
    ])
    @if (session('success'))<x-ui.alert type="success">{{ session('success') }}</x-ui.alert>@endif
    <section class="panel module-record-panel">
        @if ($attempts->isEmpty())
            <x-ui.empty-state title="Belum ada hasil ujian" description="Ujian yang telah dikirim akan muncul di riwayat ini." />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Ujian</th><th>Mata pelajaran</th><th>Dikirim</th><th>Nilai</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($attempts as $attempt)
                            <tr>
                                <td><strong>{{ $attempt->title }}</strong><small class="table-secondary-text">{{ $attempt->exam_type }}</small></td>
                                <td>{{ $attempt->name }}</td>
                                <td>{{ $attempt->submitted_at ? \Illuminate\Support\Carbon::parse($attempt->submitted_at)->format('d/m/Y H:i') : '—' }}</td>
                                <td>{{ $attempt->show_scores && $attempt->final_score !== null ? number_format((float) $attempt->final_score, 2, ',', '.') : 'Belum diterbitkan' }}</td>
                                <td>@if ($attempt->show_scores)<a class="button button-secondary button-small" href="{{ route('student.exams.result', $attempt->id) }}">Lihat rincian</a>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $attempts->links() }}</div>
        @endif
    </section>
@endsection
