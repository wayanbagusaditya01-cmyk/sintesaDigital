@extends('layouts.app')

@section('title', $schedule ? 'Ubah Jadwal Ujian' : 'Buat Jadwal Ujian')

@section('content')
    @php
        $scheduleListUrl = $isTeacher ? route('teacher.exams.schedules') : route('modules.exams.schedules');
        $scheduleSaveUrl = $isTeacher
            ? ($schedule ? route('teacher.exams.schedules.update', $schedule->id) : route('teacher.exams.schedules.store'))
            : ($schedule ? route('modules.exams.schedules.update', $schedule->id) : route('modules.exams.schedules.store'));
    @endphp
    @include('partials.page-header', [
        'title' => $schedule ? 'Ubah Jadwal Ujian' : 'Buat Jadwal Ujian',
        'description' => 'Atur asesmen, waktu, kelas peserta, serta daftar soal dan bobot nilainya.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ...($isTeacher ? [] : [['label' => 'Ruang kerja', 'url' => route('modules.index')], ['label' => 'Ujian', 'url' => route('modules.show', 'exams')]]),
            ['label' => 'Kelola Ujian', 'url' => $scheduleListUrl],
            ['label' => $schedule ? 'Ubah Jadwal' : 'Buat Jadwal'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.$scheduleListUrl.'">Kembali</a>'),
    ])
    @if ($isTeacher) @include('teacher.exams.partials.navigation') @else @include('modules.exams.partials.navigation') @endif
    <section class="panel module-record-panel">
        <form method="post" action="{{ $scheduleSaveUrl }}" class="exam-schedule-form">
            @csrf
            @if ($schedule) @method('PUT') @endif
            <div class="exam-form-grid">
                <label data-regular-only>Nama ujian <input name="title" maxlength="150" required value="{{ old('title', $schedule->title ?? '') }}"></label>
                <label data-regular-only>Jenis ujian
                    <select name="exam_type" required>
                        <option value="">Pilih jenis ujian</option>
                        @foreach (['SAS', 'STS', 'Ujian Harian'] as $examType)
                            <option value="{{ $examType }}" @selected(old('exam_type', $schedule->exam_type ?? '') === $examType)>{{ $examType === 'Ujian Harian' ? 'Asesmen Harian' : $examType }}</option>
                        @endforeach
                        @if ($schedule && ! in_array($schedule->exam_type, ['SAS', 'STS', 'Ujian Harian'], true))
                            <option value="{{ $schedule->exam_type }}" selected>{{ $schedule->exam_type }}</option>
                        @endif
                    </select>
                </label>
                @if ($isTeacher)
                    <input type="hidden" name="created_by" value="{{ $teachers->first()->id }}">
                @else
                <label data-regular-only>Guru penanggung jawab
                    <select name="created_by" required><option value="">Pilih guru</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(old('created_by', $schedule->created_by ?? '') == $teacher->id)>{{ $teacher->name }}</option>@endforeach</select>
                </label>
                @endif
                <label data-regular-only>Mata pelajaran
                    <select name="subject_id" data-schedule-subject required><option value="">Pilih mata pelajaran</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(old('subject_id', $schedule->subject_id ?? '') == $subject->id)>{{ $subject->name }}</option>@endforeach</select>
                </label>
                <label data-regular-only>Tahun ajaran
                    <select name="academic_year_id" data-schedule-year required><option value="">Pilih tahun ajaran</option>@foreach ($years as $year)<option value="{{ $year->id }}" @selected(old('academic_year_id', $schedule->academic_year_id ?? '') == $year->id)>{{ $year->name }}{{ $year->status === 'active' ? ' (Aktif)' : '' }}</option>@endforeach</select>
                </label>
                <label data-regular-only>Semester
                    <select name="semester_id"><option value="">Pilih semester (opsional)</option>@foreach ($semesters as $semester)<option value="{{ $semester->id }}" data-year="{{ $semester->academic_year_id }}" @selected(old('semester_id', $schedule->semester_id ?? '') == $semester->id)>{{ $semester->name }}</option>@endforeach</select>
                </label>
                <label>Jenis pelaksanaan
                    <select name="delivery_type" data-delivery-type required><option value="reguler" @selected(old('delivery_type', $schedule->delivery_type ?? 'reguler') === 'reguler')>Reguler</option><option value="susulan" @selected(old('delivery_type', $schedule->delivery_type ?? '') === 'susulan')>Susulan</option></select>
                </label>
                <label data-parent-field>Ujian induk
                    <select name="makeup_of_schedule_id"><option value="">Pilih ujian reguler</option>@foreach ($parentSchedules as $parent)<option value="{{ $parent->id }}" @selected(old('makeup_of_schedule_id', $schedule->makeup_of_schedule_id ?? '') == $parent->id)>{{ $parent->title }}</option>@endforeach</select>
                </label>
                <label data-regular-only>Paket soal (opsional)
                    <select name="question_package_id" data-schedule-package><option value="">Pilih soal dari seluruh Bank Soal</option>@foreach ($questionPackages as $package)<option value="{{ $package->id }}" data-subject="{{ $package->subject_id }}" @selected(old('question_package_id', $schedule->question_package_id ?? '') == $package->id)>{{ $package->name }} · {{ $package->subject_name }}</option>@endforeach</select>
                </label>
                <label>Mulai <input type="datetime-local" name="starts_at" required value="{{ old('starts_at', $schedule ? \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('Y-m-d\TH:i') : '') }}"></label>
                <label>Selesai <input type="datetime-local" name="ends_at" required value="{{ old('ends_at', $schedule ? \Illuminate\Support\Carbon::parse($schedule->ends_at)->format('Y-m-d\TH:i') : '') }}"></label>
                <label data-regular-only>Toleransi keterlambatan (menit) <input type="number" name="late_tolerance_minutes" min="0" max="65535" value="{{ old('late_tolerance_minutes', $schedule->late_tolerance_minutes ?? 0) }}"></label>
            </div>
            <label class="exam-full-field" data-regular-only>Keterangan<textarea name="description" rows="3">{{ old('description', $schedule->description ?? '') }}</textarea></label>
            <div class="exam-full-field rounded-lg bg-blue-50 p-4 text-sm text-blue-900" data-makeup-instructions hidden>
                Ujian susulan menggunakan informasi, kelas, paket, dan daftar soal ujian induk. Pilih hanya jadwal dan peserta susulan.
            </div>
            <fieldset class="exam-selection-field" data-regular-only>
                <legend>Kelas peserta (tahun ajaran harus sama)</legend>
                <div class="exam-option-grid">@foreach ($classes as $class)<label data-class-option data-year="{{ $class->academic_year_id }}"><input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, old('class_ids', $selectedClasses), false))><span>{{ $class->name }}</span></label>@endforeach</div>
            </fieldset>
            <fieldset class="exam-selection-field" data-makeup-candidates hidden>
                <legend>Peserta ujian susulan</legend>
                <p class="text-muted">Pilih siswa aktif dari kelas ujian induk.</p>
                <div class="exam-option-grid">
                    @foreach ($candidateEnrollments as $candidate)
                        <label data-candidate-option data-parent="{{ $candidate->parent_schedule_id }}">
                            <input type="checkbox" name="candidate_enrollment_ids[]" value="{{ $candidate->enrollment_id }}" @checked(in_array($candidate->enrollment_id, old('candidate_enrollment_ids', $selectedCandidates), false))>
                            <span>{{ $candidate->student_name }}<small>{{ $candidate->student_number }} · {{ $candidate->class_name }}</small></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset class="exam-selection-field" data-regular-only>
                <legend>Soal dan bobot nilai</legend>
                <div class="mb-3 grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,0.6fr)_auto]">
                    <label class="text-sm">Paket soal
                        <select name="package_mode" data-schedule-package-mode>
                            <option value="seluruh" @selected(old('package_mode', 'seluruh') === 'seluruh')>Gunakan seluruh isi paket</option>
                            <option value="sebagian" @selected(old('package_mode') === 'sebagian')>Pilih sebagian soal</option>
                        </select>
                    </label>
                    <div class="flex items-end">
                        <button type="button" class="button button-secondary" data-add-package-questions>Tambahkan semua soal paket</button>
                    </div>
                    <div class="flex items-end">
                        <button type="button" class="button button-secondary" data-auto-question-weights>Bobot otomatis</button>
                    </div>
                </div>
                <label class="mb-3 flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" data-only-package>
                    Batasi daftar soal ke paket terpilih
                </label>
                <div class="mb-2 flex flex-wrap justify-between gap-2 text-sm font-semibold">
                    <span>Soal dipilih: <span data-selected-question-count>0</span> (maksimal 100)</span>
                    <span>Total bobot: <span data-selected-question-weight>0</span>/100</span>
                </div>
                <div class="exam-question-list">
                    @foreach ($questions as $question)
                        @php($selected = old('question_ids', array_map('intval', $selectedQuestions->keys()->all())))
                        @php($item = $selectedQuestions->get($question->id))
                        <label class="exam-schedule-question" data-question-option data-subject="{{ $question->subject_id }}" data-package="{{ $question->question_package_id ?? '' }}">
                            <input type="checkbox" name="question_ids[]" value="{{ $question->id }}" @checked(in_array($question->id, $selected, false))>
                            <span>{{ \Illuminate\Support\Str::limit(strip_tags($question->content), 200) }}<small>{{ $question->subject_name }} · {{ \Illuminate\Support\Str::headline($question->question_type) }}</small></span>
                            <span class="exam-weight-input">Bobot <input name="weights[{{ $question->id }}]" type="number" min="1" max="100" step="0.01" value="{{ old('weights.'.$question->id, $item->score_weight ?? 1) }}"></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="exam-check-line" data-regular-only><input type="checkbox" name="show_scores" value="1" @checked(old('show_scores', $schedule->show_scores ?? false))> Tampilkan nilai setelah ujian selesai</label>
            <div class="exam-form-actions"><a class="button button-secondary" href="{{ $scheduleListUrl }}">Batal</a><x-ui.button type="submit">{{ $schedule ? 'Simpan Perubahan' : 'Buat Jadwal' }}</x-ui.button></div>
        </form>
    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const subject = document.querySelector('[data-schedule-subject]');
            const year = document.querySelector('[data-schedule-year]');
            const packageSelect = document.querySelector('[data-schedule-package]');
            const delivery = document.querySelector('[data-delivery-type]');
            const parentSelect = document.querySelector('[data-parent-field] select');
            const packageMode = document.querySelector('[data-schedule-package-mode]');
            const onlyPackage = document.querySelector('[data-only-package]');
            const questionOptions = Array.from(document.querySelectorAll('[data-question-option]'));
            function selectedQuestionInputs() {
                return questionOptions.filter(function (option) {
                    return option.querySelector('input[type=checkbox]').checked;
                });
            }
            function updateQuestionSummary() {
                const selected = selectedQuestionInputs();
                const total = selected.reduce(function (sum, option) {
                    return sum + (Number(option.querySelector('.exam-weight-input input').value) || 0);
                }, 0);
                document.querySelector('[data-selected-question-count]').textContent = selected.length;
                document.querySelector('[data-selected-question-weight]').textContent = Number(total.toFixed(2));
            }
            function updateFields() {
                const makeup = delivery.value === 'susulan';
                document.querySelectorAll('[data-regular-only]').forEach(function (field) {
                    field.hidden = makeup;
                    field.querySelectorAll('input, select, textarea').forEach(function (input) { input.disabled = makeup; });
                });
                document.querySelector('[data-makeup-instructions]').hidden = !makeup;
                document.querySelectorAll('[data-class-option]').forEach(function (option) {
                    option.hidden = Boolean(year.value) && option.dataset.year !== year.value;
                    if (option.hidden) option.querySelector('input').checked = false;
                });
                document.querySelectorAll('[data-subject]').forEach(function (option) {
                    const subjectMatches = !subject.value || option.dataset.subject === subject.value;
                    const packageMatches = !onlyPackage.checked || !packageSelect.value || !option.matches('[data-question-option]') || option.dataset.package === packageSelect.value;
                    option.hidden = !subjectMatches || !packageMatches;
                    if (!subjectMatches && option.matches('[data-question-option]')) option.querySelector('input[type=checkbox]').checked = false;
                });
                packageSelect.querySelectorAll('option[data-subject]').forEach(function (option) {
                    option.hidden = Boolean(subject.value) && option.dataset.subject !== subject.value;
                    if (option.hidden && option.selected) packageSelect.value = '';
                });
                const parentField = document.querySelector('[data-parent-field]');
                parentField.hidden = !makeup;
                document.querySelector('[data-makeup-candidates]').hidden = !makeup;
                document.querySelectorAll('[data-candidate-option]').forEach(function (option) {
                    option.hidden = !parentSelect.value || option.dataset.parent !== parentSelect.value;
                });
                updateQuestionSummary();
            }
            document.querySelector('[data-add-package-questions]').addEventListener('click', function () {
                if (!packageSelect.value) {
                    packageSelect.focus();
                    return;
                }
                questionOptions.forEach(function (option) {
                    if (option.dataset.subject === subject.value && option.dataset.package === packageSelect.value) {
                        option.querySelector('input[type=checkbox]').checked = true;
                    }
                });
                updateFields();
            });
            document.querySelector('[data-auto-question-weights]').addEventListener('click', function () {
                const selected = selectedQuestionInputs();
                if (!selected.length) return;
                const base = Math.floor((100 / selected.length) * 100) / 100;
                selected.forEach(function (option, index) {
                    option.querySelector('.exam-weight-input input').value = index === selected.length - 1
                        ? (100 - base * (selected.length - 1)).toFixed(2)
                        : base.toFixed(2);
                });
                updateQuestionSummary();
            });
            [subject, year, packageSelect, delivery, parentSelect, onlyPackage].forEach(function (field) { field.addEventListener('change', updateFields); });
            questionOptions.forEach(function (option) {
                option.querySelectorAll('input').forEach(function (input) { input.addEventListener('input', updateQuestionSummary); });
                option.querySelector('input[type=checkbox]').addEventListener('change', updateQuestionSummary);
            });
            updateFields();
        });
    </script>
@endsection
