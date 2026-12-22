@props(['type' => 'success', 'message'])

<div {{ $attributes->class(['toast', 'toast-'.$type]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}" data-toast>
    <span>{{ $message }}</span>
    <button type="button" aria-label="Tutup notifikasi" data-dismiss>×</button>
</div>
