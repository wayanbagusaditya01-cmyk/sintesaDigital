@extends('layouts.app')
@section('title', 'Jurnal PKL')
@section('content')
    @php($journalAction = $journal ? route('student.pkl.journals.update', $journal->id) : route('student.pkl.journals.store'))
    @include('partials.page-header', [
        'title' => 'Jurnal PKL',
        'description' => 'Catat kegiatan harian, simpan sebagai draf, atau kirim kepada pembimbing untuk ditinjau.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('student.pkl.dashboard')], ['label' => 'Jurnal']],
    ])
    @include('student.internships.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    @if ($errors->any()) <x-ui.alert type="error">{{ $errors->first() }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>{{ $journal ? 'Ubah jurnal' : 'Catat kegiatan' }}</h2><p>Jurnal hanya dapat dibuat selama periode penempatan aktif.</p></div></div>
        @if ($placement)
            <form method="post" enctype="multipart/form-data" action="{{ $journalAction }}" class="exam-schedule-form">
                @csrf @if ($journal) @method('PUT') @endif
                <label>Tanggal kegiatan<input type="date" name="activity_date" value="{{ old('activity_date', $journal->activity_date ?? today()->toDateString()) }}" min="{{ max($placement->period_starts_on, $placement->starts_on ?: $placement->period_starts_on) }}" max="{{ min($placement->period_ends_on, $placement->ends_on ?: $placement->period_ends_on, today()->toDateString()) }}" required></label>
                <label>Judul kegiatan<input name="title" maxlength="150" value="{{ old('title', $journal->title ?? '') }}" required></label>
                <label class="exam-full-field">Uraian kegiatan<textarea name="activity" rows="6" maxlength="20000" required>{{ old('activity', $journal->activity ?? '') }}</textarea></label>
                <label>Link dokumentasi (opsional)<input type="url" name="documentation_url" maxlength="2048" value="{{ old('documentation_url', $journal->documentation_url ?? '') }}"></label>
                <label>File dokumentasi<input type="file" name="documentation" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"></label>
                <div class="exam-form-actions">
                    @if ($journal)<a class="button button-secondary" href="{{ route('student.pkl.journals') }}">Batal</a>@endif
                    <button class="button button-secondary" name="action" value="draft" type="submit">Simpan draf</button>
                    <button class="button" name="action" value="submit" type="submit">Kirim ke pembimbing</button>
                </div>
            </form>
        @else <x-ui.empty-state title="Jurnal belum tersedia" description="Jurnal memerlukan penempatan PKL aktif." /> @endif
    </section>
    <section class="panel module-record-panel mt-4">
        <form method="get" class="filter-bar">
            <label>Cari jurnal<input name="q" value="{{ $filters['q'] ?? '' }}"></label>
            <label>Status<select name="status"><option value="">Semua</option>@foreach (['draft' => 'Draf', 'revision' => 'Perlu revisi', 'submitted' => 'Menunggu review', 'approved' => 'Disetujui'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            <button class="button button-secondary" type="submit">Filter</button>
        </form>
        @if ($journals->isEmpty()) <x-ui.empty-state title="Belum ada jurnal" description="Jurnal kegiatan yang Anda buat akan tampil di sini." />
        @else
            @foreach ($journals as $entry)
                <article class="exam-question-review"><h2>{{ $entry->title }}</h2><p>{{ $entry->activity_date }} · {{ $entry->status }}</p><p>{!! nl2br(e($entry->activity)) !!}</p>
                    @if ($entry->mentor_note)<p><strong>Catatan pembimbing:</strong> {{ $entry->mentor_note }}</p>@endif
                    @if ($entry->documentation_url)<a href="{{ $entry->documentation_url }}" target="_blank" rel="noopener">Buka dokumentasi</a>@endif
                    @if (in_array($entry->status, ['draft', 'revision'], true))<div class="exam-form-actions"><a class="button button-small button-secondary" href="{{ route('student.pkl.journals', ['edit' => $entry->id]) }}">Ubah</a>
                        @if ($entry->status === 'draft')<form method="post" action="{{ route('student.pkl.journals.delete', $entry->id) }}" onsubmit="return confirm('Hapus draf jurnal ini?')">@csrf @method('DELETE')<button class="button button-small button-danger" type="submit">Hapus</button></form>@endif
                    </div>@endif
                </article>
            @endforeach
            {{ $journals->links() }}
        @endif
    </section>
@endsection
