<div class="admin-page admin-notification-page">
    <div class="admin-breadcrumb"><span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14"/><span>Beranda</span><x-polar-icon name="chevron-right" size="14"/><strong>Notifikasi Sistem</strong></div>

    @if(session()->has('admin-module-notice'))
        <div class="admin-flash-notice"><x-polar-icon name="check-circle" size="17"/> {{ session('admin-module-notice') }}</div>
    @endif

    <div class="admin-notification-telemetry"><span class="admin-notification-live-dot"></span> Database POLAR: Terhubung <i></i> Latensi query: {{ $databaseLatency }} ms</div>

    <section class="admin-notification-intro">
        <div class="admin-notification-intro-copy">
            <span class="admin-notification-intro-mark"><x-polar-icon name="bell-ring" size="22"/></span>
            <div><h1>Pusat Notifikasi &amp; Peringatan Sistem</h1>
                <p>Pusat pengawasan tiket eskalasi, verifikasi mitra, transaksi escrow, pekerjaan sistem, dan pengumuman yang tercatat pada database POLAR.</p></div>
        </div>
        <button type="button" class="admin-notification-readall" wire:click="markAdminNotificationsRead"><x-polar-icon name="check-check" size="17"/> Tandai Semua Terbaca</button>
    </section>

    <nav class="admin-notification-tabs" aria-label="Filter notifikasi">
        <button type="button" class="{{ $activeNotificationCategory === 'ALL' ? 'active' : '' }}" wire:click="setNotificationCategory('ALL')"><x-polar-icon name="inbox" size="16"/> Semua Notifikasi <b>{{ $notificationCounts['ALL'] }}</b></button>
        <button type="button" class="{{ $activeNotificationCategory === 'TICKETS' ? 'active' : '' }}" wire:click="setNotificationCategory('TICKETS')"><x-polar-icon name="flag" size="16"/> Tiket &amp; Laporan <b>{{ $notificationCounts['TICKETS'] }}</b></button>
        <button type="button" class="{{ $activeNotificationCategory === 'SYSTEM' ? 'active' : '' }}" wire:click="setNotificationCategory('SYSTEM')"><x-polar-icon name="alert-triangle" size="16"/> Sistem <b>{{ $notificationCounts['SYSTEM'] }}</b></button>
        <button type="button" class="{{ $activeNotificationCategory === 'COMPANY' ? 'active' : '' }}" wire:click="setNotificationCategory('COMPANY')"><x-polar-icon name="building-2" size="16"/> Verifikasi Mitra <b>{{ $notificationCounts['COMPANY'] }}</b></button>
        <button type="button" class="{{ $activeNotificationCategory === 'ESCROW' ? 'active' : '' }}" wire:click="setNotificationCategory('ESCROW')"><x-polar-icon name="wallet" size="16"/> Escrow <b>{{ $notificationCounts['ESCROW'] }}</b></button>
        <button type="button" class="{{ $activeNotificationCategory === 'ANNOUNCEMENTS' ? 'active' : '' }}" wire:click="setNotificationCategory('ANNOUNCEMENTS')"><x-polar-icon name="megaphone" size="16"/> Pengumuman <b>{{ $notificationCounts['ANNOUNCEMENTS'] }}</b></button>
    </nav>

    <section class="admin-notification-feed">
        @forelse($notificationEvents as $event)
            <button type="button" class="admin-notification-card {{ $event['severity'] }} {{ strtolower($event['category']) }}" wire:key="notification-{{ $event['key'] }}" wire:click="openNotificationDetail('{{ $event['source_type'] }}', {{ (int) $event['source_id'] }})">
                <span class="admin-notification-card-icon"><x-polar-icon :name="$event['icon']" size="21"/></span>
                <span class="admin-notification-card-copy">
                    <span class="admin-notification-card-meta">
                        <b class="admin-notification-tag">{{ $event['tag'] }}</b>
                        @if(!empty($event['ticket']))<small>{{ $event['ticket'] }}</small>@endif
                        @if(!empty($event['priority']) && $event['priority'] !== 'NORMAL')<small class="admin-notification-priority">Prioritas {{ $event['priority'] }}</small>@endif
                        @if(!empty($event['due_at']))<small class="admin-notification-sla">Batas respons {{ \Illuminate\Support\Carbon::parse($event['due_at'])->format('d M H:i') }}</small>@endif
                        <small>{{ $event['created_at'] ? \Illuminate\Support\Carbon::parse($event['created_at'])->diffForHumans() : 'Waktu tidak tersedia' }}</small>
                    </span>
                    <strong>{{ $event['title'] }}</strong>
                    <span class="admin-notification-card-summary" title="{{ $event['summary'] }}">{{ \Illuminate\Support\Str::limit($event['summary'], 180) }}</span>
                    @if(!empty($event['reporter']))<small class="admin-notification-reporter">{{ $event['reporter'] }} @if(!empty($event['status'])) · {{ str_replace('_', ' ', $event['status']) }} @endif</small>@endif
                </span>
                <span class="admin-notification-card-open"><x-polar-icon name="chevron-right" size="18"/></span>
            </button>
        @empty
            <div class="admin-notification-empty"><span><x-polar-icon name="bell-off" size="28"/></span><strong>Belum ada notifikasi pada kategori ini</strong><p>Notifikasi akan muncul otomatis ketika ada tiket, verifikasi, transaksi escrow, atau peristiwa sistem yang tercatat di database POLAR.</p></div>
        @endforelse
    </section>

    <div class="admin-notification-feed-foot">
        <span>Menampilkan {{ $notificationStats['visible'] }} dari {{ $notificationStats['filteredTotal'] }} notifikasi pada kategori ini. Data berasal dari database POLAR.</span>
        @if($notificationHasMore)<button type="button" wire:click="loadOlderNotifications">Muat 7 Riwayat Terdahulu <x-polar-icon name="chevron-down" size="14"/></button>@endif
    </div>

    @if($notificationDetail)
        <div class="admin-notification-modal-backdrop" wire:click.self="closeNotificationDetail">
            <section class="admin-notification-modal" role="dialog" aria-modal="true" aria-labelledby="admin-notification-modal-title">
                <header class="admin-notification-modal-head">
                    <div class="admin-notification-modal-title-wrap">
                        <div class="admin-notification-modal-mark"><x-polar-icon name="shield-check" size="21"/></div>
                        <div>
                            @if(($notificationDetail['kind'] ?? '') === 'ticket')
                                <div class="admin-notification-modal-badges"><b class="critical">{{ $notificationDetail['priority'] }}</b><b>{{ str_replace('_', ' ', $notificationDetail['status']) }}</b><small>Tiket {{ $notificationDetail['ticket'] }}</small></div>
                                <h2 id="admin-notification-modal-title">Detail Investigasi &amp; Intervensi Tiket {{ $notificationDetail['ticket'] }}</h2>
                            @else
                                <div class="admin-notification-modal-badges"><b>DETAIL NOTIFIKASI</b><small>{{ $notificationDetail['status'] ?? '' }}</small></div>
                                <h2 id="admin-notification-modal-title">{{ $notificationDetail['title'] }}</h2>
                            @endif
                        </div>
                    </div>
                    <button type="button" class="admin-notification-modal-close" wire:click="closeNotificationDetail" aria-label="Tutup"><x-polar-icon name="x" size="21"/></button>
                </header>

                <div class="admin-notification-modal-body">
                    @if(($notificationDetail['kind'] ?? '') === 'ticket')
                        <div class="admin-notification-parties">
                            <div><small>MAHASISWA / PELAPOR</small><strong>{{ $notificationDetail['student_name'] !== '—' ? $notificationDetail['student_name'] : $notificationDetail['reporter_name'] }}</strong><span>{{ $notificationDetail['student_number'] }}</span></div>
                            <div><small>MITRA / KLIEN</small><strong>{{ $notificationDetail['client_name'] }}</strong><span>{{ $notificationDetail['project_code'] }}</span></div>
                            <div><small>DOSEN PEMBIMBING</small><strong>{{ $notificationDetail['supervisor'] }}</strong><span>{{ $notificationDetail['category'] }}</span></div>
                        </div>

                        <section class="admin-notification-detail-block">
                            <h3><x-polar-icon name="file-warning" size="17"/> Rincian Kronologi &amp; Masalah Escrow</h3>
                            <div class="admin-notification-chronology">
                                <strong>{{ $notificationDetail['title'] }}</strong>
                                <p>{{ $notificationDetail['chronology'] }}</p>
                                @if($notificationDetail['impact'] !== '')<p><b>Dampak:</b> {{ $notificationDetail['impact'] }}</p>@endif
                                @if($notificationDetail['order_id'])<p><b>Proyek:</b> {{ $notificationDetail['project_title'] }} ({{ $notificationDetail['project_code'] }})</p>@endif
                                @if($notificationDetail['escrow_amount'] !== null)
                                    <p><b>Escrow:</b> Rp {{ number_format((float) $notificationDetail['escrow_amount'], 0, ',', '.') }} · {{ $notificationDetail['escrow_bank_name'] }} · {{ $notificationDetail['escrow_status'] }}</p>
                                @endif
                                @if($notificationDetail['bap_number'] !== '—' || $notificationDetail['bap_status'] !== '—')<p><b>BAP:</b> {{ $notificationDetail['bap_number'] }} · {{ $notificationDetail['bap_status'] }}</p>@endif
                                @if($notificationDetail['admin_response'] !== '')<p><b>Respons Admin sebelumnya:</b> {{ $notificationDetail['admin_response'] }}</p>@endif
                            </div>
                        </section>

                        @if(count($notificationDetail['payments']))
                            <section class="admin-notification-detail-block">
                                <h3><x-polar-icon name="wallet" size="17"/> Riwayat Pembayaran</h3>
                                <div class="admin-notification-payment-list">
                                    @foreach($notificationDetail['payments'] as $payment)
                                        <div><span>#{{ $payment['id'] }} · {{ $payment['method'] }} · {{ $payment['status'] }}</span><b>{{ $payment['amount'] !== null ? 'Rp '.number_format((float) $payment['amount'], 0, ',', '.') : 'Nominal tidak tersedia' }}</b></div>
                                    @endforeach
                                </div>
                                @if($notificationDetail['gateway'])<p class="admin-notification-gateway-ref">{{ $notificationDetail['gateway']['provider'] }} · {{ $notificationDetail['gateway']['reference'] }} · {{ $notificationDetail['gateway']['status'] }}</p>@endif
                            </section>
                        @endif

                        <section class="admin-notification-detail-block">
                            <h3><x-polar-icon name="paperclip" size="17"/> Dokumen Lampiran Bukti</h3>
                            <div class="admin-notification-attachments">
                                @forelse($notificationDetail['attachments'] as $index => $attachment)
                                    <div class="admin-notification-attachment">
                                        <span class="admin-notification-file-icon"><x-polar-icon name="file-text" size="18"/></span>
                                        <span><strong>{{ $attachment['label'] }}</strong><small>{{ $attachment['meta'] }} · {{ $attachment['exists'] ? 'Tersedia' : 'File tidak ditemukan di storage' }}</small></span>
                                        @if($attachment['exists'])<button type="button" wire:click="downloadNotificationAttachment({{ $index }})" title="Unduh lampiran"><x-polar-icon name="download" size="17"/></button>@endif
                                    </div>
                                @empty
                                    <div class="admin-notification-no-attachment">Belum ada lampiran bukti yang tersimpan untuk tiket ini.</div>
                                @endforelse
                            </div>
                        </section>

                        @if($notificationDetail['can_act'])
                            <form class="admin-notification-action-form" wire:submit="confirmNotificationAction">
                                <h3><x-polar-icon name="zap" size="17"/> Form Aksi Penanganan Cepat Admin BAAK</h3>
                                <div class="admin-notification-action-options">
                                    <label class="{{ $notificationAction === 'RELEASE_MANUAL' ? 'selected' : '' }}"><input type="radio" value="RELEASE_MANUAL" wire:model="notificationAction"><span><strong>Rilis Kliring Manual</strong><small>Catat permintaan pemeriksaan kliring manual</small></span></label>
                                    <label class="{{ $notificationAction === 'DISPATCH_IT_BNI' ? 'selected' : '' }}"><input type="radio" value="DISPATCH_IT_BNI" wire:model="notificationAction"><span><strong>Disposisi ke IT &amp; BNI</strong><small>Eskalasi kendala gateway untuk ditindaklanjuti</small></span></label>
                                    <label class="{{ $notificationAction === 'REQUEST_CLARIFICATION' ? 'selected' : '' }}"><input type="radio" value="REQUEST_CLARIFICATION" wire:model="notificationAction"><span><strong>Kirim Klarifikasi</strong><small>Minta penjelasan tambahan dari pelapor</small></span></label>
                                </div>
                                @error('notificationAction')<small class="admin-notification-error">{{ $message }}</small>@enderror
                                <label class="admin-notification-note-label">Catatan Tindakan Verifikator BAAK
                                    <textarea wire:model="notificationActionNote" rows="3" placeholder="Tuliskan hasil pemeriksaan dan instruksi tindak lanjut..."></textarea>
                                </label>
                                @error('notificationActionNote')<small class="admin-notification-error">{{ $message }}</small>@enderror
                                <p class="admin-notification-finance-warning"><x-polar-icon name="info" size="15"/> Tombol ini mencatat instruksi dan memperbarui status tiket. Ini tidak mengirim atau mencairkan dana secara otomatis.</p>
                                <div class="admin-notification-modal-actions"><button type="button" class="secondary" wire:click="closeNotificationDetail">Batal / Tutup</button><button type="submit" class="primary"><x-polar-icon name="check" size="16"/> Konfirmasi</button></div>
                            </form>
                        @else
                            <div class="admin-notification-modal-actions"><button type="button" class="secondary" wire:click="closeNotificationDetail">Tutup</button></div>
                        @endif
                    @elseif(($notificationDetail['kind'] ?? '') === 'company')
                        <div class="admin-notification-detail-block"><h3>Data perusahaan</h3><dl class="admin-notification-detail-dl"><div><dt>Nama perusahaan</dt><dd>{{ $notificationDetail['company_name'] }}</dd></div><div><dt>PIC</dt><dd>{{ $notificationDetail['pic_name'] }}</dd></div><div><dt>Email</dt><dd>{{ $notificationDetail['email'] }}</dd></div><div><dt>Telepon</dt><dd>{{ $notificationDetail['phone'] }}</dd></div><div><dt>Alamat</dt><dd>{{ $notificationDetail['address'] }}</dd></div><div><dt>Status verifikasi</dt><dd>{{ $notificationDetail['status'] }}</dd></div></dl></div>
                        <div class="admin-notification-modal-actions"><a class="primary" href="{{ route('admin.module', ['section' => 'mitra-perusahaan']) }}" wire:navigate>Kelola Mitra Perusahaan</a><button type="button" class="secondary" wire:click="closeNotificationDetail">Tutup</button></div>
                    @elseif(($notificationDetail['kind'] ?? '') === 'escrow')
                        <div class="admin-notification-detail-block"><h3>Detail proyek dan escrow</h3><dl class="admin-notification-detail-dl"><div><dt>Kode proyek</dt><dd>{{ $notificationDetail['title'] }}</dd></div><div><dt>Status escrow</dt><dd>{{ $notificationDetail['status'] }}</dd></div><div><dt>Nominal</dt><dd>{{ $notificationDetail['amount'] !== null ? 'Rp '.number_format((float) $notificationDetail['amount'], 0, ',', '.') : '—' }}</dd></div><div><dt>Bank / provider</dt><dd>{{ $notificationDetail['bank'] }}</dd></div><div><dt>BAP</dt><dd>{{ $notificationDetail['bap_number'] }} · {{ $notificationDetail['bap_status'] }}</dd></div><div><dt>Klien</dt><dd>{{ $notificationDetail['client'] }}</dd></div><div><dt>Mahasiswa</dt><dd>{{ $notificationDetail['student'] }}</dd></div><div><dt>Dosen pembimbing</dt><dd>{{ $notificationDetail['supervisor'] }}</dd></div></dl></div>
                        @if(count($notificationDetail['payments']))<div class="admin-notification-detail-block"><h3>Riwayat pembayaran</h3><div class="admin-notification-payment-list">@foreach($notificationDetail['payments'] as $payment)<div><span>#{{ $payment['id'] }} · {{ $payment['method'] }} · {{ $payment['status'] }}</span><b>{{ $payment['amount'] !== null ? 'Rp '.number_format((float) $payment['amount'], 0, ',', '.') : '—' }}</b></div>@endforeach</div></div>@endif
                        <div class="admin-notification-modal-actions"><button type="button" class="secondary" wire:click="closeNotificationDetail">Tutup</button></div>
                    @elseif(($notificationDetail['kind'] ?? '') === 'failed_job')
                        <div class="admin-notification-detail-block"><h3>Rincian pekerjaan gagal</h3><dl class="admin-notification-detail-dl"><div><dt>Queue</dt><dd>{{ $notificationDetail['queue'] }}</dd></div><div><dt>Connection</dt><dd>{{ $notificationDetail['connection'] }}</dd></div><div><dt>Waktu gagal</dt><dd>{{ $notificationDetail['failed_at'] }}</dd></div></dl><pre class="admin-notification-exception">{{ $notificationDetail['exception'] }}</pre></div>
                        <div class="admin-notification-modal-actions"><button type="button" class="secondary" wire:click="closeNotificationDetail">Tutup</button></div>
                    @else
                        <div class="admin-notification-detail-block"><h3>{{ $notificationDetail['type'] }}</h3><p>{{ $notificationDetail['message'] }}</p><small>{{ $notificationDetail['created_at'] }}</small></div>
                        <div class="admin-notification-modal-actions"><button type="button" class="secondary" wire:click="closeNotificationDetail">Tutup</button></div>
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
