<div class="company-module-page">
    <style>
        .cm-stack{display:grid;gap:18px}.cm-crumb{display:flex;align-items:center;gap:8px;color:#7a8798;font-size:11px;margin-bottom:3px}.cm-hero{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:25px;background:linear-gradient(110deg,#fff,#e8fbf7);border:1px solid #e7edf5;border-radius:15px}.cm-hero-copy{display:flex;align-items:flex-start;gap:15px}.cm-icon{width:48px;height:48px;border-radius:13px;background:#102d47;color:#fff;display:grid;place-items:center;flex:none}.cm-icon svg{width:22px;height:22px}.cm-eyebrow{font-size:10px;font-weight:850;letter-spacing:.7px;color:#007b75;text-transform:uppercase;margin-bottom:5px}.cm-hero h1{font-size:22px;color:#102b45;margin:0 0 7px;letter-spacing:-.4px}.cm-hero p{font-size:12px;line-height:1.65;color:#657286;margin:0;max-width:700px}.cm-status{display:inline-flex;align-items:center;padding:8px 11px;border-radius:99px;background:#edf2fb;color:#53647a;font-size:10px;font-weight:800;white-space:nowrap}.cm-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.cm-stat{padding:17px 18px;background:#fff;border:1px solid #e9edf5;border-radius:13px}.cm-stat span{font-size:11px;color:#68778b}.cm-stat strong{display:block;font-size:25px;color:#102b45;margin-top:5px}.cm-body{background:#fff;border:1px solid #e9edf5;border-radius:14px;padding:20px}.cm-body h2{font-size:15px;color:#102b45;margin:0 0 12px}.cm-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.cm-list-item{background:#f0f4ff;border-radius:10px;padding:13px;color:#42536a;font-size:11px;line-height:1.6}.cm-list-item b{display:block;color:#102b45;margin-bottom:4px}.cm-return{display:inline-flex;align-items:center;gap:8px;margin-top:4px;padding:10px 14px;border-radius:9px;background:#102d47;color:#fff;text-decoration:none;font-size:11px;font-weight:800}.cm-note{margin-top:12px;padding:12px;border-radius:9px;background:#f7f9fd;color:#718096;font-size:10px;line-height:1.6}@media(max-width:750px){.cm-hero{align-items:flex-start;flex-direction:column}.cm-stats{grid-template-columns:1fr 1fr}.cm-list{grid-template-columns:1fr}}@media(max-width:480px){.cm-stats{grid-template-columns:1fr}.cm-hero{padding:18px}.cm-body{padding:16px}}
    </style>

    <div class="cm-stack">
        <div class="cm-crumb"><a href="{{ route('company.dashboard') }}" style="color:inherit;text-decoration:none">Beranda</a><span>›</span><strong style="color:#102b45">{{ $module['title'] }}</strong></div>

        <section class="cm-hero">
            <div class="cm-hero-copy">
                <span class="cm-icon"><x-polar-icon :name="$module['icon']"/></span>
                <div>
                    <div class="cm-eyebrow">{{ $module['eyebrow'] }} · {{ $companyData['name'] }}</div>
                    <h1>{{ $module['title'] }}</h1>
                    <p>{{ $module['description'] }}</p>
                </div>
            </div>
            <span class="cm-status">{{ $module['status'] }}</span>
        </section>

        <section class="cm-stats" aria-label="Ringkasan perusahaan">
            <article class="cm-stat"><span>Total lowongan perusahaan</span><strong>{{ number_format($jobsCount, 0, ',', '.') }}</strong></article>
            <article class="cm-stat"><span>Total lamaran mahasiswa</span><strong>{{ number_format($applicationsCount, 0, ',', '.') }}</strong></article>
        </section>

        <section class="cm-body">
            <h2>Ruang lingkup modul</h2>
            <div class="cm-list">
                @foreach($module['details'] as $index => $detail)
                    <div class="cm-list-item"><b>{{ sprintf('%02d', $index + 1) }}</b>{{ $detail }}</div>
                @endforeach
            </div>
            <div class="cm-note">Halaman navigasi ini sudah aktif dan terhubung dengan akun perusahaan. Fitur operasional pada modul ini akan dilanjutkan mengikuti desain Figma masing-masing; belum ada tombol yang mengaku menjalankan proses yang belum tersedia.</div>
            <a class="cm-return" href="{{ route('company.dashboard') }}">← Kembali ke Beranda Perusahaan</a>
        </section>
    </div>
</div>
