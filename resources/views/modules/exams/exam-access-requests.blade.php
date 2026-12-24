@extends('layouts.app')

@section('title', 'Buka Akses')

@section('content')
    @include('partials.page-header', [
        'title' => 'Buka Akses',
        'description' => 'Tinjau permintaan siswa dan pulihkan sesi ujian yang masih aktif.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Buka Akses'],
        ],
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel module-record-panel">
        <form method="get" action="{{ route('modules.exams.access-requests') }}" class="exam-filter-bar">
            <label>Tanggal mulai <input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}"></label>
            <label>Tanggal selesai <input type="date" name="tanggal_selesai" value="{{ $filters['tanggal_selesai'] ?? '' }}"></label>
            <label>Per halaman
                <select name="per_page">
                    @foreach ([10, 25, 50, 100] as $limit)
                        <option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>
                    @endforeach
                </select>
            </label>
            <a class="button button-secondary button-small" href="{{ route('modules.exams.access-requests') }}">Hapus Filter</a>
            <x-ui.button type="submit">Filter</x-ui.button>
        </form>
        <div class="table-wrap">
            <table class="data-table exam-data-table">
                <thead><tr><th>Siswa</th><th>Ujian</th><th>Guru</th><th>Waktu Permintaan</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($requests as $access)
                        <tr>
                            <td><strong>{{ $access->student_name }}</strong></td>
                            <td>{{ $access->title }}<small class="table-secondary-text">{{ $access->subject_name }}</small></td>
                            <td>{{ $access->teacher_name }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($access->requested_at)->format('d/m/Y H:i') }}</td>
                            <td class="exam-question-content">{{ $access->reason }}</td>
                            <td><x-ui.status-badge :status="$access->status">{{ \Illuminate\Support\Str::headline($access->status) }}</x-ui.status-badge></td>
                            <td class="table-actions">
                                @if (in_array($access->status, ['menunggu', 'pending'], true))
                                    <form method="post" action="{{ route('modules.exams.access-requests.review', $access->id) }}" class="exam-decision-actions">
                                        @csrf @method('PUT')
                                        <button class="button button-secondary button-small" name="decision" value="ditolak" type="submit">Tolak</button>
                                        <button class="button button-small" name="decision" value="disetujui" type="submit">Buka Akses</button>
                                    </form>
                                @else
                                    <span class="text-muted">Sudah diputuskan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Belum ada permintaan akses pada rentang tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $requests->links() }}</div>
    </section>
@endsection
