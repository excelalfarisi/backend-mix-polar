<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Verifikasi OTP Mahasiswa | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="ps-page ps-flow-page">
    @include('auth.partials.student-header')

    <main class="ps-flow-main">
        <section class="ps-flow-card ps-otp-card">
            <div class="ps-flow-badge">✉ &nbsp; Kode OTP Telah Terkirim</div>
            <h1>{{ $channel === 'email' ? 'Periksa Email Kampus Anda' : 'Periksa WhatsApp Anda' }}</h1>
            <p class="ps-flow-intro">Kami telah mengirimkan 6 digit kode verifikasi ke {{ $channel === 'email' ? 'surel kampus' : 'nomor WhatsApp' }}:</p>
            <div class="ps-destination-chip"><span>{{ $channel === 'email' ? '✉' : '▣' }}</span><strong>{{ $destination }}</strong><a href="{{ $channel === 'email' ? route('student.password.request.email') : route('student.password.request.whatsapp') }}">Ubah</a></div>

            @if (session('status'))
                <div class="ps-alert ps-alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="ps-alert ps-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('student.password.otp.verify') }}" class="ps-otp-form" data-otp-form>
                @csrf
                <label class="ps-otp-label">Masukkan 6 Digit Kode Verifikasi</label>
                <div class="ps-otp-boxes" aria-label="Masukkan enam digit kode OTP">
                    @for ($i = 0; $i < 6; $i++)
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" aria-label="Digit OTP {{ $i + 1 }}" data-otp-digit>
                    @endfor
                </div>
                <input type="hidden" name="otp" value="" data-otp-value>
                <div class="ps-otp-resend">
                    <span>{{ $channel === 'email' ? 'Tidak menemukan email? Periksa folder Spam atau Promosi Anda.' : 'Tidak menerima WhatsApp? Pastikan nomor aktif.' }}</span>
                    <button type="submit" form="student-resend-otp-form">Kirim ulang kode</button>
                </div>
                <button class="ps-primary-button" type="submit">Verifikasi &amp; Buat Kata Sandi Baru <span>→</span></button>
            </form>
            <form id="student-resend-otp-form" method="POST" action="{{ route('student.password.otp.resend') }}">@csrf</form>

            <div class="ps-forgot-divider"></div>
            <div class="ps-flow-card-bottom"><a href="{{ $channel === 'email' ? route('student.password.request.email') : route('student.password.request.whatsapp') }}">← Ubah Metode Pemulihan</a><a href="mailto:tik@polinela.ac.id">Bantuan Masuk</a></div>
        </section>
        <p class="ps-flow-helpdesk">Mengalami kendala pemulihan kredensial? Hubungi Helpdesk TI di <a href="mailto:tik@polinela.ac.id">tik@polinela.ac.id</a></p>
    </main>

    @if ($showVerifiedModal)
        <div class="ps-success-overlay" role="dialog" aria-modal="true" aria-labelledby="student-otp-success-title">
            <section class="ps-success-modal">
                <div class="ps-success-topline"></div>
                <span class="ps-success-icon">✿</span>
                <span class="ps-success-badge">✓ KONTAK TERVERIFIKASI</span>
                <h2 id="student-otp-success-title">Akun Telah Diverifikasi!</h2>
                <p>
                    @if ($channel === 'email')
                        Identitas email kampus Anda telah berhasil divalidasi. Silakan buat kata sandi baru untuk mengamankan akun POLAR Anda.
                    @else
                        Identitas nomor WhatsApp Anda telah berhasil divalidasi. Silakan buat kata sandi baru untuk mengamankan akun POLAR Anda.
                    @endif
                </p>
                <div class="ps-verified-details">
                    <div><span>{{ $channel === 'email' ? '✉' : '▣' }}</span><small>{{ $channel === 'email' ? 'Email Kampus' : 'Nomor WhatsApp' }}</small><strong>{{ $destination }}</strong><em>✓ Terverifikasi</em></div>
                    <div><span>♧</span><small>Jenis Akun</small><strong>Mahasiswa POLAR</strong></div>
                </div>
                <a class="ps-primary-button" href="{{ route('student.password.reset') }}">Buat Kata Sandi Baru <span>→</span></a>
                <small class="ps-modal-note">♙ Sesi pemulihan aman terenkripsi TLS 1.3 • POLAR Polinela</small>
            </section>
        </div>
    @endif

    @include('auth.partials.student-footer')
    <script>
        (() => {
            const form = document.querySelector('[data-otp-form]');
            if (!form) return;
            const boxes = [...form.querySelectorAll('[data-otp-digit]')];
            const hidden = form.querySelector('[data-otp-value]');
            const sync = () => { hidden.value = boxes.map((box) => box.value.replace(/\D/g, '').slice(0, 1)).join(''); };
            boxes.forEach((box, index) => {
                box.addEventListener('input', () => {
                    box.value = box.value.replace(/\D/g, '').slice(0, 1);
                    if (box.value && boxes[index + 1]) boxes[index + 1].focus();
                    sync();
                });
                box.addEventListener('keydown', (event) => {
                    if (event.key === 'Backspace' && !box.value && boxes[index - 1]) boxes[index - 1].focus();
                });
                box.addEventListener('paste', (event) => {
                    const pasted = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                    if (!pasted) return;
                    event.preventDefault();
                    boxes.forEach((item, i) => item.value = pasted[i] || '');
                    sync();
                    boxes[Math.min(pasted.length, 5)].focus();
                });
            });
            form.addEventListener('submit', sync);
            boxes[0]?.focus();
        })();
    </script>
</body>
</html>
