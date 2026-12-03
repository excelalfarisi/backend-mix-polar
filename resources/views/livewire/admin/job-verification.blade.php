<div class="admin-page polar-job-verification-page">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="13"/>
        <span>Manajemen Lowongan</span><x-polar-icon name="chevron-right" size="13"/>
        <strong>Verifikasi Lowongan</strong>
    </div>

    @if (session()->has('admin-module-notice'))
        <div class="admin-flash-notice"><x-polar-icon name="check-circle" size="17"/> {{ session('admin-module-notice') }}</div>
    @endif
    @if (session()->has('admin-module-error'))
        <div class="admin-flash-error"><x-polar-icon name="alert-circle" size="17"/> {{ session('admin-module-error') }}</div>
    @endif

    @if (!empty($selectedJob))
        <div class="pjv-detail-topline">
            <button type="button" class="pjv-back-button" wire:click="closeJobDetail"><x-polar-icon name="arrow-left" size="16"/> Kembali ke Antrean Verifikasi</button>
            <span class="pjv-reference">ID LOWONGAN #{{ $selectedJob['id_job'] }}</span>
        </div>

        <section class="pjv-detail-hero">
            <div class="pjv-detail-hero-copy">
                <div class="pjv-badge-row">
                    <span class="pjv-status-badge {{ in_array($selectedJob['review_status'], ['APPROVED','PUBLISHED','ACTIVE'], true) ? 'success' : ($selectedJob['review_status'] === 'REJECTED' ? 'danger' : ($selectedJob['review_status'] === 'REVISION_REQUESTED' ? 'warning' : ($selectedJob['review_status'] === 'UNDER_REVIEW' ? 'info' : 'warning'))) }}">
                        {{ str_replace('_', ' ', $selectedJob['review_status']) }}
                    </span>
                    @if (!empty($selectedJob['category_name']))<span class="pjv-category-badge">{{ $selectedJob['category_name'] }}</span>@endif
                    <span class="pjv-category-badge">{{ $selectedJob['employment_label'] }}</span>
                </div>
                <h1>{{ $selectedJob['title'] ?? 'Lowongan tanpa judul' }}</h1>
                <p><x-polar-icon name="building" size="15"/> {{ $selectedJob['company_name'] ?? 'Perusahaan belum dicatat' }} <span>•</span> <x-polar-icon name="pin" size="15"/> {{ $selectedJob['location_display'] }}</p>
                <div class="pjv-hero-meta">
                    <span><x-polar-icon name="calendar" size="14"/> Diajukan {{ !empty($selectedJob['baak_review_submitted_at']) ? \Illuminate\Support\Carbon::parse($selectedJob['baak_review_submitted_at'])->translatedFormat('d M Y, H:i') : (!empty($selectedJob['job_created_at']) ? \Illuminate\Support\Carbon::parse($selectedJob['job_created_at'])->translatedFormat('d M Y, H:i') : 'Tanggal belum tercatat') }}</span>
                    @if (!empty($selectedJob['job_deadline']))<span><x-polar-icon name="clock" size="14"/> Batas pendaftaran {{ \Illuminate\Support\Carbon::parse($selectedJob['job_deadline'])->translatedFormat('d M Y') }}</span>@endif
                </div>
            </div>
            <aside class="pjv-hero-verifier">
                <span class="pjv-hero-verifier-icon"><x-polar-icon name="shield" size="22"/></span>
                <div><small>PEMERIKSAAN ADMIN POLAR</small><strong>{{ $selectedJob['review_status'] === 'APPROVED' ? 'Sudah diverifikasi' : ($selectedJob['review_status'] === 'REVISION_REQUESTED' ? 'Menunggu perbaikan perusahaan' : ($selectedJob['review_status'] === 'REJECTED' ? 'Ditolak permanen' : 'Menunggu keputusan')) }}</strong><span>Pastikan informasi dan kualifikasi lowongan sudah sesuai.</span></div>
            </aside>
        </section>

        <section class="pjv-detail-stats">
            <article><span class="pjv-stat-icon teal"><x-polar-icon name="users" size="19"/></span><div><small>KUOTA POSISI</small><strong>{{ isset($selectedJob['quota_students']) && $selectedJob['quota_students'] !== null ? number_format((int) $selectedJob['quota_students'], 0, ',', '.').' Mahasiswa' : 'Belum ditentukan' }}</strong></div></article>
            <article><span class="pjv-stat-icon blue"><x-polar-icon name="graduation" size="19"/></span><div><small>KONVERSI AKADEMIK</small><strong>{{ isset($selectedJob['conversion_sks']) && $selectedJob['conversion_sks'] !== null ? (int) $selectedJob['conversion_sks'].' SKS' : 'Belum ditentukan' }}</strong></div></article>
            <article><span class="pjv-stat-icon navy"><x-polar-icon name="calendar" size="19"/></span><div><small>DURASI PROGRAM</small><strong>{{ $selectedJob['internship_duration'] ?: ($selectedJob['contract_duration'] ?: 'Mengikuti ketentuan lowongan') }}</strong></div></article>
            <article><span class="pjv-stat-icon gold"><x-polar-icon name="wallet" size="19"/></span><div><small>RENTANG KOMPENSASI</small><strong>@if (($selectedJob['salary_min'] ?? null) !== null || ($selectedJob['salary_max'] ?? null) !== null) Rp {{ number_format((float) ($selectedJob['salary_min'] ?? 0), 0, ',', '.') }} – {{ number_format((float) ($selectedJob['salary_max'] ?? $selectedJob['salary_min'] ?? 0), 0, ',', '.') }} @else Tidak dicantumkan @endif</strong></div></article>
        </section>

        <section class="pjv-detail-card">
            <nav class="pjv-tabs" role="tablist" aria-label="Tab detail verifikasi lowongan">
                <button type="button" role="tab" aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}" class="{{ $activeTab === 'overview' ? 'active' : '' }}" wire:click="switchTab('overview')"><x-polar-icon name="briefcase" size="16"/> Ringkasan Lowongan</button>
                <button type="button" role="tab" aria-selected="{{ $activeTab === 'qualification' ? 'true' : 'false' }}" class="{{ $activeTab === 'qualification' ? 'active' : '' }}" wire:click="switchTab('qualification')"><x-polar-icon name="clipboard" size="16"/> Kualifikasi &amp; Kompetensi</button>
                <button type="button" role="tab" aria-selected="{{ $activeTab === 'company' ? 'true' : 'false' }}" class="{{ $activeTab === 'company' ? 'active' : '' }}" wire:click="switchTab('company')"><x-polar-icon name="building" size="16"/> Informasi Perusahaan</button>
                <button type="button" role="tab" aria-selected="{{ $activeTab === 'history' ? 'true' : 'false' }}" class="{{ $activeTab === 'history' ? 'active' : '' }}" wire:click="switchTab('history')"><x-polar-icon name="activity" size="16"/> Riwayat Verifikasi</button>
            </nav>

            <div class="pjv-tab-content">
                @if ($activeTab === 'overview')
                    <div class="pjv-content-heading"><div><span class="pjv-section-kicker">INFORMASI UTAMA</span><h2>Ringkasan Lowongan</h2><p>Periksa gambaran pekerjaan, sistem kerja, dan ruang lingkup tanggung jawab yang diajukan perusahaan.</p></div></div>
                    <div class="pjv-overview-grid">
                        <article class="pjv-information-block"><small>DESKRIPSI PEKERJAAN</small><p>{{ $selectedJob['job_description'] ?: 'Deskripsi pekerjaan belum dicantumkan oleh perusahaan.' }}</p></article>
                        <article class="pjv-information-block"><small>JENIS &amp; METODE KERJA</small><dl><div><dt>Hubungan kerja</dt><dd>{{ $selectedJob['employment_label'] }}</dd></div><div><dt>Model kerja</dt><dd>{{ $selectedJob['work_model_label'] }}</dd></div><div><dt>Lokasi penempatan</dt><dd>{{ $selectedJob['location_display'] }}</dd></div><div><dt>Kategori</dt><dd>{{ $selectedJob['category_name'] ?: 'Belum ditentukan' }}</dd></div></dl></article>
                    </div>
                    <article class="pjv-information-block pjv-wide-block"><small><x-polar-icon name="clipboard" size="15"/> RUANG LINGKUP TUGAS &amp; TANGGUNG JAWAB</small>
                        @if (!empty($selectedJob['responsibilities_list']))<ol class="pjv-list pjv-numbered-list">@foreach ($selectedJob['responsibilities_list'] as $item)<li>{{ $item }}</li>@endforeach</ol>@else<p>Rincian tanggung jawab belum dicantumkan.</p>@endif
                    </article>
                    <article class="pjv-information-block pjv-wide-block"><small><x-polar-icon name="check-circle" size="15"/> MANFAAT YANG DITAWARKAN</small>
                        @if (!empty($selectedJob['benefits_list']))<div class="pjv-chip-list">@foreach ($selectedJob['benefits_list'] as $item)<span>{{ $item }}</span>@endforeach</div>@else<p>Informasi manfaat belum dicantumkan.</p>@endif
                    </article>
                @elseif ($activeTab === 'qualification')
                    <div class="pjv-content-heading"><div><span class="pjv-section-kicker">PERSYARATAN KANDIDAT</span><h2>Kualifikasi &amp; Kompetensi</h2><p>Pastikan target program studi dan persyaratan kandidat sesuai dengan kebutuhan program.</p></div></div>
                    <div class="pjv-qualification-grid">
                        <article class="pjv-information-block"><small>KRITERIA AKADEMIK</small><dl><div><dt>Semester minimum</dt><dd>{{ $selectedJob['minimum_semester'] ? 'Semester '.$selectedJob['minimum_semester'] : 'Tidak ditentukan' }}</dd></div><div><dt>IPK minimum</dt><dd>{{ $selectedJob['minimum_gpa'] ? number_format((float) $selectedJob['minimum_gpa'], 2, ',', '.') : 'Tidak ditentukan' }}</dd></div><div><dt>Konversi SKS</dt><dd>{{ $selectedJob['conversion_sks'] ? $selectedJob['conversion_sks'].' SKS' : 'Tidak ditentukan' }}</dd></div></dl></article>
                        <article class="pjv-information-block"><small>PROGRAM STUDI SASARAN</small>@if (!empty($selectedJob['majors_list']))<div class="pjv-chip-list">@foreach ($selectedJob['majors_list'] as $item)<span>{{ $item }}</span>@endforeach</div>@else<p>Program studi sasaran belum dicantumkan.</p>@endif</article>
                        <article class="pjv-information-block"><small>KEAHLIAN WAJIB</small>@if (!empty($selectedJob['required_skills']))<div class="pjv-chip-list">@foreach ($selectedJob['required_skills'] as $item)<span>{{ $item }}</span>@endforeach</div>@else<p>Belum ada kompetensi wajib yang dicantumkan.</p>@endif</article>
                        <article class="pjv-information-block"><small>KEAHLIAN TAMBAHAN</small>@if (!empty($selectedJob['preferred_skills']))<div class="pjv-chip-list blue">@foreach ($selectedJob['preferred_skills'] as $item)<span>{{ $item }}</span>@endforeach</div>@else<p>Kompetensi tambahan tidak disyaratkan.</p>@endif</article>
                    </div>
                    @if (!empty($selectedJob['job_requirements']))<article class="pjv-information-block pjv-wide-block"><small>PERSYARATAN TAMBAHAN</small><p class="pjv-preline">{{ $selectedJob['job_requirements'] }}</p></article>@endif
                @elseif ($activeTab === 'company')
                    <div class="pjv-content-heading"><div><span class="pjv-section-kicker">IDENTITAS MITRA</span><h2>Informasi Perusahaan</h2><p>Informasi perusahaan yang mengajukan lowongan ini.</p></div></div>
                    <div class="pjv-company-profile">
                        <div class="pjv-company-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($selectedJob['company_name'] ?? 'P'), 0, 2)) }}</div>
                        <div class="pjv-company-copy"><h3>{{ $selectedJob['company_name'] ?: 'Perusahaan belum dicatat' }}</h3><span>Mitra pengaju lowongan POLAR</span><p><x-polar-icon name="pin" size="14"/> {{ $selectedJob['company_address'] ?: 'Alamat perusahaan belum dicatat' }}</p></div>
                    </div>
                    <div class="pjv-company-info-grid">
                        <article><small>PERSON IN CHARGE (PIC)</small><strong>{{ $selectedJob['pic_name'] ?: 'Belum dicatat' }}</strong></article>
                        <article><small>EMAIL KONTAK</small><strong>{{ $selectedJob['pic_email'] ?: 'Belum dicatat' }}</strong></article>
                        <article><small>TELEPON</small><strong>{{ $selectedJob['pic_phone'] ?: ($selectedJob['company_phone'] ?: 'Belum dicatat') }}</strong></article>
                        <article><small>WEBSITE</small>@if (!empty($selectedJob['company_website']))<a href="{{ \Illuminate\Support\Str::startsWith($selectedJob['company_website'], ['http://', 'https://']) ? $selectedJob['company_website'] : 'https://'.$selectedJob['company_website'] }}" target="_blank" rel="noopener noreferrer">{{ $selectedJob['company_website'] }}</a>@else<strong>Belum dicatat</strong>@endif</article>
                    </div>
                @else
                    <div class="pjv-content-heading"><div><span class="pjv-section-kicker">CATATAN SISTEM</span><h2>Riwayat Verifikasi</h2><p>Urutan pengajuan dan keputusan yang tercatat pada sistem POLAR.</p></div></div>
                    <div class="pjv-timeline">
                        @foreach ($selectedHistory as $event)
                            <article class="pjv-timeline-item"><span class="pjv-timeline-marker {{ $event['kind'] === 'review' ? 'review' : ($event['kind'] === 'neutral' ? 'neutral' : '') }}"><x-polar-icon name="{{ $event['kind'] === 'review' ? 'shield' : 'check' }}" size="14"/></span><div><strong>{{ $event['title'] }}</strong><p>{{ $event['description'] }}</p><small>{{ $event['date'] ? \Illuminate\Support\Carbon::parse($event['date'])->translatedFormat('d M Y, H:i') : 'Waktu belum tercatat' }}</small></div></article>
                        @endforeach
                    </div>
                    @if (!empty($selectedJob['baak_review_note']))<article class="pjv-review-note"><strong>Catatan pemeriksaan terakhir</strong><p>{{ $selectedJob['baak_review_note'] }}</p></article>@endif
                @endif
            </div>

            <footer class="pjv-detail-footer">
                <div><small>STATUS PEMERIKSAAN</small><strong>{{ str_replace('_', ' ', $selectedJob['review_status']) }}</strong></div>
                @if (in_array($selectedJob['review_status'], ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_REVIEW', 'PENDING_ADMIN', 'IN_REVIEW'], true))
                    <div class="pjv-footer-actions">
                        <button type="button" class="pjv-button pjv-button-neutral" wire:click="startRevisionRequest"><x-polar-icon name="edit-3" size="16"/> Minta Perbaikan</button>
                        <button type="button" class="pjv-button pjv-button-reject" wire:click="startReject"><x-polar-icon name="x-circle" size="16"/> Tolak Permanen</button>
                        <button type="button" class="pjv-button pjv-button-approve" wire:click="approveJob" wire:confirm="Setujui dan publikasikan lowongan ini? Tindakan ini akan mengubah status pengajuan."><x-polar-icon name="check" size="16"/> Setujui &amp; Publikasikan</button>
                    </div>
                @elseif ($selectedJob['review_status'] === 'REVISION_REQUESTED')
                    <span class="pjv-processed-note"><x-polar-icon name="alert-circle" size="16"/> Menunggu perusahaan memperbaiki dan mengirim ulang lowongan.</span>
                @else
                    <span class="pjv-processed-note"><x-polar-icon name="check-circle" size="16"/> Pengajuan ini sudah diproses.</span>
                @endif
            </footer>
        </section>

        @if ($rejectModalOpen)
            <div class="pjv-modal-backdrop" role="presentation">
                <section class="pjv-reject-modal" role="dialog" aria-modal="true" aria-labelledby="pjv-reject-title">
                    <div class="pjv-modal-icon"><x-polar-icon name="alert-circle" size="22"/></div>
                    <h2 id="pjv-reject-title">Tolak Lowongan Secara Permanen</h2>
                    <p>Pengajuan ditolak dan tidak dapat diedit ulang dari formulir koreksi. Jelaskan alasan penolakan dengan jelas.</p>
                    <form wire:submit="submitRejection">
                        <label for="pjv-rejection-reason">Alasan penolakan permanen</label>
                        <textarea id="pjv-rejection-reason" wire:model="rejectionReason" rows="5" placeholder="Contoh: Mohon lengkapi deskripsi tanggung jawab dan persyaratan kandidat..."></textarea>
                        @error('rejectionReason')<small class="pjv-error">{{ $message }}</small>@enderror
                        <div class="pjv-modal-actions"><button type="button" class="pjv-button pjv-button-neutral" wire:click="cancelReject">Batal</button><button type="submit" class="pjv-button pjv-button-reject">Tolak Permanen</button></div>
                    </form>
                </section>
            </div>
        @endif

        @if ($revisionModalOpen)
            <div class="pjv-modal-backdrop" role="presentation">
                <section class="pjv-reject-modal" role="dialog" aria-modal="true" aria-labelledby="pjv-revision-title">
                    <div class="pjv-modal-icon"><x-polar-icon name="edit-3" size="22"/></div>
                    <h2 id="pjv-revision-title">Minta Perbaikan Lowongan</h2>
                    <p>Catatan ini akan dikirim ke akun perusahaan. Perusahaan mendapat tombol untuk memperbarui lowongan dan mengajukannya kembali ke antrean verifikasi.</p>
                    <form wire:submit="submitRevisionRequest">
                        <label for="pjv-revision-note">Bagian yang harus diperbaiki</label>
                        <textarea id="pjv-revision-note" wire:model="revisionNote" rows="5" placeholder="Contoh: Lengkapi kualifikasi, jelaskan tanggung jawab, dan perjelas rentang kompensasi..."></textarea>
                        @error('revisionNote')<small class="pjv-error">{{ $message }}</small>@enderror
                        <div class="pjv-modal-actions"><button type="button" class="pjv-button pjv-button-neutral" wire:click="cancelRevisionRequest">Batal</button><button type="submit" class="pjv-button pjv-button-reject">Kirim Permintaan Perbaikan</button></div>
                    </form>
                </section>
            </div>
        @endif
    @else
        <section class="pjv-page-heading">
            <div><span class="pjv-page-kicker"><x-polar-icon name="shield" size="14"/> MANAJEMEN LOWONGAN</span><h1>Verifikasi &amp; Kurasi Lowongan</h1><p>Periksa kelengkapan informasi, kesesuaian kualifikasi, dan kelayakan setiap lowongan sebelum dipublikasikan kepada mahasiswa.</p></div>
            <span class="pjv-live-indicator"><i></i> Antrean tersinkronisasi</span>
        </section>

        <section class="pjv-summary-grid">
            <article class="pjv-summary-card"><span class="pjv-summary-icon navy"><x-polar-icon name="briefcase" size="20"/></span><div><small>SEMUA PENGAJUAN</small><strong>{{ number_format($stats['all'], 0, ',', '.') }}</strong><span>Lowongan tersimpan</span></div></article>
            <article class="pjv-summary-card"><span class="pjv-summary-icon gold"><x-polar-icon name="clock" size="20"/></span><div><small>MENUNGGU VERIFIKASI</small><strong>{{ number_format($stats['pending'], 0, ',', '.') }}</strong><span>Perlu pemeriksaan admin</span></div></article>
            <article class="pjv-summary-card"><span class="pjv-summary-icon blue"><x-polar-icon name="activity" size="20"/></span><div><small>SEDANG DITINJAU</small><strong>{{ number_format($stats['review'], 0, ',', '.') }}</strong><span>Dalam proses pemeriksaan</span></div></article>
            <article class="pjv-summary-card"><span class="pjv-summary-icon teal"><x-polar-icon name="check-circle" size="20"/></span><div><small>SUDAH DISETUJUI</small><strong>{{ number_format($stats['approved'], 0, ',', '.') }}</strong><span>Siap ditayangkan / aktif</span></div></article>
        </section>

        @if (!$databaseReady)
            <section class="pjv-empty-state"><span><x-polar-icon name="inbox" size="26"/></span><strong>Data lowongan belum tersedia</strong><p>Tabel jobs dan companies belum ditemukan. Periksa konfigurasi database serta jalankan migration proyek POLAR.</p></section>
        @else
            <section class="pjv-filter-card">
                <div class="pjv-status-tabs" role="tablist" aria-label="Filter status lowongan">
                    @foreach ($statusOptions as $key => $label)
                        <button type="button" role="tab" aria-selected="{{ $statusFilter === $key ? 'true' : 'false' }}" class="{{ $statusFilter === $key ? 'active' : '' }}" wire:click="setStatusFilter('{{ $key }}')">{{ $label }}@if ($key === 'PENDING' && $stats['pending'] > 0)<b>{{ $stats['pending'] }}</b>@elseif ($key === 'UNDER_REVIEW' && $stats['review'] > 0)<b>{{ $stats['review'] }}</b>@elseif ($key === 'APPROVED' && $stats['approved'] > 0)<b>{{ $stats['approved'] }}</b>@elseif ($key === 'REVISION_REQUESTED' && $stats['revision'] > 0)<b>{{ $stats['revision'] }}</b>@elseif ($key === 'REJECTED' && $stats['rejected'] > 0)<b>{{ $stats['rejected'] }}</b>@endif</button>
                    @endforeach
                </div>
                <div class="pjv-filter-controls">
                    <label class="pjv-search"><x-polar-icon name="search" size="18"/><input type="search" wire:model.live.debounce.350ms="search" placeholder="Cari posisi, perusahaan, atau lokasi..." aria-label="Cari lowongan"></label>
                    <label class="pjv-sort-label"><span>Urutkan</span><select wire:model.live="sort" aria-label="Urutkan lowongan"><option value="newest">Terbaru</option><option value="oldest">Terlama</option><option value="title">Nama posisi</option></select></label>
                </div>
            </section>

            <section class="pjv-list-heading"><div><h2>{{ $statusOptions[$statusFilter] ?? 'Daftar Lowongan' }}</h2><p>Pilih salah satu lowongan untuk memeriksa detail dan melanjutkan proses verifikasi.</p></div><span>{{ method_exists($jobs, 'total') ? number_format($jobs->total(), 0, ',', '.') : 0 }} Pengajuan</span></section>

            <section class="pjv-job-list">
                @forelse ($jobs as $job)
                    @php
                        $status = strtoupper((string) ($job->review_status ?? $job->job_status ?? 'PENDING'));
                        $statusClass = in_array($status, ['APPROVED', 'PUBLISHED', 'ACTIVE'], true) ? 'success' : ($status === 'REJECTED' ? 'danger' : ($status === 'REVISION_REQUESTED' ? 'warning' : ($status === 'UNDER_REVIEW' ? 'info' : 'warning')));
                    @endphp
                    <article class="pjv-job-card" wire:key="job-verification-{{ $job->id_job }}">
                        <div class="pjv-job-card-main">
                            <div class="pjv-company-initial">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) $job->company_name, 0, 2)) }}</div>
                            <div class="pjv-job-copy">
                                <div class="pjv-job-card-meta"><span class="pjv-status-badge {{ $statusClass }}">{{ str_replace('_', ' ', $status) }}</span>@if (!empty($job->category_name))<span class="pjv-category-badge">{{ $job->category_name }}</span>@endif<span class="pjv-job-id">#JOB-{{ $job->id_job }}</span></div>
                                <h3>{{ $job->title ?: 'Lowongan tanpa judul' }}</h3>
                                <strong class="pjv-company-name">{{ $job->company_name }}</strong>
                                <div class="pjv-job-meta"><span><x-polar-icon name="pin" size="14"/> {{ $job->job_location ?: 'Lokasi belum dicatat' }}</span><span><x-polar-icon name="briefcase" size="14"/> {{ str_replace('_', ' ', $job->job_type ?: 'Tipe kerja belum dicatat') }}</span>@if ($job->quota_students !== null)<span><x-polar-icon name="users" size="14"/> {{ (int) $job->quota_students }} Kuota</span>@endif</div>
                            </div>
                        </div>
                        <div class="pjv-job-card-side">
                            <div><small>DIAJUKAN</small><strong>{{ !empty($job->baak_review_submitted_at) ? \Illuminate\Support\Carbon::parse($job->baak_review_submitted_at)->translatedFormat('d M Y') : (!empty($job->job_created_at) ? \Illuminate\Support\Carbon::parse($job->job_created_at)->translatedFormat('d M Y') : '—') }}</strong></div>
                            <button type="button" class="pjv-detail-button" wire:click="openJob({{ (int) $job->id_job }})">Periksa Detail <x-polar-icon name="arrow" size="15"/></button>
                        </div>
                    </article>
                @empty
                    <div class="pjv-empty-state"><span><x-polar-icon name="inbox" size="27"/></span><strong>Tidak ada lowongan pada kategori ini</strong><p>Ubah filter status atau kata kunci pencarian untuk melihat pengajuan lainnya.</p></div>
                @endforelse
            </section>
            @if (method_exists($jobs, 'links'))<div class="pjv-pagination">{{ $jobs->links() }}</div>@endif
        @endif
    @endif
</div>
