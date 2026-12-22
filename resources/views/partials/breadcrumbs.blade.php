@props(['items' => []])

@if (count($items))
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        @foreach ($items as $item)
            @if (! $loop->last && ! empty($item['url']))
                <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @else
                <span @if ($loop->last) aria-current="page" @endif>{{ $item['label'] }}</span>
            @endif
            @unless ($loop->last)<span class="breadcrumb-separator" aria-hidden="true">/</span>@endunless
        @endforeach
    </nav>
@endif
