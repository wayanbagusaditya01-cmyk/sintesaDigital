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
