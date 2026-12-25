<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-appearance-mode="{{ $appearanceSettings['mode'] ?? 'light' }}" data-appearance-theme="{{ $appearanceSettings['theme'] ?? 'default' }}" data-appearance-density="{{ $appearanceSettings['density'] ?? 'comfortable' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · SintesaDigital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --blue: {{ ($appearanceTheme['accent'] ?? '#3478ed') }};
            --blue-soft: {{ ($appearanceTheme['accent_soft'] ?? '#eaf1ff') }};
            --navy: {{ ($appearanceTheme['sidebar'] ?? '#172d50') }};
            --canvas: {{ ($appearanceSettings['mode'] ?? 'light') === 'dark' ? ($appearanceTheme['dark_canvas'] ?? '#111827') : ($appearanceTheme['canvas'] ?? '#f3f6fc') }};
            --appearance-dark-canvas: {{ ($appearanceTheme['dark_canvas'] ?? '#111827') }};
            --appearance-dark-surface: {{ ($appearanceTheme['dark_surface'] ?? '#1b2635') }};
        }
    </style>
</head>
<body class="app-shell">
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    @include('partials.app-sidebar')
    <div class="app-frame">
        @include('partials.app-header')
        <main class="page-content" id="main-content">
            @include('partials.flash-messages')
            @yield('content')
        </main>
        <footer class="app-footer">
            <span>© {{ now()->year }} SintesaDigital</span>
            <a href="#main-content">Kembali ke atas</a>
        </footer>
    </div>
</body>
</html>
