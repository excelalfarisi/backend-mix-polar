<div>
    <section class="public-card">
        <div class="public-profile-head">
            @php($profileInitials = collect(preg_split('/\s+/', trim($profileStudent['name'])))->filter()->take(2)->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''))
            <div class="public-avatar" wire:key="public-student-avatar-{{ md5((string) ($profileStudent['photo_url'] ?? '')) }}" aria-label="Foto {{ $profileStudent['name'] }}">
                @if(!empty($profileStudent['photo_url']))
                    <img src="{{ $profileStudent['photo_url'] }}" alt="" loading="lazy" decoding="async" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                    <span hidden>{{ $profileInitials }}</span>
                @else
                    {{ $profileInitials }}
                @endif
            </div>
            <div>
                <span class="public-kicker">PROFIL FREELANCER MAHASISWA</span>
                <h1 class="public-title">{{ $profileStudent['name'] }}</h1>
                <div class="public-muted">{{ $profileStudent['program'] ?: 'Mahasiswa Politeknik Negeri Lampung' }} @if($profileStudent['semester']) · {{ str_starts_with(strtolower($profileStudent['semester']), 'semester') ? $profileStudent['semester'] : 'Semester '.$profileStudent['semester'] }} @endif</div>
                @if($profileStudent['domicile'])<div class="public-muted">{{ $profileStudent['domicile'] }}</div>@endif
            </div>
        </div>
        <p class="public-muted" style="margin:18px 0 0">{{ $profileStudent['bio'] ?: 'Mahasiswa POLAR yang siap mengembangkan pengalaman melalui proyek freelance.' }}</p>
        <div class="public-stats">
            <div class="public-stat"><small>Skor reputasi</small><strong>{{ number_format($stats['score'], 0) }}/100</strong></div>
            <div class="public-stat"><small>Proyek selesai</small><strong>{{ number_format($stats['completed']) }}</strong></div>
            <div class="public-stat"><small>Rating</small><strong>{{ $stats['rating'] > 0 ? number_format($stats['rating'], 1).' ★' : '—' }}</strong></div>
            <div class="public-stat"><small>Ulasan</small><strong>{{ number_format($stats['reviews']) }}</strong></div>
        </div>
    </section>

    <div class="public-grid public-section">
        <section class="public-card">
            <h2>Portofolio Publik <span class="public-muted">({{ count($portfolios) }})</span></h2>
            @if(count($portfolios))
                <div class="public-portfolio-grid">
                    @foreach($portfolios as $portfolio)
                        <article class="public-portfolio" wire:key="public-profile-portfolio-{{ $portfolio['id_portfolio'] }}">
                            @if($portfolio['thumbnail_url'])<img src="{{ $portfolio['thumbnail_url'] }}" alt="{{ $portfolio['title'] }}">@else<div style="height:150px;background:#edf3fb;display:grid;place-items:center;color:#6b7d92;font-size:12px">Karya Portofolio</div>@endif
                            <div class="public-portfolio-body">
                                <span class="public-kicker">{{ $portfolio['category'] }}</span>
                                <h3>{{ $portfolio['title'] }}</h3>
                                <p>{{ \Illuminate\Support\Str::limit($portfolio['summary'], 150) }}</p>
                                @foreach($portfolio['technologies'] as $technology)<span class="public-chip">{{ $technology }}</span>@endforeach
                                <div style="margin-top:12px;display:flex;gap:12px;flex-wrap:wrap;font-size:12px">
                                    @if($portfolio['figma_url'])<a href="{{ $portfolio['figma_url'] }}" target="_blank" rel="noopener">Figma</a>@endif
                                    @if($portfolio['github_url'])<a href="{{ $portfolio['github_url'] }}" target="_blank" rel="noopener">GitHub</a>@endif
                                    @if($portfolio['demo_url'])<a href="{{ $portfolio['demo_url'] }}" target="_blank" rel="noopener">Demo</a>@endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="public-empty">Mahasiswa ini belum menerbitkan portofolio publik.</div>
            @endif
        </section>
        <section class="public-card">
            <h2>Riwayat Proyek Freelance</h2>
            @forelse($projects as $project)
                <div class="public-project-row"><span><strong>{{ $project['service_title'] }}</strong><br><small class="public-muted">{{ $project['order_code'] }} · {{ $project['completed_at'] ? \Illuminate\Support\Carbon::parse($project['completed_at'])->translatedFormat('d M Y') : 'Tanggal selesai belum dicatat' }}</small></span><strong>Rp {{ number_format((float)$project['amount'],0,',','.') }}</strong></div>
            @empty
                <div class="public-empty">Belum ada proyek freelance terverifikasi yang selesai.</div>
            @endforelse
            <div class="public-section"><h2>Rating &amp; Ulasan</h2>
                @forelse($reviews as $review)
                    <article class="public-review"><strong>{{ $review['full_name'] ?: 'Pengguna POLAR' }} · {{ str_repeat('★',(int)$review['rating']) }}{{ str_repeat('☆',5-(int)$review['rating']) }}</strong><div class="public-muted">{{ $review['service_title'] ?: 'Proyek freelance' }} · {{ \Illuminate\Support\Carbon::parse($review['created_at'])->translatedFormat('d M Y') }}</div><p>{{ $review['comment'] ?: 'Tidak ada komentar tertulis.' }}</p></article>
                @empty
                    <div class="public-empty">Belum ada ulasan dari pemesan yang terverifikasi.</div>
                @endforelse
            </div>
        </section>
    </div>
    <p class="public-muted" style="text-align:center;margin-top:22px">Data reputasi dan ulasan ditampilkan berdasarkan transaksi yang tercatat di POLAR. Skor bukan jaminan hasil pekerjaan berikutnya.</p>
</div>
