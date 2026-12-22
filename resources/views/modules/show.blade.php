@extends('layouts.app')

@section('title', $module['name'])

@section('content')
    @include('partials.page-header', [
        'title' => $module['name'],
        'description' => $module['description'],
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Modul sekolah', 'url' => route('modules.index')],
            ['label' => $module['name']],
        ],
    ])

    <section class="panel module-resource-panel">
        <div class="section-heading">
            <div>
                <h2>Data dalam modul</h2>
                <p>Data dikelompokkan berdasarkan fungsi agar lebih mudah ditemukan.</p>
            </div>
            <span class="section-count">{{ $tableGroups->sum(fn ($group) => $group['tables']->count()) }}</span>
        </div>
        <div class="module-groups">
            @foreach ($tableGroups as $group)
                <section class="module-group">
                    <div class="section-heading">
                        <div>
                            <h3>{{ $group['name'] }}</h3>
                            <p>{{ $group['tables']->count() }} tabel</p>
                        </div>
                    </div>
                    <div class="resource-grid">
                        @foreach ($group['tables'] as $table)
                            <a
                                class="resource-card {{ $table['available'] ? '' : 'is-unavailable' }}"
                                @if ($table['available']) href="{{ route('modules.records.index', [$moduleKey, $table['key']]) }}" @else aria-disabled="true" @endif
                            >
                                <span class="resource-card-main">
                                    <strong>{{ $table['label'] }}</strong>
                                    <small>{{ $table['key'] }}</small>
                                </span>
                                <span class="resource-card-meta">
                                    @if ($table['available'])
                                        <span>{{ number_format($table['count']) }} data</span>
                                        <x-ui.status-badge :status="$table['editable'] ? 'active' : 'pending'">
                                            {{ $table['editable'] ? 'Kelola' : 'Lihat' }}
                                        </x-ui.status-badge>
                                    @else
                                        <x-ui.status-badge status="inactive">Migrasi belum dijalankan</x-ui.status-badge>
                                    @endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </section>
@endsection
