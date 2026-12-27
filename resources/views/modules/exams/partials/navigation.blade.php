@php
    $examMenu = [
        ['label' => 'Bank Soal', 'url' => route('modules.records.index', ['exams', 'questions']), 'active' => request()->routeIs('modules.records.*') && request()->route('table') === 'questions'],
        ['label' => 'Kartu Ujian', 'route' => 'modules.exams.cards'],
        ['label' => 'Kelola Ujian', 'route' => 'modules.exams.schedules'],
        ['label' => 'Pengawasan', 'route' => 'modules.exams.supervision'],
        ['label' => 'Buka Akses', 'route' => 'modules.exams.access-requests'],
        ['label' => 'Rekapitulasi', 'route' => 'modules.exams.recap'],
    ];
@endphp

<nav class="workspace-tabs exam-workspace-tabs" aria-label="Menu Ujian">
    @foreach ($examMenu as $item)
        <a
            href="{{ $item['url'] ?? route($item['route']) }}"
            @if ($item['active'] ?? request()->routeIs(($item['route'] ?? '').'*')) aria-current="page" @endif
        >{{ $item['label'] }}</a>
    @endforeach
</nav>
