<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f8ff">
    <title>Daftar Akun Perusahaan | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-company-auth.css') }}?v=20261202-auth-layout-repair-2">
    <link rel="stylesheet" href="{{ asset('css/polar-auth-layout-repair.css') }}?v=20261202-auth-layout-repair-1">
</head>
<body class="pco-page">
    @include('auth.partials.company-header')
    <div class="pco-topline"><a href="{{ route('login.company') }}">← &nbsp;Kembali ke Login Perusahaan</a><span><i></i> Sistem Registrasi Mitra Vokasi Aktif (TA 2024/2025)</span></div>
    <main class="pco-main pco-register-main">
        <section class="pco-copy pco-register-copy">
            <span class="pco-pill">▦ PENDAFTARAN MITRA INDUSTRI • POLINELA</span>
            <h1>Daftar Akun Perusahaan</h1>
            <p>Buat akun perwakilan institusi atau perusahaan Anda untuk bergabung dengan POLAR Politeknik Negeri Lampung. Rekrut talenta vokasi unggulan dan jalin kolaborasi resmi secara terpadu.</p>
            <ul class="pco-benefits"><li>✓ <span>Akses ribuan mahasiswa &amp; lulusan siap kerja</span></li><li>✓ <span>Publikasi lowongan kerja &amp; magang bersertifikat</span></li><li>✓ <span>Fasilitasi legal MoU &amp; PKS resmi kampus</span></li></ul>
            <div class="pco-info-box"><span>♢</span> Data institusi terjamin aman dan terenkripsi sesuai standar kemitraan vokasi resmi Kementerian Pendidikan Tinggi &amp; Polinela.</div>
        </section>

        <section class="pco-card pco-register-card" aria-labelledby="company-register-title">
            <h2 id="company-register-title">Informasi Akun Perwakilan</h2>
            <p class="pco-card-intro">Lengkapi data PIC dan perusahaan untuk mengajukan akun mitra POLAR.</p>
            <div class="pco-info-box" role="note"><span>ⓘ</span> Gmail pribadi (contoh@gmail.com) maupun email institusi/perusahaan boleh digunakan. Setelah formulir dikirim, pendaftaran langsung masuk antrean pemeriksaan Admin POLAR. Akun baru dapat digunakan setelah disetujui.</div>
            @if ($errors->any())<div class="pco-alert pco-alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('register.company.store') }}" class="pco-form pco-register-form">
                @csrf
                <label for="pic-name">Nama Penanggung Jawab (PIC) <b>*</b></label>
                <div class="pco-input"><span>♙</span><input id="pic-name" name="pic_name" value="{{ old('pic_name') }}" placeholder="Masukkan nama lengkap" maxlength="150" autocomplete="name" required></div>

                <label for="company-name">Nama Perusahaan / Instansi <b>*</b></label>
                <div class="pco-input"><span>▦</span><input id="company-name" name="company_name" value="{{ old('company_name') }}" placeholder="Nama resmi perusahaan atau instansi" maxlength="180" required></div>

                <label for="company-register-email">Email Login PIC (Gmail atau Email Lainnya) <b>*</b></label>
                <div class="pco-input"><span>✉</span><input id="company-register-email" type="email" name="email" value="{{ old('email') }}" placeholder="contoh@gmail.com" maxlength="100" autocomplete="email" required></div>
                <small class="pco-field-note">Gunakan email aktif, termasuk Gmail pribadi. Alamat ini menjadi email login dan kontak akun perusahaan Anda.</small>

                <label for="company-phone">Nomor Telepon PIC <b>*</b></label>
                <div class="pco-input"><span>☎</span><input id="company-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" maxlength="40" autocomplete="tel" required></div>

                <label for="company-address">Alamat / Domisili Perusahaan <b>*</b></label>
                <div class="pco-input"><span>⌖</span><input id="company-address" name="address" value="{{ old('address') }}" placeholder="Kota, provinsi, atau alamat kantor" maxlength="255" required></div>

                <div class="pco-two-fields">
                    <div><label for="company-industry">Bidang Industri <b>*</b></label><div class="pco-input"><select id="company-industry" name="industry_sector" required><option value="">Pilih bidang</option>@foreach (['Teknologi Informasi','Manufaktur','Agribisnis','Perbankan & Keuangan','Pendidikan','Kesehatan','Konstruksi','UMKM / Perdagangan','Lainnya'] as $industry)<option value="{{ $industry }}" @selected(old('industry_sector') === $industry)>{{ $industry }}</option>@endforeach</select></div></div>
                    <div><label for="company-ownership">Jenis Institusi <b>*</b></label><div class="pco-input"><select id="company-ownership" name="ownership_type" required><option value="">Pilih jenis</option><option value="SWASTA" @selected(old('ownership_type') === 'SWASTA')>Swasta</option><option value="UMKM" @selected(old('ownership_type') === 'UMKM')>UMKM</option><option value="BUMN" @selected(old('ownership_type') === 'BUMN')>BUMN</option><option value="INSTANSI" @selected(old('ownership_type') === 'INSTANSI')>Instansi</option></select></div></div>
                </div>

                <div class="pco-two-fields">
                    <div><label for="company-website">Website Resmi</label><div class="pco-input"><span>◎</span><input id="company-website" type="url" name="website" value="{{ old('website') }}" placeholder="https://perusahaan.com"></div></div>
                    <div><label for="company-nib">Nomor NIB (opsional)</label><div class="pco-input"><span>▤</span><input id="company-nib" name="nib" value="{{ old('nib') }}" placeholder="Nomor Induk Berusaha" maxlength="80"></div></div>
                </div>

                <label for="company-register-password">Password (Kata Sandi) <b>*</b></label>
                <div class="pco-input"><span>♙</span><input id="company-register-password" type="password" name="password" placeholder="Buat kata sandi" autocomplete="new-password" required><button type="button" data-toggle-password="company-register-password" aria-label="Tampilkan kata sandi">◎</button></div>
                <small class="pco-field-note">Minimal 8 karakter, kombinasi huruf besar, huruf kecil, angka, dan simbol.</small>

                <label for="company-register-confirm">Konfirmasi Password <b>*</b></label>
                <div class="pco-input"><span>♧</span><input id="company-register-confirm" type="password" name="password_confirmation" placeholder="Masukkan ulang kata sandi" autocomplete="new-password" required><button type="button" data-toggle-password="company-register-confirm" aria-label="Tampilkan konfirmasi kata sandi">◎</button></div>

                <label class="pco-consent"><input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required><span></span><span>Saya menyetujui Ketentuan Layanan POLAR serta kebijakan privasi data mitra vokasi Polinela.</span></label>
                <button class="pco-primary" type="submit">Daftar Sekarang <span>→</span></button>
            </form>
            <p class="pco-form-footnote">Sudah memiliki akun? <a href="{{ route('login.company') }}">Masuk di sini</a></p>
        </section>
    </main>
    @include('auth.partials.company-footer')
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword); const show = input.type === 'password';
            input.type = show ? 'text' : 'password'; button.textContent = show ? '◉' : '◎';
        }));
    </script>
</body>
</html>
