<div class="page-stack jobs-page">
<style>.company-profile-logo-link{display:inline-flex;flex:none;color:inherit;text-decoration:none;cursor:pointer}.company-profile-name-link{color:inherit;text-decoration:none}.company-profile-name-link:hover{text-decoration:underline}</style>
    <header class="jobs-title-row">
        <div class="jobs-heading-copy">
            <span class="eyebrow jobs-eyebrow"><i></i> PORTAL KARIR VOKASI • POLITEKNIK NEGERI LAMPUNG</span>
            <h1 class="page-title">Lowongan Kerja</h1>
            <p class="muted">Temukan peluang kerja yang sesuai dengan kemampuan dan kualifikasimu</p>
        </div>

        <aside class="application-summary jobs-application-summary">
            <span class="summary-icon"><x-polar-icon name="clipboard" size="24" /></span>
            <div class="application-summary-main">
                <small>Status Lamaran Saya</small>
                <div class="application-total"><strong>{{ $applicationActiveCount }}</strong><b>Aktif</b></div>
            </div>
            <span class="review-summary">{{ $applicationReviewingCount }} Dalam Review<br>HRD mitra</span>
            <button type="button" class="application-history-link" wire:click="showApplicationHistory">
                Cek Riwayat Lamaran <span aria-hidden="true">→</span>
            </button>
        </aside>
    </header>

    @if ($notice)
        <div class="notice-banner jobs-notice" role="status" aria-live="polite">
            <span>{{ $notice }}</span>
            <button type="button" wire:click="$set('notice', '')" aria-label="Tutup pemberitahuan">×</button>
        </div>
    @endif

    <section class="search-filter-panel jobs-search-panel" aria-label="Filter lowongan">
        <div class="search-filter-line jobs-search-line">
            <div class="verified-info jobs-result-meta">
                <i></i>
                <span>Menampilkan <strong>{{ $resultCount }} dari {{ $publishedCount }} Lowongan</strong> Terverifikasi • Terbaru</span>
            </div>

            <button
                type="button"
                class="button button-soft filter-toggle jobs-filter-toggle"
                wire:click="toggleFilters"
                aria-expanded="{{ $showFilters ? 'true' : 'false' }}"
                aria-controls="jobs-filter-dropdown"
            >
                <x-polar-icon name="filter" size="17" />
                Filter
                <b>{{ $filterCount }}</b>
            </button>
        </div>

        <div class="chip-row jobs-chips" role="group" aria-label="Filter cepat">
            @foreach ($quickFilters as $filter)
                <button
                    type="button"
                    class="filter-chip {{ $activeFilter === $filter['value'] ? 'selected' : '' }}"
                    wire:click="setFilter(@js($filter['value']))"
                    aria-pressed="{{ $activeFilter === $filter['value'] ? 'true' : 'false' }}"
                >
                    {{ $filter['label'] }}
                </button>
            @endforeach
        </div>

        @if ($showFilters)
            <div id="jobs-filter-dropdown" class="jobs-filter-dropdown" wire:click.outside="closeFilters">
                <div class="jobs-filter-heading">
                    <div>
                        <strong>Filter Lowongan</strong>
                        <small>Pilih kriteria untuk menyaring lowongan dari database.</small>
                    </div>
                    <button type="button" class="jobs-filter-close" wire:click="closeFilters" aria-label="Tutup filter">×</button>
                </div>

                <div class="jobs-filter-grid">
                    <label class="jobs-filter-field">
                        <span>Jenis pekerjaan</span>
                        <select wire:model.live="typeFilter">
                            <option value="">Semua jenis pekerjaan</option>
                            @foreach ($typeOptions as $option)
                                <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="jobs-filter-field">
                        <span>Kategori</span>
                        <select wire:model.live="categoryFilter">
                            <option value="">Semua kategori</option>
                            @foreach ($categoryOptions as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="jobs-filter-field">
                        <span>Lokasi</span>
                        <select wire:model.live="locationFilter">
                            <option value="">Semua lokasi</option>
                            @foreach ($locationOptions as $location)
                                <option value="{{ $location }}">{{ $location }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="jobs-filter-field">
                        <span>Urutkan hasil</span>
                        <select wire:model.live="sortBy">
                            <option value="recommended">Terbaru</option>
                            <option value="salary_desc">Gaji tertinggi</option>
                            <option value="deadline">Tenggat terdekat</option>
                        </select>
                    </label>
                </div>

                <label class="jobs-filter-checkbox">
                    <input type="checkbox" wire:model.live="minimumSalary">
                    <span>Gaji minimal Rp 2.000.000 per bulan</span>
                </label>

                <div class="jobs-filter-footer">
                    <button type="button" class="button button-text" wire:click="clearFilters">Reset filter</button>
                    <button type="button" class="button button-primary" wire:click="applyFilters">Terapkan filter</button>
                </div>
            </div>
        @endif
    </section>

    <section class="job-grid listing-job-grid jobs-listing-grid" aria-label="Daftar lowongan kerja" wire:loading.class="jobs-loading">
        @forelse ($jobs as $index => $job)
            <article wire:key="job-card-{{ $job['id'] }}" class="job-card listing-job-card jobs-listing-card {{ $index < 2 ? 'job-card-featured' : 'job-card-standard' }} {{ $job['closed'] ? 'job-card-closed' : '' }}">
                <div class="job-card-main">
                    <div class="job-badges jobs-card-badges">
                        <div class="job-badge-group">
                            @if ($job['badge'])
                                <span class="teal-badge jobs-verified-badge"><x-polar-icon name="shield" size="12" />{{ $job['badge'] }}</span>
                            @endif
                            <span class="light-badge">{{ $job['type'] }}</span>
                            @if ($job['category_short'])
                                <span class="light-badge category-short-badge">{{ $job['category_short'] }}</span>
                            @endif
                        </div>
                        <button
                            type="button"
                            class="bookmark-button jobs-bookmark-button {{ in_array($job['id'], $savedJobs, true) ? 'saved' : '' }}"
                            wire:click="toggleSave({{ $job['id'] }})"
                            aria-label="{{ in_array($job['id'], $savedJobs, true) ? 'Hapus dari simpanan' : 'Simpan lowongan' }}"
                            aria-pressed="{{ in_array($job['id'], $savedJobs, true) ? 'true' : 'false' }}"
                        ><x-polar-icon name="bookmark" size="18" /></button>
                    </div>

                    <div class="job-title-row jobs-card-title-row">
                        @if(!empty($job['company_user_id']))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $job['company_user_id']]) }}" class="company-profile-logo-link" aria-label="Lihat profil {{ $job['company_name'] ?? 'Perusahaan' }}">@endif
                        <span
                            wire:key="job-company-logo-{{ $job['company_id'] ?: $job['id'] }}-{{ md5((string) ($job['company_logo_url'] ?? '')) }}"
                            class="company-icon jobs-company-logo-frame {{ !empty($job['company_logo_url']) ? 'has-logo' : '' }}"
                            aria-label="Logo {{ $job['company_name'] ?? 'Perusahaan' }}"
                        >
                            @if (!empty($job['company_logo_url']))
                                <img
                                    class="jobs-company-logo-image"
                                    src="{{ $job['company_logo_url'] }}"
                                    alt="Logo {{ $job['company_name'] ?? 'Perusahaan' }}"
                                    loading="lazy"
                                    decoding="async"
                                    onerror="this.hidden=true;this.parentElement.classList.add('logo-missing')"
                                >
                            @endif
                            <span class="jobs-company-logo-fallback" aria-hidden="true">
                                <x-polar-icon name="building" size="23" />
                            </span>
                        </span>@if(!empty($job['company_user_id']))</a>@endif
                        <div class="jobs-title-content">
                            <h3>{{ $job['title'] }}</h3>
                            <p title="{{ $job['company'] }}">@if(!empty($job['company_user_id']))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $job['company_user_id']]) }}" class="company-profile-name-link">{{ $job['company'] }}</a>@else{{ $job['company'] }}@endif</p>
                        </div>
                    </div>

                    <div class="job-info-row jobs-card-info">
                        <span class="jobs-location"><x-polar-icon name="pin" size="15" /> <span>{{ $job['location'] }}</span></span>
                        <strong class="job-salary jobs-card-salary"><x-polar-icon name="wallet" size="15" /> <span>{{ $job['salary'] }}</span></strong>
                    </div>

                    <div class="tag-list jobs-skill-tags">
                        @forelse ($job['tags'] as $tag)
                            <span>{{ $tag }}</span>
                        @empty
                            <span>Keahlian belum dicantumkan</span>
                        @endforelse
                    </div>

                    @if ($job['extra'])
                        <div class="jobs-extra-row">
                            @if ($job['closed'])
                                <span class="deadline-badge"><x-polar-icon name="clock" size="12" /> {{ $job['extra'] }} • Ditutup</span>
                            @else
                                <span class="extra-badge"><x-polar-icon name="clock" size="12" /> {{ $job['extra'] }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                <footer class="job-card-footer jobs-card-footer">
                    <small class="jobs-card-note {{ $job['closed'] ? 'jobs-closed-note' : '' }}">
                        @if ($job['closed']) <x-polar-icon name="clock" size="13" /> @else <x-polar-icon name="calendar" size="13" /> @endif
                        <span>{{ $job['note'] }}</span>
                    </small>
                    <div class="button-group jobs-card-actions">
                        <a class="button button-soft button-small jobs-detail-button" href="{{ route('student.job-detail', ['job' => $job['id']]) }}" wire:navigate>Lihat Detail</a>
                        @if (! $job['closed'] && ! $job['has_applied'])
                            <a class="button button-primary button-small jobs-apply-button" href="{{ route('student.job-detail', ['job' => $job['id']]) }}" wire:navigate>Lamar</a>
                        @elseif ($job['has_applied'])
                            <button type="button" class="button button-soft button-small jobs-apply-button" disabled>Sudah Melamar</button>
                        @endif
                    </div>
                </footer>
            </article>
        @empty
            <div class="empty-state jobs-empty-state">
                <x-polar-icon name="search" size="32" />
                <h3>Lowongan tidak ditemukan</h3>
                <p>Ubah kata kunci atau kriteria filter, lalu coba lagi.</p>
                <button class="button button-soft" type="button" wire:click="resetFilters">Reset pencarian dan filter</button>
            </div>
        @endforelse
    </section>

    <p class="demo-note jobs-demo-note">Data lowongan, perusahaan, kategori, keahlian, dan ringkasan lamaran dibaca dari database POLAR. Bookmark disimpan pada tabel job_bookmarks.</p>
</div>
