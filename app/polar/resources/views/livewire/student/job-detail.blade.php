<div class="polar-job-detail" wire:key="job-detail-{{ $job->id_job }}">
    <div class="job-detail-heading">
        <div class="job-detail-breadcrumbs">
            <a href="{{ route('student.jobs') }}" wire:navigate>← Kembali ke Daftar Lowongan</a>
            <span>/</span>
            <span>Lowongan Kerja</span>
            <span>/</span>
            <strong>{{ $job->title }}</strong>
        </div>
        <div class="job-detail-context">
            <span class="polar-dot"></span>
            POLAR CAREER HUB • TERVERIFIKASI MITRA INDUSTRI
        </div>
        <div class="job-detail-actions-top">
            <button type="button" class="job-outline-action {{ $isBookmarked ? 'is-saved' : '' }}" wire:click="toggleBookmark">
                <x-polar-icon name="bookmark" size="15" />
                {{ $isBookmarked ? 'Tersimpan' : 'Simpan Lowongan' }}
            </button>
            <button type="button" class="job-outline-action" onclick="if (navigator.clipboard) { navigator.clipboard.writeText(window.location.href).then(() => { this.innerText = 'Tersalin'; }); }">
                <x-polar-icon name="share" size="15" /> Bagikan
            </button>
        </div>
    </div>

    @if ($notice)
        <div class="job-detail-notice" role="status">{{ $notice }}</div>
    @endif

    <nav class="job-detail-tabs" aria-label="Navigasi detail lowongan">
        <button type="button" class="{{ $activeTab === 'details' ? 'active' : '' }}" wire:click="setTab('details')">
            <x-polar-icon name="clipboard" size="15" /> Detail Pekerjaan
        </button>
        @if ($application)
            <button type="button" class="{{ $activeTab === 'status' ? 'active' : '' }}" wire:click="setTab('status')">
                <x-polar-icon name="check" size="15" /> Status Pengajuan <span class="job-tab-success">{{ $application->status === 'SUBMITTED' ? 'Berhasil Terkirim' : str_replace('_', ' ', $application->status) }}</span>
            </button>
        @endif
        <button type="button" class="{{ $activeTab === 'company' ? 'active' : '' }}" wire:click="setTab('company')">
            <x-polar-icon name="building" size="15" /> Tentang {{ $company->company_name }}
        </button>
    </nav>

    <div class="job-detail-columns">
        <main class="job-detail-main-column">
            @if ($activeTab === 'company')
                <section class="job-detail-card company-hero-card">
                    <div class="job-detail-chip-row">
                        <span class="job-soft-chip"><x-polar-icon name="shield" size="12" /> Mitra terverifikasi</span>
                        @if (str_contains(strtoupper((string) $profile?->ownership_type), 'BUMN'))
                            <span class="job-soft-chip">BUMN Terverifikasi</span>
                        @endif
                    </div>
                    <div class="company-hero-heading">
                        <span class="job-company-symbol"><x-polar-icon name="building" size="25" /></span>
                        <div>
                            <h1>{{ $company->company_name }}</h1>
                            <p>{{ $company->address ?: 'Lokasi perusahaan belum dicantumkan' }}</p>
                            <p class="company-sector-line">{{ $profile?->industry_sector ?: 'Sektor industri belum dilengkapi' }}</p>
                        </div>
                    </div>
                    <div class="company-quick-info">
                        <div><x-polar-icon name="folder" size="17" /><span><small>Website resmi</small><strong>{{ $company->website ?: 'Belum dicantumkan' }}</strong></span></div>
                        <div><x-polar-icon name="pin" size="17" /><span><small>Lokasi kantor</small><strong>{{ $company->address ?: 'Belum dicantumkan' }}</strong></span></div>
                    </div>
                </section>

                <section class="job-detail-card company-section-card">
                    <div class="job-section-title"><x-polar-icon name="building" size="18" /><h2>Seksi 1: Informasi Perusahaan</h2><span class="job-section-tag">COMPANY OVERVIEW</span></div>
                    <p class="company-description">{{ $company->description ?: 'Deskripsi perusahaan belum dilengkapi.' }}</p>
                    <div class="company-vision-mission">
                        <article><h3>Visi Perusahaan</h3><p>{{ $profile?->vision ?: 'Informasi visi belum dicantumkan oleh perusahaan.' }}</p></article>
                        <article><h3>Misi Kolaborasi Vokasi</h3><p>{{ $profile?->mission ?: 'Informasi misi belum dicantumkan oleh perusahaan.' }}</p></article>
                    </div>
                    <h3 class="company-subheading">Budaya Kerja &amp; Nilai Perusahaan</h3>
                    <div class="company-value-grid">
                        @forelse (($profile?->work_culture ?? []) as $value)
                            <article><strong>{{ $value['title'] ?? 'Nilai perusahaan' }}</strong><p>{{ $value['description'] ?? '' }}</p></article>
                        @empty
                            <p class="job-muted">Budaya kerja belum dicantumkan.</p>
                        @endforelse
                    </div>
                    <h3 class="company-subheading">Fokus Pilar Kolaborasi</h3>
                    <div class="company-pillar-list">
                        @forelse (($profile?->collaboration_focus ?? []) as $focus)
                            <span><x-polar-icon name="check" size="13" /> {{ $focus }}</span>
                        @empty
                            <span>Informasi kolaborasi belum dicantumkan.</span>
                        @endforelse
                    </div>
                </section>

                <section class="job-detail-card company-section-card">
                    <div class="job-section-title"><x-polar-icon name="clipboard" size="18" /><h2>Seksi 2: Data &amp; Metrik Perusahaan</h2><span class="job-section-tag">CORPORATE DATA</span></div>
                    <div class="company-metric-grid">
                        <article><small>Industri / Sektor Utama</small><strong>{{ $profile?->industry_sector ?: 'Belum dicantumkan' }}</strong></article>
                        <article><small>Status Kepemilikan</small><strong>{{ $profile?->ownership_type ?: 'Belum dicantumkan' }}</strong></article>
                        <article><small>Tahun Berdiri &amp; Transformasi</small><strong>{{ $profile?->founded_period ?: 'Belum dicantumkan' }}</strong></article>
                        <article><small>Skala Karyawan</small><strong>{{ $profile?->employee_scale ?: 'Belum dicantumkan' }}</strong></article>
                        <article><small>Kantor Wilayah Operasional</small><strong>{{ $profile?->operational_area ?: ($company->address ?: 'Belum dicantumkan') }}</strong></article>
                        <article><small>Program Kemitraan Kampus</small><strong>Kolaborasi POLAR – informasi program dari perusahaan</strong></article>
                    </div>
                    <div class="company-contact-strip"><small>Kontak resmi HRD / Rekrutmen</small><strong>{{ $profile?->official_hr_email ?: 'Email HRD belum dicantumkan' }}</strong><span>{{ $profile?->official_hr_phone ?: 'Nomor kontak belum dicantumkan' }}</span></div>
                </section>

                <section class="job-detail-card company-section-card">
                    <div class="job-section-title"><x-polar-icon name="shield" size="18" /><h2>Seksi 3: Legalitas &amp; Kemitraan Kampus</h2><span class="company-verified-label">VERIFIED PARTNER</span></div>
                    <div class="company-legal-summary"><x-polar-icon name="shield" size="23"/><div><strong>Status verifikasi akun perusahaan: {{ $verification?->verification_status ?: 'Belum tersedia' }}</strong><p>Informasi verifikasi mengikuti data perusahaan yang tersimpan pada POLAR. Dokumen dengan label DEMO merupakan data simulasi lokal.</p></div></div>
                    <div class="company-legal-list">
                        @forelse ($legalDocuments as $document)
                            <article><span><x-polar-icon name="clipboard" size="16" /></span><div><strong>{{ $document->document_type }}</strong><small>{{ $document->document_number ?: 'Nomor dokumen belum dicantumkan' }}</small></div><b class="{{ $document->verification_status === 'DEMO' ? 'demo-doc-status' : 'verified-doc-status' }}">{{ $document->verification_status === 'DEMO' ? 'Data Demo' : $document->verification_status }}</b></article>
                        @empty
                            <p class="job-muted">Dokumen legalitas belum tersedia.</p>
                        @endforelse
                    </div>
                </section>
            @else
                <section class="job-detail-card job-overview-card">
                    <div class="job-overview-heading">
                        <span class="job-company-symbol job-company-symbol-large">
                            @if (str_contains(strtolower($job->title), 'design')) <x-polar-icon name="palette" size="25" />
                            @elseif (str_contains(strtolower($job->title), 'administrasi')) <x-polar-icon name="building" size="25" />
                            @elseif (str_contains(strtolower($job->title), 'qa')) <x-polar-icon name="clipboard" size="25" />
                            @else <x-polar-icon name="code" size="25" /> @endif
                        </span>
                        <div class="job-overview-title-wrap">
                            <h1>{{ $job->title }}</h1>
                            <p><strong>{{ $company->company_name }}</strong><span>•</span>{{ $company->address ?: $job->location }}</p>
                            @if (str_contains(strtoupper((string) $profile?->ownership_type), 'BUMN'))
                                <span class="job-company-type">BUMN</span>
                            @endif
                        </div>
                    </div>
                    <div class="job-detail-stats">
                        <div><span class="job-stat-icon"><x-polar-icon name="pin" size="17" /></span><span><small>Lokasi</small><strong>{{ $job->location ?: 'Belum dicantumkan' }}</strong></span></div>
                        <div><span class="job-stat-icon"><x-polar-icon name="calendar" size="17" /></span><span><small>Jenis Hubungan Kerja</small><strong>{{ $employmentLabel }}</strong></span></div>
                        <div><span class="job-stat-icon"><x-polar-icon name="user" size="17" /></span><span><small>Durasi Kontrak</small><strong>{{ $employmentLabel === 'Karyawan Kontrak' ? ($contractDuration ?: 'Belum dicantumkan') : 'Tidak terbatas' }}</strong></span></div>
                    </div>
                    <p class="job-placement-address"><x-polar-icon name="pin" size="15" /> {{ $detail?->placement_address ?: ($company->address ?: 'Alamat penempatan belum dicantumkan') }}</p>
                </section>

                <section class="job-detail-card job-description-card">
                    <div class="job-section-title"><x-polar-icon name="clipboard" size="19"/><h2>Deskripsi Pekerjaan</h2></div>
                    <p class="job-description-copy">{{ $job->description }}</p>
                    <h3 class="job-subheading">Tanggung Jawab Utama:</h3>
                    <ul class="job-bullet-list">
                        @forelse ($responsibilities as $responsibility)
                            <li>{{ $responsibility }}</li>
                        @empty
                            @foreach (preg_split('/\r\n|\r|\n/', (string) $job->requirements) as $requirement)
                                @if (trim($requirement)) <li>{{ trim($requirement) }}</li> @endif
                            @endforeach
                        @endforelse
                    </ul>
                    <div class="job-section-divider"></div>
                    <div class="job-section-title"><x-polar-icon name="graduation" size="19"/><h2>Persyaratan Pendidikan &amp; Keahlian</h2></div>
                    @if (count($majors))
                        <div class="job-recommended-major"><x-polar-icon name="graduation" size="20"/><div><strong>Jurusan Rekomendasi:</strong><p>{{ implode(' • ', $majors) }}</p></div></div>
                    @else
                        <p class="job-muted">Jurusan rekomendasi belum dicantumkan.</p>
                    @endif
                    @if ($detail?->minimum_semester || $detail?->minimum_gpa)
                        <div class="job-recommended-major"><x-polar-icon name="award" size="20"/><div><strong>Persyaratan Akademik Minimum:</strong><p>@if($detail?->minimum_semester)Semester {{ $detail->minimum_semester }} ke atas @endif @if($detail?->minimum_gpa) • IPK minimal {{ number_format((float) $detail->minimum_gpa, 2) }} @endif</p></div></div>
                    @endif
                    <h3 class="job-subheading">Kompetensi Wajib:</h3>
                    <div class="job-competency-list">
                        @forelse ($requiredSkills as $skill)<span>{{ $skill }}</span>@empty<span>Belum dicantumkan</span>@endforelse
                    </div>
                    <h3 class="job-subheading">Nilai Tambah (Plus):</h3>
                    <div class="job-competency-list job-plus-list">
                        @forelse ($preferredSkills as $skill)<span>{{ $skill }}</span>@empty<span>Belum dicantumkan</span>@endforelse
                    </div>
                </section>
            @endif
        </main>

        <aside class="job-detail-side-column">
            <section class="job-detail-card compensation-card">
                <div class="compensation-heading"><small>GAJI &amp; TUNJANGAN</small><span>Per Bulan</span></div>
                <strong class="compensation-amount">
                    @if ($job->salary_min !== null || $job->salary_max !== null)
                        {{ $job->salary_min !== null ? 'Rp '.number_format((float) $job->salary_min, 0, ',', '.') : 'Sesuai kebijakan' }}
                        @if ($job->salary_max !== null) – Rp {{ number_format((float) $job->salary_max, 0, ',', '.') }} @endif / bln
                    @else
                        Gaji mengikuti kebijakan perusahaan
                    @endif
                </strong>
                <ul>
                    @forelse ($benefits as $benefit)<li><x-polar-icon name="check" size="15"/>{{ $benefit }}</li>
                    @empty <li><x-polar-icon name="check" size="15"/>Informasi benefit belum dicantumkan.</li> @endforelse
                </ul>
            </section>

            @if ($activeTab === 'company')
                <section class="job-detail-card company-interest-card">
                    <h2><x-polar-icon name="user" size="18"/> Tertarik Bekerja di {{ $company->company_name }}?</h2>
                    <p>Posisi {{ $job->title }} dapat dilihat kembali pada detail pekerjaan. Pastikan kamu memenuhi persyaratan sebelum mengirim lamaran.</p>
                    <button type="button" class="job-primary-button" wire:click="setTab('details')"><x-polar-icon name="send" size="15"/> Buka Formulir Lamar Cepat</button>
                    <a href="{{ route('student.messages') }}" wire:navigate class="job-secondary-button">Hubungi Customer Service</a>
                </section>
            @elseif ($application || $activeTab === 'status')
                <section class="job-detail-card application-success-card">
                    <div class="success-mark"><x-polar-icon name="check" size="26"/></div>
                    <span class="success-kicker">● LAMARAN TERCATAT DI POLAR</span>
                    <h2>{{ match($application?->status) { 'REVIEWING' => 'Lamaran Sedang Ditinjau', 'ACCEPTED' => 'Lamaran Diterima!', 'REJECTED' => 'Hasil Seleksi Lamaran', default => 'Lamaran Berhasil Terkirim!' } }}</h2>
                    <p>Lamaranmu untuk posisi <strong>{{ $job->title }}</strong> di {{ $company->company_name }} sudah tersimpan pada sistem POLAR.</p>
                    <div class="application-reference"><small>ID Lamaran</small><strong>#APP-{{ $application?->id_application ?? $submittedApplicationId ?? '—' }}</strong><span>{{ $application?->applied_at?->format('d/m/Y H:i') ?: now()->format('d/m/Y H:i') }}</span></div>
                    <div class="application-timeline-heading"><strong>Pelacakan Status Seleksi</strong><span>{{ $application?->status === 'REVIEWING' ? 'Tahap 2' : 'Tahap 1' }} dari 3</span></div>
                    <div class="application-timeline">
                        @php
                            $historyStatuses = $timeline->pluck('status')->all();
                            $submittedDone = in_array('SUBMITTED', $historyStatuses, true);
                            $reviewDone = in_array('REVIEWING', $historyStatuses, true) || in_array('ACCEPTED', $historyStatuses, true) || in_array('REJECTED', $historyStatuses, true);
                            $finalDone = in_array('ACCEPTED', $historyStatuses, true) || in_array('REJECTED', $historyStatuses, true);
                            $timelineRows = [
                                ['title' => 'Pengiriman Berkas', 'description' => 'Lamaran tersimpan pada sistem POLAR.', 'done' => $submittedDone, 'label' => $submittedDone ? 'Terkirim' : 'Menunggu'],
                                ['title' => 'Review HRD / Mitra', 'description' => 'Perusahaan meninjau berkas dan kualifikasi mahasiswa.', 'done' => $reviewDone, 'label' => $reviewDone ? 'Ditinjau' : 'Menunggu'],
                                ['title' => 'Keputusan / Wawancara', 'description' => 'Keputusan seleksi akan diperbarui oleh perusahaan.', 'done' => $finalDone, 'label' => $application?->status === 'ACCEPTED' ? 'Diterima' : ($application?->status === 'REJECTED' ? 'Tidak Lolos' : 'Menunggu')],
                            ];
                        @endphp
                        @foreach ($timelineRows as $index => $row)
                            <div class="application-timeline-item {{ $row['done'] ? 'completed' : '' }}">
                                <span class="timeline-node"><x-polar-icon name="{{ $row['done'] ? 'check' : 'clock' }}" size="13"/></span>
                                <div><strong>{{ $index + 1 }}. {{ $row['title'] }}</strong><p>{{ $row['description'] }}</p></div>
                                <b>{{ $row['label'] }}</b>
                            </div>
                        @endforeach
                    </div>
                    <div class="job-primary-button-wrap"><a href="{{ route('student.dashboard') }}" wire:navigate class="job-primary-button">Pantau Status di Beranda</a></div>
                    <a href="{{ route('student.messages') }}" wire:navigate class="job-secondary-button">Hubungi HRD Perusahaan</a>
                </section>
            @elseif ($deadlineClosed)
                <section class="job-detail-card application-form-card application-closed-card">
                    <h2>Pendaftaran Ditutup</h2>
                    <p>Batas pendaftaran lowongan ini telah berakhir pada {{ $job->deadline?->format('d/m/Y') }}.</p>
                    <a href="{{ route('student.jobs') }}" wire:navigate class="job-primary-button">Cari Lowongan Lain</a>
                </section>
            @else
                <section class="job-detail-card application-form-card">
                    <div class="job-section-title"><x-polar-icon name="send" size="18"/><h2>Formulir Lamar Cepat</h2></div>
                    @if (! $student)
                        <p class="job-muted">Profil mahasiswa belum ditemukan. Login mahasiswa akan disambungkan pada tahap autentikasi.</p>
                    @else
                        <div class="applicant-identity">
                            <span class="applicant-avatar"><x-polar-icon name="graduation" size="22"/></span>
                            <div><strong>{{ $student->name }}</strong><small>NPM {{ $student->student_number }}</small></div>
                        </div>
                        <div class="application-form-label">Dokumen Mahasiswa</div>
                        <div class="student-document-chips">
                            @foreach (['CV' => 'CV', 'TRANSCRIPT' => 'Transkrip'] as $documentType => $label)
                                @php
                                    $document = $documents->firstWhere('document_type', $documentType);
                                    $isUploadedCv = $documentType === 'CV' && filled($student->cv_url ?? null);
                                    $isVerifiedDocument = $document && in_array($document->verification_status, ['VERIFIED', 'APPROVED', 'DEMO'], true);
                                    $documentReady = $isUploadedCv || $isVerifiedDocument;
                                    $displayDocumentName = $document?->file_name ?: ($isUploadedCv ? basename($student->cv_url) : $label.' belum ditambahkan');
                                @endphp
                                <div class="student-document-chip {{ $documentReady ? 'document-ready' : 'document-missing' }}">
                                    <x-polar-icon name="{{ $documentReady ? 'check' : 'clipboard' }}" size="14"/>
                                    <span>{{ $displayDocumentName }}</span>
                                    @if ($isUploadedCv && ! $isVerifiedDocument) <small>Siap untuk lamaran</small>
                                    @elseif ($document?->verification_status === 'DEMO') <small>DEMO</small>
                                    @elseif ($isVerifiedDocument) <small>Terverifikasi</small> @endif
                                </div>
                            @endforeach
                        </div>
                        <p class="document-note">CV yang sudah diunggah melalui Menu &amp; Akun otomatis dilampirkan ke lamaran. Tautan portofolio atau GitHub bersifat opsional dan dapat ditambahkan untuk memperkuat profilmu.</p>
                        @php
                            $storedCvDocument = $documents->firstWhere('document_type', 'CV');
                            $cvReadyForApplication = filled($student->cv_url ?? null)
                                || ($storedCvDocument && in_array($storedCvDocument->verification_status, ['VERIFIED', 'APPROVED', 'DEMO'], true));
                        @endphp
                        @unless ($cvReadyForApplication)
                            <a href="{{ route('student.account') }}" wire:navigate class="job-secondary-button" style="display:inline-flex;margin:0 0 14px">+ Tambah CV melalui Menu &amp; Akun</a>
                        @endunless
                        <form wire:submit.prevent="submitApplication" class="quick-application-form">
                            <label for="portfolioUrl">Link Portofolio / Repositori GitHub <small>(opsional)</small></label>
                            <input id="portfolioUrl" type="url" wire:model="portfolioUrl" placeholder="https://github.com/username" autocomplete="url">
                            @error('portfolioUrl') <small class="field-error">{{ $message }}</small> @enderror

                            <label for="coverLetter">Cover Letter / Catatan Singkat ke HRD <em>*</em></label>
                            <textarea id="coverLetter" rows="4" wire:model="coverLetter" placeholder="Tuliskan perkenalan singkat dan alasan kamu tertarik... "></textarea>
                            @error('coverLetter') <small class="field-error">{{ $message }}</small> @enderror
                            @error('application') <small class="field-error">{{ $message }}</small> @enderror

                            <button type="submit" class="job-primary-button" wire:loading.attr="disabled" wire:target="submitApplication">
                                <x-polar-icon name="send" size="15"/> <span wire:loading.remove wire:target="submitApplication">Kirim Lamaran Sekarang</span><span wire:loading wire:target="submitApplication">Mengirim lamaran...</span>
                            </button>
                        </form>
                        <p class="application-encryption-note"><x-polar-icon name="shield" size="13"/> Data lamaran tersimpan dan hanya dapat diakses pihak berwenang sesuai hak akses POLAR.</p>
                    @endif
                </section>
            @endif
        </aside>
    </div>
</div>
