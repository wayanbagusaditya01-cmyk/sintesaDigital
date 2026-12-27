<header class="app-header">
    <button class="icon-button sidebar-collapse-toggle" type="button" aria-label="Ciutkan navigasi" title="Ciutkan navigasi" aria-controls="app-sidebar" aria-expanded="true" data-sidebar-collapse-toggle>
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16M4 12h16M4 19h16"/><path d="m9 8-3 4 3 4"/></svg>
    </button>
    <button class="icon-button sidebar-toggle" type="button" aria-label="Buka navigasi" aria-controls="app-sidebar" aria-expanded="false" data-sidebar-toggle>
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <a class="header-context" href="{{ route('home') }}">SintesaDigital <span>/</span> @yield('title', 'Beranda')</a>
    <form class="header-search" action="{{ route('home') }}" method="get" role="search">
        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
        <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Cari modul aktif..." aria-label="Cari modul aktif">
        <kbd>Enter</kbd>
    </form>
    <div class="header-actions">
        @include('partials.notification-menu')
        @include('partials.user-menu')
    </div>
</header>
