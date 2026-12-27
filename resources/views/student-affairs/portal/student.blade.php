@extends('layouts.app')
@php
    $titles = ['dashboard' => 'Ruang Siswa', 'attendance' => 'Presensi', 'schedule' => 'Jadwal pelajaran', 'leaves' => 'Izin dan dispensasi', 'assignments' => 'Tugas', 'guidance' => 'Bimbingan dan konseling', 'announcements' => 'Pengumuman', 'activities' => 'Ekstrakurikuler dan prestasi'];
    $descriptions = [
        'attendance' => 'Catat kehadiran dengan lokasi dan bukti foto, lalu pantau riwayat presensi Anda.',
        'schedule' => 'Lihat jadwal kelas, mata pelajaran, guru, dan ruang belajar.',
        'leaves' => 'Ajukan izin, sakit, atau dispensasi dan pantau proses persetujuannya.',
        'assignments' => 'Baca petunjuk tugas, kirim hasil pekerjaan, dan lihat penilaian guru.',
        'guidance' => 'Ajukan sesi konseling dan tinjau tindak lanjut secara privat.',
        'announcements' => 'Baca informasi dan pengumuman yang ditujukan untuk siswa.',
        'activities' => 'Lihat keikutsertaan ekstrakurikuler dan catatan prestasi.',
    ];
@endphp
@section('title', $titles[$page])
@section('content')
    <div class="student-affairs-portal student-affairs-student">
    @if ($page !== 'dashboard')
        <section class="student-affairs-source-hero">
            <p class="student-affairs-source-eyebrow">LAYANAN KESISWAAN · RUANG SISWA</p>
            <h1>{{ $titles[$page] }}</h1>
            <p>{{ $descriptions[$page] }}</p>
        </section>
    @endif
    <nav class="workspace-tabs" aria-label="Navigasi Kesiswaan">
        @foreach (['dashboard' => ['Ringkasan', 'student.affairs.dashboard'], 'attendance' => ['Presensi', 'student.affairs.attendance'], 'schedule' => ['Jadwal', 'student.affairs.schedule'], 'leaves' => ['Izin', 'student.affairs.leaves'], 'assignments' => ['Tugas', 'student.affairs.assignments'], 'guidance' => ['BK', 'student.affairs.guidance'], 'announcements' => ['Pengumuman', 'student.affairs.announcements'], 'activities' => ['Kegiatan & prestasi', 'student.affairs.activities']] as $key => [$label, $route])
            <a href="{{ route($route) }}" @if ($page === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($page === 'dashboard')
        <section class="domain-dashboard-hero panel student-affairs-dashboard-hero student-affairs-source-hero"><div><span class="domain-dashboard-eyebrow">RUANG SISWA</span><h2>Halo, {{ $student->person->first_name }} {{ $student->person->last_name }}</h2><p>{{ $enrollment?->class?->name ?? 'Kelas belum ditetapkan' }} · {{ now()->translatedFormat('l, d F Y') }}</p></div><a class="button" href="{{ route('student.affairs.attendance') }}">Buka presensi</a></section>
        <section class="stats-grid domain-dashboard-stats">
            <x-ui.stat-card label="Presensi bulan ini" :value="$attendanceCount" note="Catatan kehadiran" icon="calendar" />
            <x-ui.stat-card label="Tugas aktif" :value="$activeAssignments" note="Belum melewati tenggat" icon="book" />
            <x-ui.stat-card label="Izin menunggu" :value="$pendingLeaves" note="Permohonan Anda" icon="clock" />
            <x-ui.stat-card label="Tindak lanjut BK" :value="$openViolations" note="Kasus terbuka" icon="users" />
        </section>
        <div class="domain-dashboard-grid">
            <section class="panel"><div class="section-heading"><div><h2>Presensi hari ini</h2><p>Status kehadiran</p></div><a href="{{ route('student.affairs.attendance') }}">Detail</a></div>
                @if($attendanceToday)<p>{{ ucfirst($attendanceToday->status) }} · Masuk {{ $attendanceToday->check_in_at }} · Pulang {{ $attendanceToday->check_out_at ?? 'belum tercatat' }}</p>@else<x-ui.empty-state title="Belum ada presensi" description="Buka halaman presensi untuk mencatat kehadiran." />@endif
            </section>
            <section class="panel"><div class="section-heading"><div><h2>Pengumuman terbaru</h2><p>Informasi sekolah untuk siswa</p></div><a href="{{ route('student.affairs.announcements') }}">Lihat semua</a></div>
                @forelse($announcements as $announcement)<article class="domain-announcement-list-item"><strong>{{ $announcement->title }}</strong><small>{{ $announcement->published_at?->format(config('app.date_format', 'd/m/Y')) }}</small><p>{{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 180) }}</p></article>@empty<x-ui.empty-state title="Belum ada pengumuman" description="Informasi akan ditampilkan di sini." />@endforelse
            </section>
        </div>
    @elseif($page === 'attendance')
        <section class="panel"><h2>Presensi hari ini</h2><p id="location-status">Izinkan akses lokasi untuk mencatat presensi.</p>
            @if(!$todayRecord || !$todayRecord->check_out_at)
                @if(!$todayRecord)<form method="post" action="{{ route('student.affairs.attendance.check-in') }}" class="module-form location-form">@csrf
                @else<p>Masuk tercatat pukul {{ $todayRecord->check_in_at }}.</p><form method="post" action="{{ route('student.affairs.attendance.check-out') }}" class="module-form location-form">@csrf @endif
                    <input type="hidden" name="latitude"><input type="hidden" name="longitude">
                    @if(!$todayRecord)<div class="form-field"><label for="attendance-photo">Foto bukti presensi masuk</label><input id="attendance-photo" name="photo" type="file" accept="image/jpeg,image/png" capture="user" required>@error('photo')<small class="field-error">{{ $message }}</small>@enderror</div>@endif
                    @error('latitude')<small class="field-error">{{ $message }}</small>@enderror @error('longitude')<small class="field-error">{{ $message }}</small>@enderror
                    <div class="module-form-actions"><button class="button button-secondary" type="button" data-locate>Ambil lokasi</button><button class="button" type="submit" data-submit-location disabled>{{ $todayRecord ? 'Presensi pulang' : 'Presensi masuk' }}</button></div>
                </form>
            @else<p>Presensi selesai. Masuk {{ $todayRecord->check_in_at }}, pulang {{ $todayRecord->check_out_at }}.</p>@endif
        </section>
        <section class="panel"><h2>Riwayat presensi</h2><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Status</th><th>Masuk</th><th>Pulang</th></tr></thead><tbody>@forelse($records as $record)<tr><td>{{ $record->recorded_on->format(config('app.date_format', 'd/m/Y')) }}</td><td>{{ ucfirst($record->status) }}</td><td>{{ $record->check_in_at ?? '—' }}</td><td>{{ $record->check_out_at ?? '—' }}</td></tr>@empty<tr><td colspan="4">Belum ada riwayat.</td></tr>@endforelse</tbody></table></div>{{ $records->links() }}</section>
        <script>document.querySelector('[data-locate]')?.addEventListener('click', (event) => { const button=event.currentTarget,status=document.getElementById('location-status'); if(!navigator.geolocation){status.textContent='Lokasi tidak tersedia pada perangkat ini.';return;} status.textContent='Mengambil lokasi...'; navigator.geolocation.getCurrentPosition((p)=>{const f=button.closest('form');f.querySelector('[name=latitude]').value=p.coords.latitude;f.querySelector('[name=longitude]').value=p.coords.longitude;f.querySelector('[data-submit-location]').disabled=false;status.textContent='Lokasi berhasil diambil.';},()=>status.textContent='Lokasi tidak dapat diakses. Periksa izin lokasi.',{enableHighAccuracy:true,timeout:10000});});</script>
    @elseif($page === 'schedule')
        <section class="panel"><div class="section-heading"><div><h2>Jadwal pelajaran kelas</h2><p>Jadwal aktif pada tahun ajaran kelas Anda.</p></div></div><div class="table-wrap"><table><thead><tr><th>Hari</th><th>Jam pelajaran</th><th>Waktu</th><th>Mata pelajaran</th><th>Guru</th><th>Ruang</th></tr></thead><tbody>
            @forelse($schedule as $item)<tr><td>{{ [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'][$item->day_of_week] ?? '—' }}</td><td>{{ $item->lesson_period ?? '—' }}</td><td>{{ $item->time_label ?? trim(($item->starts_at ?? '').'–'.($item->ends_at ?? '')) }}</td><td>{{ $item->subject_name }}</td><td>{{ $item->first_name }} {{ $item->last_name }}</td><td>{{ $item->room_name ?? '—' }}</td></tr>@empty<tr><td colspan="6">Belum ada jadwal aktif untuk kelas Anda.</td></tr>@endforelse
        </tbody></table></div></section>
    @elseif($page === 'leaves')
        <section class="panel"><h2>Ajukan izin atau dispensasi</h2><form method="post" action="{{ route('student.affairs.leaves.store') }}" enctype="multipart/form-data" class="module-form">@csrf
            <div class="form-field"><label for="leave_type">Jenis</label><select id="leave_type" name="leave_type" required><option value="permission">Izin</option><option value="sick">Sakit</option><option value="dispensation">Dispensasi</option></select>@error('leave_type')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="starts_on">Tanggal mulai</label><input id="starts_on" name="starts_on" type="date" min="{{ today()->toDateString() }}" required>@error('starts_on')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="ends_on">Tanggal selesai</label><input id="ends_on" name="ends_on" type="date" min="{{ today()->toDateString() }}" required>@error('ends_on')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="reason">Alasan</label><textarea id="reason" name="reason" rows="3" maxlength="2000" required></textarea>@error('reason')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="evidence">Lampiran (opsional, maks. 5 MB)</label><input id="evidence" name="evidence" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp">@error('evidence')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="module-form-actions"><button class="button" type="submit">Kirim permohonan</button></div>
        </form></section>
        <section class="panel"><h2>Riwayat permohonan</h2><div class="table-wrap"><table><thead><tr><th>Jenis</th><th>Tanggal</th><th>Status</th><th>Catatan</th><th>Bukti</th></tr></thead><tbody>@forelse($leaves as $leave)<tr><td>{{ ucfirst($leave->leave_type) }}</td><td>{{ $leave->starts_on->format(config('app.date_format', 'd/m/Y')) }}–{{ $leave->ends_on->format(config('app.date_format', 'd/m/Y')) }}</td><td>{{ ucfirst($leave->status) }}</td><td>{{ $leave->review_notes ?? '—' }}</td><td>@if($leave->evidence_file_asset_id)<a href="{{ route('student.affairs.leaves.evidence', $leave->id) }}">Unduh</a>@else—@endif</td></tr>@empty<tr><td colspan="5">Belum ada pengajuan.</td></tr>@endforelse</tbody></table></div>{{ $leaves->links() }}</section>
    @elseif($page === 'assignments')
        <section class="panel"><h2>Tugas kelas</h2>@forelse($assignments as $assignment)@php($submission=$assignment->studentAssignmentSubmissions->first())
            <article class="panel"><h3>{{ $assignment->title }}</h3><p>{{ $assignment->subject?->name }} · Tenggat {{ $assignment->deadline_at->format(config('app.date_format', 'd/m/Y H:i')) }}</p><p>{{ $assignment->description }}</p>@if($assignment->attachment_file_asset_id)<p><a href="{{ route('student.affairs.assignments.material', $assignment->id) }}">Unduh materi tugas</a></p>@endif
                @if($submission?->graded_at)<p>Nilai: <strong>{{ $submission->score }}</strong> · {{ $submission->feedback }}</p>@else<form method="post" action="{{ route('student.affairs.assignments.submit', $assignment->id) }}" enctype="multipart/form-data" class="module-form">@csrf
                    <div class="form-field"><label for="notes-{{ $assignment->id }}">Catatan</label><textarea id="notes-{{ $assignment->id }}" name="student_notes" rows="2">{{ $submission?->student_notes }}</textarea></div><div class="form-field"><label for="answer-{{ $assignment->id }}">Berkas hasil tugas</label><input id="answer-{{ $assignment->id }}" name="answer" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"></div>@error('answer')<small class="field-error">{{ $message }}</small>@enderror<button class="button" type="submit">Kirim tugas</button></form>@endif
            </article>
        @empty<x-ui.empty-state title="Belum ada tugas aktif" description="Tugas dari guru akan muncul di sini." />@endforelse{{ $assignments->links() }}</section>
    @elseif($page === 'guidance')
        <section class="panel"><h2>Ajukan konseling rahasia</h2><form method="post" action="{{ route('student.affairs.guidance.request') }}" class="module-form">@csrf
            <div class="form-field"><label for="counselor_id">Konselor</label><select id="counselor_id" name="counselor_user_id" required><option value="">Pilih konselor</option>@foreach($counselors as $c)<option value="{{ $c->id }}" data-profile="{{ $c->teacher_profile_id }}">{{ $c->name }}</option>@endforeach</select><input name="counselor_teacher_profile_id" id="counselor_profile" type="hidden"></div>
            <div class="form-field"><label for="scheduled_at">Waktu</label><input id="scheduled_at" name="scheduled_at" type="datetime-local" min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}" required></div>
            <div class="form-field"><label for="service_type">Jenis layanan</label><select id="service_type" name="service_type"><option value="academic">Belajar dan akademik</option><option value="career">Karier</option><option value="personal">Pribadi</option><option value="social">Sosial</option></select></div>
            <div class="form-field"><label for="discussion_topic">Topik</label><textarea id="discussion_topic" name="discussion_topic" rows="3" maxlength="4000" required></textarea></div><button class="button" type="submit">Kirim permohonan</button>
        </form><script>document.getElementById('counselor_id').addEventListener('change',(e)=>document.getElementById('counselor_profile').value=e.target.selectedOptions[0].dataset.profile||'');</script></section>
        <section class="panel"><h2>Riwayat konseling</h2><div class="table-wrap"><table><thead><tr><th>Jadwal</th><th>Konselor</th><th>Layanan</th><th>Status</th><th>Catatan konselor</th></tr></thead><tbody>@forelse($sessions as $s)<tr><td>{{ $s->scheduled_at->format(config('app.date_format', 'd/m/Y H:i')) }}</td><td>{{ $s->counselorUser?->name }}</td><td>{{ $s->service_type }}</td><td>{{ ucfirst($s->status) }}</td><td>{{ $s->counseling_result ?? '—' }}</td></tr>@empty<tr><td colspan="5">Belum ada sesi.</td></tr>@endforelse</tbody></table></div>{{ $sessions->links() }}</section>
        <section class="panel"><h2>Catatan pembinaan</h2>@forelse($violations as $v)<article class="panel"><h3>{{ $v->violationType?->name ?? 'Catatan' }}</h3><p>{{ $v->occurred_on->format(config('app.date_format', 'd/m/Y')) }} · {{ $v->description }}</p><p>{{ $v->follow_up }}</p>@if($v->student_response)<p><strong>Tanggapan:</strong> {{ $v->student_response }}</p>@else<form method="post" action="{{ route('student.affairs.violations.response', $v->id) }}">@csrf<textarea name="student_response" maxlength="3000" required aria-label="Tanggapan siswa"></textarea><button class="button" type="submit">Kirim tanggapan</button></form>@endif</article>@empty<x-ui.empty-state title="Tidak ada catatan pembinaan" description="Catatan petugas akan muncul di sini." />@endforelse{{ $violations->links() }}</section>
    @elseif($page === 'announcements')
        <section class="panel">@forelse($announcements as $a)<article class="domain-announcement-list-item"><h2>{{ $a->title }}</h2><small>{{ $a->published_at?->format(config('app.date_format', 'd/m/Y H:i')) }}</small><p>{!! nl2br(e($a->content)) !!}</p>@if($a->announcementReads->isEmpty())<form method="post" action="{{ route('student.affairs.announcements.read', $a->id) }}">@csrf<button class="button button-secondary" type="submit">Tandai sudah dibaca</button></form>@else<p>Sudah dibaca</p>@endif</article>@empty<x-ui.empty-state title="Belum ada pengumuman" description="Informasi untuk siswa akan muncul di sini." />@endforelse{{ $announcements->links() }}</section>
    @elseif($page === 'activities')
        <div class="domain-dashboard-grid"><section class="panel"><h2>Ekstrakurikuler</h2>@forelse($memberships as $m)<article class="domain-announcement-list-item"><strong>{{ $m->name }}</strong><p>{{ $m->role ?? 'Anggota' }} · {{ $m->meeting_day ?? 'Jadwal belum ditentukan' }} · {{ $m->location ?? 'Lokasi belum ditentukan' }}</p></article>@empty<x-ui.empty-state title="Belum terdaftar" description="Hubungi petugas Kesiswaan untuk informasi kegiatan." />@endforelse</section><section class="panel"><h2>Prestasi</h2>@forelse($achievements as $a)<article class="domain-announcement-list-item"><strong>{{ $a->name }}</strong><p>{{ $a->level ?? 'Prestasi' }} · {{ $a->achieved_on ?? 'Tanggal belum tersedia' }}</p><p>{{ $a->notes }}</p></article>@empty<x-ui.empty-state title="Belum ada prestasi" description="Catatan prestasi sekolah akan ditampilkan di sini." />@endforelse{{ $achievements->links() }}</section></div>
    @endif
    </div>
@endsection
