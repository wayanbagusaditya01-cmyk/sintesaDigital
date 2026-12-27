@extends('layouts.app')

@section('title', 'Ruang kerja')

@section('content')
    @include('partials.page-header', [
        'title' => 'Ruang kerja',
        'description' => 'Pilih ruang kerja yang ingin dibuka.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Ruang kerja']],
    ])

    <div class="module-catalog">
        @foreach ($modules as $module)
            <a class="module-card panel" href="{{ route('modules.show', $module['key']) }}">
                <x-ui.module-icon :name="$module['icon']" class="module-card-icon" />
                <span class="module-card-copy">
                    <strong>{{ $module['name'] }}</strong>
                    <small>{{ $module['description'] }}</small>
                </span>
                <span class="module-card-count">Buka ruang kerja</span>
                <span class="module-card-arrow" aria-hidden="true">→</span>
            </a>
        @endforeach
    </div>
@endsection
