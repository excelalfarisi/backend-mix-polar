<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f8ff">
    <title>Pemulihan Akun Mitra Perusahaan | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-company-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pco-page">
    @include('auth.partials.company-header')
    <div class="pco-topline"><a href="{{ route('login.company') }}">← &nbsp;Kembali ke Login Perusahaan</a><span><i></i> Sistem Registrasi Mitra Vokasi Aktif (TA 2024/2025)</span></div>
    <main class="pco-main pco-forgot-main">
        <section class="pco-copy">
            <span class="pco-pill">▦ PEMULIHAN AKUN PERUSAHAAN</span>
            <h1>Pemulihan Akun Mitra Perusahaan</h1>
            <p>Masukkan email PIC yang digunakan saat mendaftar. Gmail pribadi maupun email institusi dapat digunakan untuk pemulihan kata sandi.</p>
            <div class="pco-security-box"><span>♙</span><strong>Sesi Terenkripsi TLS 1.3</strong><i>•</i> Diawasi oleh UPT Kerjasama Polinela</div>
        </section>
        <section class="pco-card pco-forgot-card">
            <h2>Lupa Kata Sandi?</h2>
            <p class="pco-card-intro">Masukkan email akun PIC yang terdaftar untuk menerima kode verifikasi pemulihan.</p>
            @if ($errors->any())<div class="pco-alert pco-alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('company.password.email') }}" class="pco-form">
                @csrf
                <label for="company-recovery-email">Email PIC Terdaftar <b>*</b></label>
                <div class="pco-input"><span>✉</span><input id="company-recovery-email" type="email" name="email" value="{{ old('email') }}" placeholder="contoh@gmail.com" maxlength="100" autocomplete="email" required autofocus></div>
                <small class="pco-field-note">Gunakan alamat email yang sama dengan akun PIC POLAR. Gmail pribadi diperbolehkan.</small>
                <button class="pco-primary" type="submit">Kirim Kode Verifikasi <span>→</span></button>
            </form>
            <p class="pco-form-footnote">Sudah ingat kata sandi akun? <a href="{{ route('login.company') }}">Masuk Kembali</a></p>
            <p class="pco-form-footnote pco-help-line">Butuh bantuan PIC? <a href="mailto:mitra@polinela.ac.id">Hubungi Helpdesk</a></p>
            <div class="pco-card-note pco-card-note-bordered">Data terenkripsi &amp; dilindungi protokol keamanan Polinela</div>
        </section>
    </main>
    @include('auth.partials.company-footer')
</body>
</html>
