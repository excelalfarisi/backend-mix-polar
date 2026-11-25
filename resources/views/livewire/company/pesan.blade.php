<div class="cp-page cp-messages-page">
    @include('livewire.company.partials.notice')
    <div class="cp-breadcrumb"><span>Portal Mitra Industri</span><b>›</b><span>Komunikasi & Rekrutmen</span><b>›</b><strong>Chat Terverifikasi</strong><span class="cp-siakad-chip">● SIAKAD Polinela Terkoneksi • MBKM Enkripsi Aktif</span></div>
    <div class="cp-chat-title-row"><div><button type="button" class="cp-dark-button" wire:click="showNewChatInfo">⊞ Mulai Chat Baru</button></div></div>
    <div class="cp-chat-search"><x-polar-icon name="search" size="16"/><input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari mahasiswa, prodi, posisi..." aria-label="Cari percakapan"></div>
    <div class="cp-chat-filter"><button type="button" class="{{ $chatFilter === 'all' ? 'selected' : '' }}" wire:click="setChatFilter('all')">Semua <b>{{ $total }}</b></button><button type="button" class="{{ $chatFilter === 'unread' ? 'selected' : '' }}" wire:click="setChatFilter('unread')">Belum Dibaca <b>{{ $unread }}</b></button></div>
    <section class="cp-chat-list">
        @if(!$available)
            <div class="cp-empty"><strong>Modul percakapan belum diaktifkan</strong><span>Import database/polar_messages_support.sql sesuai petunjuk project untuk mengaktifkan peserta percakapan.</span></div>
        @elseif(count($conversations))
            @foreach($conversations as $conversation)
                <article class="cp-chat-row {{ $conversation['unread'] > 0 ? 'unread' : '' }}" wire:key="company-chat-{{ $conversation['id'] }}">
                    <span class="cp-chat-avatar {{ $conversation['partner_role'] === 'ADMIN' ? 'admin' : '' }}">{{ $conversation['initial'] }}</span>
                    <div class="cp-chat-body"><div class="cp-chat-name-row"><h2>{{ $conversation['name'] }}</h2><time>{{ $conversation['time'] }}</time></div><strong class="cp-chat-context">{{ $conversation['context'] ?: $conversation['role'] }}</strong><p>{{ $conversation['preview'] }}</p><div class="cp-chat-row-meta"><span>{{ $conversation['role'] }}</span>@if($conversation['unread'] > 0)<b>{{ $conversation['unread'] }} belum dibaca</b>@endif</div></div>
                    @if($conversation['unread'] > 0)<span class="cp-chat-unread">{{ $conversation['unread'] }}</span>@endif
                </article>
            @endforeach
        @else
            <div class="cp-empty"><strong>Belum ada percakapan</strong><span>Percakapan yang terhubung dengan perusahaan ini akan tampil di sini.</span></div>
        @endif
    </section>
</div>
