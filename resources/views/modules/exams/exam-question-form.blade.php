@extends('layouts.app')

@section('title', $question ? 'Ubah Soal' : 'Tambah Soal')

@section('content')
    @php
        $type = old('question_type', $question->question_type ?? 'pilihan_ganda');
        $storedAnswers = $answers->values();
        $correctIndex = $storedAnswers->search(fn ($answer) => (bool) $answer->is_correct);
        $correctLetter = $correctIndex === false ? '' : ['A', 'B', 'C', 'D', 'E'][$correctIndex] ?? '';
        $questionListUrl = $isTeacher ? route('teacher.exams.questions') : route('modules.records.index', ['exams', 'questions']);
        $questionSaveUrl = $isTeacher
            ? ($question ? route('teacher.exams.questions.update', $question->id) : route('teacher.exams.questions.store'))
            : ($question ? route('modules.exams.questions.update', $question->id) : route('modules.exams.questions.store'));
    @endphp
    @include('partials.page-header', [
        'title' => $question ? 'Ubah Soal' : 'Tambah Soal',
        'description' => 'Kelola jenis soal, pilihan, kunci jawaban, dan gambar.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ...($isTeacher ? [] : [['label' => 'Ruang kerja', 'url' => route('modules.index')], ['label' => 'Ujian', 'url' => route('modules.show', 'exams')]]),
            ['label' => 'Bank Soal', 'url' => $questionListUrl],
            ['label' => $question ? 'Ubah Soal' : 'Tambah Soal'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.$questionListUrl.'">Kembali</a>'),
    ])
    @if ($isTeacher) @include('teacher.exams.partials.navigation') @else @include('modules.exams.partials.navigation') @endif
    <section class="panel module-record-panel">
        <form method="post" enctype="multipart/form-data" action="{{ $questionSaveUrl }}" class="exam-schedule-form">
            @csrf
            @if ($question) @method('PUT') @endif
            <div class="exam-form-grid">
                <label>Mata pelajaran
                    <select name="subject_id" data-question-subject required><option value="">Pilih mata pelajaran</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(old('subject_id', $question->subject_id ?? '') == $subject->id)>{{ $subject->name }}</option>@endforeach</select>
                </label>
                @if ($isTeacher)
                    <input type="hidden" name="created_by" value="{{ $teachers->first()->id }}">
                @else
                <label>Guru pembuat
                    <select name="created_by" data-question-teacher required><option value="">Pilih guru</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(old('created_by', $question->created_by ?? '') == $teacher->id)>{{ $teacher->name }}</option>@endforeach</select>
                </label>
                @endif
                <label>Paket soal (opsional)
                    <select name="question_package_id" data-question-package><option value="">Tidak masuk paket</option>@foreach ($packages as $package)<option value="{{ $package->id }}" data-subject="{{ $package->subject_id }}" data-teacher="{{ $package->teacher_profile_id }}" @selected(old('question_package_id', $question->question_package_id ?? '') == $package->id)>{{ $package->name }} · {{ $package->subject_name }}</option>@endforeach</select>
                </label>
                <label>Jenis soal
                    <select name="question_type" data-question-type required>
                        <option value="pilihan_ganda" @selected($type === 'pilihan_ganda')>Pilihan Ganda</option>
                        <option value="benar_salah" @selected($type === 'benar_salah')>Benar / Salah</option>
                        <option value="esai" @selected($type === 'esai')>Esai</option>
                    </select>
                </label>
                <label>Gambar soal (opsional)
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                </label>
                @if ($question?->image_path)
                    <div class="exam-image-current">
                        <img src="{{ asset('storage/'.$question->image_path) }}" alt="Gambar soal saat ini">
                        <label><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Hapus gambar sekarang</label>
                    </div>
                @endif
            </div>
            <label class="exam-full-field">Pertanyaan
                <textarea name="content" rows="5" required>{{ old('content', $question->content ?? '') }}</textarea>
            </label>
            <label class="exam-full-field">Deskripsi tambahan
                <textarea name="description" rows="3">{{ old('description', $question->description ?? '') }}</textarea>
            </label>

            <fieldset class="exam-selection-field" data-answer-fields>
                <legend>Pilihan jawaban</legend>
                <div class="exam-question-list">
                    @foreach (['A', 'B', 'C', 'D', 'E'] as $index => $letter)
                        @php($answer = $storedAnswers->get($index))
                        <div class="exam-option-editor" data-answer-option="{{ $letter }}">
                            <label>Pilihan {{ $letter }}
                                <input name="options[{{ $letter }}][content]" value="{{ old('options.'.$letter.'.content', $answer?->content ?? '') }}" maxlength="10000">
                            </label>
                            <label>Gambar pilihan (opsional)
                                <input type="file" name="options[{{ $letter }}][image]" accept="image/jpeg,image/png,image/webp">
                            </label>
                            @if ($answer?->image_path)
                                <div class="exam-image-current">
                                    <img src="{{ asset('storage/'.$answer->image_path) }}" alt="Gambar pilihan {{ $letter }} saat ini">
                                    <label><input type="checkbox" name="options[{{ $letter }}][remove_image]" value="1" @checked(old('options.'.$letter.'.remove_image'))> Hapus gambar ini</label>
                                </div>
                            @endif
                            <label class="exam-check-line"><input type="radio" name="correct_option" value="{{ $letter }}" @checked(old('correct_option', $correctLetter) === $letter)> Kunci jawaban</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>
            <label class="exam-full-field" data-grading-guide>Pedoman penilaian esai
                <textarea name="grading_guide" rows="4">{{ old('grading_guide', $question->grading_guide ?? '') }}</textarea>
            </label>
            <div class="exam-form-actions">
                <a class="button button-secondary" href="{{ $questionListUrl }}">Batal</a>
                <x-ui.button type="submit">{{ $question ? 'Simpan Perubahan' : 'Tambah Soal' }}</x-ui.button>
            </div>
        </form>
    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const type = document.querySelector('[data-question-type]');
            const subject = document.querySelector('[data-question-subject]');
            const teacher = document.querySelector('[data-question-teacher]');
            const packages = document.querySelector('[data-question-package]');
            function updateQuestionFields() {
                const isEssay = type.value === 'esai';
                document.querySelector('[data-answer-fields]').hidden = isEssay;
                document.querySelector('[data-grading-guide]').hidden = !isEssay;
                document.querySelectorAll('[data-answer-option]').forEach(function (option) {
                    const letter = option.dataset.answerOption;
                    const visible = type.value === 'pilihan_ganda' || (type.value === 'benar_salah' && ['A', 'B'].includes(letter));
                    option.hidden = !visible;
                    option.querySelectorAll('input').forEach(function (input) {
                        input.disabled = !visible;
                        if (input.name.indexOf('[content]') !== -1) input.required = visible;
                    });
                    if (!visible) option.querySelectorAll('input[type=radio]').forEach(function (input) { input.checked = false; });
                });
                packages.querySelectorAll('option[data-subject]').forEach(function (option) {
                    option.hidden = (subject.value && option.dataset.subject !== subject.value)
                        || (teacher && teacher.value && option.dataset.teacher !== teacher.value);
                    if (option.hidden && option.selected) packages.value = '';
                });
            }
            [type, subject, teacher].filter(Boolean).forEach(function (field) { field.addEventListener('change', updateQuestionFields); });
            updateQuestionFields();
        });
    </script>
@endsection
