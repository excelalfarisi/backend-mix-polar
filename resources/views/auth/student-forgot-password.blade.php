<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Pemulihan Akun Mahasiswa | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="ps-page ps-flow-page">
    @include('auth.partials.student-header')

    <main class="ps-flow-main">
        <section class="ps-flow-card ps-forgot-card">
            <div class="ps-flow-badge">◴ &nbsp; Pemulihan Akses Akun</div>
            <h1>Lupa kata sandi Anda?</h1>
            <p class="ps-flow-intro">Masukkan email kampus Polinela yang terdaftar untuk menerima kode verifikasi OTP atau tautan pemulihan.</p>

            @if ($errors->any())
                <div class="ps-alert ps-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            @if (session('status'))
                <div class="ps-alert ps-alert-success" role="status">{{ session('status') }}</div>
            @endif

            <div class="ps-recovery-tabs" role="tablist" aria-label="Pilih metode pemulihan">
                <a href="{{ route('student.password.request.email') }}" role="tab" aria-selected="{{ $channel === 'email' ? 'true' : 'false' }}" class="{{ $channel === 'email' ? 'active' : '' }}">Email Kampus</a>
                <a href="{{ route('student.password.request.whatsapp') }}" role="tab" aria-selected="{{ $channel === 'whatsapp' ? 'true' : 'false' }}" class="{{ $channel === 'whatsapp' ? 'active' : '' }}">WhatsApp / SMS</a>
            </div>

            @if ($channel === 'email')
                <form method="POST" action="{{ route('student.password.email') }}" class="ps-flow-form">
                    @csrf
                    <div class="ps-flow-field-heading"><label for="student-recovery-email">Email Kampus Terdaftar</label><small>Domain @polinela.ac.id</small></div>
                    <div class="ps-flow-input"><span>✉</span><input id="student-recovery-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@polinela.ac.id" maxlength="100" autocomplete="email" required autofocus><span class="ps-flow-domain">@polinela.ac.id</span></div>
                    <small class="ps-flow-help">Gunakan alamat surel resmi mahasiswa Polinela Anda.</small>
                    <button class="ps-primary-button" type="submit">Kirim Instruksi Pemulihan <span>→</span></button>
                </form>
            @else
                <form method="POST" action="{{ route('student.password.whatsapp') }}" class="ps-flow-form">
                    @csrf
                    <div class="ps-flow-field-heading"><label for="student-recovery-phone">Nomor WhatsApp Terdaftar</label><small>WhatsApp aktif</small></div>
                    <div class="ps-flow-input"><span>▣</span><span class="ps-country-code">🇮🇩 +62</span><input id="student-recovery-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="812-3456-7890" maxlength="30" autocomplete="tel" required autofocus></div>
                    <small class="ps-flow-help">Kode OTP dikirim ke nomor WhatsApp yang tersimpan pada profil mahasiswa Anda.</small>
                    <button class="ps-primary-button" type="submit">Kirim Kode via WhatsApp <span>→</span></button>
                </form>
            @endif

            <div class="ps-forgot-divider"></div>
            <div class="ps-flow-card-bottom"><a href="{{ route('login.student') }}">← Kembali ke halaman Masuk</a><span>♧ Sistem Aman UPT TIK</span></div>
        </section>
        <p class="ps-flow-helpdesk">Mengalami kendala pemulihan kredensial? Hubungi Helpdesk TI di <a href="mailto:tik@polinela.ac.id">tik@polinela.ac.id</a></p>
    </main>

    @include('auth.partials.student-footer')
</body>
</html>
