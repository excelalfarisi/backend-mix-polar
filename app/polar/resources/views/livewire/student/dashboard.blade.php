<div class="page-stack student-home-page">
    <section class="welcome-row student-home-welcome">
        <div>
            <span class="eyebrow student-home-eyebrow">PORTAL MAHASISWA • POLAR POLINELA</span>
            <h1 class="welcome-title">Selamat Datang, {{ $studentName }}! <span aria-hidden="true">👋</span></h1>
            <p class="muted welcome-text">Pantau lowongan terverifikasi, perkembangan proyek freelance, dan status lamaranmu dalam satu tempat.</p>
        </div>
        <a href="{{ route('student.projects') }}" class="soft-link-button" wire:navigate>
            <x-polar-icon name="folder" size="17" />
            Proyek Saya ({{ number_format($activeProjectCount, 0, ',', '.') }} Aktif)
            <span aria-hidden="true">→</span>
        </a>
    </section>

    @if ($notice !== '')
        <div class="notice-banner student-home-notice" role="status" aria-live="polite">
            <span>{{ $notice }}</span>
            <button type="button" wire:click="$set('notice', '')" aria-label="Tutup pemberitahuan">×</button>
        </div>
    @endif

    <section class="stat-grid student-home-stat-grid" aria-label="Ringkasan aktivitas mahasiswa">
        <a href="{{ route('student.jobs') }}" wire:navigate class="stat-card stat-card-link stat-card-jobs" aria-label="Buka daftar {{ $availableJobsCount }} lowongan terverifikasi">
            <div class="stat-card-top">
                <span class="stat-icon"><x-polar-icon name="briefcase" size="21" /></span>
                <span class="pill pill-teal">+{{ number_format($newJobsThisWeek, 0, ',', '.') }} Minggu Ini</span>
            </div>
            <p class="muted">Lowongan Tersedia</p>
            <strong class="stat-value">{{ number_format($availableJobsCount, 0, ',', '.') }} <small>Terverifikasi</small></strong>
            <span class="stat-card-action">Jelajahi semua lowongan <b aria-hidden="true">↗</b></span>
        </a>

        <a href="{{ route('student.projects') }}" wire:navigate class="stat-card stat-card-link stat-card-projects" aria-label="Buka {{ $activeProjectCount }} proyek aktif">
            <div class="stat-card-top">
                <span class="stat-icon"><x-polar-icon name="folder" size="21" /></span>
                <span class="pill pill-blue">Sedang Dikerjakan</span>
            </div>
            <p class="muted">Proyek Aktif</p>
            <strong class="stat-value">{{ number_format($activeProjectCount, 0, ',', '.') }} <small>Proyek</small></strong>
            <span class="accent-text"><x-polar-icon name="shield" size="14" /> Nilai proyek berjalan: Rp {{ number_format($activeProjectValue, 0, ',', '.') }}</span>
            <span class="stat-card-action">Pantau progres proyek <b aria-hidden="true">↗</b></span>
        </a>

        <a href="{{ route('student.jobs') }}" wire:navigate class="stat-card stat-card-link stat-card-applications" aria-label="Buka halaman status lamaran">
            <div class="stat-card-top">
                <span class="stat-icon"><x-polar-icon name="clipboard" size="21" /></span>
                <span class="pill pill-orange">{{ number_format($applicationReviewingCount, 0, ',', '.') }} Dalam Review</span>
            </div>
            <p class="muted">Status Lamaran Saya</p>
            <strong class="stat-value">{{ number_format($applicationActiveCount, 0, ',', '.') }} <small>Aktif</small></strong>
            <span class="warning-text">{{ number_format($applicationTotalCount, 0, ',', '.') }} total lamaran tercatat</span>
            <span class="stat-card-action">Lihat status dan riwayat lamaran <b aria-hidden="true">↗</b></span>
        </a>
    </section>

    <section class="section-block student-home-jobs-section">
        <div class="section-heading">
            <div>
                <h2>Lowongan Terverifikasi untuk Kamu</h2>
                <p class="muted">Lowongan yang telah dipublikasikan mitra terverifikasi dan lolos pemeriksaan.</p>
            </div>
            <a href="{{ route('student.jobs') }}" class="text-link" wire:navigate>Lihat Semua Lowongan <x-polar-icon name="arrow" size="15" /></a>
        </div>

        <div class="student-home-results-line">
            <span><i></i> {{ number_format($availableJobsCount, 0, ',', '.') }} lowongan tersedia dari database POLAR</span>
            <span>Rekomendasi terbaru</span>
        </div>

        <div class="job-grid dashboard-job-grid">
            @forelse ($recommendedJobs as $job)
                <article class="job-card compact-job-card dashboard-job-card {{ $job['closed'] ? 'dashboard-job-card-closed' : '' }}" wire:key="home-job-{{ $job['id'] }}">
                    <a class="dashboard-job-card-overlay" href="{{ route('student.job-detail', ['job' => $job['id']]) }}" wire:navigate aria-label="Lihat detail {{ $job['title'] }}"></a>
                    <div class="job-badges dashboard-job-badges">
                        <span class="dark-badge">Mitra Terverifikasi</span>
                        <span class="light-badge">{{ $job['type'] }}</span>
                        <button
                            class="bookmark-button jobs-bookmark-button {{ $job['saved'] ? 'saved' : '' }}"
                            type="button"
                            wire:click="toggleSave({{ $job['id'] }})"
                            aria-label="{{ $job['saved'] ? 'Hapus lowongan dari simpanan' : 'Simpan lowongan' }}"
                            aria-pressed="{{ $job['saved'] ? 'true' : 'false' }}"
                            title="{{ $job['saved'] ? 'Tersimpan' : 'Simpan lowongan' }}"
                        ><x-polar-icon name="bookmark" size="17" /></button>
                    </div>

                    <div class="job-title-row dashboard-job-title-row">
                        <span class="company-icon"><x-polar-icon name="{{ $job['icon'] }}" size="21" /></span>
                        <div>
                            <h3>{{ $job['title'] }}</h3>
                            <p>{{ $job['company'] }}</p>
                        </div>
                    </div>

                    <p class="job-meta dashboard-job-meta"><x-polar-icon name="pin" size="14" /> {{ $job['location'] }}</p>
                    <p class="job-salary">{{ $job['salary'] }}</p>

                    <div class="tag-list dashboard-job-tags">
                        @forelse ($job['tags'] as $tag)
                            <span>{{ $tag }}</span>
                        @empty
                            <span>Keahlian belum dicantumkan</span>
                        @endforelse
                    </div>

                    <div class="dashboard-job-footer">
                        <small>{{ $job['published_note'] }}</small>
                        @if ($job['has_applied'])
                            <span class="pill pill-blue">Sudah Melamar</span>
                        @elseif ($job['closed'])
                            <span class="pill pill-orange">Pendaftaran Ditutup</span>
                        @else
                            <span class="dashboard-job-detail-link">Lihat Detail <b aria-hidden="true">→</b></span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state dashboard-empty-state">
                    <x-polar-icon name="briefcase" size="31" />
                    <h3>Belum ada lowongan yang tersedia</h3>
                    <p>Lowongan akan muncul di sini setelah perusahaan terverifikasi dan pengajuan lolos pemeriksaan.</p>
                    <a href="{{ route('student.jobs') }}" class="button button-soft" wire:navigate>Buka halaman Lowongan</a>
                </div>
            @endforelse
        </div>
    </section>

    <section class="section-block student-home-projects-section">
        <div class="section-heading">
            <div>
                <h2>Proyek Saya</h2>
                <p class="muted">Pantau proyek yang sedang berjalan atau memerlukan revisi dari klien.</p>
            </div>
            <a href="{{ route('student.projects') }}" class="text-link" wire:navigate>Kelola Semua Proyek <x-polar-icon name="arrow" size="15" /></a>
        </div>

        <div class="project-preview-grid">
            @forelse ($activeProjects as $project)
                <article class="project-preview-card dashboard-project-card dashboard-project-{{ strtolower($project['status_key']) }}" wire:key="home-project-{{ $project['order_id'] }}">
                    <div class="between">
                        <span class="pill {{ $project['status_key'] === 'REVISION' ? 'pill-orange' : 'pill-teal' }}">{{ $project['status'] }}</span>
                        <small class="muted">#{{ $project['code'] }}</small>
                    </div>
                    <h3>{{ $project['title'] }}</h3>
                    <p>Klien: <strong>{{ $project['client'] }}</strong></p>

                    @if ($project['progress'] !== null)
                        <div class="progress-box">
                            <div class="between">
                                <strong>{{ $project['total_stages'] > 0 && $project['current_stage'] > 0 ? 'Tahap '.$project['current_stage'].' dari '.$project['total_stages'] : 'Progres pengerjaan' }}</strong>
                                <b>{{ $project['progress'] }}%</b>
                            </div>
                            <div class="progress-track"><span style="width:{{ $project['progress'] }}%"></span></div>
                        </div>
                    @else
                        <div class="dashboard-project-no-progress">Progres belum diperbarui oleh tim proyek.</div>
                    @endif

                    <div class="between project-preview-bottom">
                        <div>
                            <strong>{{ $project['price_label'] }}</strong>
                            <small class="muted">◷ Tenggat: {{ $project['deadline'] }}</small>
                        </div>
                        <a href="{{ route('student.project-detail', ['order' => $project['order_id']]) }}" class="button {{ $project['status_key'] === 'REVISION' ? 'button-primary' : 'button-soft' }}" wire:navigate>
                            {{ $project['status_key'] === 'REVISION' ? 'Lihat Revisi' : 'Detail Proyek' }}
                        </a>
                    </div>
                </article>
            @empty
                <div class="empty-state dashboard-empty-state">
                    <x-polar-icon name="folder" size="31" />
                    <h3>Belum ada proyek yang sedang berjalan</h3>
                    <p>Penawaran proyek yang kamu terima dan pesanan yang dikonfirmasi akan ditampilkan di sini.</p>
                    <a href="{{ route('student.projects') }}" class="button button-soft" wire:navigate>Lihat Proyek Saya</a>
                </div>
            @endforelse
        </div>

        <a class="history-banner dashboard-history-banner" href="{{ route('student.projects') }}" wire:navigate>
            <span class="history-icon"><x-polar-icon name="check" size="22" /></span>
            <span>
                <strong>Riwayat Pengerjaan: {{ number_format($completedProjectCount, 0, ',', '.') }} proyek selesai</strong>
                <small>Total nilai proyek selesai: <b>Rp {{ number_format($completedProjectValue, 0, ',', '.') }}</b></small>
            </span>
            <b class="text-link">Lihat Riwayat Proyek →</b>
        </a>

        <div class="tip-banner student-home-tip-banner">
            <span class="tip-icon">✦</span>
            <p><strong>Tips POLAR:</strong> Pastikan CV dan portofolio selalu terbaru agar perusahaan dapat menilai pengalaman serta keahlianmu saat meninjau lamaran.</p>
            <a href="{{ route('student.account') }}" class="text-link" wire:navigate>Kelola Profil <span aria-hidden="true">→</span></a>
        </div>
    </section>
</div>
