<div class="page-stack student-home-page">
<style>.company-profile-logo-link{display:inline-flex;flex:none;color:inherit;text-decoration:none;cursor:pointer}.company-profile-name-link{color:inherit;text-decoration:none}.company-profile-name-link:hover{text-decoration:underline}</style>
    <style>
        .dashboard-job-card .company-icon{position:relative;display:grid;place-items:center;overflow:hidden;flex:none}
        .dashboard-job-card .company-icon img{width:100%;height:100%;padding:4px;object-fit:contain;background:#fff;border-radius:inherit}
        .dashboard-job-card .jobs-company-logo-fallback{display:none;position:absolute;inset:0;place-items:center;background:#e7efff;color:#173653}
        .dashboard-job-card .company-icon:not(.has-logo) .jobs-company-logo-fallback,
        .dashboard-job-card .company-icon.logo-missing .jobs-company-logo-fallback{display:grid}
    </style>
    <section class="welcome-row student-home-welcome">
        <div>
            <span class="eyebrow student-home-eyebrow">PORTAL MAHASISWA • POLAR POLINELA</span>
            <h1 class="welcome-title">Selamat Datang, {{ $studentName }}! <span aria-hidden="true">👋</span></h1>
            <p class="muted welcome-text">Pantau lowongan terverifikasi dan status lamaranmu dalam satu tempat.</p>
        </div>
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
                        @if(!empty($job['company_user_id']))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $job['company_user_id']]) }}" class="company-profile-logo-link" aria-label="Lihat profil {{ $job['company'] }}">@endif
                        <span class="company-icon jobs-company-logo-frame {{ !empty($job['company_logo_url']) ? 'has-logo' : '' }}">
                            @if (!empty($job['company_logo_url']))
                                <img src="{{ $job['company_logo_url'] }}" alt="Logo {{ $job['company'] }}" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:contain;border-radius:inherit" onerror="this.hidden=true;this.parentElement.classList.add('logo-missing')">
                            @endif
                            <span class="jobs-company-logo-fallback" aria-hidden="true"><x-polar-icon name="building" size="21" /></span>
                        </span>@if(!empty($job['company_user_id']))</a>@endif
                        <div>
                            <h3>{{ $job['title'] }}</h3>
                            <p>@if(!empty($job['company_user_id']))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $job['company_user_id']]) }}" class="company-profile-name-link">{{ $job['company'] }}</a>@else{{ $job['company'] }}@endif</p>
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

    <section class="section-block student-home-tip-section">
        <div class="tip-banner student-home-tip-banner">
            <span class="tip-icon">✦</span>
            <p><strong>Tips POLAR:</strong> Pastikan CV dan portofolio selalu terbaru agar perusahaan dapat menilai pengalaman serta keahlianmu saat meninjau lamaran.</p>
            <a href="{{ route('student.account') }}" class="text-link" wire:navigate>Kelola Profil <span aria-hidden="true">→</span></a>
        </div>
    </section>
</div>
