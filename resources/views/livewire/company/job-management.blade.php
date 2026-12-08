<div class="jm-page">
    @if (session()->has('company-notice'))<div class="jm-revision-note" style="border-color:#bce9de;background:#effcf8;color:#126d60"><strong>Berhasil</strong>{{ session('company-notice') }}</div>@endif
    @if (session()->has('company-error'))<div class="jm-revision-note" style="border-color:#f3c3c3;background:#fff3f3;color:#a33"><strong>Belum dapat diproses</strong>{{ session('company-error') }}</div>@endif
    <style>
        .jm-page{display:grid;gap:16px;color:#102b45}.jm-hero,.jm-panel,.jm-card,.jm-stat{background:#fff;border:1px solid #e7edf5;border-radius:14px}.jm-hero{padding:22px 24px;display:flex;justify-content:space-between;align-items:center;gap:16px;background:linear-gradient(110deg,#fff 0%,#fff 55%,#e8fbf7 100%)}.jm-crumb{font-size:10px;color:#7a8798;margin-bottom:8px}.jm-hero h1{font-size:21px;margin:0 0 6px;color:#102b45}.jm-hero p{font-size:11px;line-height:1.6;color:#667387;margin:0}.jm-primary{display:inline-flex;align-items:center;gap:8px;text-decoration:none;border:0;background:#071e34;color:#fff;border-radius:9px;padding:11px 14px;font-size:10px;font-weight:850;white-space:nowrap}.jm-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.jm-stat{padding:14px 16px}.jm-stat small{font-size:10px;color:#718096}.jm-stat strong{display:block;margin-top:5px;font-size:23px;color:#102b45}.jm-panel{padding:14px 15px}.jm-tabs{display:flex;gap:6px;flex-wrap:wrap}.jm-tabs button{border:0;border-radius:8px;background:#eff3fc;color:#627188;padding:8px 11px;font-size:10px;font-weight:800}.jm-tabs button.active{background:#102b45;color:#fff}.jm-tools{display:flex;gap:9px;margin-top:12px}.jm-tools input{width:100%;background:#eff4ff;border:1px solid transparent;border-radius:8px;padding:10px 12px;font-size:11px;outline:none}.jm-tools input:focus{border-color:#7bd9ce}.jm-list{display:grid;gap:11px}.jm-card{padding:16px 17px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px}.jm-card h3{font-size:13px;margin:7px 0 8px;color:#102b45}.jm-meta{display:flex;flex-wrap:wrap;gap:7px 14px;color:#68778b;font-size:10px}.jm-tag{display:inline-flex;align-items:center;padding:5px 8px;border-radius:99px;background:#d9f8f1;color:#00766e;font-size:9px;font-weight:850}.jm-tag.gray{background:#edf2fa;color:#64748b}.jm-tag.orange{background:#ffead9;color:#995b1c}.jm-sub{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}.jm-sub span{padding:5px 7px;border-radius:5px;background:#eff4ff;color:#56667c;font-size:9px}.jm-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap}.jm-action{display:inline-flex;align-items:center;text-decoration:none;border-radius:8px;padding:9px 11px;font-size:10px;font-weight:850;background:#e2edff;color:#193651;white-space:nowrap}.jm-action.dark{background:#087f76;color:#fff}.jm-empty{padding:34px;text-align:center;border:1px dashed #cdd8e6;border-radius:13px;background:#fff;color:#758297;font-size:11px}.jm-pagination{padding:5px 2px}@media(max-width:850px){.jm-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.jm-hero{align-items:flex-start;flex-direction:column}.jm-card{grid-template-columns:1fr}.jm-actions{justify-content:flex-start}}@media(max-width:500px){.jm-stats{grid-template-columns:1fr 1fr}.jm-stat{padding:12px}.jm-hero{padding:17px}.jm-card{padding:14px}}

        .jm-company-brand{display:flex;align-items:center;gap:10px;margin:0 0 10px;min-width:0}
        .jm-company-logo{position:relative;width:42px;height:42px;flex:none;display:grid;place-items:center;overflow:hidden;border:1px solid #e4ebf4;border-radius:10px;background:#fff}
        .jm-company-logo img{width:100%;height:100%;object-fit:contain;padding:3px;background:#fff}
        .jm-company-logo-fallback{display:none;position:absolute;inset:0;place-items:center;background:#e8f2ff;color:#102b45}
        .jm-company-logo:not(.has-logo) .jm-company-logo-fallback,.jm-company-logo.logo-missing .jm-company-logo-fallback{display:grid}
        .jm-company-brand>div{display:grid;gap:2px;min-width:0}.jm-company-brand strong{font-size:11px;color:#102b45;overflow-wrap:anywhere}.jm-company-brand small{font-size:9px;color:#718096}
        .jm-revision-note{margin-top:11px;padding:10px 12px;border:1px solid #f2d2a7;background:#fff8ed;border-radius:9px;color:#80551f;font-size:10px;line-height:1.55}.jm-revision-note strong{display:block;margin-bottom:3px;color:#8a4f0a}.jm-actions{max-width:100%}.jm-action.revision{background:#fff0dc;color:#8b4f0e;border:1px solid #f0d2a9}.jm-action{border:0;cursor:pointer;font-family:inherit}.jm-action.soft{background:#edf3fb;color:#29445f}.jm-action.warn{background:#fff0d8;color:#875313}.jm-action.danger{background:#fff0f0;color:#a33636}.jm-action.success{background:#e5f8f2;color:#087660}.jm-action:disabled{opacity:.55;cursor:not-allowed}.jm-modal-backdrop{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:18px;background:rgba(8,25,43,.48)}.jm-modal{width:min(100%,440px);padding:21px;background:#fff;border:1px solid #e3eaf2;border-radius:15px;box-shadow:0 20px 60px rgba(8,25,43,.22)}.jm-modal h2{margin:0 0 8px;font-size:17px;color:#102b45}.jm-modal p{margin:0;color:#617187;font-size:11px;line-height:1.65}.jm-modal-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:20px}.jm-modal-actions button{border:0;border-radius:8px;padding:10px 13px;font-size:10px;font-weight:850;cursor:pointer}.jm-modal-cancel{background:#edf2f8;color:#40556c}.jm-modal-confirm{background:#102b45;color:#fff}.jm-modal-confirm.danger{background:#b93838}@media(max-width:520px){.jm-modal-actions{flex-direction:column-reverse}.jm-modal-actions button{width:100%}}

    </style>

    <div class="jm-hero">
        <div>
            <div class="jm-crumb"><a href="{{ route('company.dashboard') }}" style="color:inherit;text-decoration:none">Beranda</a> › <strong style="color:#102b45">Manajemen Lowongan</strong></div>
            <div class="jm-company-brand">
                <span class="jm-company-logo {{ !empty($companyData['logo_url'] ?? null) ? 'has-logo' : '' }}">
                    @if (!empty($companyData['logo_url'] ?? null))
                        <img src="{{ $companyData['logo_url'] ?? '' }}" alt="Logo {{ $companyData['name'] ?? 'Perusahaan' }}" onerror="this.remove();this.parentElement.classList.add('logo-missing')">
                    @endif
                    <span class="jm-company-logo-fallback"><x-polar-icon name="building-2" size="20" /></span>
                </span>
                <div><strong>{{ $companyData['name'] ?? 'Perusahaan' }}</strong><small>Identitas perusahaan</small></div>
            </div>
            <h1>Manajemen Lowongan Pekerjaan</h1>
            <p>Kelola lowongan perusahaan, pantau jumlah pelamar, dan buka proses verifikasi kandidat pada setiap posisi.</p>
        </div>
        <a class="jm-primary" href="{{ route('company.jobs.create') }}" wire:navigate>＋ Pasang Lowongan Baru</a>
    </div>

    <section class="jm-stats">
        <article class="jm-stat"><small>Total Lowongan</small><strong>{{ number_format($counts['all'],0,',','.') }}</strong></article>
        <article class="jm-stat"><small>Lowongan Aktif</small><strong>{{ number_format($counts['active'],0,',','.') }}</strong></article>
        <article class="jm-stat"><small>Menunggu Verifikasi</small><strong>{{ number_format($counts['pending'],0,',','.') }}</strong></article>
        <article class="jm-stat"><small>Draf, Nonaktif &amp; Selesai</small><strong>{{ number_format($counts['draft']+$counts['closed'],0,',','.') }}</strong></article>
    </section>

    <section class="jm-panel">
        <div class="jm-tabs">
            @foreach(['all'=>'Semua','active'=>'Aktif','pending'=>'Menunggu Verifikasi','revision'=>'Perlu Perbaikan','draft'=>'Draf','closed'=>'Selesai / Nonaktif'] as $key=>$label)
                <button type="button" class="{{ $filter===$key?'active':'' }}" wire:click="setFilter('{{ $key }}')">{{ $label }} <span>{{ $counts[$key] }}</span></button>
            @endforeach
        </div>
        <div class="jm-tools"><input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama posisi atau lokasi pekerjaan..."></div>
    </section>

    <section class="jm-list">
        @forelse($jobs as $job)
            @php
                $reviewStatus = strtoupper((string) ($job->baak_review_status ?? ''));
                $jobStatus = strtoupper((string) ($job->status ?? ''));
                $closedStatuses = ['CLOSED', 'ARCHIVED', 'COMPLETED'];
                $displayStatus = in_array($jobStatus, $closedStatuses, true)
                    ? $jobStatus
                    : (($reviewStatus === 'REVISION_REQUESTED' || $jobStatus === 'REVISION_REQUESTED')
                        ? 'REVISION_REQUESTED'
                        : ($reviewStatus !== '' && $reviewStatus !== 'APPROVED' ? $reviewStatus : $jobStatus));
                $statusLabel = match ($displayStatus) {
                    'PUBLISHED' => 'Dipublikasikan',
                    'PENDING_VERIFICATION', 'PENDING', 'SUBMITTED', 'IN_REVIEW' => 'Menunggu Verifikasi',
                    'REVISION_REQUESTED' => 'Perlu Perbaikan',
                    'REJECTED' => 'Ditolak Permanen',
                    'CLOSED' => 'Nonaktif',
                    'ARCHIVED' => 'Diarsipkan',
                    'COMPLETED' => 'Selesai',
                    default => str_replace('_',' ',$displayStatus),
                };
                $deadlineExpired = $job->deadline && \Carbon\Carbon::parse($job->deadline)->lt(\Carbon\Carbon::today());
                $contract = $job->employment_type === 'CONTRACT' || str_contains(strtoupper((string)$job->job_type),'KONTRAK');
                $employmentLabel = $contract ? 'Karyawan Kontrak' : (($job->employment_type === 'PERMANENT' || str_contains(strtoupper((string)$job->job_type),'TETAP')) ? 'Karyawan Tetap' : ($job->job_type ?: 'Jenis kerja belum diatur'));
            @endphp
            <article class="jm-card" wire:key="company-job-management-{{ $job->id_job }}">
                <div>
                    <span class="jm-tag {{ $displayStatus==='PUBLISHED'?'':($displayStatus==='REVISION_REQUESTED'?'orange':'gray') }}">{{ $statusLabel }}</span>
                    <h3>{{ $job->title }}</h3>
                    <div class="jm-meta">
                        <span>▦ {{ $job->category_name ?: 'Kategori belum diatur' }}</span>
                        <span>⌖ {{ $job->location ?: 'Lokasi belum diisi' }}</span>
                        <span>Rp {{ number_format((float)$job->salary_min,0,',','.') }} – Rp {{ number_format((float)$job->salary_max,0,',','.') }} / bulan</span>
                        <span>♙ {{ number_format((int)$job->applicants_count,0,',','.') }} pelamar</span>
                        <span>⌁ Batas: {{ $job->deadline ? \Carbon\Carbon::parse($job->deadline)->translatedFormat('d M Y') : 'Tidak ditentukan' }}</span>
                    </div>
                    @if($displayStatus === 'REVISION_REQUESTED' && !empty($job->baak_review_note))
                        <div class="jm-revision-note"><strong>Catatan Admin — Perlu diperbaiki</strong>{{ $job->baak_review_note }}</div>
                    @endif
                    <div class="jm-sub">
                        <span>{{ $employmentLabel }}@if($contract && $job->contract_duration) · {{ $job->contract_duration }}@endif</span>
                        <span>Baru: {{ $job->submitted_count }}</span>
                        <span>Ditinjau: {{ $job->reviewing_count }}</span>
                        <span>Diterima: {{ $job->accepted_count }}</span>
                    </div>
                </div>
                <div class="jm-actions">
                    @if($displayStatus === 'REVISION_REQUESTED')
                        <a class="jm-action revision" href="{{ route('company.jobs.edit',['job'=>$job->id_job]) }}" wire:navigate>Perbaiki Lowongan</a>
                    @else
                        <a class="jm-action soft" href="{{ route('company.jobs.edit',['job'=>$job->id_job]) }}" wire:navigate>Edit Lowongan</a>
                    @endif
                    <a class="jm-action dark" href="{{ route('company.applicants.index',['job'=>$job->id_job]) }}" wire:navigate>Lihat Pelamar ({{ $job->applicants_count }})</a>
                    @if(!in_array($jobStatus, ['CLOSED', 'ARCHIVED', 'COMPLETED'], true))
                        <button type="button" class="jm-action warn" wire:click="requestJobAction({{ $job->id_job }}, 'deactivate')">Nonaktifkan</button>
                    @elseif($jobStatus === 'CLOSED' && !$deadlineExpired)
                        <button type="button" class="jm-action success" wire:click="requestJobAction({{ $job->id_job }}, 'activate')">Ajukan Aktivasi</button>
                    @endif
                    @if((int) $job->applicants_count === 0)
                        <button type="button" class="jm-action danger" wire:click="requestJobAction({{ $job->id_job }}, 'delete')">Hapus</button>
                    @else
                        <button type="button" class="jm-action danger" disabled title="Lowongan yang sudah memiliki lamaran tidak dapat dihapus">Hapus · Ada Pelamar</button>
                    @endif
                </div>
            </article>
        @empty
            <div class="jm-empty"><strong>Belum ada lowongan pada kategori ini.</strong><br>Gunakan tombol Pasang Lowongan Baru untuk membuat posisi pekerjaan.</div>
        @endforelse
    </section>
    <div class="jm-pagination">{{ $jobs->links() }}</div>

    @if($pendingJobId && $pendingAction)
        <div class="jm-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="jm-action-title">
            <div class="jm-modal">
                @if($pendingAction === 'delete')
                    <h2 id="jm-action-title">Hapus lowongan?</h2>
                    <p>Lowongan akan dihapus permanen dari POLAR. Penghapusan hanya diizinkan jika belum ada lamaran, agar riwayat seleksi mahasiswa tidak ikut hilang.</p>
                @elseif($pendingAction === 'deactivate')
                    <h2 id="jm-action-title">Nonaktifkan lowongan?</h2>
                    <p>Lowongan tidak lagi tampil pada daftar mahasiswa. Data lowongan dan riwayat lamaran yang sudah masuk tetap disimpan.</p>
                @else
                    <h2 id="jm-action-title">Ajukan aktivasi kembali?</h2>
                    <p>Lowongan akan dikirim ke antrean verifikasi Admin POLAR dan baru tampil kembali setelah disetujui.</p>
                @endif
                <div class="jm-modal-actions">
                    <button type="button" class="jm-modal-cancel" wire:click="cancelJobAction">Batal</button>
                    <button type="button" class="jm-modal-confirm {{ $pendingAction === 'delete' ? 'danger' : '' }}" wire:click="confirmJobAction" wire:loading.attr="disabled" wire:target="confirmJobAction">
                        <span wire:loading.remove wire:target="confirmJobAction">{{ $pendingAction === 'delete' ? 'Ya, Hapus' : ($pendingAction === 'deactivate' ? 'Ya, Nonaktifkan' : 'Kirim Pengajuan') }}</span>
                        <span wire:loading wire:target="confirmJobAction">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
