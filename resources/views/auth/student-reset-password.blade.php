<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Buat Kata Sandi Baru | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="ps-page ps-flow-page">
    @include('auth.partials.student-header')

    <main class="ps-reset-main">
        <section class="ps-reset-card">
            <div class="ps-reset-step">♙ &nbsp; LANGKAH TERAKHIR: PEMBARUAN KEAMANAN</div>
            <h1>Buat Kata Sandi Baru</h1>
            <p class="ps-reset-intro">Silakan tentukan kata sandi baru untuk akun mahasiswa POLAR Anda. Pastikan kata sandi kuat dan tidak mudah ditebak.</p>

            @if ($errors->any())
                <div class="ps-alert ps-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('student.password.update') }}" class="ps-reset-form">
                @csrf
                <label for="student-new-password">Kata Sandi Baru</label>
                <div class="ps-reset-input"><span>♙</span><input id="student-new-password" type="password" name="password" placeholder="Masukkan kata sandi baru" autocomplete="new-password" required><button type="button" data-toggle-password="student-new-password" aria-label="Tampilkan kata sandi">◎</button></div>
                <div class="ps-password-progress"><span data-password-strength></span></div>
                <div class="ps-password-rules">
                    <strong>KETENTUAN KEAMANAN:</strong>
                    <span data-rule="length">○ &nbsp; Minimal 8 karakter</span>
                    <span data-rule="case">○ &nbsp; Mengandung kombinasi huruf besar &amp; kecil</span>
                    <span data-rule="number">○ &nbsp; Mengandung setidaknya 1 angka (0–9)</span>
                    <span data-rule="symbol">○ &nbsp; Mengandung setidaknya 1 simbol (@, #, $, dll.)</span>
                </div>
                <label for="student-confirm-password">Konfirmasi Kata Sandi Baru</label>
                <div class="ps-reset-input"><span>♙</span><input id="student-confirm-password" type="password" name="password_confirmation" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required><button type="button" data-toggle-password="student-confirm-password" aria-label="Tampilkan konfirmasi kata sandi">◎</button></div>
                <p class="ps-confirm-feedback" data-password-match aria-live="polite">Pastikan kedua kata sandi sama.</p>
                <button class="ps-primary-button" type="submit">Simpan Kata Sandi &amp; Masuk <span>→</span></button>
            </form>

            <a class="ps-reset-cancel" href="{{ route('login.student') }}">← Batal &amp; Kembali ke Halaman Masuk</a>
        </section>
        <p class="ps-flow-helpdesk">Mengalami kendala pemulihan kredensial? Hubungi Helpdesk TI di <a href="mailto:tik@polinela.ac.id">tik@polinela.ac.id</a></p>
    </main>

    @if ($passwordUpdated)
        <div class="ps-success-overlay" role="dialog" aria-modal="true" aria-labelledby="student-password-success-title">
            <section class="ps-success-modal ps-password-success-modal">
                <div class="ps-success-topline"></div>
                <span class="ps-success-icon">✓</span>
                <span class="ps-success-badge">● AUTENTIKASI DIPERBARUI</span>
                <h2 id="student-password-success-title">Kata Sandi Berhasil Disimpan!</h2>
                <p>Kata sandi akun mahasiswa POLAR Anda telah berhasil diperbarui. Silakan masuk kembali menggunakan kata sandi baru untuk mengakses layanan.</p>
                <div class="ps-verified-details">
                    <div><span>▤</span><small>{{ $channel === 'email' ? 'EMAIL KAMPUS MAHASISWA' : 'NOMOR WHATSAPP MAHASISWA' }}</small><strong>{{ $destination }}</strong><em>Terbarui</em></div>
                </div>
                <a class="ps-primary-button" href="{{ route('login.student') }}">Masuk ke Akun Sekarang <span>→</span></a>
                <p class="ps-modal-help">Mengalami kendala saat masuk? <a href="mailto:tik@polinela.ac.id">Hubungi Helpdesk TI ↗</a></p>
            </section>
        </div>
    @endif

    @include('auth.partials.student-footer')
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.textContent = visible ? '◉' : '◎';
            });
        });
        const password = document.getElementById('student-new-password');
        const confirmation = document.getElementById('student-confirm-password');
        const strength = document.querySelector('[data-password-strength]');
        const match = document.querySelector('[data-password-match]');
        const setRule = (name, passed) => {
            const element = document.querySelector(`[data-rule="${name}"]`);
            if (element) element.classList.toggle('passed', passed);
            if (element) element.firstChild.textContent = passed ? '✓ ' : '○ ';
        };
        const checkPassword = () => {
            if (!password) return;
            const value = password.value;
            const rules = {
                length: value.length >= 8,
                case: /[a-z]/.test(value) && /[A-Z]/.test(value),
                number: /\d/.test(value),
                symbol: /[^A-Za-z0-9]/.test(value),
            };
            Object.entries(rules).forEach(([name, passed]) => setRule(name, passed));
            const score = Object.values(rules).filter(Boolean).length;
            if (strength) strength.style.width = `${score * 25}%`;
            if (match && confirmation?.value) {
                match.textContent = value === confirmation.value ? '✓ Kata sandi cocok.' : '✕ Kata sandi belum cocok.';
                match.classList.toggle('match', value === confirmation.value);
            }
        };
        password?.addEventListener('input', checkPassword);
        confirmation?.addEventListener('input', checkPassword);
    </script>
</body>
</html>
