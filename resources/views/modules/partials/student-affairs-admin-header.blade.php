@php
    $adminActions = $adminActions ?? [];
    $adminMetrics = $adminMetrics ?? [];
@endphp
<section class="student-affairs-admin-hero">
    <div class="student-affairs-admin-hero-copy">
        <span class="student-affairs-admin-eyebrow">{{ $adminEyebrow ?? 'PORTAL ADMINISTRATOR · KESISWAAN' }}</span>
        <h1>{{ $adminTitle }}</h1>
        <p>{{ $adminDescription }}</p>
        @if ($adminActions !== [])
            <div class="student-affairs-admin-actions">
                @foreach ($adminActions as $action)
                    <a class="student-affairs-admin-action {{ $action['secondary'] ?? false ? 'is-secondary' : '' }}" href="{{ $action['url'] }}">
                        {{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
    @if ($adminMetrics !== [])
        <div class="student-affairs-admin-metrics" aria-label="Ringkasan Kesiswaan">
            @foreach ($adminMetrics as $metric)
                <div class="student-affairs-admin-metric">
                    <span>{{ $metric['label'] }}</span>
                    <strong>{{ $metric['value'] }}</strong>
                    @if (! empty($metric['note']))<small>{{ $metric['note'] }}</small>@endif
                </div>
            @endforeach
        </div>
    @endif
</section>
