<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f8ff">
    <title>Login Administrator | POLAR Gateway</title>
    <link rel="stylesheet" href="{{ asset('css/polar-admin-login.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pa-page">
    <header class="pa-header">
        <a class="pa-brand" href="{{ route('admin.login') }}" aria-label="POLAR Gateway Administrator">
            <span class="pa-brand-mark" aria-hidden="true"><img src="{{ asset('images/polar-brand-logo.jpeg') }}" alt="" width="48" height="48" decoding="async"></span>
            <span class="pa-brand-copy">
                <span class="pa-brand-name">POLAR <b>GATEWAY</b></span>
                <small>Politeknik Negeri Lampung</small>
            </span>
        </a>
        <div class="pa-header-right">
            <span class="pa-header-login">Login</span>
            <span class="pa-header-divider" aria-hidden="true"></span>
            <span class="pa-system-status"><i></i> Sistem Aktif</span>
            <span class="pa-user-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.2"/><path d="M5.8 19c.5-3.1 2.6-4.7 6.2-4.7s5.7 1.6 6.2 4.7"/></svg>
            </span>
        </div>
    </header>

    <main class="pa-main">
        <section class="pa-login-shell" aria-label="Portal login administrator">
            <aside class="pa-info-panel">
                <div class="pa-gateway-lockup">
                    <span class="pa-gateway-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 4.8 6v5.2c0 4.8 2.8 8 7.2 9.8 4.4-1.8 7.2-5 7.2-9.8V6L12 3Z"/><path d="M9.4 11.7V10a2.6 2.6 0 0 1 5.2 0v1.7M8.6 11.7h6.8v4.1H8.6z"/></svg>
                    </span>
                    <span><small>POLAR GATEWAY</small><strong>UPT TIK • Polinela</strong></span>
                </div>

                <h1>POLAR Administration</h1>
                <p class="pa-info-lead">Kelola dan pantau seluruh aktivitas ekosistem POLAR melalui satu sistem terintegrasi.</p>

                <div class="pa-feature-list">
                    <article class="pa-feature-card">
                        <span class="pa-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="5" r="2"/><circle cx="5.5" cy="11" r="2"/><circle cx="18.5" cy="11" r="2"/><circle cx="8" cy="19" r="2"/><circle cx="16" cy="19" r="2"/><path d="m10.5 6.5-3.5 3m6.5-3 3.5 3M7 13l.5 4m9.5-4-.5 4m-7 2h5"/></svg>
                        </span>
                        <span><strong>Sistem Terintegrasi Multi-Peran</strong><small>Sinkronisasi data Mahasiswa, Klien, dan Mitra Perusahaan terpusat.</small></span>
                    </article>
                    <article class="pa-feature-card">
                        <span class="pa-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="m12 3 2 2.1 2.9-.2.9 2.7 2.5 1.4-.8 2.8.8 2.8-2.5 1.4-.9 2.7-2.9-.2L12 21l-2-2.1-2.9.2-.9-2.7-2.5-1.4.8-2.8-.8-2.8 2.5-1.4.9-2.7 2.9.2L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <span><strong>Pengawasan Kemitraan &amp; Karier</strong><small>Validasi proyek freelance dan penjaminan mutu mutu karier vokasi.</small></span>
                    </article>
                    <article class="pa-feature-card">
                        <span class="pa-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 4.5 6v5.1c0 4.8 2.9 8.2 7.5 9.9 4.6-1.7 7.5-5.1 7.5-9.9V6L12 3Z"/><path d="M12 3v18M4.7 6.1 12 9v12"/></svg>
                        </span>
                        <span><strong>Portal Khusus Terotorisasi</strong><small>Hak akses berjenjang staf Politeknik Negeri Lampung.</small></span>
                    </article>
                </div>

                <div class="pa-restricted-note">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
                    <span>Akses Terbatas: Hanya untuk staf &amp; administrator resmi POLAR Polinela.</span>
                </div>
            </aside>

            <section class="pa-form-panel" aria-labelledby="pa-login-title">
                <div class="pa-form-content">
                    <div class="pa-form-topline">
                        <span class="pa-security-badge"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4.8 6v5.2c0 4.8 2.8 8 7.2 9.8 4.4-1.8 7.2-5 7.2-9.8V6L12 3Z"/></svg> PORTAL KEAMANAN ADMINISTRATOR</span>
                        <span class="pa-tls-badge"><i></i> TLS 1.3 Terenkripsi</span>
                    </div>

                    <h2 id="pa-login-title">Masuk sebagai Administrator</h2>
                    <p class="pa-form-intro">Silakan masuk menggunakan akun administrator Anda.</p>

                    @if (session('status'))
                        <div class="pa-alert pa-alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="pa-alert pa-alert-error" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.authenticate') }}" class="pa-form">
                        @csrf
                        <div class="pa-field-group">
                            <div class="pa-label-row">
                                <label for="pa-email">Email Administrator</label>
                                <small>Domain resmi &#64;polinela.ac.id</small>
                            </div>
                            <div class="pa-input-wrap">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="1.5"/><path d="m4.5 7 7.5 5.5L19.5 7"/></svg>
                                <input id="pa-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@polinela.ac.id" autocomplete="username" maxlength="100" required autofocus>
                            </div>
                        </div>

                        <div class="pa-field-group pa-password-group">
                            <div class="pa-label-row">
                                <label for="pa-password">Kata Sandi</label>
                                <button class="pa-simulation-link" type="button" data-simulation-toggle>Simulasi Galat Kredensial</button>
                            </div>
                            <div class="pa-simulation-note" data-simulation-note hidden>Untuk menguji pesan kesalahan, gunakan kredensial yang tidak valid. Sistem akan menolak login dan menampilkan pesan autentikasi.</div>
                            <div class="pa-input-wrap">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5.5" y="10" width="13" height="10.5" rx="1.7"/><path d="M8.5 10V7a3.5 3.5 0 0 1 7 0v3m-3.5 4v2.5"/></svg>
                                <input id="pa-password" type="password" name="password" placeholder="Masukkan kata sandi akun" autocomplete="current-password" required>
                                <button class="pa-eye-button" type="button" data-toggle-password aria-label="Tampilkan kata sandi">
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="pa-options-row">
                            <label class="pa-remember"><input type="checkbox" name="remember" value="1"><span></span> Ingat sesi admin di perangkat ini</label>
                            <small>Sesi terenkripsi 8 jam</small>
                        </div>

                        <button class="pa-submit-button" type="submit">Masuk ke Dashboard <span aria-hidden="true">→</span></button>
                    </form>
                </div>

                <div class="pa-help-strip">
                    <span class="pa-help-copy"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.1 1.9c-1.1.8-1.7 1.2-1.7 2.6m0 3v.1"/></svg> Kendala akses akun administrator? <a href="mailto:tik@polinela.ac.id?subject=Bantuan%20Akun%20Administrator%20POLAR">Hubungi Super Admin UPT TIK</a></span>
                    <span class="pa-extension">Ekstensi Internal: 104 / 108</span>
                </div>
            </section>
        </section>
    </main>

    <footer class="pa-footer">
        <span><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4.8 6v5.2c0 4.8 2.8 8 7.2 9.8 4.4-1.8 7.2-5 7.2-9.8V6L12 3Z"/></svg> © POLAR — Politeknik Negeri Lampung. Portal Administrasi Resmi Terverifikasi.</span>
        <span><strong>Pusat Data &amp; Informasi Terpadu</strong><b>v2.4.0-Enterprise</b></span>
    </footer>

    <script>
        (() => {
            const password = document.getElementById('pa-password');
            const eye = document.querySelector('[data-toggle-password]');
            eye?.addEventListener('click', () => {
                const visible = password.type === 'password';
                password.type = visible ? 'text' : 'password';
                eye.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
            const simulationButton = document.querySelector('[data-simulation-toggle]');
            const simulationNote = document.querySelector('[data-simulation-note]');
            simulationButton?.addEventListener('click', () => {
                simulationNote.hidden = !simulationNote.hidden;
            });
        })();
    </script>
</body>
</html>
