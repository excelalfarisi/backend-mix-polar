<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f8ff">
    <title>Kata Sandi Baru Perusahaan | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-company-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pco-page">
    @include('auth.partials.company-header')
    <div class="pco-topline"><a href="{{ route('company.password.otp') }}">← &nbsp;Kembali ke Verifikasi OTP</a><span><i></i> Sistem Registrasi Mitra Vokasi Aktif (TA 2024/2025)</span></div>
    <main class="pco-main pco-reset-main">
        <section class="pco-copy">
            <span class="pco-pill">▦ PEMULIHAN AKUN PERUSAHAAN</span>
            <h1>Buat Kata Sandi Baru Perusahaan</h1>
            <p>Tetapkan kata sandi baru yang aman untuk akun PIC resmi institusi perusahaan Anda di portal POLAR Polinela.</p>
            <div class="pco-verified-summary"><span>▦</span><div><small>Akun Terverifikasi</small><strong>{{ $destination }}</strong></div><b>✓ Terverifikasi</b></div>
            <div class="pco-info-box"><span>♢</span> Data akun dan akses layanan mitra dilindungi protokol keamanan POLAR Polinela.</div>
        </section>

        <section class="pco-card pco-reset-card">
            @if (! $success)
                <h2>Kata Sandi Baru</h2>
                <p class="pco-card-intro">Silakan masukkan kombinasi kata sandi baru untuk mengamankan akses akun PIC.</p>
                @if ($errors->any())<div class="pco-alert pco-alert-error">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('company.password.update') }}" class="pco-form pco-reset-form">
                    @csrf
                    <label for="company-new-password">Kata Sandi Baru <b>*</b></label>
                    <div class="pco-input"><span>♙</span><input id="company-new-password" type="password" name="password" placeholder="Masukkan kata sandi baru" autocomplete="new-password" required><button type="button" data-toggle-password="company-new-password" aria-label="Tampilkan kata sandi">◎</button></div>
                    <small class="pco-field-note">Gunakan kata sandi kuat: minimal 8 karakter, kombinasi huruf besar, kecil, angka, dan simbol unik.</small>
                    <label for="company-confirm-password">Konfirmasi Kata Sandi Baru <b>*</b></label>
                    <div class="pco-input"><span>♧</span><input id="company-confirm-password" type="password" name="password_confirmation" placeholder="Masukkan ulang kata sandi baru" autocomplete="new-password" required><button type="button" data-toggle-password="company-confirm-password" aria-label="Tampilkan konfirmasi">◎</button></div>
                    <p class="pco-match-hint" data-password-match>ⓘ Pastikan kedua kata sandi sama.</p>
                    <div class="pco-password-criteria"><strong>Kriteria Kata Sandi yang Aman:</strong><span>✓ Min. 8 karakter</span><span>✓ Huruf besar &amp; kecil</span><span>✓ Angka atau simbol</span></div>
                    <button class="pco-primary" type="submit">Simpan Kata Sandi &amp; Masuk <span>→</span></button>
                </form>
                <p class="pco-form-footnote">Butuh bantuan PIC? <a href="mailto:mitra@polinela.ac.id">Hubungi Helpdesk Mitra Polinela</a></p>
            @else
                <div class="pco-reset-success-inline"><span>✓</span><h2>Kata Sandi Berhasil Diperbarui!</h2><p>Kata sandi baru akun perusahaan Anda telah tersimpan. Silakan masuk kembali menggunakan kata sandi baru.</p><a class="pco-primary pco-button-link" href="{{ route('login.company') }}">Masuk ke Akun Perusahaan <span>→</span></a></div>
            @endif
            <div class="pco-card-note pco-card-note-bordered">Data terenkripsi &amp; dilindungi protokol keamanan Polinela</div>
        </section>
    </main>
    @include('auth.partials.company-footer')

    @if ($success)
        <div class="pco-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="company-password-success-title">
            <section class="pco-success-modal">
                <span class="pco-success-icon">✓</span>
                <span class="pco-success-badge">✓ PEMBARUAN BERHASIL</span>
                <h2 id="company-password-success-title">Kata Sandi Berhasil Diperbarui!</h2>
                <p>Kata sandi akun perusahaan POLAR Anda berhasil diperbarui. Silakan masuk kembali menggunakan kata sandi baru untuk mengakses portal mitra.</p>
                <div class="pco-success-detail"><span>▦</span><div><small>Akun Perusahaan</small><strong>{{ $destination }}</strong></div><b>✓ Aktif</b></div>
                <a class="pco-primary pco-button-link" href="{{ route('login.company') }}">Masuk ke Akun Perusahaan <span>→</span></a>
                <small class="pco-modal-note">♙ Data terlindungi • Enkripsi TLS 1.3 • POLAR Polinela</small>
            </section>
        </div>
    @endif

    @if (! $success)
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword); const show = input.type === 'password';
            input.type = show ? 'text' : 'password'; button.textContent = show ? '◉' : '◎';
        }));
        const one = document.getElementById('company-new-password'), two = document.getElementById('company-confirm-password'), match = document.querySelector('[data-password-match]');
        const check = () => { if (!two.value) match.textContent = 'ⓘ Pastikan kedua kata sandi sama.'; else match.textContent = one.value === two.value ? '✓ Kata sandi cocok.' : '✕ Kata sandi belum cocok.'; };
        one?.addEventListener('input', check); two?.addEventListener('input', check);
    </script>
    @endif
</body>
</html>
