<nav class="record-subpage-navigation record-subpage-navigation-internships" aria-label="Halaman modul PKL">
    <div>
        <strong>Operasional PKL</strong>
        <span>Kelola periode, mitra, peserta, kegiatan, dan penilaian praktik.</span>
    </div>
    <div class="record-subpage-links">
        @foreach ([
            'placements' => 'Penempatan',
            'periods' => 'Periode',
            'places' => 'Tempat Praktik',
            'mentors' => 'Pembimbing',
            'attendance' => 'Presensi',
            'journals' => 'Jurnal',
            'grades' => 'Penilaian',
        ] as $key => $label)
            <a href="{{ route('modules.internships.index', $key) }}"
                @if (($page ?? null) === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
</nav>
