@props(['status' => 'diproses'])

<span {{ $attributes->class(['status-badge', 'status-'.\Illuminate\Support\Str::slug($status)]) }}>{{ $slot->isEmpty() ? $status : $slot }}</span>
