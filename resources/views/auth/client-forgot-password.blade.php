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

            @if ($channel === 'email')
                <div class="pa-info-card"><span class="pa-info-icon">♢</span><div><h3>Keamanan Terverifikasi</h3><p>Enkripsi SSL &amp; Rekening Escrow proyek terlindungi 24/7.</p></div></div>
                <div class="pa-info-card"><span class="pa-info-icon">✉</span><div><h3>Akses Cepat</h3><p>Instruksi pemulihan langsung dikirim otomatis ke email terdaftar.</p></div></div>
                <div class="pa-contact-card"><strong>Kendala akses akun korporat?</strong><p>Hubungi PIC Tim Verifikasi Polinela di <a href="mailto:helpdesk-mitra@polinela.ac.id">helpdesk-mitra@polinela.ac.id</a>.</p></div>
            @else
                <div class="pa-info-card"><span class="pa-info-icon pa-green">▣</span><div><h3>WhatsApp Terverifikasi</h3><p>Pengiriman kode/tautan instan melalui WhatsApp Business API Polinela yang aman.</p></div></div>
                <div class="pa-info-card"><span class="pa-info-icon">ϟ</span><div><h3>Respon Cepat</h3><p>Kode verifikasi atau instruksi terkirim dalam hitungan detik ke kontak PIC Anda.</p></div></div>
                <div class="pa-contact-card"><strong>Nomor kantor/PIC belum aktif?</strong><p>Hubungi Direktorat Kemitraan Polinela: <a href="mailto:helpdesk-mitra@polinela.ac.id">helpdesk-mitra@polinela.ac.id</a>.</p></div>
            @endif
        </section>

        <section class="pa-auth-card pa-recovery-card">
            <div class="pa-illustration-lock">{{ $channel === 'email' ? '◴' : '◉' }}<span>♢</span></div>
            <h2>{{ $channel === 'email' ? 'Lupa Kata Sandi?' : 'Pulihkan via WhatsApp' }}</h2>
            <p class="pa-card-intro pa-center">{{ $channel === 'email' ? 'Masukkan email terdaftar akun Klien Anda. Kami akan mengirimkan kode verifikasi untuk membuat kata sandi baru.' : 'Masukkan nomor WhatsApp bisnis / penanggung jawab akun yang telah terdaftar pada akun Klien Anda.' }}</p>

            @if ($errors->any())
                <div class="pa-alert pa-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            @if ($channel === 'email')
                <form method="POST" action="{{ route('client.password.email') }}" class="pa-form pa-recovery-form">
                    @csrf
                    <div class="pa-label-row"><label for="recovery-email">Email Terdaftar</label><small>UMKM / Mitra</small></div>
                    <div class="pa-input-wrap pa-input-soft"><span class="pa-input-icon">✉</span><input id="recovery-email" type="email" name="email" value="{{ old('email') }}" placeholder="contoh: nama@perusahaan.com atau email aktif" maxlength="100" autocomplete="email" required autofocus></div>
                    <small class="pa-inline-info">ⓘ Kode OTP pemulihan akan dikirimkan ke email terdaftar Anda.</small>
                    <button class="pa-primary-button" type="submit">Kirim Kode Verifikasi <span>→</span></button>
                </form>
                <div class="pa-divider"><span></span> ATAU <span></span></div>
                <a class="pa-secondary-button" href="{{ route('client.password.request.whatsapp') }}">Pulihkan melalui WhatsApp</a>
            @else
                <form method="POST" action="{{ route('client.password.whatsapp') }}" class="pa-form pa-recovery-form">
                    @csrf
                    <div class="pa-label-row"><label for="recovery-phone">Nomor WhatsApp Terdaftar</label><small>WhatsApp Bisnis / PIC</small></div>
                    <div class="pa-phone-wrap"><span>🇮🇩 &nbsp; +62</span><input id="recovery-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="812-3456-7890" maxlength="30" autocomplete="tel" required autofocus></div>
                    <small class="pa-inline-info">ⓘ Kode OTP pemulihan akan dikirim langsung melalui pesan resmi POLAR Polinela.</small>
                    <button class="pa-primary-button" type="submit">Kirim Kode via WhatsApp <span>→</span></button>
                </form>
                <div class="pa-divider"><span></span> ATAU <span></span></div>
                <a class="pa-secondary-button" href="{{ route('client.password.request.email') }}">Pulihkan melalui Email</a>
            @endif
            <p class="pa-form-footnote">Sudah ingat kata sandi akun? <a href="{{ route('login.client') }}">Masuk Kembali</a></p>
            <div class="pa-card-security pa-card-security-center"><span>♙</span><p>Data Terlindungi • Rekening Bersama (Escrow) POLAR • Enkripsi SSL</p></div>
        </section>
    </main>

    @include('auth.partials.client-footer', ['footerBrand' => 'POLAR Client Portal'])
</body>
</html>
