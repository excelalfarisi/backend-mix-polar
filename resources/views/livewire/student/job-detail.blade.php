@php
    // Defensive fallback so the detail view remains safe if an older Livewire
    // component version is still deployed. The component also supplies this value.
    $companyLogoUrl = $companyLogoUrl ?? \App\Support\CompanyLogoUrl::make(
        $company->logo ?? null,
        (int) ($company->id_company ?? 0),
        $company->updated_at ?? null,
    );
@endphp

<div class="polar-job-detail" wire:key="job-detail-{{ $job->id_job }}">
    <style>.company-profile-logo-link{display:inline-flex;flex:none;color:inherit;text-decoration:none;cursor:pointer}</style>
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
                @php
                    $companyCoverPath = $company->cover_image ?? null;
                    $companyCoverUrl = filled($companyCoverPath)
                        ? (str_starts_with((string) $companyCoverPath, 'http')
                            ? $companyCoverPath
                            : '/storage/'.ltrim((string) $companyCoverPath, '/'))
                        : null;
                    $companyVerificationLabel = ($verification?->verification_status ?? null) === 'APPROVED'
                        ? 'MITRA TERVERIFIKASI'
                        : ($verification?->verification_status ?? 'BELUM DIVERIFIKASI');
                    $companyPic = $company->user;
                @endphp

                <section class="job-detail-card company-hero-card">
                    @if ($companyCoverUrl)
                        <div aria-label="Sampul {{ $company->company_name }}" style="height:120px;margin:-23px -25px 18px;border-radius:12px 12px 0 0;background:#eaf1f8 center/cover no-repeat url('{{ $companyCoverUrl }}')"></div>
                    @endif
                    <div class="job-detail-chip-row">
                        <span class="job-soft-chip"><x-polar-icon name="building" size="12" /> {{ $companyVerificationLabel }}</span>
                    </div>
                    <div class="company-hero-heading">
                        @if(!empty($company->id_user))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $company->id_user]) }}" class="company-profile-logo-link" aria-label="Lihat profil {{ $company->company_name }}">@endif
                        <span class="job-company-symbol company-logo-symbol {{ $companyLogoUrl ? 'has-company-logo' : '' }}">
                            @if ($companyLogoUrl)
                                <img src="{{ $companyLogoUrl }}" alt="Logo {{ $company->company_name }}" loading="lazy" decoding="async" onerror="this.remove();this.parentElement.classList.add('logo-missing')">
                            @endif
                            <span class="company-logo-fallback"><x-polar-icon name="building" size="25" /></span>
                        </span>@if(!empty($company->id_user))</a>@endif
                        <div>
                            <h1>@if(!empty($company->id_user))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $company->id_user]) }}" style="color:inherit;text-decoration:none">{{ $company->company_name }}</a>@else{{ $company->company_name }}@endif</h1>
                            <p>Mitra Industri • POLAR Polinela</p>
                            @if (filled($profile?->operational_area) || filled($company->address))
                                <p>⌖ {{ $profile?->operational_area ?: $company->address }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="company-contact-strip">
                        <small>ID Rekanan Polinela</small>
                        <strong>MITRA-{{ str_pad((string) $company->id_company, 4, '0', STR_PAD_LEFT) }}</strong>
                    </div>
                </section>

                <section class="job-detail-card company-section-card">
                    <div class="job-section-title"><x-polar-icon name="building" size="18" /><h2>Data Perusahaan</h2></div>
                    <div class="company-metric-grid">
                        <article><small>Nama Resmi Entitas Bisnis</small><strong>{{ $company->company_name }}</strong></article>
                        @if (filled($profile?->operational_area))
                            <article><small>Divisi / Wilayah Operasional</small><strong>{{ $profile->operational_area }}</strong></article>
                        @endif
                        @if (filled($profile?->industry_sector))
                            <article><small>Sektor / Bidang Industri</small><strong>{{ $profile->industry_sector }}</strong></article>
                        @endif
                        @if (filled($company->description))
                            <article style="grid-column:1/-1"><small>Deskripsi &amp; Visi Industri Mitra</small><strong style="font-weight:500;line-height:1.7">{{ $company->description }}</strong></article>
                        @endif
                        @if (filled($company->address))
                            <article><small>Alamat Kantor Operasional Wilayah</small><strong>{{ $company->address }}</strong></article>
                        @endif
                        @if (filled($company->website))
                            <article><small>Website Resmi Perusahaan</small><strong>{{ $company->website }}</strong></article>
                        @endif
                        @if (filled($profile?->official_hr_email))
                            <article><small>Email Rekrutmen Kampus Polinela</small><strong>{{ $profile->official_hr_email }}</strong></article>
                        @endif
                        @if (filled($company->phone))
                            <article><small>Nomor Telepon Sekretariat Kantor Witel</small><strong>{{ $company->phone }}</strong></article>
                        @endif
                    </div>

                    <h3 class="company-subheading">PIC Rekrutmen / Pengelola Akun</h3>
                    <div class="company-metric-grid">
                        @if (filled($companyPic?->full_name))
                            <article><small>Nama PIC</small><strong>{{ $companyPic->full_name }}</strong></article>
                        @endif
                        @if (filled($companyPic?->email))
                            <article><small>Email PIC</small><strong>{{ $companyPic->email }}</strong></article>
                        @endif
                        @if (filled($companyPic?->phone))
                            <article><small>Telepon PIC</small><strong>{{ $companyPic->phone }}</strong></article>
                        @endif
                        @if (filled($profile?->official_hr_phone))
                            <article><small>Telepon Rekrutmen</small><strong>{{ $profile->official_hr_phone }}</strong></article>
                        @endif
                    </div>
                </section>

                <section class="job-detail-card company-section-card">
                    <div class="job-section-title"><x-polar-icon name="shield" size="18" /><h2>Legalitas</h2></div>
                    <div class="company-legal-summary">
                        <x-polar-icon name="shield" size="23" />
                        <div><strong>Dokumen legalitas tersedia</strong><p>Dokumen yang berhasil diunggah langsung dapat dilihat oleh pengguna POLAR dari semua role.</p></div>
                    </div>
                    <div class="company-legal-list">
                        @forelse ($legalDocuments as $document)
                            <article>
                                <span><x-polar-icon name="clipboard" size="16" /></span>
                                <div>
                                    <strong>{{ $document->document_type }}</strong>
                                    <small>{{ $document->document_number ?: 'Nomor dokumen belum diisi' }}</small>
                                    @if ($document->valid_until)
                                        <small>Berlaku sampai {{ \Illuminate\Support\Carbon::parse($document->valid_until)->translatedFormat('d M Y') }}</small>
                                    @endif
                                </div>
                                <b class="verified-doc-status">TERSEDIA</b>
                                @if (!empty($document->id_company_document) && !empty($company->id_company))
                                    <a href="{{ route('company.legal-documents.show', ['company' => $company->id_company, 'document' => $document->id_company_document]) }}" target="_blank" rel="noopener noreferrer">Lihat PDF ↗</a>
                                @endif
                            </article>
                        @empty
                            <p class="job-muted">Dokumen legal perusahaan belum tercatat.</p>
                        @endforelse
                    </div>
                </section>
            @else
                <section class="job-detail-card job-overview-card">
                    <div class="job-overview-heading">
                        @if(!empty($company->id_user))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $company->id_user]) }}" class="company-profile-logo-link" aria-label="Lihat profil {{ $company->company_name }}">@endif
                        <span class="job-company-symbol job-company-symbol-large company-logo-symbol {{ $companyLogoUrl ? 'has-company-logo' : '' }}">
                            @if ($companyLogoUrl)
                                <img src="{{ $companyLogoUrl }}" alt="Logo {{ $company->company_name }}" loading="lazy" decoding="async" onerror="this.remove();this.parentElement.classList.add('logo-missing')">
                            @endif
                            <span class="company-logo-fallback">
                                @if (str_contains(strtolower($job->title), 'design')) <x-polar-icon name="palette" size="25" />
                                @elseif (str_contains(strtolower($job->title), 'administrasi')) <x-polar-icon name="building" size="25" />
                                @elseif (str_contains(strtolower($job->title), 'qa')) <x-polar-icon name="clipboard" size="25" />
                                @else <x-polar-icon name="code" size="25" /> @endif
                            </span>
                        </span>@if(!empty($company->id_user))</a>@endif
                        <div class="job-overview-title-wrap">
                            <h1>{{ $job->title }}</h1>
                            <p><strong>@if(!empty($company->id_user))<a href="{{ route('stakeholder.public-profile', ['role' => 'company', 'user' => $company->id_user]) }}" style="color:inherit;text-decoration:none">{{ $company->company_name }}</a>@else{{ $company->company_name }}@endif</strong><span>•</span>{{ $company->address ?: $job->location }}</p>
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
                {{-- Tentang Perusahaan hanya menampilkan data yang ada pada Profil Perusahaan. --}}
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
                                    $isUploadedCv = $documentType === 'CV' && (filled($student->cv_url ?? null) || ($document && filled($document->file_url) && in_array($document->verification_status, ['PENDING', 'VERIFIED', 'APPROVED', 'DEMO'], true)));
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
                                || ($storedCvDocument && filled($storedCvDocument->file_url) && in_array($storedCvDocument->verification_status, ['PENDING', 'VERIFIED', 'APPROVED', 'DEMO'], true));
                        @endphp
                        @unless ($cvReadyForApplication)
                            <a href="{{ route('student.account', ['tab' => 'profile']) }}" wire:navigate class="job-secondary-button" style="display:inline-flex;margin:0 0 14px">+ Tambah CV melalui Menu &amp; Akun</a>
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
