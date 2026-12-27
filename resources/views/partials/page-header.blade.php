@php($title = $title ?? '')
@php($description = $description ?? null)
@php($breadcrumbs = $breadcrumbs ?? [])
@php($actions = $actions ?? null)

<section class="page-heading">
    <div>
        @include('partials.breadcrumbs', ['items' => $breadcrumbs])
        <h1>{{ $title }}</h1>
        @if ($description)<p>{{ $description }}</p>@endif
    </div>
    @if ($actions)<div class="page-heading-actions">{{ $actions }}</div>@endif
</section>
