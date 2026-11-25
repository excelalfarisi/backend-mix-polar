<div class="admin-page admin-student-detail">
    <div class="admin-breadcrumb"><span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14"/><span>Manajemen Pengguna</span><x-polar-icon name="chevron-right" size="14"/><a href="{{ route('admin.module', ['section' => 'mahasiswa-alumni']) }}" wire:navigate>Mahasiswa</a><x-polar-icon name="chevron-right" size="14"/><strong>Berkas Akademik</strong></div>

    <div class="student-detail-backline">
        <a href="{{ route('admin.module', ['section' => 'mahasiswa-alumni']) }}" wire:navigate class="student-back-button"><x-polar-icon name="arrow" size="16"/> Kembali ke Direktori Mahasiswa</a>
        <span class="student-npm-chip">NPM: {{ $student['npm'] }}</span>
    </div>

    @php
        $initials = collect(preg_split('/\s+/', trim($student['name'])))->filter()->take(2)->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
        $verified = collect($documents)->filter(fn($doc) => in_array($doc['status'], ['VERIFIED', 'APPROVED', 'DEMO'], true))->count();
        $docTotal = count($documents);
        $percent = $docTotal > 0 ? (int) round($verified / $docTotal * 100) : 0;
    @endphp

    <div class="student-detail-sync"><i></i> Data mahasiswa dan dokumen dibaca dari database POLAR</div>
    <section class="student-detail-heading"><div><h1>Verifikasi Berkas Akademik, MBKM &amp; Portofolio Mahasiswa</h1><p>Rekapitulasi dokumen akademik, data penugasan, serta validasi portofolio {{ $student['name'] }}.</p></div></section>

    <section class="student-profile-hero">
        <div class="student-detail-avatar">{{ $initials ?: 'M' }}</div>
        <div class="student-profile-main">
            <div class="student-profile-name"><h2>{{ $student['name'] }}</h2>@if($student['cohort'])<span>Angkatan {{ $student['cohort'] }}</span>@endif</div>
            <strong>{{ $student['program'] ?: 'Program studi belum tercatat' }}</strong>
            <p>{{ $student['email'] }} <span>•</span> {{ $student['semester'] ? 'Semester '.$student['semester'] : 'Semester belum tercatat' }}</p>
            @if($student['advisor'])<small>Dosen Pembimbing: {{ $student['advisor'] }}</small>@endif
            @if($student['domicile'] !== '—')<small>Domisili: {{ $student['domicile'] }}</small>@endif
        </div>
        <div class="student-validation-card"><small>STATUS DOKUMEN</small><strong>{{ $docTotal > 0 ? $percent.'%' : 'Belum ada' }}</strong><span>{{ $verified }} dari {{ $docTotal }} dokumen terverifikasi</span><i class="student-validation-icon"><x-polar-icon name="check-circle" size="24"/></i></div>
    </section>

    <section class="student-detail-panel">
        <div class="student-detail-panel-heading"><div><h2><i></i> Berkas Akademik &amp; Legalitas MBKM</h2><p>Dokumen yang diunggah dan tersimpan pada basis data POLAR. Status verifikasi mengikuti record masing-masing dokumen.</p></div><span class="student-integrity-badge"><x-polar-icon name="shield" size="15"/> {{ $verified }} Terverifikasi</span></div>
        <div class="student-document-grid">
            @forelse($documents as $document)
                @php $ok = in_array($document['status'], ['VERIFIED', 'APPROVED', 'DEMO'], true); @endphp
                <article class="student-document-card">
                    <span class="student-file-icon"><x-polar-icon name="file-check" size="22"/></span>
                    <div class="student-document-copy"><strong>{{ $document['name'] }}</strong><small>{{ $document['label'] }} · {{ str_replace('_', ' ', $document['status']) }}</small>@if($document['verified_at'])<small>Diverifikasi {{ \Illuminate\Support\Carbon::parse($document['verified_at'])->translatedFormat('d M Y') }}</small>@endif</div>
                    <div class="student-document-actions">
                        @if($document['file_url'])
                            @if($document['id'])<a href="{{ route('admin.students.document', ['student' => $student['id'], 'document' => $document['id']]) }}" target="_blank" rel="noopener" class="student-preview-link"><x-polar-icon name="search" size="14"/> Pratinjau</a><a href="{{ route('admin.students.document', ['student' => $student['id'], 'document' => $document['id'], 'download' => 1]) }}" class="student-download-link" title="Unduh"><x-polar-icon name="arrow" size="15"/></a>
                            @else<a href="{{ route('admin.students.cv', ['student' => $student['id']]) }}" target="_blank" rel="noopener" class="student-preview-link"><x-polar-icon name="search" size="14"/> Pratinjau</a><a href="{{ route('admin.students.cv', ['student' => $student['id'], 'download' => 1]) }}" class="student-download-link" title="Unduh"><x-polar-icon name="arrow" size="15"/></a>@endif
                        @else<span class="student-file-unavailable">Berkas belum tersedia</span>@endif
                    </div>
                </article>
            @empty
                <div class="student-detail-empty"><x-polar-icon name="folder" size="22"/><strong>Belum ada dokumen akademik</strong><span>Belum ada record pada tabel student_documents atau CV pada profil mahasiswa ini.</span></div>
            @endforelse
        </div>
    </section>

    <section class="student-detail-panel student-portfolio-panel">
        <div class="student-detail-panel-heading"><div><h2><i></i> Portofolio Capstone &amp; Bukti Karya Nyata</h2><p>Output proyek yang tersimpan pada profil mahasiswa. Tautan, skor, dan dokumen ditampilkan sesuai data portofolio yang tersedia.</p></div><strong class="student-portfolio-count">{{ count($portfolios) }} Portofolio Terlampir</strong></div>
        <div class="student-portfolio-list">
            @forelse($portfolios as $portfolio)
                <article class="student-portfolio-card">
                    <div class="student-portfolio-top"><span class="student-portfolio-icon"><x-polar-icon name="briefcase-business" size="21"/></span><div class="student-portfolio-title"><div><span class="student-portfolio-category">{{ $portfolio['category'] }}</span>@if($portfolio['execution_type'])<span class="student-portfolio-type">{{ $portfolio['execution_type'] }}</span>@endif</div><h3>{{ $portfolio['title'] }}</h3><p>{{ $portfolio['client_name'] ?: 'Klien belum dicantumkan' }} @if($portfolio['period']) · {{ $portfolio['period'] }} @endif</p></div><div class="student-portfolio-score"><small>STATUS / EVALUASI</small><strong>{{ $portfolio['review_score'] !== null ? number_format((float)$portfolio['review_score'], 1, ',', '.').' / 100' : str_replace('_', ' ', $portfolio['publication_status']) }}</strong></div></div>
                    @if($portfolio['summary'])<p class="student-portfolio-summary">{{ \Illuminate\Support\Str::limit($portfolio['summary'], 360) }}</p>@endif
                    @if(count($portfolio['tech_stack']))<div class="student-skill-chips">@foreach($portfolio['tech_stack'] as $tech)<span>{{ $tech }}</span>@endforeach</div>@endif
                    <div class="student-portfolio-links">
                        @if($portfolio['figma_url'])<a href="{{ $portfolio['figma_url'] }}" target="_blank" rel="noopener"><x-polar-icon name="palette" size="14"/> Desain / Figma</a>@endif
                        @if($portfolio['github_url'])<a href="{{ $portfolio['github_url'] }}" target="_blank" rel="noopener"><x-polar-icon name="code" size="14"/> Repository</a>@endif
                        @if($portfolio['demo_url'])<a href="{{ $portfolio['demo_url'] }}" target="_blank" rel="noopener"><x-polar-icon name="arrow" size="14"/> Demo proyek</a>@endif
                        @if($portfolio['report_path'])<a href="{{ route('admin.students.portfolio-report', ['student' => $student['id'], 'portfolio' => $portfolio['id']]) }}" target="_blank" rel="noopener"><x-polar-icon name="file-check" size="14"/> Laporan Capstone</a>@endif
                        <span>{{ $portfolio['media_count'] }} media terlampir</span>
                    </div>
                </article>
            @empty
                <div class="student-detail-empty"><x-polar-icon name="folder" size="22"/><strong>Belum ada portofolio capstone</strong><span>Record akan muncul di sini setelah mahasiswa menyimpan portofolio pada tabel student_portfolios.</span></div>
            @endforelse
        </div>
    </section>

    @if(count($skills))<section class="student-detail-panel"><div class="student-detail-panel-heading"><div><h2><i></i> Keahlian &amp; Kompetensi</h2><p>Keahlian yang tersimpan pada profil mahasiswa.</p></div></div><div class="student-skill-chips">@foreach($skills as $skill)<span>{{ $skill }}</span>@endforeach</div></section>@endif
</div>
