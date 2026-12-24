@extends('layouts.app')

@section('title', 'Kelola Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Kelola Ujian',
        'description' => 'Atur jadwal, peserta, paket soal, dan status pelaksanaan ujian reguler maupun susulan.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Kelola Ujian'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button" href="'.route('modules.exams.schedules.create').'">Buat Jadwal Ujian</a>'),
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel exam-question-statistics" aria-label="Ringkasan ujian">
        <x-ui.stat-card label="Aktif" :value="$stats['visible']" note="Dapat diakses siswa" icon="✓" />
        <x-ui.stat-card label="Berlangsung" :value="$stats['ongoing']" note="Sedang dikerjakan" icon="◷" />
        <x-ui.stat-card label="Nonaktif" :value="$stats['hidden']" note="Belum dibuka" icon="○" />
        <x-ui.stat-card label="Selesai" :value="$stats['finished']" note="Pelaksanaan tuntas" icon="▤" />
    </section>
    <section class="panel module-record-panel">
        <div data-exam-bulk>
            <form id="schedule-bulk" method="post" action="{{ route('modules.exams.schedules.bulk') }}" data-exam-bulk-form data-confirm="Terapkan tindakan pada jadwal yang dipilih? Jadwal yang sudah berjalan tidak dapat diubah atau dihapus.">
                @csrf
                <div data-exam-bulk-toolbar hidden class="exam-bulk-toolbar">
                    <span><strong data-exam-bulk-count>0</strong> jadwal dipilih</span>
                    <select name="action" aria-label="Tindakan massal">
                        <option value="aktifkan">Aktifkan</option><option value="nonaktifkan">Nonaktifkan</option><option value="hapus">Hapus</option>
                    </select>
                    <button class="button button-danger button-small" type="submit" data-exam-bulk-submit disabled>Terapkan</button>
                </div>
            </form>
            <form method="get" action="{{ route('modules.exams.schedules') }}" class="exam-filter-bar exam-schedule-filter-bar">
                <input type="search" name="cari" value="{{ $filters['cari'] ?? '' }}" placeholder="Cari nama ujian...">
                <select name="subject_id"><option value="">Semua mata pelajaran</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(($filters['subject_id'] ?? '') == $subject->id)>{{ $subject->name }}</option>@endforeach</select>
                <select name="teacher_id"><option value="">Semua guru</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(($filters['teacher_id'] ?? '') == $teacher->id)>{{ $teacher->first_name }} {{ $teacher->last_name }}</option>@endforeach</select>
                <select name="class_id"><option value="">Semua kelas</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected(($filters['class_id'] ?? '') == $class->id)>{{ $class->name }}</option>@endforeach</select>
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach (['active' => 'Aktif', 'nonaktif' => 'Nonaktif', 'belum_dimulai' => 'Belum dimulai', 'berlangsung' => 'Berlangsung', 'dihentikan' => 'Dihentikan', 'selesai' => 'Selesai'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="per_page">@foreach ([10, 25, 50, 100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }} per halaman</option>@endforeach</select>
                <div class="exam-filter-actions">
                    <a class="button button-secondary button-small" href="{{ route('modules.exams.schedules') }}">Hapus Filter</a>
                    <x-ui.button type="submit">Filter</x-ui.button>
                </div>
            </form>
            <div class="table-wrap">
                <table class="data-table exam-data-table exam-schedules-table">
                    <thead><tr>
                        <th><input type="checkbox" data-exam-bulk-all aria-label="Pilih semua ujian"></th>
                        <th>Nama Ujian</th><th>Mata Pelajaran</th><th>Guru</th><th>Kelas</th><th>Jadwal</th><th>Status</th><th>Aksi</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($schedules as $schedule)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $schedule->id }}" form="schedule-bulk" data-exam-bulk-row aria-label="Pilih {{ $schedule->title }}"></td>
                                <td><strong>{{ $schedule->title }}</strong><small class="table-secondary-text">{{ $schedule->delivery_type === 'susulan' ? 'Ujian Susulan' : 'Ujian Reguler' }} · {{ $schedule->exam_type }}</small></td>
                                <td>{{ $schedule->subject_name }}</td><td>{{ $schedule->teacher_name }}</td>
                                <td>{{ implode(', ', $schedule->classes) ?: '—' }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d/m/Y H:i') }}<small class="table-secondary-text">{{ $schedule->duration_minutes }} menit</small></td>
                                <td>
                                    <x-ui.status-badge :status="$schedule->visibility_status">{{ $schedule->visibility_status === 'active' ? 'Aktif' : 'Nonaktif' }}</x-ui.status-badge>
                                    <small class="table-secondary-text">{{ \Illuminate\Support\Str::headline($schedule->execution_status) }}</small>
                                </td>
                                <td class="table-actions exam-schedule-actions">
                                    <a class="button button-secondary button-small" href="{{ route('modules.exams.rooms', ['exam_schedule_id' => $schedule->id]) }}">Tempatkan Ruang</a>
                                    @if ($schedule->execution_status === 'belum_dimulai' && (int) $schedule->attempts_count === 0)
                                        <a class="button button-tertiary button-small" href="{{ route('modules.exams.schedules.edit', $schedule->id) }}">Ubah</a>
                                        <form method="post" action="{{ route('modules.exams.schedules.status', $schedule->id) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="visibility_status" value="{{ $schedule->visibility_status === 'active' ? 'nonaktif' : 'active' }}">
                                            <button class="button button-secondary button-small" type="submit">{{ $schedule->visibility_status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form method="post" action="{{ route('modules.exams.schedules.destroy', $schedule->id) }}" onsubmit="return confirm('Hapus jadwal ujian ini?')">
                                            @csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                    <span class="record-total">{{ $schedule->questions_count }} soal · {{ $schedule->attempts_count }} peserta</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">Belum ada jadwal yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $schedules->links() }}</div>
        </div>
    </section>
    @include('modules.exams.partials.bulk-select')
@endsection
