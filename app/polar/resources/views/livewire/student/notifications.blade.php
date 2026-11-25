<div class="polar-notifications-page" wire:poll.30s>
    <style>
        .pn-page{max-width:1240px;margin:0 auto;color:#102b45;padding:2px 0 34px}
        .pn-header{background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:20px 18px 15px;margin-bottom:16px;box-shadow:0 4px 14px rgba(15,35,65,.025)}
        .pn-eyebrow{display:flex;align-items:center;gap:8px;flex-wrap:wrap;color:#087e75;font-size:10px;font-weight:850;letter-spacing:.3px;margin-bottom:8px}
        .pn-eyebrow .dot{width:7px;height:7px;background:#087e75;border-radius:50%;display:inline-block}
        .pn-heading-row{display:flex;align-items:flex-start;justify-content:space-between;gap:15px}
        .pn-heading-row h1{font-size:clamp(23px,2.5vw,30px);letter-spacing:-.6px;margin:0 0 5px;color:#102b45}
        .pn-heading-row p{font-size:12px;color:#68788d;line-height:1.6;margin:0;max-width:660px}
        .pn-header-actions{display:flex;gap:8px;align-items:center;flex-shrink:0}
        .pn-btn{border:0;border-radius:10px;padding:10px 13px;display:inline-flex;align-items:center;justify-content:center;gap:8px;font-size:11px;font-weight:800;cursor:pointer;text-decoration:none;background:#edf3ff;color:#102b45}
        .pn-btn-primary{background:#102b45;color:#fff}
        .pn-btn-teal{background:#00796f;color:#fff}
        .pn-btn-icon{width:38px;height:38px;padding:0}
        .pn-btn:disabled{opacity:.55;cursor:not-allowed}
        .pn-category-tabs{display:flex;align-items:center;gap:7px;overflow-x:auto;padding:0 0 3px;margin-top:19px;scrollbar-width:thin}
        .pn-tab{border:0;white-space:nowrap;border-radius:10px;background:#f0f4ff;color:#536174;padding:10px 13px;font-size:10px;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:8px}
        .pn-tab.active{background:#102b45;color:white}
        .pn-count{min-width:17px;height:17px;border-radius:99px;background:#dce8ff;color:#254361;display:inline-flex;align-items:center;justify-content:center;font-size:9px;padding:0 4px}
        .pn-tab.active .pn-count{background:#078779;color:white}
        .pn-filter-row{margin-top:11px;padding:9px 11px;border-radius:10px;background:#edf3ff;display:flex;align-items:center;gap:7px;flex-wrap:wrap}
        .pn-filter-row strong{font-size:9px;color:#61718a;margin-right:3px}
        .pn-filter{border:0;border-radius:99px;padding:6px 10px;background:white;color:#536174;font-size:9px;font-weight:800;cursor:pointer}
        .pn-filter.active{background:#102b45;color:white}
        .pn-filter.revision.active{background:#bd3037}
        .pn-layout{display:grid;grid-template-columns:minmax(0,1.72fr) minmax(245px,.83fr);gap:15px;align-items:start}
        .pn-feed{min-width:0}
        .pn-group{margin-bottom:19px}
        .pn-group-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:15px 3px 9px;color:#263d56}
        .pn-group-title{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:850}
        .pn-group-title .group-dot{width:8px;height:8px;border-radius:50%;background:#087e75}
        .pn-group-count{font-size:9px;color:#596d86;background:#e8efff;border-radius:99px;padding:4px 8px}
        .pn-group-date{font-size:9px;color:#6b7789;font-weight:750;white-space:nowrap}
        .pn-card{display:grid;grid-template-columns:38px minmax(0,1fr);gap:11px;background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:12px;margin-bottom:9px;box-shadow:0 3px 12px rgba(15,35,65,.025)}
        .pn-card.unread{border-color:#d9e6f5;box-shadow:0 4px 14px rgba(10,39,66,.055)}
        .pn-icon{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;flex-shrink:0}
        .pn-icon svg{width:18px;height:18px}
        .pn-icon.blue{background:#dce9ff;color:#173c60}.pn-icon.navy{background:#102b45;color:#fff}.pn-icon.orange{background:#ffe7d0;color:#d36e17}.pn-icon.teal{background:#8bf0e1;color:#006e67}.pn-icon.red{background:#ffe1df;color:#bd3037}
        .pn-card-content{min-width:0}
        .pn-meta{display:flex;align-items:center;justify-content:space-between;gap:9px;flex-wrap:wrap;margin:0 0 5px}
        .pn-tags{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
        .pn-tag{display:inline-flex;align-items:center;border-radius:99px;padding:4px 8px;background:#e5edff;color:#52657d;font-size:8px;font-weight:850}
        .pn-tag.teal{background:#8df0e0;color:#006e67}.pn-tag.red{background:#c52d35;color:#fff}.pn-tag.orange{background:#ffe1c4;color:#ad5b0b}.pn-tag.navy{background:#102b45;color:#fff}
        .pn-extra{font-size:8px;font-weight:800;color:#087e75}
        .pn-time{font-size:9px;color:#6b7789;white-space:nowrap;font-weight:750}
        .pn-time .unread-dot{width:7px;height:7px;background:#bd3037;border-radius:50%;display:inline-block;margin-left:5px}
        .pn-card h3{font-size:12px;line-height:1.4;color:#102b45;margin:0 0 4px;font-weight:850}
        .pn-card p{font-size:10px;line-height:1.55;color:#596779;margin:0;overflow-wrap:anywhere}
        .pn-card-actions{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-top:9px}
        .pn-card-actions .pn-btn{padding:7px 10px;font-size:9px;border-radius:8px}
        .pn-text-link{font-size:9px;font-weight:800;color:#60718a;text-decoration:none;padding:6px 8px}
        .pn-aside{display:grid;gap:11px;min-width:0}
        .pn-side-card{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:13px;box-shadow:0 3px 12px rgba(15,35,65,.025)}
        .pn-side-title{display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid #e8edf5;padding-bottom:10px;margin-bottom:9px}
        .pn-side-title h2{font-size:12px;margin:0;display:flex;align-items:center;gap:7px;color:#102b45}
        .pn-side-title small{font-size:8px;font-weight:850;background:#8df0e0;color:#006e67;padding:4px 7px;border-radius:99px}
        .pn-summary-item{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px;border-radius:10px;background:#f0f4ff;margin-top:7px}
        .pn-summary-item.red{background:#fff0ef}
        .pn-summary-info{display:flex;gap:8px;align-items:center;min-width:0}
        .pn-summary-icon{height:28px;width:28px;display:grid;place-items:center;align-items:center;justify-content:center;text-align:center;line-height:0;border-radius:8px;background:#dce9ff;color:#173c60;flex-shrink:0;align-self:center;overflow:hidden}
        /* Selector ini mengalahkan .pn-summary-info span agar kotak ikon tetap grid dan selalu center. */
        .pn-summary-info .pn-summary-icon{display:grid;place-items:center;align-items:center;justify-content:center;flex:none;align-self:center}
        .pn-summary-info .pn-summary-icon svg{display:block;width:15px;height:15px;margin:0;justify-self:center;align-self:center;flex:none}
        .pn-summary-item:nth-of-type(3) .pn-summary-icon{background:#8df0e0;color:#006e67}
        .pn-summary-item.red .pn-summary-icon{background:#ffd9d6;color:#bb3038}
        .pn-summary-info strong{display:block;font-size:10px;color:#243b55}
        .pn-summary-info span{display:block;font-size:8px;color:#718096;margin-top:2px}
        .pn-summary-item b{font-size:17px;color:#102b45}
        .pn-summary-item.red b,.pn-summary-item.red strong{color:#bd3037}
        .pn-updated{display:flex;justify-content:space-between;border-top:1px solid #e8edf5;margin-top:10px;padding-top:9px;font-size:8px;color:#68788d}
        .pn-preference{display:flex;gap:8px;align-items:center;padding:10px;background:#f0f4ff;border-radius:10px;margin-top:7px}
        .pn-preference-icon{width:26px;height:26px;border-radius:7px;background:#dce9ff;color:#173c60;display:grid;place-items:center;flex-shrink:0}
        .pn-preference-copy{flex:1;min-width:0}.pn-preference-copy strong{display:block;font-size:9px}.pn-preference-copy small{display:block;font-size:8px;color:#718096;margin-top:2px;overflow-wrap:anywhere}
        .pn-state{border-radius:99px;padding:4px 7px;background:#8df0e0;color:#006e67;font-size:8px;font-weight:850;white-space:nowrap}
        .pn-state.off{background:#e6eaf0;color:#6b7789}
        .pn-toggle{border:0;border-radius:99px;padding:5px 8px;background:#102b45;color:#fff;font-size:8px;font-weight:800;cursor:pointer}
        .pn-settings-panel{background:#f8faff;border:1px solid #e5ebf5;border-radius:10px;padding:10px;margin-top:9px}
        .pn-settings-panel p{font-size:9px;color:#6b7789;line-height:1.5;margin:8px 0 0}
        .pn-flash{margin-top:8px;background:#e5faf5;color:#08776e;border-radius:8px;padding:8px;font-size:9px}
        .pn-empty{background:#fff;border:1px dashed #d7e1ed;border-radius:14px;padding:34px 18px;text-align:center}
        .pn-empty strong{display:block;font-size:13px;margin-bottom:6px}.pn-empty span{font-size:10px;color:#718096}
        @media(max-width:920px){.pn-layout{grid-template-columns:1fr}.pn-aside{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:620px){.pn-heading-row{display:block}.pn-header-actions{margin-top:12px}.pn-aside{grid-template-columns:1fr}.pn-card{grid-template-columns:34px minmax(0,1fr);padding:10px}.pn-icon{width:34px;height:34px}.pn-group-head{align-items:flex-start}.pn-group-date{white-space:normal;text-align:right}}
    </style>

    <div class="pn-page">
        <section class="pn-header">
            <div class="pn-eyebrow"><span class="dot"></span> PUSAT NOTIFIKASI POLAR <span style="color:#bdc7d4">•</span> Sinkronisasi Otomatis</div>
            <div class="pn-heading-row">
                <div>
                    <h1>Notifikasi &amp; Pembaruan Sistem</h1>
                    <p>Pantau aktivitas lamaran, pesan mitra, tenggat milestone, serta status pesanan jasa vokasi secara berkala.</p>
                </div>
                <div class="pn-header-actions">
                    <button type="button" class="pn-btn" wire:click="markAllRead" wire:loading.attr="disabled" wire:target="markAllRead">✓ Tandai Semua Telah Dibaca</button>
                    <button type="button" class="pn-btn pn-btn-icon" wire:click="togglePreferences" aria-label="Pengaturan notifikasi"><x-polar-icon name="settings" size="16"/></button>
                </div>
            </div>

            <div class="pn-category-tabs" role="tablist" aria-label="Filter kategori notifikasi">
                @php($tabs = [
                    'ALL' => 'Semua', 'JOB' => 'Lowongan', 'MESSAGE' => 'Pesan', 'DEADLINE' => 'Deadline',
                    'APPLICATION' => 'Status Lamaran', 'FREELANCE' => 'Penawaran Proyek', 'SYSTEM' => 'Sistem', 'ORDER' => 'Status Pesanan'
                ])
                @foreach($tabs as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $activeCategory === $key ? 'true' : 'false' }}" class="pn-tab {{ $activeCategory === $key ? 'active' : '' }}" wire:click="setCategory('{{ $key }}')">
                        {{ $label }} <span class="pn-count">{{ $counts[$key] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>

            @if($activeCategory === 'ORDER')
                <div class="pn-filter-row">
                    <strong>☷ Filter Sub-Pesanan:</strong>
                    <button type="button" class="pn-filter {{ $orderFilter === 'ALL' ? 'active' : '' }}" wire:click="setOrderFilter('ALL')">Semua Pesanan</button>
                    <button type="button" class="pn-filter {{ $orderFilter === 'ACTIVE' ? 'active' : '' }}" wire:click="setOrderFilter('ACTIVE')">● Berjalan</button>
                    <button type="button" class="pn-filter {{ $orderFilter === 'COMPLETED' ? 'active' : '' }}" wire:click="setOrderFilter('COMPLETED')">● Selesai</button>
                    <button type="button" class="pn-filter revision {{ $orderFilter === 'REVISION' ? 'active' : '' }}" wire:click="setOrderFilter('REVISION')">● Revisi Tindakan</button>
                </div>
            @endif
        </section>

        <div class="pn-layout">
            <main class="pn-feed">
                @forelse($groups as $groupName => $items)
                    <section class="pn-group">
                        <div class="pn-group-head">
                            <div class="pn-group-title"><span class="group-dot" style="background:{{ $groupName === 'Hari Ini' ? '#087e75' : ($groupName === 'Kemarin' ? '#bcc5d1' : '#49627f') }}"></span>{{ $groupName }} <span class="pn-group-count">{{ $items->count() }} Notifikasi</span></div>
                            <span class="pn-group-date">{{ $groupName === 'Hari Ini' ? now()->locale('id')->translatedFormat('d F Y') : ($groupName === 'Kemarin' ? now()->subDay()->locale('id')->translatedFormat('d F Y') : 'Pembaruan sebelumnya') }}</span>
                        </div>
                        @foreach($items as $item)
                            <article class="pn-card {{ !$item['is_read'] ? 'unread' : '' }}" wire:key="notification-{{ md5($item['key']) }}">
                                <div class="pn-icon {{ $item['tone'] }}"><x-polar-icon :name="$item['icon']" size="18"/></div>
                                <div class="pn-card-content">
                                    <div class="pn-meta">
                                        <div class="pn-tags">
                                            <span class="pn-tag {{ $item['tone'] }}">{{ $item['tag'] }}</span>
                                            @if($item['category'] === 'ORDER' && $item['order_status'])<span class="pn-extra">{{ $item['order_status'] === 'REVISION' ? 'Perlu Tindakan' : 'Status Pesanan' }}</span>@endif
                                        </div>
                                        <span class="pn-time">◷ {{ $item['created_at']->format('H:i') }} WIB @if(!$item['is_read'])<i class="unread-dot"></i>@endif</span>
                                    </div>
                                    <h3>{{ $item['title'] }}</h3>
                                    <p>{{ $item['message'] }}</p>
                                    <div class="pn-card-actions">
                                        <button type="button" class="pn-btn {{ $item['category'] === 'MESSAGE' ? 'pn-btn-teal' : 'pn-btn-primary' }}" wire:click="openNotification('{{ $item['key'] }}')">{{ $item['action_label'] }}</button>
                                        @if($item['category'] === 'ORDER' && $item['order_status'] === 'REVISION')
                                            <a class="pn-text-link" href="{{ route('student.messages') }}" wire:navigate>Hubungi Klien</a>
                                        @endif
                                        @if(!$item['is_read'])
                                            <button type="button" class="pn-text-link" wire:click="markRead('{{ $item['key'] }}')">Tandai dibaca</button>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </section>
                @empty
                    <div class="pn-empty"><strong>Tidak ada notifikasi pada kategori ini</strong><span>Pembaruan baru akan muncul di sini ketika ada aktivitas pada akun POLAR kamu.</span></div>
                @endforelse
            </main>

            <aside class="pn-aside">
                <section class="pn-side-card">
                    <div class="pn-side-title"><h2><x-polar-icon name="chart-column" size="15"/> Ringkasan Aktivitas</h2><small>TRPL</small></div>
                    <div class="pn-summary-item"><div class="pn-summary-info"><span class="pn-summary-icon"><x-polar-icon name="briefcase-business" size="15"/></span><div><strong>Lamaran Aktif</strong><span>Review Mitra &amp; Kampus</span></div></div><b>{{ $summary['applications'] }}</b></div>
                    <div class="pn-summary-item"><div class="pn-summary-info"><span class="pn-summary-icon"><x-polar-icon name="folder-kanban" size="15"/></span><div><strong>Proyek Berjalan</strong><span>Pesanan jasa aktif</span></div></div><b>{{ $summary['projects'] }}</b></div>
                    <div class="pn-summary-item red"><div class="pn-summary-info"><span class="pn-summary-icon"><x-polar-icon name="alert-circle" size="15"/></span><div><strong>Revisi Tindakan</strong><span>Butuh tindak lanjut</span></div></div><b>{{ $summary['revisions'] }}</b></div>
                    <div class="pn-updated"><strong>Terakhir diperbarui</strong><span>Otomatis setiap 30 detik</span></div>
                    <div class="pn-updated"><strong>Belum dibaca</strong><span>{{ $unreadCount }} notifikasi</span></div>
                </section>

                <section class="pn-side-card">
                    <div class="pn-side-title"><h2><x-polar-icon name="bell-ring" size="15"/> Preferensi Saluran</h2><button type="button" class="pn-toggle" wire:click="togglePreferences">{{ $showPreferences ? 'Tutup' : 'Kelola' }}</button></div>
                    <div class="pn-preference"><span class="pn-preference-icon"><x-polar-icon name="monitor-smartphone" size="15"/></span><div class="pn-preference-copy"><strong>Web &amp; App Push</strong><small>Notifikasi di dalam portal</small></div><span class="pn-state {{ $preferences['WEB_APP'] ? '' : 'off' }}">{{ $preferences['WEB_APP'] ? 'Aktif' : 'Nonaktif' }}</span></div>
                    <div class="pn-preference"><span class="pn-preference-icon"><x-polar-icon name="message-square" size="15"/></span><div class="pn-preference-copy"><strong>WhatsApp Sync</strong><small>{{ $studentPhone ?: 'Nomor belum tercatat' }}</small></div><span class="pn-state {{ $preferences['WHATSAPP'] ? '' : 'off' }}">{{ $preferences['WHATSAPP'] ? 'Diatur' : 'Nonaktif' }}</span></div>
                    <div class="pn-preference"><span class="pn-preference-icon"><x-polar-icon name="mail" size="15"/></span><div class="pn-preference-copy"><strong>Email Kampus</strong><small>{{ $studentEmail ?: 'Email belum tercatat' }}</small></div><span class="pn-state {{ $preferences['EMAIL'] ? '' : 'off' }}">{{ $preferences['EMAIL'] ? 'Diatur' : 'Nonaktif' }}</span></div>

                    @if($showPreferences)
                        <div class="pn-settings-panel">
                            <div class="pn-preference-copy"><strong>Pengaturan pengiriman</strong><small>Atur saluran notifikasi yang ingin kamu gunakan.</small></div>
                            <div class="pn-preference"><div class="pn-preference-copy"><strong>Web &amp; App Push</strong><small>Notifikasi di dalam portal POLAR.</small></div><button type="button" class="pn-toggle" wire:click="updatePreference('WEB_APP', {{ $preferences['WEB_APP'] ? 'false' : 'true' }})">{{ $preferences['WEB_APP'] ? 'Matikan' : 'Aktifkan' }}</button></div>
                            <div class="pn-preference"><div class="pn-preference-copy"><strong>WhatsApp Sync</strong><small>Simpan pilihan untuk integrasi WhatsApp.</small></div><button type="button" class="pn-toggle" wire:click="updatePreference('WHATSAPP', {{ $preferences['WHATSAPP'] ? 'false' : 'true' }})">{{ $preferences['WHATSAPP'] ? 'Matikan' : 'Aktifkan' }}</button></div>
                            <div class="pn-preference"><div class="pn-preference-copy"><strong>Email Kampus</strong><small>Simpan pilihan notifikasi email.</small></div><button type="button" class="pn-toggle" wire:click="updatePreference('EMAIL', {{ $preferences['EMAIL'] ? 'false' : 'true' }})">{{ $preferences['EMAIL'] ? 'Matikan' : 'Aktifkan' }}</button></div>
                            <p>WhatsApp dan email menyimpan preferensi terlebih dahulu. Pengiriman keluar memerlukan konfigurasi provider dan SMTP.</p>
                            @if($preferenceMessage)<div class="pn-flash">{{ $preferenceMessage }}</div>@endif
                        </div>
                    @endif
                </section>
            </aside>
        </div>
    </div>
</div>
