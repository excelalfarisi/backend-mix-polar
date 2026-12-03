<div class="company-dashboard">
    <style>
        .cd-stack{display:grid;gap:18px}.cd-welcome{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:24px 25px;background:linear-gradient(110deg,#fff 0%,#fff 56%,#e8fbf7 100%);border:1px solid #e7edf5;border-radius:15px}.cd-eyebrow{font-size:10px;font-weight:850;letter-spacing:.7px;color:#007b75;text-transform:uppercase;margin-bottom:8px}.cd-welcome h1{font-size:21px;letter-spacing:-.5px;margin:0 0 7px;color:#102b45}.cd-welcome p{font-size:12px;line-height:1.65;color:#657286;margin:0;max-width:610px}.cd-primary{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;background:#061b30;color:#fff;border-radius:10px;padding:12px 15px;font-size:11px;font-weight:800;white-space:nowrap;box-shadow:0 3px 7px rgba(6,27,48,.12)}.cd-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.cd-stat{background:#fff;border:1px solid #e9edf5;border-radius:14px;padding:17px 18px;min-height:142px}.cd-stat-head{display:flex;align-items:center;justify-content:space-between;gap:10px;color:#5f6a7a;font-size:12px}.cd-stat-icon{width:39px;height:39px;border-radius:11px;background:#dce9ff;color:#12314e;display:grid;place-items:center}.cd-stat:nth-child(2) .cd-stat-icon,.cd-stat:nth-child(3) .cd-stat-icon{background:#85eddf;color:#006e67}.cd-stat strong{display:block;font-size:25px;color:#102b45;margin-top:5px;line-height:1.25}.cd-stat-foot{font-size:11px;color:#6c7788;margin-top:7px}.cd-stat-foot b{color:#007e76}.cd-stat-foot .warn{color:#b66a16}.cd-jobs-section{display:grid;gap:13px}.cd-section-head{display:flex;align-items:center;justify-content:space-between;gap:15px;background:#fff;border:1px solid #e9edf5;border-radius:13px;padding:15px 17px}.cd-section-head h2{font-size:15px;margin:0 0 3px;color:#102b45}.cd-section-head p{font-size:11px;color:#6b7788;margin:0}.cd-tabs{display:flex;align-items:center;gap:4px;padding:4px;background:#eff3fc;border-radius:9px}.cd-tabs button{border:0;padding:8px 11px;background:transparent;color:#667388;border-radius:7px;font-size:10px;font-weight:750}.cd-tabs button.active{background:#fff;color:#102b45;box-shadow:0 1px 3px rgba(18,42,68,.08)}.cd-job-list{display:grid;gap:12px}.cd-job{background:#fff;border:1px solid #e9edf5;border-radius:14px;padding:17px 18px;box-shadow:0 3px 12px rgba(16,43,69,.025)}.cd-job-top{display:flex;align-items:flex-start;gap:12px}.cd-job-symbol{width:42px;height:42px;border-radius:11px;background:#102b45;color:#fff;display:grid;place-items:center;font-size:12px;font-weight:850;flex:none}.cd-job:nth-child(3n+2) .cd-job-symbol{background:#83eddf;color:#006c66}.cd-job:nth-child(3n+3) .cd-job-symbol{background:#dce8ff;color:#173550}.cd-job-main{flex:1;min-width:0}.cd-job-title-row{display:flex;align-items:center;justify-content:space-between;gap:12px}.cd-job-title-row h3{font-size:14px;color:#102b45;margin:0;line-height:1.4}.cd-status{display:inline-flex;align-items:center;padding:5px 9px;border-radius:99px;background:#d5faf4;color:#007b75;font-size:10px;font-weight:850;white-space:nowrap}.cd-status.draft{background:#edf2fb;color:#65748b}.cd-status.paused{background:#ffedda;color:#9c5b16}.cd-job-meta{display:flex;flex-wrap:wrap;gap:7px 15px;margin-top:7px;color:#667387;font-size:10px}.cd-job-meta span{display:inline-flex;align-items:center;gap:5px}.cd-job-meta strong{color:#102b45}.cd-tags{display:flex;flex-wrap:wrap;gap:5px;margin:12px 0}.cd-tag{padding:5px 7px;border-radius:5px;background:#edf2ff;color:#47566c;font-size:9px;font-weight:650}.cd-tag.primary{background:#dce9ff;color:#163656}.cd-pipeline{display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:#eff4ff;border-radius:10px;padding:10px 12px}.cd-pipeline-total{display:flex;flex-direction:column;padding-right:14px;border-right:1px solid #dce5f3;min-width:90px}.cd-pipeline-total small{font-size:9px;color:#6b7788}.cd-pipeline-total strong{font-size:15px;color:#102b45}.cd-pipeline-chip{padding:7px 10px;border-radius:8px;background:#fff;color:#667387;font-size:10px}.cd-pipeline-chip b{color:#102b45;font-size:13px}.cd-pipeline-chip.review{background:#ffeadb;color:#9a5819}.cd-pipeline-chip.review b{color:#9a5819}.cd-job-actions{display:flex;gap:7px;margin-left:auto}.cd-secondary{border:0;background:#dce8ff;color:#102b45;border-radius:8px;padding:8px 11px;font-size:10px;font-weight:800}.cd-dark{border:0;background:#061b30;color:#fff;border-radius:8px;padding:8px 11px;font-size:10px;font-weight:800}.cd-empty{background:#fff;border:1px dashed #cbd6e6;border-radius:14px;padding:35px 18px;text-align:center;color:#68758a}.cd-empty strong{display:block;color:#102b45;margin-bottom:5px}.cd-empty p{font-size:11px;margin:0}.cd-bottom-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(230px,.75fr);gap:14px}.cd-info-card{background:#fff;border:1px solid #e9edf5;border-radius:13px;padding:16px}.cd-info-card h3{font-size:13px;margin:0 0 12px;color:#102b45}.cd-breakdown{display:grid;gap:9px}.cd-breakdown-row{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:10px;color:#667387}.cd-breakdown-row strong{color:#102b45}.cd-bar{height:7px;border-radius:99px;background:#edf2fa;overflow:hidden;margin-top:5px}.cd-bar span{display:block;height:100%;background:#07877c;border-radius:99px}.cd-verification{background:#f0fbf8;border-radius:10px;padding:12px;font-size:10px;line-height:1.6;color:#55716e}.cd-company-profile-head{display:flex;align-items:center;gap:12px;margin:0 0 12px;padding:11px;border:1px solid #e8edf5;border-radius:11px;background:#fbfcff;min-width:0}.cd-company-profile-logo{display:grid;place-items:center;width:54px;height:54px;flex:none;overflow:hidden;border:1px solid #e3eaf3;border-radius:12px;background:#fff;color:#173753;font-size:17px;font-weight:850}.cd-company-profile-logo img{display:block;width:100%;height:100%;object-fit:contain;padding:4px}.cd-company-profile-logo span[hidden]{display:none!important}.cd-company-profile-copy{display:grid;gap:4px;flex:1;min-width:0}.cd-company-profile-copy strong{overflow-wrap:anywhere;color:#102b45;font-size:12px}.cd-company-profile-copy small{overflow-wrap:anywhere;color:#6e7c8f;font-size:9px;line-height:1.4}.cd-company-profile-link{flex:none;padding:8px 10px;border-radius:8px;background:#eaf1ff;color:#244665;text-decoration:none;font-size:9px;font-weight:800}.cd-notice{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;background:#edf5ff;border:1px solid #d7e7fb;color:#284767;border-radius:10px;padding:12px 14px;font-size:11px}.cd-notice button{border:0;background:transparent;font-size:18px;color:inherit;line-height:1}
        @media(max-width:950px){.cd-bottom-grid{grid-template-columns:1fr}.cd-stats{gap:10px}}
        @media(max-width:700px){.cd-company-profile-head{align-items:flex-start;flex-wrap:wrap}.cd-company-profile-link{margin-left:66px}.cd-welcome{align-items:flex-start;flex-direction:column;padding:18px}.cd-stats{grid-template-columns:1fr}.cd-stat{min-height:auto}.cd-section-head{align-items:flex-start;flex-direction:column}.cd-job-title-row{align-items:flex-start;flex-direction:column}.cd-pipeline{align-items:stretch}.cd-job-actions{margin:0 0 0 auto}.cd-pipeline-total{min-width:auto}.cd-job{padding:14px}.cd-job-meta{gap:7px 10px}}
    </style>

    <div class="cd-stack">
        @if($notice !== '')
            <div class="cd-notice" role="status"><span>{{ $notice }}</span><button type="button" wire:click="$set('notice','')" aria-label="Tutup">×</button></div>
        @endif

        <section class="cd-welcome">
            <div>
                <div class="cd-eyebrow">Portal Mitra Industri • Politeknik Negeri Lampung</div>
                <h1>Selamat Datang, {{ $company['pic_name'] }}!</h1>
                <p>Pantau performa lowongan {{ $company['name'] }}, kelola proses seleksi kandidat vokasi Polinela, dan awasi aktivitas rekrutmen industri secara terpadu.</p>
            </div>
            <a class="cd-primary" href="{{ route('company.jobs.create') }}" wire:navigate style="text-decoration:none"><x-polar-icon name="plus" size="15"/> Pasang Lowongan Baru</a>
        </section>

        <section class="cd-stats" aria-label="Ringkasan perusahaan">
            <article class="cd-stat">
                <div class="cd-stat-head"><span>Lowongan Aktif</span><span class="cd-stat-icon"><x-polar-icon name="briefcase" size="19"/></span></div>
                <strong>{{ number_format($stats['active_jobs'], 0, ',', '.') }}</strong>
                <div class="cd-stat-foot">Dari {{ $stats['total_jobs'] }} lowongan terdaftar</div>
                <div class="cd-stat-foot"><b>↗ {{ $stats['new_jobs_week'] }} baru minggu ini</b></div>
            </article>
            <article class="cd-stat">
                <div class="cd-stat-head"><span>Total Pelamar Masuk</span><span class="cd-stat-icon"><x-polar-icon name="user" size="19"/></span></div>
                <strong>{{ number_format($stats['applicants'], 0, ',', '.') }}</strong>
                <div class="cd-stat-foot">{{ $stats['unique_applicants'] }} mahasiswa unik telah melamar</div>
                <div class="cd-stat-foot"><b class="warn">◷ {{ $stats['submitted'] }} menunggu review awal</b></div>
            </article>
            <article class="cd-stat">
                <div class="cd-stat-head"><span>Diterima / Onboarding</span><span class="cd-stat-icon"><x-polar-icon name="check" size="20"/></span></div>
                <strong>{{ number_format($stats['accepted'], 0, ',', '.') }}</strong>
                <div class="cd-stat-foot">Kandidat berstatus diterima / onboarding</div>
                <div class="cd-stat-foot"><b>✓ Siap ditindaklanjuti perusahaan</b></div>
            </article>
        </section>

        <section class="cd-jobs-section" id="job-cards">
            <div class="cd-section-head">
                <div><h2>Lowongan Terpasang</h2><p>Kelola status rekrutmen dan pantau kandidat yang masuk</p></div>
                <div class="cd-tabs" role="group" aria-label="Filter lowongan">
                    <button type="button" class="{{ $jobFilter === 'all' ? 'active' : '' }}" wire:click="setFilter('all')">Semua ({{ $stats['total_jobs'] }})</button>
                    <button type="button" class="{{ $jobFilter === 'active' ? 'active' : '' }}" wire:click="setFilter('active')">Aktif ({{ $stats['active_jobs'] }})</button>
                </div>
            </div>

            @if(count($jobs))
                <div class="cd-job-list">
                    @foreach($jobs as $job)
                        <article class="cd-job" wire:key="company-job-{{ $job['id'] }}">
                            <div class="cd-job-top">
                                <span class="cd-job-symbol">{{ collect(preg_split('/\s+/', trim($job['category'])))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') ?: 'FE' }}</span>
                                <div class="cd-job-main">
                                    <div class="cd-job-title-row">
                                        <h3>{{ $job['title'] }}</h3>
                                        <span class="cd-status {{ $job['status'] === 'PUBLISHED' && !$job['expired'] && $job['company_verified'] ? '' : ($job['status'] === 'DRAFT' ? 'draft' : 'paused') }}">{{ $job['status'] === 'PUBLISHED' && !$job['expired'] && $job['company_verified'] ? '● Aktif' : ($job['status'] === 'PUBLISHED' && !$job['company_verified'] ? 'Menunggu Verifikasi Admin' : ($job['expired'] ? 'Tenggat Terlewati' : str_replace('_', ' ', $job['status']))) }}</span>
                                    </div>
                                    <div class="cd-job-meta">
                                        <span><x-polar-icon name="pin" size="12"/> {{ $job['location'] }}</span>
                                        <span><x-polar-icon name="wallet" size="12"/> <strong>{{ $job['salary'] }}</strong></span>
                                        <span><x-polar-icon name="user" size="12"/> Kuota: {{ $job['quota'] ?? 'Belum ditentukan' }} mahasiswa</span>
                                        <span><x-polar-icon name="calendar" size="12"/> Tayang s.d. {{ $job['deadline'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="cd-tags">
                                <span class="cd-tag primary">{{ $job['category'] }}</span>
                                <span class="cd-tag">{{ $job['job_type'] }}</span>
                                @foreach(array_slice($job['skills'], 0, 5) as $skill)<span class="cd-tag">{{ $skill }}</span>@endforeach
                                @if($job['conversion_sks'])<span class="cd-tag">Konversi {{ $job['conversion_sks'] }} SKS</span>@endif
                            </div>
                            <div class="cd-pipeline">
                                <div class="cd-pipeline-total"><small>Total Terdaftar</small><strong>{{ $job['applicants'] }} Pelamar</strong></div>
                                <span class="cd-pipeline-chip">Baru <b>{{ $job['new_applicants'] }}</b></span>
                                <span class="cd-pipeline-chip">Dalam Review <b>{{ $job['reviewing'] }}</b></span>
                                <span class="cd-pipeline-chip review">Diterima <b>{{ $job['accepted'] }}</b></span>
                                <div class="cd-job-actions">
                                    <a class="cd-secondary" href="{{ route('company.jobs.management') }}" wire:navigate style="text-decoration:none">Kelola Lowongan</a>
                                    <a class="cd-dark" href="{{ route('company.jobs.management') }}" wire:navigate style="text-decoration:none">Lihat {{ $job['applicants'] }} Pelamar ›</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="cd-empty"><strong>{{ trim($search) !== '' ? 'Lowongan tidak ditemukan' : 'Belum ada lowongan pada kategori ini' }}</strong><p>{{ trim($search) !== '' ? 'Coba kata kunci lain.' : 'Lowongan yang dibuat perusahaan akan muncul di sini setelah tersimpan.' }}</p></div>
            @endif
        </section>

        <section class="cd-bottom-grid">
            <article class="cd-info-card">
                <h3>Ringkasan Pipeline Kandidat</h3>
                <div class="cd-breakdown">
                    <div><div class="cd-breakdown-row"><span>Lamaran baru masuk</span><strong>{{ $pipeline['submitted'] }}</strong></div><div class="cd-bar"><span style="width:{{ $stats['applicants'] > 0 ? min(100, $pipeline['submitted'] / $stats['applicants'] * 100) : 0 }}%"></span></div></div>
                    <div><div class="cd-breakdown-row"><span>Sedang ditinjau</span><strong>{{ $pipeline['reviewing'] }}</strong></div><div class="cd-bar"><span style="width:{{ $stats['applicants'] > 0 ? min(100, $pipeline['reviewing'] / $stats['applicants'] * 100) : 0 }}%"></span></div></div>
                    <div><div class="cd-breakdown-row"><span>Diterima / onboarding</span><strong>{{ $pipeline['accepted'] }}</strong></div><div class="cd-bar"><span style="width:{{ $stats['applicants'] > 0 ? min(100, $pipeline['accepted'] / $stats['applicants'] * 100) : 0 }}%"></span></div></div>
                    <div><div class="cd-breakdown-row"><span>Tidak lolos</span><strong>{{ $pipeline['rejected'] }}</strong></div><div class="cd-bar"><span style="width:{{ $stats['applicants'] > 0 ? min(100, $pipeline['rejected'] / $stats['applicants'] * 100) : 0 }}%"></span></div></div>
                </div>
            </article>
            <article class="cd-info-card">
                <h3>Status Kemitraan POLAR</h3>
                @php
                    $companyInitials = collect(preg_split('/\s+/', trim((string) ($company['name'] ?? 'Perusahaan POLAR'))))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'PL';
                @endphp
                <div class="cd-company-profile-head">
                    <div class="cd-company-profile-logo">
                        @if(!empty($company['logo_url']))
                            <img src="{{ $company['logo_url'] }}" alt="Logo {{ $company['name'] }}" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                            <span hidden>{{ $companyInitials }}</span>
                        @else
                            <span>{{ $companyInitials }}</span>
                        @endif
                    </div>
                    <div class="cd-company-profile-copy">
                        <strong>{{ $company['name'] }}</strong>
                        <small>{{ $company['industry'] ?: 'Mitra Industri POLAR' }} · {{ $company['address'] ?: 'Alamat belum diisi' }}</small>
                        @if(!empty($company['website']))<small>{{ $company['website'] }}</small>@endif
                    </div>
                    <a class="cd-company-profile-link" href="{{ route('company.module', ['section' => 'profil']) }}" wire:navigate>Lihat Profil</a>
                </div>
                <div class="cd-verification">
                    <strong>{{ $company['verified'] ? '✓ Mitra Terverifikasi' : 'Status: '.$company['verification_status'] }}</strong><br>
                    {{ $company['verified'] ? 'Perusahaan telah disetujui Admin POLAR. Lowongan berstatus PUBLISHED dapat ditampilkan kepada mahasiswa.' : 'Status verifikasi perusahaan mengikuti pemeriksaan Admin POLAR. Publikasi lowongan mengikuti status persetujuan.' }}
                </div>
                <div class="cd-breakdown" style="margin-top:10px">
                    <div class="cd-breakdown-row"><span>Perusahaan</span><strong>{{ $company['name'] }}</strong></div>
                    @if($company['industry'])<div class="cd-breakdown-row"><span>Sektor</span><strong>{{ $company['industry'] }}</strong></div>@endif
                    <div class="cd-breakdown-row"><span>PIC</span><strong>{{ $company['pic_name'] }}</strong></div>
                </div>
            </article>
        </section>
    </div>
</div>
