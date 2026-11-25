@props(['activeMenu' => 'home', 'client' => []])
<aside class="client-sidebar">
    <a class="client-brand" href="{{ route('client.dashboard') }}" wire:navigate><span class="client-brand-mark">P</span><span><strong>POLAR <em>KLIEN</em></strong><small>Polinela Career Hub</small></span></a>
    <div class="client-sidebar-escrow"><small>Saldo Pesanan Aktif</small><strong>Rp {{ number_format((float)($client['escrow_amount'] ?? 0), 0, ',', '.') }}</strong><span><x-polar-icon name="shield" size="13"/> Ringkasan transaksi tercatat</span></div>
    <nav class="client-nav" aria-label="Navigasi klien">
        <a href="{{ route('client.dashboard') }}" wire:navigate class="{{ $activeMenu === 'home' ? 'active' : '' }}"><x-polar-icon name="home"/><span>Beranda</span></a>
        <a href="{{ route('client.freelance') }}" wire:navigate class="{{ $activeMenu === 'freelance' ? 'active' : '' }}"><x-polar-icon name="briefcase-business"/><span>Freelance</span></a>
        <a href="{{ route('client.orders') }}" wire:navigate class="{{ $activeMenu === 'transactions' ? 'active' : '' }}"><x-polar-icon name="wallet"/><span>Pesanan &amp; Transaksi</span></a>
        <a href="{{ route('client.messages') }}" wire:navigate class="{{ $activeMenu === 'messages' ? 'active' : '' }}"><x-polar-icon name="message-square"/><span>Pesan</span></a>
        <a href="{{ route('client.notifications') }}" wire:navigate class="{{ $activeMenu === 'notifications' ? 'active' : '' }}"><x-polar-icon name="bell"/><span>Notifikasi</span></a>
        <a href="{{ route('client.account') }}" wire:navigate class="{{ $activeMenu === 'account' ? 'active' : '' }}"><x-polar-icon name="user"/><span>Akun</span></a>
        <a href="{{ route('client.support') }}" wire:navigate class="{{ $activeMenu === 'support' ? 'active' : '' }}"><x-polar-icon name="message-circle-question"/><span>Bantuan &amp; Laporan</span></a>
    </nav>
    <div class="client-sidebar-profile"><span class="client-avatar">{{ collect(preg_split('/\s+/', trim($client['pic_name'] ?? 'KL')))->filter()->take(2)->map(fn($w)=>mb_strtoupper(mb_substr($w,0,1)))->implode('') }}</span><span><strong>{{ $client['pic_name'] ?? 'Akun Klien' }}</strong><small>{{ $client['name'] ?? 'Mitra Klien POLAR' }}</small></span><span class="client-sidebar-logout">•</span></div>
    <x-polar-logout-button />
</aside>
