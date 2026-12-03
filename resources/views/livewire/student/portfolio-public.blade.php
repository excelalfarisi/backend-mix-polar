<div class="polar-public-portfolio">
    <style>
        .pp-wrap{max-width:1240px;margin:0 auto;padding:4px 2px 34px;color:#102b45}
        .pp-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 16px}
        .pp-back{display:inline-flex;align-items:center;gap:8px;padding:9px 13px;border-radius:9px;background:#fff;border:1px solid #e4eaf3;color:#102b45;text-decoration:none;font-weight:700;font-size:12px}
        .pp-public-label{display:inline-flex;align-items:center;gap:7px;background:#d6fbf4;color:#00776e;border-radius:99px;padding:8px 12px;font-size:11px;font-weight:800}
        .pp-actions{display:flex;gap:8px;align-items:center}
        .pp-action{border:0;border-radius:9px;padding:10px 13px;background:#edf3ff;color:#102b45;font-size:11px;font-weight:750;text-decoration:none;cursor:pointer}
        .pp-id{font-size:10px;letter-spacing:.8px;font-weight:800;color:#64748b;margin:4px 0 10px}
        .pp-hero{background:linear-gradient(120deg,#0c263d,#153d59);color:#fff;padding:28px 30px;border-radius:16px;box-shadow:0 9px 24px rgba(16,43,69,.12);margin-bottom:20px}
        .pp-badges{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:13px}
        .pp-badge{padding:6px 10px;border-radius:99px;font-size:10px;font-weight:800;background:#8df0df;color:#075d58}
        .pp-badge-muted{background:rgba(255,255,255,.14);color:#dce8f7}
        .pp-hero h1{font-size:clamp(24px,3vw,36px);line-height:1.15;letter-spacing:-.8px;margin:0 0 9px;color:#fff}
        .pp-hero p{max-width:820px;color:#d5e2ef;font-size:13px;line-height:1.7;margin:0}
        .pp-hero-meta{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px;padding-top:16px;border-top:1px solid rgba(255,255,255,.16)}
        .pp-meta-box{min-width:170px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.08);padding:10px 13px;border-radius:10px}
        .pp-meta-box small{display:block;font-size:9px;color:#b9cce0;margin-bottom:4px}
        .pp-meta-box strong{font-size:12px;color:#fff}
        .pp-grid{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(260px,.9fr);gap:18px;align-items:start}
        .pp-main,.pp-side{display:grid;gap:16px;min-width:0}
        .pp-card{background:#fff;border:1px solid #e9eef6;border-radius:15px;padding:20px;box-shadow:0 4px 15px rgba(15,35,65,.035)}
        .pp-cover{position:relative;border-radius:12px;overflow:hidden;background:#eaf0fb;min-height:220px}
        .pp-cover img{display:block;width:100%;max-height:500px;min-height:220px;object-fit:cover}
        .pp-cover-fallback{min-height:270px;display:grid;place-content:center;text-align:center;padding:24px;background:linear-gradient(135deg,#102b45,#1f5574 55%,#0d9488);color:#fff;font-weight:800;font-size:22px}
        .pp-cover-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
        .pp-section-title{font-size:17px;font-weight:800;margin:0 0 13px;color:#102b45;display:flex;align-items:center;gap:9px}
        .pp-section-title:before{content:"";display:inline-block;width:8px;height:21px;border-radius:9px;background:#087f76}
        .pp-stat-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
        .pp-stat{background:#f1f5ff;border-radius:12px;padding:15px}
        .pp-stat small{display:block;color:#66758a;font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.4px}
        .pp-stat strong{display:block;font-size:23px;margin:8px 0 4px;color:#102b45}
        .pp-stat span{display:block;color:#65748a;font-size:10px;line-height:1.5}
        .pp-prose{color:#42536a;font-size:12px;line-height:1.85;white-space:pre-line}
        .pp-role-panel{background:#eef3ff;border-radius:12px;padding:16px;margin-top:14px}
        .pp-role-panel h3{margin:0 0 10px;font-size:13px}
        .pp-chip-list{display:flex;gap:8px;flex-wrap:wrap}
        .pp-chip{display:inline-flex;background:#edf3ff;color:#23415f;padding:7px 10px;border-radius:8px;font-size:10px;font-weight:700}
        .pp-gallery{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .pp-gallery a{display:block;border-radius:10px;overflow:hidden;background:#eef3ff}
        .pp-gallery img{display:block;width:100%;height:180px;object-fit:cover}
        .pp-link-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
        .pp-link{display:block;padding:13px;border:1px solid #e7edf6;border-radius:11px;text-decoration:none;color:#102b45;min-width:0}
        .pp-link strong{display:block;font-size:11px;margin-bottom:5px}
        .pp-link small{display:block;color:#718096;font-size:9px;overflow-wrap:anywhere}
        .pp-owner{display:flex;align-items:center;gap:12px;margin:8px 0 16px}
        .pp-avatar{width:54px;height:54px;display:grid;place-items:center;background:#102b45;color:#fff;border-radius:14px;font-weight:850;font-size:18px;flex-shrink:0}
        .pp-owner strong{display:block;font-size:14px}
        .pp-owner small{display:block;color:#64748b;font-size:10px;margin-top:4px}
        .pp-owner-meta{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:14px 0}
        .pp-owner-meta div{background:#eef3ff;border-radius:9px;padding:10px}
        .pp-owner-meta small{display:block;color:#69788d;font-size:9px}
        .pp-owner-meta strong{display:block;color:#102b45;font-size:12px;margin-top:4px}
        .pp-side-stat{display:flex;justify-content:space-between;gap:12px;padding:10px 11px;background:#f1f5ff;border-radius:9px;margin-top:8px;font-size:11px}
        .pp-side-stat strong{color:#007d71}
        .pp-note{background:#e8fbf7;color:#08766d;padding:13px;border-radius:10px;font-size:10px;line-height:1.6}
        @media(max-width:980px){.pp-grid{grid-template-columns:1fr}.pp-side{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:650px){.pp-hero{padding:22px}.pp-stat-grid{grid-template-columns:1fr}.pp-side{grid-template-columns:1fr}.pp-gallery{grid-template-columns:1fr}.pp-link-grid{grid-template-columns:1fr}.pp-owner-meta{grid-template-columns:1fr 1fr}}
    </style>

    <div class="pp-wrap">
        <div class="pp-toolbar">
            <div style="display:flex;gap:9px;align-items:center;flex-wrap:wrap">
                <a class="pp-back" href="{{ route('student.account') }}">← Kembali ke Kelola Portofolio &amp; Profil</a>
                <span class="pp-public-label">✓ Tampilan Publik Resmi</span>
            </div>
            <div class="pp-actions">
                <a class="pp-action" href="{{ route('student.portfolio.collection', ['student' => $student['id_student']]) }}">Lihat Semua Portofolio ↗</a>
                @if($portfolioData['figma_url'])<a class="pp-action" href="{{ $portfolioData['figma_url'] }}" target="_blank" rel="noopener">Buka Figma ↗</a>@endif
                @if($portfolioData['demo_url'])<a class="pp-action" href="{{ $portfolioData['demo_url'] }}" target="_blank" rel="noopener">Live Demo ↗</a>@endif
            </div>
        </div>

        <div class="pp-id">#PRT-{{ str_pad((string) $portfolioData['id_portfolio'], 5, '0', STR_PAD_LEFT) }}</div>

        <section class="pp-hero">
            <div class="pp-badges"><span class="pp-badge">● PUBLIK</span><span class="pp-badge pp-badge-muted">Terbit / diperbarui {{ \Illuminate\Support\Carbon::parse($portfolioData['updated_at'] ?? $portfolioData['created_at'])->translatedFormat('F Y') }}</span></div>
            <h1>{{ $portfolioData['title'] }}</h1>
            <p>{{ $portfolioData['summary'] }}</p>
            <div class="pp-hero-meta">
                <div class="pp-meta-box"><small>Mitra Industri / Klien</small><strong>{{ $portfolioData['client_name'] ?: 'Proyek Mandiri Mahasiswa' }}</strong></div>
                <div class="pp-meta-box"><small>Jenis Proyek &amp; Periode</small><strong>{{ $portfolioData['execution_type'] }}{{ $portfolioData['period_label'] ? ' • '.$portfolioData['period_label'] : '' }}</strong></div>
            </div>
        </section>

        <div class="pp-grid">
            <main class="pp-main">
                <section class="pp-card">
                    <div class="pp-cover">
                        @if($coverAvailable)
                            <img src="{{ route('student.portfolio.thumbnail', ['portfolio' => $portfolioData['id_portfolio']]) }}" alt="Cover {{ $portfolioData['title'] }}">
                        @else
                            <div class="pp-cover-fallback">{{ $portfolioData['title'] }}<small style="display:block;font-size:11px;font-weight:500;margin-top:9px">Thumbnail proyek belum tersedia</small></div>
                        @endif
                    </div>
                    <div class="pp-cover-actions">
                        @if($portfolioData['figma_url'])<a class="pp-action" href="{{ $portfolioData['figma_url'] }}" target="_blank" rel="noopener">Buka Figma Prototype ↗</a>@endif
                        @if($portfolioData['demo_url'])<a class="pp-action" href="{{ $portfolioData['demo_url'] }}" target="_blank" rel="noopener">Live Demo ↗</a>@endif
                        @if($portfolioData['github_url'])<a class="pp-action" href="{{ $portfolioData['github_url'] }}" target="_blank" rel="noopener">Source Code ↗</a>@endif
                    </div>
                </section>

                <section class="pp-stat-grid">
                    <div class="pp-stat"><small>Karya Terbit Mahasiswa</small><strong>{{ $publishedCount }}</strong><span>Portofolio yang sudah dipublikasikan di POLAR</span></div>
                    <div class="pp-stat"><small>Skor Portofolio</small><strong>{{ $portfolioData['review_score'] !== null ? number_format((float) $portfolioData['review_score'], 1) : '—' }}</strong><span>{{ $portfolioData['review_score'] !== null ? 'Penilaian portofolio yang tercatat' : 'Belum ada penilaian yang tercatat' }}</span></div>
                    <div class="pp-stat"><small>Status Publikasi</small><strong style="font-size:16px">Terbit Publik</strong><span>Diterbitkan langsung oleh mahasiswa</span></div>
                </section>

                <section class="pp-card">
                    <h2 class="pp-section-title">Latar Belakang &amp; Rumusan Masalah</h2>
                    <div class="pp-prose">{{ $portfolioData['summary'] }}</div>
                    <div class="pp-role-panel">
                        <h3>◉ Peran &amp; Tanggung Jawab Utama Mahasiswa</h3>
                        <div class="pp-prose">{{ $portfolioData['responsibilities'] }}</div>
                    </div>
                    <div style="margin-top:18px">
                        <h3 style="font-size:12px;margin:0 0 10px">Teknologi &amp; Metodologi yang Digunakan</h3>
                        <div class="pp-chip-list">
                            @forelse($techStack as $technology)<span class="pp-chip">{{ $technology }}</span>@empty<span class="pp-chip">Teknologi belum dicantumkan</span>@endforelse
                        </div>
                    </div>
                </section>

                @if(count($gallery))
                    <section class="pp-card">
                        <h2 class="pp-section-title">Cuplikan Antarmuka &amp; Dokumentasi</h2>
                        <div class="pp-gallery">
                            @foreach($gallery as $media)
                                <a href="{{ route('student.portfolio.media', ['portfolio' => $portfolioData['id_portfolio'], 'media' => $media['id_media']]) }}" target="_blank" rel="noopener">
                                    <img src="{{ route('student.portfolio.media', ['portfolio' => $portfolioData['id_portfolio'], 'media' => $media['id_media']]) }}" alt="Cuplikan portofolio">
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="pp-card">
                    <h2 class="pp-section-title">Tautan Langsung &amp; Berkas Karya</h2>
                    <div class="pp-link-grid">
                        @if($portfolioData['figma_url'])<a class="pp-link" href="{{ $portfolioData['figma_url'] }}" target="_blank" rel="noopener"><strong>Interactive Figma</strong><small>Hi-Fi Flow &amp; Design Prototype ↗</small></a>@endif
                        @if($portfolioData['github_url'])<a class="pp-link" href="{{ $portfolioData['github_url'] }}" target="_blank" rel="noopener"><strong>Source Code GitHub</strong><small>Repository proyek ↗</small></a>@endif
                        @if($portfolioData['demo_url'])<a class="pp-link" href="{{ $portfolioData['demo_url'] }}" target="_blank" rel="noopener"><strong>Live Demo</strong><small>Website / aplikasi berjalan ↗</small></a>@endif
                        @if($portfolioData['report_path'] && \Illuminate\Support\Facades\Storage::disk('local')->exists($portfolioData['report_path']))<a class="pp-link" href="{{ route('student.portfolio.report', ['portfolio' => $portfolioData['id_portfolio']]) }}"><strong>Dokumen Laporan</strong><small>Unduh laporan karya ↧</small></a>@endif
                    </div>
                </section>
            </main>

            <aside class="pp-side">
                <section class="pp-card">
                    <div style="font-size:10px;font-weight:850;letter-spacing:.6px;color:#5b6b7f">IDENTITAS PEMILIK KARYA</div>
                    <div class="pp-owner">
                        <div class="pp-avatar">{{ collect(explode(' ', trim($student['name'])))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') ?: 'M' }}</div>
                        <div><strong>{{ $student['name'] }}</strong><small>NPM {{ $student['student_number'] }}</small><small>{{ $student['program'] ?: 'Mahasiswa Politeknik Negeri Lampung' }}</small></div>
                    </div>
                    <div class="pp-owner-meta">
                        <div><small>Semester</small><strong>{{ $student['semester'] ?: 'Belum tersedia' }}</strong></div>
                        <div><small>Indeks Prestasi</small><strong>{{ $student['ipk'] ?: 'Belum tersedia' }}</strong></div>
                    </div>
                    @if($student['bio'])<p class="pp-prose">{{ $student['bio'] }}</p>@endif
                    @if($student['advisor'])<div class="pp-side-stat"><span>Dosen Pembimbing</span><strong>{{ $student['advisor'] }}</strong></div>@endif
                </section>
                <section class="pp-card">
                    <h2 style="font-size:15px;margin:0 0 12px">Statistik Portofolio</h2>
                    <div class="pp-side-stat"><span>Total Karya Terbit</span><strong>{{ $publishedCount }} karya</strong></div>
                    @if($portfolioData['review_score'] !== null)<div class="pp-side-stat"><span>Skor Portofolio Karya</span><strong>{{ number_format((float) $portfolioData['review_score'], 1) }}/100</strong></div>@endif
                    <div class="pp-note" style="margin-top:13px">Karya ini diterbitkan langsung oleh mahasiswa dan dapat dilihat secara publik pada portal POLAR. Isi halaman bersumber dari data portofolio mahasiswa.</div>
                </section>
            </aside>
        </div>
    </div>
</div>
