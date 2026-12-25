@extends('layouts.app')
@php($titles = ['dashboard' => 'Ruang Konselor', 'leaves' => 'Verifikasi izin', 'violations' => 'Pembinaan siswa', 'counseling' => 'Sesi konseling'])
@php($descriptions = [
    'leaves' => 'Tinjau permohonan izin siswa, periksa bukti, dan catat keputusan Anda.',
    'violations' => 'Kelola tindak lanjut pembinaan dan tanggapan siswa.',
    'counseling' => 'Atur sesi konseling dan simpan catatan rahasia untuk tindak lanjut.',
])
@section('title', $titles[$page])
@section('content')
    <div class="student-affairs-portal student-affairs-counselor">
    @if($page !== 'dashboard')
        <section class="student-affairs-source-hero">
            <p class="student-affairs-source-eyebrow">LAYANAN KESISWAAN · RUANG KONSELOR</p>
            <h1>{{ $titles[$page] }}</h1>
            <p>{{ $descriptions[$page] }} Catatan konseling bersifat rahasia.</p>
        </section>
    @endif
    <nav class="workspace-tabs" aria-label="Navigasi konselor">
        @foreach (['dashboard' => ['Ringkasan', 'counselor.affairs.dashboard'], 'leaves' => ['Izin', 'counselor.affairs.leaves'], 'violations' => ['Pembinaan', 'counselor.affairs.violations'], 'counseling' => ['Konseling', 'counselor.affairs.counseling']] as $key => [$label, $url])<a href="{{ route($url) }}" @if($page===$key) aria-current="page" @endif>{{ $label }}</a>@endforeach
    </nav>
    @if($page==='dashboard')
        <section class="domain-dashboard-hero panel student-affairs-dashboard-hero student-affairs-source-hero"><div><span class="domain-dashboard-eyebrow">RUANG KONSELOR</span><h2>Ringkasan tindak lanjut</h2><p>Kelola permohonan izin, pembinaan, dan layanan konseling yang menjadi tanggung jawab Anda.</p></div></section>
        <section class="stats-grid domain-dashboard-stats"><x-ui.stat-card label="Izin menunggu" :value="$pendingLeaves" note="Perlu ditinjau" icon="clock" /><x-ui.stat-card label="Kasus terbuka" :value="$openViolations" note="Kasus yang dapat Anda tangani" icon="shield" /><x-ui.stat-card label="Sesi mendatang" :value="$upcomingSessions" note="Konseling terjadwal" icon="calendar" /></section>
        <section class="panel"><div class="domain-shortcut-list"><a class="domain-shortcut" href="{{ route('counselor.affairs.leaves') }}"><span><strong>Verifikasi izin</strong><small>Periksa bukti dan alasan permohonan siswa.</small></span></a><a class="domain-shortcut" href="{{ route('counselor.affairs.violations') }}"><span><strong>Tindak lanjut kasus</strong><small>Kelola laporan pembinaan yang belum ditangani.</small></span></a><a class="domain-shortcut" href="{{ route('counselor.affairs.counseling') }}"><span><strong>Jadwal konseling</strong><small>Atur status sesi dan catatan rahasia.</small></span></a></div></section>
    @elseif($page==='leaves')
        <section class="panel"><h2>Permohonan izin</h2><div class="table-wrap"><table><thead><tr><th>Siswa</th><th>Tanggal</th><th>Jenis</th><th>Alasan</th><th>Bukti</th><th>Status / tindakan</th></tr></thead><tbody>
            @forelse($leaves as $leave)<tr><td>{{ $leave->studentProfile?->person?->first_name }} {{ $leave->studentProfile?->person?->last_name }}</td><td>{{ $leave->starts_on->format(config('app.date_format', 'd/m/Y')) }}–{{ $leave->ends_on->format(config('app.date_format', 'd/m/Y')) }}</td><td>{{ ucfirst($leave->leave_type) }}</td><td>{{ $leave->reason }}</td><td>@if($leave->evidence_file_asset_id)<a href="{{ route('counselor.affairs.leaves.evidence', $leave->id) }}">Unduh bukti</a>@else—@endif</td>
                <td>@if($leave->status==='pending')<form method="post" action="{{ route('counselor.affairs.leaves.review', $leave->id) }}">@csrf @method('PUT')<textarea name="review_notes" rows="2" maxlength="2000" placeholder="Catatan untuk siswa"></textarea><button class="button" name="status" value="approved" type="submit">Setujui</button> <button class="button button-secondary" name="status" value="rejected" type="submit">Tolak</button></form>@else{{ ucfirst($leave->status) }}<p>{{ $leave->review_notes }}</p>@endif</td></tr>
            @empty<tr><td colspan="6">Tidak ada permohonan izin.</td></tr>@endforelse
        </tbody></table></div>{{ $leaves->links() }}</section>
    @elseif($page==='violations')
        <section class="panel"><h2>Catatan pembinaan</h2><div class="table-wrap"><table><thead><tr><th>Siswa</th><th>Jenis / tanggal</th><th>Keterangan</th><th>Tanggapan siswa</th><th>Tindak lanjut</th></tr></thead><tbody>
            @forelse($violations as $v)<tr><td>{{ $v->studentProfile?->person?->first_name }} {{ $v->studentProfile?->person?->last_name }}</td><td>{{ $v->violationType?->name }}<br>{{ $v->occurred_on->format(config('app.date_format', 'd/m/Y')) }}</td><td>{{ $v->description ?? '—' }}<br><small>Dilaporkan oleh {{ $v->reportedByUser?->name ?? 'Petugas' }}</small></td><td>{{ $v->student_response ?? 'Belum ada tanggapan' }}</td><td>
                @if(!in_array($v->handling_status, ['resolved', 'completed'], true))<form method="post" action="{{ route('counselor.affairs.violations.update', $v->id) }}">@csrf @method('PUT')<textarea name="follow_up" rows="2" maxlength="3000" placeholder="Rencana pembinaan">{{ $v->follow_up }}</textarea><select name="handling_status"><option value="processing">Dalam proses</option><option value="referred">Dirujuk</option><option value="resolved">Selesai</option></select><button class="button" type="submit">Simpan</button></form>@else{{ ucfirst($v->handling_status) }}<p>{{ $v->follow_up }}</p>@endif
            </td></tr>@empty<tr><td colspan="5">Tidak ada kasus yang menunggu penanganan.</td></tr>@endforelse
        </tbody></table></div>{{ $violations->links() }}</section>
    @elseif($page==='counseling')
        <section class="panel"><h2>Jadwal dan catatan sesi</h2><p>Hanya konselor yang dituju dapat melihat topik dan hasil sesi.</p>
            @forelse($sessions as $s)<article class="panel"><div class="section-heading"><div><h3>{{ $s->studentProfile?->person?->first_name }} {{ $s->studentProfile?->person?->last_name }}</h3><p>{{ $s->scheduled_at->format(config('app.date_format', 'd/m/Y H:i')) }} · {{ $s->service_type }}</p></div><x-ui.status-badge :status="$s->status">{{ ucfirst($s->status) }}</x-ui.status-badge></div><p><strong>Topik pribadi:</strong> {{ $s->discussion_topic }}</p>
                <form method="post" action="{{ route('counselor.affairs.counseling.update', $s->id) }}" class="module-form">@csrf @method('PUT')<div class="form-field"><label for="status-{{ $s->id }}">Status</label><select id="status-{{ $s->id }}" name="status"><option value="scheduled" @selected($s->status==='scheduled')>Terjadwal</option><option value="in_progress" @selected($s->status==='in_progress')>Berlangsung</option><option value="completed" @selected($s->status==='completed')>Selesai</option><option value="cancelled" @selected($s->status==='cancelled')>Dibatalkan</option></select></div><div class="form-field"><label for="result-{{ $s->id }}">Catatan hasil / tindak lanjut</label><textarea id="result-{{ $s->id }}" name="counseling_result" rows="3" maxlength="5000">{{ $s->counseling_result }}</textarea></div><button class="button" type="submit">Simpan catatan</button></form>
            </article>@empty<x-ui.empty-state title="Belum ada sesi konseling" description="Permohonan siswa yang ditujukan kepada Anda akan muncul di sini." />@endforelse{{ $sessions->links() }}
        </section>
    @endif
    </div>
@endsection
