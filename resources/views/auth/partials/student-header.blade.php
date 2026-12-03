<header class="ps-header">
    <a class="ps-brand" href="{{ route('login') }}" aria-label="POLAR - Pilih peran">
        <span class="ps-brand-mark" aria-hidden="true"><img src="{{ asset('images/polar-brand-logo.jpeg') }}" alt="" width="48" height="48" decoding="async"></span>
        <span class="ps-brand-copy"><strong>POLAR</strong><small>Politeknik Negeri Lampung</small></span>
    </a>
    <nav class="ps-header-nav" aria-label="Navigasi utama">
        <a href="mailto:tik@polinela.ac.id">Pusat Bantuan</a>
        <a href="{{ route('login') }}">Panduan Mahasiswa</a>
        <a class="ps-header-action" href="{{ route('login.student') }}">Sudah punya akun? <strong>Masuk</strong></a>
        <span class="ps-header-user" aria-hidden="true">♙</span>
    </nav>
</header>
