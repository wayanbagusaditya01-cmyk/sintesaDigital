@extends('layouts.app')
@section('title', 'Jadwal Ujian Saya')
@section('content')
    @include('partials.page-header', [
        'title' => 'Jadwal Ujian Saya',
        'description' => 'Atur jadwal ujian untuk kelas dan mata pelajaran yang Anda ampu.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ujian', 'url' => route('teacher.exams.dashboard')], ['label' => 'Jadwal']],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button" href="'.route('teacher.exams.schedules.create').'">Buat jadwal</a>'),
    ])
    @include('teacher.exams.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    @if (session('error')) <x-ui.alert type="error">{{ session('error') }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <form method="get" class="filter-bar">
            <label>Cari ujian<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama ujian"></label>
            <label>Status
                <select name="status"><option value="">Semua</option>
                    @foreach (['belum_dimulai' => 'Belum dimulai', 'berlangsung' => 'Berlangsung', 'dihentikan' => 'Dihentikan', 'selesai' => 'Selesai'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-secondary" type="submit">Terapkan</button>
        </form>
        @if ($schedules->isEmpty())
            <x-ui.empty-state title="Belum ada jadwal ujian" description="Jadwal yang dibuat akan tampil di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Ujian</th><th>Kelas</th><th>Waktu</th><th>Peserta</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($schedules as $schedule)
                    <tr>
                        <td><strong>{{ $schedule->title }}</strong><small class="table-secondary-text">{{ $schedule->subject_name }}</small></td>
                        <td>{{ $schedule->class_names ?: '—' }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d/m/Y H:i') }}–{{ \Illuminate\Support\Carbon::parse($schedule->ends_at)->format('H:i') }}</td>
                        <td>{{ $schedule->participant_count }}</td>
                        <td>{{ $schedule->execution_status }} · {{ $schedule->visibility_status }}</td>
                        <td>
                            <a class="button button-small button-secondary" href="{{ route('teacher.exams.schedules.edit', $schedule->id) }}">Ubah</a>
                            @if ($schedule->execution_status === 'belum_dimulai')
                                <form method="post" action="{{ route('teacher.exams.schedules.visibility', $schedule->id) }}">@csrf @method('PATCH')
                                    <input type="hidden" name="visibility_status" value="{{ in_array($schedule->visibility_status, ['active', 'aktif', 'published'], true) ? 'nonaktif' : 'active' }}">
                                    <button class="button button-small" type="submit">{{ in_array($schedule->visibility_status, ['active', 'aktif', 'published'], true) ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody></table></div>
            {{ $schedules->links() }}
        @endif
    </section>
@endsection
