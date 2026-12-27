@extends('layouts.app')

@section('title', 'Penempatan Ruangan')

@section('content')
    @php
        $studentsByClass = $students->groupBy('class_name');
    @endphp
    @include('partials.page-header', [
        'title' => 'Penempatan Ruangan',
        'description' => 'Pilih ruang ujian dan tempatkan peserta ke setiap sesi ruang.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Kelola Ujian', 'url' => route('modules.exams.schedules')],
            ['label' => 'Penempatan Ruangan'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button button-secondary" href="'.route('modules.exams.schedules').'">Kembali ke Jadwal</a>'),
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel module-record-panel">
        <form method="get" action="{{ route('modules.exams.rooms') }}" class="exam-filter-bar">
            <label>Jadwal ujian
                <select name="exam_schedule_id" required>
                    <option value="">Pilih jadwal</option>
                    @foreach ($schedules as $item)
                        <option value="{{ $item->id }}" @selected($schedule?->id === $item->id)>{{ $item->title }}</option>
                    @endforeach
                </select>
            </label>
            <x-ui.button type="submit">Tampilkan Peserta</x-ui.button>
        </form>

        @if ($schedule)
            <div class="exam-schedule-summary">
                <div><small>Jadwal ujian</small><strong>{{ $schedule->title }}</strong></div>
                <div><small>Waktu mulai</small><strong>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d/m/Y H:i') }}</strong></div>
                <div><small>Peserta dari kelas terkait</small><strong>{{ $students->count() }} siswa</strong></div>
            </div>
            @if ($locked)
                <div class="exam-warning">Penempatan terkunci karena sudah ada siswa yang mulai mengerjakan ujian.</div>
            @endif
            <form method="post" action="{{ route('modules.exams.rooms.save') }}" class="exam-room-placement-form">
                @csrf @method('PUT')
                <input type="hidden" name="exam_schedule_id" value="{{ $schedule->id }}">
                <fieldset class="exam-selection-field">
                    <legend>Ruang yang digunakan</legend>
                    <div class="exam-option-grid">
                        @foreach ($rooms as $room)
                            <label>
                                <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" @checked($sessions->contains('room_id', $room->id)) @disabled($locked)>
                                <span>{{ $room->name }}<small>{{ $room->capacity ? $room->capacity.' kapasitas' : 'Kapasitas tidak dibatasi' }}</small></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="section-heading">
                    <div><h2>Tempatkan Peserta</h2><p>Peserta tanpa ruang dapat dibiarkan kosong. Kapasitas ruang diperiksa saat disimpan.</p></div>
                </div>
                @if ($students->isEmpty())
                    <p class="rounded-lg bg-slate-50 p-5 text-sm text-muted">Tidak ada peserta terdaftar pada kelas ujian ini.</p>
                @else
                    <div class="space-y-3" data-room-students>
                    <div class="flex gap-2">
                        <label class="flex min-w-0 flex-1 items-center gap-2 rounded-lg border border-slate-200 px-3 py-2">
                            <span class="sr-only">Cari siswa atau kelas</span>
                            <input type="search" data-room-search placeholder="Cari siswa atau kelas..." class="w-full border-0 bg-transparent text-sm focus:outline-none focus:ring-0">
                        </label>
                        <button type="button" data-clear-room-search class="button button-secondary button-small" aria-label="Hapus pencarian">Hapus</button>
                    </div>
                    <div class="grid gap-3 rounded-lg border border-blue-200 bg-blue-50 p-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                        <label class="text-sm font-medium">Tempatkan siswa terpilih ke ruangan
                            <select data-bulk-room class="mt-1 w-full" @disabled($locked)>
                                <option value="">Pilih ruangan</option>
                                @foreach ($rooms as $room)<option value="{{ $room->id }}">{{ $room->name }}</option>@endforeach
                            </select>
                        </label>
                        <button type="button" data-apply-bulk-room class="button" @disabled($locked)>Terapkan ke Pilihan</button>
                        <p data-room-placement-status class="text-sm text-slate-600 sm:col-span-2" role="status" aria-live="polite">
                            Centang beberapa siswa atau satu kelas, pilih ruangan, lalu terapkan.
                        </p>
                    </div>
                    <div class="overflow-hidden rounded-lg border border-slate-200">
                        @foreach ($studentsByClass as $className => $classStudents)
                            @php
                                $classPanelId = 'room-class-'.\Illuminate\Support\Str::slug($className).'-'.$loop->index;
                            @endphp
                            <section class="border-b border-slate-200 last:border-b-0" data-room-class>
                                <div class="flex items-center gap-3 bg-slate-50 px-4 py-3">
                                    <input type="checkbox" data-room-class-select aria-label="Pilih semua peserta {{ $className }}" @disabled($locked)>
                                    <button type="button" data-room-class-toggle aria-expanded="false" aria-controls="{{ $classPanelId }}" class="flex flex-1 items-center justify-between gap-3 text-left text-sm font-semibold">
                                        <span>{{ $className }}</span>
                                        <span class="flex items-center gap-3 text-slate-500"><span class="font-normal">{{ $classStudents->count() }} peserta</span><span aria-hidden="true">v</span></span>
                                    </button>
                                </div>
                                <div id="{{ $classPanelId }}" data-room-class-list hidden class="divide-y divide-slate-200">
                                    @foreach ($classStudents as $student)
                                        @php
                                            $sessionId = $assignments[$student->enrollment_id] ?? null;
                                            $assignedRoomId = $sessions->firstWhere('id', $sessionId)?->room_id;
                                        @endphp
                                        <div class="grid gap-3 px-4 py-3 sm:grid-cols-[minmax(0,1fr)_16rem] sm:items-center sm:pl-10" data-room-student-row>
                                            <label class="flex min-w-0 cursor-pointer items-start gap-3">
                                                <input type="checkbox" data-room-student-select @disabled($locked)>
                                                <span class="min-w-0">
                                                    <span class="block truncate text-sm font-medium">{{ $student->student_name }}</span>
                                                    <span class="mt-0.5 block text-xs text-slate-500">NIS: {{ $student->student_number ?: '-' }}</span>
                                                </span>
                                            </label>
                                            <select name="assignments[{{ $student->enrollment_id }}]" data-student-room @disabled($locked)>
                                                <option value="">Belum ditempatkan</option>
                                                @foreach ($rooms as $room)
                                                    <option value="{{ $room->id }}" @selected((string) $assignedRoomId === (string) $room->id)>{{ $room->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                </div>
                @endif
                <div class="exam-form-actions">
                    <a class="button button-secondary" href="{{ route('modules.exams.schedules') }}">Batal</a>
                    <x-ui.button type="submit" :disabled="$locked || $rooms->isEmpty()">Simpan Penempatan</x-ui.button>
                </div>
            </form>
        @else
            <x-ui.empty-state title="Pilih jadwal ujian" description="Pilih ujian untuk melihat kelas dan peserta yang dapat ditempatkan." />
        @endif
    </section>
    <script>
        document.querySelectorAll('[data-room-students]').forEach(function (container) {
            const search = container.querySelector('[data-room-search]');
            const clearSearch = container.querySelector('[data-clear-room-search]');
            const bulkRoom = container.querySelector('[data-bulk-room]');
            const status = container.querySelector('[data-room-placement-status]');
            const classes = Array.from(container.querySelectorAll('[data-room-class]'));

            function updateClassSelection(classSection) {
                const selector = classSection.querySelector('[data-room-class-select]');
                const students = Array.from(classSection.querySelectorAll('[data-room-student-select]'));
                const checked = students.filter(function (student) { return student.checked; }).length;
                selector.checked = students.length > 0 && checked === students.length;
                selector.indeterminate = checked > 0 && checked < students.length;
            }

            classes.forEach(function (classSection) {
                const toggle = classSection.querySelector('[data-room-class-toggle]');
                const list = classSection.querySelector('[data-room-class-list]');
                const selectClass = classSection.querySelector('[data-room-class-select]');
                toggle.addEventListener('click', function () {
                    const expanded = toggle.getAttribute('aria-expanded') === 'true';
                    list.hidden = expanded;
                    toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                });
                selectClass.addEventListener('change', function () {
                    classSection.querySelectorAll('[data-room-student-select]').forEach(function (student) {
                        student.checked = selectClass.checked;
                    });
                    updateClassSelection(classSection);
                });
                classSection.querySelectorAll('[data-room-student-select]').forEach(function (student) {
                    student.addEventListener('change', function () { updateClassSelection(classSection); });
                });
                updateClassSelection(classSection);
            });

            container.querySelector('[data-apply-bulk-room]').addEventListener('click', function () {
                const selected = container.querySelectorAll('[data-room-student-select]:checked');
                const roomId = bulkRoom.value;
                if (!selected.length) {
                    status.textContent = 'Pilih setidaknya satu siswa terlebih dahulu.';
                    return;
                }
                if (!roomId) {
                    status.textContent = 'Pilih ruangan yang akan digunakan untuk siswa terpilih.';
                    bulkRoom.focus();
                    return;
                }
                selected.forEach(function (student) {
                    student.closest('[data-room-student-row]').querySelector('[data-student-room]').value = roomId;
                    student.checked = false;
                });
                classes.forEach(updateClassSelection);
                status.textContent = 'Ruangan diterapkan ke ' + selected.length + ' siswa. Simpan penempatan untuk menerapkan perubahan.';
                bulkRoom.value = '';
            });

            search.addEventListener('input', function () {
                const term = search.value.trim().toLocaleLowerCase();
                classes.forEach(function (classSection) {
                    const classMatches = classSection.querySelector('[data-room-class-toggle]').textContent.toLocaleLowerCase().includes(term);
                    let studentMatches = false;
                    classSection.querySelectorAll('[data-room-student-row]').forEach(function (row) {
                        const matches = classMatches || row.textContent.toLocaleLowerCase().includes(term);
                        row.hidden = !matches;
                        studentMatches = studentMatches || matches;
                    });
                    classSection.hidden = Boolean(term) && !classMatches && !studentMatches;
                    if (term && !classSection.hidden) {
                        classSection.querySelector('[data-room-class-list]').hidden = false;
                        classSection.querySelector('[data-room-class-toggle]').setAttribute('aria-expanded', 'true');
                    }
                });
            });
            clearSearch.addEventListener('click', function () {
                search.value = '';
                search.dispatchEvent(new Event('input'));
            });
        });
    </script>
@endsection
