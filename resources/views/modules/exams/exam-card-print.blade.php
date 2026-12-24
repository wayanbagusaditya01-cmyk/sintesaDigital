@extends('layouts.app')

@section('title', 'Cetak Kartu Ujian')

@section('content')
    <section class="exam-print-page">
        <header class="exam-print-header">
            <div>
                <h1>{{ $school->name ?? 'Kartu Ujian' }}</h1>
                @if ($school?->address)<p>{{ $school->address }}</p>@endif
                @if ($schedule)<h2>{{ $schedule->title }}</h2>@endif
            </div>
            @if ($school?->logo_path)<img src="{{ asset('storage/'.$school->logo_path) }}" alt="Logo sekolah">@endif
        </header>
        <div class="exam-print-card-grid">
            @foreach ($cards as $card)
                <article class="exam-print-card">
                    <div class="exam-print-card-title"><strong>KARTU UJIAN</strong><span>{{ $schedule?->title ?? 'Ujian Online' }}</span></div>
                    <p><small>Nama</small><strong>{{ $card->student_name }}</strong></p>
                    <p><small>NIS</small><strong>{{ $card->student_number }}</strong></p>
                    @if ($schedule)
                        <p><small>Jadwal</small><strong>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d/m/Y H:i') }}</strong></p>
                        <p><small>Ruang</small><strong>{{ $roomByEnrollment[$card->enrollment_id] ?? 'Belum ditempatkan' }}</strong></p>
                    @endif
                    <div class="exam-print-token"><small>Token Akses</small><strong>{{ $card->token }}</strong></div>
                    <p class="exam-print-note">Simpan token ini dengan aman. Token hanya digunakan oleh pemilik kartu.</p>
                </article>
            @endforeach
        </div>
        <button class="button button-secondary no-print" type="button" onclick="window.print()">Cetak</button>
    </section>
@endsection
