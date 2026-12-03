<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f8ff">
    <title>Masuk ke Portal Mitra Perusahaan | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-company-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pco-page">
    @include('auth.partials.company-header')
    <div class="pco-topline">
        <a href="{{ route('login') }}">← &nbsp;Kembali ke Pilih Role</a>
        <span><i></i> Sistem Registrasi Mitra Vokasi Aktif (TA 2024/2025)</span>
    </div>
    <main class="pco-main pco-login-main">
        <section class="pco-copy">
            <span class="pco-pill">▦ Mitra Perusahaan / Instansi</span>
            <h1>Masuk ke Portal<br><em>Mitra Perusahaan</em></h1>
            <p>Selamat datang kembali! Masuk untuk mengelola lowongan magang, rekrutmen kerja, dan kolaborasi talenta vokasi POLAR Politeknik Negeri Lampung.</p>
            <div class="pco-security-line"><span>♙</span> Enkripsi TLS 1.3 • Diawasi Langsung oleh UPT Kerjasama Polinela</div>
        </section>

        <section class="pco-card pco-login-card" aria-labelledby="company-login-title">
            <span class="pco-pill">▦ Akun Perusahaan</span>
            <h2 id="company-login-title">Masuk ke Akun Mitra</h2>
            <p class="pco-card-intro">Masukkan email PIC yang digunakan saat mendaftar. Gmail pribadi maupun email institusi dapat digunakan.</p>
            @if (session('status'))<div class="pco-alert pco-alert-success" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="pco-alert pco-alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login.company.authenticate') }}" class="pco-form">
                @csrf
                <label for="company-email">Email PIC (Gmail atau Email Lainnya) <b>*</b></label>
                <div class="pco-input"><span>✉</span><input id="company-email" type="email" name="email" value="{{ old('email') }}" placeholder="contoh@gmail.com" autocomplete="username" maxlength="100" required autofocus></div>
                <small class="pco-field-note">Akun hanya dapat digunakan setelah email diverifikasi dan pendaftaran disetujui Admin POLAR.</small>
                <label for="company-password">Kata Sandi <b>*</b></label>
                <div class="pco-input"><span>♙</span><input id="company-password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required><button type="button" data-toggle-password="company-password" aria-label="Tampilkan kata sandi">◎</button></div>
                <div class="pco-form-options"><label class="pco-check"><input type="checkbox" name="remember" value="1"><span></span> Ingat saya</label><a href="{{ route('company.password.request') }}">Lupa kata sandi?</a></div>
                <button class="pco-primary" type="submit">Masuk ke Perusahaan <span>→</span></button>
            </form>
            <a class="pco-register-button" href="{{ route('register.company') }}">Belum punya akun mitra? <strong>Daftar Sekarang</strong></a>
            <div class="pco-card-note"><span>♧</span> Data terenkripsi &amp; dilindungi protokol keamanan institusi Polinela</div>
        </section>
    </main>
    @include('auth.partials.company-footer')
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword); const show = input.type === 'password';
            input.type = show ? 'text' : 'password'; button.textContent = show ? '◉' : '◎';
            button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }));
    </script>
</body>
</html>
