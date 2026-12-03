<div class="client-page-stack">
    <div id="polar-payment-message" class="client-alert" role="status" aria-live="polite" hidden></div>
    @if(session('payment_error'))<div class="client-alert client-support-error" role="alert">{{ session('payment_error') }}</div>@endif
    @if(session('payment_notice'))<div class="client-alert" role="status">{{ session('payment_notice') }}</div>@endif
    <div class="client-page-heading"><div><span class="client-eyebrow">PORTAL KLIEN <i>•</i> KEUANGAN</span><h1>Pesanan &amp; Transaksi Keuangan Klien</h1><p>Kelola mutasi pembayaran proyek mahasiswa vokasi, pantau status pesanan, dan unduh bukti transaksi yang tersedia.</p></div><span class="client-escrow-status"><x-polar-icon name="shield"/> Catatan pembayaran POLAR</span></div>
    <section class="client-stats-grid client-stats-four"><article class="client-stat-card"><small>Saldo Escrow Tercatat</small><strong>Rp {{ number_format($totals['escrow'],0,',','.') }}</strong><span class="client-stat-note">Status held / escrowed</span></article><article class="client-stat-card"><small>Pembayaran Selesai</small><strong>Rp {{ number_format($totals['paid'],0,',','.') }}</strong><span class="client-stat-note">Status paid / settled</span></article><article class="client-stat-card"><small>Menunggu Pembayaran</small><strong>Rp {{ number_format($totals['waiting'],0,',','.') }}</strong><span class="client-stat-note">Status pending</span></article><article class="client-stat-card"><small>Total Transaksi</small><strong>{{ $totals['count'] }}</strong><span class="client-stat-note">Terhubung ke pesanan klien</span></article></section>
    <nav class="client-quick-tabs"><button class="{{ $activeTab === 'history' ? 'selected' : '' }}" wire:click="setTab('history')">Riwayat Transaksi Keuangan</button><button class="{{ $activeTab === 'waiting' ? 'selected' : '' }}" wire:click="setTab('waiting')">Tagihan Menunggu Pembayaran</button><button class="{{ $activeTab === 'accounts' ? 'selected' : '' }}" wire:click="setTab('accounts')">Rekening Penampung &amp; Refund</button></nav>
    @if($pendingOffers->isNotEmpty())<section class="client-panel"><div class="client-section-heading"><div><h2>Penawaran Menunggu Respons Mahasiswa</h2><p>Penawaran baru belum menjadi pesanan sampai mahasiswa menerima.</p></div><span class="client-status-pill">{{ $pendingOffers->count() }} Pending</span></div><div class="client-order-list">@foreach($pendingOffers as $offer)<article class="client-order-row"><span class="client-order-icon"><x-polar-icon name="send"/></span><div class="client-order-info"><small>#OFFER-{{ $offer->id_offer }} · MENUNGGU RESPONS</small><strong>{{ $offer->title }}</strong><span>Mahasiswa: {{ $offer->student_name ?: $offer->full_name ?: 'Mahasiswa POLAR' }} · Tenggat {{ $offer->deadline ? \Carbon\Carbon::parse($offer->deadline)->format('d M Y') : 'Belum ditentukan' }}</span></div><div class="client-order-value"><strong>Rp {{ number_format((float)$offer->price,0,',','.') }}</strong><span>Menunggu</span></div></article>@endforeach</div></section>@endif
    @if($activeTab === 'accounts')
        <section class="client-panel"><h2>Informasi Rekening Penampung Escrow</h2><p class="client-muted">Pilihan rekening atau kanal pembayaran pada layar ini merupakan informasi metode. Status transaksi tetap mengikuti konfirmasi gateway yang terhubung di sistem POLAR.</p><div class="client-payment-methods"><article><strong>BNI Virtual Account POLAR</strong><span>Metode pembayaran sesuai kebijakan Escrow BNI.</span><em>Periksa nomor VA pada tagihan aktif sebelum melakukan transfer.</em></article><article><strong>QRIS / Transfer Bank</strong><span>Kanal pembayaran alternatif.</span><em>Ketersediaan mengikuti integrasi payment gateway.</em></article></div><a href="{{ route('client.account') }}" wire:navigate class="client-btn client-btn-soft">Kelola preferensi akun</a></section>
    @else
        <section class="client-panel"><div class="client-section-heading"><div><h2>Buku Besar Transaksi</h2><p>Data transaksi ditampilkan berdasarkan pesanan yang dimiliki klien ini.</p></div><div class="client-heading-actions"><input class="client-small-search" wire:model.live.debounce.300ms="search" placeholder="Cari proyek / mahasiswa..."><button class="client-btn client-btn-dark" wire:click="downloadTransactions"><x-polar-icon name="file-check"/> Unduh Rekap CSV</button></div></div><div class="client-table-wrap"><table class="client-table"><thead><tr><th>Waktu</th><th>Uraian &amp; Mahasiswa</th><th>Nominal</th><th>Status</th><th>Referensi</th></tr></thead><tbody>@forelse($payments as $payment)<tr><td>{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d M Y H:i') : ($payment->created_at ? \Carbon\Carbon::parse($payment->created_at)->format('d M Y H:i') : 'Belum tersedia') }}</td><td><strong>{{ $payment->order_title }}</strong><small>{{ $payment->student_name ?: 'Mahasiswa POLAR' }}</small></td><td><strong>Rp {{ number_format((float)$payment->amount,0,',','.') }}</strong><small>{{ $payment->payment_method ?? 'Metode belum dicatat' }}</small></td><td><span class="client-status-pill">{{ $payment->status }}</span></td><td>{{ $payment->gateway_transaction_id ?? '—' }}@if(in_array(strtoupper((string) $payment->status), ['PENDING','WAITING_PAYMENT']) || in_array(strtoupper((string) ($payment->order_status ?? '')), ['WAITING_CONFIRMATION','WAITING_PAYMENT','PENDING_PAYMENT']))<button type="button" class="client-btn client-btn-soft" wire:click="refreshLegacyPaymentStatus({{ $payment->id_order }})" wire:loading.attr="disabled" wire:target="refreshLegacyPaymentStatus({{ $payment->id_order }})">Periksa Status</button>@endif</td></tr>@empty<tr><td colspan="5">Belum ada transaksi pada kategori ini.</td></tr>@endforelse</tbody></table></div><div class="client-pagination">@if(method_exists($payments, 'links')){{ $payments->links() }}@endif</div></section>
    @endif
    @if(isset($marketplaceOrders) && $marketplaceOrders->isNotEmpty())
    <section class="client-panel" wire:poll.15s>
        <div class="client-section-heading"><div><h2>Pesanan Jasa Marketplace Mahasiswa</h2><p>Data ini berasal dari katalog jasa terbaru mahasiswa POLAR, bukan katalog legacy gigs.</p></div><span class="client-status-pill">{{ $marketplaceOrders->count() }} Pesanan</span></div>
        <div class="client-order-list">
            @foreach($marketplaceOrders as $marketOrder)
                @php($marketPaymentStatus = strtoupper((string) ($marketOrder->payment_status ?? 'PENDING')))
                <article class="client-order-row">
                    <span class="client-order-icon"><x-polar-icon name="briefcase"/></span>
                    <div class="client-order-info">
                        <small>{{ $marketOrder->order_code }} · {{ str_replace('_', ' ', $marketOrder->status) }}</small>
                        <strong>{{ $marketOrder->service_title }}</strong>
                        <span>Penyedia jasa: {{ $marketOrder->student_name ?: $marketOrder->full_name ?: 'Mahasiswa POLAR' }} · Tenggat {{ $marketOrder->deadline ? \Carbon\Carbon::parse($marketOrder->deadline)->format('d M Y') : 'Belum ditentukan' }}</span>
                        <span>Status pembayaran: <strong>{{ $marketPaymentStatus }}</strong></span>
                    </div>
                    <div class="client-order-value">
                        <strong>Rp {{ number_format((float) $marketOrder->amount, 0, ',', '.') }}</strong>
                        <button type="button" class="client-btn client-btn-soft" wire:click="openMarketplaceOrderChat({{ $marketOrder->id_marketplace_order }})" wire:loading.attr="disabled" wire:target="openMarketplaceOrderChat({{ $marketOrder->id_marketplace_order }})">✉ Chat Mahasiswa</button>
                        @if($marketPaymentStatus === 'PAID' || in_array($marketOrder->status, ['IN_PROGRESS','COMPLETED'], true))
                            <span class="client-status-pill">Terverifikasi</span>
                        @elseif($marketOrder->status === 'WAITING_PAYMENT')
                            <button type="button" class="client-btn client-btn-dark" data-marketplace-checkout data-checkout-url="{{ route('client.freelance.checkout', ['order' => $marketOrder->id_marketplace_order]) }}">Bayar Sekarang</button>
                            <button type="button" class="client-btn client-btn-soft" wire:click="refreshMarketplacePaymentStatus({{ $marketOrder->id_marketplace_order }})" wire:loading.attr="disabled" wire:target="refreshMarketplacePaymentStatus({{ $marketOrder->id_marketplace_order }})">Periksa Status</button>
                        @else
                            <span>{{ str_replace('_', ' ', $marketOrder->status) }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
    @endif

    <section class="client-panel" wire:poll.20s><div class="client-section-heading"><div><h2>Pesanan &amp; Status Milestone</h2><p>Tagihan baru tersedia setelah mahasiswa menerima penawaran.</p></div></div><div class="client-order-list">@forelse($orders as $order)
        @php($paymentStatus = strtoupper((string)($order->payment_status ?? '')))
        @php($isPaid = in_array($paymentStatus, ['PAID','SUCCESS','SETTLEMENT','COMPLETED'], true))
        <article class="client-order-row"><span class="client-order-icon"><x-polar-icon name="file-check"/></span><div class="client-order-info"><small>#ORD-{{ $order->id_order }} · {{ str_replace('_',' ',$order->status) }}</small><strong>{{ $order->order_title }}</strong><span>{{ $order->student_name ?: $order->full_name ?: 'Mahasiswa' }} · Deadline {{ $order->deadline ? \Carbon\Carbon::parse($order->deadline)->format('d M Y') : 'Belum ditentukan' }}</span><span>Status pembayaran: {{ $paymentStatus !== '' ? $paymentStatus : 'Belum ada tagihan' }}</span></div><div class="client-order-value"><strong>Rp {{ number_format((float)$order->price,0,',','.') }}</strong>
            <button type="button" class="client-btn client-btn-soft" wire:click="openLegacyOrderChat({{ $order->id_order }})" wire:loading.attr="disabled" wire:target="openLegacyOrderChat({{ $order->id_order }})">✉ Chat Mahasiswa</button>
            @if($isPaid)<span class="client-status-pill">Pembayaran berhasil</span>
                @if(in_array(strtoupper((string)$order->status), ['WAITING_CONFIRMATION','WAITING_PAYMENT','PENDING_PAYMENT'], true))
                    <button type="button" class="client-btn client-btn-soft" wire:click="refreshLegacyPaymentStatus({{ $order->id_order }})" wire:loading.attr="disabled" wire:target="refreshLegacyPaymentStatus({{ $order->id_order }})">Sinkronkan Status Pesanan</button>
                @endif
            @elseif(in_array(strtoupper((string)$order->status), ['WAITING_CONFIRMATION','WAITING_PAYMENT','PENDING_PAYMENT'], true))<button
                type="button"
                class="client-btn client-btn-dark"
                data-midtrans-checkout
                data-checkout-url="{{ route('client.payments.checkout', ['order' => $order->id_order]) }}"
            >Bayar Sekarang</button>
            <button type="button" class="client-btn client-btn-soft" wire:click="refreshLegacyPaymentStatus({{ $order->id_order }})" wire:loading.attr="disabled" wire:target="refreshLegacyPaymentStatus({{ $order->id_order }})">Periksa Status</button>
            @else<span>{{ str_replace('_',' ',$order->status) }}</span>@endif
        </div></article>
    @empty<div class="client-empty">Belum ada pesanan yang tercatat. Penawaran yang masih menunggu jawaban mahasiswa akan tampil pada bagian atas halaman ini.</div>@endforelse</div></section>
</div>
