<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f8ff">
    <title>Pilih Peran | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-client-auth.css') }}?v=20261125-2">
</head>
<body class="pa-page pa-role-page">
    @include('auth.partials.client-header', ['headerVariant' => 'roles'])

    <main class="pa-role-main">
        <section class="pa-role-intro">
            <h1>Selamat Datang di POLAR</h1>
            <p>Platform freelance dan peluang kerja terintegrasi Politeknik Negeri Lampung. Pilih peran<br class="desktop-only"> Anda untuk memulai pengalaman yang disesuaikan.</p>
        </section>

        <section class="pa-role-grid" aria-label="Pilih jenis akun">
            <article class="pa-role-card">
                <div class="pa-role-card-body">
                    <div class="pa-role-card-top">
                        <span class="pa-role-icon"><svg viewBox="0 0 32 32" fill="none"><path d="m4 12 12-7 12 7-12 7-12-7Z" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/><path d="M9 15v7l7 4 7-4v-7M28 13v8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span>
                        <span class="pa-role-badge">Mahasiswa Aktif</span>
                    </div>
                    <h2>Mahasiswa <small>(Polinela)</small></h2>
                    <p>Temukan peluang kerja proyek, magang bersertifikat, bangun portofolio terverifikasi, dan tawarkan keahlian vokasi Anda.</p>
                    <div class="pa-role-tags"><span>♢ SSO Polinela Terintegrasi</span><span>♙ Konversi SKPI &amp; SPK</span></div>
                </div>
                <a class="pa-role-card-action" href="{{ route('login.student') }}">Masuk sebagai Mahasiswa <span>→</span><i>›</i></a>
            </article>

            <article class="pa-role-card">
                <div class="pa-role-card-body">
                    <div class="pa-role-card-top">
                        <span class="pa-role-icon pa-role-icon-client"><svg viewBox="0 0 32 32" fill="none"><circle cx="13" cy="10" r="5" stroke="currentColor" stroke-width="2.5"/><path d="M4 26v-2c0-4 4-7 9-7 2 0 4 .5 5.5 1.5M22 22l6 6m-2-9a5 5 0 1 1-10 0 5 5 0 0 1 10 0Z" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></span>
                        <span class="pa-role-badge">Pemberi Kerja</span>
                    </div>
                    <h2>Client <small>(Individu / UMKM)</small></h2>
                    <p>Temukan mahasiswa bertalenta dengan keahlian terkurasi untuk kebutuhan proyek kreatif, teknis, dan bisnis Anda.</p>
                    <div class="pa-role-tags"><span>⚒ Escrow POLAR Terlindungi</span><span>✿ Talenta Terverifikasi</span></div>
                </div>
                <a class="pa-role-card-action" href="{{ route('login.client') }}">Masuk sebagai Client <span>→</span><i>›</i></a>
            </article>

            <article class="pa-role-card">
                <div class="pa-role-card-body">
                    <div class="pa-role-card-top">
                        <span class="pa-role-icon pa-role-icon-company"><svg viewBox="0 0 32 32" fill="currentColor"><path d="M5 27V7h9v5h4V3h9v24H5Zm4-15v3h3v-3H9Zm0 6v3h3v-3H9Zm0 6v1h3v-1H9Zm12-17v3h3V7h-3Zm0 6v3h3v-3h-3Zm0 6v3h3v-3h-3Zm0 6v1h3v-1h-3Zm-7-8v3h3v-3h-3Zm0 6v3h3v-3h-3Z"/></svg></span>
                        <span class="pa-role-badge">Industri &amp; Korporasi</span>
                    </div>
                    <h2>Perusahaan <small>(Mitra Industri)</small></h2>
                    <p>Akses talenta vokasi siap industri untuk rekrutmen magang, riset terapan, dan kemitraan strategis institusi.</p>
                    <div class="pa-role-tags"><span>♧ Kemitraan Resmi Kampus</span><span>◴ Rekrutmen Cepat</span></div>
                </div>
                <a class="pa-role-card-action" href="{{ route('login.company') }}">Masuk sebagai Perusahaan <span>→</span><i>›</i></a>
            </article>
        </section>

        <p class="pa-role-help">ⓘ Butuh bantuan memilih peran? <a href="mailto:helpdesk-mitra@polinela.ac.id">Pelajari panduan akun POLAR</a></p>
        <div class="pa-campus-banner"><span class="pa-campus-seal">✿</span><p><strong>Ekosistem Resmi Politeknik Negeri Lampung</strong><span> • Terintegrasi langsung dengan Pusat Karir, Pelatihan Vokasi, &amp; Kerjasama Industri Polinela</span></p></div>
    </main>

    @include('auth.partials.client-footer')
</body>
</html>
