@props(['columns', 'rows', 'emptyMessage' => 'Belum ada data untuk ditampilkan.'])

<div {{ $attributes->class(['table-wrap']) }}>
    @if (count($rows))
        <table class="data-table">
            <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column['label'] }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>@foreach ($columns as $column)<td>{{ data_get($row, $column['key']) }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    @else
        <x-ui.empty-state :title="$emptyMessage" />
    @endif
</div>
