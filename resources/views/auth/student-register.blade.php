<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Daftar Akun Mahasiswa | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="ps-page ps-register-page">
    @include('auth.partials.student-header')

    <main class="ps-register-main">
        <section class="ps-register-card" aria-labelledby="student-register-title">
            <div class="ps-register-heading">
                <span class="ps-register-badge">♧ &nbsp; MAHASISWA POLINELA • REGISTRASI AKUN</span>
                <h1 id="student-register-title">Daftar Akun Mahasiswa</h1>
                <p>Buat akun POLAR untuk akses magang, proyek freelance bersertifikat, dan peluang karier vokasi kampus Polinela.</p>
            </div>

            @if ($errors->any())
                <div class="ps-alert ps-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register.student.store') }}" class="ps-register-form">
                @csrf
                <label for="student-full-name">Nama Lengkap <em>*</em></label>
                <div class="ps-register-input"><span>▤</span><input id="student-full-name" type="text" name="full_name" value="{{ old('full_name') }}" placeholder="Nama lengkap sesuai KTM" maxlength="180" autocomplete="name" required></div>

                <div class="ps-register-two-columns">
                    <div>
                        <label for="student-number">NPM (Nomor Pokok Mahasiswa) <em>*</em></label>
                        <div class="ps-register-input"><span>▣</span><input id="student-number" type="text" name="student_number" value="{{ old('student_number') }}" placeholder="Contoh: 21753045" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" required></div>
                        <small class="ps-register-help">ⓘ NPM harus sesuai KTM dan belum terdaftar.</small>
                    </div>
                    <div>
                        <label for="student-register-email">Email Kampus Polinela <em>*</em></label>
                        <div class="ps-register-input"><span>✉</span><input id="student-register-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@student.polinela.ac.id" maxlength="100" autocomplete="email" required></div>
                        <small class="ps-register-help">♧ Domain @polinela.ac.id atau @student.polinela.ac.id</small>
                    </div>
                </div>

                <label for="student-register-password">Kata Sandi <em>*</em></label>
                <div class="ps-register-input"><span>♙</span><input id="student-register-password" type="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required><button type="button" class="ps-eye" data-toggle-password="student-register-password" aria-label="Tampilkan kata sandi">◎</button></div>
                <small class="ps-register-help">ⓘ Minimal 8 karakter, kombinasi huruf besar, angka, dan simbol (@, #, $, dll).</small>

                <label for="student-register-confirmation">Konfirmasi Kata Sandi <em>*</em></label>
                <div class="ps-register-input"><span>♙</span><input id="student-register-confirmation" type="password" name="password_confirmation" placeholder="Ulangi kata sandi" autocomplete="new-password" required><button type="button" class="ps-eye" data-toggle-password="student-register-confirmation" aria-label="Tampilkan konfirmasi kata sandi">◎</button></div>

                <label class="ps-check ps-terms"><input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required><span></span><span>Saya menyetujui <a href="{{ route('login') }}">Ketentuan Layanan</a> &amp; <a href="{{ route('login') }}">Kebijakan Privasi</a> POLAR Polinela.</span></label>
                <button class="ps-primary-button" type="submit">Daftar Sekarang <span>→</span></button>
            </form>

            <div class="ps-register-bottom">Sudah memiliki akun? <a href="{{ route('login.student') }}">Masuk di sini →</a></div>
            <div class="ps-register-security">♙ &nbsp; Data terenkripsi &amp; terhubung aman SSO Politeknik Negeri Lampung • TLS 1.3</div>
        </section>

        <section class="ps-register-benefits" aria-label="Keunggulan akun POLAR">
            <article><span>♧</span><div><strong>Verifikasi Identitas Mahasiswa</strong><p>NPM dan email kampus dicatat pada profil mahasiswa POLAR.</p></div></article>
            <article><span>▣</span><div><strong>Portofolio Industri Diakui</strong><p>Pekerjaan lepas &amp; proyek magang dapat menjadi rekam jejak portofolio.</p></div></article>
            <article><span>▤</span><div><strong>Rekening Escrow Kampus</strong><p>Sistem pembayaran proyek terlindungi melalui mekanisme escrow POLAR.</p></div></article>
        </section>
    </main>

    <footer class="ps-expanded-footer">
        <div class="ps-expanded-footer-grid">
            <section><strong class="ps-footer-logo">✣ POLAR</strong><p>Hub Freelance &amp; Karier Terpadu Politeknik Negeri Lampung. Menghubungkan talenta vokasi unggul dengan industri nyata.</p></section>
            <section><strong>Bantuan &amp; Panduan</strong><a href="mailto:tik@polinela.ac.id">Pusat Bantuan Mahasiswa</a><a href="{{ route('login') }}">Panduan Magang &amp; Lepas</a><a href="{{ route('login') }}">Ketentuan Layanan</a><a href="{{ route('login') }}">Kebijakan Privasi</a></section>
            <section><strong>Helpdesk Kampus</strong><span>⌖ &nbsp; Gedung Kemahasiswaan Polinela</span><a href="mailto:karir@polinela.ac.id">✉ &nbsp; karir@polinela.ac.id</a><span>☎ &nbsp; (0721) 703995</span></section>
            <section><strong>Portal Akademik</strong><span>SIAKAD Polinela</span><span>Tracer Study Alumni</span><span>UPT Kerjasama Industri</span></section>
        </div>
        <div class="ps-expanded-footer-bottom"><span>© {{ date('Y') }} Politeknik Negeri Lampung. Hak Cipta Dilindungi Undang-Undang.</span><nav><a href="{{ route('login') }}">Privasi</a><a href="{{ route('login') }}">Syarat &amp; Ketentuan</a><a href="mailto:tik@polinela.ac.id">Kontak Helpdesk</a></nav></div>
    </footer>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.textContent = visible ? '◉' : '◎';
            });
        });
    </script>
</body>
</html>
