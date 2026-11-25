(function () {
    'use strict';

    function setButton(button, disabled, label) {
        button.disabled = disabled;
        if (label) button.textContent = label;
    }

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-marketplace-checkout]');
        if (!button) return;

        event.preventDefault();
        if (button.disabled) return;

        const originalLabel = button.textContent.trim();
        setButton(button, true, 'Menyiapkan pembayaran...');

        try {
            if (!window.snap || typeof window.snap.pay !== 'function') {
                throw new Error('Midtrans Snap belum termuat. Periksa koneksi internet dan Client Key Sandbox.');
            }

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (!csrf) throw new Error('Token keamanan halaman tidak ditemukan. Muat ulang halaman POLAR.');

            const response = await fetch(button.dataset.checkoutUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({})
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.token) {
                throw new Error(payload.message || 'Gagal membuat transaksi Midtrans.');
            }

            window.snap.pay(payload.token, {
                language: 'id',
                onSuccess: function () {
                    setButton(button, false, originalLabel);
                    window.dispatchEvent(new CustomEvent('polar-payment-result', {
                        detail: { message: 'Pembayaran berhasil diselesaikan. POLAR sedang menunggu verifikasi webhook Midtrans.' }
                    }));
                    window.setTimeout(function () { window.location.reload(); }, 2200);
                },
                onPending: function () {
                    setButton(button, false, originalLabel);
                    window.dispatchEvent(new CustomEvent('polar-payment-result', {
                        detail: { message: 'Pembayaran masih menunggu penyelesaian. Ikuti instruksi pada popup Midtrans.' }
                    }));
                },
                onError: function () {
                    setButton(button, false, originalLabel);
                    window.alert('Pembayaran belum berhasil. Silakan periksa metode pembayaran atau coba kembali.');
                },
                onClose: function () {
                    setButton(button, false, originalLabel);
                }
            });
        } catch (error) {
            setButton(button, false, originalLabel);
            window.alert(error.message || 'Terjadi kendala saat menyiapkan pembayaran.');
        }
    });

    window.addEventListener('polar-payment-result', function (event) {
        const existing = document.querySelector('.fm-payment-toast');
        if (existing) existing.remove();
        const toast = document.createElement('div');
        toast.className = 'fm-payment-toast';
        toast.textContent = event.detail?.message || 'Status pembayaran diperbarui.';
        Object.assign(toast.style, {
            position: 'fixed', right: '20px', bottom: '20px', zIndex: '1100',
            maxWidth: '420px', padding: '14px 18px', borderRadius: '12px',
            background: '#102b45', color: '#fff', boxShadow: '0 12px 34px rgba(0,0,0,.2)',
            font: '600 13px/1.5 system-ui, sans-serif'
        });
        document.body.appendChild(toast);
        window.setTimeout(() => toast.remove(), 5000);
    });
})();
