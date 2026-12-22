<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Akun') · SintesaDigital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-shell">
    @include('partials.public-header')
    <main class="guest-content">
        @include('partials.flash-messages')
        @yield('content')
    </main>
    @include('partials.public-footer')
</body>
</html>
