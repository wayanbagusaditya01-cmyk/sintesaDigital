@extends('layouts.app')

@section('title', 'Beranda PKL')

@section('content')
    @include('partials.page-header', [
        'title' => 'Beranda PKL',
        'description' => 'Pantau periode praktik, penempatan siswa, presensi, dan jurnal pembimbingan.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'PKL'],
        ],
    ])

    <section class="module-domain-welcome internship-welcome panel">
        <div>
            <span class="module-domain-eyebrow">RUANG KERJA PRAKTIK KERJA LAPANGAN</span>
            <h2>Kelola pelaksanaan PKL</h2>
            <p>Ringkasan operasional penempatan dan pembimbingan siswa di tempat praktik.</p>
        </div>
        <div class="module-domain-period-card">
            <span>Periode aktif</span>
            @if ($activePeriod)
                <strong>{{ $activePeriod->name }}</strong>
                <small>
                    {{ $activePeriod->starts_on ? \Illuminate\Support\Carbon::parse($activePeriod->starts_on)->format(config('app.date_format', 'd/m/Y')) : 'Tanggal belum ditentukan' }}
                    –
                    {{ $activePeriod->ends_on ? \Illuminate\Support\Carbon::parse($activePeriod->ends_on)->format(config('app.date_format', 'd/m/Y')) : 'Tanggal belum ditentukan' }}
                </small>
            @else
                <strong>Belum ada periode aktif</strong>
                <a href="{{ route('modules.records.index', ['internships', 'pkl_periods']) }}">Kelola periode <span aria-hidden="true">→</span></a>
            @endif
        </div>
    </section>

    <section class="module-domain-stats-grid" aria-label="Ringkasan PKL">
        <x-ui.stat-card label="Penempatan aktif" :value="$stats['placements']" note="Siswa dalam periode berjalan" icon="01" />
        <x-ui.stat-card label="Tempat praktik aktif" :value="$stats['activePlaces']" note="Mitra yang dapat dipilih" icon="02" />
        <x-ui.stat-card label="Jurnal menunggu review" :value="$stats['pendingJournals']" note="Perlu ditinjau pembimbing" icon="03" />
        <x-ui.stat-card label="Presensi hari ini" :value="$stats['attendanceToday']" note="Catatan presensi PKL" icon="04" />
    </section>

    <div class="module-domain-grid">
        <section class="panel module-domain-panel">
            <div class="section-heading">
                <div>
                    <h2>Jurnal perlu ditinjau</h2>
                    <p>Kiriman terbaru yang menunggu tanggapan pembimbing.</p>
                </div>
                <a class="module-domain-text-link" href="{{ route('modules.records.index', ['internships', 'pkl_journal_entries']) }}">Semua jurnal <span aria-hidden="true">→</span></a>
            </div>
            @if ($journalQueue->isNotEmpty())
                <div class="module-domain-list">
                    @foreach ($journalQueue as $journal)
                        <a class="module-domain-list-row" href="{{ route('modules.records.show', ['internships', 'pkl_journal_entries', $journal->id]) }}">
                            <span class="module-domain-list-icon" aria-hidden="true">J</span>
                            <span class="module-domain-list-copy">
                                <strong>{{ $journal->title }}</strong>
                                <small>{{ $journal->student_name !== '' ? $journal->student_name : 'Siswa' }} · {{ $journal->place_name }} · {{ \Illuminate\Support\Carbon::parse($journal->activity_date)->format(config('app.date_format', 'd/m/Y')) }}</small>
                            </span>
                            <span class="module-domain-list-arrow" aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state title="Tidak ada jurnal yang menunggu" description="Jurnal baru yang dikirim siswa akan muncul di sini." />
            @endif
        </section>

        <section class="panel module-domain-panel">
            <div class="section-heading">
                <div>
                    <h2>Akses cepat</h2>
                    <p>Langsung menuju data utama program PKL.</p>
                </div>
            </div>
            @include('modules.partials.shortcuts', ['moduleKey' => $moduleKey, 'shortcuts' => $shortcuts])
        </section>
    </div>

    <section class="panel module-domain-panel module-domain-bottom-panel">
        <div class="section-heading">
            <div>
                <h2>Penempatan terbaru</h2>
                <p>Penempatan yang paling baru dibuat atau diperbarui.</p>
            </div>
            <a class="module-domain-text-link" href="{{ route('modules.records.index', ['internships', 'pkl_placements']) }}">Semua penempatan <span aria-hidden="true">→</span></a>
        </div>
        @if ($recentPlacements->isNotEmpty())
            <div class="table-wrap">
                <table class="data-table module-domain-table">
                    <thead>
                        <tr>
                            <th scope="col">Siswa</th>
                            <th scope="col">Tempat praktik</th>
                            <th scope="col">Periode</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPlacements as $placement)
                            <tr>
                                <td>{{ $placement->student_name !== '' ? $placement->student_name : 'Siswa' }}</td>
                                <td>{{ $placement->place_name }}</td>
                                <td>{{ $placement->period_name }}</td>
                                <td><x-ui.status-badge :status="$placement->status">{{ \Illuminate\Support\Str::headline($placement->status) }}</x-ui.status-badge></td>
                                <td class="table-actions"><a class="button button-tertiary button-small" href="{{ route('modules.records.show', ['internships', 'pkl_placements', $placement->id]) }}">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-ui.empty-state title="Belum ada penempatan" description="Penempatan siswa akan muncul di sini setelah periode dan tempat praktik tersedia." />
        @endif
    </section>
@endsection
