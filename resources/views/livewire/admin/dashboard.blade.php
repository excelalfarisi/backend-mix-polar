<div class="admin-page admin-dashboard-page">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14" />
        <span>Beranda</span><x-polar-icon name="chevron-right" size="14" />
        <strong>Dashboard Statistik</strong>
    </div>

    <section class="admin-page-heading admin-dashboard-heading">
        <div>
            <h1>Dashboard Eksekutif &amp; Manajemen Pusat Karir POLAR</h1>
            <p>Monitoring penempatan magang industri, verifikasi mitra, lowongan kerja, transaksi proyek freelance, dan penanganan laporan pada ekosistem POLAR Politeknik Negeri Lampung.</p>
        </div>
    </section>

    <section class="admin-dashboard-stat-grid" aria-label="Statistik utama POLAR">
        <article class="admin-dashboard-stat-card">
            <div class="admin-dashboard-stat-top">
                <span>MITRA INDUSTRI &amp;<br>PERUSAHAAN</span>
                <span class="admin-dashboard-stat-icon mint"><x-polar-icon name="building" size="24" /></span>
            </div>
            <div class="admin-dashboard-stat-value">{{ number_format($totalCompanies, 0, ',', '.') }} <small>Mitra</small></div>
            <div class="admin-dashboard-stat-divider"></div>
            <div class="admin-dashboard-stat-foot">
                <span><strong>{{ number_format($verifiedCompanies, 0, ',', '.') }}</strong> BAAK Verif</span>
                <span class="admin-dashboard-chip peach">{{ number_format($companiesNotApproved, 0, ',', '.') }} Kurasi Legal</span>
            </div>
        </article>

        <article class="admin-dashboard-stat-card">
            <div class="admin-dashboard-stat-top">
                <span>LOWONGAN &amp;<br>PROYEK AKTIF</span>
                <span class="admin-dashboard-stat-icon navy"><x-polar-icon name="workflow" size="24" /></span>
            </div>
            <div class="admin-dashboard-stat-value">{{ number_format($activePrimaryMetric, 0, ',', '.') }} <small>{{ $activePrimaryUnit }}</small></div>
            <div class="admin-dashboard-stat-divider"></div>
            <div class="admin-dashboard-stat-foot">
                <span><strong>{{ number_format($activeMbkmPositions, 0, ',', '.') }}</strong> MBKM <i>•</i> <strong>{{ number_format($activeGigs, 0, ',', '.') }}</strong> Jasa</span>
                <span class="admin-dashboard-chip blue" title="Nilai {{ number_format($activeProjectOrders, 0, ',', '.') }} pesanan aktif">
                    @if ($activeProjectValue >= 1000000)
                        Rp {{ number_format($activeProjectValue / 1000000, 1, ',', '.') }} jt
                    @else
                        Rp {{ number_format($activeProjectValue, 0, ',', '.') }}
                    @endif
                </span>
            </div>
        </article>
    </section>

    @if ($successNotice !== '')
        <section class="admin-dashboard-success-notice" role="status" aria-live="polite">
            <span class="admin-dashboard-success-icon"><x-polar-icon name="check-circle" size="22" /></span>
            <div class="admin-dashboard-success-copy">
                <p><strong>Persetujuan Berhasil</strong> — {{ $successNotice }}</p>
                <small>Baru saja</small>
            </div>
            <button type="button" wire:click="dismissNotice" aria-label="Tutup notifikasi">
                <x-polar-icon name="x" size="18" />
            </button>
        </section>
    @endif

    @if ($errorNotice !== '')
        <section class="admin-dashboard-error-notice" role="alert" aria-live="assertive">
            <x-polar-icon name="alert-circle" size="20" />
            <p>{{ $errorNotice }}</p>
            <button type="button" wire:click="dismissNotice" aria-label="Tutup pesan"><x-polar-icon name="x" size="17" /></button>
        </section>
    @endif

    <section class="admin-dashboard-priority-card">
        <div class="admin-dashboard-priority-heading">
            <div>
                <h2><i class="admin-alert-dot"></i> Verifikasi &amp; Tindakan Prioritas Admin</h2>
                <p>Pengajuan legalitas mitra dan lowongan yang masih memerlukan pemeriksaan serta persetujuan Admin POLAR.</p>
            </div>
            <a class="admin-dashboard-all-link" href="{{ $priorityTab === 'companies' ? route('admin.module', ['section' => 'mitra-perusahaan']) : route('admin.job-verification') }}" wire:navigate>
                Lihat Semua Antrean <x-polar-icon name="chevron-right" size="16" />
            </a>
        </div>

        <div class="admin-dashboard-tabs" role="tablist" aria-label="Antrean verifikasi">
            <button type="button" role="tab" aria-selected="{{ $priorityTab === 'companies' ? 'true' : 'false' }}" class="admin-dashboard-tab {{ $priorityTab === 'companies' ? 'active' : '' }}" wire:click="showPriorityTab('companies')">
                Mitra Perusahaan <b class="mint-count">{{ number_format($pendingCompanyActions, 0, ',', '.') }}</b>
            </button>
            <button type="button" role="tab" aria-selected="{{ $priorityTab === 'jobs' ? 'true' : 'false' }}" class="admin-dashboard-tab {{ $priorityTab === 'jobs' ? 'active' : '' }}" wire:click="showPriorityTab('jobs')">
                Lowongan Baru <b class="blue-count">{{ number_format($pendingJobs, 0, ',', '.') }}</b>
            </button>
        </div>

        <div class="admin-dashboard-queue">
            @if ($priorityTab === 'companies')
                @forelse ($pendingCompanyRows as $company)
                    <article class="admin-dashboard-queue-row">
                        <span class="admin-dashboard-queue-avatar">{{ mb_strtoupper(mb_substr($company->company_name, 0, 2)) }}</span>
                        <div class="admin-dashboard-queue-main">
                            <div class="admin-dashboard-queue-title">
                                <strong>{{ $company->company_name }}</strong>
                                <span class="admin-dashboard-chip dark">Menunggu Verifikasi</span>
                            </div>
                            <div class="admin-dashboard-queue-sub">Pengajuan Pembuatan akun Perusahaan <b>•</b> {{ $company->address ?: 'Domisili belum dilengkapi' }}</div>
                            <div class="admin-dashboard-queue-meta">
                                <span><x-polar-icon name="user" size="13" /> PIC: {{ $company->pic_name ?: 'Belum ditentukan' }}</span>
                                <span>•</span>
                                <span><x-polar-icon name="clock" size="13" /> Diajukan {{ \Illuminate\Support\Carbon::parse($company->created_at)->diffForHumans() }}</span>
                            </div>
                        </div>
                        <div class="admin-dashboard-queue-actions">
                            <a href="{{ route('admin.module', ['section' => 'mitra-perusahaan']) }}" wire:navigate class="admin-dashboard-button secondary">Detail Legalitas</a>
                            <button type="button" class="admin-dashboard-button primary" wire:click="approveCompany({{ $company->id_company }})" wire:confirm="Setujui verifikasi mitra ini?" wire:loading.attr="disabled" wire:target="approveCompany">
                                <x-polar-icon name="check" size="15" /> Setujui
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="admin-dashboard-empty">
                        <span><x-polar-icon name="check-circle" size="22" /></span>
                        <div>
                            <strong>Tidak ada pengajuan mitra yang menunggu pemeriksaan</strong>
                            <small>{{ $pendingLegalDocuments > 0 ? $pendingLegalDocuments . ' dokumen legalitas masih memerlukan pemeriksaan. Buka direktori mitra untuk melihat dokumennya.' : 'Semua pengajuan verifikasi mitra yang masuk sudah ditinjau.' }}</small>
                        </div>
                    </div>
                @endforelse
            @else
                @forelse ($pendingJobRows as $job)
                    <article class="admin-dashboard-queue-row">
                        <span class="admin-dashboard-queue-avatar navy">{{ mb_strtoupper(mb_substr($job->company_name, 0, 2)) }}</span>
                        <div class="admin-dashboard-queue-main">
                            <div class="admin-dashboard-queue-title">
                                <strong>{{ $job->company_name }}</strong>
                                <span class="admin-dashboard-chip teal">Menunggu Review BAAK</span>
                                @if ($job->conversion_sks)<span class="admin-dashboard-chip mint">{{ $job->conversion_sks }} SKS</span>@endif
                            </div>
                            <div class="admin-dashboard-queue-sub">
                                Pengajuan {{ $job->quota_students ? $job->quota_students . ' kuota posisi' : 'lowongan baru · kuota belum ditentukan' }}: <b>{{ $job->title }}</b>
                            </div>
                            <div class="admin-dashboard-queue-meta">
                                <span><x-polar-icon name="user" size="13" /> PIC: {{ $job->pic_name ?: 'Belum tercatat' }}</span>
                                <span>•</span>
                                <span><x-polar-icon name="clock" size="13" /> Diajukan {{ $job->baak_review_submitted_at ? \Illuminate\Support\Carbon::parse($job->baak_review_submitted_at)->diffForHumans() : \Illuminate\Support\Carbon::parse($job->created_at)->diffForHumans() }}</span>
                            </div>
                        </div>
                        <div class="admin-dashboard-queue-actions">
                            <a href="{{ route('admin.job-verification') }}" wire:navigate class="admin-dashboard-button secondary">Detail Lowongan</a>
                            <button type="button" class="admin-dashboard-button primary" wire:click="approveJob({{ $job->id_job }})" wire:confirm="Setujui dan publikasikan lowongan ini?">
                                <x-polar-icon name="check" size="15" /> Setujui
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="admin-dashboard-empty">
                        <span><x-polar-icon name="check-circle" size="22" /></span>
                        <div><strong>Tidak ada lowongan yang menunggu verifikasi</strong><small>Semua lowongan yang diajukan sudah ditinjau oleh Admin POLAR.</small></div>
                    </div>
                @endforelse
            @endif
        </div>
    </section>
</div>
