<div class="admin-page pir-page">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14" />
        <span>Moderasi &amp; Laporan</span><x-polar-icon name="chevron-right" size="14" />
        <strong>Laporan &amp; Komplain</strong>
        @if($selectedTicketCode)
            <x-polar-icon name="chevron-right" size="14" /><strong>{{ $selectedTicketCode }}</strong>
        @endif
    </div>

    @if (session()->has('admin-report-notice'))
        <div class="pir-flash"><x-polar-icon name="check-circle" size="18" /> <span>{{ session('admin-report-notice') }}</span></div>
    @endif

    @if ($selectedTicketCode)
        @php
            $selectedStatus = strtoupper((string) ($selectedReport['status'] ?? 'OPEN'));
            $selectedBucket = in_array($selectedStatus, ['RESOLVED','CLOSED','COMPLETED','DONE'], true) ? 'resolved' : (in_array($selectedStatus, ['IN_PROGRESS','PROCESSING','UNDER_REVIEW','IN_REVIEW','ON_PROGRESS'], true) ? 'progress' : 'open');
            $selectedPriority = strtoupper((string) ($selectedReport['priority'] ?? 'NORMAL'));
        @endphp
        <div class="pir-detail-toolbar">
            <button type="button" class="pir-back-button" wire:click="closeDetail"><x-polar-icon name="arrow" size="17" /> Kembali ke daftar laporan</button>
            <span class="pir-detail-context"><x-polar-icon name="shield" size="15" /> Panel penanganan Admin</span>
        </div>

        <section class="pir-detail-hero">
            <div class="pir-detail-hero-main">
                <div class="pir-overline">TIKET LAPORAN <span>{{ $selectedTicketCode }}</span></div>
                <h1>{{ $selectedReport['subject'] ?? 'Laporan Pengguna' }}</h1>
                <p>{{ $selectedReport['category'] ?? 'Laporan umum' }} <span class="pir-dot">•</span> Dikirim oleh {{ $selectedReport['reporter'] ?? 'Pengguna POLAR' }}</p>
                <div class="pir-detail-hero-tags">
                    <span class="pir-source-tag"><x-polar-icon name="user" size="14" /> {{ $selectedReport['source_label'] ?? 'Pengguna' }}</span>
                    <span class="pir-status {{ $selectedBucket }}">{{ $selectedBucket === 'resolved' ? 'Selesai' : ($selectedBucket === 'progress' ? 'Dalam Proses' : 'Belum Ditangani') }}</span>
                    <span class="pir-priority {{ strtolower($selectedPriority) }}">Prioritas {{ $selectedPriority === 'HIGH' ? 'Tinggi' : ($selectedPriority === 'LOW' ? 'Rendah' : 'Normal') }}</span>
                </div>
            </div>
            <div class="pir-detail-hero-side">
                <span class="pir-ticket-icon"><x-polar-icon name="clipboard" size="27" /></span>
                <small>WAKTU PELAPORAN</small>
                <strong>{{ !empty($selectedReport['created_at']) ? \Illuminate\Support\Carbon::parse($selectedReport['created_at'])->translatedFormat('d M Y') : 'Tanggal tidak tersedia' }}</strong>
                <span>{{ !empty($selectedReport['created_at']) ? \Illuminate\Support\Carbon::parse($selectedReport['created_at'])->format('H:i') . ' WIB' : '—' }}</span>
            </div>
        </section>

        <div class="pir-detail-grid">
            <main class="pir-detail-main-card">
                <nav class="pir-tabs" role="tablist" aria-label="Tab detail laporan">
                    <button type="button" role="tab" aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}" class="{{ $activeTab === 'overview' ? 'active' : '' }}" wire:click="switchTab('overview')"><x-polar-icon name="clipboard" size="16" /> Rincian Laporan</button>
                    <button type="button" role="tab" aria-selected="{{ $activeTab === 'response' ? 'true' : 'false' }}" class="{{ $activeTab === 'response' ? 'active' : '' }}" wire:click="switchTab('response')"><x-polar-icon name="message-square" size="16" /> Tindak Lanjut</button>
                    <button type="button" role="tab" aria-selected="{{ $activeTab === 'history' ? 'true' : 'false' }}" class="{{ $activeTab === 'history' ? 'active' : '' }}" wire:click="switchTab('history')"><x-polar-icon name="activity" size="16" /> Riwayat Aktivitas</button>
                </nav>

                <div class="pir-tab-panel">
                    @if ($activeTab === 'overview')
                        <div class="pir-section-title"><span class="pir-section-icon"><x-polar-icon name="search" size="18" /></span><div><small>INFORMASI PELAPORAN</small><h2>Ringkasan dan Kronologi</h2><p>Periksa informasi yang dikirim sebelum menentukan tindak lanjut.</p></div></div>
                        <div class="pir-facts-grid">
                            <article><small>NOMOR TIKET</small><strong>{{ $selectedTicketCode }}</strong></article>
                            <article><small>ASAL LAPORAN</small><strong>{{ $selectedReport['source_label'] ?? '—' }}</strong></article>
                            <article><small>PELAPOR</small><strong>{{ $selectedReport['reporter'] ?? '—' }}</strong></article>
                            <article><small>EMAIL KONTAK</small><strong>{{ $selectedReport['reporter_email'] ?: 'Tidak tersedia' }}</strong></article>
                            <article><small>KATEGORI</small><strong>{{ $selectedReport['category'] ?? 'Lainnya' }}</strong></article>
                            <article><small>REFERENSI TERKAIT</small><strong>{{ $selectedReport['reference'] ?? '—' }}</strong></article>
                        </div>
                        <article class="pir-copy-card"><div class="pir-card-kicker"><x-polar-icon name="clipboard" size="15" /> KRONOLOGI / ISI LAPORAN</div><p>{{ $selectedReport['description'] ?: 'Pelapor belum menambahkan kronologi.' }}</p></article>
                        @if (!empty($selectedReport['impact']))
                            <article class="pir-copy-card"><div class="pir-card-kicker"><x-polar-icon name="alert-circle" size="15" /> DAMPAK YANG DILAPORKAN</div><p>{{ $selectedReport['impact'] }}</p></article>
                        @endif
                        <article class="pir-attachment-card">
                            <div class="pir-attachment-icon"><x-polar-icon name="paperclip" size="19" /></div>
                            <div class="pir-attachment-copy"><small>LAMPIRAN PENDUKUNG</small><strong>{{ $selectedReport['attachment_name'] ?: 'Tidak ada lampiran' }}</strong><span>{{ !empty($selectedReport['attachment_path']) ? 'Dokumen disimpan pada penyimpanan privat POLAR.' : 'Pelapor tidak menyertakan file pendukung.' }}</span></div>
                            @if (!empty($selectedReport['attachment_path']))
                                <button type="button" class="pir-outline-button" wire:click="downloadAttachment"><x-polar-icon name="arrow" size="15" /> Unduh</button>
                            @endif
                        </article>
                        @if (!empty($selectedReport['admin_response']))
                            <article class="pir-existing-response"><small>TANGGAPAN ADMIN TERAKHIR</small><p>{{ $selectedReport['admin_response'] }}</p></article>
                        @endif
                    @elseif ($activeTab === 'response')
                        <div class="pir-section-title"><span class="pir-section-icon mint"><x-polar-icon name="message-square" size="18" /></span><div><small>KOMUNIKASI PELAPOR</small><h2>Tindak Lanjut &amp; Tanggapan</h2><p>Kirim penjelasan atau permintaan informasi tambahan kepada pelapor.</p></div></div>
                        @if (!empty($selectedReport['admin_response']))
                            <article class="pir-existing-response"><small>TANGGAPAN YANG TERSIMPAN</small><p>{{ $selectedReport['admin_response'] }}</p></article>
                        @endif
                        <form class="pir-response-form" wire:submit="sendResponse">
                            <label for="pir-response-message">Tulis tanggapan Admin</label>
                            <textarea id="pir-response-message" wire:model="responseMessage" rows="7" placeholder="Jelaskan hasil pemeriksaan, langkah penanganan, atau informasi tambahan yang diperlukan..."></textarea>
                            @error('responseMessage') <small class="pir-validation-error">{{ $message }}</small> @enderror
                            <div class="pir-form-footer"><span><x-polar-icon name="info" size="14" /> Tanggapan akan dicatat pada riwayat tiket.</span><button type="submit" class="pir-primary-button" wire:loading.attr="disabled" wire:target="sendResponse"><x-polar-icon name="send" size="15" /> Kirim Tanggapan</button></div>
                        </form>
                    @else
                        <div class="pir-section-title"><span class="pir-section-icon blue"><x-polar-icon name="activity" size="18" /></span><div><small>JEJAK PENANGANAN</small><h2>Riwayat Aktivitas Tiket</h2><p>Catatan perubahan status, prioritas, dan tanggapan Admin.</p></div></div>
                        <div class="pir-timeline">
                            <article class="pir-timeline-item initial"><span class="pir-timeline-dot"><x-polar-icon name="inbox" size="14" /></span><div><strong>Laporan diterima sistem</strong><p>Tiket dibuat oleh {{ $selectedReport['reporter'] ?? 'Pengguna POLAR' }} melalui kanal {{ $selectedReport['source_label'] ?? 'Umum' }}.</p><small>{{ !empty($selectedReport['created_at']) ? \Illuminate\Support\Carbon::parse($selectedReport['created_at'])->translatedFormat('d M Y, H:i') : 'Waktu tidak tersedia' }}</small></div></article>
                            @forelse ($selectedEvents as $event)
                                <article class="pir-timeline-item"><span class="pir-timeline-dot"><x-polar-icon name="check-circle" size="14" /></span><div><strong>{{ $event->title }}</strong><p>{{ $event->message ?: $event->meta }}</p><small>{{ $event->admin_name }} <span>•</span> {{ $event->created_at ? \Illuminate\Support\Carbon::parse($event->created_at)->translatedFormat('d M Y, H:i') : 'Waktu tidak tersedia' }}</small></div></article>
                            @empty
                                <div class="pir-timeline-empty">Belum ada tindakan Admin yang tercatat untuk tiket ini.</div>
                            @endforelse
                        </div>
                    @endif
                </div>
            </main>

            <aside class="pir-action-panel">
                <div class="pir-action-heading"><span><x-polar-icon name="settings" size="18" /></span><div><h3>Panel Penanganan</h3><p>Kelola status tiket ini.</p></div></div>
                <div class="pir-current-status"><small>STATUS SAAT INI</small><span class="pir-status {{ $selectedBucket }}">{{ $selectedBucket === 'resolved' ? 'Selesai' : ($selectedBucket === 'progress' ? 'Dalam Proses' : 'Belum Ditangani') }}</span></div>
                <div class="pir-priority-control"><label for="pir-priority">Prioritas laporan</label><select id="pir-priority" wire:model="priorityDraft"><option value="HIGH">Tinggi</option><option value="NORMAL">Normal</option><option value="LOW">Rendah</option></select><button type="button" class="pir-outline-button full" wire:click="updatePriority"><x-polar-icon name="check" size="15" /> Simpan Prioritas</button></div>
                <div class="pir-action-divider"></div>
                @if (!empty($selectedReport['user_id']))
                    <button type="button" class="pir-chat-reporter-button" wire:click="openReporterChat" wire:loading.attr="disabled" wire:target="openReporterChat">
                        <x-polar-icon name="message-square" size="16" />
                        <span><strong>Chat Pelapor</strong><small>Buka percakapan langsung dengan {{ $selectedReport['reporter'] ?? 'pelapor' }}</small></span>
                        <x-polar-icon name="arrow" size="15" />
                    </button>
                @else
                    <div class="pir-chat-reporter-disabled"><x-polar-icon name="message-square" size="16" /> Akun pelapor belum terhubung ke chat.</div>
                @endif
                @if ($selectedBucket === 'open')
                    <button type="button" class="pir-primary-button full" wire:click="markInProgress" wire:loading.attr="disabled" wire:target="markInProgress"><x-polar-icon name="clock" size="16" /> Mulai Tangani Laporan</button>
                @elseif ($selectedBucket === 'progress')
                    <div class="pir-progress-note"><x-polar-icon name="activity" size="16" /> Laporan sedang ditangani.</div>
                @else
                    <div class="pir-resolved-note"><x-polar-icon name="check-circle" size="16" /> Laporan sudah diselesaikan.</div>
                @endif
                @if ($selectedBucket !== 'resolved')
                    <button type="button" class="pir-resolve-button" wire:click="resolveTicket" wire:confirm="Tandai laporan ini sebagai selesai?" wire:loading.attr="disabled" wire:target="resolveTicket"><x-polar-icon name="check-circle" size="16" /> Tandai Selesai</button>
                @endif
                <div class="pir-action-help"><x-polar-icon name="shield" size="16" /><p>Setiap perubahan akan tersimpan di riwayat tiket dan log aktivitas Admin.</p></div>
            </aside>
        </div>
    @else
        <section class="admin-page-heading pir-page-heading">
            <div><span class="pir-heading-kicker"><x-polar-icon name="shield" size="14" /> MODERASI &amp; PUSAT BANTUAN</span><h1>Laporan &amp; Komplain</h1><p>Pantau laporan dari mahasiswa, mitra perusahaan, dan klien. Tinjau kronologi, berikan tanggapan, dan selesaikan tiket dalam satu ruang kerja.</p></div>
            <div class="pir-heading-status"><span class="pir-heading-status-dot"></span><div><strong>Helpdesk Admin</strong><small>Pemantauan tiket aktif</small></div></div>
        </section>

        <section class="pir-stats-grid">
            <article class="pir-stat-card"><div class="pir-stat-top"><span>Total Laporan</span><i class="navy"><x-polar-icon name="inbox" size="20" /></i></div><strong>{{ number_format($stats['total'], 0, ',', '.') }}</strong><small>Seluruh tiket dari kanal POLAR</small></article>
            <article class="pir-stat-card"><div class="pir-stat-top"><span>Belum Ditangani</span><i class="red"><x-polar-icon name="alert-circle" size="20" /></i></div><strong>{{ number_format($stats['open'], 0, ',', '.') }}</strong><small>Menunggu tindak lanjut Admin</small></article>
            <article class="pir-stat-card"><div class="pir-stat-top"><span>Dalam Proses</span><i class="blue"><x-polar-icon name="clock" size="20" /></i></div><strong>{{ number_format($stats['in_progress'], 0, ',', '.') }}</strong><small>Sedang diperiksa atau ditangani</small></article>
            <article class="pir-stat-card"><div class="pir-stat-top"><span>Selesai</span><i class="mint"><x-polar-icon name="check-circle" size="20" /></i></div><strong>{{ number_format($stats['resolved'], 0, ',', '.') }}</strong><small>Tiket yang sudah diselesaikan</small></article>
        </section>

        <section class="pir-workspace-card">
            <div class="pir-list-heading"><div><span class="pir-list-heading-icon"><x-polar-icon name="message-square" size="19" /></span><div><h2>Daftar Laporan Masuk</h2><p>{{ number_format($totalFiltered, 0, ',', '.') }} laporan sesuai filter yang dipilih</p></div></div><span class="pir-live-label"><i></i> Data tersinkron dari database</span></div>

            <div class="pir-filter-tabs" role="tablist" aria-label="Filter status laporan">
                <button type="button" class="{{ $statusFilter === 'ALL' ? 'active' : '' }}" wire:click="setStatusFilter('ALL')">Semua <b>{{ $stats['total'] }}</b></button>
                <button type="button" class="{{ $statusFilter === 'OPEN' ? 'active' : '' }}" wire:click="setStatusFilter('OPEN')">Belum Ditangani <b>{{ $stats['open'] }}</b></button>
                <button type="button" class="{{ $statusFilter === 'IN_PROGRESS' ? 'active' : '' }}" wire:click="setStatusFilter('IN_PROGRESS')">Dalam Proses <b>{{ $stats['in_progress'] }}</b></button>
                <button type="button" class="{{ $statusFilter === 'RESOLVED' ? 'active' : '' }}" wire:click="setStatusFilter('RESOLVED')">Selesai <b>{{ $stats['resolved'] }}</b></button>
            </div>

            <div class="pir-filter-toolbar">
                <label class="pir-search"><x-polar-icon name="search" size="17" /><input type="search" wire:model.live.debounce.350ms="search" placeholder="Cari tiket, subjek, pelapor, atau kategori..."></label>
                <label class="pir-select-wrap"><span>Sumber</span><select wire:model.live="sourceFilter"><option value="ALL">Semua Sumber</option><option value="STUDENT">Mahasiswa</option><option value="COMPANY">Perusahaan</option><option value="CLIENT">Klien</option><option value="GENERAL">Umum</option></select></label>
                <label class="pir-select-wrap"><span>Prioritas</span><select wire:model.live="priorityFilter"><option value="ALL">Semua Prioritas</option><option value="HIGH">Tinggi</option><option value="NORMAL">Normal</option><option value="LOW">Rendah</option></select></label>
                <button type="button" class="pir-refresh-button" wire:click="$refresh" aria-label="Muat ulang daftar"><x-polar-icon name="activity" size="17" /></button>
            </div>

            <div class="pir-report-list">
                @forelse ($reports as $report)
                    @php
                        $bucket = in_array(strtoupper((string) $report->status), ['RESOLVED','CLOSED','COMPLETED','DONE'], true) ? 'resolved' : (in_array(strtoupper((string) $report->status), ['IN_PROGRESS','PROCESSING','UNDER_REVIEW','IN_REVIEW','ON_PROGRESS'], true) ? 'progress' : 'open');
                        $priority = strtoupper((string) $report->priority);
                    @endphp
                    <article class="pir-report-card" wire:key="{{ $report->source_type }}-{{ $report->ticket }}">
                        <div class="pir-report-accent {{ $bucket }}"></div>
                        <div class="pir-report-icon {{ strtolower($report->source_type) }}">
                            @if($report->source_type === 'STUDENT')<x-polar-icon name="graduation" size="20" />
                            @elseif($report->source_type === 'COMPANY')<x-polar-icon name="building" size="20" />
                            @elseif($report->source_type === 'CLIENT')<x-polar-icon name="briefcase-business" size="20" />
                            @else<x-polar-icon name="flag" size="20" />@endif
                        </div>
                        <div class="pir-report-content">
                            <div class="pir-report-meta"><strong>{{ $report->ticket }}</strong><span class="pir-source-tag">{{ $report->source_label }}</span><span class="pir-category-tag">{{ $report->category }}</span></div>
                            <h3>{{ $report->subject }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit((string) $report->description, 155) }}</p>
                            <div class="pir-report-foot"><span><x-polar-icon name="user" size="14" /> {{ $report->reporter }}</span><span><x-polar-icon name="share" size="14" /> {{ $report->reference }}</span><span><x-polar-icon name="calendar" size="14" /> {{ $report->created_at ? \Illuminate\Support\Carbon::parse($report->created_at)->translatedFormat('d M Y, H:i') : '—' }}</span></div>
                        </div>
                        <div class="pir-report-side"><span class="pir-status {{ $bucket }}">{{ $bucket === 'resolved' ? 'Selesai' : ($bucket === 'progress' ? 'Dalam Proses' : 'Belum Ditangani') }}</span><span class="pir-priority {{ strtolower($priority) }}"><i></i>{{ $priority === 'HIGH' ? 'Prioritas Tinggi' : ($priority === 'LOW' ? 'Prioritas Rendah' : 'Prioritas Normal') }}</span><button type="button" class="pir-detail-button" wire:click="openTicket('{{ $report->source_type }}', '{{ $report->ticket }}')">Lihat Detail <x-polar-icon name="arrow" size="15" /></button></div>
                    </article>
                @empty
                    <div class="pir-empty-state"><span><x-polar-icon name="inbox" size="28" /></span><strong>Tidak ada laporan yang cocok</strong><p>Coba ubah kata kunci atau filter status, sumber laporan, dan prioritas.</p><button type="button" wire:click="setStatusFilter('ALL')">Tampilkan semua laporan</button></div>
                @endforelse
            </div>
            @if ($reports->hasPages())
                <div class="pir-pagination"><div>Menampilkan <strong>{{ $reports->firstItem() ?? 0 }}–{{ $reports->lastItem() ?? 0 }}</strong> dari <strong>{{ $reports->total() }}</strong> tiket</div><div>{{ $reports->links() }}</div></div>
            @endif
        </section>
    @endif
</div>
