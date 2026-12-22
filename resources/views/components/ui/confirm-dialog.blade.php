@props([
    'id',
    'title',
    'actionUrl' => null,
    'method' => 'POST',
    'confirmLabel' => 'Konfirmasi',
    'cancelLabel' => 'Batal',
    'variant' => 'danger',
])

<div {{ $attributes }}>
    <span data-dialog-trigger="{{ $id }}">{{ $trigger ?? '' }}</span>
    <dialog class="confirm-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
        <div class="confirm-dialog-content">
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <div class="confirm-dialog-copy">{{ $slot }}</div>
            <div class="confirm-dialog-actions">
                <form method="dialog"><button class="button button-secondary">{{ $cancelLabel }}</button></form>
                @if (isset($action))
                    {{ $action }}
                @elseif ($actionUrl)
                    <form method="POST" action="{{ $actionUrl }}">
                        @csrf
                        @if (strtoupper($method) !== 'POST') @method($method) @endif
                        <button class="button button-{{ $variant }}" type="submit">{{ $confirmLabel }}</button>
                    </form>
                @endif
            </div>
        </div>
    </dialog>
</div>
