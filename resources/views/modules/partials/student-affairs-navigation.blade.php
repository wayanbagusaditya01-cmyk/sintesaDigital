<nav class="record-subpage-navigation record-subpage-navigation-student-affairs" aria-label="Halaman modul Kesiswaan">
    <div>
        <strong>Operasional Kesiswaan</strong>
        <span>Kelola kehadiran, izin, pembinaan, konseling, kegiatan, tugas, dan informasi siswa.</span>
    </div>
    <div class="record-subpage-links">
        @foreach ($tableGroups as $group)
            @php($firstTable = $group['tables']->firstWhere('available', true))
            @if ($firstTable)
                <a href="{{ route('modules.records.index', [$moduleKey, $firstTable['key']]).'?group='.urlencode($group['slug']) }}">
                    {{ $group['name'] }}
                </a>
            @endif
        @endforeach
    </div>
</nav>
