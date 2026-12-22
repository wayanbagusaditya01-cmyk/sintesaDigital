@props(['notification'])

<article {{ $attributes->class(['notification-item', $notification->read_at ? 'is-read' : 'is-unread']) }}>
    <span class="notification-dot" aria-hidden="true"></span>
    <div>
        @php($actionScheme = parse_url($notification->action_url ?? '', PHP_URL_SCHEME))
        @if ($notification->action_url && ! str_starts_with($notification->action_url, '//') && (! $actionScheme || in_array(strtolower($actionScheme), ['http', 'https'], true)))
            <a class="notification-title" href="{{ $notification->action_url }}">{{ $notification->title }}</a>
        @else
            <strong class="notification-title">{{ $notification->title }}</strong>
        @endif
        <p>{{ $notification->body }}</p>
        <time datetime="{{ $notification->created_at }}">{{ \Illuminate\Support\Carbon::parse($notification->created_at)->diffForHumans() }}</time>
    </div>
</article>
