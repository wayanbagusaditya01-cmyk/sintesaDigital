<!DOCTYPE html>
<html lang="id" data-appearance-mode="{{ $appearanceSettings['mode'] }}" data-appearance-theme="{{ $appearanceSettings['theme'] }}" data-appearance-density="{{ $appearanceSettings['density'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · SintesaDigital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --blue: {{ $appearanceTheme['accent'] }};
            --blue-soft: {{ $appearanceTheme['accent_soft'] }};
            --navy: {{ $appearanceTheme['sidebar'] }};
            --canvas: {{ $appearanceTheme['canvas'] }};
            --appearance-dark-canvas: {{ $appearanceTheme['dark_canvas'] }};
            --appearance-dark-surface: {{ $appearanceTheme['dark_surface'] }};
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
