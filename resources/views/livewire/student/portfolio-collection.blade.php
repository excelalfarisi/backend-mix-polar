<div class="polar-portfolio-collection">
    <style>
        .pc-wrap{max-width:1240px;margin:0 auto;padding:2px 2px 36px;color:#102b45}
        .pc-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
        .pc-back{display:inline-flex;padding:9px 12px;border-radius:9px;background:#fff;border:1px solid #e5ebf5;color:#102b45;text-decoration:none;font-size:11px;font-weight:800}
        .pc-hero{position:relative;overflow:hidden;border-radius:18px;padding:28px;background:linear-gradient(118deg,#102b45,#1b4966 58%,#087f7c);color:#fff;margin-bottom:20px}
        .pc-hero:after{content:"";position:absolute;width:380px;height:380px;border:1px solid rgba(255,255,255,.16);border-radius:50%;right:-100px;top:-200px;box-shadow:0 0 0 50px rgba(255,255,255,.035),0 0 0 100px rgba(255,255,255,.025)}
        .pc-kicker{font-size:10px;letter-spacing:1px;font-weight:850;color:#9af0e4;margin-bottom:10px}
        .pc-hero h1{color:#fff;font-size:clamp(25px,3vw,36px);line-height:1.15;margin:0 0 8px;letter-spacing:-.6px}
        .pc-hero p{max-width:780px;color:#d5e5ef;line-height:1.65;font-size:12px;margin:0}
        .pc-owner{display:flex;align-items:center;gap:11px;margin-top:18px}
        .pc-avatar{width:44px;height:44px;border-radius:13px;background:#d8fbf4;color:#0d615d;display:grid;place-items:center;font-size:15px;font-weight:900}
        .pc-owner strong{display:block;color:#fff;font-size:13px}.pc-owner small{color:#c8dbe7;font-size:10px;display:block;margin-top:3px}
        .pc-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;margin-bottom:20px}
        .pc-stat{background:#fff;border:1px solid #e8edf5;border-radius:13px;padding:15px}
        .pc-stat small{display:block;color:#73839a;font-size:9px;font-weight:850;letter-spacing:.5px;text-transform:uppercase}
        .pc-stat strong{display:block;color:#102b45;font-size:22px;margin:7px 0 2px}.pc-stat span{color:#73839a;font-size:10px}
        .pc-section-head{display:flex;justify-content:space-between;align-items:end;gap:10px;flex-wrap:wrap;margin:0 0 13px}
        .pc-section-head h2{font-size:19px;margin:0;color:#102b45}.pc-section-head p{font-size:11px;color:#718096;margin:4px 0 0}
        .pc-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .pc-card{background:#fff;border:1px solid #e7edf5;border-radius:15px;overflow:hidden;box-shadow:0 5px 17px rgba(16,43,69,.035);display:flex;flex-direction:column;min-width:0}
        .pc-cover{height:220px;background:#eaf0fb;overflow:hidden;position:relative}
        .pc-cover img{width:100%;height:100%;display:block;object-fit:cover;transition:transform .3s ease}.pc-card:hover .pc-cover img{transform:scale(1.025)}
        .pc-cover-fallback{height:100%;display:grid;place-items:center;text-align:center;padding:25px;background:linear-gradient(125deg,#102b45,#1b4966,#087f7c);color:#e0fbf5;font-size:18px;font-weight:850}
        .pc-card-body{padding:17px;display:flex;flex-direction:column;gap:8px;flex:1}
        .pc-badges{display:flex;gap:7px;flex-wrap:wrap}.pc-badge{padding:5px 8px;border-radius:99px;background:#e8f1ff;color:#2a4969;font-size:9px;font-weight:800}.pc-badge-teal{background:#d9fbf4;color:#00796e}
        .pc-card h3{font-size:17px;line-height:1.3;margin:2px 0 0;color:#102b45}.pc-card p{font-size:11px;line-height:1.65;color:#61728a;margin:0}
        .pc-client{font-size:10px;color:#4c6078;font-weight:750}
        .pc-tech{display:flex;gap:6px;flex-wrap:wrap;margin-top:auto;padding-top:6px}.pc-tech span{background:#f0f4ff;color:#354b68;padding:5px 7px;border-radius:7px;font-size:9px;font-weight:750}
        .pc-card-foot{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 17px;border-top:1px solid #edf1f6}.pc-card-foot small{font-size:9px;color:#8190a6}.pc-view{display:inline-flex;align-items:center;gap:6px;padding:9px 12px;border-radius:8px;background:#102b45;color:#fff;text-decoration:none;font-size:10px;font-weight:800}
        @media(max-width:760px){.pc-grid{grid-template-columns:1fr}.pc-cover{height:205px}.pc-stats{grid-template-columns:1fr 1fr}}
        @media(max-width:480px){.pc-hero{padding:21px}.pc-stats{grid-template-columns:1fr}.pc-card-foot{align-items:flex-start;flex-direction:column}}
    </style>
    <div class="pc-wrap">
        <div class="pc-top">
            <a class="pc-back" href="{{ route('student.account') }}">← Kembali ke Menu &amp; Akun</a>
            <span class="pc-badge pc-badge-teal">✓ Koleksi Karya Terbit POLAR</span>
        </div>
        <section class="pc-hero">
            <div class="pc-kicker">POLAR VOCATIONAL CAREER HUB • PORTOFOLIO MAHASISWA</div>
            <h1>Karya &amp; Portofolio {{ $student['name'] }}</h1>
            <p>{{ $student['bio'] ?: 'Kumpulan proyek, karya akademik, dan pengalaman kolaborasi industri yang telah disetujui untuk ditampilkan secara publik.' }}</p>
            <div class="pc-owner">
                <div class="pc-avatar">{{ collect(explode(' ', trim($student['name'])))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') ?: 'M' }}</div>
                <div><strong>{{ $student['name'] }}</strong><small>NPM {{ $student['student_number'] }}{{ $student['program'] ? ' • '.$student['program'] : '' }}</small></div>
            </div>
        </section>
        <div class="pc-stats">
            <div class="pc-stat"><small>Total Karya Terbit</small><strong>{{ $publishedCount }}</strong><span>Portofolio yang telah dipublikasikan</span></div>
            <div class="pc-stat"><small>Rata-rata Skor Review</small><strong>{{ $averageReviewScore !== null ? number_format($averageReviewScore, 1) : '—' }}</strong><span>{{ $averageReviewScore !== null ? 'Berdasarkan nilai review yang tersedia' : 'Belum ada penilaian tercatat' }}</span></div>
            <div class="pc-stat"><small>Visibilitas</small><strong>Publik</strong><span>Karya telah disetujui untuk ditampilkan</span></div>
        </div>
        <div class="pc-section-head"><div><h2>Semua Portofolio</h2><p>Jelajahi karya yang sudah diterbitkan oleh mahasiswa ini.</p></div><span class="pc-badge">{{ $publishedCount }} Karya</span></div>
        <div class="pc-grid">
            @foreach($portfolios as $portfolio)
                <article class="pc-card" wire:key="public-portfolio-{{ $portfolio['id_portfolio'] }}">
                    <div class="pc-cover">
                        @if($portfolio['thumbnail_available'])
                            <img src="{{ route('student.portfolio.thumbnail', ['portfolio' => $portfolio['id_portfolio']]) }}" alt="{{ $portfolio['title'] }}" loading="lazy">
                        @else
                            <div class="pc-cover-fallback">{{ $portfolio['title'] }}</div>
                        @endif
                    </div>
                    <div class="pc-card-body">
                        <div class="pc-badges"><span class="pc-badge">{{ $portfolio['category'] }}</span><span class="pc-badge pc-badge-teal">✓ Terbit &amp; Terkurasi</span></div>
                        <h3>{{ $portfolio['title'] }}</h3>
                        <div class="pc-client">{{ $portfolio['client_name'] ?: $portfolio['execution_type'] }}{{ $portfolio['period_label'] ? ' • '.$portfolio['period_label'] : '' }}</div>
                        <p>{{ \Illuminate\Support\Str::limit($portfolio['summary'], 180) }}</p>
                        <div class="pc-tech">@foreach($portfolio['technologies'] as $technology)<span>{{ $technology }}</span>@endforeach</div>
                    </div>
                    <div class="pc-card-foot"><small>{{ \Illuminate\Support\Carbon::parse($portfolio['updated_at'] ?? $portfolio['created_at'])->locale('id')->translatedFormat('d M Y') }}</small><a class="pc-view" href="{{ route('student.portfolio.public', ['portfolio' => $portfolio['id_portfolio']]) }}">Lihat Detail Karya ↗</a></div>
                </article>
            @endforeach
        </div>
    </div>
</div>
