<aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi utama">
    <a class="brand" href="{{ route('home') }}" aria-label="SintesaDigital, beranda">
        <span class="brand-mark" aria-hidden="true">S</span>
        <span class="brand-copy"><strong>SINTESA</strong><small>DIGITAL</small></span>
    </a>
    <nav class="sidebar-nav">
        <span class="nav-caption">RUANG KERJA</span>
        <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" aria-label="Beranda" title="Beranda" @if (request()->routeIs('home')) aria-current="page" @endif>
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
            <span class="nav-link-label">Beranda</span>
        </a>
        @if (auth()->user()->roles()->where('name', 'Administrator')->where('roles.is_active', true)->exists())
            <a class="nav-link {{ request()->routeIs('modules.*') && request()->route('module') === 'core' ? 'is-active' : '' }}" href="{{ route('modules.show', 'core') }}" aria-label="Data dasar" title="Data dasar" @if (request()->routeIs('modules.*') && request()->route('module') === 'core') aria-current="page" @endif>
                <x-ui.module-icon :name="config('modules.domains.core.icon')" class="sidebar-module-icon" />
                <span class="nav-link-label">Data dasar</span>
            </a>
            <span class="nav-caption">MODUL AKTIF</span>
            @php($enabledModuleKeys = \Illuminate\Support\Facades\DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('school_modules.is_enabled', true)
                ->pluck('modules.module_key')
                ->all())
            @foreach (config('modules.domains') as $key => $module)
                @if ($key !== 'core' && $key !== 'system' && in_array($key, $enabledModuleKeys, true))
                    <a class="nav-link {{ request()->routeIs('modules.*') && request()->route('module') === $key ? 'is-active' : '' }}" href="{{ route('modules.show', $key) }}" aria-label="{{ $module['name'] }}" title="{{ $module['name'] }}" @if (request()->routeIs('modules.*') && request()->route('module') === $key) aria-current="page" @endif>
                        <x-ui.module-icon :name="$module['icon'] ?? 'grid'" class="sidebar-module-icon" />
                        <span class="nav-link-label">{{ $module['name'] }}</span>
                    </a>
                @endif
            @endforeach
            <span class="nav-caption">ADMINISTRASI</span>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}" href="{{ route('settings.index') }}" aria-label="Pengaturan" title="Pengaturan" @if (request()->routeIs('settings.*')) aria-current="page" @endif>
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a7.8 7.8 0 0 1-1.8 1l-.3 1.8h-2.8l-.3-1.8a7.8 7.8 0 0 1-1.8-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a7.8 7.8 0 0 1 1.8-1l.3-1.8h2.8l.3 1.8a7.8 7.8 0 0 1 1.8 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2z"/></svg>
                <span class="nav-link-label">Pengaturan</span>
            </a>
        @endif
    </nav>
    <div class="sidebar-account">
        <span class="avatar avatar-small" aria-hidden="true">{{ mb_substr(auth()->user()?->name ?? 'S', 0, 1) }}</span>
        <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
    </div>
</aside>
