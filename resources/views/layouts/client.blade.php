<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Portal Klien' }} | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polar-client.css').'?v=20261201-chat-back-arrow-3' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-freelance-marketplace.css').'?v=20261201-negotiation-open-1' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-responsive.css') }}?v=20261125-responsive-1">
    <link rel="stylesheet" href="{{ asset('css/polar-compact-navigation.css') }}?v=20261125-compact-nav-1">
    <link rel="stylesheet" href="{{ asset('css/polar-message-inbox.css') }}?v=20261125-inbox-flow-1">
    @livewireStyles
<link rel="stylesheet" href="{{ asset('css/polar-sidebar-logout-style.css') }}?v=20261125-logout-style-1">
</head>
@php
    // Resolve the signed-in client's photo on every stakeholder page, not only
    // on the account page where Livewire passes clientData to the layout.
    $clientData = is_array($clientData ?? null) ? $clientData : [];
    $clientHeaderUser = auth()->user();
    $clientHeaderUserId = $clientHeaderUser
        ? (int) ($clientHeaderUser->id_user ?? $clientHeaderUser->getAuthIdentifier())
        : null;
    if (!$clientHeaderUserId && app()->environment('local') && \Illuminate\Support\Facades\Schema::hasTable('users')) {
        $clientHeaderUserId = \Illuminate\Support\Facades\DB::table('users')
            ->where('email', config('polar.demo_client_email', 'demo.project.pahawang@polar.test'))
            ->where('role', 'CLIENT')
            ->value('id_user');
    }
    $clientHeaderPhotoUrl = $clientData['photo_url'] ?? null;
    if (!$clientHeaderPhotoUrl && $clientHeaderUserId) {
        $clientHeaderPhotoUrl = \App\Support\StakeholderAvatar::urlForUser($clientHeaderUserId, 'CLIENT');
    }
@endphp
<body class="client-body">
<div class="client-shell">
    <x-client-sidebar :active-menu="$activeMenu ?? 'home'" :client="$clientData ?? []" />
    <div class="client-workspace">
        <header class="client-topbar">
            <div class="client-search"><x-polar-icon name="search" size="18"/><input type="search" placeholder="Cari mahasiswa, keahlian, atau kode proyek... (Ctrl + K)" aria-label="Cari mahasiswa dan proyek"></div>
            <div class="client-top-actions"><span class="client-escrow-status"><x-polar-icon name="shield" size="14"/> Data transaksi tersinkronisasi</span><a class="client-top-icon" href="{{ route('client.notifications') }}" wire:navigate aria-label="Notifikasi"><x-polar-icon name="bell"/></a><a class="client-user" href="{{ route('client.account') }}" wire:navigate aria-label="Akun" title="Profil akun" style="overflow:hidden;">
                @if(filled($clientHeaderPhotoUrl))
                    <img
                        data-client-header-avatar
                        src="{{ $clientHeaderPhotoUrl }}"
                        alt=""
                        onerror="this.remove(); const fallback=this.parentElement.querySelector('[data-client-header-fallback]'); if (fallback) fallback.hidden=false;"
                    >
                    <span data-client-header-fallback hidden><x-polar-icon name="user" /></span>
                @else
                    <span data-client-header-fallback><x-polar-icon name="user" /></span>
                @endif
            </a></div>
        </header>
        <main class="client-content">{{ $slot }}</main>
        <footer class="client-footer"><span>POLAR Vokasi • Politeknik Negeri Lampung</span><span>Kebijakan Escrow BNI&nbsp;&nbsp; Mediasi Kampus (BAAK)&nbsp;&nbsp; Panduan Mitra Industri</span></footer>
    </div>
</div>
@if(config('midtrans.client_key') && config('midtrans.snap_js_url'))
<script
    type="text/javascript"
    src="{{ config('midtrans.snap_js_url') }}"
    data-client-key="{{ config('midtrans.client_key') }}">
</script>
@endif
@livewireScripts
@if(config('midtrans.client_key') && config('midtrans.snap_js_url'))
<script src="{{ asset('js/polar-marketplace-snap.js').'?v=20261201-negotiation-open-1' }}" defer></script>
@endif
<script>
(function () {
    // Prevent duplicate delegated listeners when Livewire navigates between client pages.
    if (window.__polarSnapPopupHandlerInstalled) return;
    window.__polarSnapPopupHandlerInstalled = true;

    function showPaymentMessage(message) {
        const notice = document.getElementById('polar-payment-message');
        if (notice) {
            notice.textContent = message;
            notice.hidden = false;
            notice.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            window.alert(message);
        }
    }

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-midtrans-checkout]');
        if (!button || button.disabled) return;

        event.preventDefault();

        const checkoutUrl = button.dataset.checkoutUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (!checkoutUrl || !csrfToken) {
            showPaymentMessage('Informasi checkout atau token keamanan tidak ditemukan. Muat ulang halaman dan coba lagi.');
            return;
        }

        if (!window.snap || typeof window.snap.pay !== 'function') {
            showPaymentMessage('Midtrans Snap belum berhasil dimuat. Periksa koneksi internet dan konfigurasi Client Key.');
            return;
        }

        const originalText = button.textContent.trim();
        button.disabled = true;
        button.textContent = 'Menyiapkan pembayaran...';

        try {
            const response = await fetch(checkoutUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({})
            });

            let data;
            try {
                data = await response.json();
            } catch (parseError) {
                throw new Error('Server tidak mengembalikan respons JSON. Periksa log Laravel.');
            }

            if (!response.ok || !data.token) {
                throw new Error(data.message || 'Transaksi pembayaran tidak dapat disiapkan.');
            }

            button.textContent = 'Menunggu pembayaran...';

            // Snap opens its payment popup over the existing POLAR page.
            window.snap.pay(data.token, {
                onSuccess: function () {
                    showPaymentMessage('Midtrans melaporkan pembayaran berhasil. Status pesanan akan diperbarui setelah webhook memverifikasi transaksi.');
                    button.disabled = false;
                    button.textContent = originalText;
                },
                onPending: function () {
                    showPaymentMessage('Pembayaran menunggu penyelesaian. Ikuti instruksi pada popup Midtrans; status akan diperbarui setelah notifikasi diterima.');
                    button.disabled = false;
                    button.textContent = originalText;
                },
                onError: function () {
                    showPaymentMessage('Pembayaran belum berhasil. Kamu dapat mencoba kembali.');
                    button.disabled = false;
                    button.textContent = originalText;
                },
                onClose: function () {
                    button.disabled = false;
                    button.textContent = originalText;
                }
            });
        } catch (error) {
            button.disabled = false;
            button.textContent = originalText;
            showPaymentMessage(error.message || 'Terjadi kesalahan saat menyiapkan pembayaran.');
        }
    });
})();
</script>
<script>
(function () {
    if (window.__polarClientHeaderPhotoListener) return;
    window.__polarClientHeaderPhotoListener = true;

    window.addEventListener('client-profile-photo-updated', function (event) {
        const accountLink = document.querySelector('.client-user');
        if (!accountLink) return;

        const fallback = accountLink.querySelector('[data-client-header-fallback]');
        const currentImage = accountLink.querySelector('[data-client-header-avatar]');
        const photoUrl = event.detail && event.detail.photoUrl;

        if (currentImage) currentImage.remove();
        if (!photoUrl) {
            if (fallback) fallback.hidden = false;
            return;
        }

        const image = document.createElement('img');
        image.dataset.clientHeaderAvatar = '';
        image.alt = '';
        image.addEventListener('error', function () {
            image.remove();
            if (fallback) fallback.hidden = false;
        }, { once: true });

        accountLink.insertBefore(image, fallback || null);
        if (fallback) fallback.hidden = true;
        image.src = photoUrl;
    });
})();
</script>
<script src="{{ asset('js/polar-compact-navigation.js') }}" defer></script>
    <script src="{{ asset('js/polar-validation-focus.js') }}?v=20261126-id-validation-focus-1" defer></script>
</body></html>
