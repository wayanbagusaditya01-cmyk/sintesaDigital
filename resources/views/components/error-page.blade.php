@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ $title }} · SintesaDigital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="error-shell">
    <main class="error-content">
        <a class="brand error-brand" href="{{ auth()->check() ? route('home') : route('login') }}">
            <span class="brand-mark" aria-hidden="true">S</span>
            <span><strong>SINTESA</strong><small>DIGITAL</small></span>
        </a>
        <div class="error-illustration" aria-hidden="true"><span>!</span></div>
        <p class="error-code">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p class="error-message">{{ $message }}</p>
        <x-ui.button :href="auth()->check() ? route('home') : route('login')">Kembali ke beranda</x-ui.button>
    </main>
    <footer class="error-footer">© {{ now()->year }} SintesaDigital</footer>
</body>
</html>
