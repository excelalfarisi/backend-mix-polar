<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Buat Kata Sandi Baru | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-client-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pa-page pa-flow-page">
    @include('auth.partials.client-header')

    <div class="pa-backbar">
        <a href="{{ route('client.password.otp') }}">← Kembali ke Verifikasi OTP</a>
        <span><i></i> Sistem Keamanan Kredensial v2.4 <b>•</b> ♢ TLS 1.3 Terenkripsi</span>
    </div>

    <main class="pa-auth-main pa-reset-main">
        <section class="pa-auth-copy pa-reset-copy">
            <span class="pa-pill pa-pill-strong">♧ &nbsp; PORTAL KLIEN &amp; MITRA UMKM • PEMULIHAN KREDENSIAL</span>
            <h1>Buat Kata Sandi Baru</h1>
            <p class="pa-lead">Buat kombinasi kata sandi baru yang kuat untuk mengamankan akun Klien dan kelancaran transaksi proyek di POLAR Politeknik Negeri Lampung.</p>
            <div class="pa-info-card"><span class="pa-info-icon">✳</span><div><h3>Standar Keamanan Kata Sandi</h3><p>Minimal 8 karakter, kombinasi huruf besar, kecil, angka, dan simbol.</p></div></div>
            <div class="pa-info-card"><span class="pa-info-icon">◈</span><div><h3>Proteksi Transaksi Escrow</h3><p>Menjaga keamanan kontrak proyek, saldo rekening bersama, dan data perjanjian kerjasama.</p></div></div>
            <div class="pa-contact-card"><strong>Kendala akses akun korporat?</strong><p>Hubungi PIC Tim Verifikasi Polinela di <a href="mailto:helpdesk-mitra@polinela.ac.id">helpdesk-mitra@polinela.ac.id</a>.</p></div>
        </section>

        <section class="pa-auth-card pa-reset-card">
            <div class="pa-otp-symbol pa-reset-symbol">⚿</div>
            <h2>Atur Kata Sandi Baru</h2>
            <p class="pa-card-intro pa-center">Masukkan kata sandi baru untuk akun <strong>{{ $destination }}</strong></p>

            @if ($errors->any())
                <div class="pa-alert pa-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('client.password.update') }}" class="pa-form pa-reset-form">
                @csrf
                <label for="new-client-password">Kata Sandi Baru</label>
                <div class="pa-input-wrap"><input id="new-client-password" type="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required><button class="pa-eye" type="button" data-toggle-password="new-client-password" aria-label="Tampilkan kata sandi">◎</button></div>
                <small class="pa-inline-info">ⓘ Gunakan minimal 8 karakter dengan kombinasi huruf kapital, huruf kecil, angka, dan karakter khusus/simbol.</small>

                <label for="confirm-client-password">Konfirmasi Kata Sandi Baru</label>
                <div class="pa-input-wrap"><input id="confirm-client-password" type="password" name="password_confirmation" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required><button class="pa-eye" type="button" data-toggle-password="confirm-client-password" aria-label="Tampilkan konfirmasi kata sandi">◎</button></div>
                <p class="pa-password-match" data-password-match aria-live="polite">ⓘ Pastikan kedua kata sandi sama.</p>
                <button class="pa-primary-button" type="submit">Simpan Kata Sandi &amp; Masuk <span>→</span></button>
            </form>
            <div class="pa-card-security pa-card-security-center"><span>♙</span><p>Data Terlindungi • Rekening Bersama (Escrow) POLAR • Enkripsi TLS 1.3</p></div>
        </section>
    </main>

    @if ($passwordUpdated)
        <div class="pa-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="password-success-title">
            <section class="pa-success-modal">
                <div class="pa-modal-topline"></div>
                <span class="pa-success-icon">✓</span>
                <span class="pa-success-badge">✓ PEMBARUAN BERHASIL</span>
                <h2 id="password-success-title">Kata Sandi Berhasil Diperbarui!</h2>
                <p>Kata sandi baru akun Klien POLAR Anda telah berhasil disimpan. Sekarang Anda dapat masuk kembali menggunakan kata sandi yang baru.</p>
                <div class="pa-verified-details">
                    <div><span>♙</span><small>Akun Klien</small><strong>{{ $destination }}</strong><em>✓ Kata sandi diperbarui</em></div>
                    <div><span>♢</span><small>Status Keamanan</small><strong>Kredensial baru aktif</strong></div>
                </div>
                <a class="pa-primary-button" href="{{ route('login.client') }}">Masuk ke Akun Klien <span>→</span></a>
                <small class="pa-modal-footnote">♙ Data terlindungi • Enkripsi TLS 1.3 • POLAR Polinela</small>
            </section>
        </div>
    @endif

    @include('auth.partials.client-footer', ['footerBrand' => 'POLAR Client Portal'])
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.textContent = visible ? '◉' : '◎';
            });
        });
        const password = document.getElementById('new-client-password');
        const confirmation = document.getElementById('confirm-client-password');
        const message = document.querySelector('[data-password-match]');
        const checkMatch = () => {
            if (!password || !confirmation || !message) return;
            if (!confirmation.value) message.textContent = 'ⓘ Pastikan kedua kata sandi sama.';
            else if (password.value === confirmation.value) message.textContent = '✓ Kata sandi cocok.';
            else message.textContent = '✕ Kata sandi belum cocok.';
        };
        password?.addEventListener('input', checkMatch);
        confirmation?.addEventListener('input', checkMatch);
    </script>
</body>
</html>
