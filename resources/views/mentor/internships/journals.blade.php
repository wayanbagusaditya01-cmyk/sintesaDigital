@extends('layouts.app')
@section('title', 'Review Jurnal PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Review Jurnal PKL',
        'description' => 'Tinjau kegiatan yang dikirim siswa binaan dan berikan catatan yang dapat ditindaklanjuti.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('mentor.pkl.dashboard')], ['label' => 'Review jurnal']],
    ])
    @include('mentor.internships.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <p><strong>{{ $pendingCount }}</strong> jurnal menunggu tinjauan.</p>
        <form method="get" class="filter-bar">
            <label>Cari jurnal/siswa<input name="q" value="{{ $filters['q'] ?? '' }}"></label>
            <label>Status<select name="status"><option value="">Semua</option>@foreach (['submitted' => 'Menunggu', 'revision' => 'Revisi', 'approved' => 'Disetujui'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            <button class="button button-secondary" type="submit">Filter</button>
        </form>
        @if ($journals->isEmpty()) <x-ui.empty-state title="Belum ada jurnal" description="Jurnal yang dikirim siswa binaan akan tampil di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Judul</th><th>Tanggal</th><th>Status</th><th></th></tr></thead><tbody>
                @foreach ($journals as $journal)
                    <tr><td>{{ trim($journal->first_name.' '.($journal->middle_name ?? '').' '.($journal->last_name ?? '')) }}<small class="table-secondary-text">{{ $journal->student_number }}</small></td><td>{{ $journal->title }}</td><td>{{ $journal->activity_date }}</td><td>{{ $journal->status }}</td><td><a class="button button-small button-secondary" href="{{ route('mentor.pkl.journals', ['journal' => $journal->id]) }}">Tinjau</a></td></tr>
                @endforeach
            </tbody></table></div>{{ $journals->links() }}
        @endif
    </section>
    @if ($selected)
        <section class="panel module-record-panel mt-4">
            <h2>{{ $selected->title }}</h2>
            <p>{{ trim($selected->first_name.' '.($selected->middle_name ?? '').' '.($selected->last_name ?? '')) }} · {{ $selected->activity_date }}</p>
            <div>{!! nl2br(e($selected->activity)) !!}</div>
            @if ($selected->documentation_url)<p><a href="{{ $selected->documentation_url }}" target="_blank" rel="noopener">Buka link dokumentasi</a></p>@endif
            @if ($selected->documentation_path)<p><a href="{{ asset('storage/'.$selected->documentation_path) }}" target="_blank" rel="noopener">Buka file dokumentasi</a></p>@endif
            @if (in_array($selected->status, ['submitted', 'pending'], true))
                <form method="post" action="{{ route('mentor.pkl.journals.review', $selected->id) }}" class="exam-schedule-form">@csrf @method('PUT')
                    <label>Catatan pembimbing<textarea name="notes" rows="4" maxlength="3000" placeholder="Wajib diisi untuk permintaan revisi">{{ old('notes') }}</textarea></label>
                    <div class="exam-form-actions"><button class="button button-secondary" name="decision" value="revision" type="submit">Minta revisi</button><button class="button" name="decision" value="approved" type="submit">Setujui jurnal</button></div>
                </form>
            @else <p><strong>Catatan terakhir:</strong> {{ $selected->mentor_note ?: '—' }}</p> @endif
        </section>
    @endif
@endsection
