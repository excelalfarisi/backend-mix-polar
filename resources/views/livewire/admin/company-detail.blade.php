<div class="admin-page polar-company-detail-page">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="13"/>
        <span>Manajemen Pengguna</span><x-polar-icon name="chevron-right" size="13"/>
        <a href="{{ route('admin.module', ['section' => 'mitra-perusahaan']) }}" wire:navigate>Mitra Perusahaan</a><x-polar-icon name="chevron-right" size="13"/>
        <strong>{{ $company['name'] }}</strong>
    </div>

    <div class="polar-company-detail-actions">
        <a class="polar-company-back" href="{{ route('admin.module', ['section' => 'mitra-perusahaan']) }}" wire:navigate><x-polar-icon name="arrow-left" size="15"/> Kembali ke Direktori Mitra</a>
        @if ($company['pic_email'])
            <a class="polar-company-contact" href="mailto:{{ $company['pic_email'] }}"><x-polar-icon name="contact" size="16"/> Hubungi PIC Industri</a>
        @endif
    </div>

    <section class="polar-company-verification-hero">
        <div class="polar-company-verification-copy">
            <div class="polar-company-hero-badges">
                @if ($company['verification_status'] === 'APPROVED')
                    <span class="polar-company-hero-badge success"><x-polar-icon name="check-circle" size="13"/> MITRA INDUSTRI TERVERIFIKASI &amp; DISETUJUI PENUH</span>
                @else
                    <span class="polar-company-hero-badge neutral"><x-polar-icon name="info" size="13"/> {{ str_replace('_', ' ', $company['verification_status']) }}</span>
                @endif
                @if ($company['accreditation'] !== '')
                    <span class="polar-company-hero-badge accreditation">{{ $company['accreditation'] }}</span>
                @endif
            </div>
            <span class="polar-company-sync-pill"><i></i> Data perusahaan tersimpan di POLAR</span>
            <h1>{{ $company['name'] }}</h1>
            <p>
                @if ($company['mou_number'])
                    Surat kerja sama / MoU nomor: <strong>{{ $company['mou_number'] }}</strong>.
                @else
                    Informasi kerja sama mengikuti dokumen legalitas yang tersimpan pada database POLAR.
                @endif
                @if ($company['verified_at']) Diperiksa pada {{ \Illuminate\Support\Carbon::parse($company['verified_at'])->translatedFormat('d M Y') }}.@endif
            </p>
        </div>
        <aside class="polar-company-verifier-card">
            <span class="polar-company-verifier-icon"><x-polar-icon name="shield" size="22"/></span>
            <div>
                <small>STATUS VALIDASI ADMIN</small>
                <strong>{{ $company['verified_by'] ?: ($company['verification_status'] === 'APPROVED' ? 'Terverifikasi oleh Admin POLAR' : 'Belum ada validator tercatat') }}</strong>
                <span>{{ $company['verified_at'] ? \Illuminate\Support\Carbon::parse($company['verified_at'])->translatedFormat('d M Y') : 'Waktu validasi belum tercatat' }}</span>
            </div>
        </aside>
    </section>

    <section class="polar-company-office-card">
        <div class="polar-company-office-logo">
            @if ($company['logo_url'])
                <img src="{{ $company['logo_url'] }}" alt="Logo {{ $company['name'] }}" loading="lazy">
            @else
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($company['name'], 0, 2)) }}
            @endif
        </div>
        <div class="polar-company-office-copy">
            <h2>{{ $company['name'] }}</h2>
            <span class="polar-company-office-ownership">{{ $company['ownership'] }}</span>
            <p><x-polar-icon name="pin" size="14"/> {{ $company['address'] }}</p>
            <div class="polar-company-office-links">
                @if ($company['website'])
                    <a href="{{ \Illuminate\Support\Str::startsWith($company['website'], ['http://', 'https://']) ? $company['website'] : 'https://'.$company['website'] }}" target="_blank" rel="noopener noreferrer"><x-polar-icon name="globe" size="14"/> {{ $company['website'] }}</a>
                @endif
                @if ($company['phone'])<span><x-polar-icon name="phone" size="14"/> {{ $company['phone'] }}</span>@endif
                @if ($company['pic_email'])<span><x-polar-icon name="mail" size="14"/> {{ $company['pic_email'] }}</span>@endif
            </div>
            <small>MoU / PKS: <strong>{{ $company['mou_number'] ?: 'Belum tercatat' }}</strong>@if ($company['mou_valid_until']) <span>• Berlaku sampai {{ \Illuminate\Support\Carbon::parse($company['mou_valid_until'])->translatedFormat('d M Y') }}</span>@endif</small>
        </div>
    </section>

    @forelse ($programs as $program)
        <section class="polar-company-program-card" wire:key="company-program-{{ $program['id'] }}">
            <div class="polar-company-program-heading">
                <div>
                    <div class="polar-company-program-badges">
                        <span class="polar-company-program-badge navy">{{ $program['employment_type'] ?: ($program['job_type'] ?: 'PROGRAM KERJA SAMA') }}</span>
                        @if ($program['sks'])<span class="polar-company-program-badge teal">{{ (int) $program['sks'] }} SKS</span>@endif
                        @if ($program['baak_status'])<span class="polar-company-program-badge blue">BAAK {{ str_replace('_', ' ', $program['baak_status']) }}</span>@endif
                    </div>
                    <h2>{{ $program['title'] }}</h2>
                    @if ($program['category_name'])<p class="polar-company-program-subtitle">{{ $program['category_name'] }}</p>@endif
                </div>
                <div class="polar-company-program-salary">
                    <small>ALOKASI HONORARIUM</small>
                    @if ($program['salary_min'] !== null || $program['salary_max'] !== null)
                        <strong>{{ $program['salary_min'] !== null ? 'Rp '.number_format((float) $program['salary_min'], 0, ',', '.') : '—' }} – {{ $program['salary_max'] !== null ? 'Rp '.number_format((float) $program['salary_max'], 0, ',', '.') : '—' }}</strong>
                    @else
                        <strong>Belum dicantumkan</strong>
                    @endif
                    <span>mengikuti data lowongan</span>
                </div>
            </div>

            <div class="polar-company-program-stats">
                <article><small><x-polar-icon name="users" size="15"/> KUOTA MAHASISWA</small><strong>{{ $program['quota'] !== null ? number_format((int) $program['quota'], 0, ',', '.').' Posisi' : 'Belum dicatat' }}</strong></article>
                <article><small><x-polar-icon name="calendar" size="15"/> DURASI MAGANG</small><strong>{{ $program['duration'] ?: 'Belum dicatat' }}</strong><span>{{ $program['period'] ?: ($program['deadline'] ? 'Batas daftar '.\Illuminate\Support\Carbon::parse($program['deadline'])->translatedFormat('d M Y') : 'Periode belum dicatat') }}</span></article>
                <article><small><x-polar-icon name="building" size="15"/> METODE KERJA</small><strong>{{ $program['work_model'] ?: 'Belum dicatat' }}</strong><span>{{ $program['location'] ?: 'Lokasi belum dicatat' }}</span></article>
                <article><small><x-polar-icon name="graduation" size="15"/> TARGET PROGRAM STUDI</small><strong>{{ $program['recommended_majors'] ? implode(', ', $program['recommended_majors']) : 'Belum dicatat' }}</strong></article>
            </div>

            @if ($program['description'] || $program['responsibilities'])
                <div class="polar-company-program-description">
                    <h3><x-polar-icon name="clipboard" size="16"/> Ruang Lingkup Tugas &amp; Output Pembelajaran MBKM</h3>
                    @if ($program['description'])<p>{{ $program['description'] }}</p>@endif
                    @if ($program['responsibilities'])
                        <ul>@foreach ($program['responsibilities'] as $responsibility)<li>{{ $responsibility }}</li>@endforeach</ul>
                    @endif
                </div>
            @endif

            <div class="polar-company-program-info-grid">
                <article>
                    <span class="polar-company-info-icon"><x-polar-icon name="code" size="17"/></span>
                    <div><strong>Kompetensi &amp; Teknologi</strong>
                        @if ($program['required_competencies'] || $program['preferred_competencies'])
                            <div class="polar-company-chip-list">
                                @foreach (array_merge($program['required_competencies'], $program['preferred_competencies']) as $skill)<span>{{ $skill }}</span>@endforeach
                            </div>
                        @else
                            <p>Kompetensi khusus belum dicatat pada detail lowongan.</p>
                        @endif
                    </div>
                </article>
                <article>
                    <span class="polar-company-info-icon"><x-polar-icon name="workflow" size="17"/></span>
                    <div><strong>Manfaat &amp; Lingkungan Kerja</strong>
                        @if ($program['benefits'])
                            <ul>@foreach ($program['benefits'] as $benefit)<li>{{ $benefit }}</li>@endforeach</ul>
                        @elseif ($company['collaboration_focus'] || $company['work_culture'])
                            <div class="polar-company-chip-list">@foreach (array_merge($company['collaboration_focus'], $company['work_culture']) as $item)<span>{{ $item }}</span>@endforeach</div>
                        @else
                            <p>Informasi manfaat atau lingkungan kerja belum dicatat.</p>
                        @endif
                    </div>
                </article>
            </div>

            @if ($program['mentor_name'] || $program['lecturer_name'])
                <div class="polar-company-mentoring">
                    <h3><x-polar-icon name="users" size="16"/> Struktur Mentoring &amp; Supervisi Akademik</h3>
                    <div class="polar-company-mentoring-grid">
                        @if ($program['mentor_name'])<article><small>MENTOR INDUSTRI</small><strong>{{ $program['mentor_name'] }}</strong><span>{{ $program['mentor_title'] ?: 'Pendamping perusahaan' }}</span></article>@endif
                        @if ($program['lecturer_name'])<article><small>DOSEN PEMBIMBING</small><strong>{{ $program['lecturer_name'] }}</strong><span>Pendamping akademik</span></article>@endif
                    </div>
                </div>
            @endif
        </section>
    @empty
        <section class="polar-company-program-card polar-company-no-program">
            <x-polar-icon name="briefcase" size="24"/>
            <div><strong>Belum ada program atau lowongan tersimpan</strong><p>Informasi program akan muncul setelah perusahaan menyimpan lowongan di POLAR.</p></div>
        </section>
    @endforelse

    <section class="polar-company-legal-card">
        <div class="polar-company-legal-heading">
            <div><h2>Kelengkapan Berkas Legalitas Industri</h2><p>Dokumen legalitas perusahaan yang tercatat pada database POLAR.</p></div>
            <span>{{ count($legalDocuments) }} Dokumen</span>
        </div>
        @if ($legalDocuments)
            <div class="polar-company-legal-grid">
                @foreach ($legalDocuments as $document)
                    @php $verified = in_array($document['status'], ['APPROVED', 'VERIFIED', 'VALID', 'ACTIVE'], true); @endphp
                    <article class="polar-company-legal-document">
                        <span class="polar-company-legal-icon"><x-polar-icon name="file-check" size="19"/></span>
                        <div class="polar-company-legal-copy">
                            <strong>{{ $document['type'] }}</strong>
                            <small>{{ $document['number'] ?: 'Nomor dokumen belum dicatat' }}</small>
                            @if ($document['valid_until'])<small>Berlaku sampai {{ \Illuminate\Support\Carbon::parse($document['valid_until'])->translatedFormat('d M Y') }}</small>@endif
                            <span class="polar-company-legal-status {{ $verified ? 'verified' : 'review' }}">{{ str_replace('_', ' ', $document['status']) }}</span>
                        </div>
                        @if ($document['url'])<a class="polar-company-document-link" href="{{ $document['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Buka {{ $document['type'] }}"><x-polar-icon name="arrow" size="16"/></a>@endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="polar-company-legal-empty"><x-polar-icon name="file-search" size="22"/> Belum ada dokumen legalitas yang tersimpan untuk perusahaan ini.</div>
        @endif
    </section>
</div>
