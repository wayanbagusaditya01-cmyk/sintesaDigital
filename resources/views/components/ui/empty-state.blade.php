@props(['title' => 'Belum ada data', 'description' => null, 'action' => null, 'href' => null])

<div {{ $attributes->class(['empty-state']) }}>
    <span class="empty-state-icon" aria-hidden="true">⌕</span>
    <h3>{{ $title }}</h3>
    @if ($description)<p>{{ $description }}</p>@endif
    @if ($action && $href)<x-ui.button :href="$href" variant="secondary" size="small">{{ $action }}</x-ui.button>@endif
</div>
