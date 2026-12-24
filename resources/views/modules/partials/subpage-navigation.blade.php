<nav class="module-subpage-nav module-subpage-nav-{{ \Illuminate\Support\Str::slug($moduleKey) }}" aria-label="Subhalaman {{ mb_strtolower(config('modules.domains.'.$moduleKey.'.name')) }}">
    <div class="module-subpage-nav-heading">
        <div>
            <strong>Subhalaman modul</strong>
            <span>Setiap subhalaman data tetap tersedia di bawah area kerja asalnya.</span>
        </div>
    </div>
    <div class="module-subpage-nav-list">
        @foreach ($tableGroups as $group)
            <section class="module-subpage-group">
                <a class="module-subpage-group-heading" href="{{ route('modules.show', $moduleKey).'?group='.urlencode($group['slug']) }}">
                    <span>
                        <strong>{{ $group['name'] }}</strong>
                        <small>{{ $group['description'] ?: 'Area kerja modul.' }}</small>
                    </span>
                    <span class="module-subpage-count">{{ $group['tables']->count() }}<small>subhalaman</small></span>
                    <span aria-hidden="true">→</span>
                </a>
                <div class="core-resource-list module-subpage-resources">
                    @foreach ($group['tables'] as $table)
                        @if ($table['available'])
                            <a class="core-resource-link" href="{{ route('modules.records.index', [$moduleKey, $table['key']]).'?group='.urlencode($group['slug']) }}">
                                <span class="core-resource-copy">
                                    <strong>{{ $table['label'] }}</strong>
                                    <small>{{ number_format($table['count'], 0, ',', '.') }} data</small>
                                </span>
                                <span class="core-resource-action">
                                    <x-ui.status-badge :status="$table['editable'] ? 'active' : 'pending'">
                                        {{ $table['editable'] ? 'Kelola' : 'Lihat saja' }}
                                    </x-ui.status-badge>
                                    <span aria-hidden="true">→</span>
                                </span>
                            </a>
                        @else
                            <span class="core-resource-link is-unavailable" aria-disabled="true">
                                <span class="core-resource-copy">
                                    <strong>{{ $table['label'] }}</strong>
                                    <small>Data belum tersedia</small>
                                </span>
                            </span>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</nav>
