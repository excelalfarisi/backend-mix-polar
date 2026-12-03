@php
    $selectedService = $selectedServiceId && $tablesReady
        ? \Illuminate\Support\Facades\DB::table('student_freelance_services')->where('id_service', $selectedServiceId)->first(['id_service', 'title'])
        : null;
@endphp
<div class="fm-page">
    <style>
        .fm-delivery-summary{margin-top:10px;padding:12px;border:1px solid #dbe6f3;border-radius:12px;background:#f8fbff;max-width:100%;overflow-wrap:anywhere;word-break:break-word}
        .fm-delivery-summary p{margin:6px 0;white-space:pre-wrap;overflow-wrap:anywhere;word-break:break-word}
        .fm-delivery-summary a{display:inline-block;max-width:100%;overflow-wrap:anywhere}
        .fm-revision-note{border-color:#fed7aa;background:#fffaf2}
        .fm-order-main,.fm-order-side{min-width:0;max-width:100%}
        .fm-order-side{display:flex;flex-direction:column;gap:8px;overflow-wrap:anywhere}
        .fm-order-side button{max-width:100%;white-space:normal}
        .fm-brief{overflow-wrap:anywhere;word-break:break-word;white-space:pre-wrap}.fm-profile-link{display:block;margin-top:7px;color:#087f84;font-size:12px;font-weight:700;text-decoration:none}.fm-profile-link:hover{text-decoration:underline}
        .fm-order-card.fm-order-highlight{border-color:#0d9488;box-shadow:0 0 0 3px rgba(13,148,136,.12)}
        .fm-negotiation-chat{margin-top:16px;border:1px solid #dce6f2;border-radius:14px;background:#fbfdff;padding:14px;min-width:0}
        .fm-negotiation-chat-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px}.fm-negotiation-chat-head strong{color:#102b45;font-size:14px}.fm-negotiation-chat-head small{color:#73849b;font-size:11px}
        .fm-negotiation-chat-history{display:flex;flex-direction:column;gap:9px;max-height:260px;overflow:auto;padding:2px 3px 10px}
        .fm-chat-message{max-width:84%;align-self:flex-start;background:#eef3fa;border:1px solid #e1e9f3;border-radius:12px;padding:9px 11px;overflow-wrap:anywhere}.fm-chat-message.mine{align-self:flex-end;background:#e6f7f4;border-color:#c6eee7}.fm-chat-message strong{display:block;font-size:11px;color:#102b45;margin-bottom:3px}.fm-chat-message p{margin:0;color:#34465d;font-size:12px;white-space:pre-wrap;line-height:1.55}.fm-chat-message time{display:block;text-align:right;color:#8190a5;font-size:10px;margin-top:5px}.fm-chat-empty{padding:13px;text-align:center;color:#718198;background:#f3f7fc;border-radius:10px;font-size:12px}
        .fm-negotiation-chat-form{display:flex;gap:9px;align-items:flex-end;border-top:1px solid #e4ebf4;padding-top:10px}.fm-negotiation-chat-form textarea{flex:1;min-width:0;min-height:42px;max-height:110px;resize:vertical;border:1px solid #d7e2ef;border-radius:10px;padding:10px 12px;font:inherit;font-size:12px;background:#fff}.fm-negotiation-chat-form button{white-space:nowrap}.fm-negotiation-chat-error{display:block;color:#b42318;font-size:11px;margin-top:5px}
        .fm-final-agreement{margin-top:12px;padding:13px;border:1px solid #b8e6dc;border-radius:13px;background:#f0fbf8}.fm-final-agreement h4{margin:0 0 8px;color:#075e58;font-size:13px}.fm-final-agreement p{margin:4px 0;color:#40566c;font-size:12px}.fm-final-agreement details{margin-top:8px}.fm-final-agreement summary{cursor:pointer;color:#087f84;font-size:12px;font-weight:700}
    </style>
    <div class="fm-heading">
        <div>
            <span class="fm-eyebrow">POLAR • FREELANCE MAHASISWA</span>
            <h1>Freelance Mahasiswa</h1>
            <p>Temukan talenta mahasiswa, negosiasikan kebutuhan proyek, lalu selesaikan pembayaran melalui Midtrans.</p>
        </div>
        @if($buyer['type'] === 'STUDENT')
            <button type="button" class="fm-primary" wire:click="openServiceForm">＋ Terbitkan Jasa</button>
        @endif
    </div>

    @if($notice !== '')
        <div class="fm-alert {{ $noticeType === 'error' ? 'fm-alert-error' : '' }}" role="status">{{ $notice }}</div>
    @endif

    @if(!$tablesReady)
        <div class="fm-empty fm-empty-warning">
            <strong>Marketplace belum diaktifkan pada database.</strong>
            <span>Jalankan <code>php artisan migrate</code> setelah memasang paket fitur ini.</span>
        </div>
    @else
        <div class="fm-tabs" role="tablist" aria-label="Menu marketplace freelance">
            <button type="button" class="{{ $activeTab === 'browse' ? 'active' : '' }}" wire:click="setTab('browse')">Jelajahi Jasa</button>
            @if($buyer['type'] === 'STUDENT')
                <button type="button" class="{{ $activeTab === 'services' ? 'active' : '' }}" wire:click="setTab('services')">Jasa Saya <span>{{ count($myServices) }}</span></button>
                <button type="button" class="{{ $activeTab === 'company-offers' ? 'active' : '' }}" wire:click="setTab('company-offers')">Proyek Perusahaan <span>{{ count($companyFreelanceOffers) }}</span></button>
            @endif
            <button type="button" class="{{ $activeTab === 'orders' ? 'active' : '' }}" wire:click="setTab('orders')">Pesanan <span>{{ count($orders) }}</span></button>
        </div>

        @if($activeTab === 'browse')
            <section class="fm-toolbar">
                <label class="fm-search"><span>⌕</span><input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari jasa, kategori, atau nama mahasiswa..."></label>
                <select wire:model.live="category" aria-label="Filter kategori">
                    <option value="all">Semua kategori</option>
                    @foreach($categories as $item)<option value="{{ $item }}">{{ $item }}</option>@endforeach
                </select>
            </section>

            <section class="fm-service-grid">
                @forelse($services as $service)
                    <article class="fm-service-card" wire:key="marketplace-service-{{ $service['id_service'] }}">
                        <div class="fm-service-top">
                            <span class="fm-category">{{ $service['category'] }}</span>
                            @if($service['is_owner'])<span class="fm-own-tag">Jasa kamu</span>@endif
                        </div>
                        <div class="fm-seller">
                            @php
                                $serviceDisplayName = trim((string) ($service['student_name'] ?: $service['full_name'] ?: 'Mahasiswa POLAR'));
                                $serviceInitialParts = preg_split('/\s+/', $serviceDisplayName) ?: [];
                                $serviceInitials = collect($serviceInitialParts)
                                    ->filter()
                                    ->take(2)
                                    ->map(function ($part) {
                                        return mb_strtoupper(mb_substr($part, 0, 1));
                                    })
                                    ->implode('');
                                $servicePhotoUrl = $service['profile_photo_url'] ?? null;
                                $serviceAvatarKey = 'marketplace-student-avatar-' . (string) ($service['id_student'] ?? 'unknown') . '-' . md5((string) $servicePhotoUrl);
                            @endphp
                            <a href="{{ route('freelancer.public', ['student' => $service['id_student']]) }}" class="fm-avatar-profile-link" wire:key="{{ $serviceAvatarKey }}" aria-label="Lihat profil {{ $serviceDisplayName }}">
                                <span class="fm-avatar">
                                    @if(!empty($servicePhotoUrl))
                                        <img src="{{ $servicePhotoUrl }}" alt="" loading="lazy" decoding="async" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                        <span class="fm-avatar-initials" hidden>{{ $serviceInitials }}</span>
                                    @else
                                        <span class="fm-avatar-initials">{{ $serviceInitials }}</span>
                                    @endif
                                </span>
                            </a>
                            <div><strong><a class="fm-seller-profile-name" href="{{ route('freelancer.public', ['student' => $service['id_student']]) }}">{{ $serviceDisplayName }}</a></strong><small>Skor {{ number_format((float) $service['reputation_score'], 0) }} · {{ $service['completed_jobs'] }} selesai · {{ $service['active_jobs'] }} dikerjakan · {{ $service['average_rating'] > 0 ? number_format((float) $service['average_rating'], 1).' ★ ('.$service['review_count'].' ulasan)' : 'Belum ada rating' }}</small></div>
                        </div>
                        <h2>{{ $service['title'] }}</h2>
                        <p class="fm-description" title="{{ $service['description'] }}">{{ \Illuminate\Support\Str::limit($service['description'], 180) }}</p>
                        <div class="fm-service-meta"><span>▣ {{ $service['completed_jobs'] }} proyek selesai</span><span>◷ {{ $service['active_jobs'] }} sedang dikerjakan</span><span>▧ {{ $service['portfolio_count'] }} portofolio</span></div>
                        <div class="fm-service-foot">
                            <div class="fm-service-offer-info">
                                <div class="fm-negotiation-open"><strong>Negosiasi Terbuka</strong><small>Harga dan ruang lingkup disepakati bersama.</small></div>
                                <a class="fm-profile-link" href="{{ route('freelancer.public', ['student' => $service['id_student']]) }}">Lihat profil &amp; portofolio ↗</a>
                            </div>
                            @if($service['is_owner'])
                                <button type="button" class="fm-secondary" wire:click="setTab('services')">Kelola jasa</button>
                            @else
                                <button type="button" class="fm-primary" wire:click="openOrder({{ $service['id_service'] }})">Pesan Jasa</button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="fm-empty"><strong>Belum ada jasa yang cocok.</strong><span>@if($buyer['type'] === 'STUDENT')Terbitkan jasa pertamamu atau ubah kata kunci pencarian.@elseMahasiswa belum menerbitkan jasa yang tersedia. Coba kembali nanti.@endif</span></div>
                @endforelse
            </section>
        @elseif($activeTab === 'services' && $buyer['type'] === 'STUDENT')
            <div class="fm-section-head">
                <div><h2>Jasa yang kamu terbitkan</h2><p>Atur layanan yang dapat dipesan mahasiswa lain maupun perusahaan.</p></div>
                <button type="button" class="fm-primary" wire:click="openServiceForm">＋ Tambah Jasa</button>
            </div>
            <section class="fm-service-grid">
                @forelse($myServices as $service)
                    <article class="fm-service-card" wire:key="my-service-{{ $service['id_service'] }}">
                        <div class="fm-service-top"><span class="fm-category">{{ $service['category'] }}</span><span class="fm-status {{ $service['status'] === 'ACTIVE' ? 'is-active' : '' }}">{{ $service['status'] === 'ACTIVE' ? 'Tayang' : 'Disembunyikan' }}</span></div>
                        <h2>{{ $service['title'] }}</h2>
                        <p class="fm-description" title="{{ $service['description'] }}">{{ \Illuminate\Support\Str::limit($service['description'], 180) }}</p>
                        <div class="fm-service-meta"><span>Negosiasi langsung</span><span>Revisi sesuai ruang lingkup</span></div>
                        <div class="fm-seller-stats" style="display:flex;gap:10px;flex-wrap:wrap;color:#64748b;font-size:11px;margin-top:8px"><span>Skor {{ number_format((float)$service['reputation_score'],0) }}/100</span><span>{{ $service['completed_jobs'] }} selesai</span><span>{{ $service['active_jobs'] }} dikerjakan</span><span>{{ $service['average_rating'] > 0 ? number_format((float)$service['average_rating'],1).' ★' : 'Belum ada rating' }} ({{ $service['review_count'] }} ulasan)</span><span>{{ $service['portfolio_count'] }} portofolio</span></div>
                        <div class="fm-service-foot">
                            <div class="fm-service-offer-info">
                                <div class="fm-negotiation-open"><strong>Negosiasi Terbuka</strong><small>Nilai proyek ditentukan bersama sebelum pengerjaan.</small></div>
                                <a class="fm-profile-link" href="{{ route('freelancer.public', ['student' => $buyer['id']]) }}">Lihat profil publik &amp; portofolio ↗</a>
                            </div>
                            <div class="fm-inline-actions">
                                <button type="button" class="fm-secondary" wire:click="editService({{ $service['id_service'] }})">Edit</button>
                                @if($service['status'] === 'ACTIVE')<button type="button" class="fm-danger" wire:click="deactivateService({{ $service['id_service'] }})" wire:confirm="Sembunyikan jasa ini dari katalog?">Nonaktifkan</button>@endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="fm-empty"><strong>Kamu belum menerbitkan jasa.</strong><span>Tambahkan layanan sesuai keahlianmu agar dapat dipesan di POLAR.</span><button type="button" class="fm-primary" wire:click="openServiceForm">Terbitkan Jasa Pertama</button></div>
                @endforelse
            </section>
        @elseif($activeTab === 'company-offers' && $buyer['type'] === 'STUDENT')
            <div class="fm-section-head">
                <div><h2>Penawaran proyek dari perusahaan</h2><p>Penawaran freelance langsung dari perusahaan yang ditujukan ke akun mahasiswa ini.</p></div>
            </div>
            <div class="fm-order-list">
                @forelse($companyFreelanceOffers as $offer)
                    <article class="fm-order-card" wire:key="company-freelance-offer-{{ $offer['id'] }}">
                        <div class="fm-order-main">
                            <div class="fm-service-top"><span class="fm-category">{{ $offer['type'] }}</span><span class="fm-status {{ $offer['status'] === 'SENT' ? '' : 'is-active' }}">{{ str_replace('_', ' ', $offer['status']) }}</span></div>
                            <h3>{{ $offer['title'] }}</h3>
                            <p><strong>{{ $offer['company'] }}</strong> · {{ $offer['code'] }}</p>
                            <p class="fm-brief">{{ \Illuminate\Support\Str::limit($offer['summary'], 350) }}</p>
                            <div class="fm-delivery-summary"><strong>Ruang lingkup</strong><p>{{ \Illuminate\Support\Str::limit($offer['scope'], 700) }}</p>
                                @if(count($offer['deliverables']))<strong>Hasil yang diminta</strong><ul>@foreach($offer['deliverables'] as $item)<li>{{ $item }}</li>@endforeach</ul>@endif
                                @if(count($offer['stack']))<strong>Teknologi</strong><p>{{ implode(', ', $offer['stack']) }}</p>@endif
                            </div>
                        </div>
                        <aside class="fm-order-side">
                            <small>Anggaran proyek</small><strong>Rp {{ number_format($offer['budget'], 0, ',', '.') }}</strong>
                            <small>Target mulai: {{ $offer['start_date'] ?: 'Belum ditentukan' }}</small>
                            <small>Target selesai: {{ $offer['end_date'] ?: 'Belum ditentukan' }}</small>
                            @if($offer['status'] === 'SENT')
                                <button type="button" class="fm-primary" wire:click="acceptCompanyFreelanceOffer({{ $offer['id'] }})" wire:confirm="Setujui penawaran kontrak proyek ini?">Terima Penawaran</button>
                                <button type="button" class="fm-secondary" wire:click="rejectCompanyFreelanceOffer({{ $offer['id'] }})" wire:confirm="Tolak penawaran proyek ini?">Tolak</button>
                            @endif
                        </aside>
                    </article>
                @empty
                    <div class="fm-empty"><strong>Belum ada penawaran proyek dari perusahaan.</strong><span>Penawaran proyek freelance yang dikirim perusahaan ke akunmu akan tampil di sini.</span></div>
                @endforelse
            </div>
            <p class="fm-demo-note">Catatan: penawaran kontrak langsung perusahaan menggunakan mekanisme persetujuan kontrak yang sudah ada. Alur negosiasi bersama dan pembayaran Midtrans pada marketplace jasa berlaku untuk pesanan jasa yang dibuat dari tab Jelajahi Jasa.</p>
        @elseif($activeTab === 'orders')
            <div class="fm-section-head"><div><h2>Negosiasi &amp; Pesanan</h2><p>Sepakati harga, ruang lingkup, deliverables, dan tenggat terlebih dahulu. Pembayaran hanya tersedia setelah mahasiswa menerima kesepakatan bersama.</p></div></div>
            <section class="fm-order-list" wire:poll.15s>
                @forelse($orders as $order)
                    <article id="freelance-order-{{ $order['id_marketplace_order'] }}" class="fm-order-card {{ !empty($order['highlighted']) ? 'fm-order-highlight' : '' }}" wire:key="market-order-{{ $order['id_marketplace_order'] }}" @if(!empty($order['highlighted'])) x-data="{}" x-init="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'center' }))" @endif>
                        <div class="fm-order-main">
                            <div class="fm-order-top">
                                <span class="fm-order-code">{{ $order['order_code'] }}</span>
                                <span class="fm-status {{ in_array($order['status'], ['AGREEMENT_LOCKED','WAITING_PAYMENT','IN_PROGRESS','SUBMITTED_FOR_REVIEW','REVISION_REQUESTED','UNDER_REVIEW','COMPLETED'], true) ? 'is-active' : '' }}">{{ str_replace('_', ' ', $order['status']) }}</span>
                            </div>
                            <h3>{{ $order['service_title'] }}</h3>
                            <p>{{ $order['is_buyer'] ? 'Penyedia jasa: ' : 'Pemesan: ' }}<strong>{{ $order['counterparty_name'] }}</strong></p>
                            <p class="fm-brief">{{ \Illuminate\Support\Str::limit($order['brief'], 240) }}</p>
                            @if(!empty($order['payment_status']))
                                <p class="fm-payment-status">Status pembayaran: <strong>{{ str_replace('_', ' ', $order['payment_status']) }}</strong></p>
                            @endif
                            @if(!empty($order['latest_delivery_note']))
                                <div class="fm-delivery-summary">
                                    <strong>Hasil pekerjaan · Versi {{ $order['latest_delivery_version'] ?? 1 }}</strong>
                                    <p>{{ \Illuminate\Support\Str::limit($order['latest_delivery_note'], 280) }}</p>
                                    @if(!empty($order['latest_delivery_url']))
                                        <a href="{{ $order['latest_delivery_url'] }}" target="_blank" rel="noopener noreferrer">Buka tautan hasil ↗</a>
                                    @endif
                                    @if(!empty($order['latest_delivery_id']) && !empty($order['latest_delivery_file_name']))
                                        <a href="{{ route('freelance-marketplace.deliveries.download', ['delivery' => $order['latest_delivery_id'], 'as' => $buyer['type']]) }}">Unduh {{ $order['latest_delivery_file_name'] }} ↓</a>
                                    @endif
                                </div>
                            @endif
                            @if($order['status'] === 'REVISION_REQUESTED' && $order['is_seller'] && !empty($order['revision_message']))
                                <div class="fm-delivery-summary fm-revision-note"><strong>Catatan revisi pemesan</strong><p>{{ $order['revision_message'] }}</p></div>
                            @endif
                            <div class="fm-service-meta">
                                <span>Tenggat usulan: {{ \Illuminate\Support\Carbon::parse($order['deadline'])->format('d M Y') }}</span>
                                <span>{{ $order['is_buyer'] ? 'Kamu sebagai pemesan' : 'Kamu sebagai penyedia jasa' }}</span>
                                <span>Revisi tanpa batas selama sesuai ruang lingkup</span>
                            </div>
                            @if(in_array($order['status'], ['NEGOTIATING', 'AGREEMENT_LOCKED'], true))
                                <section class="fm-negotiation-chat" aria-label="Chat negosiasi proyek">
                                    <div class="fm-negotiation-chat-head">
                                        <div class="fm-negotiation-chat-partner">
                                            @if(!empty($order['counterparty_profile_url']))
                                                <a href="{{ $order['counterparty_profile_url'] }}" class="fm-chat-avatar-link" aria-label="Lihat profil {{ $order['counterparty_name'] }}">
                                                    <span class="fm-chat-avatar">
                                                        @if(!empty($order['counterparty_profile_photo_url']))<img src="{{ $order['counterparty_profile_photo_url'] }}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $order['counterparty_initials'] ?? 'PL' }}</span>@else{{ $order['counterparty_initials'] ?? 'PL' }}@endif
                                                    </span>
                                                </a>
                                            @else
                                                <span class="fm-chat-avatar">{{ $order['counterparty_initials'] ?? 'PL' }}</span>
                                            @endif
                                            <strong>Chat Negosiasi dengan @if(!empty($order['counterparty_profile_url']))<a href="{{ $order['counterparty_profile_url'] }}">{{ $order['counterparty_name'] }}</a>@else{{ $order['counterparty_name'] }}@endif</strong>
                                        </div>
                                        <small>{{ count($order['chat_messages'] ?? []) }} pesan tersimpan</small>
                                    </div>
                                    <div class="fm-negotiation-chat-history" wire:poll.10s>
                                        @forelse($order['chat_messages'] ?? [] as $chatMessage)
                                            <div class="fm-chat-message {{ $chatMessage['is_mine'] ? 'mine' : '' }}" wire:key="freelance-chat-{{ $order['id_marketplace_order'] }}-{{ $chatMessage['id'] }}">
                                                @if(!empty($chatMessage['profile_url']))
                                                    <a class="fm-chat-avatar-link" href="{{ $chatMessage['profile_url'] }}" aria-label="Lihat profil {{ $chatMessage['sender_name'] }}">
                                                        <span class="fm-chat-avatar">
                                                            @if(!empty($chatMessage['profile_photo_url']))
                                                                <img src="{{ $chatMessage['profile_photo_url'] }}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $chatMessage['initials'] ?? 'PL' }}</span>
                                                            @else
                                                                {{ $chatMessage['initials'] ?? 'PL' }}
                                                            @endif
                                                        </span>
                                                    </a>
                                                @else
                                                    <span class="fm-chat-avatar">{{ $chatMessage['initials'] ?? 'PL' }}</span>
                                                @endif
                                                <div class="fm-chat-message-content">
                                                    <strong>@if(!empty($chatMessage['profile_url']))<a href="{{ $chatMessage['profile_url'] }}">{{ $chatMessage['is_mine'] ? 'Kamu' : $chatMessage['sender_name'] }}</a>@else{{ $chatMessage['is_mine'] ? 'Kamu' : $chatMessage['sender_name'] }}@endif</strong>
                                                    <p>{{ $chatMessage['message'] }}</p>
                                                    @if(!empty($chatMessage['attachment_url']))<a href="{{ $chatMessage['attachment_url'] }}" target="_blank" rel="noopener noreferrer">Buka lampiran ↗</a>@endif
                                                    <time>{{ \Illuminate\Support\Carbon::parse($chatMessage['sent_at'])->format('d M Y, H:i') }}</time>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="fm-chat-empty">Belum ada pesan. Mulai diskusi dengan menulis pesan di bawah.</div>
                                        @endforelse
                                    </div>
                                    <form class="fm-negotiation-chat-form" wire:submit="sendNegotiationMessage({{ $order['id_marketplace_order'] }})">
                                        <textarea rows="2" wire:model="chatDrafts.{{ $order['id_marketplace_order'] }}" placeholder="Tulis pesan, pertanyaan, atau usulan perubahan proyek..." maxlength="5000"></textarea>
                                        <button type="submit" class="fm-primary" wire:loading.attr="disabled" wire:target="sendNegotiationMessage({{ $order['id_marketplace_order'] }})">Kirim</button>
                                    </form>
                                    @error('chatDrafts.'.$order['id_marketplace_order'])<small class="fm-negotiation-chat-error">{{ $message }}</small>@enderror
                                </section>
                            @endif
                            @if(!empty($order['agreement_snapshot']) && ($order['agreement_status'] ?? '') === 'LOCKED')
                                <section class="fm-final-agreement">
                                    <h4>Kesepakatan Akhir Terkunci · Versi {{ $order['agreement_snapshot']['offer_version'] ?? ($order['latest_offer_version'] ?? 1) }}</h4>
                                    <p><strong>Deskripsi proyek:</strong> {{ $order['agreement_snapshot']['project_description'] ?? $order['agreement_snapshot']['brief'] ?? $order['brief'] }}</p>
                                    <p><strong>Harga final:</strong> Rp {{ number_format((float) ($order['agreement_snapshot']['price'] ?? $order['amount']), 0, ',', '.') }}</p>
                                    <p><strong>Tenggat:</strong> {{ !empty($order['agreement_snapshot']['deadline']) ? \Illuminate\Support\Carbon::parse($order['agreement_snapshot']['deadline'])->format('d M Y') : 'Belum diatur' }}</p>
                                    <p><strong>Ruang lingkup:</strong> {{ $order['agreement_snapshot']['scope_of_work'] ?? '—' }}</p>
                                    <details>
                                        <summary>Lihat riwayat chat yang menjadi bagian kesepakatan ({{ count($order['agreement_snapshot']['chat_history'] ?? []) }} pesan)</summary>
                                        @forelse($order['agreement_snapshot']['chat_history'] ?? [] as $lockedMessage)
                                            <div class="fm-locked-chat-row">
                                                @if(!empty($lockedMessage['profile_url']))
                                                    <a href="{{ $lockedMessage['profile_url'] }}" class="fm-locked-chat-avatar" aria-label="Lihat profil {{ $lockedMessage['sender_name'] ?? 'Pengguna POLAR' }}">
                                                        @if(!empty($lockedMessage['profile_photo_url']))<img src="{{ $lockedMessage['profile_photo_url'] }}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $lockedMessage['initials'] ?? 'PL' }}</span>@else{{ $lockedMessage['initials'] ?? 'PL' }}@endif
                                                    </a>
                                                @else
                                                    <span class="fm-locked-chat-avatar">{{ $lockedMessage['initials'] ?? 'PL' }}</span>
                                                @endif
                                                <p><strong>@if(!empty($lockedMessage['profile_url']))<a href="{{ $lockedMessage['profile_url'] }}">{{ $lockedMessage['sender_name'] ?? 'Pengguna POLAR' }}</a>@else{{ $lockedMessage['sender_name'] ?? 'Pengguna POLAR' }}@endif:</strong> {{ $lockedMessage['message'] ?? '' }} <small>({{ !empty($lockedMessage['sent_at']) ? \Illuminate\Support\Carbon::parse($lockedMessage['sent_at'])->format('d M Y H:i') : '' }})</small></p>
                                            </div>
                                        @empty
                                            <p>Belum ada riwayat chat saat kesepakatan dikunci.</p>
                                        @endforelse
                                    </details>
                                </section>
                            @endif
                        </div>
                        <div class="fm-order-side">
                            <small>Total pesanan</small><strong>Rp {{ number_format((float) $order['amount'], 0, ',', '.') }}</strong>
                            @if(in_array($order['status'], ['NEGOTIATING', 'AGREEMENT_LOCKED'], true))
                                @php
                                    $agreementIsLockedByBoth = ($order['agreement_status'] ?? '') === 'LOCKED'
                                        && !empty($order['buyer_locked_at'])
                                        && !empty($order['seller_locked_at']);
                                    $myAgreementLock = $order['is_buyer'] ? ($order['buyer_locked_at'] ?? null) : ($order['seller_locked_at'] ?? null);
                                @endphp
                                <span class="fm-muted-note">Versi penawaran: {{ $order['latest_offer_version'] ?? 1 }} · {{ $agreementIsLockedByBoth ? 'Kesepakatan terkunci kedua pihak' : 'Menunggu kesepakatan kedua pihak' }}</span>
                                <button type="button" class="fm-secondary" wire:click="openNegotiationForm({{ $order['id_marketplace_order'] }})">Ajukan Perubahan / Negosiasi</button>
                                @if(!$agreementIsLockedByBoth && !$myAgreementLock)
                                    <button type="button" class="fm-primary" wire:click="lockAgreement({{ $order['id_marketplace_order'] }})" wire:confirm="Kunci kesepakatan akhir beserta ringkasan proyek dan riwayat chat saat ini? Kedua pihak harus mengunci versi yang sama.">Kunci Kesepakatan</button>
                                @elseif(!$agreementIsLockedByBoth)
                                    <span class="fm-muted-note">Penguncian kamu tersimpan. Menunggu pihak lainnya mengunci versi yang sama.</span>
                                @endif
                                @if($buyer['type'] === 'STUDENT' && $order['is_seller'])
                                    @if($order['status'] === 'AGREEMENT_LOCKED' && $agreementIsLockedByBoth)
                                        <button type="button" class="fm-primary" wire:click="acceptOrder({{ $order['id_marketplace_order'] }})" wire:confirm="Terima pengajuan berdasarkan kesepakatan yang sudah dikunci kedua pihak? Pembayaran baru dapat dilakukan setelah ini.">Terima Pengajuan Proyek</button>
                                    @else
                                        <span class="fm-muted-note">Tombol terima akan tersedia setelah mahasiswa dan pemesan sama-sama mengunci kesepakatan.</span>
                                    @endif
                                    <button type="button" class="fm-danger" wire:click="rejectOrder({{ $order['id_marketplace_order'] }})" wire:confirm="Tolak pengajuan proyek ini? Penolakan dapat dilakukan sebelum maupun sesudah kesepakatan dikunci, selama belum disetujui dan dibayar.">Tolak Pengajuan</button>
                                @elseif($order['status'] === 'AGREEMENT_LOCKED')
                                    <span class="fm-muted-note">Kesepakatan terkunci. Menunggu keputusan mahasiswa sebelum pembayaran dibuka.</span>
                                @endif
                            @elseif($buyer['type'] === 'STUDENT' && $order['is_seller'] && $order['status'] === 'REQUESTED')
                                <span class="fm-muted-note">Pengajuan versi lama belum memiliki kesepakatan terkunci. Mahasiswa dapat menolak pengajuan ini; tombol terima hanya tersedia pada pengajuan baru yang sudah dikunci kedua pihak.</span>
                                <button type="button" class="fm-danger" wire:click="rejectOrder({{ $order['id_marketplace_order'] }})" wire:confirm="Tolak pengajuan lama ini?">Tolak Pengajuan</button>
                            @elseif($order['is_buyer'] && $order['status'] === 'REQUESTED')
                                <span class="fm-muted-note">Menunggu mahasiswa meninjau pengajuan lama. Persetujuan baru tersedia setelah kesepakatan kedua pihak dikunci.</span>
                            @elseif($order['is_buyer'] && $order['status'] === 'WAITING_PAYMENT')
                                @php
                                    $checkoutRoute = match ($buyer['type']) {
                                        'STUDENT' => 'student.freelance.checkout',
                                        'COMPANY' => 'company.freelance.checkout',
                                        default => 'client.freelance.checkout',
                                    };
                                @endphp
                                <button type="button" class="fm-primary fm-pay-button" data-marketplace-checkout data-checkout-url="{{ route($checkoutRoute, ['order' => $order['id_marketplace_order']]) }}">Bayar Sekarang</button>
                                <button type="button" class="fm-secondary fm-refresh-button" wire:click="refreshOrderStatus({{ $order['id_marketplace_order'] }})" wire:loading.attr="disabled" wire:target="refreshOrderStatus({{ $order['id_marketplace_order'] }})">Periksa Status Pembayaran</button>
                            @elseif($order['is_seller'] && $buyer['type'] === 'STUDENT' && $order['status'] === 'WAITING_PAYMENT')
                                <span class="fm-muted-note">Mahasiswa sudah menerima permintaan. Menunggu pemesan membayar.</span>
                                <button type="button" class="fm-secondary fm-refresh-button" wire:click="refreshOrderStatus({{ $order['id_marketplace_order'] }})" wire:loading.attr="disabled" wire:target="refreshOrderStatus({{ $order['id_marketplace_order'] }})">Periksa Status Midtrans</button>
                            @elseif($order['is_seller'] && $buyer['type'] === 'STUDENT' && in_array($order['status'], ['IN_PROGRESS','REVISION_REQUESTED'], true))
                                <span class="fm-muted-note">{{ $order['status'] === 'REVISION_REQUESTED' ? 'Pemesan meminta perbaikan hasil.' : 'Pembayaran terverifikasi. Kerjakan pesanan lalu kirim hasil.' }}</span>
                                <button type="button" class="fm-primary" wire:click="openDeliveryForm({{ $order['id_marketplace_order'] }})">{{ $order['status'] === 'REVISION_REQUESTED' ? 'Kirim Hasil Revisi' : 'Kirim Hasil Pekerjaan' }}</button>
                                <button type="button" class="fm-danger" wire:click="openDisputeForm({{ $order['id_marketplace_order'] }})">Ajukan Pemeriksaan</button>
                            @elseif($order['is_buyer'] && $order['status'] === 'SUBMITTED_FOR_REVIEW')
                                <span class="fm-muted-note">Mahasiswa telah mengirim hasil. Periksa hasil sebelum menyetujui.</span>
                                <button type="button" class="fm-primary" wire:click="approveDelivery({{ $order['id_marketplace_order'] }})" wire:confirm="Setujui hasil ini dan tandai pesanan selesai?">Setujui &amp; Selesaikan</button>
                                <button type="button" class="fm-secondary" wire:click="openRevisionForm({{ $order['id_marketplace_order'] }})">Minta Revisi</button>
                                <button type="button" class="fm-danger" wire:click="openDisputeForm({{ $order['id_marketplace_order'] }})">Ajukan Pemeriksaan</button>
                            @elseif($order['is_seller'] && $buyer['type'] === 'STUDENT' && $order['status'] === 'SUBMITTED_FOR_REVIEW')
                                <span class="fm-muted-note">Hasil sudah dikirim. Menunggu pemesan memeriksa dan menyetujui.</span>
                                <button type="button" class="fm-danger" wire:click="openDisputeForm({{ $order['id_marketplace_order'] }})">Ajukan Pemeriksaan</button>
                            @elseif($order['is_buyer'] && $order['status'] === 'REVISION_REQUESTED')
                                <span class="fm-muted-note">Permintaan revisi sudah dikirim. Menunggu mahasiswa mengirim ulang hasil.</span>
                                <button type="button" class="fm-danger" wire:click="openDisputeForm({{ $order['id_marketplace_order'] }})">Ajukan Pemeriksaan</button>
                            @elseif($order['status'] === 'COMPLETED')
                                <span class="fm-muted-note">Pekerjaan disetujui pemesan.</span>
                                <small>Status pencairan</small><strong>{{ str_replace('_', ' ', $order['payout_status'] ?? 'MENUNGGU PEMROSESAN') }}</strong>
                                @if($order['is_buyer'] && empty($order['existing_review_id']))
                                    <button type="button" class="fm-primary" wire:click="openReviewForm({{ $order['id_marketplace_order'] }})">Beri Rating &amp; Ulasan</button>
                                @elseif(!empty($order['existing_review_id']))
                                    <span class="fm-muted-note">Ulasan transaksi sudah dikirim.</span>
                                @endif
                            @elseif($order['status'] === 'UNDER_REVIEW')
                                <span class="fm-muted-note">Pemeriksaan sengketa aktif. Dana berada pada status penahanan internal POLAR sampai admin mengambil keputusan.</span>
                                @if($order['latest_dispute_status'] === 'UNDER_REVIEW' && !empty($order['latest_dispute_id']) && !empty($order['can_appeal']))
                                    <textarea wire:model="disputeAppealNote" rows="3" placeholder="Jelaskan banding kamu minimal 30 karakter..."></textarea>
                                    <button type="button" class="fm-secondary" wire:click="submitDisputeAppeal({{ $order['latest_dispute_id'] }})">Ajukan Banding</button>
                                @elseif($order['latest_dispute_status'] === 'UNDER_REVIEW')
                                    <span class="fm-muted-note">Menunggu pemeriksaan admin atau tanggapan dari pihak lainnya.</span>
                                @endif
                            @elseif(in_array($order['status'], ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED'], true))
                                <button type="button" class="fm-danger" wire:click="openDisputeForm({{ $order['id_marketplace_order'] }})">Ajukan Pembatalan / Pemeriksaan</button>
                            @elseif($order['status'] === 'DECLINED')
                                <span class="fm-muted-note">Mahasiswa menolak pengajuan ini. Tidak ada tagihan pembayaran.</span>
                            @else
                                <span class="fm-muted-note">Status pesanan: {{ str_replace('_', ' ', $order['status']) }}</span>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="fm-empty"><strong>Belum ada pesanan marketplace.</strong><span>Pesanan jasa yang kamu buat atau terima akan tampil di sini.</span><button type="button" class="fm-secondary" wire:click="setTab('browse')">Jelajahi Jasa</button></div>
                @endforelse
            </section>
        @endif
    @endif

    @if($serviceFormOpen)
        <div class="fm-modal-backdrop">
            <section class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fm-service-title">
                <div class="fm-modal-head"><div><span class="fm-eyebrow">TOKO JASA MAHASISWA</span><h2 id="fm-service-title">{{ $editingServiceId ? 'Edit Jasa' : 'Terbitkan Jasa Baru' }}</h2></div><button type="button" class="fm-close" wire:click="$set('serviceFormOpen', false)">×</button></div>
                <form wire:submit="saveService" class="fm-form">
                    <label>Nama jasa<input type="text" wire:model="serviceTitle" placeholder="Contoh: Desain UI/UX aplikasi mobile">@error('serviceTitle')<small>{{ $message }}</small>@enderror</label>
                    <label>Kategori<select wire:model="serviceCategory"><option>Desain Grafis</option><option>UI/UX & Riset Desain</option><option>Website & Web App</option><option>Mobile App</option><option>Data & Analisis</option><option>Video & Fotografi</option><option>Penulisan & Penerjemahan</option><option>Digital Marketing</option><option>IT Support & Integrasi</option><option>Lainnya</option></select>@error('serviceCategory')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Deskripsi dan ruang lingkup<textarea rows="5" wire:model="serviceDescription" placeholder="Jelaskan pekerjaan, hasil yang diterima pemesan, dan batas layanan..."></textarea>@error('serviceDescription')<small>{{ $message }}</small>@enderror</label>
                    <div class="fm-payment-note fm-span-2 fm-service-pricing-note"><strong>Negosiasi Terbuka</strong><span>Jasa tidak memiliki harga tetap. Pemesan akan mengajukan penawaran, lalu nilai proyek, ruang lingkup, dan tenggat disepakati bersama melalui negosiasi.</span></div>
                    <div class="fm-form-actions fm-span-2"><button type="button" class="fm-secondary" wire:click="$set('serviceFormOpen', false)">Batal</button><button type="submit" class="fm-primary" wire:loading.attr="disabled" wire:target="saveService">Simpan &amp; Terbitkan</button></div>
                </form>
            </section>
        </div>
    @endif

    @if($orderFormOpen)
        <div class="fm-modal-backdrop">
            <section class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fm-order-title">
                <div class="fm-modal-head"><div><span class="fm-eyebrow">FORM PEMESANAN</span><h2 id="fm-order-title">Pesan Jasa Mahasiswa</h2></div><button type="button" class="fm-close" wire:click="closeOrderForm">×</button></div>
                @if($selectedService)
                    <div class="fm-selected-service"><strong>{{ $selectedService->title }}</strong><span class="fm-negotiation-pill">Negosiasi Terbuka</span></div>
                @endif
                <form wire:submit="placeOrder" class="fm-form">
                    <label class="fm-span-2">Brief / kebutuhan proyek<textarea rows="4" wire:model="orderBrief" placeholder="Jelaskan kebutuhan, referensi, konten, dan hasil yang kamu harapkan..."></textarea>@error('orderBrief')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Ruang lingkup awal<textarea rows="4" wire:model="orderScope" placeholder="Jelaskan fitur, pekerjaan, batasan, dan kriteria hasil yang diharapkan..."></textarea>@error('orderScope')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Deliverables / hasil yang diminta<textarea rows="3" wire:model="orderDeliverables" placeholder="Satu deliverable per baris, contoh: source code, desain Figma, dokumentasi..."></textarea>@error('orderDeliverables')<small>{{ $message }}</small>@enderror</label>
                    <label>Penawaran awal dari pemesan (Rp)<input type="number" min="10000" step="1" wire:model="orderOfferAmount" placeholder="Masukkan penawaran awal">@error('orderOfferAmount')<small>{{ $message }}</small>@enderror<small>Ini usulan awal dan masih dapat dinegosiasikan dengan mahasiswa.</small></label>
                    <label>Tenggat yang diajukan<input type="date" min="{{ now()->addDay()->toDateString() }}" wire:model="orderDeadline">@error('orderDeadline')<small>{{ $message }}</small>@enderror</label>
                    <div class="fm-payment-note fm-span-2">Pengajuan ini memulai negosiasi. Kedua pihak harus mengunci versi kesepakatan yang sama, lalu mahasiswa menerima proyek. Pembayaran Midtrans baru dibuka setelah langkah tersebut.</div>
                    <div class="fm-form-actions fm-span-2"><button type="button" class="fm-secondary" wire:click="closeOrderForm">Batal</button><button type="submit" class="fm-primary" wire:loading.attr="disabled" wire:target="placeOrder">Kirim Permintaan</button></div>
                </form>
            </section>
        </div>
    @endif

    @if($deliveryFormOpen)
        <div class="fm-modal-backdrop">
            <section class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fm-delivery-title">
                <div class="fm-modal-head"><div><span class="fm-eyebrow">PENGIRIMAN HASIL</span><h2 id="fm-delivery-title">Kirim Hasil Pekerjaan</h2></div><button type="button" class="fm-close" wire:click="$set('deliveryFormOpen', false)">×</button></div>
                <form wire:submit="submitDelivery" class="fm-form">
                    <label class="fm-span-2">Catatan hasil / ringkasan pekerjaan<textarea rows="6" wire:model="deliveryNote" placeholder="Jelaskan hasil yang sudah diselesaikan, file yang diserahkan, dan cara memeriksanya..."></textarea>@error('deliveryNote')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Tautan hasil (opsional)<input type="url" wire:model="deliveryUrl" placeholder="https://drive.google.com/...">@error('deliveryUrl')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Unggah file hasil (opsional)<input type="file" wire:model="deliveryFile" accept=".pdf,.zip,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.txt"><small>Maksimal 20 MB. Format: PDF, ZIP, Office, gambar, atau TXT.</small>@error('deliveryFile')<small>{{ $message }}</small>@enderror</label>
                    <div class="fm-payment-note fm-span-2">Setelah dikirim, status menjadi Menunggu Pemeriksaan Pemesan. Pembayaran belum dilepas sampai pemesan menyetujui hasil.</div>
                    <div class="fm-form-actions fm-span-2"><button type="button" class="fm-secondary" wire:click="$set('deliveryFormOpen', false)">Batal</button><button type="submit" class="fm-primary" wire:loading.attr="disabled" wire:target="submitDelivery">Kirim ke Pemesan</button></div>
                </form>
            </section>
        </div>
    @endif

    @if($revisionFormOpen)
        <div class="fm-modal-backdrop">
            <section class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fm-revision-title">
                <div class="fm-modal-head"><div><span class="fm-eyebrow">PERMINTAAN REVISI</span><h2 id="fm-revision-title">Jelaskan Revisi</h2></div><button type="button" class="fm-close" wire:click="$set('revisionFormOpen', false)">×</button></div>
                <form wire:submit="requestRevision" class="fm-form">
                    <label class="fm-span-2">Catatan untuk mahasiswa<textarea rows="5" wire:model="revisionMessage" placeholder="Tuliskan bagian yang perlu diperbaiki dan hasil yang diharapkan..."></textarea>@error('revisionMessage')<small>{{ $message }}</small>@enderror</label>
                    <div class="fm-form-actions fm-span-2"><button type="button" class="fm-secondary" wire:click="$set('revisionFormOpen', false)">Batal</button><button type="submit" class="fm-primary" wire:loading.attr="disabled" wire:target="requestRevision">Kirim Permintaan Revisi</button></div>
                </form>
            </section>
        </div>
    @endif

    @if($negotiationFormOpen)
        <div class="fm-modal-backdrop">
            <section class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fm-negotiation-title">
                <div class="fm-modal-head"><div><span class="fm-eyebrow">NEGOSIASI PROYEK</span><h2 id="fm-negotiation-title">Ajukan Penawaran / Perubahan</h2></div><button type="button" class="fm-close" wire:click="$set('negotiationFormOpen', false)">×</button></div>
                <form wire:submit="submitNegotiationOffer" class="fm-form">
                    <label>Harga yang diajukan (Rp)<input type="number" min="10000" step="1" wire:model="negotiationAmount">@error('negotiationAmount')<small>{{ $message }}</small>@enderror</label>
                    <label>Tenggat target<input type="date" min="{{ now()->addDay()->toDateString() }}" wire:model="negotiationDeadline">@error('negotiationDeadline')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Ruang lingkup pekerjaan<textarea rows="5" wire:model="negotiationScope"></textarea>@error('negotiationScope')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Deliverables (satu per baris)<textarea rows="3" wire:model="negotiationDeliverables"></textarea>@error('negotiationDeliverables')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Catatan penawaran (opsional)<textarea rows="2" wire:model="negotiationNote"></textarea>@error('negotiationNote')<small>{{ $message }}</small>@enderror</label>
                    <div class="fm-payment-note fm-span-2">Mengirim perubahan akan membuat versi penawaran baru. Penguncian kedua pihak pada versi sebelumnya otomatis tidak berlaku.</div>
                    <div class="fm-form-actions fm-span-2"><button type="button" class="fm-secondary" wire:click="$set('negotiationFormOpen', false)">Batal</button><button type="submit" class="fm-primary" wire:loading.attr="disabled" wire:target="submitNegotiationOffer">Kirim Penawaran Baru</button></div>
                </form>
            </section>
        </div>
    @endif

    @if($disputeFormOpen)
        <div class="fm-modal-backdrop">
            <section class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fm-dispute-title">
                <div class="fm-modal-head"><div><span class="fm-eyebrow">PEMERIKSAAN ADMIN</span><h2 id="fm-dispute-title">Ajukan Pembatalan / Sengketa</h2></div><button type="button" class="fm-close" wire:click="$set('disputeFormOpen', false)">×</button></div>
                <form wire:submit="submitDispute" class="fm-form">
                    <label class="fm-span-2">Alasan pengajuan<select wire:model="disputeReason"><option value="SCOPE_NOT_MATCHED">Hasil tidak sesuai ruang lingkup</option><option value="DEADLINE_MISSED">Tenggat pengerjaan terlewati</option><option value="CLIENT_CANCELLATION_ABUSE">Pembatalan pemesan tidak adil</option><option value="QUALITY_ISSUE">Kualitas hasil bermasalah</option><option value="OTHER">Alasan lainnya</option></select>@error('disputeReason')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Kronologi dan penjelasan<textarea rows="5" wire:model="disputeDetails" placeholder="Tuliskan kronologi, bagian kesepakatan yang tidak terpenuhi, dan hasil yang diminta..."></textarea>@error('disputeDetails')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Lampiran bukti (opsional)<input type="file" wire:model="disputeEvidenceFile" accept=".pdf,.png,.jpg,.jpeg,.webp,.zip,.txt"><small>Maksimal 10 MB.</small>@error('disputeEvidenceFile')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Tautan bukti (opsional)<input type="url" wire:model="disputeEvidenceUrl" placeholder="https://..."></label>
                    <div class="fm-payment-note fm-span-2">Status dana akan ditandai tertahan pada ledger internal POLAR untuk pemeriksaan maksimal 48 jam. Refund nyata tetap memerlukan proses refund Midtrans yang terverifikasi oleh admin.</div>
                    <div class="fm-form-actions fm-span-2"><button type="button" class="fm-secondary" wire:click="$set('disputeFormOpen', false)">Batal</button><button type="submit" class="fm-primary" wire:loading.attr="disabled" wire:target="submitDispute">Kirim Pengajuan</button></div>
                </form>
            </section>
        </div>
    @endif

    @if($reviewFormOpen)
        <div class="fm-modal-backdrop">
            <section class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fm-review-title">
                <div class="fm-modal-head"><div><span class="fm-eyebrow">ULASAN TERVERIFIKASI</span><h2 id="fm-review-title">Beri Rating Mahasiswa</h2></div><button type="button" class="fm-close" wire:click="$set('reviewFormOpen', false)">×</button></div>
                <form wire:submit="submitReview" class="fm-form">
                    <label>Rating<select wire:model="reviewRating"><option value="5">5 - Sangat memuaskan</option><option value="4">4 - Memuaskan</option><option value="3">3 - Cukup</option><option value="2">2 - Kurang</option><option value="1">1 - Tidak memuaskan</option></select>@error('reviewRating')<small>{{ $message }}</small>@enderror</label>
                    <label class="fm-span-2">Komentar (opsional)<textarea rows="4" wire:model="reviewComment" placeholder="Ceritakan pengalaman bekerja dengan mahasiswa..."></textarea>@error('reviewComment')<small>{{ $message }}</small>@enderror</label>
                    <div class="fm-payment-note fm-span-2">Ulasan hanya dapat diberikan satu kali untuk pesanan selesai dengan pembayaran terverifikasi.</div>
                    <div class="fm-form-actions fm-span-2"><button type="button" class="fm-secondary" wire:click="$set('reviewFormOpen', false)">Batal</button><button type="submit" class="fm-primary">Kirim Ulasan</button></div>
                </form>
            </section>
        </div>
    @endif
</div>
