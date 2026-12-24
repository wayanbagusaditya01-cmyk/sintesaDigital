@extends('layouts.app')

@section('title', 'Bank Soal')

@section('content')
    @include('partials.page-header', [
        'title' => 'Soal dan Jawaban',
        'description' => 'Kelola soal dari seluruh guru yang tersimpan di bank soal.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Bank Soal'],
        ],
        'actions' => new \Illuminate\Support\HtmlString(
            '<a class="button button-secondary" href="'.$packageUrl.'">Paket Soal</a>'.
            '<a class="button" href="'.$createUrl.'">Tambah Soal</a>'
        ),
    ])

    @include('modules.exams.partials.navigation')

    <section class="panel exam-question-statistics" aria-label="Ringkasan bank soal">
        <x-ui.stat-card label="Jumlah Soal" :value="$stats['total']" note="Semua soal di bank" icon="▤" />
        <x-ui.stat-card label="Pilihan Ganda" :value="$stats['multiple_choice']" note="Soal pilihan ganda" icon="☷" />
        <x-ui.stat-card label="Esai" :value="$stats['essay']" note="Soal uraian" icon="✎" />
        <x-ui.stat-card label="Benar/Salah" :value="$stats['true_false']" note="Soal benar atau salah" icon="✓" />
    </section>

    <details class="exam-collapsible">
        <summary>Impor soal dari Excel <a href="{{ route('modules.exams.questions.template') }}" class="button button-secondary button-small" onclick="event.stopPropagation()">Unduh Template</a></summary>
        <form method="post" enctype="multipart/form-data" action="{{ route('modules.exams.questions.import') }}" class="exam-form-grid">
            @csrf
            <label>Mata pelajaran
                <select name="subject_id" required><option value="">Pilih mata pelajaran</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
            </label>
            <label>Guru pembuat
                <select name="created_by" required><option value="">Pilih guru</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select>
            </label>
            <label>Nama paket (opsional)<input name="package_name" maxlength="100" placeholder="Simpan dalam Paket Soal"></label>
            <label>File (.xlsx, .xls, .csv)<input type="file" name="import_file" accept=".xlsx,.xls,.csv" required></label>
            <x-ui.button type="submit">Impor Soal</x-ui.button>
        </form>
        <p class="exam-import-note">Maksimal 500 soal per file. Format dan contoh kolom tersedia pada template. Gambar tertanam hanya didukung pada file .xlsx.</p>
    </details>

    <section class="panel exam-question-panel">
        <div class="section-heading">
            <div>
                <h2>Daftar Bank Soal</h2>
                <p>Soal yang tersedia untuk digunakan dalam ujian.</p>
            </div>
            <span class="record-total">{{ number_format($questions->total(), 0, ',', '.') }} soal</span>
        </div>

        <div data-exam-bulk>
        <form method="post" action="{{ route('modules.exams.questions.bulk-destroy') }}" id="delete-questions" data-exam-bulk-form data-confirm="Hapus soal yang dipilih? Soal yang sudah digunakan dalam ujian akan tetap terlindungi.">
            @csrf
            <div data-exam-bulk-toolbar hidden class="exam-bulk-toolbar">
                <span><strong data-exam-bulk-count>0</strong> soal dipilih</span>
                <button class="button button-danger button-small" type="submit" data-exam-bulk-submit disabled>Hapus Soal Terpilih</button>
            </div>
        </form>

        <form method="get" action="{{ $indexUrl }}" class="exam-question-filter">
            <label class="sr-only" for="question-search">Cari soal</label>
            <input id="question-search" type="search" name="cari" value="{{ $filters['cari'] ?? '' }}" placeholder="Cari soal...">

            <div class="exam-question-filter-controls">
                <label class="sr-only" for="question-subject">Mata pelajaran</label>
                <select id="question-subject" name="id_bidang">
                    <option value="">Semua mata pelajaran</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string) ($filters['id_bidang'] ?? '') === (string) $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>

                <label class="sr-only" for="question-teacher">Guru pembuat</label>
                <select id="question-teacher" name="id_pembuat">
                    <option value="">Semua guru pembuat</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((string) ($filters['id_pembuat'] ?? '') === (string) $teacher->id)>{{ $teacher->name }}</option>
                    @endforeach
                </select>

                <label class="sr-only" for="question-type">Jenis soal</label>
                <select id="question-type" name="tipe_soal">
                    <option value="">Semua jenis soal</option>
                    <option value="pilihan_ganda" @selected(($filters['tipe_soal'] ?? '') === 'pilihan_ganda')>Pilihan Ganda</option>
                    <option value="esai" @selected(($filters['tipe_soal'] ?? '') === 'esai')>Esai</option>
                    <option value="benar_salah" @selected(($filters['tipe_soal'] ?? '') === 'benar_salah')>Benar/Salah</option>
                </select>

                <label class="sr-only" for="question-per-page">Jumlah soal per halaman</label>
                <select id="question-per-page" name="per_page">
                    @foreach ([10, 25, 50, 100] as $limit)
                        <option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }} soal</option>
                    @endforeach
                </select>
            </div>

            <div class="exam-question-filter-actions">
                <a class="button button-secondary" href="{{ $indexUrl }}">Hapus filter</a>
                <x-ui.button type="submit">Cari</x-ui.button>
            </div>
        </form>

        @if ($questions->isNotEmpty())
            <div class="table-wrap">
                <table class="data-table exam-data-table exam-questions-table">
                    <thead>
                        <tr>
                            <th scope="col"><input type="checkbox" data-exam-bulk-all aria-label="Pilih semua soal pada halaman ini"></th>
                            <th scope="col">No</th>
                            <th scope="col">Pertanyaan</th>
                            <th scope="col">Mata Pelajaran</th>
                            <th scope="col">Guru Pembuat</th>
                            <th scope="col">Jenis</th>
                            <th scope="col"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($questions as $question)
                            @php($typeLabel = match ($question->question_type) {
                                'pilihan_ganda', 'multiple_choice' => 'Pilihan Ganda',
                                'esai', 'essay' => 'Esai',
                                'benar_salah', 'true_false' => 'Benar/Salah',
                                default => \Illuminate\Support\Str::headline($question->question_type),
                            })
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $question->id }}" form="delete-questions" data-exam-bulk-row aria-label="Pilih soal {{ $questions->firstItem() + $loop->index }}"></td>
                                <td>{{ $questions->firstItem() + $loop->index }}</td>
                                <td class="exam-question-content">{{ $question->content }}</td>
                                <td>{{ $question->subject_name }}</td>
                                <td>{{ $question->teacher_name !== '' ? $question->teacher_name : 'Guru tidak diketahui' }}</td>
                                <td><x-ui.status-badge status="active">{{ $typeLabel }}</x-ui.status-badge></td>
                                <td class="table-actions">
                                    <a class="button button-tertiary button-small" href="{{ route('modules.exams.questions.show', $question->id) }}">Lihat</a>
                                    <a class="button button-secondary button-small" href="{{ route('modules.exams.questions.edit', $question->id) }}">Ubah</a>
                                    <form method="post" action="{{ route('modules.exams.questions.destroy', $question->id) }}" onsubmit="return confirm('Hapus soal ini? Soal yang sudah digunakan tidak dapat dihapus.')">
                                        @csrf @method('DELETE')
                                        <button class="button button-danger button-small" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $questions->links() }}</div>
        @else
            <x-ui.empty-state
                :title="$hasFilters ? 'Soal tidak ditemukan' : 'Belum ada soal'"
                :description="$hasFilters ? 'Ubah kata kunci atau filter, lalu coba kembali.' : 'Soal yang dibuat akan muncul di bagian ini.'"
            />
        @endif
        </div>
    </section>
    @include('modules.exams.partials.bulk-select')
@endsection
