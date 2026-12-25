<nav class="exam-page-navigation" aria-label="Navigasi pembimbing PKL">
    <a href="{{ route('mentor.pkl.dashboard') }}">Ringkasan</a>
    <a href="{{ route('mentor.pkl.students') }}">Siswa binaan</a>
    <a href="{{ route('mentor.pkl.attendance') }}">Presensi</a>
    <a href="{{ route('mentor.pkl.journals') }}">Review jurnal</a>
    <a href="{{ route('mentor.pkl.grades') }}">Penilaian</a>
    @if ($mentor->mentor_type === 'industry')<a href="{{ route('mentor.pkl.schedule') }}">Jadwal &amp; lokasi</a>@endif
</nav>
