<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Login Mahasiswa | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="ps-page ps-login-page">
    <header class="ps-login-header">
        <a class="ps-brand" href="{{ route('login') }}" aria-label="POLAR">
            <span class="ps-brand-mark" aria-hidden="true"><img src="{{ asset('images/polar-brand-logo.jpeg') }}" alt="" width="48" height="48" decoding="async"></span>
            <span class="ps-brand-copy"><strong>POLAR</strong><small>Politeknik Negeri Lampung</small></span>
        </a>
        <nav class="ps-login-nav" aria-label="Navigasi">
            <a href="mailto:tik@polinela.ac.id">Bantuan</a>
            <span></span>
            <a class="ps-mitra-link" href="{{ route('login') }}"><b>▤</b> Bukan Mahasiswa? &nbsp;Masuk Mitra/Klien</a>
        </nav>
    </header>

    <main class="ps-login-main">
        <section class="ps-login-hero">
            <span class="ps-login-pill"><i>✿</i> Platform Resmi Karir Polinela</span>
            <div class="ps-hero-eyebrow">POLAR • EKOSISTEM TALENTA VOKASI</div>
            <h1>Wujudkan Karier Impian &amp; Portofolio Freelance Bersama POLAR</h1>
            <p>Akses ribuan proyek industri terkurasi, magang bersertifikat, dan peluang freelance bergengsi. Seluruh riwayat proyek tersinkronisasi otomatis dengan SIAKAD dan terjamin sistem pembayaran escrow aman.</p>
            <img class="ps-login-hero-image" src="{{ asset('images/polar-mahasiswa-login-hero.jpg') }}" alt="Mahasiswa Polinela berkolaborasi dalam kegiatan vokasi dan proyek industri">
        </section>

        <section class="ps-login-card" aria-labelledby="student-login-title">
            <div class="ps-login-card-badge"><span>♧</span> Mahasiswa Polinela</div>
            <h2 id="student-login-title">Login Mahasiswa</h2>
            <p class="ps-login-card-intro">Gunakan kredensial akun kampus Anda untuk mengakses lowongan dan proyek.</p>

            @if (session('status'))
                <div class="ps-alert ps-alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="ps-alert ps-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.student.authenticate') }}" class="ps-login-form">
                @csrf
                <div class="ps-field-heading"><label for="student-login-email">Email Kampus</label><small>@polinela.ac.id atau @student.polinela.ac.id</small></div>
                <div class="ps-login-input">
                    <span class="ps-field-icon">✉</span>
                    <input id="student-login-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@student.polinela.ac.id" autocomplete="username" maxlength="100" required autofocus>
                    <span class="ps-domain-chip">2 DOMAIN</span>
                </div>

                <div class="ps-field-heading ps-password-heading"><label for="student-login-password">Kata Sandi</label></div>
                <div class="ps-login-input">
                    <span class="ps-field-icon">♙</span>
                    <input id="student-login-password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    <button class="ps-eye" type="button" data-toggle-password="student-login-password" aria-label="Tampilkan kata sandi">◎</button>
                </div>

                <div class="ps-login-options">
                    <label class="ps-check"><input type="checkbox" name="remember" value="1"><span></span> Ingat saya</label>
                    <a href="{{ route('student.password.request.email') }}">Lupa kata sandi?</a>
                </div>

                <button class="ps-primary-button" type="submit">Masuk <span>→</span></button>
            </form>

            <div class="ps-login-divider"><span></span><span></span></div>
            <p class="ps-login-register">Belum punya akun? <a href="{{ route('register.student') }}">Daftar sekarang</a></p>
        </section>
    </main>

    <footer class="ps-login-footer">
        <span>© 2024 <strong>POLAR</strong> • Politeknik Negeri Lampung. Hak Cipta Dilindungi.</span>
        <nav><a href="{{ route('login') }}">Privasi</a><i>•</i><a href="{{ route('login') }}">Syarat &amp; Ketentuan</a><i>•</i><a href="{{ route('login') }}">Panduan Mahasiswa</a><i>•</i><a href="mailto:tik@polinela.ac.id">Kontak Kampus</a></nav>
    </footer>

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
