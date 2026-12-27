<aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi utama">
    <a class="brand" href="{{ route('home') }}" aria-label="SintesaDigital, beranda">
        <span class="brand-mark" aria-hidden="true">S</span>
        <span class="brand-copy"><strong>SINTESA</strong><small>DIGITAL</small></span>
    </a>
    <nav class="sidebar-nav">
        @if (auth()->user()->roles()->where('name', 'Student')->where('roles.is_active', true)->exists())
            <span class="nav-caption">RUANG SISWA</span>
            <a class="nav-link {{ request()->routeIs('student.exams.index') ? 'is-active' : '' }}" href="{{ route('student.exams.index') }}" aria-current="{{ request()->routeIs('student.exams.index') ? 'page' : 'false' }}">
                <x-ui.module-icon name="pencil" class="sidebar-module-icon" />
                <span class="nav-link-label">Ujian</span>
            </a>
            <a class="nav-link {{ request()->routeIs('student.exams.results', 'student.exams.result') ? 'is-active' : '' }}" href="{{ route('student.exams.results') }}" aria-current="{{ request()->routeIs('student.exams.results', 'student.exams.result') ? 'page' : 'false' }}">
                <x-ui.module-icon name="book" class="sidebar-module-icon" />
                <span class="nav-link-label">Hasil ujian</span>
            </a>
            <a class="nav-link {{ request()->routeIs('student.exams.access') ? 'is-active' : '' }}" href="{{ route('student.exams.access') }}" aria-current="{{ request()->routeIs('student.exams.access') ? 'page' : 'false' }}">
                <x-ui.module-icon name="clipboard" class="sidebar-module-icon" />
                <span class="nav-link-label">Permintaan akses</span>
            </a>
            @if (\Illuminate\Support\Facades\DB::table('modules')->join('school_modules', 'school_modules.module_id', '=', 'modules.id')->where('modules.module_key', 'student-affairs')->where('school_modules.is_enabled', true)->exists())
                <span class="nav-caption">RUANG KESISWAAN</span>
                @foreach ([
                    'dashboard' => ['Ringkasan Kesiswaan', 'grid'],
                    'attendance' => ['Presensi', 'calendar'],
                    'schedule' => ['Jadwal pelajaran', 'clock'],
                    'leaves' => ['Izin', 'clipboard'],
                    'assignments' => ['Tugas', 'book'],
                    'guidance' => ['Bimbingan & BK', 'users'],
                    'announcements' => ['Pengumuman', 'bell'],
                    'activities' => ['Kegiatan & prestasi', 'chart'],
                ] as $page => [$label, $icon])
                    <a class="nav-link {{ request()->routeIs('student.affairs.'.$page) ? 'is-active' : '' }}" href="{{ route('student.affairs.'.$page) }}">
                        <x-ui.module-icon :name="$icon" class="sidebar-module-icon" /><span class="nav-link-label">{{ $label }}</span>
                    </a>
                @endforeach
            @endif
            @if (\Illuminate\Support\Facades\DB::table('modules')->join('school_modules', 'school_modules.module_id', '=', 'modules.id')->where('modules.module_key', 'internships')->where('school_modules.is_enabled', true)->exists())
                <span class="nav-caption">RUANG PKL</span>
                <a class="nav-link {{ request()->routeIs('student.pkl.cover-letter*') ? 'is-active' : '' }}" href="{{ route('student.pkl.cover-letter') }}"><x-ui.module-icon name="clipboard" class="sidebar-module-icon" /><span class="nav-link-label">Surat Pengantar</span></a>
                <a class="nav-link {{ request()->routeIs('student.pkl.cv-template') ? 'is-active' : '' }}" href="{{ route('student.pkl.cv-template') }}"><x-ui.module-icon name="book" class="sidebar-module-icon" /><span class="nav-link-label">Template CV</span></a>
                <a class="nav-link {{ request()->routeIs('student.pkl.dashboard') ? 'is-active' : '' }}" href="{{ route('student.pkl.dashboard') }}"><x-ui.module-icon name="briefcase" class="sidebar-module-icon" /><span class="nav-link-label">PKL Saya</span></a>
                <a class="nav-link {{ request()->routeIs('student.pkl.placement') ? 'is-active' : '' }}" href="{{ route('student.pkl.placement') }}"><x-ui.module-icon name="map" class="sidebar-module-icon" /><span class="nav-link-label">Penempatan</span></a>
                <a class="nav-link {{ request()->routeIs('student.pkl.attendance') ? 'is-active' : '' }}" href="{{ route('student.pkl.attendance') }}"><x-ui.module-icon name="calendar" class="sidebar-module-icon" /><span class="nav-link-label">Presensi PKL</span></a>
                <a class="nav-link {{ request()->routeIs('student.pkl.journals') ? 'is-active' : '' }}" href="{{ route('student.pkl.journals') }}"><x-ui.module-icon name="book" class="sidebar-module-icon" /><span class="nav-link-label">Jurnal PKL</span></a>
                <a class="nav-link {{ request()->routeIs('student.pkl.grades') ? 'is-active' : '' }}" href="{{ route('student.pkl.grades') }}"><x-ui.module-icon name="chart" class="sidebar-module-icon" /><span class="nav-link-label">Nilai PKL</span></a>
                <a class="nav-link {{ request()->routeIs('student.pkl.notifications*') ? 'is-active' : '' }}" href="{{ route('student.pkl.notifications') }}"><x-ui.module-icon name="bell" class="sidebar-module-icon" /><span class="nav-link-label">Notifikasi PKL</span></a>
            @endif
        @elseif (auth()->user()->roles()->where('name', 'PklMentor')->where('roles.is_active', true)->exists())
            <span class="nav-caption">RUANG PEMBIMBING PKL</span>
            <a class="nav-link {{ request()->routeIs('mentor.pkl.dashboard') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.dashboard') }}"><x-ui.module-icon name="grid" class="sidebar-module-icon" /><span class="nav-link-label">Ringkasan</span></a>
            <a class="nav-link {{ request()->routeIs('mentor.pkl.students') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.students') }}"><x-ui.module-icon name="users" class="sidebar-module-icon" /><span class="nav-link-label">Siswa binaan</span></a>
            <a class="nav-link {{ request()->routeIs('mentor.pkl.attendance') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.attendance') }}"><x-ui.module-icon name="calendar" class="sidebar-module-icon" /><span class="nav-link-label">Presensi</span></a>
            <a class="nav-link {{ request()->routeIs('mentor.pkl.journals') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.journals') }}"><x-ui.module-icon name="book" class="sidebar-module-icon" /><span class="nav-link-label">Review jurnal</span></a>
            <a class="nav-link {{ request()->routeIs('mentor.pkl.grades') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.grades') }}"><x-ui.module-icon name="chart" class="sidebar-module-icon" /><span class="nav-link-label">Penilaian</span></a>
            <a class="nav-link {{ request()->routeIs('mentor.pkl.schedule') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.schedule') }}"><x-ui.module-icon name="map" class="sidebar-module-icon" /><span class="nav-link-label">Jadwal & lokasi</span></a>
        @elseif (auth()->user()->roles()->where('name', 'PklCoordinator')->where('roles.is_active', true)->exists() && \Illuminate\Support\Facades\DB::table('modules')->join('school_modules', 'school_modules.module_id', '=', 'modules.id')->where('modules.module_key', 'internships')->where('school_modules.is_enabled', true)->exists())
            <span class="nav-caption">KOORDINATOR PKL</span>
            <a class="nav-link {{ request()->routeIs('modules.internships.home') ? 'is-active' : '' }}" href="{{ route('modules.internships.home') }}">
                <x-ui.module-icon name="grid" class="sidebar-module-icon" />
                <span class="nav-link-label">Ringkasan</span>
            </a>
            @foreach ([
                'placements' => ['Penempatan', 'briefcase'],
                'periods' => ['Periode', 'calendar'],
                'places' => ['Tempat praktik', 'map'],
                'mentors' => ['Pembimbing', 'users'],
                'attendance' => ['Presensi', 'clipboard'],
                'journals' => ['Jurnal', 'book'],
                'grades' => ['Penilaian', 'chart'],
            ] as $page => [$label, $icon])
                <a class="nav-link {{ request()->routeIs('modules.internships.*') && request()->route('page') === $page ? 'is-active' : '' }}" href="{{ route('modules.internships.index', $page) }}">
                    <x-ui.module-icon :name="$icon" class="sidebar-module-icon" />
                    <span class="nav-link-label">{{ $label }}</span>
                </a>
            @endforeach
        @elseif (auth()->user()->roles()->where('name', 'Counselor')->where('roles.is_active', true)->exists() && ! auth()->user()->roles()->where('name', 'Teacher')->where('roles.is_active', true)->exists() && \Illuminate\Support\Facades\DB::table('modules')->join('school_modules', 'school_modules.module_id', '=', 'modules.id')->where('modules.module_key', 'student-affairs')->where('school_modules.is_enabled', true)->exists())
            <span class="nav-caption">RUANG KONSELOR</span>
            @foreach (['dashboard' => ['Ringkasan konselor', 'grid'], 'leaves' => ['Verifikasi izin', 'clipboard'], 'violations' => ['Pembinaan siswa', 'shield'], 'counseling' => ['Sesi konseling', 'users']] as $page => [$label, $icon])
                <a class="nav-link {{ request()->routeIs('counselor.affairs.'.$page) ? 'is-active' : '' }}" href="{{ route('counselor.affairs.'.$page) }}"><x-ui.module-icon :name="$icon" class="sidebar-module-icon" /><span class="nav-link-label">{{ $label }}</span></a>
            @endforeach
        @elseif (auth()->user()->roles()->where('name', 'Teacher')->where('roles.is_active', true)->exists())
            <span class="nav-caption">RUANG GURU</span>
            <a class="nav-link {{ request()->routeIs('teacher.exams.dashboard') ? 'is-active' : '' }}" href="{{ route('teacher.exams.dashboard') }}">
                <x-ui.module-icon name="grid" class="sidebar-module-icon" />
                <span class="nav-link-label">Ringkasan ujian</span>
            </a>
            <a class="nav-link {{ request()->routeIs('teacher.exams.schedules*') ? 'is-active' : '' }}" href="{{ route('teacher.exams.schedules') }}">
                <x-ui.module-icon name="calendar" class="sidebar-module-icon" />
                <span class="nav-link-label">Jadwal ujian</span>
            </a>
            <a class="nav-link {{ request()->routeIs('teacher.exams.questions*', 'teacher.exams.packages*') ? 'is-active' : '' }}" href="{{ route('teacher.exams.questions') }}">
                <x-ui.module-icon name="book" class="sidebar-module-icon" />
                <span class="nav-link-label">Bank soal</span>
            </a>
            <a class="nav-link {{ request()->routeIs('teacher.exams.monitoring') ? 'is-active' : '' }}" href="{{ route('teacher.exams.monitoring') }}">
                <x-ui.module-icon name="clipboard" class="sidebar-module-icon" />
                <span class="nav-link-label">Pemantauan</span>
            </a>
            <a class="nav-link {{ request()->routeIs('teacher.exams.results*') ? 'is-active' : '' }}" href="{{ route('teacher.exams.results') }}">
                <x-ui.module-icon name="chart" class="sidebar-module-icon" />
                <span class="nav-link-label">Penilaian &amp; rekap</span>
            </a>
            <a class="nav-link {{ request()->routeIs('teacher.exams.access*') ? 'is-active' : '' }}" href="{{ route('teacher.exams.access') }}">
                <x-ui.module-icon name="shield" class="sidebar-module-icon" />
                <span class="nav-link-label">Permintaan akses</span>
            </a>
            @if (auth()->user()->person_id && \Illuminate\Support\Facades\DB::table('pkl_mentors')
                ->join('teacher_profiles', 'teacher_profiles.id', '=', 'pkl_mentors.teacher_profile_id')
                ->where('teacher_profiles.person_id', auth()->user()->person_id)
                ->where('teacher_profiles.employment_status', 'active')
                ->where('pkl_mentors.mentor_type', 'school')
                ->where('pkl_mentors.is_active', true)
                ->exists()
                && \Illuminate\Support\Facades\DB::table('modules')->join('school_modules', 'school_modules.module_id', '=', 'modules.id')->where('modules.module_key', 'internships')->where('school_modules.is_enabled', true)->exists())
                <span class="nav-caption">PEMBIMBING PKL</span>
                <a class="nav-link {{ request()->routeIs('mentor.pkl.dashboard') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.dashboard') }}"><x-ui.module-icon name="grid" class="sidebar-module-icon" /><span class="nav-link-label">Ringkasan PKL</span></a>
                <a class="nav-link {{ request()->routeIs('mentor.pkl.students') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.students') }}"><x-ui.module-icon name="users" class="sidebar-module-icon" /><span class="nav-link-label">Siswa binaan</span></a>
                <a class="nav-link {{ request()->routeIs('mentor.pkl.attendance') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.attendance') }}"><x-ui.module-icon name="calendar" class="sidebar-module-icon" /><span class="nav-link-label">Presensi PKL</span></a>
                <a class="nav-link {{ request()->routeIs('mentor.pkl.journals') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.journals') }}"><x-ui.module-icon name="book" class="sidebar-module-icon" /><span class="nav-link-label">Review jurnal</span></a>
                <a class="nav-link {{ request()->routeIs('mentor.pkl.grades*') ? 'is-active' : '' }}" href="{{ route('mentor.pkl.grades') }}"><x-ui.module-icon name="chart" class="sidebar-module-icon" /><span class="nav-link-label">Penilaian PKL</span></a>
            @endif
            @if (\Illuminate\Support\Facades\DB::table('modules')->join('school_modules', 'school_modules.module_id', '=', 'modules.id')->where('modules.module_key', 'student-affairs')->where('school_modules.is_enabled', true)->exists())
                <span class="nav-caption">KESISWAAN GURU</span>
                @foreach (['dashboard' => ['Ringkasan', 'grid'], 'attendance' => ['Presensi kelas', 'calendar'], 'journals' => ['Jurnal mengajar', 'book'], 'assignments' => ['Tugas siswa', 'book'], 'violations' => ['Laporan pembinaan', 'shield']] as $page => [$label, $icon])
                    <a class="nav-link {{ request()->routeIs('teacher.affairs.'.$page, 'teacher.affairs.assignments.submissions') ? 'is-active' : '' }}" href="{{ $page === 'dashboard' ? route('teacher.affairs.dashboard') : route('teacher.affairs.'.$page) }}"><x-ui.module-icon :name="$icon" class="sidebar-module-icon" /><span class="nav-link-label">{{ $label }}</span></a>
                @endforeach
            @endif
            @if (auth()->user()->roles()->where('name', 'Counselor')->where('roles.is_active', true)->exists() && \Illuminate\Support\Facades\DB::table('modules')->join('school_modules', 'school_modules.module_id', '=', 'modules.id')->where('modules.module_key', 'student-affairs')->where('school_modules.is_enabled', true)->exists())
                <span class="nav-caption">RUANG KONSELOR</span>
                @foreach (['dashboard' => ['Ringkasan konselor', 'grid'], 'leaves' => ['Verifikasi izin', 'clipboard'], 'violations' => ['Pembinaan siswa', 'shield'], 'counseling' => ['Sesi konseling', 'users']] as $page => [$label, $icon])
                    <a class="nav-link {{ request()->routeIs('counselor.affairs.'.$page) ? 'is-active' : '' }}" href="{{ route('counselor.affairs.'.$page) }}"><x-ui.module-icon :name="$icon" class="sidebar-module-icon" /><span class="nav-link-label">{{ $label }}</span></a>
                @endforeach
            @endif
        @else
        <span class="nav-caption">RUANG KERJA</span>
        <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" aria-label="Beranda" title="Beranda" @if (request()->routeIs('home')) aria-current="page" @endif>
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
            <span class="nav-link-label">Beranda</span>
        </a>
        @if (auth()->user()->roles()->where('name', 'Administrator')->where('roles.is_active', true)->exists())
            <a class="nav-link {{ request()->routeIs('modules.*') && request()->route('module') === 'core' ? 'is-active' : '' }}" href="{{ route('modules.show', 'core') }}" aria-label="Data dasar" title="Data dasar" @if (request()->routeIs('modules.*') && request()->route('module') === 'core') aria-current="page" @endif>
                <x-ui.module-icon :name="config('modules.domains.core.icon')" class="sidebar-module-icon" />
                <span class="nav-link-label">Data dasar</span>
            </a>
            <span class="nav-caption">MODUL AKTIF</span>
            @php($enabledModuleKeys = \Illuminate\Support\Facades\DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('school_modules.is_enabled', true)
                ->pluck('modules.module_key')
                ->all())
            @foreach (config('modules.domains') as $key => $module)
                @if ($key !== 'core' && $key !== 'system' && in_array($key, $enabledModuleKeys, true))
                    <a class="nav-link {{ request()->routeIs('modules.*') && request()->route('module') === $key ? 'is-active' : '' }}" href="{{ route('modules.show', $key) }}" aria-label="{{ $module['name'] }}" title="{{ $module['name'] }}" @if (request()->routeIs('modules.*') && request()->route('module') === $key) aria-current="page" @endif>
                        <x-ui.module-icon :name="$module['icon'] ?? 'grid'" class="sidebar-module-icon" />
                        <span class="nav-link-label">{{ $module['name'] }}</span>
                    </a>
                @endif
            @endforeach
            <span class="nav-caption">ADMINISTRASI</span>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}" href="{{ route('settings.index') }}" aria-label="Pengaturan" title="Pengaturan" @if (request()->routeIs('settings.*')) aria-current="page" @endif>
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a7.8 7.8 0 0 1-1.8 1l-.3 1.8h-2.8l-.3-1.8a7.8 7.8 0 0 1-1.8-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a7.8 7.8 0 0 1 1.8-1l.3-1.8h2.8l.3 1.8a7.8 7.8 0 0 1 1.8 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2z"/></svg>
                <span class="nav-link-label">Pengaturan</span>
            </a>
        @endif
        @endif
    </nav>
    <div class="sidebar-account">
        <span class="avatar avatar-small" aria-hidden="true">{{ mb_substr(auth()->user()?->name ?? 'S', 0, 1) }}</span>
        <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
    </div>
</aside>
