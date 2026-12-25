@extends('layouts.app')

@section('title', 'Rincian Hasil Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Rincian Hasil Ujian',
        'description' => $attempt->title.' · '.$attempt->subject_name,
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ujian Saya', 'url' => route('student.exams.index')],
            ['label' => 'Hasil', 'url' => route('student.exams.results')],
            ['label' => 'Rincian'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.route('student.exams.results').'">Kembali ke riwayat</a>'),
    ])
    <section class="panel module-record-panel student-exam-result-summary">
        <span><small>Nilai akhir</small><strong>{{ $attempt->final_score !== null ? number_format((float) $attempt->final_score, 2, ',', '.') : 'Menunggu penilaian esai' }}</strong></span>
        <span><small>Dikirim</small><strong>{{ \Illuminate\Support\Carbon::parse($attempt->submitted_at)->format('d/m/Y H:i') }}</strong></span>
    </section>
    <div class="student-exam-result-list">
        @foreach ($questions as $question)
            <article class="panel module-record-panel">
                <div class="student-exam-question-heading"><h2>Soal {{ $question->question_number }}</h2><strong>{{ $question->manual_score ?? $question->automatic_score ?? 'Menunggu penilaian' }} / {{ $question->score_weight }}</strong></div>
                <div class="student-exam-question-content">{!! nl2br(e($question->content_snapshot)) !!}</div>
                @if ($question->selected_option)<p><strong>Jawaban:</strong> {{ $question->selected_option }}</p>@endif
                @if ($question->text_answer)<p><strong>Jawaban:</strong> {!! nl2br(e($question->text_answer)) !!}</p>@endif
                @if ($question->teacher_feedback)<p class="student-exam-feedback"><strong>Umpan balik:</strong> {{ $question->teacher_feedback }}</p>@endif
            </article>
        @endforeach
    </div>
@endsection
