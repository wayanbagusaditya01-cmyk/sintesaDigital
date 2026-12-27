@extends('layouts.app')
@section('title', 'Paket Soal Saya')
@section('content')
    @include('partials.page-header', [
        'title' => 'Paket Soal Saya',
        'description' => 'Kelompokkan soal milik Anda berdasarkan mata pelajaran.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian', 'url' => route('teacher.exams.dashboard')], ['label' => 'Paket soal']],
    ])
    @include('teacher.exams.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    @if ($errors->any()) <x-ui.alert type="error">{{ $errors->first() }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>Buat paket</h2><p>Paket hanya dapat memuat soal dari mata pelajaran yang sama.</p></div></div>
        <form method="post" action="{{ route('teacher.exams.packages.store') }}" class="filter-bar">
            @csrf<input type="hidden" name="teacher_profile_id" value="{{ $teachers->first()->id ?? '' }}">
            <label>Nama paket<input name="name" maxlength="100" required></label>
            <label>Mata pelajaran<select name="subject_id" required><option value="">Pilih mata pelajaran</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select></label>
            <button class="button" type="submit">Buat paket</button>
        </form>
    </section>
    <section class="panel module-record-panel mt-4">
        <form method="get" class="filter-bar">
            <label>Cari paket<input name="cari" value="{{ $filters['cari'] ?? '' }}"></label>
            <label>Pilih paket<select name="paket"><option value="">Pilih paket untuk mengelola</option>@foreach ($packages as $package)<option value="{{ $package->id }}" @selected(($filters['paket'] ?? '') == $package->id)>{{ $package->name }} · {{ $package->subject_name }} ({{ $package->questions_count }})</option>@endforeach</select></label>
            <button class="button button-secondary" type="submit">Tampilkan</button>
        </form>
        @if ($selectedPackage)
            <div class="section-heading mt-4"><div><h2>{{ $selectedPackage->name }}</h2><p>{{ $selectedPackage->subject_name }} · {{ $selectedPackage->questions_count }} soal</p></div>
                <form method="post" action="{{ route('teacher.exams.packages.destroy', $selectedPackage->id) }}" onsubmit="return confirm('Hapus paket? Soal akan tetap tersimpan di bank soal.')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Hapus paket</button></form>
            </div>
            <form method="post" action="{{ route('teacher.exams.packages.update', $selectedPackage->id) }}" class="filter-bar">@csrf @method('PUT')
                <label>Ubah nama paket<input name="name" value="{{ $selectedPackage->name }}" maxlength="100" required></label><button class="button button-secondary" type="submit">Simpan nama</button>
            </form>
            <h3>Soal dalam paket</h3>
            @forelse ($packageQuestions as $question)
                <div class="exam-question-row"><span>{{ \Illuminate\Support\Str::limit(strip_tags($question->content), 180) }}</span>
                    <form method="post" action="{{ route('teacher.exams.packages.questions.destroy', [$selectedPackage->id, $question->id]) }}">@csrf @method('DELETE')<button class="button button-small button-secondary" type="submit">Keluarkan</button></form>
                </div>
            @empty <p>Belum ada soal dalam paket.</p> @endforelse
            <h3 class="mt-4">Tambahkan soal dari bank Anda</h3>
            @if ($availableQuestions->isEmpty()) <p>Tidak ada soal lain yang cocok untuk paket ini.</p>
            @else
                <form method="post" action="{{ route('teacher.exams.packages.questions.store', $selectedPackage->id) }}">@csrf
                    <div class="exam-question-list">
                        @foreach ($availableQuestions as $question)
                            <label class="exam-check-line"><input type="checkbox" name="question_ids[]" value="{{ $question->id }}"> {{ \Illuminate\Support\Str::limit(strip_tags($question->content), 160) }}</label>
                        @endforeach
                    </div>
                    <button class="button mt-3" type="submit">Tambahkan pilihan</button>
                </form>
            @endif
        @endif
        @if ($packages->isEmpty()) <x-ui.empty-state title="Belum ada paket soal" description="Buat paket untuk mengelompokkan soal yang sudah Anda siapkan." /> @endif
    </section>
@endsection
