<div class="toast-region" aria-live="polite" aria-relevant="additions text">
    @foreach (['success' => 'Berhasil', 'warning' => 'Perhatian', 'error' => 'Kesalahan', 'info' => 'Informasi'] as $type => $title)
        @if (session()->has($type))
            <x-ui.toast :type="$type" :title="$title" :message="session($type)" :autohide="$type !== 'error'" />
        @endif
    @endforeach
</div>
