<div class="admin-page admin-activity-page" wire:poll.30s wire:keydown.escape.window="closeActivityDetail">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14" />
        <span>Beranda</span><x-polar-icon name="chevron-right" size="14" />
        <strong>Aktivitas Terbaru</strong>
    </div>

    <section class="admin-page-heading admin-activity-heading">
        <div class="admin-activity-titleline">
            <span class="admin-activity-heading-icon"><x-polar-icon name="activity" size="22" /></span>
            <div>
                <h1>Aktivitas Terbaru &amp; Log Audit Sistem</h1>
                <span class="admin-activity-eyebrow">UNIT PELAKSANA TEKNIS CDC &amp; BAAK POLINELA</span>
            </div>
        </div>
        <p>Pencatatan aktivitas dari data POLAR, perubahan status, transaksi proyek, dan tindakan administrator yang tersimpan pada basis data.</p>
    </section>

    <section class="admin-activity-stats">
        <article class="admin-activity-stat">
            <div class="admin-activity-stat-top"><span>Total Aktivitas Hari Ini</span><i class="blue"><x-polar-icon name="chart-column" size="19" /></i></div>
            <strong>{{ number_format($stats['today'], 0, ',', '.') }}</strong>
            <small>Dihitung dari catatan aktivitas pada database POLAR</small>
        </article>
        <article class="admin-activity-stat">
            <div class="admin-activity-stat-top"><span>Aktivitas Kritis / Eskalasi</span><i class="red"><x-polar-icon name="alert-circle" size="19" /></i></div>
            <strong class="red-text">{{ number_format($stats['critical'], 0, ',', '.') }}</strong>
            <small>Event berstatus kritis, gagal, ditolak, atau sengketa</small>
        </article>
        <article class="admin-activity-stat tint-teal">
            <div class="admin-activity-stat-top"><span>Transaksi Escrow</span><i class="teal"><x-polar-icon name="wallet" size="19" /></i></div>
            <strong>{{ number_format($stats['escrow_count'], 0, ',', '.') }}</strong>
            <small>Nominal terkait: <b>Rp {{ number_format($stats['escrow_amount'], 0, ',', '.') }}</b></small>
        </article>
        <article class="admin-activity-stat">
            <div class="admin-activity-stat-top"><span>Verifikasi Berkas Selesai</span><i class="blue"><x-polar-icon name="shield" size="19" /></i></div>
            <strong>{{ number_format($stats['verified_documents'], 0, ',', '.') }}</strong>
            <small>Dokumen berstatus disetujui / terverifikasi</small>
        </article>
    </section>

    <section class="admin-activity-filterbar">
        <label class="admin-activity-search"><x-polar-icon name="search" size="18" /><input type="search" wire:model.live.debounce.350ms="activitySearch" placeholder="Cari log: mahasiswa, NIP Admin, modul, ID proyek..."></label>
        <select wire:model.live="activityModuleFilter" aria-label="Filter modul">
            @foreach($moduleOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select>
        <select wire:model.live="activityStatusFilter" aria-label="Filter status">
            <option value="ALL">Semua Status Aksi</option>
            <option value="success">Sukses</option>
            <option value="pending">Menunggu</option>
            <option value="critical">Kritis / Eskalasi</option>
            <option value="info">Informasi</option>
        </select>
        <select wire:model.live="activityPeriod" aria-label="Filter periode">
            <option value="7">7 Hari Terakhir</option>
            <option value="30">30 Hari Terakhir</option>
            <option value="ALL">Semua Waktu</option>
        </select>
        <button type="button" class="admin-activity-refresh" wire:click="refreshActivity" title="Muat ulang data"><x-polar-icon name="workflow" size="18" /></button>
    </section>

    <section class="admin-activity-stream">
        <div class="admin-activity-stream-head">
            <div><h2><x-polar-icon name="clipboard" size="18" /> Riwayat Peristiwa Audit (Live Stream)</h2><p>Menampilkan {{ $events->count() }} entri pada halaman ini dari {{ number_format($events->total(), 0, ',', '.') }} hasil sesuai filter.</p></div>
            <span class="admin-activity-live"><i></i> Terhubung ke database · refresh 30 dtk</span>
        </div>

        <div class="admin-activity-list">
            @forelse($events as $event)
                <button type="button" class="admin-activity-row {{ $event['severity'] }}" wire:key="activity-{{ $event['source_type'] }}-{{ $event['source_id'] }}" wire:click="openActivityDetail('{{ $event['source_type'] }}', {{ (int) $event['source_id'] }})">
                    <span class="admin-activity-row-icon {{ $event['module_key'] }}">
                        @if($event['module_key'] === 'PROJECT')<x-polar-icon name="share" size="19" />
                        @elseif($event['module_key'] === 'COMPANY')<x-polar-icon name="building" size="19" />
                        @elseif($event['module_key'] === 'JOB')<x-polar-icon name="briefcase-business" size="19" />
                        @elseif($event['module_key'] === 'USER')<x-polar-icon name="user" size="19" />
                        @else<x-polar-icon name="shield" size="19" />@endif
                    </span>
                    <span class="admin-activity-row-body">
                        <span class="admin-activity-row-tags">
                            <b>{{ $event['module'] }}</b>
                            <em class="{{ $event['severity'] }}">{{ str_replace('_', ' ', $event['event']) }}</em>
                            <small>{{ $event['reference'] }}</small>
                        </span>
                        <strong>{{ $event['title'] }}</strong>
                        <span class="admin-activity-row-description">{{ $event['description'] }}</span>
                        <span class="admin-activity-row-meta"><span><x-polar-icon name="user" size="13" /> {{ $event['actor'] }}</span><span><x-polar-icon name="clock" size="13" /> {{ $event['created_at'] ? \Illuminate\Support\Carbon::parse($event['created_at'])->format('d M Y · H:i') : 'Waktu tidak tersedia' }}</span></span>
                    </span>
                    <span class="admin-activity-row-time">{{ $event['created_at'] ? \Illuminate\Support\Carbon::parse($event['created_at'])->diffForHumans() : '—' }}<x-polar-icon name="chevron-right" size="17" /></span>
                </button>
            @empty
                <div class="admin-activity-empty"><x-polar-icon name="inbox" size="28" /><strong>Belum ada aktivitas yang cocok</strong><span>Periksa filter atau tunggu aktivitas baru masuk ke database POLAR.</span></div>
            @endforelse
        </div>

        @if($events->hasPages())
            <div class="admin-activity-pagination"><span>Menampilkan {{ $events->firstItem() }}–{{ $events->lastItem() }} dari {{ number_format($events->total(), 0, ',', '.') }} entri</span>{{ $events->links() }}</div>
        @endif
    </section>

    @if($activityDetail)
        <div class="admin-activity-modal-backdrop" wire:click.self="closeActivityDetail">
            <section class="admin-activity-modal" role="dialog" aria-modal="true" aria-labelledby="activity-detail-title">
                <header class="admin-activity-modal-head">
                    <span class="admin-activity-modal-icon"><x-polar-icon name="check-circle" size="22" /></span>
                    <div><h2 id="activity-detail-title">{{ $activityDetail['title'] ?? 'Detail Log Audit' }}</h2><p><i></i> Data detail dibaca langsung dari database POLAR</p></div>
                    <button type="button" wire:click="closeActivityDetail" aria-label="Tutup"><span aria-hidden="true" style="font-size:22px;line-height:1">×</span></button>
                </header>

                <div class="admin-activity-modal-body">
                    @if(($activityDetail['kind'] ?? '') === 'project')
                        <div class="admin-audit-project-summary">
                            <div><small>RINGKASAN PROYEK &amp; BAP</small><h3>{{ $activityDetail['project_title'] }}</h3><p>{{ $activityDetail['project_code'] }} · Order #{{ $activityDetail['order_id'] }}</p><span class="admin-audit-status">Status proyek: {{ str_replace('_', ' ', $activityDetail['order_status']) }}</span></div>
                            <div class="admin-audit-amount"><small>Nominal escrow tersimpan</small><strong>Rp {{ number_format((float) $activityDetail['escrow_amount'], 0, ',', '.') }}</strong><span>{{ $activityDetail['escrow_status'] }}</span></div>
                        </div>
                        @if($activityDetail['project_summary'])<p class="admin-audit-project-description">{{ $activityDetail['project_summary'] }}</p>@endif
                        <div class="admin-audit-detail-grid">
                            <article class="admin-audit-detail-card"><h3><x-polar-icon name="building" size="17" /> Detail Pembayaran &amp; Escrow</h3>
                                <dl>
                                    <div><dt>Penyedia escrow</dt><dd>{{ $activityDetail['escrow_provider'] }}</dd></div>
                                    <div><dt>Bank escrow</dt><dd>{{ $activityDetail['escrow_bank_name'] }}</dd></div>
                                    <div><dt>Status escrow</dt><dd>{{ $activityDetail['escrow_status'] }}</dd></div>
                                    <div><dt>Escrow terkunci</dt><dd>{{ $activityDetail['escrow_locked_at'] ? \Illuminate\Support\Carbon::parse($activityDetail['escrow_locked_at'])->format('d M Y H:i') : '—' }}</dd></div>
                                    <div><dt>Escrow dicairkan</dt><dd>{{ $activityDetail['escrow_released_at'] ? \Illuminate\Support\Carbon::parse($activityDetail['escrow_released_at'])->format('d M Y H:i') : '—' }}</dd></div>
                                    <div><dt>Nomor BAP</dt><dd>{{ $activityDetail['bap_number'] }}</dd></div>
                                    <div><dt>Status BAP</dt><dd>{{ $activityDetail['bap_status'] }}</dd></div>
                                    <div><dt>Tanggal BAP</dt><dd>{{ $activityDetail['bap_issued_at'] ? \Illuminate\Support\Carbon::parse($activityDetail['bap_issued_at'])->format('d M Y H:i') : '—' }}</dd></div>
                                </dl>
                            </article>
                            <article class="admin-audit-detail-card"><h3><x-polar-icon name="user" size="17" /> Pihak Terkait</h3>
                                <dl>
                                    <div><dt>Mitra / Klien</dt><dd>{{ $activityDetail['client_name'] }}</dd></div>
                                    <div><dt>PIC Mitra</dt><dd>{{ $activityDetail['client_pic'] }}</dd></div>
                                    <div><dt>Mahasiswa</dt><dd>{{ $activityDetail['student_name'] }}</dd></div>
                                    <div><dt>NPM / NIM</dt><dd>{{ $activityDetail['student_number'] }}</dd></div>
                                    <div><dt>Dosen pembimbing</dt><dd>{{ $activityDetail['supervisor'] }}</dd></div>
                                    <div><dt>Bank tujuan</dt><dd>{{ $activityDetail['payout_bank_name'] }}</dd></div>
                                    <div><dt>Rekening tersamarkan</dt><dd>{{ $activityDetail['payout_account_masked'] }}</dd></div>
                                    <div><dt>Nama pemilik rekening</dt><dd>{{ $activityDetail['payout_account_name'] }}</dd></div>
                                </dl>
                            </article>
                        </div>
                        <article class="admin-audit-detail-card admin-audit-wide"><h3><x-polar-icon name="wallet" size="17" /> Catatan Pembayaran Gateway</h3>
                            @if($activityDetail['payment'])
                                <dl><div><dt>ID pembayaran</dt><dd>#{{ $activityDetail['payment']['id_payment'] }}</dd></div><div><dt>Metode</dt><dd>{{ $activityDetail['payment']['method'] }}</dd></div><div><dt>Status</dt><dd>{{ $activityDetail['payment']['status'] }}</dd></div><div><dt>Jumlah</dt><dd>Rp {{ number_format((float) $activityDetail['payment']['amount'], 0, ',', '.') }}</dd></div><div><dt>Dibayar pada</dt><dd>{{ $activityDetail['payment']['paid_at'] ? \Illuminate\Support\Carbon::parse($activityDetail['payment']['paid_at'])->format('d M Y H:i') : '—' }}</dd></div><div><dt>Referensi gateway</dt><dd>{{ $activityDetail['payment']['gateway_transaction_id'] ?: '—' }}</dd></div></dl>
                            @else<span class="admin-activity-muted">Belum ada catatan pembayaran untuk proyek ini.</span>@endif
                            @if($activityDetail['gateway'])<div class="admin-audit-gateway-line"><b>{{ $activityDetail['gateway']['provider'] }}</b><span>{{ $activityDetail['gateway']['gateway_order_id'] }}</span><span>{{ $activityDetail['gateway']['status'] }}</span></div>@endif
                        </article>
                        <article class="admin-audit-detail-card admin-audit-wide"><h3><x-polar-icon name="file-check" size="17" /> Dokumen Penyelesaian</h3>
                            @forelse($activityDetail['documents'] as $doc)
                                <div class="admin-audit-document-row"><span>{{ $doc['document_name'] ?? $doc['document_type'] ?? 'Dokumen' }}</span><b>{{ $doc['verification_status'] ?? '—' }}</b><small>{{ $doc['document_number'] ?? '' }}</small></div>
                            @empty<span class="admin-activity-muted">Belum ada dokumen penyelesaian yang tercatat.</span>@endforelse
                        </article>
                        @if(count($activityDetail['wallet_transactions']))
                            <article class="admin-audit-detail-card admin-audit-wide"><h3><x-polar-icon name="wallet" size="17" /> Riwayat Ledger Internal POLAR</h3>
                                @foreach($activityDetail['wallet_transactions'] as $tx)<div class="admin-audit-document-row"><span>{{ $tx['type'] ?? 'Transaksi' }} · {{ $tx['description'] ?? '' }}</span><b>Rp {{ number_format((float) ($tx['amount'] ?? 0), 0, ',', '.') }}</b><small>{{ $tx['created_at'] ?? '' }}</small></div>@endforeach
                            </article>
                        @endif
                    @elseif(($activityDetail['kind'] ?? '') === 'audit')
                        <div class="admin-audit-project-summary"><div><small>PERISTIWA AUDIT TERVERIFIKASI</small><h3>{{ $activityDetail['title'] }}</h3><p>{{ $activityDetail['module'] }} · {{ $activityDetail['event'] }}</p></div><div class="admin-audit-amount"><small>ID Log Audit</small><strong>#{{ $activityDetail['log_id'] }}</strong><span>{{ $activityDetail['created_at'] ? \Illuminate\Support\Carbon::parse($activityDetail['created_at'])->format('d M Y H:i') : '—' }}</span></div></div>
                        <article class="admin-audit-detail-card admin-audit-wide"><h3><x-polar-icon name="clipboard" size="17" /> Rincian Peristiwa</h3><p>{{ $activityDetail['description'] }}</p><dl><div><dt>Administrator</dt><dd>{{ $activityDetail['actor'] }}</dd></div><div><dt>Modul</dt><dd>{{ $activityDetail['module'] }}</dd></div><div><dt>Subjek</dt><dd>{{ $activityDetail['subject_type'] ?: '—' }} {{ $activityDetail['subject_id'] ? '#'.$activityDetail['subject_id'] : '' }}</dd></div><div><dt>Alamat IP</dt><dd>{{ $activityDetail['ip_address'] ?: '—' }}</dd></div></dl><p class="admin-audit-user-agent">{{ $activityDetail['user_agent'] ?: 'User-agent tidak tersedia' }}</p></article>
                        @if($activityDetail['related'] && ($activityDetail['related']['kind'] ?? '') === 'project')<article class="admin-audit-detail-card admin-audit-wide"><h3>Ringkasan proyek terkait</h3><p>{{ $activityDetail['related']['project_title'] }} · {{ $activityDetail['related']['project_code'] }} · {{ $activityDetail['related']['escrow_status'] }}</p></article>@endif
                    @elseif(($activityDetail['kind'] ?? '') === 'company')
                        <div class="admin-audit-project-summary"><div><small>AKTIVITAS MITRA</small><h3>{{ $activityDetail['company_name'] }}</h3><p>PIC: {{ $activityDetail['pic_name'] }} · {{ $activityDetail['email'] }}</p></div><div class="admin-audit-amount"><small>Status verifikasi</small><strong class="admin-audit-status-large">{{ $activityDetail['verification_status'] }}</strong></div></div>
                        <article class="admin-audit-detail-card admin-audit-wide"><h3>Profil perusahaan</h3><dl><div><dt>Telepon</dt><dd>{{ $activityDetail['phone'] }}</dd></div><div><dt>Alamat</dt><dd>{{ $activityDetail['address'] }}</dd></div><div><dt>Diverifikasi pada</dt><dd>{{ $activityDetail['verified_at'] ?: '—' }}</dd></div></dl>@if($activityDetail['rejection_reason'])<p>Catatan Admin: {{ $activityDetail['rejection_reason'] }}</p>@endif</article>
                        <article class="admin-audit-detail-card admin-audit-wide"><h3>Dokumen legalitas</h3>@forelse($activityDetail['documents'] as $doc)<div class="admin-audit-document-row"><span>{{ $doc['document_type'] ?? 'Dokumen' }} · {{ $doc['document_number'] ?? '—' }}</span><b>{{ $doc['verification_status'] ?? '—' }}</b></div>@empty<span class="admin-activity-muted">Belum ada dokumen legalitas tersimpan.</span>@endforelse</article>
                    @elseif(($activityDetail['kind'] ?? '') === 'job')
                        <div class="admin-audit-project-summary"><div><small>AKTIVITAS LOWONGAN</small><h3>{{ $activityDetail['job_title'] }}</h3><p>{{ $activityDetail['company_name'] }} · {{ $activityDetail['location'] }}</p></div><div class="admin-audit-amount"><small>Status</small><strong class="admin-audit-status-large">{{ $activityDetail['review_status'] }}</strong></div></div>
                        <article class="admin-audit-detail-card admin-audit-wide"><h3>Catatan verifikasi</h3><p>{{ $activityDetail['review_note'] ?: 'Belum ada catatan pemeriksaan.' }}</p><small>Diajukan: {{ $activityDetail['created_at'] ?: '—' }} · Ditinjau: {{ $activityDetail['reviewed_at'] ?: '—' }}</small></article>
                    @elseif(($activityDetail['kind'] ?? '') === 'user')
                        <div class="admin-audit-project-summary"><div><small>AKTIVITAS PENDAFTARAN AKUN</small><h3>{{ $activityDetail['full_name'] }}</h3><p>{{ $activityDetail['email'] }}</p></div><div class="admin-audit-amount"><small>Role</small><strong class="admin-audit-status-large">{{ $activityDetail['role'] }}</strong></div></div>
                        <article class="admin-audit-detail-card admin-audit-wide"><dl><div><dt>ID User</dt><dd>#{{ $activityDetail['user_id'] }}</dd></div><div><dt>Telepon</dt><dd>{{ $activityDetail['phone'] }}</dd></div><div><dt>Terdaftar</dt><dd>{{ $activityDetail['created_at'] ?: '—' }}</dd></div></dl></article>
                    @endif
                </div>
                <footer class="admin-activity-modal-foot"><span><x-polar-icon name="lock" size="15" /> Detail audit diambil dari record yang tersimpan pada database POLAR.</span><button type="button" wire:click="closeActivityDetail">Tutup</button></footer>
            </section>
        </div>
    @endif
</div>
