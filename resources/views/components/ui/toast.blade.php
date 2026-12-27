@props(['type' => 'success', 'title' => null, 'message', 'autohide' => true])

<div {{ $attributes->class(['toast', 'toast-'.$type]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}" data-toast @if ($autohide) data-toast-autohide @endif>
    <span class="toast-icon" aria-hidden="true">{{ ['success' => '✓', 'warning' => '!', 'error' => '×', 'info' => 'i'][$type] ?? 'i' }}</span>
    <span class="toast-copy">
        @if ($title)<strong>{{ $title }}</strong>@endif
        <span>{{ $message }}</span>
    </span>
    <button type="button" aria-label="Tutup notifikasi" data-dismiss>×</button>
</div>
