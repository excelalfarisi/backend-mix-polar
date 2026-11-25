<div class="polar-portfolio-result">
    <style>
        .pr-wrap{max-width:1200px;margin:0 auto;padding:2px 0 32px;color:#102b45}
        .pr-breadcrumb{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;color:#53657b;font-size:11px;margin-bottom:16px}
        .pr-back{display:inline-flex;align-items:center;gap:8px;border-radius:9px;background:#edf3ff;padding:10px 13px;text-decoration:none;color:#102b45;font-weight:750}
        .pr-hero{border-radius:16px;padding:28px;background:linear-gradient(105deg,#e2fbf8,#d9f5f4 58%,#c7f4ed);border:1px solid #d5f1ed;margin-bottom:20px}
        .pr-success-icon{width:58px;height:58px;border-radius:17px;background:#087f73;color:white;display:grid;place-items:center;font-size:30px;box-shadow:0 5px 13px rgba(0,90,80,.18);margin-bottom:16px}
        .pr-badges{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
        .pr-badge{border-radius:99px;padding:6px 10px;background:#93eee0;color:#006d65;font-size:10px;font-weight:850}
        .pr-badge-dark{background:#102b45;color:#fff}
        .pr-hero h1{font-size:clamp(23px,3vw,34px);letter-spacing:-.6px;margin:0 0 9px;line-height:1.2;color:#102b45}
        .pr-hero p{font-size:13px;line-height:1.7;color:#47596e;margin:0;max-width:880px}
        .pr-meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:20px;background:rgba(255,255,255,.82);border-radius:12px;padding:13px}
        .pr-meta small{display:block;font-size:9px;color:#65748a;font-weight:800;text-transform:uppercase;letter-spacing:.4px}
        .pr-meta strong{display:block;color:#102b45;font-size:12px;margin-top:5px;overflow-wrap:anywhere}
        .pr-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(250px,.8fr);gap:18px;align-items:start}
        .pr-card{background:#fff;border:1px solid #e8edf5;border-radius:15px;padding:20px;box-shadow:0 4px 15px rgba(15,35,65,.04);margin-bottom:15px}
        .pr-card h2{font-size:17px;margin:0 0 14px}
        .pr-cover{display:block;width:100%;max-height:350px;object-fit:cover;border-radius:11px;background:#eef3ff}
        .pr-cover-empty{height:210px;border-radius:11px;background:linear-gradient(130deg,#102b45,#0d9488);display:grid;place-items:center;color:white;font-weight:800;text-align:center;padding:20px}
        .pr-identity{background:#eef3ff;border-radius:11px;padding:14px;display:flex;gap:12px;align-items:center}
        .pr-avatar{width:48px;height:48px;display:grid;place-items:center;border-radius:12px;background:#102b45;color:#fff;font-weight:850}
        .pr-identity strong{display:block;font-size:13px}.pr-identity small{display:block;color:#66758a;font-size:10px;margin-top:4px}
        .pr-callout{padding:13px;border-radius:10px;background:#f0f6ff;color:#53657b;font-size:11px;line-height:1.65}
        .pr-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:16px}
        .pr-button{display:inline-flex;padding:11px 14px;border-radius:9px;text-decoration:none;font-size:11px;font-weight:800;background:#102b45;color:#fff}
        .pr-button-soft{background:#e8efff;color:#102b45}
        @media(max-width:850px){.pr-grid{grid-template-columns:1fr}.pr-meta{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:560px){.pr-hero{padding:20px}.pr-meta{grid-template-columns:1fr 1fr}}
    </style>
    <div class="pr-wrap">
        <div class="pr-breadcrumb"><span>Beranda › Menu &amp; Manajemen Akun › Kelola Portofolio Pribadi › Status Pengajuan</span><a class="pr-back" href="{{ route('student.account') }}">← Kembali ke Kelola Portofolio &amp; Profil</a></div>
        <section class="pr-hero">
            <div class="pr-success-icon">✓</div>
            <div class="pr-badges"><span class="pr-badge">{{ $resultType === 'updated' ? 'PEMBARUAN TERSIMPAN' : 'PENGAJUAN TERKIRIM' }}</span><span class="pr-badge pr-badge-dark">● Menunggu Review Dosen</span></div>
            <h1>{{ $resultType === 'updated' ? 'Pembaruan Portofolio Berhasil Diajukan' : 'Portofolio Berhasil Dikirim untuk Kurasi' }}</h1>
            <p>{{ $resultType === 'updated' ? 'Perubahan sudah tersimpan sebagai versi baru dan menunggu pemeriksaan dosen. Versi publik saat ini tetap aktif sampai pembaruan disetujui.' : 'Karya kamu sudah tersimpan di POLAR dan masuk antrean kurasi Dosen Pembimbing. Portofolio belum ditampilkan sebagai publik sebelum disetujui.' }}</p>
            <div class="pr-meta">
                <div><small>ID Portofolio</small><strong>#PRT-{{ str_pad((string) $portfolio['id_portfolio'], 5, '0', STR_PAD_LEFT) }}</strong></div>
                <div><small>Status</small><strong>{{ $resultType === 'updated' ? 'Menunggu Review Pembaruan' : 'Menunggu Kurasi' }}</strong></div>
                <div><small>Versi</small><strong>{{ $resultType === 'updated' ? 'v'.$versionNumber : 'Versi awal' }}</strong></div>
                <div><small>Tanggal Submit</small><strong>{{ \Illuminate\Support\Carbon::parse($submittedAt)->translatedFormat('d M Y, H:i') }} WIB</strong></div>
            </div>
        </section>

        <div class="pr-grid">
            <main>
                <section class="pr-card">
                    <h2>Ringkasan Proyek Portofolio yang Diajukan</h2>
                    @if($coverAvailable)
                        <img class="pr-cover" src="{{ $resultType === 'updated' && $revisionId ? route('student.portfolio.revision-thumbnail', ['portfolio' => $portfolio['id_portfolio'], 'revision' => $revisionId]) : route('student.portfolio.thumbnail', ['portfolio' => $portfolio['id_portfolio']]) }}" alt="Cover {{ $portfolio['title'] }}">
                    @else
                        <div class="pr-cover-empty">{{ $portfolio['title'] }}</div>
                    @endif
                    <h3 style="font-size:18px;margin:15px 0 6px">{{ $portfolio['title'] }}</h3>
                    <p style="font-size:11px;color:#64748b;line-height:1.7">{{ $portfolio['summary'] }}</p>
                    <div class="pr-callout"><strong>Kategori:</strong> {{ $portfolio['category'] }}<br><strong>Klien/Mitra:</strong> {{ $portfolio['client_name'] ?: 'Proyek Mandiri' }}<br><strong>Jenis:</strong> {{ $portfolio['execution_type'] }}<br><strong>Teknologi:</strong> {{ $portfolio['tech_stack'] }}</div>
                </section>
                <section class="pr-card">
                    <h2>Deliverables &amp; Tautan Berkas Terlampir</h2>
                    <div class="pr-callout">
                        @if(!empty($portfolio['figma_url']))<p><strong>Figma Prototype:</strong> <a href="{{ $portfolio['figma_url'] }}" target="_blank" rel="noopener">Buka prototype ↗</a></p>@endif
                        @if(!empty($portfolio['github_url']))<p><strong>Repository Source Code:</strong> <a href="{{ $portfolio['github_url'] }}" target="_blank" rel="noopener">Buka repository ↗</a></p>@endif
                        @if(!empty($portfolio['demo_url']))<p><strong>Live Demo:</strong> <a href="{{ $portfolio['demo_url'] }}" target="_blank" rel="noopener">Buka demo ↗</a></p>@endif
                        @if(!empty($portfolio['report_path']))<p><strong>Dokumen Laporan:</strong> <button type="button" class="pr-button pr-button-soft" wire:click="downloadReport">Unduh laporan PDF ↓</button></p>@endif
                        @if(empty($portfolio['figma_url']) && empty($portfolio['github_url']) && empty($portfolio['demo_url']) && empty($portfolio['report_path']))<p>Belum ada tautan atau dokumen tambahan pada pengajuan ini.</p>@endif
                    </div>
                </section>
            </main>
            <aside>
                <section class="pr-card">
                    <h2>Identitas Pemilik</h2>
                    <div class="pr-identity"><div class="pr-avatar">{{ collect(explode(' ', trim($student['name'])))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') ?: 'M' }}</div><div><strong>{{ $student['name'] }}</strong><small>NPM: {{ $student['student_number'] }}</small></div></div>
                </section>
                <section class="pr-card">
                    <h2>Langkah Berikutnya</h2>
                    <div class="pr-callout">Dosen pembimbing akan memeriksa kelengkapan karya, orisinalitas, dan bukti deliverables. Setelah disetujui, karya dapat tampil di profil publik POLAR.</div>
                    <div class="pr-actions"><a class="pr-button" href="{{ route('student.account') }}">Kembali ke Menu &amp; Akun</a><span class="pr-button pr-button-soft" aria-disabled="true" title="Tersedia setelah kurasi disetujui">Pratinjau Publik tersedia setelah kurasi</span></div>
                </section>
            </aside>
        </div>
    </div>
</div>
