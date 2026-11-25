<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Portal Klien' }} | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polar-client.css').'?v=20261123-client-chat-figma' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-freelance-marketplace.css').'?v=20261124-marketplace-5' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-responsive.css') }}?v=20261125-responsive-1">
    <link rel="stylesheet" href="{{ asset('css/polar-compact-navigation.css') }}?v=20261125-compact-nav-1">
    <link rel="stylesheet" href="{{ asset('css/polar-message-inbox.css') }}?v=20261125-inbox-flow-1">
    @livewireStyles
<link rel="stylesheet" href="{{ asset('css/polar-sidebar-logout-style.css') }}?v=20261125-logout-style-1">
</head>
<body class="client-body">
<div class="client-shell">
    <x-client-sidebar :active-menu="$activeMenu ?? 'home'" :client="$clientData ?? []" />
    <div class="client-workspace">
        <header class="client-topbar">
            <div class="client-search"><x-polar-icon name="search" size="18"/><input type="search" placeholder="Cari mahasiswa, keahlian, atau kode proyek... (Ctrl + K)" aria-label="Cari mahasiswa dan proyek"></div>
            <div class="client-top-actions"><span class="client-escrow-status"><x-polar-icon name="shield" size="14"/> Data transaksi tersinkronisasi</span><a class="client-top-icon" href="{{ route('client.notifications') }}" wire:navigate aria-label="Notifikasi"><x-polar-icon name="bell"/></a><a class="client-user" href="{{ route('client.account') }}" wire:navigate aria-label="Akun"><x-polar-icon name="user"/></a></div>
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
<script src="{{ asset('js/polar-marketplace-snap.js').'?v=20261124-marketplace-5' }}" defer></script>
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
<script src="{{ asset('js/polar-compact-navigation.js') }}" defer></script>
</body></html>
