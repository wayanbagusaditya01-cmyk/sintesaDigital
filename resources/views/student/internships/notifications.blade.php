@extends('layouts.app')
@section('title', 'Notifikasi PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Notifikasi PKL',
        'description' => 'Informasi tinjauan jurnal dan penerbitan nilai dari pembimbing.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('student.pkl.dashboard')], ['label' => 'Notifikasi']],
    ])
    @include('student.internships.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <div class="section-heading">
            <div><h2>Pesan PKL</h2><p>{{ number_format($unreadCount) }} belum dibaca</p></div>
            @if ($unreadCount)
                <form method="post" action="{{ route('student.pkl.notifications.read-all') }}">@csrf<button class="button button-secondary" type="submit">Tandai semua dibaca</button></form>
            @endif
        </div>
        <form method="get" class="filter-bar">
            <label class="filter-checkbox"><input type="checkbox" name="unread" value="1" @checked($unread)> Belum dibaca saja</label>
            <button class="button button-secondary" type="submit">Terapkan</button>
        </form>
        @forelse ($notifications as $notification)
            <article class="internship-notification {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                <div><strong>{{ $notification->title }}</strong><p>{{ $notification->body }}</p><small>{{ \Illuminate\Support\Carbon::parse($notification->created_at)->diffForHumans() }}</small></div>
                <form method="post" action="{{ route('student.pkl.notifications.read', $notification->id) }}">@csrf @method('PATCH')
                    <button class="button button-secondary button-small" type="submit">{{ $notification->action_url ? 'Buka' : ($notification->read_at ? 'Dibaca' : 'Tandai dibaca') }}</button>
                </form>
            </article>
        @empty
            <x-ui.empty-state title="Belum ada notifikasi" description="Pembaruan jurnal dan nilai dari pembimbing akan muncul di sini." />
        @endforelse
        {{ $notifications->links() }}
    </section>
@endsection
