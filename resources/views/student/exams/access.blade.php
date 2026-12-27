@extends('layouts.app')

@section('title', 'Pemulihan Akses Ujian')

@section('content')
    @include('partials.page-header', [
        'title' => 'Pemulihan Akses Ujian',
        'description' => 'Lihat status permintaan dan ajukan pemulihan untuk sesi yang diblokir.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ujian Saya', 'url' => route('student.exams.index')],
            ['label' => 'Permintaan akses'],
        ],
    ])
    @if (session('success'))<x-ui.alert type="success">{{ session('success') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert type="error" title="Permintaan belum dapat dikirim">{{ $errors->first() }}</x-ui.alert>@endif
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>Sesi yang diblokir</h2><p>Guru atau administrator akan meninjau alasan pemulihan.</p></div></div>
        @forelse ($blockedAttempts as $attempt)
            <article class="student-exam-access-row">
                <span><strong>{{ $attempt->title }}</strong><small>{{ $attempt->subject_name }} · {{ $attempt->focus_violation_count }} pelanggaran fokus</small></span>
                <form method="post" action="{{ route('student.exams.access.store') }}" class="student-exam-access-form">
                    @csrf
                    <input type="hidden" name="attempt_id" value="{{ $attempt->attempt_id }}">
                    <label class="sr-only" for="reason-{{ $attempt->attempt_id }}">Alasan permintaan</label>
                    <input id="reason-{{ $attempt->attempt_id }}" name="reason" maxlength="2000" placeholder="Jelaskan alasan pemulihan akses" required>
                    <button class="button button-small" type="submit">Ajukan</button>
                </form>
            </article>
        @empty
            <x-ui.empty-state title="Tidak ada sesi yang perlu dipulihkan" description="Jika sesi ujian diblokir, permintaan pemulihan akan dapat diajukan di sini." />
        @endforelse
    </section>
    <section class="panel module-record-panel mt-4">
        <div class="section-heading"><div><h2>Riwayat permintaan</h2></div></div>
        @forelse ($requests as $item)
            <article class="student-exam-access-row">
                <span><strong>{{ $item->title }}</strong><small>{{ $item->subject_name }} · {{ $item->reason }}</small>@if ($item->decision_notes)<small>Catatan peninjau: {{ $item->decision_notes }}</small>@endif</span>
                <x-ui.status-badge :status="$item->status">{{ \Illuminate\Support\Str::headline($item->status) }}</x-ui.status-badge>
            </article>
        @empty
            <p class="text-muted">Belum ada permintaan akses.</p>
        @endforelse
    </section>
@endsection
