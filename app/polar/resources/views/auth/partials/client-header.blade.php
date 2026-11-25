@php($headerVariant = $headerVariant ?? 'client')
<header class="pa-header">
    <a class="pa-brand" href="{{ route('login') }}" aria-label="POLAR - Pilih peran">
        <span class="pa-brand-mark" aria-hidden="true">
            <svg viewBox="0 0 36 36" fill="none">
                <path d="M18 18 8 8M18 18 28 8M18 18 8 28M18 18 28 28M18 18V4M18 18H4M18 18H32M18 18V32" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <circle cx="18" cy="18" r="4" fill="currentColor"/>
                <circle cx="8" cy="8" r="3" fill="currentColor"/><circle cx="28" cy="8" r="3" fill="currentColor"/>
                <circle cx="8" cy="28" r="3" fill="currentColor"/><circle cx="28" cy="28" r="3" fill="currentColor"/>
                <circle cx="18" cy="4" r="2.5" fill="currentColor"/><circle cx="4" cy="18" r="2.5" fill="currentColor"/>
                <circle cx="32" cy="18" r="2.5" fill="currentColor"/><circle cx="18" cy="32" r="2.5" fill="currentColor"/>
            </svg>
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
