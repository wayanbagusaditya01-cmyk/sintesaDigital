<aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi utama">
    <a class="brand" href="{{ route('home') }}">
        <span class="brand-mark" aria-hidden="true">S</span>
        <span><strong>SINTESA</strong><small>DIGITAL</small></span>
    </a>
    <nav class="sidebar-nav">
        <span class="nav-caption">WORKSPACE</span>
        <a class="nav-link is-active" href="{{ route('home') }}" aria-current="page">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
            Beranda
        </a>
        <span class="nav-caption">RINGKASAN</span>
        <a class="nav-link" href="#summary">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z"/></svg>
            Ikhtisar
        </a>
        <a class="nav-link" href="#pending">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M8 3h8l4 4v14H4V3zm1 8h6m-6 4h6m-6 4h3"/></svg>
            Tugas tertunda
        </a>
        <a class="nav-link" href="#activity">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
            Aktivitas
        </a>
        <a class="nav-link" href="#modules">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 4h6v6H4zm10 0h6v6h-6zM4 14h6v6H4zm10 0h6v6h-6z"/></svg>
            Modul sekolah
        </a>
    </nav>
    <div class="sidebar-account">
        <span class="avatar avatar-small" aria-hidden="true">{{ mb_substr(auth()->user()?->name ?? 'S', 0, 1) }}</span>
        <span><strong>{{ auth()->user()?->name ?? 'Workspace sekolah' }}</strong><small>{{ auth()->check() ? 'Akun aktif' : 'SintesaDigital' }}</small></span>
    </div>
</aside>
