@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'size' => 'default',
    'disabled' => false,
])

@php($classes = 'button button-'.$variant.($size === 'small' ? ' button-small' : ''))

@if ($href && ! $disabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
