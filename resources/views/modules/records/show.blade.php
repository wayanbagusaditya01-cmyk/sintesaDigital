@extends('layouts.app')

@section('title', $resource['label'])

@section('content')
    @include('partials.page-header', [
        'title' => $resource['label'],
        'description' => 'Rincian data dari modul '.$module['name'].'.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Modul sekolah', 'url' => route('modules.index')],
            ['label' => $module['name'], 'url' => route('modules.show', $moduleKey)],
            ['label' => $resource['label'], 'url' => route('modules.records.index', [$moduleKey, $resource['table']])],
            ['label' => 'Rincian'],
        ],
        'actions' => $editable
            ? new \Illuminate\Support\HtmlString('<a class="button" href="'.route('modules.records.edit', [$moduleKey, $resource['table'], $recordKey]).'">Ubah data</a>')
            : null,
    ])

    <section class="panel record-detail">
        @if (! $editable)
            <x-ui.alert type="info" title="Data hanya dapat dilihat">Data riwayat dan proses dikelola melalui alur kerja modul terkait.</x-ui.alert>
        @endif
        <dl class="detail-grid">
            @foreach ($fields as $field)
                <div class="detail-item">
                    <dt>{{ $field['label'] }}</dt>
                    <dd>
                        @if ($field['value'] === null || $field['value'] === '')
                            <span class="text-muted">—</span>
                        @elseif ($field['json'])
                            <pre>{{ is_string($field['value']) ? json_encode(json_decode($field['value'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : json_encode($field['value'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        @elseif ($field['type_name'] === 'date')
                            {{ \Illuminate\Support\Carbon::parse($field['value'])->format(config('app.date_format', 'd/m/Y')) }}
                        @elseif (in_array($field['type_name'], ['datetime', 'timestamp'], true))
                            {{ \Illuminate\Support\Carbon::parse($field['value'])->format(config('app.date_format', 'd/m/Y').' H:i') }}
                        @else
                            {{ $field['value'] }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
        <div class="record-detail-footer">
            <x-ui.button :href="route('modules.records.index', [$moduleKey, $resource['table']])" variant="secondary">Kembali ke daftar data</x-ui.button>
        </div>
    </section>
@endsection
