@props(['name', 'label' => 'Pilih berkas', 'accept' => null, 'hint' => null, 'multiple' => false])

<div {{ $attributes->class(['file-upload']) }}>
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}{{ $multiple ? '[]' : '' }}" type="file" @if ($accept) accept="{{ $accept }}" @endif @if ($multiple) multiple @endif aria-describedby="{{ $name }}-hint">
    <small id="{{ $name }}-hint">{{ $hint ?? 'Pilih berkas dari perangkat Anda.' }}</small>
</div>
