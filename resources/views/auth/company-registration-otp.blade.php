<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f8ff">
    <title>Verifikasi Email Perusahaan | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-company-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pco-page">
    @include('auth.partials.company-header')
    <div class="pco-topline"><a href="{{ route('register.company') }}">← &nbsp;Kembali ke Form Pendaftaran</a><span><i></i> Sistem Registrasi Mitra Vokasi Aktif (TA 2024/2025)</span></div>
    <main class="pco-main pco-register-otp-main">
        <section class="pco-copy pco-registration-otp-copy">
            <span class="pco-pill pco-pill-strong">▣ VERIFIKASI PENDAFTARAN MITRA</span>
            <h1>Verifikasi Email Perusahaan</h1>
            <p>Kode verifikasi 6-digit telah dikirimkan secara otomatis ke alamat email aktif PIC yang Anda daftarkan, termasuk Gmail pribadi.</p>
            <div class="pco-email-confirm-card"><span>✉</span><div><small>Email Aktif PIC</small><strong>{{ $destination }}</strong></div><b>Terkirim</b></div>
            <div class="pco-email-hint">ⓘ Pastikan untuk memeriksa folder <strong>Kotak Masuk</strong> atau <strong>Spam</strong> email Anda.</div>
            <div class="pco-security-banner"><span>◆</span><div><strong>Protokol Keamanan Terenkripsi</strong><p>Sesi terenkripsi &amp; terlindungi protokol TLS 1.3 Politeknik Negeri Lampung untuk mencegah pendaftaran tidak terotorisasi.</p></div></div>
            <ul class="pco-otp-rules"><li>Kode hanya berlaku selama <strong>10 menit</strong> setelah permintaan dibuat.</li><li>Jangan berikan kode OTP kepada pihak mana pun demi menjaga integritas data kemitraan.</li></ul>
        </section>

        @if ($success)
            <section class="pco-card pco-register-otp-card pco-register-success-card">
                <span class="pco-success-check">✓</span><span class="pco-success-pill">✓ EMAIL PIC TERVERIFIKASI</span>
                <h2>Permohonan Akun Diterima</h2>
                <p class="pco-card-intro">Email PIC berhasil diverifikasi. Permohonan akun <strong>{{ $success['company_name'] }}</strong> sudah diteruskan ke antrean pemeriksaan Admin POLAR.</p>
                <div class="pco-pending-panel"><span>◷</span><div><strong>Menunggu Verifikasi Admin</strong><small>Status akun: PENDING REVIEW</small></div></div>
                <p class="pco-review-copy">Admin POLAR akan memeriksa data perusahaan dan PIC. Akun tetap berstatus menunggu persetujuan dan belum bisa login sampai Admin menyetujui pendaftaran. Hasil pemeriksaan dikirim ke email PIC yang didaftarkan.</p>
                @if ($success['notification_sent'] ?? false)
                    <div class="pco-alert pco-alert-success">Pemberitahuan permohonan telah dikirim ke {{ $success['email'] }}.</div>
                @else
                    <div class="pco-alert pco-alert-warning">Permohonan sudah tersimpan. Pengiriman email belum berhasil; Admin tetap dapat memeriksa permohonan di Portal Admin.</div>
                @endif
                <a class="pco-primary pco-button-link" href="{{ route('login.company') }}">Kembali ke Login Perusahaan <span>→</span></a>
            </section>
        @else
            <section class="pco-card pco-register-otp-card">
                <span class="pco-otp-mini-icon">✉</span>
                <h2>Masukkan Kode Verifikasi</h2>
                <p class="pco-card-intro">Ketik 6 digit token rahasia yang tertera pada badan email notifikasi.</p>
                @if (session('status'))<div class="pco-alert pco-alert-success">{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="pco-alert pco-alert-error">{{ $errors->first() }}</div>@endif
                <div class="pco-otp-label"><span>Kode Otentikasi PIC</span><strong>6 digit</strong></div>
                <form method="POST" action="{{ route('company.registration.otp.verify') }}" class="pco-otp-form" data-otp-form>
                    @csrf
                    <div class="pco-otp-digits">
                        @for ($i = 0; $i < 6; $i++)<input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" aria-label="Digit OTP {{ $i + 1 }}" data-otp-digit>@endfor
                    </div>
                    <input type="hidden" name="otp" value="" data-otp-value>
                    <div class="pco-resend-row"><span>Tidak menerima kode OTP?</span><button type="submit" form="company-registration-resend" class="pco-text-button">Kirim ulang kode</button></div>
                    <button class="pco-primary" type="submit">Verifikasi &amp; Lanjutkan <span>→</span></button>
                </form>
                <form id="company-registration-resend" method="POST" action="{{ route('company.registration.otp.resend') }}">@csrf</form>
                <div class="pco-otp-bottom"><a href="{{ route('register.company') }}">Ubah Email</a><i>•</i><a href="mailto:mitra@polinela.ac.id">Hubungi Pusat Bantuan Mitra</a></div>
            </section>
        @endif
    </main>
    @include('auth.partials.company-footer')
    @if (! $success)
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
    @endif
</body>
</html>
