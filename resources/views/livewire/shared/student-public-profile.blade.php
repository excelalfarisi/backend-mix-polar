<div class="spp-page">
    <style>
        .spp-page{--spp-navy:#102b45;--spp-teal:#07877d;--spp-muted:#68798d;--spp-line:#e4ebf3;display:grid;gap:18px;max-width:1160px;margin:0 auto;color:var(--spp-navy);min-width:0}
        .spp-page *{box-sizing:border-box;min-width:0}
        .spp-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
        .spp-back{color:#64758a;text-decoration:none;font-size:12px;font-weight:750}
        .spp-actions{display:flex;gap:8px;flex-wrap:wrap}
        .spp-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid #dbe5ef;border-radius:9px;background:#fff;color:#17334d;padding:10px 13px;text-decoration:none;font-size:11px;font-weight:800;cursor:pointer}
        .spp-btn-primary{background:var(--spp-navy);border-color:var(--spp-navy);color:#fff}
        .spp-btn-teal{background:#e0f7f2;border-color:#c7eee5;color:#08776e}
        .spp-btn-saved{background:#e2f7f2;border-color:#bce9dc;color:#08776e}
        .spp-notice{border:1px solid #bce9dc;background:#effbf7;color:#08776e;border-radius:10px;padding:11px 14px;font-size:12px}
        .spp-hero{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(250px,.8fr);gap:22px;padding:24px;background:linear-gradient(115deg,#fff 0%,#fff 58%,#e9faf6 100%);border:1px solid var(--spp-line);border-radius:18px;box-shadow:0 8px 24px rgba(16,43,69,.045)}
        .spp-identity{display:flex;align-items:flex-start;gap:17px}
        .spp-avatar{width:104px;height:104px;flex:0 0 104px;border-radius:18px;overflow:hidden;background:#dff4f0;color:#087a70;display:grid;place-items:center;font-size:28px;font-weight:900}
        .spp-avatar img{width:100%;height:100%;object-fit:cover;display:block}.spp-avatar [hidden]{display:none!important}
        .spp-avatar-fallback{display:grid;place-items:center;width:100%;height:100%}
        .spp-eyebrow{display:inline-flex;align-items:center;gap:6px;color:#07877d;font-size:10px;letter-spacing:.09em;font-weight:850;text-transform:uppercase}
        .spp-name{font-size:25px;line-height:1.2;margin:7px 0 7px;overflow-wrap:anywhere}
        .spp-subtitle{color:#53677e;font-size:12px;line-height:1.7;overflow-wrap:anywhere}
        .spp-bio{margin:13px 0 0;color:#596d82;font-size:12px;line-height:1.75;overflow-wrap:anywhere;white-space:pre-line}
        .spp-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;align-content:center}
        .spp-stat{padding:13px 14px;border:1px solid #deebe9;border-radius:12px;background:rgba(255,255,255,.83)}
        .spp-stat small{display:block;color:#687b8e;font-size:10px;line-height:1.4}
        .spp-stat strong{display:block;margin-top:5px;color:#102b45;font-size:21px;line-height:1.15;overflow-wrap:anywhere}
        .spp-card{background:#fff;border:1px solid var(--spp-line);border-radius:15px;padding:20px;box-shadow:0 6px 18px rgba(16,43,69,.035);min-width:0}
        .spp-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:15px}
        .spp-card h2{font-size:16px;line-height:1.35;margin:0}
        .spp-card-intro{color:var(--spp-muted);font-size:11px;line-height:1.6;margin:5px 0 0}
        .spp-personal-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
        .spp-detail{padding:12px;border:1px solid #edf1f6;border-radius:10px;background:#fbfcfe}
        .spp-detail small{display:block;color:#738296;font-size:10px;margin-bottom:5px}
        .spp-detail strong{display:block;font-size:12px;line-height:1.55;color:#1b344c;overflow-wrap:anywhere;word-break:break-word}
        .spp-detail-full{grid-column:1/-1}
        .spp-section-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(280px,.85fr);gap:18px;align-items:start}
        .spp-skill-list{display:flex;gap:8px;flex-wrap:wrap}
        .spp-chip{display:inline-flex;align-items:center;padding:7px 10px;border-radius:999px;background:#edf5fb;color:#31536f;font-size:10px;font-weight:700;max-width:100%;overflow-wrap:anywhere}
        .spp-cv-row{display:flex;align-items:center;gap:12px;padding:13px;border:1px solid #e8eef5;border-radius:11px;background:#fbfcfe}
        .spp-file-icon{width:42px;height:46px;flex:none;display:grid;place-items:center;border-radius:9px;background:#fff0ef;color:#c54c45;font-size:10px;font-weight:900;border:1px solid #f4d6d3}
        .spp-cv-copy{flex:1;min-width:0}
        .spp-cv-copy strong{display:block;font-size:12px;overflow-wrap:anywhere}
        .spp-cv-copy small{display:block;color:#77869a;font-size:10px;margin-top:4px;line-height:1.5}
        .spp-cv-link{flex:none;background:var(--spp-navy);color:#fff;text-decoration:none;padding:9px 12px;border-radius:8px;font-size:10px;font-weight:800}
        .spp-project-list{display:grid;gap:9px}
        .spp-project{display:flex;align-items:flex-start;gap:12px;padding:13px;border:1px solid #e9eef4;border-radius:11px;background:#fff}
        .spp-project-mark{width:36px;height:36px;flex:none;border-radius:10px;background:#eaf4ff;color:#31628c;display:grid;place-items:center;font-size:15px;font-weight:900}
        .spp-project-copy{flex:1;min-width:0}
        .spp-project-copy strong{display:block;font-size:12px;line-height:1.5;overflow-wrap:anywhere}
        .spp-project-copy small{display:block;color:#758398;font-size:10px;line-height:1.6;margin-top:4px;overflow-wrap:anywhere}
        .spp-project-tag{display:inline-flex;margin-top:7px;padding:4px 7px;border-radius:5px;background:#edf8f5;color:#08786f;font-size:9px;font-weight:750}
        .spp-portfolio-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
        .spp-portfolio{border:1px solid #e7edf4;border-radius:12px;overflow:hidden;background:#fff;min-width:0}
        .spp-portfolio-cover{height:168px;background:#edf3f8;overflow:hidden;display:grid;place-items:center;color:#6e8094;font-size:11px}
        .spp-portfolio-cover img{width:100%;height:100%;object-fit:cover;display:block}
        .spp-portfolio-body{padding:14px}
        .spp-portfolio-kicker{font-size:9px;color:#07877d;font-weight:850;letter-spacing:.06em;text-transform:uppercase;overflow-wrap:anywhere}
        .spp-portfolio h3{font-size:13px;line-height:1.45;margin:6px 0;overflow-wrap:anywhere}
        .spp-portfolio p{font-size:11px;line-height:1.65;color:#64758a;margin:7px 0;overflow-wrap:anywhere;word-break:break-word;white-space:normal}
        .spp-portfolio-links{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
        .spp-portfolio-links a{font-size:10px;color:#08786f;font-weight:800;text-decoration:none}
        .spp-review-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .spp-review{padding:14px;border:1px solid #e8eef4;border-radius:11px;background:#fff;min-width:0}
        .spp-review-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
        .spp-review-top strong{font-size:11px;line-height:1.5;overflow-wrap:anywhere}
        .spp-stars{color:#d69a26;white-space:nowrap;font-size:12px;letter-spacing:1px}
        .spp-review small{display:block;color:#7b899b;font-size:10px;line-height:1.5;margin-top:5px}
        .spp-review p{font-size:11px;line-height:1.7;color:#53677e;margin:10px 0 0;overflow-wrap:anywhere;white-space:pre-line}
        .spp-empty{padding:20px;border:1px dashed #d5deea;border-radius:11px;background:#fbfcfe;color:#7b899a;font-size:11px;line-height:1.6;text-align:center}
        @media(max-width:900px){.spp-hero{grid-template-columns:1fr}.spp-stats{grid-template-columns:repeat(4,minmax(0,1fr))}.spp-section-grid{grid-template-columns:1fr}}
        @media(max-width:640px){.spp-hero{padding:17px}.spp-identity{align-items:center;gap:12px}.spp-avatar{width:76px;height:76px;flex-basis:76px;border-radius:14px;font-size:22px}.spp-name{font-size:19px}.spp-subtitle{font-size:11px}.spp-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.spp-card{padding:15px}.spp-personal-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.spp-portfolio-grid,.spp-review-list{grid-template-columns:1fr}.spp-toolbar{align-items:flex-start}.spp-actions{width:100%}.spp-actions .spp-btn{flex:1}.spp-cv-row{align-items:flex-start;flex-wrap:wrap}.spp-cv-link{margin-left:54px}}
        @media(max-width:390px){.spp-personal-grid{grid-template-columns:1fr}.spp-detail-full{grid-column:auto}.spp-identity{align-items:flex-start;flex-direction:column}}
    </style>

    @if($showCompanyActions)
        <div class="spp-toolbar">
            <a class="spp-back" href="{{ route('company.module', ['section' => 'talenta']) }}" wire:navigate>← Kembali ke Pencarian Talenta</a>
            <div class="spp-actions">
                <button type="button" class="spp-btn {{ $isSaved ? 'spp-btn-saved' : '' }}" wire:click="toggleSaved">{{ $isSaved ? '✓ Kandidat Tersimpan' : 'Simpan Kandidat' }}</button>
                <button type="button" class="spp-btn spp-btn-teal" wire:click="startChat">Kirim Pesan</button>
                <a class="spp-btn spp-btn-primary" href="{{ route('company.talents.offer', ['student' => $student['id']]) }}" wire:navigate>Kirim Tawaran Kerja</a>
            </div>
        </div>
        @if($notice !== '')<div class="spp-notice" role="status">{{ $notice }}</div>@endif
    @endif

    @php
        $studentNameParts = collect(preg_split('/\s+/', trim($student['name'])) ?: [])->filter()->take(2);
        $studentInitials = $studentNameParts->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'M';
        $semesterText = trim((string) ($student['semester'] ?? ''));
        $semesterText = $semesterText !== '' && !str_starts_with(mb_strtolower($semesterText), 'semester') ? 'Semester '.$semesterText : $semesterText;
        $ratingValue = (float) ($stats['rating'] ?? 0);
        $cvStatusLabel = match (strtoupper((string) ($student['cv_status'] ?? ''))) {
            'VERIFIED', 'APPROVED' => 'Terverifikasi',
            'REJECTED' => 'Perlu diperbarui',
            'PENDING' => 'Menunggu peninjauan',
            'DEMO' => 'Dokumen demo',
            default => 'Berkas tersedia pada akun',
        };
        $cvExtension = strtoupper(pathinfo((string) ($student['cv_name'] ?? ''), PATHINFO_EXTENSION) ?: 'PDF');
    @endphp

    <section class="spp-hero">
        <div>
            <div class="spp-identity">
                <div class="spp-avatar" aria-label="Foto {{ $student['name'] }}">
                    @if(!empty($student['photo_url']))
                        <img src="{{ $student['photo_url'] }}" alt="Foto {{ $student['name'] }}" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                        <span class="spp-avatar-fallback" hidden>{{ $studentInitials }}</span>
                    @else
                        {{ $studentInitials }}
                    @endif
                </div>
                <div>
                    <span class="spp-eyebrow">Profil Mahasiswa POLAR</span>
                    <h1 class="spp-name">{{ $student['name'] }}</h1>
                    <div class="spp-subtitle">
                        {{ $student['program'] ?: 'Program studi belum diisi' }}
                        @if($semesterText !== '') · {{ $semesterText }} @endif
                        @if($student['domicile'] !== '') · {{ $student['domicile'] }} @endif
                    </div>
                    @if($student['bio'] !== '')
                        <p class="spp-bio">{{ \Illuminate\Support\Str::limit($student['bio'], 500) }}</p>
                    @else
                        <p class="spp-bio">Mahasiswa belum menambahkan ringkasan profil.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="spp-stats" aria-label="Ringkasan profil mahasiswa">
            <article class="spp-stat"><small>Proyek selesai</small><strong>{{ number_format((int) $stats['completed_projects']) }}</strong></article>
            <article class="spp-stat"><small>Portofolio publik</small><strong>{{ number_format((int) $stats['portfolio_count']) }}</strong></article>
            <article class="spp-stat"><small>Rating rata-rata</small><strong>{{ $ratingValue > 0 ? number_format($ratingValue, 1).' / 5' : '—' }}</strong></article>
            <article class="spp-stat"><small>Jumlah ulasan</small><strong>{{ number_format((int) $stats['review_count']) }}</strong></article>
        </div>
    </section>

    <section class="spp-card">
        <div class="spp-card-head">
            <div><h2>Keterangan Pribadi</h2><p class="spp-card-intro">Informasi yang tersimpan pada akun mahasiswa POLAR.</p></div>
        </div>
        <div class="spp-personal-grid">
            <div class="spp-detail"><small>Nama lengkap</small><strong>{{ $student['name'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>NPM</small><strong>{{ $student['npm'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>Program studi</small><strong>{{ $student['program'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>Institusi</small><strong>{{ $student['institution'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>Semester</small><strong>{{ $semesterText ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>Status akademik</small><strong>{{ $student['academic_status'] ?: 'Belum tersedia' }}</strong></div>
            <div class="spp-detail"><small>IPK</small><strong>{{ $student['ipk'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>Domisili</small><strong>{{ $student['domicile'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>Dosen PA</small><strong>{{ $student['advisor'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>Email akun</small><strong>{{ $student['email'] ?: 'Belum tersedia' }}</strong></div>
            <div class="spp-detail"><small>Nomor telepon</small><strong>{{ $student['phone'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail"><small>WhatsApp</small><strong>{{ $student['whatsapp'] ?: 'Belum diisi' }}</strong></div>
            <div class="spp-detail spp-detail-full"><small>Email untuk keperluan industri</small><strong>{{ $student['industry_email'] ?: 'Belum diisi' }}</strong></div>
        </div>
    </section>

    <div class="spp-section-grid">
        <section class="spp-card">
            <div class="spp-card-head"><div><h2>Proyek yang Telah Dikerjakan</h2><p class="spp-card-intro">Riwayat pekerjaan yang berstatus selesai di POLAR.</p></div></div>
            @if(count($projects))
                <div class="spp-project-list">
                    @foreach($projects as $project)
                        <article class="spp-project" wire:key="spp-project-{{ $project['key'] }}">
                            <span class="spp-project-mark">✓</span>
                            <div class="spp-project-copy">
                                <strong>{{ \Illuminate\Support\Str::limit($project['title'], 120) }}</strong>
                                <small>{{ $project['partner'] }} · {{ $project['code'] }}</small>
                                <small>{{ $project['date'] ? \Carbon\Carbon::parse($project['date'])->translatedFormat('d M Y') : 'Tanggal selesai tidak tersedia' }}</small>
                                <span class="spp-project-tag">{{ $project['channel'] ?: 'Proyek selesai' }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="spp-empty">Belum ada proyek selesai yang tercatat pada akun mahasiswa ini.</div>
            @endif
        </section>

        <div style="display:grid;gap:18px;align-content:start">
            <section class="spp-card">
                <div class="spp-card-head"><div><h2>Keahlian</h2><p class="spp-card-intro">Keahlian dari data akun dan teknologi pada portofolio yang dipublikasikan.</p></div></div>
                @if(count($skills))
                    <div class="spp-skill-list">@foreach($skills as $skill)<span class="spp-chip" wire:key="spp-skill-{{ md5($skill) }}">{{ $skill }}</span>@endforeach</div>
                @else
                    <div class="spp-empty">Belum ada keahlian yang ditambahkan.</div>
                @endif
            </section>

            <section class="spp-card">
                <div class="spp-card-head"><div><h2>Curriculum Vitae (CV)</h2><p class="spp-card-intro">Berkas CV yang diunggah pada akun mahasiswa.</p></div></div>
                @if(!empty($student['cv_url']))
                    <div class="spp-cv-row">
                        <span class="spp-file-icon">{{ $cvExtension }}</span>
                        <div class="spp-cv-copy"><strong>{{ $student['cv_name'] ?: 'CV Mahasiswa' }}</strong><small>Status berkas: {{ $cvStatusLabel }}</small></div>
                        <a class="spp-cv-link" href="{{ $student['cv_url'] }}" target="_blank" rel="noopener noreferrer">Lihat CV ↗</a>
                    </div>
                @else
                    <div class="spp-empty">Mahasiswa belum mengunggah CV.</div>
                @endif
            </section>
        </div>
    </div>

    <section class="spp-card">
        <div class="spp-card-head"><div><h2>Portofolio</h2><p class="spp-card-intro">Karya yang sudah dipublikasikan dari akun mahasiswa.</p></div><span class="spp-chip">{{ count($portfolios) }} karya</span></div>
        @if(count($portfolios))
            <div class="spp-portfolio-grid">
                @foreach($portfolios as $portfolio)
                    <article class="spp-portfolio" wire:key="spp-portfolio-{{ $portfolio['id'] }}">
                        <div class="spp-portfolio-cover">
                            @if($portfolio['thumbnail_url'])<img src="{{ $portfolio['thumbnail_url'] }}" alt="Sampul {{ $portfolio['title'] }}" loading="lazy">@else<span>Gambar portofolio belum tersedia</span>@endif
                        </div>
                        <div class="spp-portfolio-body">
                            <span class="spp-portfolio-kicker">{{ $portfolio['category'] ?: 'Portofolio' }} · {{ $portfolio['execution_type'] ?: 'Karya mahasiswa' }}</span>
                            <h3>{{ \Illuminate\Support\Str::limit($portfolio['title'], 100) }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit(trim($portfolio['summary']), 260) }}</p>
                            @if(trim($portfolio['responsibilities']) !== '')<p><strong>Peran:</strong> {{ \Illuminate\Support\Str::limit(trim($portfolio['responsibilities']), 180) }}</p>@endif
                            @if($portfolio['client_name'] || $portfolio['period_label'])<p>{{ $portfolio['client_name'] ?: 'Mitra tidak dicantumkan' }} @if($portfolio['period_label']) · {{ $portfolio['period_label'] }} @endif</p>@endif
                            @if(count($portfolio['technologies']))<div class="spp-skill-list">@foreach($portfolio['technologies'] as $technology)<span class="spp-chip">{{ $technology }}</span>@endforeach</div>@endif
                            <div class="spp-portfolio-links">
                                @if($portfolio['figma_url'])<a href="{{ $portfolio['figma_url'] }}" target="_blank" rel="noopener noreferrer">Figma ↗</a>@endif
                                @if($portfolio['github_url'])<a href="{{ $portfolio['github_url'] }}" target="_blank" rel="noopener noreferrer">GitHub ↗</a>@endif
                                @if($portfolio['demo_url'])<a href="{{ $portfolio['demo_url'] }}" target="_blank" rel="noopener noreferrer">Demo ↗</a>@endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="spp-empty">Belum ada portofolio yang dipublikasikan.</div>
        @endif
    </section>

    <section class="spp-card">
        <div class="spp-card-head"><div><h2>Rating &amp; Ulasan</h2><p class="spp-card-intro">Ulasan yang ditampilkan berasal dari transaksi POLAR yang dapat dilihat publik.</p></div><span class="spp-chip">{{ (int) $stats['review_count'] }} ulasan</span></div>
        @if(count($reviews))
            <div class="spp-review-list">
                @foreach($reviews as $review)
                    <article class="spp-review" wire:key="spp-review-{{ $loop->index }}-{{ md5((string) ($review['date'] ?? '')) }}">
                        @php($reviewStars = max(0, min(5, (int) $review['rating'])))
                        <div class="spp-review-top"><strong>{{ $review['reviewer'] }}</strong><span class="spp-stars" aria-label="Rating {{ $reviewStars }} dari 5">{{ str_repeat('★', $reviewStars) }}{{ str_repeat('☆', 5 - $reviewStars) }}</span></div>
                        <small>{{ $review['title'] }} @if($review['date']) · {{ \Carbon\Carbon::parse($review['date'])->translatedFormat('d M Y') }} @endif</small>
                        <p>{{ $review['comment'] !== '' ? \Illuminate\Support\Str::limit($review['comment'], 500) : 'Tidak ada komentar tertulis.' }}</p>
                    </article>
                @endforeach
            </div>
        @else
            <div class="spp-empty">Belum ada rating dan ulasan yang tercatat.</div>
        @endif
    </section>
</div>
