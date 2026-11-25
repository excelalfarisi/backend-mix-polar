/* Interaksi ringan untuk UI POLAR. Tidak membutuhkan Node.js atau bundler. */
document.addEventListener('keydown', function (event) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        const search = document.querySelector('.global-search input');
        if (search) {
            event.preventDefault();
            search.focus();
        }
    }
});

// Scroll chat ke pesan paling baru setelah halaman/komponen dirender.
function polarScrollChat() {
    const box = document.getElementById('chat-messages');
    if (box) box.scrollTop = box.scrollHeight;
}

document.addEventListener('DOMContentLoaded', polarScrollChat);
document.addEventListener('livewire:navigated', polarScrollChat);
document.addEventListener('livewire:initialized', function () {
    if (window.Livewire) {
        window.Livewire.hook('morph.updated', () => polarScrollChat());
    }
});
