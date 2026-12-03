<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Masuk ke Akun Klien | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-client-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pa-page">
    @include('auth.partials.client-header')

    <main class="pa-auth-main pa-login-main">
        <section class="pa-auth-copy">
            <span class="pa-pill pa-pill-strong"><i></i> Portal Klien &amp; Mitra Industri Polinela</span>
            <h1>Kelola Proyek Freelance &amp; Akses Talenta Vokasi Unggulan Polinela</h1>
            <p class="pa-lead">Platform kolaborasi resmi Politeknik Negeri Lampung menghubungkan UMKM, perusahaan, dan institusi dengan mahasiswa bertalenta siap kerja bersertifikasi kompetensi.</p>

            <div class="pa-feature-grid">
                <article class="pa-feature-card">
                    <span class="pa-feature-icon">▣</span>
                    <h3>Dana Escrow</h3>
                    <p>Pembayaran aman dicairkan pasca approval</p>
                </article>
                <article class="pa-feature-card">
                    <span class="pa-feature-icon">✿</span>
                    <h3>NIM &amp; Portofolio</h3>
                    <p>Terverifikasi resmi dari database SIAKAD</p>
                </article>
            </div>

            <div class="pa-trust-row">
                <div class="pa-avatar-stack"><span>PL</span><span>▦</span><span>✓</span></div>
                <p><strong>20+ Mitra Industri &amp; UMKM</strong> telah bermitra dalam proyek riil mahasiswa Polinela.</p>
            </div>
        </section>

        <section class="pa-auth-card pa-login-card" aria-labelledby="client-login-title">
            <div class="pa-card-headline">
                <span class="pa-pill pa-pill-blue">▣ &nbsp; Portal Klien &amp; Mitra UMKM</span>
                <span class="pa-trusted-dot"><i></i> Resmi Polinela</span>
            </div>
            <h2 id="client-login-title">Masuk ke Akun Klien</h2>
            <p class="pa-card-intro">Silakan masukkan kredensial akun Klien untuk mengelola penugasan dan rekrutmen talenta.</p>

            @if (session('status'))
                <div class="pa-alert pa-alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="pa-alert pa-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.client.authenticate') }}" class="pa-form">
                @csrf
                <label for="client-email">Email Terdaftar</label>
                <div class="pa-input-wrap">
                    <span class="pa-input-icon">✉</span>
                    <input id="client-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" autocomplete="username" maxlength="100" required autofocus>
                </div>
                <small class="pa-field-help">Gunakan email aktif penanggung jawab proyek yang terdaftar.</small>

                <div class="pa-label-row"><label for="client-password">Kata Sandi</label><small>Min. 8 karakter</small></div>
                <div class="pa-input-wrap">
                    <span class="pa-input-icon">♙</span>
                    <input id="client-password" type="password" name="password" placeholder="Masukkan kata sandi akun" autocomplete="current-password" required>
                    <button class="pa-eye" type="button" data-toggle-password="client-password" aria-label="Tampilkan kata sandi">◎</button>
                </div>

                <div class="pa-form-options">
                    <label class="pa-check"><input type="checkbox" name="remember" value="1"><span></span> Ingat saya di perangkat ini</label>
                    <a href="{{ route('client.password.request.email') }}">Lupa kata sandi?</a>
                </div>
                <button class="pa-primary-button" type="submit">Masuk sebagai Client <span>→</span></button>
            </form>

            <div class="pa-divider"><span></span> ATAU <span></span></div>
            <button class="pa-secondary-button pa-disabled-button" type="button" disabled title="Google Workspace OAuth belum dikonfigurasi"> <b class="pa-google-g">G</b> Masuk dengan Google Workspace</button>
            <p class="pa-form-footnote">Belum punya akun Klien? <a href="{{ route('register.client') }}">Daftar sekarang</a></p>
            <div class="pa-card-security"><span>♢</span><p><strong>Keamanan Terverifikasi</strong> — Transaksi proyek dilindungi sistem escrow POLAR &amp; enkripsi data standar industri.</p></div>
        </section>
    </main>

    @include('auth.partials.client-footer', ['footerBrand' => 'POLAR Client Portal'])
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.textContent = visible ? '◉' : '◎';
                button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        });
    </script>
</body>
</html>
