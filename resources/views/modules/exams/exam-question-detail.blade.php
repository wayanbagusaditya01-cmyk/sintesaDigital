@extends('layouts.app')

@section('title', 'Detail Soal')

@section('content')
    @include('partials.page-header', [
        'title' => 'Detail Soal',
        'description' => $question->subject_name.' · '.$question->teacher_name,
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Bank Soal', 'url' => route('modules.records.index', ['exams', 'questions'])],
            ['label' => 'Detail Soal'],
        ],
        'actions' => new \Illuminate\Support\HtmlString($inUse
            ? '<span class="text-muted">Soal sudah digunakan</span>'
            : '<a class="button" href="'.route('modules.exams.questions.edit', $question->id).'">Ubah Soal</a>'),
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel exam-inner-panel">
        <div class="exam-question-heading"><x-ui.status-badge status="active">{{ \Illuminate\Support\Str::headline($question->question_type) }}</x-ui.status-badge><span>{{ $question->subject_name }} · {{ $question->teacher_name }}</span></div>
        <h2 class="exam-question-detail-content">{{ $question->content }}</h2>
        @if ($question->image_path)<img class="exam-question-detail-image" src="{{ asset('storage/'.$question->image_path) }}" alt="Gambar soal">@endif
        @if ($question->description)<p>{{ $question->description }}</p>@endif
        @if ($options->isNotEmpty())
            <h3>Pilihan Jawaban</h3>
            <div class="exam-answer-options">@foreach ($options as $option)<div class="{{ $option->is_correct ? 'is-correct' : '' }}"><span>{{ $option->content }}</span>@if ($option->is_correct)<small>Kunci Jawaban</small>@endif</div>@if ($option->image_path)<img class="exam-question-detail-option-image" src="{{ asset('storage/'.$option->image_path) }}" alt="Gambar pilihan jawaban">@endif @endforeach</div>
        @endif
        @if ($question->grading_guide)<div class="exam-teacher-feedback"><small>Pedoman penilaian</small><p>{{ $question->grading_guide }}</p></div>@endif
    </section>
@endsection
