<div class="jm-page">
    <style>
        .jm-page{display:grid;gap:16px;color:#102b45}.jm-hero,.jm-panel,.jm-card,.jm-stat{background:#fff;border:1px solid #e7edf5;border-radius:14px}.jm-hero{padding:22px 24px;display:flex;justify-content:space-between;align-items:center;gap:16px;background:linear-gradient(110deg,#fff 0%,#fff 55%,#e8fbf7 100%)}.jm-crumb{font-size:10px;color:#7a8798;margin-bottom:8px}.jm-hero h1{font-size:21px;margin:0 0 6px;color:#102b45}.jm-hero p{font-size:11px;line-height:1.6;color:#667387;margin:0}.jm-primary{display:inline-flex;align-items:center;gap:8px;text-decoration:none;border:0;background:#071e34;color:#fff;border-radius:9px;padding:11px 14px;font-size:10px;font-weight:850;white-space:nowrap}.jm-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.jm-stat{padding:14px 16px}.jm-stat small{font-size:10px;color:#718096}.jm-stat strong{display:block;margin-top:5px;font-size:23px;color:#102b45}.jm-panel{padding:14px 15px}.jm-tabs{display:flex;gap:6px;flex-wrap:wrap}.jm-tabs button{border:0;border-radius:8px;background:#eff3fc;color:#627188;padding:8px 11px;font-size:10px;font-weight:800}.jm-tabs button.active{background:#102b45;color:#fff}.jm-tools{display:flex;gap:9px;margin-top:12px}.jm-tools input{width:100%;background:#eff4ff;border:1px solid transparent;border-radius:8px;padding:10px 12px;font-size:11px;outline:none}.jm-tools input:focus{border-color:#7bd9ce}.jm-list{display:grid;gap:11px}.jm-card{padding:16px 17px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px}.jm-card h3{font-size:13px;margin:7px 0 8px;color:#102b45}.jm-meta{display:flex;flex-wrap:wrap;gap:7px 14px;color:#68778b;font-size:10px}.jm-tag{display:inline-flex;align-items:center;padding:5px 8px;border-radius:99px;background:#d9f8f1;color:#00766e;font-size:9px;font-weight:850}.jm-tag.gray{background:#edf2fa;color:#64748b}.jm-tag.orange{background:#ffead9;color:#995b1c}.jm-sub{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}.jm-sub span{padding:5px 7px;border-radius:5px;background:#eff4ff;color:#56667c;font-size:9px}.jm-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap}.jm-action{display:inline-flex;align-items:center;text-decoration:none;border-radius:8px;padding:9px 11px;font-size:10px;font-weight:850;background:#e2edff;color:#193651;white-space:nowrap}.jm-action.dark{background:#087f76;color:#fff}.jm-empty{padding:34px;text-align:center;border:1px dashed #cdd8e6;border-radius:13px;background:#fff;color:#758297;font-size:11px}.jm-pagination{padding:5px 2px}@media(max-width:850px){.jm-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.jm-hero{align-items:flex-start;flex-direction:column}.jm-card{grid-template-columns:1fr}.jm-actions{justify-content:flex-start}}@media(max-width:500px){.jm-stats{grid-template-columns:1fr 1fr}.jm-stat{padding:12px}.jm-hero{padding:17px}.jm-card{padding:14px}}
    </style>

    <div class="jm-hero">
        <div>
            <div class="jm-crumb"><a href="{{ route('company.dashboard') }}" style="color:inherit;text-decoration:none">Beranda</a> › <strong style="color:#102b45">Manajemen Lowongan</strong></div>
            <h1>Manajemen Lowongan Pekerjaan</h1>
            <p>Kelola lowongan perusahaan, pantau jumlah pelamar, dan buka proses verifikasi kandidat pada setiap posisi.</p>
        </div>
        <a class="jm-primary" href="{{ route('company.jobs.create') }}" wire:navigate>＋ Pasang Lowongan Baru</a>
    </div>

    <section class="jm-stats">
        <article class="jm-stat"><small>Total Lowongan</small><strong>{{ number_format($counts['all'],0,',','.') }}</strong></article>
        <article class="jm-stat"><small>Lowongan Aktif</small><strong>{{ number_format($counts['active'],0,',','.') }}</strong></article>
        <article class="jm-stat"><small>Menunggu Verifikasi</small><strong>{{ number_format($counts['pending'],0,',','.') }}</strong></article>
        <article class="jm-stat"><small>Draf &amp; Selesai</small><strong>{{ number_format($counts['draft']+$counts['closed'],0,',','.') }}</strong></article>
    </section>

    <section class="jm-panel">
        <div class="jm-tabs">
            @foreach(['all'=>'Semua','active'=>'Aktif','pending'=>'Menunggu Verifikasi','draft'=>'Draf','closed'=>'Selesai / Nonaktif'] as $key=>$label)
                <button type="button" class="{{ $filter===$key?'active':'' }}" wire:click="setFilter('{{ $key }}')">{{ $label }} <span>{{ $counts[$key] }}</span></button>
            @endforeach
        </div>
        <div class="jm-tools"><input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama posisi atau lokasi pekerjaan..."></div>
    </section>

    <section class="jm-list">
        @forelse($jobs as $job)
            @php
                $statusLabel = $job->status === 'PUBLISHED' ? 'Dipublikasikan' : str_replace('_',' ',$job->status);
                $contract = $job->employment_type === 'CONTRACT' || str_contains(strtoupper((string)$job->job_type),'KONTRAK');
                $employmentLabel = $contract ? 'Karyawan Kontrak' : (($job->employment_type === 'PERMANENT' || str_contains(strtoupper((string)$job->job_type),'TETAP')) ? 'Karyawan Tetap' : ($job->job_type ?: 'Jenis kerja belum diatur'));
            @endphp
            <article class="jm-card" wire:key="company-job-management-{{ $job->id_job }}">
                <div>
                    <span class="jm-tag {{ $job->status==='PUBLISHED'?'':'gray' }}">{{ $statusLabel }}</span>
                    <h3>{{ $job->title }}</h3>
                    <div class="jm-meta">
                        <span>▦ {{ $job->category_name ?: 'Kategori belum diatur' }}</span>
                        <span>⌖ {{ $job->location ?: 'Lokasi belum diisi' }}</span>
                        <span>Rp {{ number_format((float)$job->salary_min,0,',','.') }} – Rp {{ number_format((float)$job->salary_max,0,',','.') }} / bulan</span>
                        <span>♙ {{ number_format((int)$job->applicants_count,0,',','.') }} pelamar</span>
                        <span>⌁ Batas: {{ $job->deadline ? \Carbon\Carbon::parse($job->deadline)->translatedFormat('d M Y') : 'Tidak ditentukan' }}</span>
                    </div>
                    <div class="jm-sub">
                        <span>{{ $employmentLabel }}@if($contract && $job->contract_duration) · {{ $job->contract_duration }}@endif</span>
                        <span>Baru: {{ $job->submitted_count }}</span>
                        <span>Ditinjau: {{ $job->reviewing_count }}</span>
                        <span>Diterima: {{ $job->accepted_count }}</span>
                    </div>
                </div>
                <div class="jm-actions">
                    <a class="jm-action dark" href="{{ route('company.applicants.index',['job'=>$job->id_job]) }}" wire:navigate>Lihat &amp; Verifikasi Pelamar ({{ $job->applicants_count }})</a>
                </div>
            </article>
        @empty
            <div class="jm-empty"><strong>Belum ada lowongan pada kategori ini.</strong><br>Gunakan tombol Pasang Lowongan Baru untuk membuat posisi pekerjaan.</div>
        @endforelse
    </section>
    <div class="jm-pagination">{{ $jobs->links() }}</div>
</div>
