<div class="public-card" style="max-width:900px;margin:0 auto">
    <div class="public-profile-head">
        <span class="public-avatar" style="width:104px;height:104px;border-radius:50%;overflow:hidden;flex:none" aria-label="Foto profil {{ $profile['name'] }}">
            @if(!empty($profile['photo_url']))
                <img src="{{ $profile['photo_url'] }}" alt="Foto profil {{ $profile['name'] }}" style="display:block;width:100%;height:100%;object-fit:{{ ($profile['role'] ?? '') === 'COMPANY' && !empty($profile['organization_logo_url']) ? 'contain' : 'cover' }};background:#fff" onerror="this.style.display='none';const fallback=this.nextElementSibling;if(fallback){fallback.hidden=false;fallback.style.display='grid';}">
                <span class="public-avatar-fallback" hidden>{{ $profile['initials'] }}</span>
            @else
                {{ $profile['initials'] }}
            @endif
        </span>
        <div style="min-width:0">
            <span class="public-kicker">{{ $profile['role_label'] }}</span>
            <h1 class="public-title">{{ $profile['name'] }}</h1>
            <p class="public-muted" style="margin:0">{{ $profile['subtitle'] }}</p>
            @if(!empty($profile['joined_at']))
                <small class="public-muted">Bergabung {{ \Carbon\Carbon::parse($profile['joined_at'])->translatedFormat('F Y') }}</small>
            @endif
        </div>
    </div>

    <section class="public-section">
        <h2>Tentang Akun</h2>
        <p class="public-muted">{{ $profile['description'] }}</p>
    </section>

    @if(($profile['role'] ?? '') === 'COMPANY')
        <section class="public-section">
            <h2>Informasi Perusahaan</h2>
            <div class="public-grid">
                <div class="public-stat"><small>Nama perusahaan</small><strong style="font-size:15px">{{ $profile['organization'] ?: '—' }}</strong></div>
                @if(!empty($profile['pic_photo_url']))
                    <div class="public-stat" style="display:flex;align-items:center;gap:12px">
                        <img src="{{ $profile['pic_photo_url'] }}" alt="Foto PIC {{ $profile['pic_name'] }}" style="width:44px;height:44px;flex:none;border-radius:50%;object-fit:cover" onerror="this.hidden=true">
                        <span><small>Foto PIC / HRD</small><strong style="display:block;font-size:13px">{{ $profile['pic_name'] ?: 'Pengelola akun' }}</strong></span>
                    </div>
                @endif
                <div class="public-stat"><small>Lokasi</small><strong style="font-size:15px">{{ $profile['address'] ?: 'Belum dicantumkan' }}</strong></div>
                <div class="public-stat"><small>Email akun</small><strong style="font-size:14px;overflow-wrap:anywhere">{{ $profile['email'] ?? '—' }}</strong></div>
                <div class="public-stat"><small>Nomor telepon</small><strong style="font-size:15px">{{ $profile['phone'] ?? '—' }}</strong></div>
                @if($profile['pic_name'] !== '')
                    <div class="public-stat"><small>Penanggung jawab akun</small><strong style="font-size:15px">{{ $profile['pic_name'] }}</strong></div>
                @endif
                @if($profile['pic_title'] !== '')
                    <div class="public-stat"><small>Jabatan</small><strong style="font-size:15px">{{ $profile['pic_title'] }}</strong></div>
                @endif
                @if($profile['department'] !== '')
                    <div class="public-stat"><small>Departemen</small><strong style="font-size:15px">{{ $profile['department'] }}</strong></div>
                @endif
                @if($profile['website'] !== '')
                    <div class="public-stat"><small>Website</small><strong style="font-size:15px"><a href="{{ str_starts_with($profile['website'], 'http') ? $profile['website'] : 'https://'.$profile['website'] }}" target="_blank" rel="noopener noreferrer" style="color:#008b80">Kunjungi website ↗</a></strong></div>
                @endif
            </div>
        </section>

        <section class="public-section">
            <h2>Dokumen Legalitas Perusahaan</h2>
            @if(!empty($profile['legal_documents']))
                <div class="public-legal-list">
                    @foreach($profile['legal_documents'] as $document)
                        <article class="public-legal-row">
                            <span class="public-legal-file">PDF</span>
                            <span class="public-legal-copy">
                                <strong>{{ $document['type'] }}</strong>
                                <small>{{ $document['number'] ?: 'Nomor dokumen tidak dicantumkan' }}</small>
                                @if(!empty($document['valid_until']))
                                    <small>Berlaku sampai {{ \Carbon\Carbon::parse($document['valid_until'])->translatedFormat('d M Y') }}</small>
                                @endif
                            </span>
                            <a href="{{ $document['url'] }}" target="_blank" rel="noopener noreferrer">Lihat PDF ↗</a>
                        </article>
                    @endforeach
                </div>
                <p class="public-muted" style="margin:10px 0 0">Dokumen dapat dibuka oleh akun mahasiswa, perusahaan, dan klien POLAR yang sudah masuk.</p>
            @else
                <div class="public-empty">Perusahaan belum mengunggah dokumen legalitas.</div>
            @endif
        </section>
    @else
        <section class="public-section">
            <h2>Informasi Klien</h2>
            <div class="public-grid">
                <div class="public-stat"><small>Nama klien / usaha</small><strong style="font-size:15px">{{ $profile['organization'] ?: '—' }}</strong></div>
                <div class="public-stat"><small>Penanggung jawab (PIC)</small><strong style="font-size:15px">{{ $profile['pic_name'] ?: 'Belum dicantumkan' }}</strong></div>
                <div class="public-stat"><small>Email akun</small><strong style="font-size:14px;overflow-wrap:anywhere">{{ $profile['email'] ?: 'Belum dicantumkan' }}</strong></div>
                <div class="public-stat"><small>Nomor telepon</small><strong style="font-size:15px">{{ $profile['phone'] ?: 'Belum dicantumkan' }}</strong></div>
                <div class="public-stat"><small>Alamat</small><strong style="font-size:15px">{{ $profile['address'] ?: 'Belum dicantumkan' }}</strong></div>
            </div>
            <p class="public-muted" style="margin:12px 0 0">Informasi ini mengikuti data yang tersimpan pada menu Akun klien. Pengaturan keamanan dan pembayaran tidak ditampilkan pada profil publik.</p>
        </section>
    @endif

    <div style="display:flex;justify-content:flex-end;margin-top:24px">
        <a class="back" href="javascript:history.back()" style="display:inline-flex;align-items:center;gap:8px;text-decoration:none">Kembali</a>
    </div>
</div>
