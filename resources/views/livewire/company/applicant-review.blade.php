<div class="ar-page">
<style>.ar-profile-avatar-link,.ar-avatar-profile-link{color:inherit;text-decoration:none;cursor:pointer}</style>
    <style>
        .ar-page{display:grid;gap:12px;min-width:0;color:#122b45;font-family:Inter,"Segoe UI",Arial,sans-serif}
        .ar-page button,.ar-page input,.ar-page textarea{font:inherit}
        .ar-breadcrumb{display:flex;align-items:center;gap:5px;flex-wrap:wrap;color:#788496;font-size:10px;line-height:1.45;padding:0 1px}
        .ar-breadcrumb a{color:inherit;text-decoration:none}.ar-breadcrumb a:hover{color:#007d75}.ar-breadcrumb strong{color:#17314c}
        .ar-hero{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:20px 19px;background:#fff;border:1px solid #edf0f5;border-radius:14px;box-shadow:0 2px 4px #102d4707}
        .ar-hero-copy{min-width:0}.ar-hero h1{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:0 0 7px;color:#102b45;font-size:21px;line-height:1.2;letter-spacing:-.45px}
        .ar-total-badge{display:inline-flex;align-items:center;padding:4px 7px;border-radius:6px;background:#dfebff;color:#244361;font-size:9px;font-weight:800;letter-spacing:0;white-space:nowrap}
        .ar-job-code{display:inline-flex;margin:0 0 5px;padding:3px 7px;border-radius:99px;background:#eff4ff;color:#475b73;font-size:9px;font-weight:850}
        .ar-hero p{max-width:680px;margin:0;color:#697588;font-size:10px;line-height:1.65}
        .ar-back-jobs{display:inline-flex;align-items:center;justify-content:center;gap:7px;flex:none;padding:9px 12px;border-radius:9px;background:#dce8ff;color:#173653;text-decoration:none;font-size:10px;font-weight:800;white-space:nowrap}
        .ar-summary{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .ar-summary-card{display:flex;align-items:center;justify-content:space-between;gap:10px;min-width:0;padding:12px 15px;background:#fff;border:1px solid #e9edf5;border-radius:13px;box-shadow:0 2px 3px #102d4706}
        .ar-summary-copy{min-width:0}.ar-summary-copy small{display:block;margin-bottom:4px;color:#7c8795;font-size:8px;font-weight:900;letter-spacing:.55px;text-transform:uppercase}
        .ar-summary-copy strong{display:block;color:#102b45;font-size:19px;line-height:1.15}.ar-summary-copy strong.teal{color:#007e75}
        .ar-summary-copy span{display:block;margin-top:4px;color:#768294;font-size:9px}.ar-summary-copy span.teal{color:#07847a}
        .ar-summary-icon{display:grid;place-items:center;width:34px;height:34px;flex:none;border-radius:10px;background:#83eee0;color:#00746e;font-size:17px}.ar-summary-icon.blue{background:#dce8ff;color:#1c4a69}
        .ar-filter-panel{padding:7px;background:#fff;border:1px solid #e9edf5;border-radius:13px;overflow:hidden}
        .ar-filters{display:flex;align-items:center;gap:5px;overflow-x:auto;scrollbar-width:thin;padding:2px}
        .ar-filters button{display:inline-flex;align-items:center;gap:7px;flex:none;min-height:31px;padding:7px 10px;border:0;border-radius:8px;background:#edf2ff;color:#596679;font-size:10px;font-weight:750;white-space:nowrap;cursor:pointer}
        .ar-filters button b{display:inline-grid;place-items:center;min-width:17px;height:17px;padding:0 4px;border-radius:99px;background:#dce6f9;color:#50627a;font-size:8px}
        .ar-filters button.active{background:#071f35;color:#fff}.ar-filters button.active b{background:#304860;color:#fff}
        .ar-featured{position:relative;display:grid;gap:12px;padding:16px 17px 15px 18px;background:#fff;border:1px solid #e8edf4;border-radius:14px;box-shadow:0 3px 9px #102d470b;overflow:hidden}
        .ar-featured:before{position:absolute;top:0;bottom:0;left:0;width:5px;background:#007d75;content:""}
        .ar-featured-head{display:flex;align-items:flex-start;gap:11px;min-width:0}
        .ar-avatar{width:48px;height:52px;flex:none;border-radius:10px;background:#e6edf6;color:#24435f;display:grid;place-items:center;overflow:hidden;font-size:13px;font-weight:900}
        .ar-avatar img{width:100%;height:100%;object-fit:cover}.ar-featured-identity{display:grid;gap:4px;min-width:0;flex:1}
        .ar-featured-name{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.ar-featured-name h2{margin:0;color:#132c45;font-size:14px;font-weight:850;line-height:1.35}
        .ar-featured-tag{display:inline-flex;padding:3px 7px;border-radius:99px;background:#83eee0;color:#00766e;font-size:8px;font-weight:900;white-space:nowrap}
        .ar-featured-identity p{margin:0;color:#697588;font-size:9px;line-height:1.5}
        .ar-featured-identity .ar-npm{color:#008276;font-size:9px;font-weight:850}
        .ar-featured-facts{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:1px}
        .ar-fact-chip{display:inline-flex;align-items:center;gap:4px;padding:4px 7px;border-radius:6px;background:#e7efff;color:#3b536e;font-size:8px;font-weight:800}
        .ar-status{display:inline-flex;align-items:center;gap:4px;padding:4px 7px;border-radius:99px;background:#e7efff;color:#3c5674;font-size:8px;font-weight:850;white-space:nowrap}
        .ar-status.submitted{background:#e7efff;color:#315376}.ar-status.reviewing{background:#e0f7f2;color:#007a70}.ar-status.accepted{background:#d9f8ef;color:#00766c}.ar-status.rejected{background:#ffe8e8;color:#aa4a4a}
        .ar-match-panel{display:grid;gap:7px;padding:12px;border-radius:10px;background:#eff4ff}
        .ar-match-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.ar-match-heading small{color:#6b7584;font-size:8px;font-weight:900;letter-spacing:.35px;text-transform:uppercase;line-height:1.4}
        .ar-match-heading strong{flex:none;color:#007a74;font-size:9px;line-height:1.35;text-align:right}
        .ar-skill-list{display:flex;align-items:center;gap:5px;flex-wrap:wrap}.ar-skill{display:inline-flex;align-items:center;gap:4px;padding:4px 7px;border-radius:6px;background:#fff;color:#3a4b5f;font-size:8px;font-weight:750;line-height:1.3}
        .ar-skill.matched{color:#173d4a}.ar-skill.matched:before{width:6px;height:6px;border-radius:50%;background:#008777;content:""}.ar-skill.other:before{width:6px;height:6px;border-radius:50%;background:#8b95a4;content:""}
        .ar-doc-section{display:grid;gap:7px}.ar-doc-section-title{margin:0;color:#6b7585;font-size:8px;font-weight:900;letter-spacing:.35px;text-transform:uppercase}
        .ar-docs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}
        .ar-doc-card{display:flex;align-items:center;gap:7px;min-width:0;padding:7px;border-radius:9px;background:#eff4ff;color:inherit;text-decoration:none;border:1px solid transparent;transition:border-color .15s ease,transform .15s ease}
        .ar-doc-card:hover{border-color:#b8cbe5;transform:translateY(-1px)}.ar-doc-card.disabled{opacity:.58;pointer-events:none}
        .ar-doc-icon{display:grid;place-items:center;width:28px;height:28px;flex:none;border-radius:7px;background:#ffdddd;color:#a53d3d;font-size:13px}.ar-doc-icon.transcript{background:#86eee0;color:#006f68}.ar-doc-icon.portfolio{background:#dce8ff;color:#173c5d}
        .ar-doc-copy{display:grid;gap:2px;min-width:0;flex:1}.ar-doc-copy strong{overflow:hidden;color:#334b65;font-size:8px;font-weight:850;text-overflow:ellipsis;white-space:nowrap}.ar-doc-copy small{overflow:hidden;color:#7b8797;font-size:8px;text-overflow:ellipsis;white-space:nowrap}
        .ar-doc-ext{flex:none;color:#7c8898;font-size:12px}
        .ar-featured-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.ar-action{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:32px;padding:8px 12px;border:0;border-radius:9px;text-decoration:none;font-size:9px;font-weight:850;white-space:nowrap;cursor:pointer}
        .ar-action.accept{background:#00796f;color:#fff}.ar-action.reject{background:#eff4ff;color:#5d6878}.ar-action.chat{background:#83eee0;color:#006f68}.ar-action.review{background:#dce8ff;color:#173653}.ar-action:disabled{opacity:.55;cursor:not-allowed}
        .ar-queue-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:3px 1px 0}.ar-queue-head h2{margin:0;color:#152e47;font-size:13px;font-weight:900}.ar-queue-count{display:inline-flex;padding:3px 6px;border-radius:5px;background:#e2edff;color:#395571;font-size:8px;font-weight:850;vertical-align:middle}.ar-queue-head small{color:#858e9b;font-size:8px;white-space:nowrap}
        .ar-queue-list{display:grid;gap:9px}.ar-queue-card{display:grid;grid-template-columns:43px minmax(0,1fr) auto;align-items:center;gap:10px;padding:11px 12px;background:#fff;border:1px solid #edf0f5;border-radius:13px;box-shadow:0 2px 4px #102d4706}
        .ar-queue-avatar{width:43px;height:45px;border-radius:9px}.ar-queue-body{display:grid;gap:4px;min-width:0}.ar-queue-name-line{display:flex;align-items:center;flex-wrap:wrap;gap:6px}.ar-queue-name-line h3{margin:0;color:#172f49;font-size:11px;font-weight:850}.ar-queue-body p{margin:0;color:#6b7686;font-size:8px;line-height:1.45}.ar-queue-meta{display:flex;align-items:center;gap:7px;flex-wrap:wrap;color:#697588;font-size:8px}.ar-queue-meta b{color:#00786f;font-weight:850}.ar-queue-skills{display:flex;align-items:center;gap:4px;flex-wrap:wrap}.ar-queue-skills span{display:inline-flex;padding:3px 5px;border-radius:4px;background:#e8efff;color:#51627a;font-size:7px;font-weight:800}.ar-received{color:#818a98!important;font-size:8px!important}
        .ar-queue-actions{display:flex;align-items:center;justify-content:flex-end;gap:5px;flex-wrap:wrap}.ar-queue-actions .ar-action{min-height:28px;padding:7px 9px;font-size:8px}
        .ar-pagination-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 12px;background:#fff;border:1px solid #edf0f5;border-radius:12px;color:#758092;font-size:8px}.ar-pagination-row nav{margin-left:auto}.ar-pagination-row nav span,.ar-pagination-row nav a{font-size:9px!important}
        .ar-empty{padding:30px 18px;text-align:center;background:#fff;border:1px dashed #ccd7e5;border-radius:12px;color:#748196;font-size:10px}.ar-empty strong{display:block;margin-bottom:4px;color:#2b425b;font-size:11px}
        /* Detailed candidate review page */
        .ar-detail-panel{padding:15px;background:#fff;border:1px solid #e8edf5;border-radius:13px}.ar-detail-panel h2{margin:0 0 11px;color:#102b45;font-size:13px}.ar-detail-grid{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(250px,.85fr);gap:12px;align-items:start}.ar-stack{display:grid;gap:11px}.ar-profile-top{display:flex;align-items:center;gap:12px;padding-bottom:13px;border-bottom:1px solid #e8edf5}.ar-profile-avatar{width:60px;height:60px;flex:none;border-radius:14px;background:#e5edf7;overflow:hidden;display:grid;place-items:center;color:#183a59;font-size:18px;font-weight:900}.ar-profile-avatar img{width:100%;height:100%;object-fit:cover}.ar-profile-top h2{font-size:15px;margin:0 0 4px}.ar-profile-top p{font-size:9px;color:#6d7a8f;margin:0 0 3px;line-height:1.5}.ar-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px;margin-top:13px}.ar-info small{display:block;color:#7a8799;font-size:8px;margin-bottom:3px}.ar-info strong{display:block;color:#263d56;font-size:9px;line-height:1.55;overflow-wrap:anywhere}.ar-bio{margin-top:13px;padding:11px;background:#eff4ff;border-radius:9px;color:#516177;font-size:9px;line-height:1.65;white-space:pre-line}.ar-detail-doc{display:flex;justify-content:space-between;align-items:center;gap:9px;padding:10px;background:#eff4ff;border-radius:9px;margin-top:7px}.ar-detail-doc-main{display:flex;align-items:center;gap:8px;min-width:0}.ar-detail-doc-icon{width:31px;height:31px;background:#fff;border-radius:8px;display:grid;place-items:center;color:#0b7e74;flex:none}.ar-detail-doc strong{display:block;font-size:9px;color:#1a3450}.ar-detail-doc small{display:block;font-size:8px;color:#748196;margin-top:3px}.ar-open{display:inline-flex;background:#102b45;color:#fff;border-radius:7px;text-decoration:none;padding:7px 9px;font-size:8px;font-weight:800;white-space:nowrap}.ar-open.disabled{background:#dce4ef;color:#8491a3;pointer-events:none}.ar-portfolio{padding:11px;margin-top:7px;background:#f5f8fd;border:1px solid #e7edf6;border-radius:9px}.ar-portfolio-top{display:flex;gap:9px;align-items:center}.ar-thumb{width:55px;height:46px;border-radius:8px;background:#e0eafa;object-fit:cover;flex:none}.ar-portfolio h3{font-size:9px;margin:0 0 3px}.ar-portfolio p{font-size:8px;color:#6c7b90;margin:0;line-height:1.5}.ar-portfolio-links{display:flex;gap:5px;flex-wrap:wrap;margin-top:8px}.ar-chip{display:inline-flex;background:#e0eafb;color:#3e5875;text-decoration:none;border-radius:6px;padding:5px 7px;font-size:8px;font-weight:800}.ar-timeline{display:grid;gap:8px}.ar-history{border-left:2px solid #d6e5ef;padding:0 0 4px 10px}.ar-history strong{font-size:9px;display:block}.ar-history small{font-size:8px;color:#7b8798}.ar-history p{margin:4px 0 0;font-size:8px;color:#65748a;line-height:1.5}.ar-alert{padding:9px 10px;background:#e7f8f4;border:1px solid #c4eee5;border-radius:9px;color:#006f67;font-size:9px}.ar-decision{display:grid;gap:9px}.ar-decision textarea{width:100%;min-height:70px;background:#eff4ff;border:1px solid transparent;border-radius:8px;padding:9px;font-size:9px;resize:vertical}.ar-decision textarea:focus{outline:0;border-color:#7ad9cd}.ar-decision-actions{display:grid;grid-template-columns:1fr 1fr;gap:7px}.ar-decision-actions button{border:0;border-radius:8px;padding:9px;font-size:9px;font-weight:850}.ar-current-state{padding:9px;background:#f2f6fc;border-radius:8px;font-size:9px;color:#56667b}.ar-current-state strong{color:#102b45}.ar-back{display:inline-flex;align-items:center;gap:6px;color:#007a72;text-decoration:none;font-size:9px;font-weight:850}
        @media(max-width:1050px){.ar-queue-card{grid-template-columns:43px minmax(0,1fr)}.ar-queue-actions{grid-column:2;justify-content:flex-start}.ar-detail-grid{grid-template-columns:1fr}}
        @media(max-width:700px){.ar-hero{align-items:flex-start;flex-direction:column;padding:16px}.ar-back-jobs{align-self:flex-start}.ar-summary{gap:8px}.ar-summary-card{padding:10px}.ar-docs{grid-template-columns:1fr}.ar-queue-head{align-items:flex-start;flex-direction:column;gap:4px}.ar-pagination-row{align-items:flex-start;flex-direction:column}.ar-pagination-row nav{margin-left:0}.ar-info-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:480px){.ar-summary{grid-template-columns:1fr}.ar-summary-copy strong{font-size:18px}.ar-featured{padding:13px 12px 13px 15px}.ar-featured-head{gap:8px}.ar-avatar{width:42px;height:46px}.ar-featured-name h2{font-size:12px}.ar-match-heading{flex-direction:column;gap:4px}.ar-match-heading strong{text-align:left}.ar-queue-card{grid-template-columns:37px minmax(0,1fr);gap:8px;padding:10px}.ar-queue-avatar{width:37px;height:40px}.ar-queue-actions{grid-column:1/-1}.ar-queue-actions .ar-action{flex:1}.ar-featured-actions .ar-action{flex:1}.ar-info-grid{grid-template-columns:1fr}}
    </style>

    @if(isset($candidate))
        <div class="ar-breadcrumb">
            <a href="{{ route('company.dashboard') }}">Portal Mitra Industri</a><span>›</span>
            <a href="{{ route('company.jobs.management') }}">Manajemen Lowongan</a><span>›</span>
            <a href="{{ route('company.applicants.index',['job'=>$job->id_job]) }}">{{ $job->title }}</a><span>›</span><strong>Tinjau Berkas</strong>
        </div>
        <section class="ar-hero">
            <div class="ar-hero-copy"><h1>Tinjau Berkas Kandidat</h1><p>Periksa biodata, dokumen akademik, dan portofolio kandidat untuk posisi <strong>{{ $job->title }}</strong>.</p></div>
            <a class="ar-back-jobs" href="{{ route('company.applicants.index',['job'=>$job->id_job]) }}" wire:navigate>← Kembali ke Antrean</a>
        </section>
        @if($notice !== '')<div class="ar-alert" role="status">{{ $notice }}</div>@endif

        <div class="ar-detail-grid">
            <div class="ar-stack">
                <section class="ar-detail-panel">
                    <div class="ar-profile-top">
                        <a class="ar-profile-avatar ar-profile-avatar-link" href="{{ route('freelancer.public', ['student' => $candidate->id_student]) }}" aria-label="Lihat profil {{ $candidate->display_name }}">
                            @if($candidate->photo_url)<img src="{{ $candidate->photo_url }}" alt="Foto {{ $candidate->display_name }}">@else{{ collect(explode(' ',trim($candidate->display_name)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') }}@endif
                        </a>
                        <div><h2><a href="{{ route('freelancer.public', ['student' => $candidate->id_student]) }}" style="color:inherit;text-decoration:none">{{ $candidate->display_name }}</a></h2><p>{{ $candidate->student_number ?: 'NIM belum tersedia' }} · {{ $candidate->program_study ?: 'Program studi belum dilengkapi' }}</p><p><span class="ar-status {{ $candidate->status==='SUBMITTED'?'submitted':($candidate->status==='REVIEWING'?'reviewing':($candidate->status==='ACCEPTED'?'accepted':'rejected')) }}">{{ ['SUBMITTED'=>'Review Berkas','REVIEWING'=>'Screening & Wawancara','ACCEPTED'=>'Siap SPK / Diterima','REJECTED'=>'Tidak Lolos'][$candidate->status] ?? $candidate->status }}</span></p></div>
                    </div>
                    <div class="ar-info-grid">
                        <div class="ar-info"><small>Email</small><strong>{{ $candidate->email ?: 'Belum tersedia' }}</strong></div>
                        <div class="ar-info"><small>Nomor Telepon</small><strong>{{ $candidate->phone ?: 'Belum tersedia' }}</strong></div>
                        <div class="ar-info"><small>WhatsApp</small><strong>{{ $candidate->whatsapp_number ?: 'Belum tersedia' }}</strong></div>
                        <div class="ar-info"><small>Domisili</small><strong>{{ $candidate->domicile ?: 'Belum tersedia' }}</strong></div>
                        <div class="ar-info"><small>Semester</small><strong>{{ $candidate->semester ?: 'Belum tersedia' }}</strong></div>
                        <div class="ar-info"><small>IPK</small><strong>{{ $candidate->gpa ?: 'Belum tersedia' }}</strong></div>
                        <div class="ar-info"><small>Email Profesional</small><strong>{{ $candidate->industry_email ?: 'Belum tersedia' }}</strong></div>
                        <div class="ar-info"><small>Tanggal Melamar</small><strong>{{ $candidate->applied_at ? \Carbon\Carbon::parse($candidate->applied_at)->translatedFormat('d M Y, H:i') : 'Belum tersedia' }}</strong></div>
                        @if($candidate->entry_year)<div class="ar-info"><small>Angkatan</small><strong>{{ $candidate->entry_year }}</strong></div>@endif
                    </div>
                    <div class="ar-bio">{{ $candidate->bio }}</div>
                </section>

                <section class="ar-detail-panel">
                    <h2>Keahlian Kandidat</h2>
                    @if($skills->isNotEmpty())<div class="ar-skill-list">@foreach($skills as $skill)<span class="ar-skill matched">{{ $skill }}</span>@endforeach</div>@else<div class="ar-current-state">Belum ada data keahlian yang terhubung pada profil mahasiswa.</div>@endif
                </section>

                <section class="ar-detail-panel">
                    <h2>CV &amp; Dokumen Akademik</h2>
                    <div class="ar-detail-doc">
                        <div class="ar-detail-doc-main"><span class="ar-detail-doc-icon">▤</span><span><strong>Curriculum Vitae (CV)</strong><small>{{ $cvAvailable ? 'Dokumen CV terhubung dengan lamaran / profil mahasiswa.' : 'Mahasiswa belum mengunggah CV.' }}</small></span></div>
                        @if($cvAvailable)<a class="ar-open" href="{{ route('company.applicants.document',['application'=>$candidate->id_application,'type'=>'cv']) }}" target="_blank" rel="noopener">Buka CV ↗</a>@else<span class="ar-open disabled">Tidak tersedia</span>@endif
                    </div>
                    @foreach($documents->filter(fn($doc)=>strtoupper((string)$doc->document_type)!=='CV') as $document)
                        <div class="ar-detail-doc"><div class="ar-detail-doc-main"><span class="ar-detail-doc-icon">▧</span><span><strong>{{ $document->file_name ?: $document->document_type }}</strong><small>{{ str_replace('_',' ',$document->document_type) }} · {{ $document->verification_status }}</small></span></div>
                            @if($document->file_url)<a class="ar-open" href="{{ route('company.applicants.document',['application'=>$candidate->id_application,'type'=>'document','document'=>$document->id_student_document]) }}" target="_blank" rel="noopener">Buka Dokumen ↗</a>@else<span class="ar-open disabled">Tidak tersedia</span>@endif
                        </div>
                    @endforeach
                </section>

                <section class="ar-detail-panel">
                    <h2>Portofolio Kandidat</h2>
                    @if($legacyPortfolioUrl)<div class="ar-detail-doc"><div class="ar-detail-doc-main"><span class="ar-detail-doc-icon">▣</span><span><strong>Portofolio yang dilampirkan saat melamar</strong><small>Tautan portofolio dari formulir lamaran.</small></span></div><a class="ar-open" href="{{ $legacyPortfolioUrl }}" target="_blank" rel="noopener">Lihat Portofolio ↗</a></div>@endif
                    @forelse($portfolios as $portfolio)
                        <article class="ar-portfolio"><div class="ar-portfolio-top">
                            @if($portfolio->thumbnail_path)<img class="ar-thumb" src="{{ route('student.portfolio.thumbnail',$portfolio->id_portfolio) }}" alt="Sampul {{ $portfolio->title }}">@else<span class="ar-thumb" style="display:grid;place-items:center;color:#58708c">▧</span>@endif
                            <div><h3>{{ $portfolio->title }}</h3><p>{{ $portfolio->category }} · {{ $portfolio->execution_type }}@if($portfolio->period_label) · {{ $portfolio->period_label }}@endif</p></div>
                        </div><p style="margin-top:8px">{{ \Illuminate\Support\Str::limit($portfolio->summary,190) }}</p>
                        <div class="ar-portfolio-links"><a class="ar-chip" href="{{ route('student.portfolio.public',$portfolio->id_portfolio) }}" target="_blank" rel="noopener">Lihat Detail ↗</a>@if($portfolio->github_url)<a class="ar-chip" href="{{ $portfolio->github_url }}" target="_blank" rel="noopener">GitHub ↗</a>@endif @if($portfolio->figma_url)<a class="ar-chip" href="{{ $portfolio->figma_url }}" target="_blank" rel="noopener">Figma ↗</a>@endif @if($portfolio->demo_url)<a class="ar-chip" href="{{ $portfolio->demo_url }}" target="_blank" rel="noopener">Demo ↗</a>@endif</div></article>
                    @empty
                        @if(!$legacyPortfolioUrl)<div class="ar-current-state">Belum ada portofolio yang dibagikan mahasiswa untuk lamaran ini.</div>@endif
                    @endforelse
                </section>

                <section class="ar-detail-panel"><h2>Surat Pengantar untuk HRD</h2><div class="ar-bio">{{ $candidate->cover_letter ?: 'Mahasiswa tidak menambahkan surat pengantar.' }}</div></section>
            </div>

            <aside class="ar-stack">
                <section class="ar-detail-panel">
                    <h2>Keputusan Seleksi</h2>
                    <div class="ar-current-state">Status saat ini: <strong>{{ ['SUBMITTED'=>'Review Berkas','REVIEWING'=>'Screening & Wawancara','ACCEPTED'=>'Siap SPK / Diterima','REJECTED'=>'Tidak Lolos'][$candidate->status] ?? $candidate->status }}</strong></div>
                    @if(in_array($candidate->status,['SUBMITTED','REVIEWING']))
                        @if($candidate->status==='SUBMITTED')<button type="button" class="ar-action review" style="width:100%;margin-top:8px" wire:click="markReviewing">Tandai Sedang Ditinjau</button>@endif
                        <div class="ar-decision" style="margin-top:10px"><label for="decision-note" style="font-size:9px;font-weight:800">Catatan keputusan (opsional)</label><textarea id="decision-note" wire:model="decisionNote" placeholder="Tuliskan catatan untuk kandidat..."></textarea>
                            <div class="ar-decision-actions"><button class="ar-action accept" type="button" wire:click="decide('ACCEPTED')" wire:confirm="Setujui kandidat ini? Status akan diperbarui dan mahasiswa mendapat notifikasi.">Setujui Penerimaan</button><button class="ar-action reject" type="button" wire:click="decide('REJECTED')" wire:confirm="Tolak lamaran kandidat ini? Status akan diperbarui dan mahasiswa mendapat notifikasi.">Tolak</button></div>
                        </div>
                    @else<div class="ar-alert" style="margin-top:9px">Keputusan untuk kandidat ini sudah disimpan dan tercatat pada riwayat lamaran.</div>@endif
                </section>
                <section class="ar-detail-panel"><h2>Riwayat Status Lamaran</h2>@if($histories->isNotEmpty())<div class="ar-timeline">@foreach($histories as $history)<div class="ar-history"><strong>{{ $history->status }}</strong><small>{{ $history->changed_at ?? $history->created_at ?? 'Tanggal tidak tersedia' }}</small>@if($history->note)<p>{{ $history->note }}</p>@endif</div>@endforeach</div>@else<div class="ar-current-state">Belum ada riwayat perubahan status tambahan.</div>@endif</section>
                <section class="ar-detail-panel"><h2>Posisi yang Dilamar</h2><div class="ar-current-state"><strong>{{ $job->title }}</strong><br>{{ $job->location ?: 'Lokasi belum dicantumkan' }}<br><span style="color:#00786f">{{ $counts['all'] }} total pelamar posisi ini</span></div><a class="ar-back" style="margin-top:11px" href="{{ route('company.applicants.index',['job'=>$job->id_job]) }}" wire:navigate>← Lihat kandidat lainnya dalam antrean</a></section>
            </aside>
        </div>
    @else
        <div class="ar-breadcrumb">
            <span>▣ Portal Mitra Industri</span><span>›</span>
            <a href="{{ route('company.jobs.management') }}">Manajemen Lowongan</a><span>›</span>
            <span>{{ $job->title }}</span><span>›</span><strong>Verifikasi Pelamar</strong>
        </div>

        <section class="ar-hero">
            <div class="ar-hero-copy">
                <h1>Verifikasi &amp; Kelola Pelamar <span class="ar-total-badge">{{ number_format($counts['all'],0,',','.') }} Kandidat Terdaftar</span></h1>
                <span class="ar-job-code"># {{ $job->job_code ?: 'JOB-'.str_pad((string)$job->id_job,3,'0',STR_PAD_LEFT) }}</span>
                <p>Tinjau berkas portofolio, transkrip nilai, dan kualifikasi kandidat. Lanjutkan proses screening, wawancara, atau konfirmasi penerimaan karyawan dari halaman ini.</p>
            </div>
            <a class="ar-back-jobs" href="{{ route('company.jobs.management') }}" wire:navigate>← Daftar Lowongan</a>
        </section>

        <section class="ar-summary" aria-label="Ringkasan pelamar">
            <article class="ar-summary-card"><div class="ar-summary-copy"><small>Total Pelamar</small><strong>{{ number_format($counts['all'],0,',','.') }} Berkas</strong><span class="teal">+{{ number_format($counts['new_24h'],0,',','.') }} Berkas Baru (24 Jam)</span></div><span class="ar-summary-icon">▤</span></article>
            <article class="ar-summary-card"><div class="ar-summary-copy"><small>Siap SPK / Diterima</small><strong class="teal">{{ number_format($counts['ACCEPTED'],0,',','.') }} Mahasiswa</strong><span>Sisa Kuota: {{ $counts['remaining_slots'] !== null ? number_format($counts['remaining_slots'],0,',','.') : '—' }} Slot</span></div><span class="ar-summary-icon blue">◉</span></article>
        </section>

        <section class="ar-filter-panel">
            <div class="ar-filters" role="tablist" aria-label="Filter status kandidat">
                <button type="button" role="tab" aria-selected="{{ $filter==='all'?'true':'false' }}" class="{{ $filter==='all'?'active':'' }}" wire:click="setFilter('all')">Semua Pelamar <b>{{ $counts['all'] }}</b></button>
                <button type="button" role="tab" aria-selected="{{ $filter==='SUBMITTED'?'true':'false' }}" class="{{ $filter==='SUBMITTED'?'active':'' }}" wire:click="setFilter('SUBMITTED')">Review Berkas <b>{{ $counts['SUBMITTED'] }}</b></button>
                <button type="button" role="tab" aria-selected="{{ $filter==='REVIEWING'?'true':'false' }}" class="{{ $filter==='REVIEWING'?'active':'' }}" wire:click="setFilter('REVIEWING')">Screening &amp; Wawancara <b>{{ $counts['REVIEWING'] }}</b></button>
                <button type="button" role="tab" aria-selected="{{ $filter==='ACCEPTED'?'true':'false' }}" class="{{ $filter==='ACCEPTED'?'active':'' }}" wire:click="setFilter('ACCEPTED')">Siap SPK / Diterima <b>{{ $counts['ACCEPTED'] }}</b></button>
                <button type="button" role="tab" aria-selected="{{ $filter==='REJECTED'?'true':'false' }}" class="{{ $filter==='REJECTED'?'active':'' }}" wire:click="setFilter('REJECTED')">Tidak Lolos <b>{{ $counts['REJECTED'] }}</b></button>
            </div>
        </section>

        @if($notice !== '')<div class="ar-alert" role="status">{{ $notice }}</div>@endif

        @if($featuredApplicant)
            <article class="ar-featured" wire:key="featured-applicant-{{ $featuredApplicant->id_application }}">
                <div class="ar-featured-head">
                    <a class="ar-avatar ar-avatar-profile-link" href="{{ route('freelancer.public', ['student' => $featuredApplicant->id_student]) }}" aria-label="Lihat profil {{ $featuredApplicant->display_name }}">
                        @if($featuredApplicant->photo_url)<img src="{{ $featuredApplicant->photo_url }}" alt="Foto {{ $featuredApplicant->display_name }}">@else{{ collect(explode(' ',trim($featuredApplicant->display_name)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') }}@endif
                    </a>
                    <div class="ar-featured-identity">
                        <div class="ar-featured-name"><h2><a href="{{ route('freelancer.public', ['student' => $featuredApplicant->id_student]) }}" style="color:inherit;text-decoration:none">{{ $featuredApplicant->display_name }}</a></h2><span class="ar-featured-tag">Kandidat Unggulan #1</span></div>
                        <p>{{ $featuredApplicant->education_caption ?: 'Mahasiswa Polinela' }}</p>
                        <span class="ar-npm">● NPM: {{ $featuredApplicant->student_number ?: 'Belum tersedia' }}</span>
                        <div class="ar-featured-facts">
                            @if($featuredApplicant->gpa !== '')<span class="ar-fact-chip">✦ IPK: {{ number_format((float)$featuredApplicant->gpa,2) }} / 4.00</span>@endif
                            @if($featuredApplicant->portfolio_score !== null)<span class="ar-fact-chip">Skor: {{ number_format((float)$featuredApplicant->portfolio_score,0) }}/100</span>@endif
                            <span class="ar-status {{ $featuredApplicant->status_class }}">{{ $featuredApplicant->status_label }}</span>
                        </div>
                    </div>
                </div>

                <section class="ar-match-panel">
                    <div class="ar-match-heading"><small>Kecocokan Stack Teknologi (Lowongan: {{ $job->title }})</small>
                        @if($featuredApplicant->match_percent !== null)<strong>{{ count($featuredApplicant->matched_skills) }} dari {{ count($jobSkills) }} Keahlian Terpenuhi<br>({{ $featuredApplicant->match_percent }}%)</strong>@else<strong>Data keahlian belum lengkap</strong>@endif
                    </div>
                    <div class="ar-skill-list">
                        @forelse($featuredApplicant->skills as $skill)
                            @php $isMatched = in_array($skill,$featuredApplicant->matched_skills,true); @endphp
                            <span class="ar-skill {{ $isMatched?'matched':'other' }}">{{ $skill }}</span>
                        @empty
                            <span class="ar-skill other">Keahlian belum ditambahkan pada profil</span>
                        @endforelse
                    </div>
                </section>

                <section class="ar-doc-section">
                    <h3 class="ar-doc-section-title">Dokumen Portofolio &amp; Legalitas BAAK</h3>
                    <div class="ar-docs">
                        @if($featuredApplicant->cv_available)
                            <a class="ar-doc-card" href="{{ route('company.applicants.document',['application'=>$featuredApplicant->id_application,'type'=>'cv']) }}" target="_blank" rel="noopener"><span class="ar-doc-icon">▣</span><span class="ar-doc-copy"><strong>{{ $featuredApplicant->cv_document->file_name ?? ('CV_'.$featuredApplicant->display_name) }}</strong><small>{{ $featuredApplicant->cv_document->verification_status ?? 'CV Mahasiswa' }}</small></span><span class="ar-doc-ext">↗</span></a>
                        @else
                            <span class="ar-doc-card disabled"><span class="ar-doc-icon">▣</span><span class="ar-doc-copy"><strong>CV belum tersedia</strong><small>Mahasiswa belum mengunggah CV</small></span></span>
                        @endif
                        @if($featuredApplicant->transcript_available)
                            <a class="ar-doc-card" href="{{ route('company.applicants.document',['application'=>$featuredApplicant->id_application,'type'=>'document','document'=>$featuredApplicant->transcript_document->id_student_document]) }}" target="_blank" rel="noopener"><span class="ar-doc-icon transcript">▤</span><span class="ar-doc-copy"><strong>{{ $featuredApplicant->transcript_document->file_name ?: 'Transkrip Resmi' }}</strong><small>{{ $featuredApplicant->transcript_document->verification_status ?: 'Dokumen Akademik' }}</small></span><span class="ar-doc-ext">↗</span></a>
                        @else
                            <span class="ar-doc-card disabled"><span class="ar-doc-icon transcript">▤</span><span class="ar-doc-copy"><strong>Transkrip belum tersedia</strong><small>Belum ada dokumen transkrip</small></span></span>
                        @endif
                        @if($featuredApplicant->primary_portfolio)
                            <a class="ar-doc-card" href="{{ route('student.portfolio.public',$featuredApplicant->primary_portfolio->id_portfolio) }}" target="_blank" rel="noopener"><span class="ar-doc-icon portfolio">◉</span><span class="ar-doc-copy"><strong>{{ $featuredApplicant->primary_portfolio->title }}</strong><small>Portofolio Publik Mahasiswa</small></span><span class="ar-doc-ext">↗</span></a>
                        @elseif($featuredApplicant->legacy_portfolio_url)
                            <a class="ar-doc-card" href="{{ $featuredApplicant->legacy_portfolio_url }}" target="_blank" rel="noopener"><span class="ar-doc-icon portfolio">◉</span><span class="ar-doc-copy"><strong>Portofolio Kandidat</strong><small>Tautan dari formulir lamaran</small></span><span class="ar-doc-ext">↗</span></a>
                        @else
                            <span class="ar-doc-card disabled"><span class="ar-doc-icon portfolio">◉</span><span class="ar-doc-copy"><strong>Portofolio belum tersedia</strong><small>Belum ada portofolio dibagikan</small></span></span>
                        @endif
                    </div>
                </section>

                <div class="ar-featured-actions">
                    @if(in_array($featuredApplicant->status,['SUBMITTED','REVIEWING']))
                        <button type="button" class="ar-action accept" wire:click="decideApplicant({{ $featuredApplicant->id_application }},'ACCEPTED')" wire:confirm="Setujui penerimaan {{ $featuredApplicant->display_name }}? Status lamaran dan notifikasi mahasiswa akan diperbarui.">✓ Setujui Penerimaan</button>
                        <button type="button" class="ar-action reject" wire:click="decideApplicant({{ $featuredApplicant->id_application }},'REJECTED')" wire:confirm="Tandai lamaran {{ $featuredApplicant->display_name }} tidak lolos?">Tolak</button>
                    @else
                        <span class="ar-status {{ $featuredApplicant->status_class }}">{{ $featuredApplicant->status_label }}</span>
                    @endif
                    <a class="ar-action chat" href="{{ route('company.module',['section'=>'pesan']) }}" wire:navigate>▤ Chat</a>
                    <a class="ar-action review" href="{{ route('company.applicants.show',['job'=>$job->id_job,'application'=>$featuredApplicant->id_application]) }}" wire:navigate>Lihat Biodata Lengkap</a>
                </div>
            </article>
        @else
            <div class="ar-empty"><strong>Tidak ada kandidat pada filter ini.</strong>Lamaran yang sesuai pencarian atau tahap seleksi akan muncul di sini.</div>
        @endif

        <div class="ar-queue-head">
            <h2>Kandidat Lainnya Dalam Antrean <span class="ar-queue-count">{{ number_format($applicants->total(),0,',','.') }} Pelamar</span></h2>
            <small>Menampilkan {{ $applicants->count() }} dari {{ number_format($applicants->total(),0,',','.') }}</small>
        </div>

        <section class="ar-queue-list">
            @forelse($applicants as $applicant)
                <article class="ar-queue-card" wire:key="applicant-{{ $applicant->id_application }}">
                    <a class="ar-avatar ar-queue-avatar ar-avatar-profile-link" href="{{ route('freelancer.public', ['student' => $applicant->id_student]) }}" aria-label="Lihat profil {{ $applicant->display_name }}">@if($applicant->photo_url)<img src="{{ $applicant->photo_url }}" alt="Foto {{ $applicant->display_name }}">@else{{ collect(explode(' ',trim($applicant->display_name)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') }}@endif</a>
                    <div class="ar-queue-body">
                        <div class="ar-queue-name-line"><h3><a href="{{ route('freelancer.public', ['student' => $applicant->id_student]) }}" style="color:inherit;text-decoration:none">{{ $applicant->display_name }}</a></h3><span class="ar-status {{ $applicant->status_class }}">{{ $applicant->status_label }}</span></div>
                        <p>{{ $applicant->major ?: 'Program studi belum dilengkapi' }}@if($applicant->gpa !== '') · IPK {{ number_format((float)$applicant->gpa,2) }}@endif</p>
                        <div class="ar-queue-meta">
                            @if($applicant->portfolio_score !== null)<span><b>Skor {{ number_format((float)$applicant->portfolio_score,0) }}/100</b></span>@endif
                            @if($applicant->student_number)<span>NPM {{ $applicant->student_number }}</span>@endif
                            @if($applicant->match_percent !== null)<span><b>{{ $applicant->match_percent }}% Kecocokan</b></span>@endif
                        </div>
                        @if($applicant->skills !== [])<div class="ar-queue-skills">@foreach(array_slice($applicant->skills,0,4) as $skill)<span>{{ $skill }}</span>@endforeach</div>@endif
                        <p class="ar-received">• Berkas diterima {{ $applicant->applied_at ? \Carbon\Carbon::parse($applicant->applied_at)->translatedFormat('d M Y') : '—' }}</p>
                    </div>
                    <div class="ar-queue-actions">
                        <a class="ar-action review" href="{{ route('company.applicants.show',['job'=>$job->id_job,'application'=>$applicant->id_application]) }}" wire:navigate>Tinjau Berkas</a>
                        @if(in_array($applicant->status,['SUBMITTED','REVIEWING']))
                            <button type="button" class="ar-action accept" wire:click="decideApplicant({{ $applicant->id_application }},'ACCEPTED')" wire:confirm="Setujui penerimaan {{ $applicant->display_name }}?">Setujui Penerimaan</button>
                        @endif
                    </div>
                </article>
            @empty
                @if($featuredApplicant)
                    <div class="ar-empty">Tidak ada kandidat lain dalam antrean untuk filter ini.</div>
                @elseif($counts['all'] === 0)
                    <div class="ar-empty"><strong>Belum ada pelamar untuk lowongan ini.</strong>Lamaran mahasiswa yang masuk akan muncul otomatis dari database POLAR.</div>
                @endif
            @endforelse
        </section>

        @if($applicants->total() > 0)
            <div class="ar-pagination-row"><span>Menampilkan {{ $applicants->firstItem() }}–{{ $applicants->lastItem() }} dari {{ $applicants->total() }} kandidat lainnya</span><div>{{ $applicants->links() }}</div></div>
        @endif
    @endif
</div>

<style>
    body.company-applicant-page .company-sidebar{width:226px;padding:17px 13px 14px}
    body.company-applicant-page .company-workspace{margin-left:226px}
    body.company-applicant-page .company-brand{gap:8px;padding:0 5px 22px}
    body.company-applicant-page .company-brand-mark{width:36px;height:36px;border-radius:7px;font-size:18px}
    body.company-applicant-page .company-brand-copy strong{font-size:15px;letter-spacing:-.25px}
    body.company-applicant-page .company-brand-copy em,body.company-applicant-page .company-brand-copy small{display:none}
    body.company-applicant-page .company-nav-link{height:39px;font-size:11px}
    body.company-applicant-page .company-sidebar-profile{padding:10px 9px}
    body.company-applicant-page .company-verification{display:none}
    body.company-applicant-page .company-topbar{height:54px;padding:0 18px}
    body.company-applicant-page .company-top-user-info{display:none}
    body.company-applicant-page .company-search{height:36px;width:min(470px,68%)}
    body.company-applicant-page .company-content{padding:17px 18px 38px}
    @media(max-width:850px){body.company-applicant-page .company-sidebar{width:75px;padding:16px 9px}body.company-applicant-page .company-workspace{margin-left:75px}body.company-applicant-page .company-brand{justify-content:center;padding:0 4px 23px}body.company-applicant-page .company-brand-copy{display:none}body.company-applicant-page .company-nav-link{height:43px}body.company-applicant-page .company-content{padding:16px 13px 30px}}
    @media(max-width:600px){body.company-applicant-page .company-sidebar{width:57px;padding:12px 6px}body.company-applicant-page .company-workspace{margin-left:57px}body.company-applicant-page .company-topbar{height:52px;padding:0 9px}body.company-applicant-page .company-content{padding:13px 9px 24px}}
</style>
