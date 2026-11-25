<footer class="pa-footer">
    <div class="pa-footer-brand"><strong>{{ $footerBrand ?? 'POLAR' }}</strong><span class="pa-footer-dot">•</span><span>© {{ date('Y') }} Politeknik Negeri Lampung. Hak cipta dilindungi.</span></div>
    <nav aria-label="Tautan footer">
        <a href="mailto:helpdesk-mitra@polinela.ac.id">Pusat Bantuan</a>
        <a href="{{ route('login') }}">Kebijakan Privasi</a>
        <a href="{{ route('login') }}">Syarat &amp; Ketentuan</a>
    </nav>
</footer>
