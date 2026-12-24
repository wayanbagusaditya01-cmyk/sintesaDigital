<div class="module-domain-shortcuts">
    @foreach ($shortcuts as $shortcut)
        <a class="module-domain-shortcut" href="{{ route('modules.records.index', [$moduleKey, $shortcut['table']]) }}">
            <span class="module-domain-shortcut-icon">{{ $shortcut['icon'] }}</span>
            <span class="module-domain-shortcut-copy">
                <strong>{{ $shortcut['label'] }}</strong>
                <small>{{ $shortcut['note'] }}</small>
            </span>
            <span class="module-domain-shortcut-arrow" aria-hidden="true">→</span>
        </a>
    @endforeach
</div>
