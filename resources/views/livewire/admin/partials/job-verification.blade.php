@php
    $jobFilters = [
        'ALL' => ['label' => 'Semua Pengajuan', 'icon' => 'folder'],
        'PENDING' => ['label' => 'Menunggu Review', 'icon' => 'clock'],
        'APPROVED' => ['label' => 'Disetujui', 'icon' => 'check-circle'],
        'REJECTED' => ['label' => 'Perlu Perbaikan', 'icon' => 'alert-circle'],
    ];
    $jobStatusLabel = static fn ($status) => match (strtoupper((string) $status)) {
        'APPROVED', 'PUBLISHED' => 'Disetujui',
        'REJECTED' => 'Perlu Perbaikan',
        'UNDER_REVIEW' => 'Sedang Ditinjau',
        'SUBMITTED' => 'Menunggu Review',
        'PENDING', 'PENDING_VERIFICATION', '' => 'Menunggu Review',
        default => str_replace('_', ' ', ucfirst(strtolower((string) $status))),
    };
    $jobStatusClass = static fn ($status) => in_array(strtoupper((string) $status), ['APPROVED', 'PUBLISHED'], true)
        ? 'is-approved'
        : (strtoupper((string) $status) === 'REJECTED' ? 'is-rejected' : 'is-pending');
@endphp

<div class="polar-job-verification" wire:key="polar-job-verification">
    @if($jobDetail)
        <div class="pv-detail-toolbar">
            <button type="button" class="pv-back-link" wire:click="closeJobDetail">
                <x-polar-icon name="arrow-left" size="17" /> Kembali ke Daftar Verifikasi
            </button>
            <span class="pv-reference">ID Pengajuan #{{ $jobDetail->id_job }}</span>
        </div>

        <section class="pv-detail-hero">
            <div class="pv-detail-hero-main">
                <span class="pv-eyebrow">Pemeriksaan lowongan industri &amp; magang</span>
                <h2>{{ $jobDetail->title ?: 'Lowongan tanpa judul' }}</h2>
                <div class="pv-hero-meta">
                    <span><x-polar-icon name="building" size="15" /> {{ $jobDetail->company_name }}</span>
                    <span><x-polar-icon name="map-pin" size="15" /> {{ $jobDetail->location ?: 'Lokasi belum diisi' }}</span>
                </div>
            </div>
            <div class="pv-detail-hero-status">
                <span class="pv-status {{ $jobStatusClass($jobDetail->review_status) }}"><i></i>{{ $jobStatusLabel($jobDetail->review_status) }}</span>
                <small>Diajukan {{ $jobDetail->baak_review_submitted_at ? \Illuminate\Support\Carbon::parse($jobDetail->baak_review_submitted_at)->format('d M Y, H:i') : \Illuminate\Support\Carbon::parse($jobDetail->created_at)->format('d M Y, H:i') }}</small>
            </div>
        </section>

        <nav class="pv-detail-tabs" aria-label="Tab detail lowongan">
            <button type="button" class="{{ $jobDetailTab === 'overview' ? 'active' : '' }}" wire:click="setJobDetailTab('overview')"><x-polar-icon name="file-search" size="16" /> Ringkasan Lowongan</button>
            <button type="button" class="{{ $jobDetailTab === 'requirements' ? 'active' : '' }}" wire:click="setJobDetailTab('requirements')"><x-polar-icon name="clipboard" size="16" /> Kualifikasi &amp; Benefit</button>
            <button type="button" class="{{ $jobDetailTab === 'company' ? 'active' : '' }}" wire:click="setJobDetailTab('company')"><x-polar-icon name="building" size="16" /> Profil Perusahaan</button>
            <button type="button" class="{{ $jobDetailTab === 'history' ? 'active' : '' }}" wire:click="setJobDetailTab('history')"><x-polar-icon name="workflow" size="16" /> Riwayat Verifikasi</button>
        </nav>

        <div class="pv-detail-layout">
            <div class="pv-detail-content">
                @if($jobDetailTab === 'overview')
                    <section class="pv-panel">
                        <div class="pv-panel-heading"><div><span class="pv-section-kicker">Informasi utama</span><h3>Ringkasan Lowongan</h3></div><span class="pv-icon-tile"><x-polar-icon name="briefcase-business" size="20" /></span></div>
                        <div class="pv-facts-grid">
                            <div class="pv-fact"><small>Jenis Lowongan</small><strong>{{ $jobDetail->job_type ?: 'Belum ditentukan' }}</strong></div>
                            <div class="pv-fact"><small>Model Kerja</small><strong>{{ $jobDetail->work_model ?: 'Menyesuaikan perusahaan' }}</strong></div>
                            <div class="pv-fact"><small>Kuota Mahasiswa</small><strong>{{ $jobDetail->quota_students ? $jobDetail->quota_students.' posisi' : 'Belum ditentukan' }}</strong></div>
                            <div class="pv-fact"><small>Konversi Akademik</small><strong>{{ $jobDetail->conversion_sks ? $jobDetail->conversion_sks.' SKS' : 'Belum ditentukan' }}</strong></div>
                            <div class="pv-fact"><small>Periode / Durasi</small><strong>{{ $jobDetail->internship_period ?: ($jobDetail->internship_duration ?: 'Tidak dicantumkan') }}</strong></div>
                            <div class="pv-fact"><small>Batas Pendaftaran</small><strong>{{ $jobDetail->deadline ? \Illuminate\Support\Carbon::parse($jobDetail->deadline)->format('d M Y') : 'Tidak dicantumkan' }}</strong></div>
                        </div>
                        <div class="pv-copy-block"><h4>Deskripsi Pekerjaan</h4><p>{{ $jobDetail->description ?: 'Perusahaan belum menambahkan deskripsi pekerjaan.' }}</p></div>
                        <div class="pv-copy-block"><h4>Lokasi Penempatan</h4><p>{{ $jobDetail->placement_address ?: ($jobDetail->location ?: 'Alamat penempatan belum dicantumkan.') }}</p></div>
                        <div class="pv-copy-block"><h4>Kompensasi</h4><p>@if($jobDetail->salary_min || $jobDetail->salary_max)Rp {{ number_format((float) ($jobDetail->salary_min ?: 0), 0, ',', '.') }} – Rp {{ number_format((float) ($jobDetail->salary_max ?: $jobDetail->salary_min), 0, ',', '.') }} @else Belum dicantumkan oleh perusahaan @endif</p></div>
                    </section>
                @elseif($jobDetailTab === 'requirements')
                    <section class="pv-panel">
                        <div class="pv-panel-heading"><div><span class="pv-section-kicker">Kesesuaian peserta</span><h3>Kualifikasi &amp; Benefit</h3></div><span class="pv-icon-tile"><x-polar-icon name="graduation" size="20" /></span></div>
                        <div class="pv-facts-grid">
                            <div class="pv-fact"><small>Semester Minimum</small><strong>{{ $jobDetail->minimum_semester ? 'Semester '.$jobDetail->minimum_semester : 'Tidak ditentukan' }}</strong></div>
                            <div class="pv-fact"><small>IPK Minimum</small><strong>{{ $jobDetail->minimum_gpa ?: 'Tidak ditentukan' }}</strong></div>
                        </div>
                        <div class="pv-copy-block"><h4>Persyaratan Umum</h4><p>{{ $jobDetail->requirements ?: 'Persyaratan belum ditambahkan.' }}</p></div>
                        @foreach([
                            'recommended_majors_list' => 'Program Studi yang Direkomendasikan',
                            'required_competencies_list' => 'Kompetensi Wajib',
                            'preferred_competencies_list' => 'Kompetensi Tambahan',
                            'responsibilities_list' => 'Ruang Lingkup Tugas',
                            'benefits_list' => 'Benefit yang Ditawarkan',
                        ] as $field => $label)
                            <div class="pv-list-block"><h4>{{ $label }}</h4>
                                @if(!empty($jobDetail->{$field}))
                                    <ul>@foreach($jobDetail->{$field} as $item)<li>{{ $item }}</li>@endforeach</ul>
                                @else
                                    <p>Belum dicantumkan oleh perusahaan.</p>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @elseif($jobDetailTab === 'company')
                    <section class="pv-panel">
                        <div class="pv-panel-heading"><div><span class="pv-section-kicker">Identitas mitra</span><h3>Profil Perusahaan</h3></div><span class="pv-icon-tile"><x-polar-icon name="building" size="20" /></span></div>
                        <div class="pv-company-identity"><span class="pv-company-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($jobDetail->company_name ?: 'P', 0, 1)) }}</span><div><h3>{{ $jobDetail->company_name }}</h3><small>Perusahaan pengaju lowongan #{{ $jobDetail->id_job }}</small></div></div>
                        <div class="pv-company-info-grid">
                            <div><small>Alamat Perusahaan</small><strong>{{ $jobDetail->company_address ?: 'Belum tersedia' }}</strong></div>
                            <div><small>Penanggung Jawab (PIC)</small><strong>{{ $jobDetail->pic_name ?: 'Belum tersedia' }}</strong></div>
                            <div><small>Email PIC</small><strong>{{ $jobDetail->pic_email ?: 'Belum tersedia' }}</strong></div>
                            <div><small>Nomor Kontak</small><strong>{{ $jobDetail->company_phone ?: 'Belum tersedia' }}</strong></div>
                            <div><small>Website Resmi</small><strong>{{ $jobDetail->company_website ?: 'Belum tersedia' }}</strong></div>
                        </div>
                        <div class="pv-company-note"><x-polar-icon name="info" size="17" /><span>Informasi perusahaan ditampilkan sebagai referensi pemeriksaan. Pastikan identitas mitra sesuai dengan dokumen legalitas yang tersimpan pada sistem.</span></div>
                    </section>
                @else
                    <section class="pv-panel">
                        <div class="pv-panel-heading"><div><span class="pv-section-kicker">Jejak pemeriksaan</span><h3>Riwayat Verifikasi</h3></div><span class="pv-icon-tile"><x-polar-icon name="workflow" size="20" /></span></div>
                        <div class="pv-timeline">
                            <div class="pv-timeline-item"><span class="pv-timeline-dot is-done"></span><div><strong>Lowongan dibuat</strong><small>{{ $jobDetail->created_at ? \Illuminate\Support\Carbon::parse($jobDetail->created_at)->format('d M Y, H:i') : 'Waktu tidak tersedia' }}</small><p>Perusahaan membuat data lowongan pada POLAR.</p></div></div>
                            <div class="pv-timeline-item"><span class="pv-timeline-dot is-done"></span><div><strong>Pengajuan dikirim ke BAAK</strong><small>{{ $jobDetail->baak_review_submitted_at ? \Illuminate\Support\Carbon::parse($jobDetail->baak_review_submitted_at)->format('d M Y, H:i') : 'Mengikuti waktu pembuatan lowongan' }}</small><p>Pengajuan masuk ke antrean pemeriksaan administrator.</p></div></div>
                            <div class="pv-timeline-item"><span class="pv-timeline-dot {{ in_array($jobDetail->review_status, ['APPROVED', 'PUBLISHED', 'REJECTED'], true) ? 'is-done' : '' }}"></span><div><strong>{{ $jobStatusLabel($jobDetail->review_status) }}</strong><small>{{ $jobDetail->baak_reviewed_at ? \Illuminate\Support\Carbon::parse($jobDetail->baak_reviewed_at)->format('d M Y, H:i') : 'Belum ada waktu keputusan' }}</small><p>{{ $jobDetail->baak_review_note ?: 'Belum ada catatan keputusan dari Admin POLAR.' }}</p></div></div>
                        </div>
                    </section>
                @endif
            </div>

            <aside class="pv-review-aside">
                <section class="pv-review-card">
                    <span class="pv-section-kicker">Panel keputusan</span>
                    <h3>Status Pemeriksaan</h3>
                    <span class="pv-status {{ $jobStatusClass($jobDetail->review_status) }}"><i></i>{{ $jobStatusLabel($jobDetail->review_status) }}</span>
                    <p>Periksa informasi lowongan, kualifikasi, dan profil mitra sebelum memberikan keputusan.</p>
                    @if(in_array($jobDetail->review_status, ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION'], true))
                        <button type="button" class="pv-primary-action" wire:click="approveJob({{ (int) $jobDetail->id_job }})" wire:confirm="Setujui dan publikasikan lowongan ini?"><x-polar-icon name="check-circle" size="17" /> Setujui &amp; Publikasikan</button>
                        <button type="button" class="pv-secondary-action" wire:click="startReject('job', {{ (int) $jobDetail->id_job }})"><x-polar-icon name="alert-circle" size="17" /> Minta Perbaikan</button>
                    @else
                        <div class="pv-decision-locked">Keputusan untuk pengajuan ini sudah tercatat. Tindakan persetujuan tidak dapat diulang.</div>
                    @endif
                </section>
                <section class="pv-checklist-card"><h4><x-polar-icon name="clipboard" size="16" /> Checklist Pemeriksaan</h4><ul><li>Informasi posisi dan deskripsi jelas</li><li>Kualifikasi sesuai program vokasi</li><li>Kuota dan periode magang terisi</li><li>Identitas perusahaan dapat ditelusuri</li></ul></section>
            </aside>
        </div>

        @if($rejectTargetType === 'job' && $rejectTargetId)
            <form class="pv-rejection-panel" wire:submit="submitRejection">
                <div><strong>Catatan Perbaikan untuk Pengajuan #{{ $rejectTargetId }}</strong><p>Jelaskan bagian yang perlu diperbaiki. Catatan ini akan dikirimkan kepada perusahaan.</p></div>
                <textarea wire:model="rejectionReason" rows="4" maxlength="2000" placeholder="Tuliskan alasan atau dokumen yang perlu dilengkapi (minimal 8 karakter)..."></textarea>
                @error('rejectionReason')<small class="admin-validation-error">{{ $message }}</small>@enderror
                <div class="admin-row-actions"><button class="admin-action-reject" type="submit">Kirim Catatan Perbaikan</button><button class="admin-action-neutral" type="button" wire:click="cancelReject">Batal</button></div>
            </form>
        @endif
    @else
        <div class="pv-overview-strip">
            <div><span class="pv-section-kicker">Manajemen lowongan</span><h2>Antrean Verifikasi Lowongan</h2><p>Periksa pengajuan perusahaan sebelum lowongan ditampilkan kepada mahasiswa POLAR.</p></div>
            <div class="pv-overview-icon"><x-polar-icon name="file-check" size="28" /></div>
        </div>

        <div class="pv-stats-grid">
            <button type="button" class="pv-stat-card {{ $jobStatusFilter === 'ALL' ? 'active' : '' }}" wire:click="setJobStatusFilter('ALL')"><span class="pv-stat-icon navy"><x-polar-icon name="folder" size="19" /></span><small>Total Pengajuan</small><strong>{{ number_format($jobStatusCounts['ALL'] ?? 0, 0, ',', '.') }}</strong><em>Semua data lowongan</em></button>
            <button type="button" class="pv-stat-card {{ $jobStatusFilter === 'PENDING' ? 'active' : '' }}" wire:click="setJobStatusFilter('PENDING')"><span class="pv-stat-icon amber"><x-polar-icon name="clock" size="19" /></span><small>Menunggu Review</small><strong>{{ number_format($jobStatusCounts['PENDING'] ?? 0, 0, ',', '.') }}</strong><em>Perlu ditindaklanjuti</em></button>
            <button type="button" class="pv-stat-card {{ $jobStatusFilter === 'APPROVED' ? 'active' : '' }}" wire:click="setJobStatusFilter('APPROVED')"><span class="pv-stat-icon teal"><x-polar-icon name="check-circle" size="19" /></span><small>Disetujui</small><strong>{{ number_format($jobStatusCounts['APPROVED'] ?? 0, 0, ',', '.') }}</strong><em>Siap ditayangkan</em></button>
            <button type="button" class="pv-stat-card {{ $jobStatusFilter === 'REJECTED' ? 'active' : '' }}" wire:click="setJobStatusFilter('REJECTED')"><span class="pv-stat-icon red"><x-polar-icon name="alert-circle" size="19" /></span><small>Perlu Perbaikan</small><strong>{{ number_format($jobStatusCounts['REJECTED'] ?? 0, 0, ',', '.') }}</strong><em>Menunggu tindak lanjut mitra</em></button>
        </div>

        <section class="pv-list-panel">
            <div class="pv-list-heading"><div><h3>Daftar Pengajuan</h3><p>Pilih pengajuan untuk membuka informasi lengkap dan panel keputusan.</p></div><label class="pv-search"><x-polar-icon name="search" size="18"/><input type="search" wire:model.live.debounce.350ms="search" placeholder="Cari posisi, perusahaan, atau lokasi..."></label></div>
            <div class="pv-filter-tabs" role="tablist" aria-label="Filter status lowongan">
                @foreach($jobFilters as $filterKey => $filter)
                    <button type="button" role="tab" aria-selected="{{ $jobStatusFilter === $filterKey ? 'true' : 'false' }}" class="{{ $jobStatusFilter === $filterKey ? 'active' : '' }}" wire:click="setJobStatusFilter('{{ $filterKey }}')"><x-polar-icon :name="$filter['icon']" size="15" />{{ $filter['label'] }}<b>{{ number_format($jobStatusCounts[$filterKey] ?? 0, 0, ',', '.') }}</b></button>
                @endforeach
            </div>

            <div class="pv-job-list">
                @forelse($rows as $job)
                    @php
                        $statusValue = strtoupper((string) ($job->baak_review_status ?? $job->job_status ?? 'PENDING'));
                        $pending = in_array($statusValue, ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION'], true);
                    @endphp
                    <article class="pv-job-card" wire:key="job-review-{{ $job->id_job }}">
                        <div class="pv-job-card-top">
                            <span class="pv-company-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($job->company_name ?: 'P', 0, 1)) }}</span>
                            <div class="pv-job-main"><div class="pv-company-line"><strong>{{ $job->company_name }}</strong><span class="pv-job-id">#JOB-{{ $job->id_job }}</span></div><h4>{{ $job->title }}</h4><div class="pv-job-meta"><span><x-polar-icon name="briefcase" size="14" />{{ $job->job_type ?: 'Jenis tidak ditentukan' }}</span><span><x-polar-icon name="map-pin" size="14" />{{ $job->location ?: 'Lokasi belum diisi' }}</span><span><x-polar-icon name="calendar" size="14" />{{ $job->created_at ? \Illuminate\Support\Carbon::parse($job->created_at)->format('d M Y') : 'Tanggal tidak tersedia' }}</span></div></div>
                            <span class="pv-status {{ $jobStatusClass($statusValue) }}"><i></i>{{ $jobStatusLabel($statusValue) }}</span>
                        </div>
                        <div class="pv-job-card-bottom">
                            <div class="pv-job-facts"><span><small>Kuota</small><strong>{{ $job->quota_students ? $job->quota_students.' Mahasiswa' : 'Belum ditentukan' }}</strong></span><span><small>Konversi SKS</small><strong>{{ $job->conversion_sks ? $job->conversion_sks.' SKS' : 'Belum ditentukan' }}</strong></span><span><small>Periode</small><strong>{{ $job->internship_period ?: ($job->internship_duration ?: 'Belum diisi') }}</strong></span></div>
                            <button type="button" class="pv-view-detail" wire:click="openJobDetail({{ (int) $job->id_job }})">Lihat Detail <x-polar-icon name="arrow" size="16" /></button>
                        </div>
                        @if(!$pending && $job->baak_review_status === 'REJECTED')
                            <div class="pv-card-note"><x-polar-icon name="info" size="15"/>Pengajuan ini memiliki catatan perbaikan pada halaman riwayat verifikasi.</div>
                        @endif
                    </article>
                @empty
                    <div class="pv-empty-state"><span><x-polar-icon name="inbox" size="26" /></span><strong>Belum ada pengajuan pada tab ini</strong><p>Pengajuan akan ditampilkan otomatis setelah perusahaan mengirim lowongan untuk ditinjau.</p></div>
                @endforelse
            </div>
            @if(method_exists($rows, 'links'))<div class="pv-pagination">{{ $rows->links() }}</div>@endif
        </section>
    @endif
</div>
