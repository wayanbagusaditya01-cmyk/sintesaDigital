@if ($moduleKey === 'exams')
    @include('modules.exams.partials.navigation')
@elseif ($groupSubpages['items']->count() > 1)
    <nav class="record-subpage-navigation record-subpage-navigation-{{ \Illuminate\Support\Str::slug($moduleKey) }}" aria-label="Subhalaman {{ $groupSubpages['name'] }}">
        <div>
            <strong>{{ $groupSubpages['name'] }}</strong>
            <span>Halaman terkait dalam area kerja {{ $module['name'] }}.</span>
        </div>
        <div class="record-subpage-links">
            @foreach ($groupSubpages['items'] as $subpage)
                <a
                    href="{{ route('modules.records.index', [$moduleKey, $subpage['table']]).($workspaceGroup ? '?group='.urlencode($workspaceGroup) : '') }}"
                    @if (request()->route('table') === $subpage['table']) aria-current="page" @endif
                >{{ $subpage['label'] }}</a>
            @endforeach
        </div>
    </nav>
@endif
