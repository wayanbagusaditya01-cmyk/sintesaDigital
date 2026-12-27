@extends('layouts.app')

@section('title', $module['name'])

@section('content')
    @include('partials.page-header', [
        'title' => $module['name'],
        'description' => $module['description'],
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => $module['name']],
        ],
    ])

    <nav class="workspace-tabs" aria-label="Kelompok {{ mb_strtolower($module['name']) }}">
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
        <section class="panel module-group-workspace module-group-workspace-{{ \Illuminate\Support\Str::slug($moduleKey) }}">
            <div class="section-heading module-group-heading">
                <div>
                    <h2>{{ $activeGroup['name'] }}</h2>
                    @if ($activeGroup['description'])
                        <p>{{ $activeGroup['description'] }}</p>
                    @endif
                </div>
                <span class="section-count">{{ $activeGroup['tables']->count() }} subhalaman</span>
            </div>
            <div class="module-resource-grid module-resource-grid-{{ \Illuminate\Support\Str::slug($moduleKey) }}">
                @foreach ($activeGroup['tables'] as $table)
                    <a
                        class="module-resource-card {{ $table['available'] ? '' : 'is-unavailable' }}"
                        @if ($table['available'])
                            href="{{ route('modules.records.index', [$moduleKey, $table['key']]).'?group='.urlencode($activeGroupSlug) }}"
                        @else
                            aria-disabled="true"
                        @endif
                    >
                        <span class="module-resource-card-top">
                            <strong>{{ $table['label'] }}</strong>
                            <span aria-hidden="true">→</span>
                        </span>
                        <span class="module-resource-card-meta">
                            {{ $table['available'] ? number_format($table['count'], 0, ',', '.').' data' : 'Data belum tersedia' }}
                        </span>
                        <span class="module-resource-card-action">
                            {{ $table['available'] ? ($table['editable'] ? 'Buka pengelolaan' : 'Lihat data') : 'Belum tersedia' }}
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
