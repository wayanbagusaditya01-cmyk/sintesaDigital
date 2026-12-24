@extends('layouts.app')

@section('title', 'Jawaban Siswa')

@section('content')
    @include('partials.page-header', [
        'title' => 'Detail Jawaban Siswa',
        'description' => $attempt->student_name.' · '.$attempt->title,
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Rekapitulasi', 'url' => route('modules.exams.recap')],
            ['label' => 'Detail Jawaban'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.route('modules.exams.recap').'">Kembali ke Rekapitulasi</a>'),
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel exam-attempt-summary">
        <div><small>Siswa</small><strong>{{ $attempt->student_name }} · {{ $attempt->student_number }}</strong></div>
        <div><small>Ujian / Mata Pelajaran</small><strong>{{ $attempt->title }} · {{ $attempt->subject_name }}</strong></div>
        <div><small>Status</small><strong>{{ \Illuminate\Support\Str::headline($attempt->status) }}</strong></div>
        <div><small>Nilai Akhir</small><strong>{{ $attempt->final_score !== null ? number_format((float) $attempt->final_score, 2, ',', '.') : 'Belum dinilai' }}</strong></div>
        <div><small>Mulai</small><strong>{{ $attempt->started_at ? \Illuminate\Support\Carbon::parse($attempt->started_at)->format('d/m/Y H:i') : '—' }}</strong></div>
        <div><small>Selesai</small><strong>{{ $attempt->submitted_at ? \Illuminate\Support\Carbon::parse($attempt->submitted_at)->format('d/m/Y H:i') : '—' }}</strong></div>
    </section>
    <div class="exam-answer-list">
        @forelse ($answers as $answer)
            <article class="panel exam-answer-card">
                <div class="exam-answer-heading"><h2>Soal {{ $answer->question_number }}</h2><span>{{ \Illuminate\Support\Str::headline($answer->question_type_snapshot) }} · Bobot {{ number_format((float) $answer->score_weight, 2, ',', '.') }}</span></div>
                <div class="exam-answer-question">{{ $answer->content_snapshot }}</div>
                @if ($answer->options->isNotEmpty())
                    <div class="exam-answer-options">
                        @foreach ($answer->options as $option)
                            <div class="{{ (string) $option->id === (string) $answer->selected_option_id ? 'is-selected' : '' }} {{ $option->is_correct_snapshot ? 'is-correct' : '' }}">
                                <span>{{ $option->content_snapshot }}</span>
                                @if ((string) $option->id === (string) $answer->selected_option_id)<small>Jawaban siswa</small>@endif
                                @if ($option->is_correct_snapshot)<small>Kunci jawaban</small>@endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="exam-student-answer"><small>Jawaban siswa</small><p>{{ $answer->text_answer ?: 'Tidak ada jawaban' }}</p></div>
                    @if ($answer->teacher_feedback)<div class="exam-teacher-feedback"><small>Catatan guru</small><p>{{ $answer->teacher_feedback }}</p></div>@endif
                    @if (in_array($answer->question_type_snapshot, ['essay', 'esai', 'uraian'], true) && $attempt->submitted_at)
                        <form method="post" action="{{ route('modules.exams.answers.grade', $answer->id) }}" class="exam-grade-form">
                            @csrf @method('PATCH')
                            <label>Nilai manual (maks. {{ number_format((float) $answer->score_weight, 2, ',', '.') }})
                                <input name="manual_score" type="number" min="0" max="{{ $answer->score_weight }}" step="0.01" value="{{ old('manual_score', $answer->manual_score) }}" required>
                            </label>
                            <label>Umpan balik untuk siswa
                                <textarea name="teacher_feedback" rows="2" maxlength="3000">{{ old('teacher_feedback', $answer->teacher_feedback) }}</textarea>
                            </label>
                            <x-ui.button type="submit">Simpan Penilaian</x-ui.button>
                        </form>
                    @endif
                @endif
                <div class="exam-score-row">
                    <span>Nilai otomatis: {{ $answer->automatic_score !== null ? number_format((float) $answer->automatic_score, 2, ',', '.') : '—' }}</span>
                    <span>Nilai manual: {{ $answer->manual_score !== null ? number_format((float) $answer->manual_score, 2, ',', '.') : '—' }}</span>
                </div>
            </article>
        @empty
            <section class="panel"><x-ui.empty-state title="Belum ada snapshot soal" description="Soal akan muncul setelah siswa memulai ujian." /></section>
        @endforelse
    </div>
@endsection
