@extends('layouts.app')

@section('title', $resource['label'])

@section('content')
    @if ($moduleKey === 'student-affairs')
        <div class="student-affairs-admin">
        @include('modules.partials.student-affairs-admin-header', [
            'adminTitle' => $resource['label'],
            'adminDescription' => 'Kelola data '.$resource['label'].' dalam alur kerja administrasi Kesiswaan.',
            'adminEyebrow' => 'ADMINISTRASI KESISWAAN',
            'adminActions' => $resource['editable'] ? [['label' => 'Tambah data', 'url' => $createUrl]] : [],
        ])
    @else
        @include('partials.page-header', [
            'title' => $resource['label'],
            'description' => 'Data pada modul '.$module['name'].'.',
            'breadcrumbs' => [
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Ruang kerja', 'url' => route('modules.index')],
                ['label' => $module['name'], 'url' => $workspaceUrl],
                ['label' => $resource['label']],
            ],
            'actions' => $resource['editable']
                ? new \Illuminate\Support\HtmlString('<a class="button" href="'.$createUrl.'">Tambah data</a>')
                : null,
        ])
    @endif

    @include('modules.partials.record-subpages')

    <section class="panel module-record-panel">
        <div class="record-toolbar">
            <form class="record-search" method="get" action="{{ $resourceIndexUrl }}" role="search">
                <label class="sr-only" for="record-search">Cari {{ $resource['label'] }}</label>
                <input id="record-search" type="search" name="q" value="{{ $search }}" placeholder="Cari {{ mb_strtolower($resource['label']) }}...">
                <x-ui.button variant="secondary" type="submit">Cari</x-ui.button>
            </form>
            <span class="record-total">{{ number_format($records->total(), 0, ',', '.') }} data</span>
        </div>

        @if ($records->isNotEmpty())
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            @foreach ($columns as $column)
                                <th scope="col">{{ $column['label'] }}</th>
                            @endforeach
                            <th scope="col"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                @foreach ($columns as $column)
                                    @php($value = data_get($record, 'display_values.'.$column['name'], data_get($record, $column['name'])))
                                    <td>
                                        @if ($value === null)
                                            <span class="text-muted">—</span>
                                        @elseif ($column['is_boolean'])
                                            {{ $value ? 'Ya' : 'Tidak' }}
                                        @elseif ($column['type_name'] === 'date')
                                            {{ \Illuminate\Support\Carbon::parse($value)->format(config('app.date_format', 'd/m/Y')) }}
                                        @elseif (in_array($column['type_name'], ['datetime', 'timestamp'], true))
                                            {{ \Illuminate\Support\Carbon::parse($value)->format(config('app.date_format', 'd/m/Y').' H:i') }}
                                        @else
                                            {{ \Illuminate\Support\Str::limit(is_scalar($value) ? (string) $value : json_encode($value), 90) }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="table-actions">
                                    <a class="button button-tertiary button-small" href="{{ route('modules.records.show', [$moduleKey, $resource['table'], $record->{$primaryKey}]).($workspaceGroup ? '?group='.urlencode($workspaceGroup) : '') }}">Lihat</a>
                                    @if ($resource['editable'])
                                        <a class="button button-secondary button-small" href="{{ route('modules.records.edit', [$moduleKey, $resource['table'], $record->{$primaryKey}]).($workspaceGroup ? '?group='.urlencode($workspaceGroup) : '') }}">Ubah</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $records->links() }}</div>
        @else
            <x-ui.empty-state
                :title="$search !== '' ? 'Data tidak ditemukan' : 'Belum ada data'"
                :description="$search !== '' ? 'Ubah kata kunci pencarian lalu coba kembali.' : 'Data akan muncul di bagian ini.'"
            />
        @endif
    </section>
    @if ($moduleKey === 'student-affairs')
        </div>
    @endif
@endsection
