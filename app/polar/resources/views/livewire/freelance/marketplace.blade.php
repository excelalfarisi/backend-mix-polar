@php
    $selectedService = $selectedServiceId && $tablesReady
        ? \Illuminate\Support\Facades\DB::table('student_freelance_services')->where('id_service', $selectedServiceId)->first()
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
        .fm-brief{overflow-wrap:anywhere;word-break:break-word;white-space:pre-wrap}
    </style>
    <div class="fm-heading">
        <div>
            <span class="fm-eyebrow">POLAR • MARKETPLACE FREELANCE</span>
            <h1>Jasa Freelance Mahasiswa</h1>
            <p>Temukan keahlian mahasiswa, pesan layanan, dan selesaikan pembayaran melalui Midtrans Snap tanpa meninggalkan POLAR.</p>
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
                            <span class="fm-avatar">{{ collect(preg_split('/\s+/', trim($service['student_name'] ?: $service['full_name'] ?: 'M')))->filter()->take(2)->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
                            <div><strong>{{ $service['student_name'] ?: $service['full_name'] ?: 'Mahasiswa POLAR' }}</strong><small>Mahasiswa POLAR</small></div>
                        </div>
                        <h2>{{ $service['title'] }}</h2>
                        <p class="fm-description" title="{{ $service['description'] }}">{{ \Illuminate\Support\Str::limit($service['description'], 180) }}</p>
                        <div class="fm-service-meta"><span>◷ {{ $service['delivery_days'] }} hari pengerjaan</span><span>↻ {{ $service['revision_count'] }} revisi</span></div>
                        <div class="fm-service-foot">
                            <div><small>Harga jasa</small><strong>Rp {{ number_format((float) $service['price'], 0, ',', '.') }}</strong></div>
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
                        <div class="fm-service-meta"><span>◷ {{ $service['delivery_days'] }} hari</span><span>↻ {{ $service['revision_count'] }} revisi</span></div>
                        <div class="fm-service-foot">
                            <div><small>Harga jasa</small><strong>Rp {{ number_format((float) $service['price'], 0, ',', '.') }}</strong></div>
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
        @elseif($activeTab === 'orders')
            <div class="fm-section-head"><div><h2>Pesanan Marketplace</h2><p>Pesanan sebagai pemesan maupun mahasiswa penyedia jasa. Status lunas hanya berubah setelah webhook Midtrans diverifikasi.</p></div></div>
            <section class="fm-order-list" wire:poll.15s>
                @forelse($orders as $order)
                    <article class="fm-order-card" wire:key="market-order-{{ $order['id_marketplace_order'] }}">
                        <div class="fm-order-main">
                            <div class="fm-order-top">
                                <span class="fm-order-code">{{ $order['order_code'] }}</span>
                                <span class="fm-status {{ in_array($order['status'], ['IN_PROGRESS','SUBMITTED_FOR_REVIEW','REVISION_REQUESTED','COMPLETED'], true) ? 'is-active' : '' }}">{{ str_replace('_', ' ', $order['status']) }}</span>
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
                                <span>Target: {{ \Illuminate\Support\Carbon::parse($order['deadline'])->format('d M Y') }}</span>
                                <span>{{ $order['is_buyer'] ? 'Kamu sebagai pemesan' : 'Kamu sebagai penyedia jasa' }}</span>
                                <span>Revisi: {{ (int) ($order['revision_count_used'] ?? 0) }}/{{ (int) ($order['revision_limit'] ?? 0) }}</span>
                            </div>
                        </div>
                        <div class="fm-order-side">
                            <small>Total pesanan</small><strong>Rp {{ number_format((float) $order['amount'], 0, ',', '.') }}</strong>
                            @if($buyer['type'] === 'STUDENT' && $order['is_seller'] && $order['status'] === 'REQUESTED')
                                <span class="fm-muted-note">Permintaan baru. Tinjau brief sebelum menerima.</span>
                                <button type="button" class="fm-primary" wire:click="acceptOrder({{ $order['id_marketplace_order'] }})" wire:loading.attr="disabled" wire:target="acceptOrder({{ $order['id_marketplace_order'] }})">Terima Permintaan</button>
                                <button type="button" class="fm-danger" wire:click="rejectOrder({{ $order['id_marketplace_order'] }})" wire:confirm="Tolak permintaan jasa ini?" wire:loading.attr="disabled" wire:target="rejectOrder({{ $order['id_marketplace_order'] }})">Tolak</button>
                            @elseif($order['is_buyer'] && $order['status'] === 'REQUESTED')
                                <span class="fm-muted-note">Menunggu mahasiswa meninjau dan menerima permintaan. Tagihan belum dibuat.</span>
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
                            @elseif($order['is_buyer'] && $order['status'] === 'SUBMITTED_FOR_REVIEW')
                                <span class="fm-muted-note">Mahasiswa telah mengirim hasil. Periksa hasil sebelum menyetujui.</span>
                                <button type="button" class="fm-primary" wire:click="approveDelivery({{ $order['id_marketplace_order'] }})" wire:confirm="Setujui hasil ini dan tandai pesanan selesai?">Setujui &amp; Selesaikan</button>
                                @if((int) ($order['revision_count_used'] ?? 0) < (int) ($order['revision_limit'] ?? 0))
                                    <button type="button" class="fm-secondary" wire:click="openRevisionForm({{ $order['id_marketplace_order'] }})">Minta Revisi</button>
                                @endif
                            @elseif($order['is_seller'] && $buyer['type'] === 'STUDENT' && $order['status'] === 'SUBMITTED_FOR_REVIEW')
                                <span class="fm-muted-note">Hasil sudah dikirim. Menunggu pemesan memeriksa dan menyetujui.</span>
                            @elseif($order['is_buyer'] && $order['status'] === 'REVISION_REQUESTED')
                                <span class="fm-muted-note">Permintaan revisi sudah dikirim. Menunggu mahasiswa mengirim ulang hasil.</span>
                            @elseif($order['status'] === 'COMPLETED')
                                <span class="fm-muted-note">Pekerjaan disetujui pemesan.</span>
                                <small>Status pencairan</small><strong>{{ str_replace('_', ' ', $order['payout_status'] ?? 'MENUNGGU PEMROSESAN') }}</strong>
                            @elseif($order['status'] === 'DECLINED')
                                <span class="fm-muted-note">Mahasiswa menolak permintaan ini. Tidak ada tagihan pembayaran.</span>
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
                    <label>Harga (Rupiah)<input type="number" min="10000" step="1" wire:model="servicePrice" placeholder="250000">@error('servicePrice')<small>{{ $message }}</small>@enderror</label>
                    <label>Waktu pengerjaan (hari)<input type="number" min="1" max="90" wire:model="serviceDeliveryDays">@error('serviceDeliveryDays')<small>{{ $message }}</small>@enderror</label>
                    <label>Jumlah revisi<input type="number" min="0" max="20" wire:model="serviceRevisionCount">@error('serviceRevisionCount')<small>{{ $message }}</small>@enderror</label>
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
                    <div class="fm-selected-service"><strong>{{ $selectedService->title }}</strong><span>Rp {{ number_format((float) $selectedService->price, 0, ',', '.') }}</span></div>
                @endif
                <form wire:submit="placeOrder" class="fm-form">
                    <label class="fm-span-2">Brief pekerjaan / kebutuhan<textarea rows="5" wire:model="orderBrief" placeholder="Jelaskan kebutuhan, referensi, konten, dan hasil yang kamu harapkan..."></textarea>@error('orderBrief')<small>{{ $message }}</small>@enderror</label>
                    <label>Target selesai<input type="date" min="{{ now()->addDay()->toDateString() }}" wire:model="orderDeadline">@error('orderDeadline')<small>{{ $message }}</small>@enderror</label>
                    <div class="fm-payment-note fm-span-2">Permintaan dikirim dulu kepada mahasiswa. Jika mahasiswa menerima, tagihan akan muncul di Pesanan & Transaksi dan kamu dapat membayar melalui Midtrans Snap Popup.</div>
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
</div>
