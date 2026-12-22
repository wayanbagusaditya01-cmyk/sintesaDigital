<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') · SintesaDigital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    @if (session()->has('success') || session()->has('warning') || session()->has('error') || session()->has('info'))
        <div class="auth-flash">
            @include('partials.flash-messages')
        </div>
    @endif
    @yield('content')
</body>
</html>
