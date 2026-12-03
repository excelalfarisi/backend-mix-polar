@php($headerVariant = $headerVariant ?? 'client')
<header class="pa-header">
    <a class="pa-brand" href="{{ route('login') }}" aria-label="POLAR - Pilih peran">
        <span class="pa-brand-mark" aria-hidden="true">
            <img src="{{ asset('images/polar-brand-logo.jpeg') }}" alt="" width="48" height="48" decoding="async">
        </span>
        <strong>POLAR</strong>
    </a>
    <span class="pa-header-divider" aria-hidden="true"></span>
    <span class="pa-official"><i></i> Polinela Official</span>

    <nav class="pa-header-nav" aria-label="Navigasi utama">
        <a class="pa-help" href="mailto:helpdesk-mitra@polinela.ac.id">ⓘ Pusat Bantuan</a>
        @if ($headerVariant === 'roles')
            <a class="pa-profile-link" href="{{ route('login') }}" aria-label="Masuk">
                <span>Masuk</span>
                <span class="pa-profile-icon" aria-hidden="true">♙</span>
            </a>
        @else
            <a class="pa-login-link" href="{{ route('login') }}">Masuk Mahasiswa / Mitra <span>→</span></a>
        @endif
    </nav>
</header>
