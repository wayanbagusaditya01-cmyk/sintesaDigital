@extends('layouts.app')

@section('title', 'Paket Soal')

@section('content')
    @include('partials.page-header', [
        'title' => 'Paket Soal',
        'description' => 'Susun soal per mata pelajaran dan pemilik paket sebelum digunakan dalam ujian.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Bank Soal', 'url' => route('modules.records.index', ['exams', 'questions'])],
            ['label' => 'Paket Soal'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.route('modules.records.index', ['exams', 'questions']).'">Bank Soal</a>'),
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel module-record-panel">
        <form method="post" action="{{ route('modules.exams.packages.store') }}" class="exam-form-grid">
            @csrf
            <label>Nama paket
                <input name="name" maxlength="100" required value="{{ old('name') }}" placeholder="Contoh: Persamaan Linear">
            </label>
            <label>Guru pemilik
                <select name="teacher_profile_id" required>
                    <option value="">Pilih guru</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected(old('teacher_profile_id') == $teacher->id)>{{ $teacher->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Mata pelajaran
                <select name="subject_id" required>
                    <option value="">Pilih mata pelajaran</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </label>
            <x-ui.button type="submit">Buat Paket</x-ui.button>
        </form>

        <div class="exam-two-column">
            <section class="exam-list-panel">
                <div class="section-heading">
                    <div><h2>Daftar Paket</h2><p>{{ $packages->count() }} paket tersedia</p></div>
                </div>
                <form method="get" action="{{ route('modules.exams.packages') }}" class="record-toolbar">
                    <input type="search" name="cari" value="{{ $filters['cari'] ?? '' }}" placeholder="Cari nama paket...">
                    <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
                </form>
                <div data-exam-bulk>
                    <form id="delete-packages" method="post" action="{{ route('modules.exams.packages.bulk-destroy') }}" data-exam-bulk-form data-confirm="Hapus paket terpilih? Soal akan tetap tersimpan di Bank Soal.">
                        @csrf
                        <div data-exam-bulk-toolbar hidden class="exam-bulk-toolbar">
                            <span><strong data-exam-bulk-count>0</strong> paket dipilih</span>
                            <button class="button button-danger button-small" type="submit" data-exam-bulk-submit disabled>Hapus Paket Terpilih</button>
                        </div>
                    </form>
                    <div class="exam-package-list">
                        @forelse ($packages as $package)
                            <div class="exam-package-item">
                                <input type="checkbox" name="ids[]" value="{{ $package->id }}" form="delete-packages" data-exam-bulk-row aria-label="Pilih paket {{ $package->name }}">
                                <a href="{{ route('modules.exams.packages', ['paket' => $package->id, 'cari' => $filters['cari'] ?? null]) }}" @if ($selectedPackage?->id === $package->id) aria-current="true" @endif>
                                    <strong>{{ $package->name }}</strong>
                                    <small>{{ $package->subject_name }} · {{ $package->teacher_name }}</small>
                                </a>
                                <span class="record-total">{{ $package->questions_count }} soal</span>
                            </div>
                        @empty
                            <x-ui.empty-state title="Belum ada paket soal" description="Buat paket melalui formulir di atas." />
                        @endforelse
                    </div>
                </div>
            </section>

            <div class="exam-detail-column">
                @if ($selectedPackage)
                    <section class="panel exam-inner-panel">
                        <div class="section-heading">
                            <div><h2>{{ $selectedPackage->name }}</h2><p>{{ $selectedPackage->subject_name }} · {{ $selectedPackage->teacher_name }}</p></div>
                            <form method="post" action="{{ route('modules.exams.packages.destroy', $selectedPackage->id) }}" onsubmit="return confirm('Hapus paket ini? Soal tetap berada di Bank Soal.')">
                                @csrf @method('DELETE')
                                <button class="button button-danger button-small" type="submit">Hapus Paket</button>
                            </form>
                        </div>
                        <form method="post" action="{{ route('modules.exams.packages.update', $selectedPackage->id) }}" class="exam-inline-form">
                            @csrf @method('PUT')
                            <label>Nama paket <input name="name" maxlength="100" required value="{{ old('name', $selectedPackage->name) }}"></label>
                            <x-ui.button type="submit" variant="secondary">Simpan Nama</x-ui.button>
                        </form>
                        <h3>Soal dalam Paket <span class="record-total">{{ $packageQuestions->count() }}</span></h3>
                        <div class="exam-question-list">
                            @forelse ($packageQuestions as $question)
                                <article>
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($question->content), 260) }}</p>
                                    <small>{{ \Illuminate\Support\Str::headline($question->question_type) }} · {{ $question->teacher_name ?: 'Guru tidak diketahui' }}</small>
                                    <form method="post" action="{{ route('modules.exams.packages.questions.destroy', [$selectedPackage->id, $question->id]) }}" onsubmit="return confirm('Keluarkan soal ini dari paket?')">
                                        @csrf @method('DELETE')
                                        <button class="button button-secondary button-small" type="submit">Keluarkan</button>
                                    </form>
                                </article>
                            @empty
                                <p class="text-muted">Paket ini belum memiliki soal.</p>
                            @endforelse
                        </div>
                    </section>
                    <section class="panel exam-inner-panel">
                        <h2>Tambahkan Soal</h2>
                        <p class="text-muted">Pilih soal dari mata pelajaran yang sama. Soal dalam paket lain akan dipindahkan.</p>
                        <form method="post" action="{{ route('modules.exams.packages.questions.store', $selectedPackage->id) }}">
                            @csrf
                            <div class="exam-question-list">
                                @forelse ($availableQuestions as $question)
                                    <label class="exam-question-choice">
                                        <input type="checkbox" name="question_ids[]" value="{{ $question->id }}">
                                        <span><strong>{{ \Illuminate\Support\Str::limit(strip_tags($question->content), 220) }}</strong><small>{{ \Illuminate\Support\Str::headline($question->question_type) }} · {{ $question->teacher_name }}{{ $question->question_package_id ? ' · dari paket lain' : '' }}</small></span>
                                    </label>
                                @empty
                                    <p class="text-muted">Tidak ada soal lain untuk mata pelajaran ini.</p>
                                @endforelse
                            </div>
                            <x-ui.button type="submit">Tambahkan Soal Terpilih</x-ui.button>
                        </form>
                    </section>
                @else
                    <section class="panel exam-inner-panel"><x-ui.empty-state title="Pilih Paket Soal" description="Pilih paket dari daftar untuk mengelola nama dan soal." /></section>
                @endif
            </div>
        </div>
    </section>
    @include('modules.exams.partials.bulk-select')
@endsection
