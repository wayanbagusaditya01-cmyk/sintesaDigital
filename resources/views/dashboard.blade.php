@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    @include('partials.page-header', [
        'title' => 'Beranda',
        'description' => 'Ringkasan lintas modul dan hal yang perlu diperhatikan.',
        'breadcrumbs' => [['label' => 'Beranda']],
    ])

    @if ($search !== '')
        <section class="panel search-results" aria-live="polite">
            <div class="section-heading">
                <div><h2>Hasil pencarian</h2><p>Modul aktif yang cocok dengan “{{ $search }}”.</p></div>
            </div>
            @forelse ($searchResults as $module)
                <div class="search-result"><strong>{{ $module->name }}</strong><span>{{ $module->description ?: 'Modul aktif sekolah' }}</span></div>
            @empty
                <x-ui.empty-state title="Tidak ada modul yang cocok" description="Coba kata kunci lain atau hapus pencarian." />
            @endforelse
        </section>
    @endif

    <section class="stats-grid" id="summary" aria-label="Ringkasan sekolah">
        @foreach ($stats as $stat)
            <x-ui.stat-card :label="$stat['label']" :value="$stat['value']" :note="$stat['note']" />
        @endforeach
    </section>

    <div class="dashboard-grid">
        <section class="panel" id="pending">
            <div class="section-heading">
                <div><h2>Tugas yang perlu ditindaklanjuti</h2><p>Antrean yang tercatat pada modul sekolah.</p></div>
            </div>
            @if (count($tasks))
                <ul class="task-list">
                    @foreach ($tasks as $task)
                        <li><span><strong>{{ $task['module'] }}</strong><small>Memerlukan pemeriksaan</small></span><x-ui.status-badge status="waiting">{{ number_format($task['count'], 0, ',', '.') }} item</x-ui.status-badge></li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty-state
                    :title="$stats[2]['value'] === null ? 'Antrean belum tersedia' : 'Tidak ada tugas tertunda'"
                    :description="$stats[2]['value'] === null ? 'Data antrean muncul setelah tabel modul terkait tersedia.' : 'Semua antrean yang tercatat sudah ditangani.'"
                />
            @endif
        </section>

        <section class="panel" id="activity">
            <div class="section-heading">
                <div><h2>Aktivitas terbaru</h2><p>Perubahan terbaru yang tercatat pada log.</p></div>
            </div>
            <x-ui.data-table
                :columns="[['key' => 'activity', 'label' => 'Aktivitas'], ['key' => 'actor', 'label' => 'Pengguna'], ['key' => 'module', 'label' => 'Modul'], ['key' => 'time', 'label' => 'Waktu']]"
                :rows="$activities"
                :empty-message="$stats[3]['value'] === null ? 'Log aktivitas belum tersedia' : 'Belum ada aktivitas tercatat'"
            />
        </section>
    </div>

    <div class="dashboard-grid dashboard-grid-bottom">
        <section class="panel" id="modules">
            <div class="section-heading">
                <div><h2>Modul aktif</h2><p>Modul yang diaktifkan dalam pengaturan sekolah.</p></div>
                <span class="section-count">{{ $modules->count() }}</span>
            </div>
            @if ($modules->isNotEmpty())
                <ul class="module-list">
                    @foreach ($modules as $module)
                        <li><span class="module-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($module->name, 0, 1)) }}</span><span><strong>{{ $module->name }}</strong><small>{{ $module->description ?: 'Modul aktif sekolah' }}</small></span><x-ui.status-badge status="aktif">Aktif</x-ui.status-badge></li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty-state
                    :title="$moduleConfigurationAvailable ? 'Belum ada modul aktif' : 'Konfigurasi modul belum tersedia'"
                    description="Modul aktif akan ditampilkan di sini."
                />
            @endif
        </section>

        <section class="panel" id="announcements">
            <div class="section-heading">
                <div><h2>Pengumuman</h2><p>Informasi sekolah yang masih berlaku.</p></div>
            </div>
            @forelse ($announcements as $announcement)
                <article class="announcement-item">
                    <div class="announcement-date">{{ \Illuminate\Support\Carbon::parse($announcement->published_at)->format(config('app.date_format', 'd/m/Y')) }}</div>
                    <h3>{{ $announcement->title }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 180) }}</p>
                </article>
            @empty
                <x-ui.empty-state
                    :title="$announcementAvailable ? 'Belum ada pengumuman aktif' : 'Data pengumuman belum tersedia'"
                    description="Pengumuman terbit akan muncul di bagian ini."
                />
            @endforelse
        </section>
    </div>
@endsection
