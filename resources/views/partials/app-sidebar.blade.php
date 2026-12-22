<aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi utama">
    <a class="brand" href="{{ route('home') }}">
        <span class="brand-mark" aria-hidden="true">S</span>
        <span><strong>SINTESA</strong><small>DIGITAL</small></span>
    </a>
    <nav class="sidebar-nav">
        <span class="nav-caption">RUANG KERJA</span>
        <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
            Beranda
        </a>
        <span class="nav-caption">MODUL SEKOLAH</span>
        @php($enabledModuleKeys = \Illuminate\Support\Facades\DB::table('modules')
            ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
            ->where('school_modules.is_enabled', true)
            ->pluck('modules.module_key')
            ->all())
        @foreach (config('modules.domains') as $key => $module)
            @if (in_array($key, $enabledModuleKeys, true))
            <a class="nav-link {{ request()->routeIs('modules.*') && request()->route('module') === $key ? 'is-active' : '' }}" href="{{ route('modules.show', $key) }}">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 4h6v6H4zm10 0h6v6h-6zM4 14h6v6H4zm10 0h6v6h-6z"/></svg>
                {{ $module['name'] }}
            </a>
            @endif
        @endforeach
        @if (auth()->user()->roles()->where('name', 'Administrator')->where('roles.is_active', true)->exists())
            <span class="nav-caption">ADMINISTRASI</span>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}" href="{{ route('settings.index') }}">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a7.8 7.8 0 0 1-1.8 1l-.3 1.8h-2.8l-.3-1.8a7.8 7.8 0 0 1-1.8-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a7.8 7.8 0 0 1 1.8-1l.3-1.8h2.8l.3 1.8a7.8 7.8 0 0 1 1.8 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2z"/></svg>
                Pengaturan
            </a>
        @endif
        <span class="nav-caption">AKUN SAYA</span>
        <a class="nav-link {{ request()->routeIs('profile.edit') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}">
            <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            Profil saya
        </a>
        <a class="nav-link {{ request()->routeIs('profile.security') ? 'is-active' : '' }}" href="{{ route('profile.security') }}">
            <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
            Keamanan akun
        </a>
    </nav>
    <div class="sidebar-account">
        <span class="avatar avatar-small" aria-hidden="true">{{ mb_substr(auth()->user()?->name ?? 'S', 0, 1) }}</span>
        <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
    </div>
</aside>
