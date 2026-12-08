<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Pemulihan Akun Klien | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-client-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pa-page pa-flow-page">
    @include('auth.partials.client-header')

    <div class="pa-backbar">
        <a href="{{ route('login.client') }}">← Kembali ke Halaman Masuk</a>
        <span><i></i> Sistem Pemulihan Kredensial v2.4 <b>•</b> ♢ TLS 1.3</span>
    </div>

    <main class="pa-auth-main pa-recovery-main">
        <section class="pa-auth-copy pa-recovery-copy">
            <span class="pa-pill pa-pill-strong">▣ &nbsp; Portal Klien &amp; Mitra UMKM <b>•</b> Resmi Polinela</span>
            <h1>{{ $pageTitle }}</h1>
            <p class="pa-lead">{{ $pageDescription }}</p>

            <div class="pa-info-card"><span class="pa-info-icon">♢</span><div><h3>Keamanan Terverifikasi</h3><p>Kode OTP pemulihan dikirim ke email yang terdaftar pada akun POLAR Anda.</p></div></div>
            <div class="pa-info-card"><span class="pa-info-icon">✉</span><div><h3>Verifikasi Email</h3><p>Gunakan kode enam digit untuk memverifikasi kepemilikan akun sebelum membuat kata sandi baru.</p></div></div>
            <div class="pa-contact-card"><strong>Kendala akses akun korporat?</strong><p>Hubungi PIC Tim Verifikasi Polinela di <a href="mailto:helpdesk-mitra@polinela.ac.id">helpdesk-mitra@polinela.ac.id</a>.</p></div>
        </section>

        <section class="pa-auth-card pa-recovery-card">
            <div class="pa-illustration-lock">◴<span>♢</span></div>
            <h2>Lupa Kata Sandi?</h2>
            <p class="pa-card-intro pa-center">Masukkan email terdaftar akun Klien Anda. Kode OTP akan dikirim ke alamat email tersebut untuk membuat kata sandi baru.</p>

            @if ($errors->any())
                <div class="pa-alert pa-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            @if (session('status'))
                <div class="pa-alert pa-alert-success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('client.password.email') }}" class="pa-form pa-recovery-form">
                @csrf
                <div class="pa-label-row"><label for="recovery-email">Email Terdaftar</label><small>Klien / Mitra</small></div>
                <div class="pa-input-wrap pa-input-soft"><span class="pa-input-icon">✉</span><input id="recovery-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" maxlength="100" autocomplete="email" required autofocus></div>
                <small class="pa-inline-info">ⓘ Kode OTP enam digit akan dikirim ke email yang terdaftar pada akun Klien Anda.</small>
                <button class="pa-primary-button" type="submit">Kirim Kode OTP ke Email <span>→</span></button>
            </form>
            <p class="pa-form-footnote">Sudah ingat kata sandi akun? <a href="{{ route('login.client') }}">Masuk Kembali</a></p>
            <div class="pa-card-security pa-card-security-center"><span>♙</span><p>Data Terlindungi • Rekening Bersama (Escrow) POLAR • Enkripsi SSL</p></div>
        </section>
    </main>

    @include('auth.partials.client-footer', ['footerBrand' => 'POLAR Client Portal'])
</body>
</html>
