@extends('layouts.app')
@section('title', 'Tinjau Hasil Ujian')
@section('content')
    @include('partials.page-header', [
        'title' => 'Tinjau Hasil Ujian',
        'description' => trim($attempt->first_name.' '.($attempt->middle_name ?? '').' '.($attempt->last_name ?? '')).' · '.$attempt->title,
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian', 'url' => route('teacher.exams.dashboard')], ['label' => 'Hasil', 'url' => route('teacher.exams.results')], ['label' => 'Tinjau']],
    ])
    @include('teacher.exams.partials.navigation')
    <section class="panel module-record-panel">
        <p><strong>Status:</strong> {{ $attempt->status }} · <strong>Nilai:</strong> {{ $attempt->final_score ?? 'Belum dinilai' }}</p>
        @foreach ($questions as $question)
            <article class="exam-question-review">
                <h2>{{ $question->question_number }}. {{ $question->content_snapshot }}</h2>
                @if ($question->selected_option)<p><strong>Jawaban siswa:</strong> {{ $question->selected_option }}</p>@endif
                @if ($question->text_answer)<p><strong>Jawaban siswa:</strong> {!! nl2br(e($question->text_answer)) !!}</p>@endif
                @if (!in_array($question->question_type_snapshot, ['essay', 'esai', 'uraian'], true))
                    <p><strong>Skor:</strong> {{ $question->automatic_score ?? 0 }} / {{ $question->score_weight }}</p>
                    <ul>@foreach ($question->options as $option)<li>{{ $option->content_snapshot }} @if($option->is_correct_snapshot) <strong>(Kunci)</strong> @endif</li>@endforeach</ul>
                @else
                    <form method="post" action="{{ route('teacher.exams.answers.grade', $question->id) }}" class="exam-schedule-form">
                        @csrf @method('PATCH')
                        <label>Nilai (maks. {{ $question->score_weight }})<input type="number" min="0" max="{{ $question->score_weight }}" step="0.01" name="manual_score" value="{{ $question->manual_score }}" required></label>
                        <label>Umpan balik<textarea name="teacher_feedback" rows="3">{{ $question->teacher_feedback }}</textarea></label>
                        <button class="button" type="submit">Simpan nilai esai</button>
                    </form>
                @endif
            </article>
        @endforeach
    </section>
@endsection
