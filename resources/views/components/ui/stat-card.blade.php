@props(['label', 'value' => null, 'note' => null, 'icon' => null])

<article {{ $attributes->class(['stat-card']) }}>
    <div class="stat-card-top">
        <span class="stat-label">{{ $label }}</span>
        @if ($icon)<span class="stat-icon" aria-hidden="true">{{ $icon }}</span>@endif
    </div>
    <strong class="stat-value">{{ $value === null ? '—' : number_format((int) $value, 0, ',', '.') }}</strong>
    @if ($note)<span class="stat-note">{{ $note }}</span>@endif
</article>
