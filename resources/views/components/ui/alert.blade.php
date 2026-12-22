@props(['type' => 'info', 'title' => null, 'dismissible' => false])

<div {{ $attributes->class(['alert', 'alert-'.$type]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <span class="alert-icon" aria-hidden="true">{{ ['success' => '✓', 'warning' => '!', 'error' => '×', 'info' => 'i'][$type] ?? 'i' }}</span>
    <div class="alert-copy">
        @if ($title)<strong>{{ $title }}</strong>@endif
        <div>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button class="alert-dismiss" type="button" aria-label="Tutup pesan" data-dismiss>×</button>
    @endif
</div>
