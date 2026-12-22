<details class="header-popover user-popover">
    <summary class="user-trigger">
        <span class="avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
        <span class="user-trigger-copy">
            <strong>{{ auth()->user()->name }}</strong>
            <small>{{ auth()->user()->email }}</small>
        </span>
        <svg class="chevron-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m7 10 5 5 5-5"/></svg>
    </summary>
    <section class="popover-panel user-panel" aria-label="Informasi akun">
        <div class="user-panel-heading">
            <span class="avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
        </div>
        <a class="popover-link" href="{{ route('profile.edit') }}">Profil dan preferensi</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="popover-link popover-logout" type="submit">Keluar</button>
        </form>
    </section>
</details>
