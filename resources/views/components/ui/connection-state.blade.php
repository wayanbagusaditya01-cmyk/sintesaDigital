@props(['title' => 'Koneksi terputus', 'description' => 'Periksa koneksi internet Anda, lalu muat ulang halaman.'])

<section {{ $attributes->class(['connection-state']) }} role="alert">
    <span class="error-symbol" aria-hidden="true">!</span>
    <h2>{{ $title }}</h2>
    <p>{{ $description }}</p>
    <x-ui.button data-reload>{{ __('Coba lagi') }}</x-ui.button>
</section>
