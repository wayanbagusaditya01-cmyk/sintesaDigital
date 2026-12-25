@extends('layouts.app')

@section('title', $record ? 'Ubah '.$resource['label'] : 'Tambah '.$resource['label'])

@section('content')
    @if ($moduleKey === 'student-affairs')
        <div class="student-affairs-admin">
        @include('modules.partials.student-affairs-admin-header', [
            'adminTitle' => $record ? 'Ubah '.$resource['label'] : 'Tambah '.$resource['label'],
            'adminDescription' => 'Lengkapi data '.$resource['label'].' sesuai proses administrasi Kesiswaan.',
            'adminEyebrow' => 'FORMULIR ADMINISTRASI KESISWAAN',
            'adminActions' => [['label' => 'Kembali ke daftar', 'url' => $resourceIndexUrl, 'secondary' => true]],
        ])
    @else
        @include('partials.page-header', [
            'title' => $record ? 'Ubah '.$resource['label'] : 'Tambah '.$resource['label'],
            'description' => 'Formulir data untuk '.$module['name'].'.',
            'breadcrumbs' => [
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Ruang kerja', 'url' => route('modules.index')],
                ['label' => $module['name'], 'url' => $workspaceUrl],
                ['label' => $resource['label'], 'url' => $resourceIndexUrl],
                ['label' => $record ? 'Ubah' : 'Tambah'],
            ],
        ])
    @endif

    @include('modules.partials.record-subpages')

    <section class="panel module-form-panel">
        @if ($errors->has('record'))
            <x-ui.alert type="error" title="Data tidak dapat disimpan">{{ $errors->first('record') }}</x-ui.alert>
        @endif
        <form method="post" action="{{ $formAction }}" class="module-form">
            @csrf
            @if ($record) @method('PUT') @endif
            @foreach ($fields as $field)
                <div class="form-field">
                    <label for="field-{{ $field['name'] }}">
                        {{ $field['label'] }}
                        @if ($field['required'])<span class="required-mark" aria-label="wajib diisi">*</span>@endif
                    </label>

                    @if ($field['foreign'])
                        <select id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" @required($field['required']) aria-invalid="{{ $errors->has($field['name']) ? 'true' : 'false' }}">
                            @if (! $field['required'])<option value="">Tidak dipilih</option>@else<option value="">Pilih {{ mb_strtolower($field['label']) }}</option>@endif
                            @foreach ($field['foreign']['rows'] as $option)
                                <option value="{{ $option['value'] }}" @selected((string) old($field['name'], $field['value']) === (string) $option['value'])>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    @elseif ($field['type'] === 'boolean')
                        <input type="hidden" name="{{ $field['name'] }}" value="0">
                        <label class="switch-field" for="field-{{ $field['name'] }}">
                            <input id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" type="checkbox" value="1" @checked((bool) old($field['name'], $field['value']))>
                            <span>Aktif</span>
                        </label>
                    @elseif (in_array($field['type'], ['textarea', 'json'], true))
                        <textarea id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" rows="{{ $field['type'] === 'json' ? 7 : 4 }}" @required($field['required']) aria-invalid="{{ $errors->has($field['name']) ? 'true' : 'false' }}">{{ old($field['name'], $field['value']) }}</textarea>
                    @else
                        <input
                            id="field-{{ $field['name'] }}"
                            name="{{ $field['name'] }}"
                            type="{{ $field['type'] === 'decimal' ? 'number' : $field['type'] }}"
                            value="{{ old($field['name'], $field['value']) }}"
                            @if ($field['type'] === 'decimal') step="any" @endif
                            @if ($field['length']) maxlength="{{ $field['length'] }}" @endif
                            @required($field['required'])
                            aria-invalid="{{ $errors->has($field['name']) ? 'true' : 'false' }}"
                        >
                    @endif

                    @error($field['name'])<small class="field-error">{{ $message }}</small>@enderror
                    @if ($field['foreign'] && $field['foreign']['rows'] === [])
                        <small class="field-hint">Tambahkan data referensi di modul terkait terlebih dahulu.</small>
                    @endif
                </div>
            @endforeach

            <div class="module-form-actions">
                <x-ui.button :href="$resourceIndexUrl" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit">{{ $record ? 'Simpan perubahan' : 'Simpan data' }}</x-ui.button>
            </div>
        </form>
    </section>
    @if ($moduleKey === 'student-affairs')
        </div>
    @endif
@endsection
