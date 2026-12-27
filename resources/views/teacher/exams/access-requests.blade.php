@extends('layouts.app')
@section('title', 'Permintaan Akses Ujian')
@section('content')
    @include('partials.page-header', [
        'title' => 'Permintaan Akses Ujian',
        'description' => 'Tinjau permintaan pemulihan sesi dari siswa pada ujian yang Anda kelola.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian', 'url' => route('teacher.exams.dashboard')], ['label' => 'Permintaan akses']],
    ])
    @include('teacher.exams.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        @if ($requests->isEmpty()) <x-ui.empty-state title="Tidak ada permintaan akses" description="Permintaan siswa pada jadwal Anda akan tampil di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Alasan</th><th>Status</th><th>Diminta</th><th>Keputusan</th></tr></thead><tbody>
                @foreach ($requests as $item)
                    <tr><td>{{ trim($item->first_name.' '.($item->middle_name ?? '').' '.($item->last_name ?? '')) }}<small class="table-secondary-text">{{ $item->title }}</small></td><td>{{ $item->reason }}</td><td>{{ $item->status }}</td><td>{{ $item->requested_at }}</td><td>
                        @if (in_array($item->status, ['menunggu', 'pending'], true))
                            <form method="post" action="{{ route('teacher.exams.access.review', $item->id) }}">@csrf @method('PUT')
                                <label>Catatan<textarea name="decision_notes" rows="2"></textarea></label>
                                <button class="button button-small" name="decision" value="disetujui">Setujui</button>
                                <button class="button button-small button-secondary" name="decision" value="ditolak">Tolak</button>
                            </form>
                        @else {{ $item->decision_notes ?: '—' }} @endif
                    </td></tr>
                @endforeach
            </tbody></table></div>
            {{ $requests->links() }}
        @endif
    </section>
@endsection
