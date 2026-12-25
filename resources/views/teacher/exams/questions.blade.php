@extends('layouts.app')
@section('title', 'Bank Soal Saya')
@section('content')
    @include('partials.page-header', [
        'title' => 'Bank Soal Saya',
        'description' => 'Soal yang Anda buat untuk mata pelajaran yang diampu.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian', 'url' => route('teacher.exams.dashboard')], ['label' => 'Bank soal']],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button" href="'.route('teacher.exams.questions.create').'">Tambah soal</a>'),
    ])
    @include('teacher.exams.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <details class="exam-import-panel">
            <summary>Impor soal dari templat</summary>
            <div class="exam-import-content">
                <p>Gunakan templat untuk menambah maksimal 500 soal sekaligus.</p>
                <a class="button button-secondary" href="{{ route('teacher.exams.questions.template') }}">Unduh templat</a>
                <form method="post" enctype="multipart/form-data" action="{{ route('teacher.exams.questions.import') }}" class="filter-bar mt-3">
                    @csrf
                    <label>Mata pelajaran<select name="subject_id" required><option value="">Pilih mata pelajaran</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select></label>
                    <label>Nama paket (opsional)<input name="package_name" maxlength="100"></label>
                    <label>File soal<input type="file" name="import_file" accept=".xlsx,.xls,.csv" required></label>
                    <button class="button" type="submit">Impor soal</button>
                </form>
            </div>
        </details>
        <form method="get" class="filter-bar">
            <label>Cari pertanyaan<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Kata kunci"></label>
            <label>Mata pelajaran<select name="subject_id"><option value="">Semua</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(($filters['subject_id'] ?? '') == $subject->id)>{{ $subject->name }}</option>@endforeach</select></label>
            <label>Jenis soal<select name="question_type"><option value="">Semua</option>@foreach (['pilihan_ganda' => 'Pilihan ganda', 'benar_salah' => 'Benar / Salah', 'esai' => 'Esai'] as $value => $label)<option value="{{ $value }}" @selected(($filters['question_type'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            <button class="button button-secondary" type="submit">Filter</button>
        </form>
        @if ($questions->isEmpty())
            <x-ui.empty-state title="Belum ada soal" description="Tambahkan soal ke bank soal Anda." />
        @else
            <form method="post" action="{{ route('teacher.exams.questions.bulk-destroy') }}" onsubmit="return confirm('Hapus soal yang dipilih? Soal yang sudah dipakai tidak akan dihapus.')">@csrf
            <div class="table-wrap"><table class="data-table"><thead><tr><th><input type="checkbox" aria-label="Pilih semua soal" onclick="document.querySelectorAll('[data-question-bulk]').forEach((box) => box.checked = this.checked)"></th><th>Pertanyaan</th><th>Mata pelajaran</th><th>Paket</th><th>Jenis</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($questions as $question)
                    <tr><td><input data-question-bulk type="checkbox" name="ids[]" value="{{ $question->id }}" aria-label="Pilih soal {{ $question->id }}"></td><td>{{ \Illuminate\Support\Str::limit(strip_tags($question->content), 100) }}</td><td>{{ $question->subject_name }}</td><td>{{ $question->question_package_id ? ($question->package_name ?? 'Dalam paket') : '—' }}</td><td>{{ str_replace('_', ' ', $question->question_type) }}</td><td><a class="button button-small button-secondary" href="{{ route('teacher.exams.questions.edit', $question->id) }}">Ubah</a><button class="button button-small button-danger" type="submit" form="delete-question-{{ $question->id }}">Hapus</button></td></tr>
                @endforeach
            </tbody></table></div>
            <button class="button button-danger mt-3" type="submit">Hapus pilihan</button>
            </form>
            @foreach ($questions as $question)
                <form id="delete-question-{{ $question->id }}" method="post" action="{{ route('teacher.exams.questions.destroy', $question->id) }}" hidden>@csrf @method('DELETE')</form>
            @endforeach
            {{ $questions->links() }}
        @endif
    </section>
@endsection
