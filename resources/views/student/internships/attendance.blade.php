@extends('layouts.app')
@section('title', 'Presensi PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Presensi PKL',
        'description' => 'Absensi masuk dan pulang menggunakan lokasi GPS tempat praktik. Akurasi maksimal 100 meter.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('student.pkl.dashboard')], ['label' => 'Presensi']],
    ])
    @include('student.internships.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    @if ($errors->any()) <x-ui.alert type="error">{{ $errors->first() }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        @if ($placement)
            <div class="section-heading"><div><h2>{{ $placement->place_name }}</h2><p>{{ $placement->place_address }}</p></div></div>
            <p>Jadwal: masuk {{ substr((string) $placement->check_in_start, 0, 5) }} – {{ substr((string) $placement->check_in_end, 0, 5) }}, pulang mulai {{ substr((string) $placement->check_out_start, 0, 5) }}.</p>
            <p data-gps-message role="status">Izinkan akses lokasi saat melakukan presensi.</p>
            @if (! $attendance)
                <form method="post" action="{{ route('student.pkl.attendance.check-in') }}" data-gps-form>@csrf
                    <input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy">
                    <button class="button" type="submit">Absen masuk</button>
                </form>
            @elseif ($attendance->status === 'present' && ! $attendance->time_out)
                <p>Masuk tercatat pukul {{ $attendance->time_in }}.</p>
                <form method="post" action="{{ route('student.pkl.attendance.check-out') }}" data-gps-form>@csrf
                    <input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy">
                    <button class="button button-secondary" type="submit">Absen pulang</button>
                </form>
            @else
                <p>Absensi hari ini sudah tersimpan: {{ $attendance->status }}.</p>
            @endif
            <form method="post" action="{{ route('student.pkl.attendance.leave') }}" class="filter-bar mt-4" enctype="multipart/form-data">
                @csrf
                <label>Tanggal izin<input type="date" name="attendance_date" max="{{ today()->toDateString() }}" required></label>
                <label>Alasan<input name="notes" maxlength="1000" required placeholder="Jelaskan alasan izin"></label>
                <label>Bukti izin (opsional)<input type="file" name="leave_photo" accept="image/jpeg,image/png,image/webp"></label>
                <button class="button button-secondary" type="submit">Catat izin</button>
            </form>
        @else <x-ui.empty-state title="Presensi belum tersedia" description="Presensi memerlukan penempatan PKL aktif." /> @endif
    </section>
    <section class="panel module-record-panel mt-4">
        <div class="section-heading"><div><h2>Riwayat presensi</h2><p>Catatan masuk, pulang, keterlambatan, dan izin.</p></div></div>
        @if ($records->isEmpty()) <x-ui.empty-state title="Belum ada catatan presensi" description="Riwayat akan tampil di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Tanggal</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Catatan</th></tr></thead><tbody>
                @foreach ($records as $record)
                    <tr><td>{{ $record->attendance_date }}</td><td>{{ $record->status === 'present' ? 'Hadir' : 'Izin' }}</td><td>{{ $record->time_in ?: '—' }}</td><td>{{ $record->time_out ?: '—' }}</td><td>{{ $record->notes ?: '—' }}@if ($record->leave_photo_path)<small><a href="{{ route('student.pkl.attendance.evidence', $record->id) }}">Unduh bukti izin</a></small>@endif</td></tr>
                @endforeach
            </tbody></table></div>{{ $records->links() }}
        @endif
    </section>
    <script>
        document.querySelectorAll('[data-gps-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.locationReady === '1') return;
                event.preventDefault();
                const message = document.querySelector('[data-gps-message]');
                const button = form.querySelector('button');
                button.disabled = true;
                message.textContent = 'Membaca lokasi GPS...';
                if (!navigator.geolocation) {
                    message.textContent = 'Browser ini tidak mendukung akses GPS.';
                    button.disabled = false;
                    return;
                }
                navigator.geolocation.getCurrentPosition(function (position) {
                    form.elements.latitude.value = position.coords.latitude;
                    form.elements.longitude.value = position.coords.longitude;
                    form.elements.accuracy.value = position.coords.accuracy;
                    form.dataset.locationReady = '1';
                    form.requestSubmit();
                }, function () {
                    message.textContent = 'Lokasi tidak dapat dibaca. Izinkan akses lokasi lalu coba lagi.';
                    button.disabled = false;
                }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
            });
        });
    </script>
@endsection
