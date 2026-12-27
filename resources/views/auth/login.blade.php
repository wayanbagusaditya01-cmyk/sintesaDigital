@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <main class="auth-layout">
        <div class="auth-layout-grid">
            <section class="auth-story" aria-labelledby="auth-story-title">
                <div class="auth-illustration">
                    <svg viewBox="0 0 660 390" role="img" aria-labelledby="school-illustration-title">
                        <title id="school-illustration-title">Ilustrasi sekolah dan layanan SintesaDigital</title>
                        <ellipse cx="330" cy="210" rx="258" ry="151" fill="none" stroke="#a9c5f4" stroke-dasharray="6 8" stroke-width="2"/>
                        <circle cx="92" cy="73" r="5" fill="#b9d1fb"/>
                        <circle cx="570" cy="74" r="5" fill="#b9d1fb"/>
                        <circle cx="40" cy="189" r="5" fill="#b9d1fb"/>
                        <circle cx="620" cy="180" r="5" fill="#b9d1fb"/>
                        <path d="M92 256c-18-20-10-47 10-53 4-23 30-34 51-20 21-17 52-6 55 18 27 3 39 34 22 55z" fill="#e1ebff"/>
                        <path d="M421 254c-17-20-9-47 11-53 4-23 30-34 51-20 21-17 52-6 55 18 27 3 39 34 22 55z" fill="#e1ebff"/>
                        <ellipse cx="330" cy="337" rx="242" ry="13" fill="#d4e2fb"/>
                        <path d="M168 238h324v98H168z" fill="#fff" stroke="#b8cdf1" stroke-width="3"/>
                        <path d="M212 198h236v138H212z" fill="#fff" stroke="#b8cdf1" stroke-width="3"/>
                        <path d="M187 238h26v98h-26zm236 0h26v98h-26z" fill="#dce8fc"/>
                        <path d="m190 204 140-78 140 78v15H190z" fill="#3478ed"/>
                        <path d="m257 202 73-43 73 43v11H257z" fill="#1e5fc8"/>
                        <path d="M319 147h22v-24h-22z" fill="#3478ed"/>
                        <circle cx="330" cy="185" r="18" fill="#fff" stroke="#a8c1eb" stroke-width="3"/>
                        <path d="M330 174v12l8 5" fill="none" stroke="#3478ed" stroke-linecap="round" stroke-width="3"/>
                        <path d="M238 232h25v28h-25zm48 0h25v28h-25zm86 0h25v28h-25zm-48 0h25v28h-25zM238 278h25v28h-25zm48 0h25v28h-25zm86 0h25v28h-25z" fill="#6fa1f5"/>
                        <path d="M318 276h24v60h-24z" fill="#1e5fc8"/>
                        <circle cx="337" cy="307" r="2" fill="#dce8fc"/>
                        <path d="M148 264v72m-15-59 15 13 14-13m-29 34 15 12 14-12M508 264v72m-15-59 15 13 14-13m-29 34 15 12 14-12" fill="none" stroke="#6b9bea" stroke-linecap="round" stroke-linejoin="round" stroke-width="5"/>
                        <path d="M101 336h458" stroke="#285da9" stroke-linecap="round" stroke-width="6"/>

                        <g>
                            <rect x="61" y="91" width="92" height="78" rx="13" fill="#fff" stroke="#d7e3f7" stroke-width="3"/>
                            <path d="M91 107h23l11 11v22H91z" fill="#3478ed"/>
                            <path d="M114 107v11h11m-26 7h17m-17 7h17m-17 7h10" fill="none" stroke="#fff" stroke-linecap="round" stroke-width="2"/>
                            <text x="107" y="157" fill="#243751" font-size="12" font-weight="700" text-anchor="middle">SPMB</text>
                        </g>
                        <g>
                            <rect x="269" y="17" width="104" height="79" rx="13" fill="#fff" stroke="#d7e3f7" stroke-width="3"/>
                            <path d="m294 45 27-12 27 12-27 12z" fill="#3478ed"/>
                            <path d="M304 51v12c11 9 23 9 34 0V51m10-6v15" fill="none" stroke="#3478ed" stroke-linecap="round" stroke-width="3"/>
                            <circle cx="348" cy="62" r="3" fill="#3478ed"/>
                            <text x="321" y="84" fill="#243751" font-size="12" font-weight="700" text-anchor="middle">Akademik</text>
                        </g>
                        <g>
                            <rect x="505" y="91" width="92" height="78" rx="13" fill="#fff" stroke="#d7e3f7" stroke-width="3"/>
                            <rect x="536" y="105" width="30" height="28" rx="4" fill="#3478ed"/>
                            <path d="M536 111h30m-21-9v7m12-7v7m-13 12 5 5 10-10" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>
                            <text x="551" y="157" fill="#243751" font-size="12" font-weight="700" text-anchor="middle">Ujian</text>
                        </g>
                        <g>
                            <rect x="20" y="206" width="104" height="82" rx="13" fill="#fff" stroke="#d7e3f7" stroke-width="3"/>
                            <circle cx="53" cy="229" r="7" fill="#3478ed"/>
                            <circle cx="72" cy="224" r="8" fill="#3478ed"/>
                            <circle cx="92" cy="229" r="7" fill="#3478ed"/>
                            <path d="M40 251c0-10 8-16 17-16s17 6 17 16m-11 0c0-12 8-19 18-19s18 7 18 19" fill="none" stroke="#3478ed" stroke-linecap="round" stroke-width="7"/>
                            <text x="72" y="277" fill="#243751" font-size="12" font-weight="700" text-anchor="middle">Kesiswaan</text>
                        </g>
                        <g>
                            <rect x="536" y="206" width="104" height="82" rx="13" fill="#fff" stroke="#d7e3f7" stroke-width="3"/>
                            <path d="M565 225h46v29h-46z" fill="#3478ed"/>
                            <path d="m565 232 23 15 23-15m-30-14h14" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>
                            <text x="588" y="277" fill="#243751" font-size="12" font-weight="700" text-anchor="middle">PKL</text>
                        </g>
                    </svg>
                </div>
                <div class="auth-story-copy">
                    <h1 id="auth-story-title">Satu Akses untuk Layanan Sekolah</h1>
                    <p>Masuk untuk mengakses layanan sekolah sesuai peran dan hak akses Anda.</p>
                </div>
            </section>

            <section class="auth-card" aria-labelledby="login-title">
                <h2 id="login-title">Masuk ke SintesaDigital</h2>
                <p class="auth-card-description">Gunakan akun yang telah terdaftar.</p>

                <form method="post" action="{{ route('login.store') }}" class="auth-form">
                    @csrf
                    <div class="auth-field">
                        <label for="email">Email</label>
                        <div class="auth-input-wrap">
                            <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Masukkan email akun Anda" autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" required autofocus>
                        </div>
                        @error('email')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="auth-field">
                        <label for="password">Kata sandi</label>
                        <div class="auth-input-wrap">
                            <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" required>
                            <button class="auth-password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-controls="password" aria-pressed="false">
                                <svg class="eye-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-off-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.2 4.1M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3-.5"/></svg>
                            </button>
                        </div>
                        @error('password')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <button class="button auth-submit" type="submit">Masuk</button>
                </form>

                <div class="auth-access-note"><span>Akses tersedia sesuai peran dan izin akun.</span></div>
            </section>
        </div>
    </main>
@endsection
