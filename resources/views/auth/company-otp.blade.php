<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f8ff">
    <title>Verifikasi Kode OTP Perusahaan | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-company-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pco-page">
    @include('auth.partials.company-header')
    <div class="pco-topline"><a href="{{ route('company.password.request') }}">← &nbsp;Kembali ke Lupa Kata Sandi</a><span><i></i> Sistem Registrasi Mitra Vokasi Aktif (TA 2024/2025)</span></div>
    <main class="pco-main pco-otp-main">
        <section class="pco-copy">
            <span class="pco-pill">▦ PEMULIHAN AKUN PERUSAHAAN</span>
            <h1>Verifikasi Identitas Mitra</h1>
            <p>Kode verifikasi 6 digit telah dikirimkan ke email PIC resmi perusahaan Anda: <strong>{{ $destination }}</strong>. Silakan masukkan kode untuk memverifikasi kepemilikan akun institusi.</p>
            <div class="pco-security-box"><span>♙</span> Sesi terenkripsi &amp; terlindungi TLS 1.3</div>
        </section>
        <section class="pco-card pco-otp-card">
            <h2>Masukkan Kode OTP</h2>
            <p class="pco-card-intro">Kode verifikasi 6-digit telah dikirim ke email perusahaan.</p>
            <p class="pco-otp-label">Kode Otentikasi PIC <strong>6 digit</strong></p>
            @if ($status)<div class="pco-alert pco-alert-success" role="status">{{ $status }}</div>@endif
            @if ($errors->any())<div class="pco-alert pco-alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('company.password.otp.verify') }}" class="pco-otp-form" data-otp-form>
                @csrf
                <div class="pco-otp-digits">
                    @for ($i = 0; $i < 6; $i++)<input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" aria-label="Digit OTP {{ $i + 1 }}" data-otp-digit>@endfor
                </div>
                <input type="hidden" name="otp" value="" data-otp-value>
                <div class="pco-resend-row"><span>Tidak menerima kode?</span><button type="submit" form="company-password-resend" class="pco-text-button">Kirim ulang kode</button></div>
                <button class="pco-primary" type="submit">Verifikasi &amp; Buat Kata Sandi Baru <span>→</span></button>
            </form>
            <form id="company-password-resend" method="POST" action="{{ route('company.password.otp.resend') }}">@csrf</form>
            <div class="pco-otp-bottom"><a href="{{ route('company.password.request') }}">Ganti Email</a><i>•</i><a href="mailto:mitra@polinela.ac.id">Hubungi Helpdesk</a></div>
        </section>
    </main>
    @include('auth.partials.company-footer')
    <script>
        (() => {
            const form = document.querySelector('[data-otp-form]'); if (!form) return;
            const fields = [...form.querySelectorAll('[data-otp-digit]')], hidden = form.querySelector('[data-otp-value]');
            const sync = () => hidden.value = fields.map((el) => el.value.replace(/\D/g, '').slice(0, 1)).join('');
            fields.forEach((field, index) => {
                field.addEventListener('input', () => { field.value = field.value.replace(/\D/g, '').slice(0, 1); if (field.value && fields[index + 1]) fields[index + 1].focus(); sync(); });
                field.addEventListener('keydown', (e) => { if (e.key === 'Backspace' && !field.value && fields[index - 1]) fields[index - 1].focus(); });
                field.addEventListener('paste', (e) => { const digits = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6); if (!digits) return; e.preventDefault(); fields.forEach((el, i) => el.value = digits[i] || ''); sync(); fields[Math.min(digits.length, 5)].focus(); });
            });
            form.addEventListener('submit', sync); fields[0]?.focus();
        })();
    </script>
</body>
</html>
