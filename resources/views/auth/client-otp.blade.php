<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Verifikasi OTP | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-client-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pa-page pa-flow-page">
    @include('auth.partials.client-header')

    <div class="pa-backbar">
        <a href="{{ $channel === 'email' ? route('client.password.request.email') : route('client.password.request.whatsapp') }}">← Kembali ke Pemulihan Akun</a>
        <span><i></i> Sistem Keamanan Kredensial v2.4 <b>•</b> ♢ TLS 1.3</span>
    </div>

    <main class="pa-auth-main pa-otp-main">
        <section class="pa-auth-copy pa-otp-copy">
            <span class="pa-pill pa-pill-strong">▣ &nbsp; PORTAL KLIEN &amp; MITRA UMKM • {{ $channel === 'email' ? 'PEMULIHAN EMAIL' : 'WHATSAPP TERVERIFIKASI' }}</span>
            <h1>{{ $channel === 'email' ? 'Verifikasi Kode OTP Pemulihan' : 'Verifikasi Kode OTP WhatsApp' }}</h1>
            <p class="pa-lead">
                @if ($channel === 'email')
                    Kode verifikasi 6-digit telah dikirimkan secara aman ke alamat surel terdaftar <strong>{{ $destination }}</strong> untuk memvalidasi kepemilikan akun operasional POLAR Anda.
                @else
                    Kode verifikasi 6-digit dikirim melalui WhatsApp Business POLAR ke nomor terdaftar <strong>{{ $destination }}</strong> untuk validasi pemulihan kredensial akun Klien.
                @endif
            </p>

            @if ($channel === 'email')
                <div class="pa-info-card"><span class="pa-info-icon">◴</span><div><h3>Kode Terenkripsi &amp; Berwaktu</h3><p>OTP otomatis kedaluwarsa dalam 10 menit demi mencegah manipulasi akses sepihak pada portofolio kontrak proyek Polinela Anda.</p></div></div>
                <div class="pa-info-card"><span class="pa-info-icon">♢</span><div><h3>Perlindungan Escrow &amp; Kontrak Aktif</h3><p>Semua transaksi saldo penjaminan proyek, NDA industri, dan perjanjian kerja magang tetap terisolasi dan terlindungi.</p></div></div>
            @else
                <div class="pa-info-card"><span class="pa-info-icon pa-green">▤</span><div><h3>WhatsApp Terverifikasi</h3><p>Pengiriman kode dilakukan melalui WhatsApp Business API resmi POLAR Polinela.</p></div></div>
                <div class="pa-info-card"><span class="pa-info-icon">ϟ</span><div><h3>Respon Cepat</h3><p>Kode verifikasi dikirim ke nomor WhatsApp PIC yang terdaftar pada akun Klien Anda.</p></div></div>
            @endif
            <div class="pa-contact-card"><strong>Direktorat Kemitraan Polinela</strong><p>Layanan bantuan resmi: <a href="mailto:helpdesk-mitra@polinela.ac.id">helpdesk-mitra@polinela.ac.id</a></p></div>
        </section>

        <section class="pa-auth-card pa-otp-card">
            <div class="pa-otp-symbol">{{ $channel === 'email' ? '♙' : '▯' }}<span>♢</span></div>
            <h2>Masukkan Kode OTP</h2>
            <p class="pa-card-intro pa-center">Masukkan 6 digit kode verifikasi yang telah dikirimkan ke {{ $channel === 'email' ? 'email' : 'WhatsApp' }}<br><strong>{{ $destination }}</strong></p>

            @if (session('status'))
                <div class="pa-alert pa-alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="pa-alert pa-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('client.password.otp.verify') }}" class="pa-otp-form" data-otp-form>
                @csrf
                <div class="pa-otp-inputs" aria-label="Masukkan enam digit kode OTP">
                    @for ($i = 0; $i < 6; $i++)
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" aria-label="Digit OTP {{ $i + 1 }}" data-otp-digit>
                    @endfor
                </div>
                <input type="hidden" name="otp" value="" data-otp-value>
                <div class="pa-resend-row"><span>Tidak menerima kode?</span>
                    <button type="submit" form="resend-otp-form" class="pa-text-button">◷ Kirim ulang kode</button>
                </div>
                <button class="pa-primary-button" type="submit">Verifikasi &amp; Buat Kata Sandi Baru <span>→</span></button>
            </form>
            <form id="resend-otp-form" method="POST" action="{{ route('client.password.otp.resend') }}">@csrf</form>
            <div class="pa-card-security pa-card-security-center"><span>♙</span><p>Data Terlindungi • Rekening Bersama (Escrow) POLAR • Enkripsi SSL 256-bit</p></div>
        </section>
    </main>

    @if ($showVerifiedModal)
        <div class="pa-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="otp-success-title">
            <section class="pa-success-modal">
                <div class="pa-modal-topline"></div>
                <span class="pa-success-icon">✓</span>
                <span class="pa-success-badge">✓ AKUN TERVERIFIKASI</span>
                <h2 id="otp-success-title">Akun Telah Diverifikasi!</h2>
                <p>
                    @if ($channel === 'email')
                        Identitas email terdaftar akun Klien telah berhasil divalidasi. Silakan buat kata sandi baru untuk mengamankan akun POLAR Anda.
                    @else
                        Identitas nomor WhatsApp penanggung jawab Klien telah berhasil divalidasi. Silakan buat kata sandi baru untuk mengamankan akun POLAR Anda.
                    @endif
                </p>
                <div class="pa-verified-details">
                    <div><span>{{ $channel === 'email' ? '✉' : '▣' }}</span><small>{{ $channel === 'email' ? 'Email Terdaftar' : 'Nomor WhatsApp' }}</small><strong>{{ $destination }}</strong><em>✓ Terverifikasi</em></div>
                    <div><span>▦</span><small>Peran Akun</small><strong>Klien &amp; Mitra Industri Polinela</strong></div>
                </div>
                <a class="pa-primary-button" href="{{ route('client.password.reset') }}">Buat Kata Sandi Baru <span>→</span></a>
                <small class="pa-modal-footnote">♙ Sesi pemulihan aman terenkripsi TLS 1.3 • Escrow POLAR Polinela</small>
            </section>
        </div>
    @endif

    @include('auth.partials.client-footer', ['footerBrand' => 'POLAR Client Portal'])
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
