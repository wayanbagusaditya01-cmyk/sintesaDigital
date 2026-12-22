@props([
    'name',
    'label',
    'id' => null,
    'hint' => null,
    'required' => false,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'autocomplete' => null,
])

@php($fieldId = $id ?? $name)
<div {{ $attributes->class(['form-field']) }}>
    <label for="{{ $fieldId }}">{{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif</label>
    @if (isset($control))
        {{ $control }}
    @else
        <input
            id="{{ $fieldId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($required) required @endif
            @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $fieldId }}-error"
            @elseif ($hint) aria-describedby="{{ $fieldId }}-hint" @endif
        >
    @endif
    @if ($hint && ! $errors->has($name))<small class="field-hint" id="{{ $fieldId }}-hint">{{ $hint }}</small>@endif
    @error($name)<small class="field-error" id="{{ $fieldId }}-error">{{ $message }}</small>@enderror
</div>
