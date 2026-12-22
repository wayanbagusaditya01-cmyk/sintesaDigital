@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    @include('partials.page-header', [
        'title' => 'Pengaturan',
        'description' => 'Kelola konfigurasi sekolah dan operasional dari satu tempat.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'Pengaturan']],
    ])

    <div class="settings-grid">
        @foreach ($sections as $key => $section)
            <a class="panel settings-card" href="{{ route('settings.show', $key) }}">
                <span class="settings-card-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($section['title'], 0, 1)) }}</span>
                <span class="settings-card-copy">
                    <strong>{{ $section['title'] }}</strong>
                    <small>{{ $section['description'] }}</small>
                </span>
                <span class="settings-card-arrow" aria-hidden="true">→</span>
            </a>
        @endforeach
    </div>

    <section class="panel settings-personal">
        <div class="section-heading">
            <div><h2>Pengaturan pribadi</h2><p>Preferensi dan keamanan akun Anda.</p></div>
        </div>
        <div class="settings-links">
            <a class="button button-secondary" href="{{ route('profile.edit') }}">Profil saya</a>
            <a class="button button-secondary" href="{{ route('profile.security') }}">Keamanan akun</a>
        </div>
    </section>
@endsection
