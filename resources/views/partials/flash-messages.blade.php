@foreach (['success' => 'Berhasil', 'warning' => 'Perhatian', 'error' => 'Gagal', 'info' => 'Informasi'] as $type => $title)
    @if (session()->has($type))
        <x-ui.alert :type="$type" :title="$title" dismissible>{{ session($type) }}</x-ui.alert>
    @endif
@endforeach
