@extends('layouts.app')

@section('title', 'Modul sekolah')

@section('content')
    @include('partials.page-header', [
        'title' => 'Modul sekolah',
        'description' => 'Kelola data berdasarkan bidang kerja. Data teknis dan riwayat hanya dapat dilihat.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Modul sekolah']],
    ])

    <div class="module-catalog">
        @foreach ($modules as $module)
            <a class="module-card panel" href="{{ route('modules.show', $module['key']) }}">
                <span class="module-card-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($module['name'], 0, 1)) }}</span>
                <span class="module-card-copy">
                    <strong>{{ $module['name'] }}</strong>
                    <small>{{ $module['description'] }}</small>
                </span>
                <span class="module-card-count">{{ $module['available_count'] }} dari {{ $module['table_count'] }} tabel tersedia</span>
                <span class="module-card-arrow" aria-hidden="true">→</span>
            </a>
        @endforeach
    </div>
@endsection
