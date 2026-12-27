@extends('layouts.app')
@section('title', 'Ruang Pembimbing PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Ruang Pembimbing PKL',
        'description' => 'Pantau siswa binaan, tinjau jurnal, dan kelola penilaian praktik.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Pembimbing PKL']],
    ])
    @include('mentor.internships.partials.navigation')
    <section class="stats-grid mb-4">
        <x-ui.stat-card label="Siswa binaan" :value="$studentCount" note="Penempatan yang ditugaskan" icon="♙" />
        <x-ui.stat-card label="Jurnal menunggu" :value="$pendingJournals" note="Perlu ditinjau" icon="!" />
        <x-ui.stat-card label="Catatan presensi" :value="$attendanceCount" note="Dari seluruh siswa binaan" icon="◷" />
        <x-ui.stat-card label="Nilai diterbitkan" :value="$publishedGrades" note="Penilaian Anda" icon="✓" />
    </section>
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>Jurnal terbaru</h2><p>Kegiatan yang dikirim oleh siswa binaan Anda.</p></div><a class="button button-secondary" href="{{ route('mentor.pkl.journals') }}">Semua jurnal</a></div>
        @if ($recentJournals->isEmpty()) <x-ui.empty-state title="Belum ada jurnal untuk ditinjau" description="Jurnal siswa binaan akan muncul di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Kegiatan</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
                @foreach ($recentJournals as $journal)<tr><td>{{ trim($journal->first_name.' '.($journal->middle_name ?? '').' '.($journal->last_name ?? '')) }}<small class="table-secondary-text">{{ $journal->student_number }}</small></td><td>{{ $journal->title }}</td><td>{{ $journal->activity_date }}</td><td>{{ $journal->status }}</td></tr>@endforeach
            </tbody></table></div>
        @endif
    </section>
@endsection
