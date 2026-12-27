@extends('layouts.app')
@section('title', 'Penilaian PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Penilaian PKL',
        'description' => 'Simpan draf atau terbitkan nilai untuk siswa yang Anda bimbing.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('mentor.pkl.dashboard')], ['label' => 'Penilaian']],
    ])
    @include('mentor.internships.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <form method="get" class="filter-bar"><label>Cari siswa<input name="q" value="{{ $filters['q'] ?? '' }}"></label><button class="button button-secondary" type="submit">Cari</button></form>
        @if ($placements->isEmpty()) <x-ui.empty-state title="Belum ada siswa binaan" description="Penilaian akan tersedia setelah siswa ditugaskan kepada Anda." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Tempat</th><th>Nilai Anda</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($placements as $placement)
                    <tr><td>{{ trim($placement->first_name.' '.($placement->middle_name ?? '').' '.($placement->last_name ?? '')) }}<small class="table-secondary-text">{{ $placement->student_number }}</small></td><td>{{ $placement->place_name }}</td><td>{{ $placement->grade->score ?? '—' }}</td><td>{{ $placement->grade->status ?? 'Belum dinilai' }}</td><td><a class="button button-small button-secondary" href="{{ route('mentor.pkl.grades', ['placement' => $placement->id]) }}">Nilai</a></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
    @if ($selected)
        <section class="panel module-record-panel mt-4">
            <h2>Nilai {{ trim($selected->first_name.' '.($selected->middle_name ?? '').' '.($selected->last_name ?? '')) }}</h2>
            @php($isSchool = $mentor->mentor_type === 'school')
            @php($savedScores = $selected->grade->scores ?? [])
            <form method="post" action="{{ route('mentor.pkl.grades.save') }}" class="exam-schedule-form">@csrf
                <input type="hidden" name="pkl_placement_id" value="{{ $selected->id }}">
                @error('scores')<p class="field-error">{{ $message }}</p>@enderror
                <div class="table-wrap">
                    <table class="data-table internship-rubric" data-rubric-table>
                        <thead><tr><th>Indikator</th>@if ($isSchool)<th>Penguji I</th><th>Penguji II</th>@else<th>Skor (0–100)</th>@endif<th>Kriteria</th></tr></thead>
                        @foreach (\App\Support\AssessmentRubric::sectionsFor($mentor->mentor_type) as $code => $section)
                            <tbody>
                                <tr><th colspan="{{ $isSchool ? 4 : 3 }}">{{ $code }}. {{ $section['title'] }}</th></tr>
                                @foreach ($section['items'] as $key => $label)
                                    <tr data-rubric-row>
                                        <td>{{ $section['numbered'] ? $loop->iteration.'. ' : '' }}{{ $label }}</td>
                                        @if ($isSchool)
                                            @foreach (range(0, \App\Support\AssessmentRubric::EXAMINERS - 1) as $examiner)
                                                <td><input type="number" name="scores[{{ $key }}][{{ $examiner }}]" value="{{ old("scores.{$key}.{$examiner}", $savedScores[$key][$examiner] ?? '') }}" min="0" max="100" step="1" required inputmode="numeric" aria-label="{{ $label }}, Penguji {{ $examiner + 1 }}" data-rubric-score></td>
                                            @endforeach
                                        @else
                                            <td><input type="number" name="scores[{{ $key }}]" value="{{ old("scores.{$key}", $savedScores[$key] ?? '') }}" min="0" max="100" step="1" required inputmode="numeric" aria-label="Skor {{ $label }}" data-rubric-score></td>
                                        @endif
                                        <td data-rubric-criteria aria-live="polite">—</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </div>
                @if ($errors->has('scores.*'))
                    <p class="field-error">{{ $errors->first('scores.*') }}</p>
                @endif
                <p class="table-secondary-text">Kriteria: Cukup di bawah 80, Baik 80–89, Sangat Baik 90–100.{{ $isSchool ? ' Skor indikator merupakan rata-rata kedua penguji.' : '' }}</p>
                <label>Umpan balik<textarea name="feedback" rows="4" maxlength="3000">{{ old('feedback', $selected->grade->feedback ?? '') }}</textarea></label>
                <div class="exam-form-actions"><button class="button button-secondary" name="action" value="draft" type="submit">Simpan draf</button><button class="button" name="action" value="publish" type="submit">Terbitkan nilai</button></div>
            </form>
            @if ($assessmentExport)
                <p class="table-secondary-text">Nilai akhir PKL: {{ \App\Support\AssessmentRubric::format($assessmentExport->finalScore()) }} · <a href="{{ route('mentor.pkl.grades.export', $selected->id) }}">Unduh Form Word</a></p>
            @else
                <p class="table-secondary-text">Form Word tersedia setelah nilai lengkap dari Pembina Sekolah dan Pembina Industri diterbitkan.</p>
            @endif
        </section>
    @endif
    <script>
        document.querySelectorAll('[data-rubric-table] [data-rubric-row]').forEach((row) => {
            const inputs = Array.from(row.querySelectorAll('[data-rubric-score]'));
            const criteria = row.querySelector('[data-rubric-criteria]');
            const updateCriteria = () => {
                const values = inputs.map((input) => Number(input.value));
                if (values.some((value, index) => !inputs[index].value || Number.isNaN(value))) {
                    criteria.textContent = '—';
                    return;
                }
                const average = values.reduce((total, value) => total + value, 0) / values.length;
                criteria.textContent = average >= 90 ? 'Sangat Baik' : average >= 80 ? 'Baik' : 'Cukup';
            };
            inputs.forEach((input) => input.addEventListener('input', updateCriteria));
            updateCriteria();
        });
    </script>
@endsection
