@extends('layouts.app')

@section('title', 'Kartu Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Kartu Ujian',
        'description' => 'Buat kartu dan cetak token akses ujian siswa.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'Ujian', 'url' => route('modules.show', 'exams')],
            ['label' => 'Kartu Ujian'],
        ],
    ])
    @include('modules.exams.partials.navigation')
    <section class="panel module-record-panel">
        @if ($errors->any())
            <div class="exam-warning mb-4" role="alert">
                <strong>Kartu belum dapat dibuat:</strong>
                <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="exam-card-create-toolbar">
            <button type="button" class="button" data-open-card-create @disabled($eligibleStudents->isEmpty())>Buat Kartu untuk Siswa yang Belum Memiliki Kartu</button>
            <span class="exam-card-eligible-count"><strong>{{ number_format($eligibleStudents->count(), 0, ',', '.') }}</strong> siswa belum memiliki kartu</span>
        </div>
        <div data-card-create-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true" aria-labelledby="create-card-title" aria-hidden="true">
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 p-5">
                    <div>
                        <h2 id="create-card-title" class="font-semibold">Buat Kartu Ujian</h2>
                        <p class="mt-1 text-sm text-muted">Pilih siswa per kelas atau pilih semua siswa yang belum memiliki kartu.</p>
                    </div>
                    <button type="button" data-close-card-create class="button button-secondary button-small" aria-label="Tutup">Tutup</button>
                </div>
                <form method="post" action="{{ route('modules.exams.cards.store') }}" class="flex min-h-0 flex-1 flex-col" data-card-create-form>
                    @csrf
                    <div class="flex items-center gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3">
                        <input id="card-select-all" type="checkbox" data-card-select-all aria-label="Pilih semua siswa">
                        <label for="card-select-all" class="text-sm font-semibold">Pilih semua siswa</label>
                        <span class="ml-auto text-sm text-muted"><span data-card-selected-count>0</span> dipilih</span>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto p-5">
                        <div class="overflow-hidden rounded-lg border border-slate-200">
                            @foreach ($eligibleStudents->groupBy('class_id') as $classId => $classStudents)
                                @php
                                    $groupName = $classStudents->first()->class_name ?: 'Belum ada kelas aktif';
                                @endphp
                                <section class="border-b border-slate-200 last:border-b-0" data-card-class>
                                    <label class="flex items-center gap-3 bg-slate-50 px-4 py-3">
                                        <input type="checkbox" data-card-select-class aria-label="Pilih semua siswa {{ $groupName }}">
                                        <span class="font-medium">{{ $groupName }}</span>
                                        <span class="ml-auto text-sm text-muted">{{ $classStudents->count() }} siswa</span>
                                    </label>
                                    <div class="divide-y divide-slate-100">
                                        @foreach ($classStudents as $student)
                                            <label class="flex cursor-pointer items-center gap-3 px-4 py-3 pl-10 hover:bg-blue-50/50">
                                                <input type="checkbox" name="student_profile_ids[]" value="{{ $student->id }}" data-card-student @checked(in_array((string) $student->id, array_map('strval', old('student_profile_ids', [])), true))>
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium">{{ $student->student_name }}</span>
                                                    <span class="block text-xs text-muted">NIS {{ $student->student_number ?: '-' }}</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-200 p-5">
                        <button type="button" data-close-card-create class="button button-secondary">Batal</button>
                        <x-ui.button type="submit" data-card-create-submit disabled>Buat Kartu (<span data-card-selected-count>0</span>)</x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        <form id="print-cards" method="get" action="{{ route('modules.exams.cards.print') }}" target="_blank" class="exam-print-toolbar">
            <label for="schedule-for-cards">Jadwal (opsional, untuk menampilkan ruang)</label>
            <select id="schedule-for-cards" name="schedule_id">
                <option value="">Tanpa jadwal</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}">{{ $schedule->title }} · {{ $schedule->starts_at ? \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d/m/Y H:i') : '' }}</option>
                @endforeach
            </select>
            <button type="submit" class="button button-secondary">Cetak Kartu Terpilih</button>
        </form>

        <div data-exam-bulk>
            <form id="delete-cards" method="post" action="{{ route('modules.exams.cards.bulk-destroy') }}" data-exam-bulk-form data-confirm="Hapus kartu yang dipilih? Token tersebut tidak dapat digunakan lagi.">
                @csrf
                <div data-exam-bulk-toolbar hidden class="exam-bulk-toolbar">
                    <span><strong data-exam-bulk-count>0</strong> kartu dipilih</span>
                    <button class="button button-danger button-small" type="submit" data-exam-bulk-submit disabled>Hapus Kartu Terpilih</button>
                </div>
            </form>
            <form method="get" action="{{ route('modules.exams.cards') }}" class="record-toolbar exam-filter-bar">
                <input type="search" name="cari" value="{{ $filters['cari'] ?? '' }}" placeholder="Cari nama atau NIS siswa...">
                <details class="exam-filter-dropdown">
                    <summary>{{ count($filters['class_ids'] ?? []) ? count($filters['class_ids']).' kelas dipilih' : 'Semua kelas' }}</summary>
                    <div>@foreach ($classes as $class)<label><input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array((string) $class->id, array_map('strval', $filters['class_ids'] ?? []), true))>{{ $class->name }}</label>@endforeach</div>
                </details>
                <select name="per_page">
                    @foreach ([10, 25, 50, 100] as $limit)
                        <option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }} per halaman</option>
                    @endforeach
                </select>
                <a class="button button-secondary button-small" href="{{ route('modules.exams.cards') }}">Hapus Filter</a>
                <x-ui.button type="submit">Cari</x-ui.button>
                <span class="record-total">{{ number_format($cards->total(), 0, ',', '.') }} kartu</span>
            </form>

            <div class="table-wrap">
                <table class="data-table exam-data-table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" data-exam-bulk-all aria-label="Pilih semua kartu halaman ini"></th>
                            <th>No</th><th>Nama Siswa</th><th>NIS</th><th>Kelas</th><th>Token Ujian</th><th><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cards as $card)
                            <tr>
                                <td>
                                    <input type="checkbox" name="ids[]" value="{{ $card->id }}" form="delete-cards" data-exam-bulk-row aria-label="Pilih kartu {{ $card->student_name }}">
                                    <input type="checkbox" name="ids[]" value="{{ $card->id }}" form="print-cards" aria-label="Pilih kartu {{ $card->student_name }} untuk dicetak">
                                </td>
                                <td>{{ $cards->firstItem() + $loop->index }}</td>
                                <td>{{ $card->student_name }}</td><td>{{ $card->student_number }}</td><td>{{ $card->class_name ?? '—' }}</td>
                                <td><code>{{ $card->access_token ?? 'Token perlu dibuat ulang melalui cetak kartu' }}</code></td>
                                <td class="table-actions">
                                    <form method="post" action="{{ route('modules.exams.cards.destroy', $card->id) }}" onsubmit="return confirm('Hapus kartu ujian ini? Token tidak akan berlaku lagi.')">
                                        @csrf @method('DELETE')
                                        <button class="button button-danger button-small" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">Belum ada kartu yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $cards->links() }}</div>
        </div>
    </section>
    @include('modules.exams.partials.bulk-select')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.querySelector('[data-card-create-modal]');
            const form = document.querySelector('[data-card-create-form]');
            if (!modal || !form) return;
            const students = Array.from(form.querySelectorAll('[data-card-student]'));
            const selectAll = form.querySelector('[data-card-select-all]');
            const submit = form.querySelector('[data-card-create-submit]');
            const counts = form.querySelectorAll('[data-card-selected-count]');

            function updateSelection() {
                const selectedCount = students.filter(function (student) { return student.checked; }).length;
                counts.forEach(function (count) { count.textContent = selectedCount; });
                submit.disabled = selectedCount === 0;
                selectAll.checked = students.length > 0 && selectedCount === students.length;
                selectAll.indeterminate = selectedCount > 0 && selectedCount < students.length;
                form.querySelectorAll('[data-card-select-class]').forEach(function (classToggle) {
                    const classStudents = Array.from(classToggle.closest('[data-card-class]').querySelectorAll('[data-card-student]'));
                    const classSelected = classStudents.filter(function (student) { return student.checked; }).length;
                    classToggle.checked = classStudents.length > 0 && classSelected === classStudents.length;
                    classToggle.indeterminate = classSelected > 0 && classSelected < classStudents.length;
                });
            }
            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
            }
            document.querySelector('[data-open-card-create]').addEventListener('click', function () {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
            });
            modal.querySelectorAll('[data-close-card-create]').forEach(function (button) { button.addEventListener('click', closeModal); });
            selectAll.addEventListener('change', function () {
                students.forEach(function (student) { student.checked = selectAll.checked; });
                updateSelection();
            });
            form.querySelectorAll('[data-card-select-class]').forEach(function (classToggle) {
                classToggle.addEventListener('change', function () {
                    classToggle.closest('[data-card-class]').querySelectorAll('[data-card-student]').forEach(function (student) {
                        student.checked = classToggle.checked;
                    });
                    updateSelection();
                });
            });
            students.forEach(function (student) { student.addEventListener('change', updateSelection); });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });
            updateSelection();
            @if ($errors->any())
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
            @endif
        });
    </script>
@endsection
