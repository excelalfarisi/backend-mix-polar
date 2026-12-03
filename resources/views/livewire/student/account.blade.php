<div class="page-stack account-page">

<style>
.profile-settings-grid{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(275px,.9fr);gap:18px;align-items:start}
.profile-settings-main,.profile-settings-side{display:grid;gap:18px;min-width:0}
.profile-edit-card,.profile-portfolio-preview{padding:22px}
.profile-section-title{display:flex;align-items:center;gap:12px}
.profile-section-title h2{margin:0 0 4px;font-size:17px}
.profile-section-title p{margin:0;font-size:12px}
.profile-icon-box{width:38px;height:38px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;background:#102b45;color:#fff;font-size:20px;flex-shrink:0}
.profile-icon-teal{background:#d8fbf4;color:#007d71}
.profile-edit-form{margin-top:18px}
.profile-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 14px}
.profile-field{display:flex;flex-direction:column;gap:7px;font-size:12px;font-weight:650;color:#10253b;min-width:0}
.profile-field>span b{color:#d94848}
.profile-field input,.profile-field textarea{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#152b43;padding:11px 12px;font:400 13px/1.45 inherit;outline:none;min-height:42px}
.profile-field textarea{resize:vertical;min-height:104px}
.profile-field input:focus,.profile-field textarea:focus{border-color:#0b897f;box-shadow:0 0 0 3px rgba(13,148,136,.10)}
.profile-field input[readonly]{background:#eef3ff;color:#516174;border-color:#e1e8f4}
.profile-field small{font-size:10px;color:#738195;font-weight:400}
.profile-field-full{grid-column:1/-1}
.profile-field .field-status{color:#087e75}
.profile-error{font-size:11px;color:#c62828;font-style:normal;font-weight:500}
.profile-form-actions{display:flex;justify-content:space-between;gap:14px;align-items:center;border-top:1px solid #e8edf5;margin-top:22px;padding-top:18px}
.portfolio-preview-placeholder{background:#f2f6ff;border-radius:12px;padding:18px;margin-top:14px}
.portfolio-preview-placeholder p{font-size:12px;max-width:640px}
.profile-portfolio-list{display:grid;gap:10px;margin-top:14px}
.profile-portfolio-item{display:grid;grid-template-columns:112px minmax(0,1fr);gap:12px;align-items:center;padding:10px;border-radius:11px;background:#f4f7ff;border:1px solid #e7edf7}
.profile-portfolio-item img,.profile-portfolio-thumb-empty{width:112px;height:76px;object-fit:cover;border-radius:8px;background:#102b45}
.profile-portfolio-thumb-empty{display:grid;place-items:center;color:#c9f5ee;font-size:11px;font-weight:800;text-align:center;padding:6px;box-sizing:border-box}
.profile-portfolio-item strong{display:block;color:#102b45;font-size:12px;margin-bottom:4px}
.profile-portfolio-item small{display:block;color:#64748b;font-size:10px;line-height:1.5}
.profile-portfolio-item .pill{display:inline-flex;margin-top:5px}
@media(max-width:560px){.profile-portfolio-item{grid-template-columns:88px minmax(0,1fr)}.profile-portfolio-item img,.profile-portfolio-thumb-empty{width:88px;height:68px}}
.profile-settings-side .personal-card{padding:20px}
.profile-settings-side .profile-data{display:grid;gap:11px}
.profile-settings-side .profile-data>div{display:flex;justify-content:space-between;gap:12px}
.profile-settings-side .profile-data dt{font-size:11px;color:#64748b}
.profile-settings-side .profile-data dd{font-size:11px;font-weight:650;text-align:right;margin:0;color:#122a43;overflow-wrap:anywhere;max-width:62%}
@media(max-width:1100px){.profile-settings-grid{grid-template-columns:1fr}.profile-settings-side{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){.profile-form-grid{grid-template-columns:1fr}.profile-field-full{grid-column:auto}.profile-form-actions{align-items:stretch;flex-direction:column}.profile-form-actions .button-group{display:flex;flex-wrap:wrap}.profile-settings-side{grid-template-columns:1fr}}

.account-feature-toolbar{display:flex;justify-content:space-between;gap:14px;align-items:center;margin-bottom:16px;flex-wrap:wrap}
.account-feature-stats{display:flex;gap:8px;flex-wrap:wrap}
.account-feature-stat{background:#eef3ff;border-radius:9px;padding:9px 12px;font-size:11px;color:#334155}
.account-feature-stat strong{display:block;font-size:17px;color:#102b45}
.feature-form-card{padding:22px;margin-bottom:18px}
.feature-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
.feature-field{display:flex;flex-direction:column;gap:7px;font-size:12px;font-weight:650;color:#10253b;min-width:0}
.feature-field input,.feature-field select,.feature-field textarea{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#152b43;padding:11px 12px;font:inherit;font-weight:400;min-height:42px}
.feature-field textarea{min-height:110px;resize:vertical}
.feature-field small{font-size:10px;color:#738195;font-weight:400}
.feature-field-full{grid-column:1/-1}
.feature-field-error{color:#c62828;font-size:11px;font-style:normal;font-weight:500}
.feature-wizard-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:17px 0 20px}
.feature-wizard-step{background:#eef3ff;border-radius:8px;padding:10px;font-size:11px;color:#63738a;text-align:center}
.feature-wizard-step.active{background:#d8fbf4;color:#006e66;font-weight:750;box-shadow:inset 0 0 0 1px #0b897f}
.feature-upload-box{background:#f2f6ff;border:1px dashed #aabbd1;border-radius:12px;padding:18px;text-align:center}
.feature-upload-box input{max-width:100%;margin-top:8px}
.feature-card-list{display:grid;gap:13px}
.feature-record-card{padding:17px;border:1px solid #e5ebf4;border-radius:12px;background:#fff}
.feature-record-card h3{margin:7px 0 5px;font-size:15px;color:#10253b}
.feature-record-card p{font-size:12px;color:#64748b;margin:5px 0}
.feature-record-meta{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.feature-record-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.feature-info-box{background:#eef3ff;border-radius:10px;padding:13px;color:#334155;font-size:12px}
.feature-form-footer{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;border-top:1px solid #e8edf5;margin-top:18px;padding-top:16px}
.feature-empty-state{background:#f5f8ff;border-radius:12px;padding:28px;text-align:center;color:#64748b}
.feature-empty-state h3{color:#102b45;margin:0 0 7px}
.feature-ticket-code{font-weight:800;color:#102b45;letter-spacing:.3px}
.feature-status-open{background:#fff1d6;color:#985900}.feature-status-progress{background:#e1ebff;color:#2457a6}.feature-status-done{background:#d8fbf4;color:#007d71}
@media(max-width:760px){.feature-form-grid{grid-template-columns:1fr}.feature-field-full{grid-column:auto}.feature-wizard-steps{grid-template-columns:repeat(2,minmax(0,1fr))}.feature-form-footer{flex-direction:column}}
.wallet-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:14px 0;padding:5px;background:#eef3ff;border-radius:10px}
.wallet-tabs button{border:0;background:transparent;color:#53657b;border-radius:8px;padding:9px 11px;font-size:11px;font-weight:700;cursor:pointer}
.wallet-tabs button.active{background:#fff;color:#102b45;box-shadow:0 1px 4px rgba(16,43,69,.08)}
.payout-account-card{border:1px solid #e3eaf4;border-radius:11px;background:#fff;padding:13px;margin:10px 0;display:grid;gap:8px}
.payout-account-card .payout-row{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.payout-account-card strong{color:#102b45}.payout-account-card small{color:#64748b;font-size:10px}
.payout-account-mask{font-weight:800;font-size:17px;letter-spacing:1px;color:#102b45}
.payout-status{display:inline-flex;padding:5px 8px;border-radius:99px;font-size:10px;font-weight:750;background:#fff1d6;color:#985900}
.payout-status.verified{background:#d8fbf4;color:#007d71}.payout-status.rejected{background:#ffe3e3;color:#b42318}
.payout-form{background:#f7f9ff;border:1px solid #e4eaf4;border-radius:11px;padding:14px;margin-top:12px}
.payout-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:11px}
.payout-form label{display:grid;gap:6px;font-size:11px;font-weight:700;color:#102b45}
.payout-form input,.payout-form select{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;font:inherit;color:#102b45;box-sizing:border-box}
.payout-form small{font-size:10px;color:#64748b;font-weight:400}
.account-empty{padding:20px;border-radius:10px;background:#f5f8ff;text-align:center;color:#64748b;font-size:12px}
.order-filter-button{border:0;border-radius:8px;padding:8px 11px;background:#eef3ff;color:#506178;font-size:11px;font-weight:700;cursor:pointer}
.order-filter-button.active{background:#102b45;color:#fff}
@media(max-width:760px){.payout-form-grid{grid-template-columns:1fr}}


/* Portfolio Figma refinement: real uploaded cover and gallery previews. */
.portfolio-record-layout{display:grid;grid-template-columns:minmax(210px,260px) minmax(0,1fr);gap:17px;align-items:stretch}
.portfolio-record-cover{width:100%;height:174px;object-fit:cover;border-radius:10px;display:block;background:#eaf0fb}
.portfolio-record-cover-empty{width:100%;height:174px;border-radius:10px;background:linear-gradient(135deg,#102b45,#1b4866 58%,#0d9488);display:flex;align-items:center;justify-content:center;color:#d8fbf4;text-align:center;padding:18px;box-sizing:border-box;font-weight:750}
.portfolio-record-content{min-width:0;display:flex;flex-direction:column;gap:5px}
.portfolio-record-content h3{font-size:17px;margin:2px 0 3px;color:#102b45}
.portfolio-cover-preview{margin-top:10px;border:1px solid #e1e8f3;border-radius:12px;padding:10px;background:#f7f9ff}
.portfolio-cover-preview img{display:block;width:100%;max-height:280px;object-fit:cover;border-radius:9px}
.portfolio-gallery-preview{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin-top:10px}
.portfolio-gallery-preview img{width:100%;height:86px;object-fit:cover;border-radius:8px;border:1px solid #dbe4f0}
.portfolio-visual-upload{display:grid;gap:10px;background:#f1f5ff;border:1px dashed #9fb2cc;border-radius:12px;padding:16px}
.portfolio-visual-upload input{max-width:100%}
.portfolio-record-actions a{display:inline-flex;align-items:center}
@media(max-width:820px){.portfolio-record-layout{grid-template-columns:1fr}.portfolio-record-cover,.portfolio-record-cover-empty{height:210px}}
@media(max-width:560px){.portfolio-gallery-preview{grid-template-columns:repeat(2,minmax(0,1fr))}.portfolio-gallery-preview img{height:110px}}


.saved-items-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:18px;align-items:start}
.saved-items-column{display:grid;gap:10px;min-width:0}
.saved-items-heading{display:flex;align-items:center;gap:10px;background:#f0f4ff;border-radius:11px;padding:12px;min-width:0}
.saved-items-heading>div{flex:1;min-width:0}.saved-items-heading h3{font-size:13px;margin:0 0 2px;color:#102b45}.saved-items-heading small{font-size:10px;color:#64748b}
.saved-items-icon{width:36px;height:36px;border-radius:9px;background:#d8fbf4;color:#007d71;display:grid;place-items:center;flex:none}
.saved-item-card{border:1px solid #e6ecf5;border-radius:11px;background:#fff;padding:13px;display:grid;gap:7px;min-width:0}
.saved-item-top{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}.saved-item-top>small{font-size:9px;color:#7a8798}
.saved-item-card h4{font-size:13px;line-height:1.4;margin:0;color:#102b45}.saved-item-card p{font-size:11px;color:#64748b;margin:0}
.saved-item-meta{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:10px;color:#64748b}.saved-item-meta strong{color:#102b45}
.saved-item-actions{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;border-top:1px solid #eef2f7;padding-top:9px;margin-top:2px}
.saved-empty{display:grid;justify-items:center;gap:8px;padding:23px}.saved-empty p{margin:0;font-size:11px;max-width:280px}
@media(max-width:850px){.saved-items-grid{grid-template-columns:1fr}}
@media(max-width:600px){.saved-items-heading{flex-wrap:wrap}.saved-items-heading>.button{margin-left:auto}.saved-item-actions>*{flex:1}}

</style>

    <div class="account-heading-row"><div><span class="eyebrow">◈ Portal Mahasiswa Vokasi • <b>Menu &amp; Manajemen Akun</b></span><h1 class="page-title">Menu &amp; Akun Mahasiswa</h1><p class="muted">Kelola pesanan dan transaksi freelance, profil akademik, rekening pencairan, portofolio, dan pelaporan kendala.</p></div><div class="escrow-summary"><span class="wallet-large"><x-polar-icon name="wallet"/></span><span><small>NILAI PROYEK BELUM DICAIRKAN</small><strong>{{ $escrowBalanceLabel }}</strong><em>Ledger internal POLAR; bukan saldo escrow Midtrans atau saldo rekening.</em></span></div></div>
    <nav class="account-tabs">
        <button class="{{ $activeTab === 'orders' ? 'active' : '' }}" wire:click="setTab('orders')">▣ Pesanan &amp; Transaksi @if($attentionCount > 0)<b class="tab-alert">{{ $attentionCount }} Perlu Tindakan</b>@endif</button>
        <button class="{{ $activeTab === 'profile' ? 'active' : '' }}" wire:click="setTab('profile')">♙ Profil &amp; Pengaturan Akun</button>
        <button class="{{ $activeTab === 'portfolio' ? 'active' : '' }}" wire:click="setTab('portfolio')">♧ Portofolio Saya <b class="pill pill-teal">{{ $publishedPortfolioCount }} Terbit</b></button>
        <button class="{{ $activeTab === 'saved' ? 'active' : '' }}" wire:click="setTab('saved')">◆ Simpanan Saya <b class="pill pill-blue">{{ count($savedJobItems) + count($savedProjectItems) }}</b></button>
        <button class="{{ $activeTab === 'help' ? 'active' : '' }}" wire:click="setTab('help')">◉ Pusat Layanan</button>
    </nav>
    @if($notice)<div class="notice-banner">{{ $notice }} <button wire:click="$set('notice','')">×</button></div>@endif

    @if($activeTab === 'orders')
    <div class="account-columns">
        <div class="account-main-column">
            <section class="panel-card offer-panel" wire:poll.15s="refreshOfferInbox">
                <div class="section-heading">
                    <div><h2>▣ Daftar Penawaran Masuk (Tawaran Klien)</h2><p class="muted">Tinjau penawaran kontrak industri sebelum batas waktu kedaluwarsa.</p></div>
                    <span class="pill pill-teal">{{ count($pendingOffers) }} Tawaran Baru</span>
                </div>
                @forelse($pendingOffers as $offer)
                    <article class="offer-card" wire:key="offer-{{ $offer['id_offer'] }}">
                        <div class="between">
                            <div><strong>{{ $offer['client_name'] ?: 'Klien POLAR' }}</strong><span class="dark-badge">Penawaran Menunggu Jawaban</span><small>Klien terdaftar di POLAR</small></div>
                            <div class="offer-price"><small>Nilai Kontrak</small><strong>Rp {{ number_format((float) $offer['price'], 0, ',', '.') }}</strong></div>
                        </div>
                        <h3>{{ $offer['title'] }}</h3>
                        <p>{{ $offer['description'] }}</p>
                        <div class="between muted small-text"><span>◷ Tenggat: {{ $offer['deadline'] ? \Illuminate\Support\Carbon::parse($offer['deadline'])->format('d M Y') : 'Belum ditentukan' }}</span><span>Diterima {{ \Illuminate\Support\Carbon::parse($offer['created_at'])->format('d M Y') }}</span></div>
                        <div class="offer-actions">
                            <button type="button" class="button button-soft" wire:click="showNotice('Detail penawaran: {{ addslashes($offer['title']) }}. Periksa ruang percakapan dengan klien untuk rincian tambahan.')">Detail Penawaran</button>
                            <button type="button" class="button button-danger" wire:click="rejectOffer({{ $offer['id_offer'] }})" wire:confirm="Tolak penawaran ini? Tindakan ini akan dicatat pada sistem.">✕ Tolak</button>
                            <button type="button" class="button button-primary" wire:click="acceptOffer({{ $offer['id_offer'] }})" wire:confirm="Terima penawaran ini? Pesanan akan masuk ke status menunggu konfirmasi/pembayaran.">✓ Terima Tawaran</button>
                        </div>
                    </article>
                @empty
                    <div class="account-empty">Belum ada penawaran klien yang menunggu jawaban.</div>
                @endforelse
            </section>

            <section class="panel-card order-list-panel">
                <div class="section-heading"><div><h2>Pesanan Saya &amp; Status Proyek</h2><p class="muted">Status dan nominal diambil dari pesanan yang terhubung dengan akun mahasiswa.</p></div><small class="muted">Total: {{ count($studentOrders) }} Pesanan</small></div>
                <div class="order-status-chips">
                    <button type="button" class="order-filter-button {{ $orderFilter === 'all' ? 'active' : '' }}" wire:click="setOrderFilter('all')">Semua ({{ count($studentOrders) }})</button>
                    <button type="button" class="order-filter-button {{ $orderFilter === 'active' ? 'active' : '' }}" wire:click="setOrderFilter('active')">Proses Pengerjaan</button>
                    <button type="button" class="order-filter-button {{ $orderFilter === 'revision' ? 'active' : '' }}" wire:click="setOrderFilter('revision')">Perlu Revisi</button>
                    <button type="button" class="order-filter-button {{ $orderFilter === 'waiting' ? 'active' : '' }}" wire:click="setOrderFilter('waiting')">Menunggu Respons / Pembayaran</button>
                    <button type="button" class="order-filter-button {{ $orderFilter === 'completed' ? 'active' : '' }}" wire:click="setOrderFilter('completed')">Selesai</button>
                </div>
                @forelse($this->filteredStudentOrders() as $order)
                    @php($progress = min(100, max(0, (int) ($order['progress_percent'] ?? 0))))
                    <article class="order-row" wire:key="student-order-{{ !empty($order['is_marketplace']) ? 'marketplace-'.$order['marketplace_order_id'] : $order['id_order'] }}">
                        <div class="between"><strong>{{ $order['title'] }}</strong><span class="pill {{ $this->orderStatusPill($order['status']) }}">{{ $this->orderStatusLabel($order['status'], !empty($order['is_buyer'])) }}</span></div>
                        @if(!empty($order['is_marketplace']))
                            <p>{{ $order['counterparty_label'] ?? 'Pemesan' }}: {{ $order['client_name'] ?: 'Pemesan POLAR' }} · Kode {{ $order['order_code'] }}</p>
                            <div class="feature-info-box">
                                <strong>Status pembayaran:</strong>
                                @if(in_array(strtoupper((string) $order['payment_status']), ['PAID', 'SUCCESS', 'SETTLEMENT'], true))
                                    <span class="positive">Pembayaran Midtrans berhasil</span>
                                @elseif($order['status'] === 'REQUESTED')
                                    {{ !empty($order['is_buyer']) ? 'Menunggu mahasiswa penyedia jasa meninjau permintaan. Belum ada tagihan pembayaran.' : 'Menunggu mahasiswa menerima permintaan. Belum ada tagihan pembayaran.' }}
                                @elseif($order['status'] === 'DECLINED')
                                    Permintaan ditolak. Tidak ada pembayaran yang harus diselesaikan.
                                @else
                                    {{ $order['payment_status'] ?: 'Menunggu pembayaran' }}
                                @endif
                                @if($order['status'] === 'REQUESTED' && empty($order['is_buyer']))
                                    <br>Permintaan menunggu responsmu. Buka Penawaran Kerja &amp; Proyek untuk menerima atau menolak.
                                @elseif($order['status'] === 'REQUESTED' && !empty($order['is_buyer']))
                                    <br>Permintaan sudah dikirim ke mahasiswa penyedia jasa. Menunggu jawaban.
                                @elseif($order['status'] === 'WAITING_PAYMENT')
                                    <br>{{ !empty($order['is_buyer']) ? 'Mahasiswa penyedia jasa sudah menerima permintaan. Kamu perlu menyelesaikan pembayaran.' : 'Mahasiswa sudah menerima permintaan. Menunggu pemesan menyelesaikan pembayaran.' }}
                                @elseif($order['status'] === 'IN_PROGRESS')
                                    <br>Pembayaran terverifikasi. Proyek sedang dikerjakan.
                                @elseif($order['status'] === 'SUBMITTED_FOR_REVIEW')
                                    <br>Hasil pekerjaan sudah dikirim dan menunggu persetujuan pemesan.
                                @elseif($order['status'] === 'REVISION_REQUESTED')
                                    <br>Revisi diminta pemesan: {{ $order['revision_message'] ?: 'Buka Marketplace untuk membaca detail revisi.' }}
                                @elseif($order['status'] === 'COMPLETED')
                                    <br>Hasil pekerjaan sudah disetujui pemesan.
                                @endif
                            </div>
                            @if(!empty($order['payout_status']))
                                <div class="payment-row">
                                    <div class="between"><small>Status pencairan</small>
                                        @if($order['payout_status'] === 'PAID')
                                            <strong class="positive">PENCAIRAN BERHASIL</strong>
                                        @else
                                            <strong>{{ str_replace('_', ' ', $order['payout_status']) }}</strong>
                                        @endif
                                    </div>
                                    @if($order['payout_status'] === 'PAID')
                                        <p><small>Transfer berhasil dicatat pada {{ $order['payout_paid_at'] ? \Illuminate\Support\Carbon::parse($order['payout_paid_at'])->format('d M Y H:i') : '—' }}. Referensi: {{ $order['payout_reference'] ?: 'Belum tersedia' }}</small></p>
                                    @elseif($order['status'] === 'COMPLETED')
                                        <p><small>Pemesan telah menyetujui hasil. Admin POLAR sedang memproses pencairan ke rekening terverifikasi.</small></p>
                                    @endif
                                </div>
                            @endif
                            <div class="between small-text muted"><span>Deadline: {{ $order['deadline'] ? \Illuminate\Support\Carbon::parse($order['deadline'])->format('d M Y') : 'Belum ditentukan' }}</span><span>Dibuat: {{ $order['created_at'] ? \Illuminate\Support\Carbon::parse($order['created_at'])->format('d M Y') : '—' }}</span></div>
                            <div class="order-actions">
                                <small>{{ $order['order_code'] }}</small>
                                <button type="button" class="button button-soft button-small" wire:click="openMarketplaceOrderChat({{ $order['marketplace_order_id'] }})" wire:loading.attr="disabled" wire:target="openMarketplaceOrderChat({{ $order['marketplace_order_id'] }})">✉ Chat {{ !empty($order['is_buyer']) ? 'Penyedia Jasa' : 'Pemesan' }}</button>
                                @if(in_array($order['status'], ['REQUESTED', 'NEGOTIATING', 'AGREEMENT_LOCKED'], true) && empty($order['is_buyer']))
                                    <a class="button button-primary button-small" href="{{ route('student.freelance', ['tab' => 'orders']) }}" wire:navigate>Buka Negosiasi</a>
                                @else
                                    <a class="button button-soft button-small" href="{{ route('student.freelance', ['tab' => 'orders']) }}" wire:navigate>Detail Pesanan</a>
                                @endif
                                @if($order['status'] === 'WAITING_PAYMENT' && !empty($order['is_buyer']))
                                    <a class="button button-primary button-small" href="{{ route('student.freelance.checkout', ['order' => $order['marketplace_order_id']]) }}">Bayar Sekarang</a>
                                @endif
                                @if(in_array($order['status'], ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED'], true))
                                    <a class="button button-soft button-small" href="{{ route('student.projects') }}" wire:navigate>Proyek Saya</a>
                                @endif
                            </div>
                        @else
                            <p>Klien: {{ $order['client_name'] ?: 'Klien POLAR' }} · ID Pesanan #{{ $order['id_order'] }}</p>
                            @if(in_array($order['status'], ['IN_PROGRESS', 'ACTIVE', 'PROCESSING'], true))
                                <div class="progress-box"><div class="between"><small>Progres pengerjaan @if($order['current_stage'] && $order['total_stages']) · Tahap {{ $order['current_stage'] }} dari {{ $order['total_stages'] }} @endif</small><b>Rp {{ number_format((float) $order['price'], 0, ',', '.') }}</b></div><div class="progress-track"><span style="width:{{ $progress }}%"></span></div><small>{{ $progress }}% tercatat @if($order['progress_note']) · {{ $order['progress_note'] }} @endif</small></div>
                            @elseif(in_array($order['status'], ['REVISION', 'REVISION_REQUESTED'], true))
                                <div class="feedback-note">Ada permintaan revisi pada pesanan ini. Buka detail proyek untuk membaca catatan klien dan mengirimkan perbaikan.</div>
                            @elseif(in_array($order['status'], ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true))
                                <div class="feature-info-box">Pesanan menunggu konfirmasi dan/atau pembayaran sesuai proses klien. Status pembayaran: {{ $order['payment_status'] ?: 'Belum tercatat' }}.</div>
                            @endif
                            <div class="between small-text muted"><span>Deadline: {{ $order['deadline'] ? \Illuminate\Support\Carbon::parse($order['deadline'])->format('d M Y') : 'Belum ditentukan' }}</span><span>Dibuat: {{ $order['created_at'] ? \Illuminate\Support\Carbon::parse($order['created_at'])->format('d M Y') : '—' }}</span></div>
                            <div class="order-actions">
                                <small>Order #{{ $order['id_order'] }}</small>
                                <button type="button" class="button button-soft button-small" wire:click="openLegacyOrderChat({{ $order['id_order'] }})" wire:loading.attr="disabled" wire:target="openLegacyOrderChat({{ $order['id_order'] }})">✉ Chat Klien</button>
                                @if(Route::has('student.project-detail'))<a class="button button-soft button-small" href="{{ route('student.project-detail', ['order' => $order['id_order']]) }}" wire:navigate>Detail Proyek</a>@endif
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="account-empty">Tidak ada pesanan pada filter ini.</div>
                @endforelse
            </section>

            <section class="panel-card transaction-panel">
                <div class="section-heading"><div><h2>Riwayat Transaksi Keuangan</h2><p class="muted">Transaksi yang tercatat pada tabel pembayaran untuk pesanan mahasiswa.</p></div><button type="button" class="button button-soft button-small" wire:click="downloadTransactionReport" wire:loading.attr="disabled" wire:target="downloadTransactionReport"><span wire:loading.remove wire:target="downloadTransactionReport">⇩ Unduh Rekap (PDF)</span><span wire:loading wire:target="downloadTransactionReport">Menyiapkan PDF...</span></button></div>
                <div class="table-scroll"><table class="transaction-table"><thead><tr><th>WAKTU</th><th>DETAIL TRANSAKSI</th><th>NOMINAL</th><th>STATUS</th><th>REFERENSI</th></tr></thead><tbody>
                    @forelse($transactions as $transaction)
                        <tr wire:key="student-transaction-{{ $transaction['transaction_key'] ?? $transaction['id_payment'] }}">
                            @php($transactionDate = $transaction['paid_at'] ?? $transaction['created_at'] ?? null)
                            @php($isPaid = in_array(strtoupper((string) $transaction['status']), ['PAID', 'SUCCESS', 'SETTLEMENT'], true))
                            <td>{{ $transactionDate ? \Illuminate\Support\Carbon::parse($transactionDate)->format('d M Y H:i') : 'Belum tercatat' }}</td>
                            <td>
                                <strong>{{ $transaction['order_title'] }}</strong>
                                <small>{{ $transaction['payment_method'] ?: 'Metode belum dicatat' }} · @if(!empty($transaction['is_marketplace'])){{ $transaction['order_code'] }}@else Order #{{ $transaction['id_order'] }}@endif</small>
                                @if(!empty($transaction['is_marketplace']))
                                    <small>{{ $transaction['counterparty_label'] ?? 'Pemesan' }}: {{ $transaction['counterparty_name'] ?? 'Akun POLAR' }} · {{ str_replace('_', ' ', $transaction['order_status'] ?: '—') }}</small>
                                    @if($isPaid)
                                        <small class="positive">Pembayaran Midtrans berhasil diverifikasi.</small>
                                        @if($transactionDate)<small>Waktu pembayaran berhasil: {{ \Illuminate\Support\Carbon::parse($transactionDate)->format('d M Y H:i') }}</small>@endif
                                    @endif
                                @endif
                            </td>
                            <td>Rp {{ number_format((float) $transaction['amount'], 0, ',', '.') }}</td>
                            <td>
                                <span class="pill {{ $isPaid ? 'pill-teal' : 'pill-orange' }}">{{ $isPaid ? 'PEMBAYARAN BERHASIL' : strtoupper((string) $transaction['status']) }}</span>
                                @if(!empty($transaction['is_marketplace']) && !empty($transaction['is_seller']) && !empty($transaction['payout_status']))
                                    @if($transaction['payout_status'] === 'PAID')
                                        <span class="pill pill-teal" style="margin-top:5px">PENCAIRAN BERHASIL</span>
                                    @elseif(in_array($transaction['payout_status'], ['READY_FOR_PAYOUT', 'WAITING_STUDENT_ACCOUNT', 'AWAITING_BUYER_COMPLETION'], true))
                                        <small>Proses pencairan: {{ str_replace('_', ' ', $transaction['payout_status']) }}</small>
                                    @endif
                                @endif
                            </td>
                            <td>
                                <small>Ref. transaksi: {{ $transaction['gateway_transaction_id'] ?: 'Belum tersedia' }}</small>
                                @if(!empty($transaction['gateway_order_id']))<small>Order ID Midtrans: {{ $transaction['gateway_order_id'] }}</small>@endif
                                @if(!empty($transaction['is_marketplace']) && !empty($transaction['is_seller']) && $transaction['payout_status'] === 'PAID')
                                    <small class="positive">Ref. transfer: {{ $transaction['payout_reference'] ?: 'Belum dicatat' }}</small>
                                    <small>Dicairkan: {{ $transaction['payout_paid_at'] ? \Illuminate\Support\Carbon::parse($transaction['payout_paid_at'])->format('d M Y H:i') : '—' }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="account-empty">Belum ada transaksi pembayaran yang tercatat untuk pesanan akun ini.</div></td></tr>
                    @endforelse
                </tbody></table></div>
            </section>
            <section class="panel-card support-panel">
                <div class="section-heading">
                    <div>
                        <h2>Pusat Laporan &amp; Bantuan Advokasi</h2>
                        <p class="muted">Eskalasi masalah pembayaran dan pencairan, koordinasi dosen, atau konversi SKS Kampus</p>
                    </div>
                    <button type="button" class="button button-primary button-small" wire:click="openIssueForm">
                        + Buat Laporan Kendala MBKM / Transaksi
                    </button>
                </div>
                @if(count($issueReports))
                    @php($latestIssueReport = $issueReports[0])
                    <div class="support-ticket">
                        <span class="ticket-icon">▣</span>
                        <span>
                            <strong>{{ $latestIssueReport['ticket_code'] }}
                                <em>{{ $latestIssueReport['status'] === 'RESOLVED' ? 'Selesai Ditangani' : ($latestIssueReport['status'] === 'IN_PROGRESS' ? 'Sedang Ditangani' : 'Menunggu Penanganan') }}</em>
                            </strong>
                            <b>{{ $latestIssueReport['subject'] }}</b>
                            <small>{{ $latestIssueReport['category'] }} · Dikirim {{ \Illuminate\Support\Carbon::parse($latestIssueReport['submitted_at'])->format('d M Y H:i') }}</small>
                        </span>
                        <button type="button" class="button button-soft button-small" wire:click="setTab('help')">Detail Laporan</button>
                    </div>
                @else
                    <div class="support-ticket">
                        <span class="ticket-icon">▣</span>
                        <span>
                            <strong>Belum ada laporan aktif</strong>
                            <b>Laporkan kendala proyek, transaksi, atau administrasi MBKM</b>
                            <small>Laporan yang kamu kirim akan muncul di sini beserta nomor tiket dan status penanganannya.</small>
                        </span>
                        <button type="button" class="button button-soft button-small" wire:click="setTab('help')">Lihat Pusat Layanan</button>
                    </div>
                @endif
            </section>
        </div>

        <aside class="account-side-column">
            <section class="panel-card personal-card"><div class="between"><h2>♙ Informasi Pribadi</h2><span class="pill pill-teal">SIAKAD Aktif</span></div><div class="personal-identity"><span class="initial-avatar">{{ collect(explode(' ', trim($fullName)))->filter()->take(2)->map(fn($part) => mb_substr($part, 0, 1))->implode('') ?: 'M' }}</span><span><strong>{{ $fullName ?: 'Mahasiswa' }}</strong><small>NPM: {{ $studentNumber ?: 'Belum tersedia' }}</small><b>{{ $programStudy ?: 'Mahasiswa POLAR' }}</b></span></div><dl class="profile-data"><div><dt>Institusi</dt><dd>{{ $institution ?: 'Belum tersedia' }}</dd></div><div><dt>Status Akademik</dt><dd>{{ $academicStatus ?: 'Belum tersedia' }}</dd></div><div><dt>Semester</dt><dd>{{ $semesterLabel ?: 'Belum tersedia' }}</dd></div><div><dt>Email Kampus</dt><dd>{{ $campusEmail ?: 'Belum tersedia' }}</dd></div><div><dt>No. WhatsApp</dt><dd>{{ $whatsappNumber ?: 'Belum diisi' }}</dd></div></dl><button class="button button-soft button-small button-wide" wire:click="setTab('profile')">↻ Sinkronisasi Ulang SiAkad Polinela</button></section>
            <section class="panel-card wallet-panel">
                <div class="between"><h2>♧ M-Banking &amp; E-Wallet</h2><span class="pill pill-teal">{{ count($walletAccounts) }} Terdaftar</span></div>
                <p class="muted small-text">Daftarkan rekening atau e-wallet tujuan pencairan. Rekening langsung aktif setelah disimpan dan nomor lengkap tetap disimpan terenkripsi.</p>
                <div class="wallet-tabs">
                    <button type="button" class="{{ $walletTab === 'accounts' ? 'active' : '' }}" wire:click="setWalletTab('accounts')">Daftar Rekening</button>
                    <button type="button" class="{{ $walletTab === 'add' ? 'active' : '' }}" wire:click="openPayoutForm('BANK')">+ Tambah</button>
                </div>

                @if($payoutFormOpen)
                    <form class="payout-form" wire:submit="savePayoutAccount">
                        <div class="feature-form-grid">
                            <label class="feature-field">Jenis akun
                                <select wire:model.live="payoutAccountType">
                                    <option value="BANK">Rekening Bank</option>
                                    <option value="EWALLET">E-Wallet</option>
                                </select>
                            </label>
                            <label class="feature-field">Bank / Provider
                                <select wire:model="payoutProvider">
                                    @if($payoutAccountType === 'BANK')
                                        <option value="BNI">BNI</option><option value="BRI">BRI</option><option value="Mandiri">Mandiri</option><option value="BCA">BCA</option><option value="BSI">BSI</option><option value="BTN">BTN</option><option value="OTHER">Bank lainnya</option>
                                    @else
                                        <option value="GoPay">GoPay</option><option value="ShopeePay">ShopeePay</option><option value="DANA">DANA</option><option value="OVO">OVO</option><option value="LinkAja">LinkAja</option>
                                    @endif
                                </select>
                            </label>
                            <label class="feature-field feature-field-full">Nama pemilik akun
                                <input type="text" wire:model="payoutAccountHolder" maxlength="120" placeholder="Sesuai nama rekening/e-wallet">
                                @error('payoutAccountHolder')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </label>
                            <label class="feature-field feature-field-full">{{ $payoutAccountType === 'BANK' ? 'Nomor rekening' : 'Nomor HP e-wallet' }}
                                <input type="text" wire:model="payoutAccountNumber" maxlength="32" autocomplete="off" placeholder="Masukkan nomor rekening atau nomor HP">
                                <small>Nomor lengkap akan dienkripsi dan hanya empat digit terakhir yang ditampilkan.</small>
                                @error('payoutAccountNumber')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </label>
                            <label class="feature-field feature-field-full">Bukti rekening / akun (opsional)
                                <input type="file" wire:model="payoutProof" accept="image/png,image/jpeg,application/pdf">
                                <small>JPG, PNG, PDF maksimal 5 MB.</small>
                                @error('payoutProof')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </label>
                        </div>
                        <div class="feature-info-box" style="margin-top:12px">Rekening langsung aktif dan menjadi rekening utama setelah disimpan. Pencairan tetap mengikuti penyelesaian pesanan dan konfirmasi pembayaran; transfer aktual dicatat admin setelah dana benar-benar dikirim.</div>
                        <div class="feature-form-footer"><button type="button" class="button button-soft" wire:click="closePayoutForm">Batal</button><button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="savePayoutAccount">Simpan Rekening</button></div>
                    </form>
                @else
                    @forelse($walletAccounts as $account)
                        <article class="payout-account-card">
                            <div class="payout-row"><strong>{{ $account['provider_name'] }}</strong><span class="payout-status {{ $account['verification_status'] === 'VERIFIED' ? 'verified' : 'rejected' }}">{{ $account['verification_status'] === 'VERIFIED' ? 'Aktif' : 'Tidak Aktif · Daftarkan Ulang' }}</span></div>
                            <div class="payout-account-mask">{{ $account['masked_account'] }}</div>
                            <small>{{ $account['account_type'] === 'BANK' ? 'Rekening Bank' : 'E-Wallet' }} · a.n. {{ $account['account_holder'] }}</small>
                            <div class="payout-row">
                                @if($account['proof_path'])<button type="button" class="button button-soft button-small" wire:click="downloadPayoutProof({{ $account['id_payout_account'] }})">Unduh Bukti</button>@endif
                                @if($account['verification_status'] === 'VERIFIED' && !$account['is_primary'])<button type="button" class="button button-soft button-small" wire:click="makePrimaryPayoutAccount({{ $account['id_payout_account'] }})">Jadikan Utama</button>@endif
                                @if(!$account['is_primary'])<button type="button" class="button button-danger button-small" wire:click="deletePayoutAccount({{ $account['id_payout_account'] }})" wire:confirm="Hapus data rekening ini?">Hapus</button>@endif
                                @if($account['is_primary'])<span class="pill pill-teal">Rekening Utama</span>@endif
                            </div>
                        </article>
                    @empty
                        <div class="account-empty">Belum ada rekening atau e-wallet. Tambahkan rekening pencairan; rekening akan langsung aktif.</div>
                    @endforelse
                    <button type="button" class="button button-primary button-small button-wide" wire:click="openPayoutForm('BANK')">+ Tambah Rekening / E-Wallet Baru</button>
                @endif
            </section>
            <section class="panel-card portfolio-mini">
                <div class="between"><h2>▣ Portofolio Saya</h2><span class="pill pill-teal">{{ count($portfolios) }} Total Karya</span></div>
                <div class="score-card"><small>Total karya terdaftar</small><strong>{{ count($portfolios) }}</strong><b>{{ $publishedPortfolioCount }} terbit publik · {{ $pendingPortfolioCount }} draft</b></div>
                <p class="muted small-text">{{ $pendingPortfolioCount > 0 ? 'Masih ada karya yang belum diterbitkan ke publik.' : ($publishedPortfolioCount > 0 ? 'Semua karya sudah diterbitkan dan dapat dilihat publik.' : 'Kamu belum memiliki portofolio. Tambahkan karya pertamamu.') }}</p>
                <button class="button button-primary button-small button-wide" wire:click="setTab('portfolio')">+ Kelola Portofolio</button>
            </section>
        </aside>
    </div>
    @elseif($activeTab === 'saved')
        <section class="panel-card saved-items-page" style="padding:22px">
            <div class="section-heading">
                <div><h2>Lowongan &amp; Proyek yang Disimpan</h2><p class="muted">Semua lowongan dan proyek yang kamu tandai dengan ikon bookmark akan muncul di sini.</p></div>
                <span class="pill pill-blue">{{ count($savedJobItems) + count($savedProjectItems) }} Item Tersimpan</span>
            </div>
            <div class="saved-items-grid">
                <section class="saved-items-column">
                    <div class="saved-items-heading"><span class="saved-items-icon"><x-polar-icon name="briefcase" size="18"/></span><div><h3>Lowongan Tersimpan</h3><small>{{ count($savedJobItems) }} lowongan</small></div><a href="{{ route('student.jobs') }}" class="button button-soft button-small">Cari Lowongan</a></div>
                    @forelse($savedJobItems as $job)
                        <article class="saved-item-card" wire:key="saved-job-{{ $job['id'] }}">
                            <div class="saved-item-top"><span class="pill {{ $job['is_available'] ? 'pill-teal' : 'pill-orange' }}">{{ $job['is_available'] ? 'Masih Tersedia' : 'Tidak Aktif / Ditutup' }}</span><small>Disimpan {{ $job['saved_at'] ? \Illuminate\Support\Carbon::parse($job['saved_at'])->format('d M Y') : '—' }}</small></div>
                            <h4>{{ $job['title'] }}</h4><p>{{ $job['company'] }}</p>
                            <div class="saved-item-meta"><span>{{ $job['type'] }}</span><span>{{ $job['location'] }}</span></div>
                            <div class="saved-item-actions">
                                @if($job['is_available'])<a href="{{ route('student.job-detail', ['job' => $job['id']]) }}" wire:navigate class="button button-primary button-small">Lihat Lowongan</a>@else<span class="muted small-text">Lowongan ini sudah tidak aktif</span>@endif
                                <button type="button" class="button button-soft button-small" wire:click="removeSavedJob({{ $job['id'] }})" wire:confirm="Hapus lowongan ini dari daftar simpanan?">Hapus Simpanan</button>
                            </div>
                        </article>
                    @empty
                        <div class="account-empty saved-empty"><strong>Belum ada lowongan tersimpan</strong><p>Simpan lowongan yang menarik melalui ikon bookmark di halaman Lowongan.</p><a href="{{ route('student.jobs') }}" class="button button-primary button-small">Jelajahi Lowongan</a></div>
                    @endforelse
                </section>
                <section class="saved-items-column">
                    <div class="saved-items-heading"><span class="saved-items-icon"><x-polar-icon name="project" size="18"/></span><div><h3>Proyek Tersimpan</h3><small>{{ count($savedProjectItems) }} proyek</small></div><a href="{{ route('student.projects') }}" class="button button-soft button-small">Lihat Proyek</a></div>
                    @forelse($savedProjectItems as $project)
                        <article class="saved-item-card" wire:key="saved-project-{{ $project['id'] }}">
                            <div class="saved-item-top"><span class="pill pill-blue">{{ str($project['status'])->replace('_', ' ')->title() }}</span><small>Disimpan {{ $project['saved_at'] ? \Illuminate\Support\Carbon::parse($project['saved_at'])->format('d M Y') : '—' }}</small></div>
                            <h4>{{ $project['title'] }}</h4><p>{{ $project['client'] }}</p>
                            <div class="saved-item-meta"><span>{{ $project['deadline'] ? 'Tenggat '.\Illuminate\Support\Carbon::parse($project['deadline'])->format('d M Y') : 'Tenggat belum ditentukan' }}</span><strong>Rp {{ number_format($project['price'], 0, ',', '.') }}</strong></div>
                            <div class="saved-item-actions"><a href="{{ route('student.project-detail', ['order' => $project['id']]) }}" wire:navigate class="button button-primary button-small">Lihat Proyek</a><button type="button" class="button button-soft button-small" wire:click="removeSavedProject({{ $project['id'] }})" wire:confirm="Hapus proyek ini dari daftar simpanan?">Hapus Simpanan</button></div>
                        </article>
                    @empty
                        <div class="account-empty saved-empty"><strong>Belum ada proyek tersimpan</strong><p>Simpan proyek melalui ikon bookmark di halaman Proyek Saya.</p><a href="{{ route('student.projects') }}" class="button button-primary button-small">Jelajahi Proyek</a></div>
                    @endforelse
                </section>
            </div>
        </section>
    @elseif($activeTab === 'profile')
        <style id="account-freelance-reputation-responsive">@media(max-width:760px){.profile-settings-main .profile-edit-card .section-heading{align-items:flex-start;flex-wrap:wrap}.profile-settings-main .profile-edit-card [style*="repeat(4"]{grid-template-columns:repeat(2,minmax(0,1fr))!important}.profile-settings-main .profile-edit-card [style*="1fr 1fr"]{grid-template-columns:1fr!important}}</style>
        <div class="profile-settings-grid">
            <div class="profile-settings-main">
                <section class="panel-card profile-edit-card">
                    <div class="section-heading"><div class="profile-section-title"><span class="profile-icon-box">★</span><div><h2>Skor Reputasi Freelance</h2><p class="muted">Statistik berasal dari transaksi marketplace dan ulasan pemesan yang sudah terverifikasi.</p></div></div><a class="button button-soft button-small" href="{{ $publicFreelancerProfileUrl ?: '#' }}" target="_blank" @if(!$publicFreelancerProfileUrl) aria-disabled="true" @endif>Lihat Profil Publik ↗</a></div>
                    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:16px">
                        <div class="feature-info-box"><small>SKOR (0–100)</small><strong style="display:block;font-size:24px;color:#102b45">{{ number_format($freelanceReputation['score'],0) }}</strong></div>
                        <div class="feature-info-box"><small>PROYEK SELESAI</small><strong style="display:block;font-size:24px;color:#102b45">{{ $freelanceReputation['completed'] }}</strong></div>
                        <div class="feature-info-box"><small>RATING</small><strong style="display:block;font-size:24px;color:#102b45">{{ $freelanceReputation['rating'] > 0 ? number_format($freelanceReputation['rating'],1).' ★' : '—' }}</strong></div>
                        <div class="feature-info-box"><small>ULASAN</small><strong style="display:block;font-size:24px;color:#102b45">{{ $freelanceReputation['reviews'] }}</strong></div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:18px">
                        <div><strong class="small-text">Riwayat proyek selesai</strong>
                            @forelse($freelanceRecentProjects as $project)
                                <div style="padding:10px 0;border-bottom:1px solid #e9eef5"><b style="font-size:12px">{{ $project['service_title'] }}</b><small style="display:block;color:#718096">{{ $project['order_code'] }} · Rp {{ number_format((float)$project['amount'],0,',','.') }}</small></div>
                            @empty <p class="muted small-text">Belum ada proyek marketplace yang selesai.</p> @endforelse
                        </div>
                        <div><strong class="small-text">Rating &amp; komentar terbaru</strong>
                            @forelse($freelanceRecentReviews as $review)
                                <div style="padding:10px 0;border-bottom:1px solid #e9eef5"><b style="font-size:12px">{{ $review['full_name'] ?: 'Pengguna POLAR' }} · {{ str_repeat('★',(int)$review['rating']) }}</b><small style="display:block;color:#718096">{{ $review['service_title'] ?: 'Proyek freelance' }}</small><p class="small-text" style="margin:4px 0">{{ $review['comment'] ?: 'Tidak ada komentar tertulis.' }}</p></div>
                            @empty <p class="muted small-text">Belum ada ulasan terverifikasi.</p> @endforelse
                        </div>
                    </div>
                </section>

                <section class="panel-card profile-edit-card">
                    <div class="section-heading">
                        <div class="profile-section-title"><span class="profile-icon-box profile-icon-teal">◎</span><div><h2>Foto Profil Publik</h2><p class="muted">Foto ini akan terlihat oleh mahasiswa, klien, dan perusahaan pada profil Freelance kamu.</p></div></div>
                    </div>
                    <form wire:submit="uploadProfilePhoto" class="profile-edit-form">
                        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                            <div wire:key="student-account-photo-{{ md5($profilePhotoUrl) }}" style="width:76px;height:76px;border-radius:50%;overflow:hidden;background:#d8fbf4;color:#007d71;display:grid;place-items:center;font-size:24px;font-weight:800">
                                @php($accountPhotoInitials = collect(explode(' ', trim($fullName)))->filter()->take(2)->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'M')
                                @if($profilePhotoUrl)<img src="{{ $profilePhotoUrl }}" alt="" loading="eager" fetchpriority="high" decoding="async" style="width:100%;height:100%;object-fit:cover" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $accountPhotoInitials }}</span>@else{{ $accountPhotoInitials }}@endif
                            </div>
                            <label class="profile-field" style="flex:1;min-width:220px"><span>Pilih foto profil</span><input type="file" wire:model="profilePhotoUpload" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, WEBP · Maksimal 4 MB.</small>@error('profilePhotoUpload')<em class="profile-error">{{ $message }}</em>@enderror</label>
                            <button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="uploadProfilePhoto">Simpan Foto Profil</button>
                        </div>
                    </form>
                </section>

                <section class="panel-card profile-edit-card">
                    <div class="section-heading">
                        <div class="profile-section-title"><span class="profile-icon-box">▧</span><div><h2>Edit Informasi &amp; Identitas Mahasiswa</h2><p class="muted">Kelola data kontak aktif untuk komunikasi proyek industri &amp; verifikasi kampus BAAK</p></div></div>
                    </div>

                    @if(!$profileReady)
                        <div class="notice-banner">Data mahasiswa belum ditemukan untuk akun yang sedang digunakan.</div>
                    @else
                        <form wire:submit="saveProfile" class="profile-edit-form">
                            <div class="profile-form-grid">
                                <label class="profile-field"><span>Nama Lengkap Mahasiswa <b>*</b></span><input type="text" wire:model.blur="fullName" maxlength="120" autocomplete="name"><small>Nama yang akan ditampilkan di profil POLAR.</small>@error('fullName')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field"><span>NPM &amp; Program Studi</span><input type="text" value="{{ trim($studentNumber.' • '.$programStudy, ' •') ?: 'Belum tersedia pada data akademik' }}" readonly><small>Diambil dari data mahasiswa dan tidak diedit melalui formulir ini.</small></label>
                                <label class="profile-field"><span>No. Handphone / WhatsApp Aktif <b>*</b></span><input type="text" wire:model.blur="whatsappNumber" maxlength="25" placeholder="Contoh: 0812-3456-7890" autocomplete="tel"><small class="field-status">ⓘ Nomor tersimpan; verifikasi OTP belum diaktifkan.</small>@error('whatsappNumber')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field"><span>Email Resmi Kampus</span><input type="email" value="{{ $campusEmail }}" readonly><small>Email identitas kampus; perubahan mengikuti mekanisme SSO/SIAKAD.</small></label>
                                <label class="profile-field"><span>Email Kontak Industri / Klien</span><input type="email" wire:model.blur="industryEmail" maxlength="191" placeholder="nama@email.com" autocomplete="email"><small>Dipakai sebagai kontak tambahan untuk komunikasi proyek.</small>@error('industryEmail')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field"><span>Domisili / Lokasi Saat Ini <b>*</b></span><input type="text" wire:model.blur="domicile" maxlength="180" placeholder="Contoh: Bandar Lampung, Lampung" autocomplete="address-level2"><small>Lokasi domisili untuk kebutuhan komunikasi dan pencarian mitra.</small>@error('domicile')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field profile-field-full"><span>Bio Singkat &amp; Minat Industri</span><textarea wire:model.blur="bio" rows="4" maxlength="600" placeholder="Ceritakan kemampuan, pengalaman, bidang minat, dan kesiapan magang atau proyek freelance."></textarea><small>Maksimal 600 karakter.</small>@error('bio')<em class="profile-error">{{ $message }}</em>@enderror</label>
                            </div>
                            <div class="profile-form-actions"><span class="muted small-text">Perubahan kontak akan tersimpan pada profil POLAR setelah divalidasi.</span><div class="button-group"><button type="button" class="button button-soft" wire:click="refreshAcademicData">↻ Muat Ulang Data Akademik</button><button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="saveProfile"><span wire:loading.remove wire:target="saveProfile">▣ Simpan Perubahan Profil</span><span wire:loading wire:target="saveProfile">Menyimpan...</span></button></div></div>
                        </form>
                    @endif
                </section>

                <section class="panel-card profile-edit-card cv-management-card">
                    <div class="section-heading">
                        <div class="profile-section-title"><span class="profile-icon-box profile-icon-teal">▤</span><div><h2>Curriculum Vitae (CV)</h2><p class="muted">Unggah CV agar otomatis dilampirkan ketika kamu mengirim lamaran kerja.</p></div></div>
                        @if($cvAvailable)<span class="pill pill-teal">{{ $cvStatus }}</span>@else<span class="pill pill-orange">Belum tersedia</span>@endif
                    </div>
                    @if($cvAvailable)
                        <div class="feature-info-box" style="margin:12px 0"><strong>CV tersimpan:</strong> {{ $cvFileName ?: 'Berkas CV mahasiswa' }}<br><small>{{ $cvStatus }} · PDF, DOC, atau DOCX</small></div>
                        <div class="button-group" style="margin-bottom:14px"><a class="button button-soft button-small" href="{{ route('student.cv.download') }}">Lihat / Unduh CV</a></div>
                    @else
                        <p class="muted small-text" style="margin:12px 0">Belum ada CV yang terhubung ke akun ini. Tambahkan CV untuk mengaktifkan pengiriman lamaran.</p>
                    @endif
                    <form wire:submit="uploadCv" class="profile-edit-form">
                        <label class="profile-field"><span>{{ $cvAvailable ? 'Ganti berkas CV' : 'Pilih berkas CV' }} <b>*</b></span>
                            <input type="file" wire:model="cvUpload" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                            <small>Format PDF, DOC, DOCX. Ukuran maksimal 10 MB. CV akan langsung dapat digunakan untuk melamar setelah tersimpan.</small>
                            @if($cvUpload)<small class="field-status">Dipilih: {{ $cvUpload->getClientOriginalName() }}</small>@endif
                            @error('cvUpload')<em class="profile-error">{{ $message }}</em>@enderror
                        </label>
                        <div class="profile-form-actions"><span class="muted small-text">Berkas disimpan privat dan hanya tersedia untuk akun berwenang.</span><button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="uploadCv"><span wire:loading.remove wire:target="uploadCv">{{ $cvAvailable ? 'Perbarui CV' : 'Unggah CV' }}</span><span wire:loading wire:target="uploadCv">Menyimpan CV...</span></button></div>
                    </form>
                </section>

                <section class="panel-card profile-portfolio-preview">
                    <div class="section-heading"><div class="profile-section-title"><span class="profile-icon-box profile-icon-teal">▧</span><div><h2>Pengaturan &amp; Kelola Portofolio Pribadi</h2><p class="muted">Publikasikan karya terbaik agar dapat dilihat calon mitra industri dan klien</p></div></div><button class="button button-primary button-small" wire:click="setTab('portfolio')">+ Kelola Portofolio</button></div>
                    @if(count($portfolios))
                        <div class="profile-portfolio-list">
                            @foreach(array_slice($portfolios, 0, 3) as $portfolio)
                                <div class="profile-portfolio-item" wire:key="profile-portfolio-{{ $portfolio['id_portfolio'] }}">
                                    @if(!empty($portfolio['thumbnail_available']))
                                        <img src="{{ route('student.portfolio.thumbnail', ['portfolio' => $portfolio['id_portfolio']]) }}" alt="{{ $portfolio['title'] }}">
                                    @else
                                        <div class="profile-portfolio-thumb-empty">POLAR<br>PORTOFOLIO</div>
                                    @endif
                                    <div>
                                        <strong>{{ $portfolio['title'] }}</strong>
                                        <small>{{ $portfolio['client_name'] ?: $portfolio['execution_type'] }}</small>
                                        <span class="pill {{ $portfolio['publication_status'] === 'PUBLISHED' ? 'pill-teal' : ($portfolio['publication_status'] === 'PENDING_REVIEW' ? 'pill-orange' : 'pill-blue') }}">{{ $portfolio['publication_status'] === 'PUBLISHED' ? 'Publik (Terbit)' : ($portfolio['publication_status'] === 'PENDING_REVIEW' ? 'Menunggu Kurasi' : ($portfolio['publication_status'] === 'REVISION_REQUESTED' ? 'Perlu Revisi' : 'Draft')) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="portfolio-preview-placeholder"><strong>Belum ada karya portofolio</strong><p class="muted">Tambahkan proyek MBKM, karya mandiri, atau hasil kolaborasi industri. Unggah thumbnail agar karya tampil dengan visual seperti desain POLAR.</p></div>
                    @endif
                    <div style="margin-top:14px"><button class="button button-soft button-small" wire:click="setTab('portfolio')">Buka Pengelolaan Portofolio →</button></div>
                </section>
            </div>

            <aside class="profile-settings-side">
                <section class="panel-card personal-card">
                    <div class="between"><h2>▧ Informasi Pribadi</h2><span class="pill pill-teal">Data POLAR</span></div>
                    <div class="personal-identity"><span class="initial-avatar">{{ collect(explode(' ', trim($fullName)))->filter()->take(2)->map(fn($part) => mb_substr($part, 0, 1))->implode('') ?: 'M' }}</span><span><strong>{{ $fullName ?: 'Nama belum diatur' }}</strong><small>NPM: {{ $studentNumber ?: 'Belum tersedia' }}</small><b>{{ $programStudy ?: 'Program studi belum tersedia' }}</b></span></div>
                    <dl class="profile-data"><div><dt>Institusi</dt><dd>{{ $institution }}</dd></div><div><dt>Status Akademik</dt><dd>{{ $academicStatus }}</dd></div><div><dt>Semester</dt><dd>{{ $semesterLabel ?: 'Belum tersedia' }}</dd></div><div><dt>Email Kampus</dt><dd>{{ $campusEmail ?: 'Belum tersedia' }}</dd></div><div><dt>No. WhatsApp</dt><dd>{{ $whatsappNumber ?: 'Belum diisi' }}</dd></div><div><dt>Domisili</dt><dd>{{ $domicile ?: 'Belum diisi' }}</dd></div>@if($advisorName)<div><dt>Dosen PA</dt><dd>{{ $advisorName }}</dd></div>@endif</dl>
                    <button class="button button-soft button-small button-wide" wire:click="refreshAcademicData">↻ Muat Ulang Data Akademik</button>
                </section>
                <section class="panel-card portfolio-mini">
                    <div class="between"><h2>▧ Portofolio Saya</h2><span class="pill pill-teal">{{ count($portfolios) }} Total Karya</span></div>
                    <div class="score-card"><small>Total karya terdaftar</small><strong>{{ count($portfolios) }}</strong><b>{{ $publishedPortfolioCount }} terbit publik · {{ $pendingPortfolioCount }} draft</b></div>
                    <p class="muted small-text">{{ $pendingPortfolioCount > 0 ? 'Masih ada karya yang belum diterbitkan ke publik.' : ($publishedPortfolioCount > 0 ? 'Semua karya sudah diterbitkan dan dapat dilihat publik.' : 'Kamu belum memiliki portofolio. Tambahkan karya pertamamu.') }}</p>
                    <button class="button button-primary button-small button-wide" wire:click="setTab('portfolio')">Buka Pengelolaan Portofolio</button>
                </section>
            </aside>
        </div>
    @elseif($activeTab === 'portfolio')
        <section class="panel-card" style="padding:22px">
            <div class="section-heading">
                <div><h2>Pengelolaan Portofolio Pribadi</h2><p class="muted">Kelola karya MBKM, proyek mandiri, dan hasil kolaborasi industri untuk kurasi kampus.</p></div>
                @unless($portfolioFormOpen)
                    <button type="button" class="button button-primary" wire:click="openPortfolioForm">+ Tambah Portofolio Baru</button>
                @endunless
            </div>
            <div class="account-feature-toolbar">
                <div class="account-feature-stats">
                    <div class="account-feature-stat"><strong>{{ count($portfolios) }}</strong>Total Karya</div>
                    <div class="account-feature-stat"><strong>{{ $publishedPortfolioCount }}</strong>Terbit Publik</div>
                    <div class="account-feature-stat"><strong>{{ $pendingPortfolioCount }}</strong>Draft Belum Terbit</div>
                </div>
                <span class="muted small-text">Portofolio akan langsung tampil ke publik setelah berhasil diterbitkan.</span>
            </div>

            @if($portfolioFormOpen)
                <section class="panel-card feature-form-card">
                    <div class="section-heading"><div><h2>{{ $portfolioUpdateMode ? 'Edit Portofolio Publik' : 'Tambah Proyek Portofolio Baru' }}</h2><p class="muted">Lengkapi empat langkah berikut. Perubahan pada portofolio publik akan langsung diterapkan setelah disimpan.</p></div><button type="button" class="button button-soft button-small" wire:click="closePortfolioForm">Tutup</button></div>
                    <div class="feature-wizard-steps">
                        <div class="feature-wizard-step {{ $portfolioStep === 1 ? 'active' : '' }}">1. Informasi Utama</div>
                        <div class="feature-wizard-step {{ $portfolioStep === 2 ? 'active' : '' }}">2. Kontribusi Karya</div>
                        <div class="feature-wizard-step {{ $portfolioStep === 3 ? 'active' : '' }}">3. Berkas & Tautan</div>
                        <div class="feature-wizard-step {{ $portfolioStep === 4 ? 'active' : '' }}">4. Pratinjau & Kirim</div>
                    </div>

                    @if($portfolioStep === 1)
                        <div class="feature-form-grid">
                            <label class="feature-field feature-field-full">Judul / Nama Proyek Portfolio *<input type="text" wire:model="portfolioTitle" maxlength="80" placeholder="Contoh: Sistem Monitoring Presensi Berbasis GPS & QR Code"><small>Maksimal 80 karakter.</small>@error('portfolioTitle')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            <label class="feature-field feature-field-full">Kategori / Bidang Keahlian *
                                <select wire:model="portfolioCategory"><option>UI/UX &amp; Riset Desain</option><option>IoT &amp; Embedded System</option><option>Web Frontend / Fullstack</option><option>Backend &amp; API Architecture</option><option>AI &amp; Data Science</option><option>Mobile Development</option><option>Cybersecurity</option><option>Lainnya</option></select>
                                @error('portfolioCategory')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </label>
                            <div class="feature-field feature-field-full">Jenis Pelaksanaan Proyek *
                                <div class="feature-form-grid">
                                    @foreach(['Proyek Magang Industri MBKM','Proyek Kuliah / Capstone TRPL','Proyek Klien / Freelance Mandiri','Lomba / Gemastik / Hackathon'] as $execution)
                                        <label class="feature-info-box" style="display:flex;gap:8px;align-items:flex-start"><input type="radio" value="{{ $execution }}" wire:model="portfolioExecutionType"> <span>{{ $execution }}</span></label>
                                    @endforeach
                                </div>
                                @error('portfolioExecutionType')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </div>
                            <label class="feature-field">Klien / Mitra / Mata Kuliah Terkait<input type="text" wire:model="portfolioClient" maxlength="180" placeholder="Nama perusahaan, klien, atau mata kuliah"></label>
                            <label class="feature-field">Tahun &amp; Semester Pengerjaan<input type="text" wire:model="portfolioPeriod" maxlength="100" placeholder="Contoh: Semester Ganjil 2026/2027"></label>
                        </div>
                    @elseif($portfolioStep === 2)
                        <div class="feature-form-grid">
                            <label class="feature-field feature-field-full">Ringkasan Singkat Proyek *<textarea wire:model="portfolioSummary" rows="5" maxlength="3000" placeholder="Jelaskan latar belakang, solusi, proses, dan dampak proyek."></textarea><small>Minimal 40 karakter, maksimal 3.000 karakter.</small>@error('portfolioSummary')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            <label class="feature-field feature-field-full">Peran &amp; Tanggung Jawab Utama *<textarea wire:model="portfolioResponsibilities" rows="4" maxlength="1500" placeholder="Jelaskan kontribusi dan tanggung jawab pribadi kamu."></textarea>@error('portfolioResponsibilities')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            <label class="feature-field feature-field-full">Tech Stack &amp; Tools yang Digunakan *<textarea wire:model="portfolioTechStack" rows="3" maxlength="800" placeholder="Contoh: Laravel, Livewire, MariaDB, Figma, Tailwind CSS"></textarea><small>Pisahkan dengan koma.</small>@error('portfolioTechStack')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                        </div>
                    @elseif($portfolioStep === 3)
                        <div class="feature-form-grid">
                            <label class="feature-field">Tautan Prototipe Interaktif / Figma<input type="url" wire:model="portfolioFigmaUrl" maxlength="255" placeholder="https://figma.com/..."></label>
                            @error('portfolioFigmaUrl')<em class="feature-field-error">{{ $message }}</em>@enderror
                            <label class="feature-field">Tautan Repository Code / GitHub<input type="url" wire:model="portfolioGithubUrl" maxlength="255" placeholder="https://github.com/username/repository"></label>
                            @error('portfolioGithubUrl')<em class="feature-field-error">{{ $message }}</em>@enderror
                            <label class="feature-field feature-field-full">Demo Langsung / URL Web Live (opsional)<input type="url" wire:model="portfolioDemoUrl" maxlength="255" placeholder="https://contoh-project.web.app"></label>
                            @error('portfolioDemoUrl')<em class="feature-field-error">{{ $message }}</em>@enderror
                            <div class="feature-field feature-field-full">
                                <span>Thumbnail / Mockup Utama <b style="color:#d94848">*</b></span>
                                <div class="portfolio-visual-upload">
                                    <strong>Unggah gambar utama proyek</strong>
                                    <small>Rasio 16:9 disarankan. PNG, JPG, JPEG, WebP maksimal 5 MB.</small>
                                    <input type="file" wire:model="portfolioThumbnail" accept="image/png,image/jpeg,image/webp">
                                    @if($portfolioThumbnail)
                                        <div class="portfolio-cover-preview"><img src="{{ $portfolioThumbnail->temporaryUrl() }}" alt="Pratinjau thumbnail portofolio"><small>{{ $portfolioThumbnail->getClientOriginalName() }}</small></div>
                                    @elseif($editingPortfolioThumbnailPath && $editingPortfolioId)
                                        <div class="portfolio-cover-preview"><img src="{{ route('student.portfolio.thumbnail', ['portfolio' => $editingPortfolioId]) }}" alt="Thumbnail portofolio saat ini"><small>Gambar yang saat ini tersimpan</small></div>
                                    @else
                                        <small>Belum ada gambar dipilih. Gambar ini akan menjadi cover halaman publik portofolio.</small>
                                    @endif
                                </div>
                                @error('portfolioThumbnail')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </div>
                            <div class="feature-field feature-field-full">
                                <span>Cuplikan Antarmuka / Galeri Tambahan (opsional)</span>
                                <div class="portfolio-visual-upload">
                                    <strong>Unggah hingga 4 screenshot tambahan</strong>
                                    <small>PNG, JPG, JPEG, WebP maksimal 5 MB per gambar.</small>
                                    <input type="file" wire:model="portfolioGalleryImages" accept="image/png,image/jpeg,image/webp" multiple>
                                    @if(count($portfolioGalleryImages))
                                        <div class="portfolio-gallery-preview">
                                            @foreach($portfolioGalleryImages as $galleryImage)
                                                <img src="{{ $galleryImage->temporaryUrl() }}" alt="Pratinjau gambar galeri">
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                @error('portfolioGalleryImages')<em class="feature-field-error">{{ $message }}</em>@enderror
                                @error('portfolioGalleryImages.*')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </div>
                            <label class="feature-field feature-field-full">Dokumen Laporan / Uji Usabilitas (opsional)<input type="file" wire:model="portfolioReport" accept="application/pdf"><small>PDF maksimal 10 MB.</small>@if($portfolioReport)<small>{{ $portfolioReport->getClientOriginalName() }}</small>@endif</label>
                            @error('portfolioReport')<em class="feature-field-error">{{ $message }}</em>@enderror
                        </div>
                    @else
                        <div class="portfolio-review-preview">
                            <div class="portfolio-cover-preview">
                                @if($portfolioThumbnail)
                                    <img src="{{ $portfolioThumbnail->temporaryUrl() }}" alt="Pratinjau cover proyek">
                                @elseif($editingPortfolioThumbnailPath && $editingPortfolioId)
                                    <img src="{{ route('student.portfolio.thumbnail', ['portfolio' => $editingPortfolioId]) }}" alt="Cover proyek saat ini">
                                @else
                                    <div class="portfolio-record-cover-empty">POLAR<br>PORTOFOLIO PROYEK</div>
                                @endif
                            </div>
                            <div class="feature-info-box"><strong>Periksa kembali sebelum dikirim</strong><p><b>Judul:</b> {{ $portfolioTitle }}</p><p><b>Kategori:</b> {{ $portfolioCategory }}</p><p><b>Jenis:</b> {{ $portfolioExecutionType }}</p><p><b>Klien:</b> {{ $portfolioClient ?: '—' }}</p><p><b>Ringkasan:</b> {{ $portfolioSummary }}</p><p><b>Peran:</b> {{ $portfolioResponsibilities }}</p><p><b>Tools:</b> {{ $portfolioTechStack }}</p><p><b>GitHub:</b> {{ $portfolioGithubUrl ?: '—' }}</p><p><b>Figma:</b> {{ $portfolioFigmaUrl ?: '—' }}</p><p><b>Thumbnail:</b> {{ $portfolioThumbnail?->getClientOriginalName() ?: ($editingPortfolioThumbnailPath ? 'Menggunakan gambar tersimpan' : 'Belum dipilih') }}</p><p><b>Gambar galeri baru:</b> {{ count($portfolioGalleryImages) }}</p></div>
                        </div>
                        <p class="muted small-text" style="margin-top:12px">{{ $portfolioUpdateMode ? 'Pembaruan akan langsung menggantikan versi portofolio yang tampil ke publik.' : 'Saat diterbitkan, portofolio langsung berstatus Publik dan dapat dilihat oleh orang lain.' }}</p>
                    @endif

                    <div class="feature-form-footer">
                        <div class="button-group">
                            @unless($portfolioUpdateMode)<button type="button" class="button button-soft" wire:click="savePortfolioDraft" wire:loading.attr="disabled" wire:target="savePortfolioDraft">Simpan Draft</button>@endunless
                            @if($portfolioStep > 1)<button type="button" class="button button-soft" wire:click="previousPortfolioStep">← Kembali</button>@endif
                        </div>
                        <div class="button-group">
                            @if($portfolioStep < 4)
                                <button type="button" class="button button-primary" wire:click="nextPortfolioStep" wire:loading.attr="disabled" wire:target="nextPortfolioStep">Lanjut →</button>
                            @else
                                <button type="button" class="button button-primary" wire:click="submitPortfolio" wire:loading.attr="disabled" wire:target="submitPortfolio"><span wire:loading.remove wire:target="submitPortfolio">{{ $portfolioUpdateMode ? 'Simpan &amp; Terbitkan Pembaruan' : 'Terbitkan Portofolio' }}</span><span wire:loading wire:target="submitPortfolio">Mengirim...</span></button>
                            @endif
                        </div>
                    </div>
                </section>
            @else
                @if(count($portfolios) > 0)
                    <div class="feature-card-list portfolio-record-list">
                        @foreach($portfolios as $portfolio)
                            <article class="feature-record-card portfolio-record-card" wire:key="portfolio-{{ $portfolio['id_portfolio'] }}">
                                <div class="portfolio-record-layout">
                                    <div>
                                        @if(!empty($portfolio['thumbnail_available']))
                                            <img class="portfolio-record-cover" src="{{ route('student.portfolio.thumbnail', ['portfolio' => $portfolio['id_portfolio']]) }}" alt="Thumbnail {{ $portfolio['title'] }}" loading="lazy">
                                        @else
                                            <div class="portfolio-record-cover-empty">{{ $portfolio['title'] }}<br><small>Thumbnail belum diunggah</small></div>
                                        @endif
                                    </div>
                                    <div class="portfolio-record-content">
                                        <div class="between"><div class="feature-record-meta"><span class="pill pill-blue">{{ $portfolio['category'] }}</span><span class="pill {{ $portfolio['publication_status'] === 'PUBLISHED' ? 'pill-teal' : ($portfolio['publication_status'] === 'PENDING_REVIEW' ? 'pill-orange' : 'pill-blue') }}">{{ $portfolio['publication_status'] === 'PUBLISHED' ? 'Publik (Terbit)' : ($portfolio['publication_status'] === 'PENDING_REVIEW' ? 'Menunggu Kurasi' : ($portfolio['publication_status'] === 'REVISION_REQUESTED' ? 'Perlu Revisi' : 'Draft')) }}</span></div><small class="muted">{{ \Illuminate\Support\Carbon::parse($portfolio['created_at'])->format('d M Y') }}</small></div>
                                        <h3>{{ $portfolio['title'] }}</h3>
                                        <p>{{ $portfolio['client_name'] ?: $portfolio['execution_type'] }} • {{ $portfolio['period_label'] ?: 'Periode tidak diisi' }}</p>
                                        <p>{{ \Illuminate\Support\Str::limit($portfolio['summary'], 220) }}</p>
                                        <div class="feature-record-meta"><small>GitHub: {{ $portfolio['github_url'] ? 'Tersedia' : 'Belum ada' }}</small><small>Figma: {{ $portfolio['figma_url'] ? 'Tersedia' : 'Belum ada' }}</small></div>
                                        <div class="feature-record-actions">
                                            @if($portfolio['publication_status'] === 'PUBLISHED')
                                                <a class="button button-primary button-small" href="{{ route('student.portfolio.public', ['portfolio' => $portfolio['id_portfolio']]) }}">Lihat Tampilan Publik ↗</a>
                                                <button type="button" class="button button-soft button-small" wire:click="editPublishedPortfolio({{ $portfolio['id_portfolio'] }})">Edit Portofolio</button>
                                            @endif
                                            @if($portfolio['github_url'])<a class="button button-soft button-small" href="{{ $portfolio['github_url'] }}" target="_blank" rel="noopener">Repository ↗</a>@endif
                                            @if($portfolio['figma_url'])<a class="button button-soft button-small" href="{{ $portfolio['figma_url'] }}" target="_blank" rel="noopener">Figma ↗</a>@endif
                                            @if($portfolio['demo_url'])<a class="button button-soft button-small" href="{{ $portfolio['demo_url'] }}" target="_blank" rel="noopener">Demo ↗</a>@endif
                                            @if($portfolio['report_path'])<button type="button" class="button button-soft button-small" wire:click="downloadPortfolioAsset({{ $portfolio['id_portfolio'] }}, 'report')">Unduh Laporan</button>@endif
                                            @if($portfolio['publication_status'] === 'DRAFT')
                                                <button type="button" class="button button-soft button-small" wire:click="editPortfolioDraft({{ $portfolio['id_portfolio'] }})">Lanjutkan Draft</button>
                                                <button type="button" class="button button-danger button-small" wire:click="deletePortfolioDraft({{ $portfolio['id_portfolio'] }})" wire:confirm="Hapus draft portofolio ini?">Hapus Draft</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="feature-empty-state"><h3>Belum ada portofolio</h3><p>Tambahkan karya terbaikmu agar langsung dapat ditampilkan kepada calon mitra industri dan klien.</p><button class="button button-primary" wire:click="openPortfolioForm">+ Tambah Portofolio Pertama</button></div>
                @endif
            @endif
        </section>
    @else
        <div class="account-columns">
            <div class="account-main-column">
                <section class="panel-card" style="padding:22px">
                    <div class="section-heading"><div><h2>Pusat Laporan &amp; Bantuan Advokasi</h2><p class="muted">Laporkan kendala transaksi freelance, pencairan ke rekening, koordinasi dosen, konversi SKS, atau penggunaan POLAR.</p></div><button type="button" class="button button-primary" wire:click="openIssueForm">+ Buat Laporan Kendala</button></div>
                    @if($issueFormOpen)
                        <form wire:submit="submitIssueReport" class="feature-form-card">
                            <h3>Buat Laporan Kendala Baru</h3>
                            <div class="feature-form-grid">
                                <label class="feature-field">Kategori Kendala *
                                    <select wire:model="issueCategory"><option>Freelance &amp; Pencairan</option><option>Escrow &amp; Honor BNI (Legacy)</option><option>Konversi SKS SIAKAD</option><option>Scope Creep Mitra</option><option>Teknis / Akun POLAR</option><option>Lainnya</option></select>
                                    @error('issueCategory')<em class="feature-field-error">{{ $message }}</em>@enderror
                                </label>
                                <label class="feature-field">Proyek / Pesanan Terkait (opsional)
                                    <select wire:model="issueOrderId"><option value="">Tidak terkait pesanan tertentu</option>@foreach($studentOrders as $order)<option value="{{ $order['id_order'] }}">#{{ $order['id_order'] }} — {{ $order['title'] }}</option>@endforeach</select>
                                    @error('issueOrderId')<em class="feature-field-error">{{ $message }}</em>@enderror
                                </label>
                                <label class="feature-field feature-field-full">Ringkasan Kendala / Subjek Tiket *<input type="text" wire:model="issueSubject" maxlength="180" placeholder="Contoh: Status pencairan freelance belum diperbarui setelah pekerjaan disetujui">@error('issueSubject')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                                <label class="feature-field feature-field-full">Kronologi &amp; Rincian Masalah *<textarea wire:model="issueChronology" rows="6" maxlength="5000" placeholder="Tuliskan kronologi secara runtut: waktu kejadian, kendala yang dihadapi, langkah yang telah dilakukan, dan dampak terhadap penyelesaian MBKM."></textarea><small>Minimal 30 karakter, maksimal 5.000 karakter.</small>@error('issueChronology')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                                <label class="feature-field feature-field-full">Lampiran Dokumen / Bukti (opsional)<input type="file" wire:model="issueAttachment" accept="application/pdf,image/png,image/jpeg,.doc,.docx"><small>PDF, PNG, JPG, DOC, DOCX maksimal 10 MB.</small>@if($issueAttachment)<small>Dipilih: {{ $issueAttachment->getClientOriginalName() }}</small>@endif @error('issueAttachment')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            </div>
                            <div class="feature-form-footer"><button type="button" class="button button-soft" wire:click="closeIssueForm">Batal</button><button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="submitIssueReport"><span wire:loading.remove wire:target="submitIssueReport">Kirim Laporan Advokasi</span><span wire:loading wire:target="submitIssueReport">Mengirim...</span></button></div>
                        </form>
                    @endif
                </section>
                <section class="panel-card" style="padding:22px">
                    <div class="section-heading"><div><h2>Riwayat Tiket Laporan</h2><p class="muted">Pantau status penanganan laporan yang kamu kirim.</p></div><span class="pill pill-blue">{{ count($issueReports) }} Tiket</span></div>
                    @if(count($issueReports))
                        <div class="feature-card-list">
                            @foreach($issueReports as $report)
                                <article class="feature-record-card">
                                    <div class="between"><span class="feature-ticket-code">{{ $report['ticket_code'] }}</span><span class="pill {{ $report['status'] === 'RESOLVED' ? 'pill-teal' : ($report['status'] === 'IN_PROGRESS' ? 'pill-blue' : 'pill-orange') }}">{{ $report['status'] === 'RESOLVED' ? 'Selesai Ditangani' : ($report['status'] === 'IN_PROGRESS' ? 'Dalam Proses' : 'Menunggu Penanganan') }}</span></div>
                                    <h3>{{ $report['subject'] }}</h3><p>{{ $report['category'] }} • {{ \Illuminate\Support\Carbon::parse($report['submitted_at'])->format('d M Y H:i') }}</p><p>{{ \Illuminate\Support\Str::limit($report['chronology'], 300) }}</p>
                                    @if($report['attachment_path'])<button type="button" class="button button-soft button-small" wire:click="downloadIssueAttachment({{ $report['id_report'] }})">Unduh Lampiran</button>@endif
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="feature-empty-state"><h3>Belum ada tiket laporan</h3><p>Jika ada kendala proyek, transaksi, atau administrasi MBKM, buat laporan melalui formulir di atas.</p></div>
                    @endif
                </section>
            </div>
            <aside class="account-side-column">
                <section class="panel-card" style="padding:20px"><h2>Jaminan Perlindungan Hak Mahasiswa</h2><p class="muted small-text">Setiap laporan akan tersimpan dengan nomor tiket agar dapat ditindaklanjuti oleh petugas yang berwenang.</p><ul class="small-text"><li>Catat kronologi dan waktu kejadian.</li><li>Lampirkan bukti yang relevan tanpa membagikan kata sandi atau OTP.</li><li>Gunakan laporan untuk sengketa kontrak, kendala transaksi, dan kendala administrasi.</li></ul><div class="feature-info-box">Laporan pada tahap ini tersimpan di POLAR. Integrasi eskalasi langsung ke BAAK atau Bank belum diaktifkan.</div></section>
            </aside>
        </div>
    @endif
    <p class="demo-note">Pesanan dan riwayat transaksi menggabungkan data layanan POLAR lama (orders/payments) dengan Freelance Marketplace (student_freelance_marketplace_orders/payments). Status pembayaran Midtrans dan status pencairan ke rekening ditampilkan terpisah. Pencairan dinyatakan berhasil setelah transfer bank benar-benar dikonfirmasi admin dan referensinya tercatat.</p>
</div>
