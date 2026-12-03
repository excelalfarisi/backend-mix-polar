<div class="page-stack">
    <style>
        .project-bookmark-button{width:34px;height:34px;border:1px solid #e4eaf3;border-radius:9px;background:#fff;color:#64748b;display:grid;place-items:center;cursor:pointer;transition:background .15s,color .15s,border-color .15s}
        .project-bookmark-button:hover{background:#f2f5fa;border-color:#cbd5e1}
        .project-bookmark-button.saved{color:#001428;background:#eef3fb;border-color:#001428}
        .project-bookmark-button.saved svg{fill:#001428;stroke:#001428}
        .project-bookmark-button svg{width:18px;height:18px}
    </style>
    <div class="page-heading-row">
        <div>
            <span class="eyebrow">PORTAL FREELANCE &amp; MBKM <i>•</i> Politeknik Negeri Lampung</span>
            <h1 class="page-title">Proyek Saya</h1>
            <p class="muted">Pantau pesanan jasa freelance yang sedang kamu kerjakan</p>
        </div>
        <a href="{{ route('student.project-history') }}" wire:navigate class="soft-link-button">
            Riwayat Proyek <x-polar-icon name="arrow" />
        </a>
    </div>

    @if ($notice)
        <div class="notice-banner" role="status">
            {{ $notice }}
            <button type="button" wire:click="$set('notice', '')" aria-label="Tutup notifikasi">×</button>
        </div>
    @endif

    <div class="project-toolbar">
        <div class="project-tabs">
            <button type="button" class="project-tab {{ $activeTab === 'active' ? 'active' : '' }}" wire:click="setTab('active')">
                Sedang Aktif <b>{{ $activeCount }}</b>
            </button>
            <button type="button" class="project-tab {{ $activeTab === 'waiting' ? 'active' : '' }}" wire:click="setTab('waiting')">
                Menunggu Respons / Pembayaran <b>{{ $waitingCount }}</b>
            </button>
            <button type="button" class="project-tab {{ $activeTab === 'all' ? 'active' : '' }}" wire:click="setTab('all')">
                Semua Pengajuan <b>{{ $allCount }}</b>
            </button>
        </div>

        <div class="income-card">
            <span class="wallet-large"><x-polar-icon name="wallet" size="23" /></span>
            <span><small>Estimasi Pendapatan Aktif</small><strong>{{ $activeIncomeLabel }}</strong></span>
            <em>Nilai proyek aktif</em>
        </div>
    </div>

    <section class="project-list-grid" wire:poll.20s>
        @forelse ($visibleProjects as $project)
            @php
                // order_id adalah primary key numerik dari orders.id_order.
                // id tetap dipakai sebagai kode proyek untuk label kartu.
                $orderId = $project['order_id'] ?? null;
            @endphp

            <article class="project-card-large" wire:key="project-card-{{ $orderId ?? $loop->index }}">
                <div class="between">
                    <span class="status-pill {{ $project['status'] === 'Berjalan' ? 'status-running' : ($project['status'] === 'Perlu Revisi' ? 'status-revision' : 'status-waiting') }}">
                        {{ $project['status'] }}
                    </span>
                    <div class="between">
                        <span class="id-pill">ID: #{{ $project['id'] }}</span>
                        @if ($orderId)
                            <button type="button"
                                class="project-bookmark-button {{ in_array((int) $orderId, $savedProjectIds, true) ? 'saved' : '' }}"
                                wire:click="toggleSaveProject({{ $orderId }})"
                                aria-label="{{ in_array((int) $orderId, $savedProjectIds, true) ? 'Hapus proyek dari simpanan' : 'Simpan proyek' }}"
                                aria-pressed="{{ in_array((int) $orderId, $savedProjectIds, true) ? 'true' : 'false' }}"
                                title="{{ in_array((int) $orderId, $savedProjectIds, true) ? 'Tersimpan — klik untuk menghapus' : 'Simpan proyek' }}">
                                <x-polar-icon name="bookmark" />
                            </button>
                        @endif
                    </div>
                </div>

                <h2>{{ $project['title'] }}</h2>
                <p class="client-line">◉ {{ !empty($project['is_marketplace']) ? 'Pemesan:' : 'Klien:' }} <strong>{{ $project['client'] }}</strong></p>
                @if(!empty($project['is_marketplace']))
                    <p class="muted">Pembayaran marketplace: <strong>{{ str_replace('_', ' ', $project['payment_status'] ?? 'PENDING') }}</strong></p>
                @endif

                @if ($project['status'] === 'Berjalan')
                    @if ($project['has_progress'])
                        <div class="progress-box large-progress">
                            <div class="between"><span>Progres Pengerjaan</span><b>{{ $project['stage'] }} ({{ $project['progress'] }}%)</b></div>
                            <div class="progress-track"><span style="width: {{ $project['progress'] }}%"></span></div>
                        </div>
                    @else
                        <div class="progress-box large-progress"><span>Progres Pengerjaan</span><strong>Belum diperbarui oleh PIC proyek</strong></div>
                    @endif
                    <div class="project-due-box">
                        <div><span>▢ Tenggat:</span> <strong>{{ $project['deadline'] }}</strong></div>
                        <b>{{ $project['amount'] }}</b>
                    </div>

                    {{-- Detail status IN_PROGRESS belum memiliki layar khusus pada desain yang dikirim. --}}
                    @if (!empty($project['is_marketplace']))
                        <a href="{{ route('student.freelance', ['tab' => 'orders']) }}" wire:navigate class="button button-soft button-wide">◉ Lihat Pesanan Marketplace</a>
                    @elseif ($orderId)
                        <a href="{{ route('student.project-detail', ['order' => $orderId]) }}" wire:navigate class="button button-soft button-wide">◉ Detail Proyek</a>
                    @else
                        <button type="button" class="button button-soft button-wide" disabled title="ID pesanan belum dikirim dari Projects.php">◉ Detail Proyek</button>
                    @endif

                @elseif ($project['status'] === 'Perlu Revisi')
                    <div class="project-due-box">
                        <div><span>▣ Tenggat:</span> <strong>{{ $project['deadline'] }}</strong></div>
                        <b>{{ $project['amount'] }}</b>
                    </div>
                    <div class="feedback-note large-feedback">ⓘ <strong>Catatan klien:</strong> {{ $project['feedback'] !== '' ? $project['feedback'] : 'Belum ada catatan revisi yang tersimpan.' }}</div>

                    @if (!empty($project['is_marketplace']))
                        <a href="{{ route('student.freelance', ['tab' => 'orders']) }}" wire:navigate class="button button-primary button-wide">☷ Lihat Pesanan Marketplace</a>
                    @elseif ($orderId)
                        <a href="{{ route('student.project-detail', ['order' => $orderId]) }}" wire:navigate class="button button-primary button-wide">☷ Lihat Feedback &amp; Revisi</a>
                    @else
                        <button type="button" class="button button-primary button-wide" disabled title="ID pesanan belum dikirim dari Projects.php">☷ Lihat Feedback &amp; Revisi</button>
                    @endif

                @else
                    <div class="project-due-box">
                        <div><span>Status:</span> <strong>{{ $project['stage'] }}</strong></div>
                        <b>{{ $project['amount'] }}</b>
                    </div>
                    @if (!empty($project['is_marketplace']))
                        @if (in_array(($project['marketplace_order_status'] ?? ''), ['REQUESTED', 'NEGOTIATING', 'AGREEMENT_LOCKED'], true))
                            <a href="{{ route('student.freelance', ['tab' => 'orders']) }}" wire:navigate class="button button-primary button-wide">Buka Negosiasi di Freelance</a>
                        @elseif (($project['marketplace_order_status'] ?? '') === 'WAITING_PAYMENT')
                            <button type="button" class="button button-primary button-wide" wire:click="refreshMarketplacePaymentStatus({{ $project['marketplace_order_id'] }})" wire:loading.attr="disabled" wire:target="refreshMarketplacePaymentStatus({{ $project['marketplace_order_id'] }})">Periksa Status Pembayaran</button>
                        @endif
                        <a href="{{ route('student.freelance', ['tab' => 'orders']) }}" wire:navigate class="button button-soft button-wide">Lihat Pesanan Marketplace</a>
                    @elseif ($orderId)
                        @if (($project['status_key'] ?? '') === 'WAITING_CONFIRMATION')
                            <button type="button" class="button button-primary button-wide" wire:click="refreshLegacyPaymentStatus({{ $orderId }})" wire:loading.attr="disabled" wire:target="refreshLegacyPaymentStatus({{ $orderId }})">Periksa Status Pembayaran</button>
                        @endif
                        <a href="{{ route('student.project-detail', ['order' => $orderId]) }}" wire:navigate class="button button-soft button-wide">Lihat Detail Pengajuan</a>
                    @else
                        <button type="button" class="button button-primary button-wide" disabled title="ID pesanan belum dikirim dari Projects.php">Lihat Pengajuan</button>
                    @endif
                @endif
            </article>
        @empty
            <div class="empty-state">
                <h3>Tidak ada proyek pada kategori ini</h3>
                <p>Pilih tab lainnya untuk melihat pengajuan proyek.</p>
            </div>
        @endforelse
    </section>

    <a href="{{ route('student.project-history') }}" wire:navigate class="history-card-wide">
        <span class="history-icon"><x-polar-icon name="shield" size="24" /></span>
        <span><strong>Riwayat Pengerjaan Jasa</strong><small>Arsip proyek yang telah diselesaikan</small></span>
        <b>→</b>
    </a>

    <p class="demo-note">Data proyek ditampilkan berdasarkan pesanan milik akun mahasiswa yang sedang masuk. Persentase progres hanya muncul apabila telah dicatat oleh PIC proyek; status pembayaran mengikuti catatan transaksi di database.</p>
</div>
