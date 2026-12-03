<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Daftar Akun Klien | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-client-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pa-page">
    @include('auth.partials.client-header')

    <main class="pa-auth-main pa-register-main">
        <section class="pa-auth-copy pa-register-copy">
            <span class="pa-pill pa-pill-strong"><i></i> PORTAL KLIEN &amp; MITRA UMKM <b>•</b> Resmi Polinela</span>
            <h1>Mulai Kolaborasi &amp; Temukan Talenta Vokasi Terbaik Polinela</h1>
            <p class="pa-lead">Daftarkan perusahaan, UMKM, atau organisasi Anda untuk mempublikasikan proyek freelance, magang industri, dan merekrut talenta mahasiswa bersertifikasi.</p>
            <div class="pa-partner-banner">
                <div class="pa-avatar-stack"><span>PT</span><span>CV</span><span>UM</span></div>
                <p><strong>20+ Mitra Industri &amp; UMKM</strong><br>Terdaftar aktif di ekosistem vokasi Lampung</p>
            </div>
            <div class="pa-trusted-label">DIPERCAYA OLEH INSTANSI &amp; PELAKU USAHA:</div>
            <div class="pa-partner-chips"><span>▦ &nbsp; Mitra Manufaktur &amp; Agribisnis</span><span>▤ &nbsp; Sentra UMKM TIK Lampung</span></div>
        </section>

        <section class="pa-auth-card pa-register-card" aria-labelledby="client-register-title">
            <div class="pa-card-headline">
                <span class="pa-pill pa-pill-blue">▣ &nbsp; Klien / Pemberi Proyek</span>
                <span class="pa-trusted-dot"><i></i> Resmi Polinela</span>
            </div>
            <h2 id="client-register-title">Daftar Akun Klien</h2>
            <p class="pa-card-intro">Rekrut talenta mahasiswa dan kelola proyek freelance.</p>

            @if ($errors->any())
                <div class="pa-alert pa-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <button class="pa-secondary-button pa-disabled-button" type="button" disabled title="Google Workspace OAuth belum dikonfigurasi"><b class="pa-google-g">G</b> Daftar Cepat dengan Google</button>
            <div class="pa-divider"><span></span> ATAU VIA EMAIL <span></span></div>

            <form method="POST" action="{{ route('register.client.store') }}" class="pa-form pa-register-form">
                @csrf
                <label for="client-name">Nama Lengkap / Nama Bisnis <em>*</em></label>
                <div class="pa-input-wrap pa-input-soft"><span class="pa-input-icon">▤</span><input id="client-name" type="text" name="name" value="{{ old('name') }}" placeholder="Nama lengkap atau bisnis" maxlength="180" autocomplete="name" required></div>

                <div class="pa-label-row"><label for="client-register-email">Email <em>*</em></label><small>Gmail / Email pribadi</small></div>
                <div class="pa-input-wrap pa-input-soft"><span class="pa-input-icon">✉</span><input id="client-register-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" maxlength="100" autocomplete="email" required></div>

                <label for="client-register-password">Kata Sandi <em>*</em></label>
                <div class="pa-input-wrap pa-input-soft"><span class="pa-input-icon">♙</span><input id="client-register-password" type="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required><button class="pa-eye" type="button" data-toggle-password="client-register-password" aria-label="Tampilkan kata sandi">◎</button></div>
                <small class="pa-field-help">Gunakan minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</small>

                <label class="pa-check pa-terms-check"><input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required><span></span><span>Saya menyetujui <a href="{{ route('login') }}">Ketentuan Layanan</a> &amp; <a href="{{ route('login') }}">Kebijakan Privasi</a> POLAR.</span></label>
                <button class="pa-primary-button" type="submit">Daftar Sekarang <span>→</span></button>
            </form>
            <p class="pa-form-footnote">Sudah punya akun? <a href="{{ route('login.client') }}">Masuk di sini</a></p>
        </section>
    </main>

    <div class="pa-wide-security"><span>♙</span> Data terenkripsi &amp; transaksi terlindungi Escrow POLAR</div>
    @include('auth.partials.client-footer', ['footerBrand' => 'POLAR Client Portal'])
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.textContent = visible ? '◉' : '◎';
                button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        });
    </script>
</body>
</html>
