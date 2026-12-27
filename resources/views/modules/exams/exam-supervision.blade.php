@extends('layouts.app')

@section('title', 'Pengawasan')

@section('content')
    @include('partials.page-header', [
        'title' => 'Pengawasan',
        'description' => 'Atur ruangan yang dapat dipantau oleh setiap guru.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Pengawasan'],
        ],
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel module-record-panel">
        <div class="section-heading">
            <div><h2>Izin Pemantauan Guru</h2><p>Guru hanya dapat memantau sesi ujian di ruangan yang diizinkan.</p></div>
            <span class="record-total">{{ $teachers->count() }} guru</span>
        </div>
        @forelse ($teachers as $teacher)
            <form method="post" action="{{ route('modules.exams.supervision.update', $teacher->id) }}" class="exam-supervision-row">
                @csrf @method('PUT')
                <div class="exam-supervision-person">
                    <strong>{{ $teacher->name }}</strong>
                    <small>{{ $teacher->email ?? 'Akun guru aktif' }}</small>
                    <span>{{ $teacher->rooms->pluck('name')->join(', ') ?: 'Belum ada ruangan yang diizinkan' }}</span>
                </div>
                <fieldset>
                    <legend>Ruangan yang dapat dipantau</legend>
                    @forelse ($rooms as $room)
                        <label>
                            <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" @checked($teacher->rooms->contains('id', $room->id))>
                            <span>{{ $room->name }}</span>
                        </label>
                    @empty
                        <p class="text-muted">Belum ada ruangan aktif.</p>
                    @endforelse
                </fieldset>
                <x-ui.button type="submit" variant="secondary" :disabled="$rooms->isEmpty()">Simpan Izin</x-ui.button>
            </form>
        @empty
            <x-ui.empty-state title="Belum ada guru aktif" description="Guru dengan status aktif akan ditampilkan di sini." />
        @endforelse
    </section>
@endsection
