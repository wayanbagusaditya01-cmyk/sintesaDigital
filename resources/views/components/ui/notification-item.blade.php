@props(['notification'])

@if ($notification->type === 'pkl_cover_letter' && ! empty($notification->pkl_cover_letter_request_id))
    <details class="notification-workflow">
        <summary>
            <strong class="notification-title">{{ $notification->title }}</strong>
            <span>Klik untuk membuka ringkasan dan tindakan!</span>
            <time>{{ \Illuminate\Support\Carbon::parse($notification->created_at)->diffForHumans() }}</time>
        </summary>
        <div class="notification-workflow-content">
            <div class="notification-detail-grid">
                @foreach (preg_split('/\r\n|\r|\n/', trim($notification->body)) as $line)
                    @php($parts = explode(': ', $line, 2))
                    @if (count($parts) === 2)
                        <div><span>{{ $parts[0] }}</span><strong>{{ $parts[1] }}</strong></div>
                    @endif
                @endforeach
            </div>
            <aside class="notification-actions" aria-label="Tindakan pengajuan">
                <a href="{{ route('modules.internships.notifications.export', $notification->id) }}">Salin data (.xlsx)</a>
                @if (($notification->cover_letter_status ?? '') === 'submitted')
                    <form method="post" action="{{ route('modules.internships.notifications.action', $notification->id) }}">@csrf<input type="hidden" name="action" value="processing"><button type="submit">Surat sedang diproses</button></form>
                @elseif (($notification->cover_letter_status ?? '') === 'processing')
                    <form method="post" action="{{ route('modules.internships.notifications.action', $notification->id) }}">@csrf<input type="hidden" name="action" value="ready"><button type="submit">Surat sudah dapat diambil</button></form>
                @elseif (($notification->cover_letter_status ?? '') === 'ready')
                    <form method="post" enctype="multipart/form-data" action="{{ route('modules.internships.notifications.action', $notification->id) }}">@csrf<input type="hidden" name="action" value="send"><label>File surat .docx<input type="file" name="letter" accept=".docx" required></label><button type="submit">Kirim file surat .docx</button></form>
                @else
                    <span>File surat sudah dikirim</span>
                @endif
            </aside>
        </div>
    </details>
@else
<article {{ $attributes->class(['notification-item', $notification->read_at ? 'is-read' : 'is-unread', $notification->type === 'pkl_cover_letter' ? 'notification-cover-letter' : '']) }}>
    <span class="notification-dot" aria-hidden="true"></span>
    <div>
        @php($actionScheme = parse_url($notification->action_url ?? '', PHP_URL_SCHEME))
        @if ($notification->action_url && ! str_starts_with($notification->action_url, '//') && (! $actionScheme || in_array(strtolower($actionScheme), ['http', 'https'], true)))
            <a class="notification-title" href="{{ $notification->action_url }}">{{ $notification->title }}</a>
        @else
            <strong class="notification-title">{{ $notification->title }}</strong>
        @endif
        @if ($notification->type === 'pkl_cover_letter')
            <div class="notification-detail-grid">
                @foreach (preg_split('/\r\n|\r|\n/', trim($notification->body)) as $line)
                    @php($parts = explode(': ', $line, 2))
                    @if (count($parts) === 2)
                        <div><span>{{ $parts[0] }}</span><strong>{{ $parts[1] }}</strong></div>
                    @endif
                @endforeach
            </div>
        @else
            <p>{{ $notification->body }}</p>
        @endif
        <time datetime="{{ $notification->created_at }}">{{ \Illuminate\Support\Carbon::parse($notification->created_at)->diffForHumans() }}</time>
    </div>
</article>
@endif
