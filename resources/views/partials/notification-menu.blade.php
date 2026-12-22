<details class="header-popover">
    <summary class="icon-button" aria-label="Buka notifikasi">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 13h4"/></svg>
        @if (($notifications ?? collect())->whereNull('read_at')->isNotEmpty())
            <span class="notification-count">{{ $notifications->whereNull('read_at')->count() }}</span>
        @endif
    </summary>
    <section class="popover-panel notification-panel" aria-label="Notifikasi terbaru">
        <div class="popover-heading"><strong>Notifikasi</strong><span>{{ ($notifications ?? collect())->count() }} terbaru</span></div>
        @forelse (($notifications ?? collect()) as $notification)
            <x-ui.notification-item :notification="$notification" />
        @empty
            <div class="popover-empty">Belum ada notifikasi untuk akun ini.</div>
        @endforelse
    </section>
</details>
