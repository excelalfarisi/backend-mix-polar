<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Masuk sebagai {{ $roleLabel }} | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-auth-shared-login.css') }}?v=20261125-client-2">
</head>
<body class="{{ $role === 'CLIENT' ? 'polar-client-login' : 'polar-shared-login' }}">
@if ($role === 'CLIENT')
    <div class="plc-page">
        <header class="plc-header">
            <div class="plc-header-inner">
                <a class="plc-brand" href="{{ route('login') }}" aria-label="POLAR">
                    <span class="plc-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 36 36" role="img" aria-hidden="true">
                            <g fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round">
                                <path d="M18 18 9 9m9 9 9-9M18 18 8 25m10-7 10 7M18 18v11M9 9l-1-4m1 4 4-1m14-3-1 4m1-4 4 1M8 25l-4 1m4-1 1 4m19-4 4 1m-4-1-1 4M18 29l-3 3m3-3 3 3" />
                            </g>
                            <g fill="currentColor">
                                <circle cx="18" cy="18" r="3.2"/><circle cx="8" cy="8" r="3"/><circle cx="28" cy="8" r="3"/>
                                <circle cx="7" cy="25" r="3"/><circle cx="29" cy="25" r="3"/><circle cx="18" cy="30" r="3"/>
                            </g>
                        </svg>
                    </span>
                    <span class="plc-brand-name">POLAR</span>
                    <span class="plc-brand-divider" aria-hidden="true"></span>
                    <span class="plc-official"><i></i> Polinela Official</span>
                </a>

                <nav class="plc-header-nav" aria-label="Navigasi utama">
                    <a class="plc-help-link" href="mailto:tik@polinela.ac.id">
                        <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="8"/><path d="M7.8 7.4a2.3 2.3 0 1 1 3.9 1.7c-1.2 1-1.7 1.2-1.7 2.6M10 14.5h.01"/></svg>
                        Pusat Bantuan
                    </a>
                    <a class="plc-switch-link" href="{{ route('login') }}">Masuk Mahasiswa / Mitra <span aria-hidden="true">→</span></a>
                </nav>
            </div>
        </header>

        <main class="plc-main">
            <section class="plc-hero" aria-labelledby="plc-hero-title">
                <div class="plc-eyebrow"><i></i> Portal Klien &amp; Mitra Industri Polinela</div>
                <h1 id="plc-hero-title">Kelola Proyek Freelance &amp; Akses Talenta Vokasi Unggulan Polinela</h1>
                <p class="plc-hero-description">Platform kolaborasi resmi Politeknik Negeri Lampung menghubungkan UMKM, perusahaan, dan institusi dengan mahasiswa bertalenta siap kerja bersertifikasi kompetensi.</p>

                <div class="plc-feature-cards">
                    <article class="plc-feature-card">
                        <span class="plc-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M7 6V4h10v2M3 11h18M8 15h3"/><circle cx="17" cy="15" r="1"/></svg>
                        </span>
                        <h2>Dana Escrow</h2>
                        <p>Pembayaran aman dicairkan pasca approval</p>
                    </article>
                    <article class="plc-feature-card">
                        <span class="plc-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="m12 2 2.1 2.1 3-.2.8 2.9 2.5 1.7-1 2.8 1 2.8-2.5 1.7-.8 2.9-3-.2L12 21l-2.1-2.1-3 .2-.8-2.9-2.5-1.7 1-2.8-1-2.8 2.5-1.7.8-2.9 3 .2L12 2Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <h2>NIM &amp; Portofolio</h2>
                        <p>Terverifikasi resmi dari database SIAKAD</p>
                    </article>
                </div>

                <div class="plc-partner-proof">
                    <div class="plc-avatar-stack" aria-hidden="true">
                        <span class="plc-avatar plc-avatar-one">PL</span>
                        <span class="plc-avatar plc-avatar-two">
                            <svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7h14v14M9 7V3h6v4M8 11h2m4 0h2M8 15h2m4 0h2M11 21v-3h2v3"/></svg>
                        </span>
                        <span class="plc-avatar plc-avatar-three">
                            <svg viewBox="0 0 24 24"><path d="M12 2 20 5v6c0 5-3.4 8.5-8 11-4.6-2.5-8-6-8-11V5l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>
                        </span>
                    </div>
                    <p><strong>20+ Mitra Industri &amp; UMKM</strong> telah bermitra dalam proyek riil mahasiswa Polinela.</p>
                </div>
            </section>

            <section class="plc-login-card" aria-labelledby="plc-login-title">
                <div class="plc-card-content">
                    <div class="plc-card-topline">
                        <span class="plc-card-badge">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="6" width="14" height="11" rx="2"/><path d="M7 6V4h6v2M6 10h8M8 13h4"/></svg>
                            Portal Klien &amp; Mitra UMKM
                        </span>
                        <span class="plc-card-official"><i></i> Resmi Polinela</span>
                    </div>

                    <h2 id="plc-login-title">Masuk ke Akun Klien</h2>
                    <p class="plc-card-description">Silakan masukkan kredensial akun Klien untuk mengelola penugasan dan rekrutmen talenta.</p>

                    @if (session('status'))
                        <div class="plc-alert plc-alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="plc-alert plc-alert-error" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ $formAction }}" class="plc-form">
                        @csrf
                        <div class="plc-field plc-email-field">
                            <label for="pl-email">Email Terdaftar</label>
                            <div class="plc-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                                <input id="pl-email" type="email" name="email" value="{{ old('email') }}"
                                    placeholder="nama@perusahaan.com" autocomplete="username" maxlength="100" required autofocus>
                            </div>
                            <small>Gunakan email aktif penanggung jawab proyek yang terdaftar.</small>
                        </div>

                        <div class="plc-field plc-password-field">
                            <div class="plc-label-row">
                                <label for="pl-password">Kata Sandi</label>
                                <span>Min. 8 karakter</span>
                            </div>
                            <div class="plc-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
                                <input id="pl-password" type="password" name="password" placeholder="Masukkan kata sandi akun"
                                    autocomplete="current-password" required>
                                <button type="button" class="plc-eye" data-toggle-password aria-label="Tampilkan kata sandi">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="plc-form-options">
                            <label class="plc-remember"><input type="checkbox" name="remember" value="1"><span></span> Ingat saya di perangkat ini</label>
                            @if ($showForgot)
                                <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                            @else
                                <a href="mailto:tik@polinela.ac.id?subject=Bantuan%20Reset%20Kata%20Sandi%20POLAR">Lupa kata sandi?</a>
                            @endif
                        </div>

                        <button type="submit" class="plc-submit">Masuk sebagai Client <span aria-hidden="true">→</span></button>
                    </form>

                    <div class="plc-divider"><span></span> ATAU <span></span></div>
                    @if ($showGoogle)
                        <a class="plc-google" href="{{ route('google.redirect') }}"><span class="plc-google-mark">G</span> Masuk dengan Google Workspace</a>
                    @else
                        <button class="plc-google plc-google-unavailable" type="button" disabled title="Login Google Workspace belum dikonfigurasi">
                            <span class="plc-google-mark">G</span> Masuk dengan Google Workspace
                        </button>
                    @endif

                    <p class="plc-register">Belum punya akun Klien?
                        @if (!empty($registerUrl))
                            <a href="{{ $registerUrl }}">Daftar sekarang</a>
                        @else
                            <a href="mailto:tik@polinela.ac.id?subject=Pendaftaran%20Akun%20Klien%20POLAR">Daftar sekarang</a>
                        @endif
                    </p>
                </div>

                <div class="plc-security-note">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 20 5v6c0 5-3.4 8.5-8 11-4.6-2.5-8-6-8-11V5l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>
                    <p><strong>Keamanan Terverifikasi</strong><span> — Transaksi proyek dilindungi sistem escrow POLAR &amp; enkripsi data standar industri</span></p>
                </div>
            </section>
        </main>

        <footer class="plc-footer">
            <div><strong>POLAR</strong><span class="plc-footer-dot">•</span><span>© {{ date('Y') }} Politeknik Negeri Lampung. Hak Cipta Dilindungi.</span></div>
            <nav aria-label="Tautan footer">
                <a href="mailto:tik@polinela.ac.id">Pusat Bantuan</a>
                <span>Privasi</span>
                <span>Syarat &amp; Ketentuan</span>
            </nav>
        </footer>
    </div>
@else
    <header class="pl-header">
        <a class="pl-brand" href="{{ route('login') }}" aria-label="POLAR">
            <span class="pl-brand-mark">✣</span>
            <span><strong>POLAR</strong><small>POLITEKNIK NEGERI LAMPUNG</small></span>
        </a>
        <div class="pl-header-right">
            <a href="mailto:tik@polinela.ac.id">Pusat Bantuan</a>
            <a class="pl-admin-link" href="{{ route('admin.login') }}">Login Administrator <span>↗</span></a>
        </div>
    </header>

    <main class="pl-main">
        <section class="pl-hero">
            <span class="pl-eyebrow"><i></i>{{ $heroEyebrow }}</span>
            <h1>{{ $heroTitle }}</h1>
            <p>{{ $heroDescription }}</p>
            <div class="pl-benefits">
                <div><span class="pl-benefit-icon">✓</span><span><b>Ekosistem Terintegrasi</b><small>Proyek, komunikasi, dan aktivitas dalam satu akun.</small></span></div>
                <div><span class="pl-benefit-icon">◇</span><span><b>Aktivitas Transparan</b><small>Riwayat penawaran, pekerjaan, dan transaksi tercatat.</small></span></div>
                <div><span class="pl-benefit-icon">⌁</span><span><b>Kolaborasi Vokasi</b><small>Terhubung dengan talenta dan mitra industri Polinela.</small></span></div>
            </div>
            <div class="pl-campus-note"><span>POLAR</span><p>Platform karier, proyek, dan kolaborasi vokasi<br>Politeknik Negeri Lampung.</p></div>
        </section>

        <section class="pl-card" aria-labelledby="pl-login-title">
            <div class="pl-card-top">
                <span class="pl-card-kicker">MASUK KE EKOSISTEM POLAR</span>
                <span class="pl-secure"><i></i> Secure Login</span>
            </div>
            <h2 id="pl-login-title">Selamat datang kembali</h2>
            <p class="pl-card-description">Pilih jenis akun, lalu masukkan email dan kata sandi yang terdaftar.</p>

            <div class="pl-role-tabs" role="tablist" aria-label="Pilih jenis akun">
                <a role="tab" aria-selected="{{ $role === 'STUDENT' ? 'true' : 'false' }}" class="{{ $role === 'STUDENT' ? 'active' : '' }}" href="{{ route('login.student') }}">Mahasiswa</a>
                <a role="tab" aria-selected="{{ $role === 'CLIENT' ? 'true' : 'false' }}" class="{{ $role === 'CLIENT' ? 'active' : '' }}" href="{{ route('login.client') }}">Klien</a>
                <a role="tab" aria-selected="{{ $role === 'COMPANY' ? 'true' : 'false' }}" class="{{ $role === 'COMPANY' ? 'active' : '' }}" href="{{ route('login.company') }}">Perusahaan</a>
            </div>

            <div class="pl-selected-role">
                <span class="pl-role-symbol">{{ $role === 'STUDENT' ? 'S' : ($role === 'CLIENT' ? 'K' : 'P') }}</span>
                <span><b>Login {{ $roleLabel }}</b><small>{{ $roleDescription }}</small></span>
            </div>

            @if (session('status'))
                <div class="pl-alert pl-alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="pl-alert pl-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ $formAction }}" class="pl-form">
                @csrf
                <label for="pl-email">{{ $emailLabel }}</label>
                <div class="pl-input-wrap">
                    <span aria-hidden="true">✉</span>
                    <input id="pl-email" type="email" name="email" value="{{ old('email') }}"
                        placeholder="{{ $emailPlaceholder }}" autocomplete="username" maxlength="100" required autofocus>
                </div>

                <div class="pl-password-heading"><label for="pl-password">Kata sandi</label></div>
                <div class="pl-input-wrap">
                    <span aria-hidden="true">⌑</span>
                    <input id="pl-password" type="password" name="password" placeholder="Masukkan kata sandi"
                        autocomplete="current-password" required>
                    <button type="button" class="pl-eye" data-toggle-password aria-label="Tampilkan kata sandi">◉</button>
                </div>

                <div class="pl-form-options">
                    <label class="pl-remember"><input type="checkbox" name="remember" value="1"><span></span> Ingat saya</label>
                    @if ($showForgot)
                        <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                    @else
                        <a href="mailto:tik@polinela.ac.id?subject=Bantuan%20Akun%20POLAR">Butuh bantuan?</a>
                    @endif
                </div>

                <button type="submit" class="pl-submit">Masuk sebagai {{ $roleLabel }} <span>→</span></button>
            </form>

            @if ($showGoogle)
                <div class="pl-divider"><span></span> ATAU <span></span></div>
                <a class="pl-google" href="{{ route('google.redirect') }}"><b>G</b> Lanjutkan dengan Google</a>
            @endif

            @if (!empty($registerUrl))
                <p class="pl-register">Belum memiliki akun? <a href="{{ $registerUrl }}">{{ $registerLabel }}</a></p>
            @else
                <p class="pl-register">Belum memiliki akun? <a href="mailto:tik@polinela.ac.id">Hubungi Pusat Bantuan</a></p>
            @endif
            <p class="pl-note">{{ $note }}</p>
        </section>
    </main>

    <footer class="pl-footer">
        <span>© {{ date('Y') }} POLAR · Politeknik Negeri Lampung</span>
        <span>Privasi · Syarat &amp; Ketentuan · Pusat Bantuan</span>
    </footer>
@endif

<script>
    document.querySelector('[data-toggle-password]')?.addEventListener('click', function () {
        const input = document.getElementById('pl-password');
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        this.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        this.innerHTML = visible
            ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 6.2A10.5 10.5 0 0 1 12 6c6.4 0 10 6 10 6a15 15 0 0 1-3 3.7M6.2 6.2C3.6 7.8 2 12 2 12s3.6 6 10 6c1.2 0 2.3-.2 3.3-.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>'
            : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>';
    });
</script>
</body>
</html>
