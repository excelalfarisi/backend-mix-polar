<div class="cp-page cp-jobs-page">
    @include('livewire.company.partials.notice')
    <div class="cp-breadcrumb"><span>Portal Mitra Industri</span><b>›</b><span>Manajemen Lowongan</span><b>›</b><strong>Daftar & Kelola Lowongan</strong></div>
    <div class="cp-title-row"><div><h1>Daftar & Kelola Lowongan Pekerjaan</h1><p>Kelola status publikasi, tinjau progres seleksi kandidat vokasi Polinela, dan perbarui rincian lowongan magang & rekrutmen industri terpadu.</p></div><button type="button" class="cp-dark-button" wire:click="showCreateJobInfo"><span>＋</span> Pasang Lowongan Baru</button></div>

    <section class="cp-job-stats">
        <article class="cp-job-stat"><div class="cp-stat-label">TOTAL POSISI <span class="cp-stat-icon blue">▣</span></div><strong>{{ number_format($stats['total']) }}</strong><small>Posisi</small><div class="cp-stat-foot">ⓘ Total lowongan terdaftar</div></article>
        <article class="cp-job-stat active"><div class="cp-stat-label">LOWONGAN AKTIF <span class="cp-stat-icon teal">◉</span></div><strong>{{ number_format($stats['active']) }}</strong><small>Aktif</small><div class="cp-stat-foot">Menerima lamaran masuk</div></article>
        <article class="cp-job-stat"><div class="cp-stat-label">ARSIP / NONAKTIF <span class="cp-stat-icon pale">▣</span></div><strong>{{ number_format($stats['inactive']) }}</strong><small>Selesai</small><div class="cp-stat-foot">Batch / posisi yang ditutup</div></article>
        <article class="cp-job-stat dark"><div class="cp-stat-label">TOTAL PELAMAR TERDATA <span class="cp-count-badge">{{ number_format($stats['applicants']) }}</span></div><div class="cp-stat-metrics"><span>Review Berkas <b>{{ number_format($stats['submitted']) }}</b></span><span>Seleksi / Wawancara <b>{{ number_format($stats['reviewing']) }}</b></span><span>Lolos Final <b>{{ number_format($stats['accepted']) }}</b></span></div></article>
    </section>

    <section class="cp-job-tools">
        <div class="cp-job-tabs" role="tablist" aria-label="Filter status lowongan">
            <button type="button" class="{{ $jobTab === 'all' ? 'selected' : '' }}" wire:click="setJobTab('all')">Semua Lowongan <b>{{ $stats['total'] }}</b></button>
            <button type="button" class="{{ $jobTab === 'active' ? 'selected' : '' }}" wire:click="setJobTab('active')">Aktif Berjalan <b>{{ $stats['active'] }}</b></button>
            <button type="button" class="{{ $jobTab === 'review' ? 'selected' : '' }}" wire:click="setJobTab('review')">Menunggu Kurasi BAAK <b>{{ $stats['review'] }}</b></button>
            <button type="button" class="{{ $jobTab === 'inactive' ? 'selected' : '' }}" wire:click="setJobTab('inactive')">Nonaktif / Selesai <b>{{ $stats['inactive'] }}</b></button>
            <button type="button" class="{{ $jobTab === 'draft' ? 'selected' : '' }}" wire:click="setJobTab('draft')">Draf <b>{{ $stats['draft'] }}</b></button>
        </div>
        <div class="cp-showing cp-company-showing">
            <span class="cp-company-logo {{ !empty($companyData['logo_url']) ? 'has-logo' : '' }}">
                @if (!empty($companyData['logo_url']))
                    <img src="{{ $companyData['logo_url'] }}" alt="Logo {{ $companyData['name'] }}" loading="lazy" onerror="this.remove();this.parentElement.classList.add('logo-missing')">
                @endif
                <span class="cp-company-logo-fallback"><x-polar-icon name="building-2" size="17" /></span>
            </span>
            <span>Menampilkan lowongan milik <strong>{{ $companyData['name'] }}</strong></span>
        </div>
        <div class="cp-job-filters">
            <label class="cp-filter-search"><x-polar-icon name="search" size="15"/><input type="search" wire:model.live.debounce.350ms="search" placeholder="Cari judul posisi, keahlian (Vue, Figma, IoT), atau kode" aria-label="Cari lowongan"></label>
            <select wire:model.live="jobScheme"><option value="all">Skema: Semua Skema</option>@foreach($schemes as $scheme)<option value="{{ $scheme }}">{{ $scheme }}</option>@endforeach</select>
            <select wire:model.live="jobMajor"><option value="all">Jurusan: Semua Program Studi</option>@foreach($majors as $major)<option value="{{ $major }}">{{ $major }}</option>@endforeach</select>
            <select wire:model.live="jobSort"><option value="newest">Urutkan: Terbaru</option><option value="oldest">Terlama</option><option value="applicants">Pelamar Terbanyak</option></select>
        </div>
    </section>

    <section class="cp-job-list">
        @forelse($jobs as $job)
            <article class="cp-job-card" wire:key="company-job-{{ $job['id'] }}">
                <div class="cp-job-card-main">
                    <div class="cp-card-chips"><span class="cp-pill {{ $job['active'] ? 'green' : ($job['status'] === 'DRAFT' ? 'muted' : 'orange') }}">● {{ $job['status_label'] }}</span>@if($job['conversion_sks'])<span class="cp-pill blue">◇ MBKM {{ $job['conversion_sks'] }} SKS SIAKAD</span>@endif @if($companyData['verified'])<span class="cp-pill navy">◉ MITRA TERVERIFIKASI</span>@endif <span class="cp-code">Kode: #J-{{ str_pad($job['id'], 4, '0', STR_PAD_LEFT) }}</span></div>
                    <h2>{{ $job['title'] }}</h2>
                    <div class="cp-job-meta"><span>⌖ {{ $job['location'] }}</span><i>•</i><span>▣ {{ $job['type'] }}</span></div>
                    <div class="cp-salary">▣ {{ $job['salary'] }}</div>
                    <div class="cp-deadline">◷ Batas: {{ $job['deadline'] }} @if($job['days_left'] !== null && $job['days_left'] >= 0) (Sisa {{ $job['days_left'] }} Hari) @endif</div>
                    <div class="cp-targets"><span>Sasaran Prodi:</span> <b>{{ count($job['majors']) ? implode(', ', $job['majors']) : 'Belum ditentukan pada detail lowongan' }}</b> <span>• Kategori {{ $job['category'] }}</span> @if($job['quota'])<span>• Kuota {{ $job['quota'] }} Mahasiswa</span>@endif</div>
                    <div class="cp-tags">@forelse($job['skills'] as $skill)<span>{{ $skill }}</span>@empty<span>Keahlian belum ditentukan</span>@endforelse</div>
                    <div class="cp-published">◉ Data lowongan tersimpan pada {{ $job['created'] }}</div>
                </div>
                <aside class="cp-job-pipeline">
                    <div class="cp-pipeline-heading"><strong>PROGRESS PIPELINE PELAMAR</strong><b>{{ $job['applicants'] }} Pelamar</b></div>
                    <div class="cp-pipeline-grid"><div><strong>{{ $job['applicants'] }}</strong><small>MASUK</small></div><div><strong>{{ $job['reviewing'] }}</strong><small>PROSES</small></div><div class="done"><strong>{{ $job['accepted'] }}</strong><small>SIAP SPK</small></div></div>
                    <div class="cp-pipeline-progress"><span style="width:{{ $job['applicants'] ? min(100, round(($job['accepted'] / $job['applicants']) * 100)) : 0 }}%"></span></div>
                    <div class="cp-job-card-actions"><button type="button" class="cp-dark-button" wire:click="showJobActionInfo({{ $job['id'] }}, 'applicants')">▣ Lihat & Verifikasi Pelamar ({{ $job['applicants'] }})</button><button type="button" class="cp-icon-action" title="Kelola lowongan" wire:click="showJobActionInfo({{ $job['id'] }}, 'manage')">✎</button></div>
                </aside>
            </article>
        @empty
            <div class="cp-empty"><strong>Belum ada lowongan pada kategori ini</strong><span>Lowongan yang dibuat perusahaan akan tampil di sini setelah tersimpan.</span></div>
        @endforelse
    </section>
</div>
