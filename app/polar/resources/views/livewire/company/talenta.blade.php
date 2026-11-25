<div class="cp-page cp-talent-page">
    <style>
        .cp-talent-page .cp-talent-filter-panel{grid-template-columns:repeat(4,minmax(0,1fr))}.cp-talent-page .cp-filter-field select{height:37px;font-size:10px}.cp-talent-page .cp-talent-card{min-height:390px}.cp-talent-page .cp-talent-person{align-items:flex-start}.cp-talent-page .cp-talent-bookmark{border:0;background:transparent;cursor:pointer;padding:1px 3px;font-size:18px}.cp-talent-page .cp-talent-bookmark.saved{color:#071f35}.cp-talent-page .cp-talent-actions a{height:34px;display:flex;align-items:center;justify-content:center;border-radius:8px;text-decoration:none;background:#e7efff;color:#1d3854;font-size:9px;font-weight:800}.cp-talent-page .cp-talent-actions a.primary{background:#102d47;color:#fff}.cp-talent-page .cp-card-photo-mini{width:28px;height:25px;object-fit:cover;border-radius:5px;background:#fff}.cp-talent-page .cp-talent-ready-line{font-size:8px;color:#007d73;font-weight:850;margin-top:5px}.cp-talent-page .cp-top-match{display:inline-flex;margin:-4px 0 7px;padding:4px 7px;border-radius:99px;background:#102d47;color:#fff;font-size:7px;font-weight:900;align-self:center}.cp-talent-page .cp-talent-actions{margin-top:auto}.cp-talent-page .cp-filter-reset{justify-self:end;border:0;background:none;color:#008579;font-size:8px;font-weight:850;cursor:pointer}.cp-talent-page .cp-filter-note{font-size:8px;color:#758399;margin-top:4px}.cp-talent-page .cp-mini-project{align-items:center}.cp-talent-page .cp-talent-person-name h2 a{color:inherit;text-decoration:none}.cp-talent-page .cp-talent-badges .cv{background:#d5f8f1;color:#00776d}.cp-talent-page .cp-talent-badges .not-cv{background:#f0f2f6;color:#7a8798}@media(max-width:760px){.cp-talent-page .cp-talent-filter-panel{grid-template-columns:1fr 1fr}}@media(max-width:540px){.cp-talent-page .cp-talent-filter-panel{grid-template-columns:1fr}}
    </style>
    @include('livewire.company.partials.notice')

    <section class="cp-talent-filter-panel">
        <div class="cp-filter-field"><label>PROGRAM STUDI / JURUSAN</label><select wire:model.live="talentProgram"><option value="all">Semua Program Studi</option>@foreach($majors as $major)<option value="{{ $major }}">{{ $major }}</option>@endforeach</select></div>
        <div class="cp-filter-field"><label>TINGKAT SEMESTER</label><select wire:model.live="talentSemester"><option value="all">Semua Semester</option>@foreach($semesters as $semester)<option value="{{ $semester }}">Semester {{ $semester }}</option>@endforeach</select></div>
        <div class="cp-filter-field"><label>DOMISILI / LOKASI</label><select wire:model.live="talentLocation"><option value="all">Semua Domisili</option>@foreach($locations as $location)<option value="{{ $location }}">{{ $location }}</option>@endforeach</select></div>
        <div class="cp-filter-field"><label>KELENGKAPAN PROFIL &amp; BERKAS</label><select wire:model.live="talentConversion"><option value="all">Semua Kandidat</option><option value="cv">CV Tersedia</option><option value="portfolio">Memiliki Portofolio Publik</option><option value="ready">Siap Direkrut (CV + Portofolio)</option></select></div>
        <div class="cp-skill-filter"><div><label>FILTER KEAHLIAN / TECH STACK UTAMA:</label><button type="button" wire:click="$set('talentSkills', [])">Reset Pilihan</button></div><div class="cp-skill-chips">
            @foreach($skills as $skill)<button type="button" class="{{ in_array($skill, $talentSkills, true) ? 'chosen' : '' }}" wire:click="toggleTalentSkill(@js($skill))">{{ $skill }} @if(in_array($skill, $talentSkills, true)) ✓ @endif</button>@endforeach
            @if(!$skills)<span class="cp-muted-text">Keahlian belum tersedia dari data portofolio mahasiswa.</span>@endif
        </div></div>
        <button type="button" class="cp-filter-reset" wire:click="resetTalentFilters">Reset Semua Filter</button>
    </section>

    <div class="cp-talent-title"><div><h1>Kandidat Mahasiswa Polinela <span>{{ number_format($total) }} Ditemukan</span></h1><div class="cp-filter-note">Profil, portofolio publik, keahlian, dan dokumen bersumber dari data mahasiswa POLAR.</div></div><div class="cp-talent-tabs"><button type="button" class="{{ $talentView === 'all' ? 'selected' : '' }}" wire:click="setTalentView('all')">▦ Semua Talenta</button><button type="button" class="{{ $talentView === 'recommended' ? 'selected' : '' }}" wire:click="setTalentView('recommended')">ϟ Rekomendasi POLAR</button><button type="button" class="{{ $talentView === 'ready' ? 'selected' : '' }}" wire:click="setTalentView('ready')">◉ Siap Direkrut</button></div></div>

    <section class="cp-talent-grid">
        @forelse($students as $index => $student)
            <article class="cp-talent-card" wire:key="talent-{{ $student['id'] }}">
                @if($talentView === 'recommended' && $index === 0)<span class="cp-top-match">★ REKOMENDASI TERATAS</span>@endif
                <div class="cp-talent-person">
                    @if($student['photo'])<img src="{{ str_starts_with($student['photo'], 'http') ? $student['photo'] : asset('storage/'.ltrim($student['photo'],'/')) }}" alt="Foto {{ $student['name'] }}">@else<span class="cp-avatar-fallback">{{ collect(explode(' ', $student['name']))->take(2)->map(fn($part) => mb_substr($part,0,1))->implode('') }}</span>@endif
                    <div class="cp-talent-person-name"><h2><a href="{{ route('company.talents.profile',['student'=>$student['id']]) }}" wire:navigate>{{ $student['name'] }}</a></h2><p>NPM: {{ $student['npm'] }} · {{ $student['semester'] === 'Belum diisi' ? 'Semester belum diisi' : 'Semester '.$student['semester'] }}</p><strong>{{ $student['major'] }}</strong></div>
                    <button type="button" class="cp-talent-bookmark {{ ($student['saved'] ?? false) ? 'saved' : '' }}" wire:click="toggleTalentSaved('{{ $student['id'] }}')" wire:loading.attr="disabled" aria-pressed="{{ ($student['saved'] ?? false) ? 'true' : 'false' }}" aria-label="{{ ($student['saved'] ?? false) ? 'Hapus kandidat tersimpan' : 'Simpan kandidat' }}" title="{{ ($student['saved'] ?? false) ? 'Hapus dari kandidat tersimpan' : 'Simpan kandidat' }}">{{ ($student['saved'] ?? false) ? '◆' : '♧' }}</button>
                </div>
                <div class="cp-talent-badges">
                    @if($student['score'] !== null)<span class="score">Skor Portofolio: {{ $student['score'] }}/100</span>@endif
                    @if($student['ipk'])<span>IPK: {{ $student['ipk'] }}</span>@endif
                    <span class="{{ $student['cv_available'] ? 'cv' : 'not-cv' }}">{{ $student['cv_available'] ? 'CV Tersedia' : 'CV Belum Diunggah' }}</span>
                    @if($student['ready'])<span class="ready">Siap Direkrut</span>@endif
                </div>
                @if($student['portfolios'])
                    <div class="cp-portfolio-mini"><div class="cp-mini-head"><b>PORTOFOLIO UNGGULAN</b><strong>{{ $student['portfolio_count'] }} Karya Publik</strong></div>
                        @foreach($student['portfolios'] as $portfolio)
                            <div class="cp-mini-project">@if($portfolio['thumbnail'])<img class="cp-card-photo-mini" src="{{ route('student.portfolio.thumbnail',$portfolio['id']) }}" alt="Sampul {{ $portfolio['title'] }}">@else<span class="cp-mini-icon">▣</span>@endif<div><b>{{ $portfolio['title'] }}</b><small>{{ $portfolio['category'] }} · {{ \Illuminate\Support\Str::limit($portfolio['summary'], 62) }}</small></div></div>
                        @endforeach
                    </div>
                @elseif($student['bio'] !== '')
                    <div class="cp-talent-bio">{{ \Illuminate\Support\Str::limit($student['bio'], 170) }}</div>
                @else
                    <div class="cp-talent-bio cp-empty-in-card">Belum ada portofolio publik yang ditampilkan.</div>
                @endif
                <div class="cp-tags cp-talent-tags">@forelse($student['skills'] as $skill)<span>{{ $skill }}</span>@empty<span>Keahlian belum diisi</span>@endforelse</div>
                <div class="cp-talent-foot"><span>⌖ {{ $student['location'] }}</span><span>▣ {{ $student['portfolio_count'] }} Karya</span></div>
                <div class="cp-talent-actions"><a href="{{ route('company.talents.profile',['student'=>$student['id']]) }}" wire:navigate>◎ Lihat Profil</a><a class="primary" href="{{ route('company.talents.offer',['student'=>$student['id']]) }}" wire:navigate>➤ Kirim Tawaran Kerja</a></div>
            </article>
        @empty
            <div class="cp-empty"><strong>Tidak ada kandidat yang cocok dengan filter ini</strong><span>Coba reset pilihan keahlian, program studi, semester, atau domisili.</span></div>
        @endforelse
    </section>
    <div class="cp-talent-pagination"><span>Menampilkan <b>{{ $total ? (($talentPage - 1) * 6 + 1) : 0 }}–{{ min($total, $talentPage * 6) }}</b> dari <b>{{ number_format($total) }}</b> talenta mahasiswa</span><div class="cp-talent-page-buttons"><button type="button" wire:click="setTalentPage({{ max(1, $talentPage - 1) }})" @disabled($talentPage <= 1)>‹</button>@for($page = 1; $page <= $talentPageCount; $page++)<button type="button" class="{{ $talentPage === $page ? 'current' : '' }}" wire:click="setTalentPage({{ $page }})">{{ $page }}</button>@endfor<button type="button" wire:click="setTalentPage({{ min($talentPageCount, $talentPage + 1) }})" @disabled($talentPage >= $talentPageCount)>›</button></div></div>
</div>
