<div class="client-page-stack polar-client-account-polish" wire:key="client-account-polish-root">
    @once
        <style>
            .polar-client-account-polish{display:grid;gap:20px;min-width:0;color:#102b45}
            .polar-client-account-polish .client-page-heading{align-items:flex-start;gap:18px;margin:0;padding:2px 0 4px}
            .polar-client-account-polish .client-page-heading h1{font-size:clamp(22px,2vw,28px);line-height:1.18;letter-spacing:-.7px;margin:7px 0 8px}
            .polar-client-account-polish .client-page-heading p{max-width:720px;font-size:12px;line-height:1.65}
            .polar-client-account-polish .client-page-heading>.client-btn{flex:0 0 auto;margin-top:20px}
            .pca-notice{padding:12px 15px;border:1px solid #b9eee1;border-radius:12px;background:#edfbf7;color:#087568;font-size:12px;line-height:1.5}
            .pca-tabs{display:flex;align-items:center;gap:7px;flex-wrap:wrap;padding:7px;background:#eaf0fb;border:1px solid #e0e8f5;border-radius:13px}
            .pca-tabs button{appearance:none;border:0;background:transparent;color:#52647a;border-radius:9px;padding:10px 13px;font-family:inherit;font-size:11px;font-weight:700;line-height:1.35;cursor:pointer;transition:background .15s,color .15s;min-height:38px}
            .pca-tabs button:hover{background:#fff;color:#102b45}
            .pca-tabs button.selected{background:#102b45;color:#fff;box-shadow:0 4px 10px #102b4520}
            .pca-layout{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:16px;align-items:start;min-width:0}
            .pca-main,.pca-side{display:grid;gap:15px;min-width:0;align-content:start}
            .pca-photo-card,.pca-content-card,.pca-side-card{background:#fff;border:1px solid #e3eaf3;border-radius:16px;box-shadow:0 7px 22px #102b4508}
            .pca-photo-card{display:grid;grid-template-columns:164px minmax(0,1fr);gap:23px;align-items:center;padding:23px;background:linear-gradient(115deg,#f1f7ff 0%,#fff 58%)}
            .pca-photo-visual{display:grid;justify-items:center;gap:9px;min-width:0}
            .pca-avatar-frame{width:124px;height:124px;padding:4px;border:1px solid #dce7f3;border-radius:50%;background:#fff;box-shadow:0 6px 18px #102b4518;position:relative}
            .pca-avatar{width:100%;height:100%;overflow:hidden;display:grid;place-items:center;border-radius:50%;background:#102b45;color:#fff;font-size:34px;font-weight:800;letter-spacing:.5px}
            .pca-avatar img{width:100%;height:100%;display:block;object-fit:cover;border-radius:50%}
            .pca-avatar .pca-avatar-fallback{width:100%;height:100%;display:grid;place-items:center}
            .pca-avatar [hidden]{display:none!important}
            .pca-photo-label{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border:1px solid #d8eee9;border-radius:999px;background:#effbf8;color:#087c70;font-size:9px;font-weight:800;letter-spacing:.35px}
            .pca-photo-copy{display:grid;gap:9px;min-width:0}
            .pca-kicker{color:#07877c;font-size:9px;font-weight:850;letter-spacing:.8px;text-transform:uppercase}
            .pca-photo-copy h2,.pca-content-card h2{margin:0;color:#102b45;font-size:17px;line-height:1.3;letter-spacing:-.25px}
            .pca-photo-copy p,.pca-content-card .pca-card-description{margin:0;color:#65758a;font-size:11px;line-height:1.65;max-width:620px}
            .pca-photo-specs{display:flex;gap:7px;flex-wrap:wrap}
            .pca-photo-specs span{display:inline-flex;align-items:center;padding:5px 8px;border-radius:7px;background:#edf3fb;color:#52677f;font-size:9px;font-weight:700}
            .pca-photo-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin-top:3px}
            .pca-file-input{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;clip-path:inset(50%)!important;white-space:nowrap!important;border:0!important}
            .pca-file-input:focus-visible+.pca-file-label{outline:3px solid #75d8cb;outline-offset:3px}
            .pca-file-label{display:inline-flex;align-items:center;justify-content:center;min-height:39px;padding:0 14px;border:1px solid #d9e4f0;border-radius:9px;background:#fff;color:#102b45;font-size:11px;font-weight:750;cursor:pointer;transition:background .15s,border-color .15s}
            .pca-file-label:hover{background:#f6f9fd;border-color:#b9cadd}
            .pca-save-photo{min-height:39px;padding:0 15px;border:0;border-radius:9px;background:#102b45;color:#fff;font-size:11px;font-weight:750;cursor:pointer;box-shadow:0 4px 10px #102b451a}
            .pca-save-photo:hover:not(:disabled){background:#174365}
            .pca-save-photo:disabled{opacity:.45;cursor:not-allowed;box-shadow:none}
            .pca-upload-hint{font-size:10px;color:#0b8175;font-weight:700}
            .pca-upload-error{display:block;color:#bf3434;font-size:10px;line-height:1.5}
            .pca-loading{font-size:10px;color:#61758c}
            .pca-content-card{padding:20px;display:grid;gap:16px}
            .pca-card-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-bottom:13px;border-bottom:1px solid #edf1f6}
            .pca-card-heading p{margin:5px 0 0;color:#718096;font-size:10px;line-height:1.55}
            .pca-card-tag{flex:0 0 auto;padding:6px 9px;border-radius:999px;background:#edf5ff;color:#3d638d;font-size:9px;font-weight:800}
            .pca-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
            .pca-field{display:grid;gap:6px;min-width:0;color:#52647a;font-size:10px;font-weight:750}
            .pca-field input,.pca-field textarea{width:100%;min-width:0;border:1px solid #dfe7f1;border-radius:9px;background:#fbfcff;color:#102b45;padding:11px 12px;font-family:inherit;font-size:11px;font-weight:400;line-height:1.45;outline:none;transition:border-color .15s,box-shadow .15s}
            .pca-field input:focus,.pca-field textarea:focus{border-color:#60bdb1;box-shadow:0 0 0 3px #0b9c8a16}
            .pca-field input[readonly]{background:#f3f6fb;color:#78869a}
            .pca-field textarea{resize:vertical;min-height:88px}
            .pca-field-wide{grid-column:1/-1}
            .pca-field-help{color:#8491a2;font-size:9px;font-weight:450;line-height:1.45}
            .pca-form-footer{display:flex;justify-content:flex-end;padding-top:2px}
            .pca-side-card{padding:17px;display:grid;gap:11px}
            .pca-side-card h3{margin:0;color:#102b45;font-size:13px;letter-spacing:-.1px}
            .pca-side-card p{margin:0;color:#68788c;font-size:10px;line-height:1.65}
            .pca-account-identity{display:flex;align-items:center;gap:11px;min-width:0}
            .pca-side-avatar{width:48px;height:48px;flex:0 0 48px;overflow:hidden;display:grid;place-items:center;border-radius:50%;background:#102b45;color:#fff;font-size:15px;font-weight:800}
            .pca-side-avatar img{width:100%;height:100%;display:block;object-fit:cover}.pca-side-avatar span{width:100%;height:100%;display:grid;place-items:center}.pca-side-avatar [hidden]{display:none!important}
            .pca-account-identity>div{display:grid;gap:4px;min-width:0}
            .pca-account-identity strong{overflow-wrap:anywhere;color:#102b45;font-size:11px}
            .pca-account-identity small{color:#718096;font-size:9px;line-height:1.4}
            .pca-status-pill{display:inline-flex;align-items:center;gap:6px;width:max-content;max-width:100%;padding:6px 9px;border-radius:999px;background:#eaf9f4;color:#087b6e;font-size:9px;font-weight:800}
            .pca-status-dot{width:6px;height:6px;border-radius:50%;background:#17ad88}
            .pca-side-list{display:grid;gap:9px;margin:0;padding:0;list-style:none}
            .pca-side-list li{display:flex;align-items:flex-start;gap:8px;color:#617187;font-size:10px;line-height:1.5}
            .pca-side-list li:before{content:"✓";display:grid;place-items:center;flex:0 0 16px;width:16px;height:16px;border-radius:50%;background:#e8f8f4;color:#078779;font-size:9px;font-weight:900}
            .pca-security-row{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:13px 0;border-bottom:1px solid #edf1f6}
            .pca-security-row:last-of-type{border-bottom:0}
            .pca-security-copy{display:grid;gap:4px;min-width:0}
            .pca-security-copy strong{font-size:11px;color:#273e58}
            .pca-security-copy small{font-size:9px;color:#77869a;line-height:1.5}
            .pca-security-row input[type=checkbox],.pca-payment-choice input{width:17px;height:17px;flex:0 0 auto;accent-color:#078b7e}
            .pca-payment-choice{display:flex;align-items:center;gap:11px;padding:13px;border:1px solid #e5ebf3;border-radius:11px;background:#fff;cursor:pointer}
            .pca-payment-choice:has(input:checked){border-color:#8fd7c8;background:#f1fbf8}
            .pca-payment-choice span{display:grid;gap:4px}
            .pca-payment-choice strong{color:#243c56;font-size:11px}
            .pca-payment-choice small{color:#7a8798;font-size:9px;line-height:1.45}
            .pca-refund-empty{display:grid;justify-items:center;gap:8px;padding:30px 18px;border:1px dashed #d9e3ef;border-radius:12px;background:#fbfcff;text-align:center}
            .pca-refund-empty strong{font-size:12px;color:#304760}
            .pca-refund-empty span{max-width:360px;color:#7b899b;font-size:10px;line-height:1.6}
            .pca-inline-note{padding:12px 13px;border-radius:10px;background:#f0f5fd;color:#5c6f86;font-size:10px;line-height:1.6}
            .polar-client-account-polish .client-btn{min-height:39px}
            @media(max-width:1080px){.pca-layout{grid-template-columns:minmax(0,1fr) 245px}.pca-photo-card{grid-template-columns:140px minmax(0,1fr);gap:18px;padding:19px}.pca-avatar-frame{width:112px;height:112px}}
            @media(max-width:820px){.pca-layout{grid-template-columns:1fr}.pca-side{grid-template-columns:repeat(2,minmax(0,1fr))}.pca-photo-card{grid-template-columns:130px minmax(0,1fr)}}
            @media(max-width:600px){.polar-client-account-polish .client-page-heading{display:grid}.polar-client-account-polish .client-page-heading>.client-btn{margin:0;width:100%}.pca-tabs{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:thin}.pca-tabs button{flex:0 0 auto;white-space:nowrap}.pca-photo-card{grid-template-columns:1fr;justify-items:center;text-align:center;padding:19px}.pca-photo-copy{justify-items:center}.pca-photo-copy p{max-width:440px}.pca-photo-actions{justify-content:center}.pca-content-card{padding:16px}.pca-card-heading{align-items:flex-start}.pca-form-grid{grid-template-columns:1fr}.pca-field-wide{grid-column:auto}.pca-side{grid-template-columns:1fr}}
        </style>
    @endonce

    @php
        $clientPhotoName = (string) ($client['pic_name'] ?? $picName ?? 'Klien POLAR');
        $clientPhotoInitials = collect(preg_split('/\s+/', trim($clientPhotoName)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $clientPhotoVersion = substr(sha1((string) ($client['photo'] ?? $client['photo_url'] ?? 'no-photo')), 0, 12);
    @endphp

    <div class="client-page-heading">
        <div>
            <span class="client-eyebrow">PORTAL KLIEN <i>•</i> PENGATURAN AKUN</span>
            <h1>Akun Mitra &amp; Pengaturan Kemitraan</h1>
            <p>Kelola identitas usaha, foto profil, keamanan akun, metode pembayaran, dan informasi pengembalian dana.</p>
        </div>
        <button type="button" class="client-btn client-btn-dark" wire:click="saveAccount" wire:loading.attr="disabled" wire:target="saveAccount">
            <x-polar-icon name="check"/> Simpan Perubahan
        </button>
    </div>

    @if($notice)
        <div class="pca-notice" role="status">{{ $notice }}</div>
    @endif

    <nav class="pca-tabs" aria-label="Pengaturan akun klien">
        <button type="button" class="{{ $activeTab === 'profile' ? 'selected' : '' }}" wire:click="setTab('profile')" aria-pressed="{{ $activeTab === 'profile' ? 'true' : 'false' }}">Informasi Pribadi &amp; Usaha</button>
        <button type="button" class="{{ $activeTab === 'security' ? 'selected' : '' }}" wire:click="setTab('security')" aria-pressed="{{ $activeTab === 'security' ? 'true' : 'false' }}">Akun &amp; Keamanan</button>
        <button type="button" class="{{ $activeTab === 'payment' ? 'selected' : '' }}" wire:click="setTab('payment')" aria-pressed="{{ $activeTab === 'payment' ? 'true' : 'false' }}">Metode Pembayaran</button>
        <button type="button" class="{{ $activeTab === 'refund' ? 'selected' : '' }}" wire:click="setTab('refund')" aria-pressed="{{ $activeTab === 'refund' ? 'true' : 'false' }}">Rekening Refund</button>
    </nav>

    <div class="pca-layout">
        <main class="pca-main">
            @if($activeTab === 'profile')
                <section class="pca-photo-card" aria-labelledby="pca-photo-title">
                    <div class="pca-photo-visual">
                        <div class="pca-avatar-frame">
                            <div class="pca-avatar" wire:key="client-photo-preview-{{ $clientPhotoVersion }}">
                                @if($profilePhotoUpload)
                                    <img src="{{ $profilePhotoUpload->temporaryUrl() }}" alt="Pratinjau foto profil baru">
                                @elseif(!empty($client['photo_url'] ?? null))
                                    <img src="{{ $client['photo_url'] }}" alt="Foto profil {{ $clientPhotoName }}" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                    <span class="pca-avatar-fallback" hidden>{{ $clientPhotoInitials ?: 'KL' }}</span>
                                @else
                                    <span class="pca-avatar-fallback">{{ $clientPhotoInitials ?: 'KL' }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="pca-photo-label"><span class="pca-status-dot"></span> FOTO PROFIL AKUN</span>
                    </div>

                    <div class="pca-photo-copy">
                        <span class="pca-kicker">Identitas yang terlihat oleh mitra</span>
                        <h2 id="pca-photo-title">Foto Profil Klien</h2>
                        <p>Gunakan foto yang jelas agar mahasiswa dan perusahaan mudah mengenali akun klien saat melihat pesanan, percakapan, dan profil publik.</p>
                        <div class="pca-photo-specs"><span>JPG · PNG · WEBP</span><span>Maksimal 4 MB</span><span>Rasio foto 1:1 disarankan</span></div>

                        <div class="pca-photo-actions">
                            <input id="pca-client-photo-input" class="pca-file-input" type="file" accept="image/jpeg,image/png,image/webp" wire:model="profilePhotoUpload">
                            <label for="pca-client-photo-input" class="pca-file-label">Pilih Foto</label>
                            <button type="button" class="pca-save-photo" wire:click="uploadProfilePhoto" wire:loading.attr="disabled" wire:target="profilePhotoUpload,uploadProfilePhoto" @disabled(!$profilePhotoUpload)>Simpan Foto Profil</button>
                        </div>

                        @if($profilePhotoUpload)
                            <small class="pca-upload-hint">Foto baru sudah dipilih. Periksa pratinjau, lalu simpan.</small>
                        @endif
                        @error('profilePhotoUpload')<small class="pca-upload-error">{{ $message }}</small>@enderror
                        <small class="pca-loading" wire:loading wire:target="profilePhotoUpload,uploadProfilePhoto">Memproses foto profil...</small>
                    </div>
                </section>

                <section class="pca-content-card">
                    <div class="pca-card-heading">
                        <div>
                            <h2>Identitas Penanggung Jawab &amp; Usaha</h2>
                            <p>Pastikan nama usaha dan PIC sesuai dengan informasi yang digunakan saat berkomunikasi di POLAR.</p>
                        </div>
                        <span class="pca-card-tag">Profil Klien</span>
                    </div>
                    <div class="pca-form-grid">
                        <label class="pca-field">Nama Entitas Usaha
                            <input type="text" wire:model="businessName" placeholder="Nama usaha / perusahaan" autocomplete="organization">
                            @error('businessName')<small class="pca-upload-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="pca-field">Nama Lengkap PIC
                            <input type="text" wire:model="picName" placeholder="Nama penanggung jawab" autocomplete="name">
                            @error('picName')<small class="pca-upload-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="pca-field">Email Terdaftar
                            <input type="email" value="{{ $email }}" readonly>
                            <small class="pca-field-help">Perubahan email memerlukan proses verifikasi terpisah.</small>
                        </label>
                        <label class="pca-field">Nomor Telepon / WhatsApp
                            <input type="tel" wire:model="phone" placeholder="08xxxxxxxxxx" autocomplete="tel">
                        </label>
                        <label class="pca-field pca-field-wide">Alamat Usaha <span class="pca-field-help">Opsional</span>
                            <textarea wire:model="address" rows="3" placeholder="Alamat kantor atau usaha"></textarea>
                        </label>
                    </div>
                    <div class="pca-form-footer"><button type="button" class="client-btn client-btn-dark" wire:click="saveAccount" wire:loading.attr="disabled" wire:target="saveAccount">Simpan Identitas Usaha</button></div>
                </section>
            @elseif($activeTab === 'security')
                <section class="pca-content-card">
                    <div class="pca-card-heading"><div><h2>Keamanan Akun &amp; Preferensi</h2><p>Atur jenis pemberitahuan dan preferensi keamanan akun klien.</p></div><span class="pca-card-tag">Keamanan</span></div>
                    <label class="pca-security-row"><span class="pca-security-copy"><strong>Preferensi Autentikasi Dua Langkah</strong><small>Mencatat preferensi verifikasi tambahan pada akun. Ini belum mengaktifkan OTP otomatis.</small></span><input type="checkbox" wire:model="twoFactor"></label>
                    <label class="pca-security-row"><span class="pca-security-copy"><strong>Pemberitahuan Transaksi</strong><small>Informasi pembayaran, pengembalian dana, dan status pesanan.</small></span><input type="checkbox" wire:model="notifyTransactions"></label>
                    <label class="pca-security-row"><span class="pca-security-copy"><strong>Pembaruan Proyek</strong><small>Informasi progres pekerjaan, revisi, dan hasil yang dikirim mahasiswa.</small></span><input type="checkbox" wire:model="notifyMilestones"></label>
                    <div class="pca-inline-note">Pengelolaan sesi login dan autentikasi OTP multi-perangkat belum diaktifkan sebagai fitur keamanan penuh.</div>
                    <div class="pca-form-footer"><button type="button" class="client-btn client-btn-dark" wire:click="saveAccount">Simpan Pengaturan</button></div>
                </section>
            @elseif($activeTab === 'payment')
                <section class="pca-content-card">
                    <div class="pca-card-heading"><div><h2>Metode Pembayaran</h2><p>Pilih preferensi metode yang akan ditampilkan ketika membuat pembayaran pesanan.</p></div><span class="pca-card-tag">Pembayaran</span></div>
                    <label class="pca-payment-choice"><input type="radio" wire:model="paymentMethod" value="BNI_VA"><span><strong>BNI Virtual Account</strong><small>Metode transfer melalui nomor virtual account.</small></span></label>
                    <label class="pca-payment-choice"><input type="radio" wire:model="paymentMethod" value="QRIS"><span><strong>QRIS</strong><small>Pembayaran menggunakan kode QR apabila tersedia pada gateway.</small></span></label>
                    <label class="pca-payment-choice"><input type="radio" wire:model="paymentMethod" value="BANK_TRANSFER"><span><strong>Transfer Bank</strong><small>Konfirmasi mengikuti instruksi resmi pada detail transaksi.</small></span></label>
                    <div class="pca-inline-note">Pilihan ini menyimpan preferensi metode saja. Status pembayaran tetap ditentukan oleh konfirmasi gateway atau petugas berwenang. Nomor rekening yang disimpan di bawah ini hanya menjadi referensi pembayaran dan tidak akan didebit otomatis oleh POLAR.</div>
                    <div class="pca-form-footer"><button type="button" class="client-btn client-btn-dark" wire:click="saveAccount">Simpan Metode Pembayaran</button></div>
                </section>
                @include('livewire.shared.financial-account-manager')
            @else
                @include('livewire.shared.financial-account-manager')
            @endif
        </main>

        <aside class="pca-side">
            <section class="pca-side-card">
                <h3>Ringkasan Akun Klien</h3>
                <div class="pca-account-identity">
                    <div class="pca-side-avatar">
                        @if(!empty($client['photo_url'] ?? null))
                            <img src="{{ $client['photo_url'] }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                            <span hidden>{{ $clientPhotoInitials ?? 'KL' }}</span>
                        @else
                            <span>{{ $clientPhotoInitials ?? 'KL' }}</span>
                        @endif
                    </div>
                    <div><strong>{{ ($client['name'] ?? $businessName) ?: 'Akun Klien POLAR' }}</strong><small>{{ ($client['pic_name'] ?? $picName) ?: 'Penanggung jawab akun' }}</small></div>
                </div>
                <span class="pca-status-pill"><span class="pca-status-dot"></span> Terhubung ke akun POLAR</span>
                <p>Foto profil ini mewakili akun klien. Foto akan digunakan pada area percakapan dan interaksi dengan stakeholder lain.</p>
            </section>
            <section class="pca-side-card">
                <h3>Tips Foto Profil</h3>
                <ul class="pca-side-list">
                    <li>Gunakan foto wajah atau foto PIC yang mudah dikenali.</li>
                    <li>Pastikan wajah berada di tengah karena foto ditampilkan berbentuk lingkaran.</li>
                    <li>Gunakan gambar yang jelas dan tidak terlalu gelap.</li>
                </ul>
            </section>
            <section class="pca-side-card" id="support">
                <h3>Butuh Bantuan?</h3>
                <p>Hubungi tim pendamping jika ada kendala perubahan identitas, akun, atau transaksi.</p>
                <a class="client-btn client-btn-dark client-btn-block" href="{{ route('client.support') }}" wire:navigate>Hubungi Pendamping Mitra</a>
            </section>
        </aside>
    </div>
</div>
