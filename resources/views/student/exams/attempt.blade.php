@extends('layouts.app')

@section('title', 'Mengerjakan Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => $attempt->title,
        'description' => 'Jawaban tersimpan otomatis. Jangan tinggalkan halaman ujian selama pengerjaan.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ujian Saya', 'url' => route('student.exams.index')],
            ['label' => 'Mengerjakan'],
        ],
    ])

    <div class="student-exam-status panel" data-exam-status
         data-status-url="{{ route('student.exams.status', $attempt->id) }}"
         data-focus-url="{{ route('student.exams.focus', $attempt->id) }}"
         data-submit-url="{{ route('student.exams.submit', $attempt->id) }}"
         data-access-url="{{ route('student.exams.access') }}"
         data-seconds="{{ $secondsRemaining }}">
        <span><strong>Sisa waktu</strong><b data-exam-timer>--:--</b></span>
        <span><strong>Progres jawaban</strong><b data-exam-progress>0 / {{ $questions->count() }}</b></span>
        <span data-save-status role="status">Jawaban tersimpan otomatis</span>
        <button type="button" class="button button-danger" data-submit-exam>Kirim ujian</button>
    </div>

    <section class="student-exam-workspace">
        <nav class="student-exam-question-nav panel" aria-label="Navigasi soal">
            <strong>Daftar soal</strong>
            <div>
                @foreach ($questions as $question)
                    <button type="button" data-go-question="{{ $question->id }}" class="{{ $question->marked ? 'is-marked' : '' }}">
                        {{ $question->question_number }}
                    </button>
                @endforeach
            </div>
            <small><span class="student-exam-mark-legend"></span> Ditandai untuk ditinjau</small>
        </nav>

        <div class="student-exam-question-list">
            @foreach ($questions as $question)
                <article class="panel student-exam-question" data-question-panel="{{ $question->id }}" data-type="{{ $question->question_type_snapshot }}">
                    <div class="student-exam-question-heading">
                        <div><span class="domain-dashboard-eyebrow">SOAL {{ $question->question_number }} · {{ \Illuminate\Support\Str::headline($question->question_type_snapshot) }}</span><h2>{{ $attempt->title }}</h2></div>
                        <button type="button" class="button button-secondary button-small" data-mark-question="{{ $question->id }}" data-mark-url="{{ route('student.exams.mark', [$attempt->id, $question->id]) }}" data-marked="{{ $question->marked ? '1' : '0' }}">
                            {{ $question->marked ? 'Hapus tanda ragu' : 'Tandai ragu' }}
                        </button>
                    </div>
                    <div class="student-exam-question-content">{!! nl2br(e($question->content_snapshot)) !!}</div>
                    @if ($question->image_url)
                        <img class="student-exam-question-image" src="{{ $question->image_url }}" alt="Ilustrasi soal {{ $question->question_number }}">
                    @endif

                    @if ($question->question_type_snapshot === 'esai')
                        <label class="form-field student-exam-essay">
                            <span>Jawaban</span>
                            <textarea data-answer="{{ $question->id }}" data-answer-url="{{ route('student.exams.answers', [$attempt->id, $question->id]) }}" rows="7" maxlength="50000" placeholder="Tuliskan jawaban Anda...">{{ $question->answer->text_answer ?? '' }}</textarea>
                        </label>
                    @else
                        <fieldset class="student-exam-options">
                            <legend>Pilih satu jawaban</legend>
                            @foreach ($question->options as $option)
                                <label>
                                    <input type="radio" name="answer-{{ $question->id }}" data-answer="{{ $question->id }}" data-answer-url="{{ route('student.exams.answers', [$attempt->id, $question->id]) }}" value="{{ $option->id }}" @checked(($question->answer->selected_option_id ?? null) == $option->id)>
                                    <span>{{ $option->content_snapshot }}</span>
                                    @if ($option->image_url)<img src="{{ $option->image_url }}" alt="Gambar pilihan jawaban">@endif
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                    <div class="student-exam-question-actions">
                        <button class="button button-secondary button-small" type="button" data-previous-question="{{ $question->id }}">Soal sebelumnya</button>
                        <button class="button button-secondary button-small" type="button" data-next-question="{{ $question->id }}">Soal berikutnya</button>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const workspace = document.querySelector('[data-exam-status]');
            if (!workspace) return;
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const panels = Array.from(document.querySelectorAll('[data-question-panel]'));
            const timer = workspace.querySelector('[data-exam-timer]');
            const saveStatus = workspace.querySelector('[data-save-status]');
            let seconds = Number(workspace.dataset.seconds);
            let activeIndex = 0;
            let submitLock = false;
            const endpoint = function (url, method, body) {
                return fetch(url, {
                    method: method,
                    headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'},
                    body: body === undefined ? undefined : JSON.stringify(body)
                }).then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok) throw Object.assign(new Error(data.message || 'Terjadi kesalahan.'), {data: data, status: response.status});
                        return data;
                    });
                });
            };
            const showQuestion = function (index) {
                activeIndex = (index + panels.length) % panels.length;
                panels.forEach(function (panel, position) { panel.hidden = position !== activeIndex; });
            };
            const answeredCount = function () {
                return new Set(Array.from(document.querySelectorAll('[data-answer]')).filter(function (input) {
                    return input.type === 'radio' ? input.checked : input.value.trim() !== '';
                }).map(function (input) { return input.dataset.answer; })).size;
            };
            const refreshProgress = function () {
                workspace.querySelector('[data-exam-progress]').textContent = answeredCount() + ' / ' + panels.length;
            };
            const saveAnswer = function (input) {
                const panel = input.closest('[data-question-panel]');
                const payload = panel.dataset.type === 'esai'
                    ? {text_answer: input.value, selected_option_id: null}
                    : {selected_option_id: input.value, text_answer: null};
                const url = input.dataset.answerUrl;
                saveStatus.textContent = 'Menyimpan jawaban...';
                return endpoint(url, 'PUT', payload).then(function () {
                    saveStatus.textContent = 'Jawaban tersimpan';
                    refreshProgress();
                }).catch(function (error) {
                    saveStatus.textContent = error.message;
                });
            };
            const submitExam = function (confirmed) {
                if (submitLock || (confirmed && !window.confirm('Kirim jawaban ujian sekarang? Jawaban tidak dapat diubah setelah dikirim.'))) return;
                submitLock = true;
                endpoint(workspace.dataset.submitUrl, 'POST', {}).then(function (data) {
                    window.location.href = data.redirect;
                }).catch(function (error) {
                    submitLock = false;
                    saveStatus.textContent = error.message;
                });
            };
            showQuestion(0);
            refreshProgress();
            document.querySelectorAll('[data-answer]').forEach(function (input) {
                let debounce;
                input.addEventListener(input.type === 'radio' ? 'change' : 'input', function () {
                    window.clearTimeout(debounce);
                    debounce = window.setTimeout(function () { saveAnswer(input); }, input.type === 'radio' ? 0 : 500);
                });
            });
            document.querySelectorAll('[data-go-question]').forEach(function (button, index) {
                button.addEventListener('click', function () { showQuestion(index); });
            });
            document.querySelectorAll('[data-mark-question]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const marked = button.dataset.marked !== '1';
                    endpoint(button.dataset.markUrl, 'PUT', {marked: marked}).then(function (data) {
                        button.dataset.marked = data.marked ? '1' : '0';
                        button.textContent = data.marked ? 'Hapus tanda ragu' : 'Tandai ragu';
                        document.querySelector('[data-go-question="' + button.dataset.markQuestion + '"]').classList.toggle('is-marked', data.marked);
                    }).catch(function (error) {
                        saveStatus.textContent = error.message;
                    });
                });
            });
            document.querySelectorAll('[data-previous-question]').forEach(function (button) {
                button.addEventListener('click', function () { showQuestion(activeIndex - 1); });
            });
            document.querySelectorAll('[data-next-question]').forEach(function (button) {
                button.addEventListener('click', function () { showQuestion(activeIndex + 1); });
            });
            workspace.querySelector('[data-submit-exam]').addEventListener('click', function () { submitExam(true); });
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) return;
                endpoint(workspace.dataset.focusUrl, 'POST', {}).catch(function (error) {
                    saveStatus.textContent = error.message;
                    if (error.status === 423) window.location.href = workspace.dataset.accessUrl;
                });
            });
            window.setInterval(function () {
                seconds = Math.max(0, seconds - 1);
                timer.textContent = Math.floor(seconds / 60).toString().padStart(2, '0') + ':' + (seconds % 60).toString().padStart(2, '0');
                if (seconds === 0) submitExam(false);
            }, 1000);
            window.setInterval(function () {
                endpoint(workspace.dataset.statusUrl, 'GET').then(function (data) {
                    if (data.status === 'blocked') window.location.href = workspace.dataset.accessUrl;
                    if (data.status === 'submitted') window.location.reload();
                }).catch(function (error) {
                    saveStatus.textContent = 'Status ujian tidak dapat diperbarui: ' + error.message;
                });
            }, 10000);
        });
    </script>
@endsection
