@extends('layouts.app')

@section('title', 'Data dasar')

@section('content')
    @include('partials.page-header', [
        'title' => 'Data dasar',
        'description' => 'Kelola data yang menjadi dasar operasional sekolah.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Data dasar'],
        ],
    ])

    <nav class="workspace-tabs" aria-label="Kelompok data dasar">
        @foreach ($tableGroups as $group)
            <a
                href="{{ route('modules.show', $moduleKey).'?group='.urlencode($group['slug']) }}"
                @if ($group['slug'] === $activeGroupSlug) aria-current="page" @endif
            >
                {{ $group['name'] }}
            </a>
        @endforeach
    </nav>

    @if ($activeGroup)
        <section class="panel core-group">
            <div class="section-heading">
                <div>
                    <h2>{{ $activeGroup['name'] }}</h2>
                    @if ($activeGroup['description'])
                        <p>{{ $activeGroup['description'] }}</p>
                    @endif
                </div>
                <span class="section-count">{{ $activeGroup['tables']->count() }}</span>
            </div>
            @if ($activeGroupSlug === 'tahun-ajaran')
                <form method="post" action="{{ route('core.academic-period.update') }}" class="module-form core-period-form">
                    @csrf
                    @method('PUT')
                    <div class="form-field">
                        <label for="academic_year_id">Tahun ajaran aktif</label>
                        <select id="academic_year_id" name="academic_year_id">
                            <option value="">Belum ditentukan</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}" @selected((string) old('academic_year_id', $activeAcademicYearId ?? '') === (string) $year->id)>{{ $year->name }}</option>
                            @endforeach
                        </select>
                        @error('academic_year_id')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field">
                        <label for="semester_id">Semester aktif</label>
                        <select id="semester_id" name="semester_id">
                            <option value="">Belum ditentukan</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->id }}" @selected((string) old('semester_id', $activeSemesterId ?? '') === (string) $semester->id)>
                                    {{ $semester->name }} · {{ $semester->academic_year_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('semester_id')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="module-form-actions">
                        <x-ui.button type="submit">Simpan periode aktif</x-ui.button>
                    </div>
                </form>
                @if ($academicYears->isEmpty())
                    <x-ui.alert type="info" title="Tahun ajaran belum tersedia">
                        Tambahkan data tahun ajaran melalui daftar di bawah sebelum memilih periode aktif.
                    </x-ui.alert>
                @endif
            @endif
            <div class="core-resource-list">
                @foreach ($activeGroup['tables'] as $table)
                    <a
                        class="core-resource-link {{ $table['available'] ? '' : 'is-unavailable' }}"
                        @if ($table['available'])
                            href="{{ route('modules.records.index', [$moduleKey, $table['key']]).'?group='.urlencode($activeGroupSlug) }}"
                        @else
                            aria-disabled="true"
                        @endif
                    >
                        <span class="core-resource-copy">
                            <strong>{{ $table['label'] }}</strong>
                            <small>{{ $table['available'] ? number_format($table['count'], 0, ',', '.').' data' : 'Data belum tersedia' }}</small>
                        </span>
                        <span class="core-resource-action">
                            @if ($table['available'])
                                <x-ui.status-badge :status="$table['editable'] ? 'active' : 'pending'">
                                    {{ $table['editable'] ? 'Kelola' : 'Lihat saja' }}
                                </x-ui.status-badge>
                            @endif
                            <span aria-hidden="true">→</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <section class="panel">
            <x-ui.empty-state
                title="Kelompok data belum tersedia"
                description="Tidak ada data yang dapat ditampilkan pada kelompok ini."
            />
        </section>
    @endif
@endsection
