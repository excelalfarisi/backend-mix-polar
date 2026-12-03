<div class="cp-account-page">
    <section class="cp-account-card cp-account-pic-card">
        <div class="cp-account-card-heading">
            <div><h2>● Data PIC & Rekruter Kampus Utama</h2><p>Penanggung jawab operasional rekrutmen, studi independen, dan proyek vokasi POLAR.</p></div>
            <span class="cp-account-status {{ $securityData['email_verified'] ? 'verified' : 'pending' }}">{{ $securityData['email_verified'] ? '✓ Email Terverifikasi' : 'Verifikasi Email Belum Tercatat' }}</span>
        </div>
        <div class="cp-pic-preview">
            <div class="cp-pic-avatar">
                @if($picPhotoSource)
                    <img src="{{ $picPhotoSource }}" alt="Foto {{ $accountPicName }}" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                    <span hidden>{{ collect(explode(' ', trim($accountPicName)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') ?: 'PIC' }}</span>
                @else
                    <span>{{ collect(explode(' ', trim($accountPicName)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') ?: 'PIC' }}</span>
                @endif
            </div>
            <div class="cp-pic-summary"><h3>{{ $accountPicName ?: $companyData['pic_name'] }}</h3><div><span class="cp-pill-dark">Primary Contact</span><span class="cp-pill-light">Akun Perusahaan POLAR</span></div><p>{{ $accountTitle ?: 'Jabatan PIC belum diisi' }} · {{ $accountDepartment ?: 'Divisi belum diisi' }}</p><small>{{ $accountEmail }}</small></div>
            <label class="cp-secondary-button cp-photo-button">✎ Ganti Foto<input type="file" accept="image/png,image/jpeg,image/webp" wire:model="picPhotoUpload"></label>
        </div>
        @if($picPhotoUpload)<div class="cp-inline-hint">Foto baru dipilih. Klik Simpan Perubahan untuk menyimpan.</div>@endif
        @error('picPhotoUpload')<div class="cp-inline-hint" role="alert">{{ $message }}</div>@enderror
        <form wire:submit="saveAccountProfile" class="cp-account-form">
            <div class="cp-account-fields-grid">
                <label>Nama Lengkap PIC<input type="text" wire:model="accountPicName" required>@error('accountPicName')<small class="cp-field-error">{{ $message }}</small>@enderror</label>
                <label>Jabatan / Role Rekrutmen<input type="text" wire:model="accountTitle" placeholder="HR Talent Acquisition" required>@error('accountTitle')<small class="cp-field-error">{{ $message }}</small>@enderror</label>
                <label>Divisi / Unit Kerja Operasional<input type="text" wire:model="accountDepartment" placeholder="Human Capital Management"></label>
                <label>Email Resmi Korporat
                    <span class="cp-input-with-state"><input type="email" wire:model="accountEmail" required><small class="{{ $securityData['email_verified'] ? 'good' : 'muted' }}">{{ $securityData['email_verified'] ? '✓ Terverifikasi' : 'Belum diverifikasi' }}</small></span>
                    @error('accountEmail')<small class="cp-field-error">{{ $message }}</small>@enderror
                </label>
                <label>Nomor WhatsApp / HP Kerja<input type="text" wire:model="accountWhatsapp" placeholder="+62 812-xxxx-xxxx"></label>
                <label>Tautan Profil LinkedIn Rekruter<input type="url" wire:model="accountLinkedin" placeholder="https://linkedin.com/in/username">@error('accountLinkedin')<small class="cp-field-error">{{ $message }}</small>@enderror</label>
            </div>
            <div class="cp-account-form-actions"><span>Perubahan profil PIC tersimpan ke akun perusahaan yang sedang masuk.</span><button type="submit" class="cp-dark-button" wire:loading.attr="disabled" wire:target="saveAccountProfile">▣ Simpan Perubahan</button></div>
        </form>
    </section>

    <section class="cp-account-card">
        <div class="cp-account-card-heading"><div><h2>♣ Pengaturan Tim & Delegasi Kolaborator</h2><p>Daftar PIC dan akun perusahaan yang ditautkan untuk membantu proses rekrutmen.</p></div><span class="cp-account-status">{{ $collaborators->count() + 1 }} Anggota Terdaftar</span></div>
        <div class="cp-team-owner">
            <div class="cp-team-avatar owner">
                @if(!empty($companyData['pic_photo_url']))<img src="{{ $companyData['pic_photo_url'] }}" alt="Foto PIC" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ collect(explode(' ', trim($accountPicName)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') ?: 'PIC' }}</span>@else{{ collect(explode(' ', trim($accountPicName)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') ?: 'PIC' }}@endif
            </div>
            <div class="cp-team-main"><strong>{{ $accountPicName }}</strong><small>{{ $accountEmail }} · {{ $accountTitle }}</small></div>
            <span class="cp-permission-badge owner">PIC Utama</span>
            <span class="cp-team-access">Pengelola akun</span>
        </div>
        @forelse($collaborators as $member)
            <div class="cp-team-row" wire:key="company-collaborator-{{ $member->id_user }}">
                <div class="cp-team-avatar">{{ collect(explode(' ', trim($member->full_name)))->filter()->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('') }}</div>
                <div class="cp-team-main"><strong>{{ $member->full_name }}</strong><small>{{ $member->email }} · {{ $member->job_title }}</small></div>
                <span class="cp-permission-badge">{{ ['REVIEW_ONLY'=>'Review Berkas','RECRUITER'=>'Rekruter','MANAGER'=>'Manajer Tim'][$member->permission_level] ?? $member->permission_level }}</span>
                <button type="button" class="cp-remove-member" wire:click="removeCompanyCollaborator({{ $member->id_user }})" wire:confirm="Cabut tautan kolaborator ini dari perusahaan?">Hapus</button>
            </div>
        @empty
            <div class="cp-account-empty">Belum ada kolaborator tambahan. PIC utama tetap menjadi pengelola akun perusahaan.</div>
        @endforelse
        <form wire:submit="addCompanyCollaborator" class="cp-collaborator-form">
            <div><label>Email akun perusahaan POLAR<input type="email" wire:model="collaboratorEmail" placeholder="rekan@perusahaan.co.id" required>@error('collaboratorEmail')<small class="cp-field-error">{{ $message }}</small>@enderror</label></div>
            <div><label>Jabatan kolaborator<input type="text" wire:model="collaboratorTitle" placeholder="Reviewer Portofolio" required>@error('collaboratorTitle')<small class="cp-field-error">{{ $message }}</small>@enderror</label></div>
            <div><label>Label peran<select wire:model="collaboratorPermission"><option value="REVIEW_ONLY">Review Berkas</option><option value="RECRUITER">Rekruter</option><option value="MANAGER">Manajer Tim</option></select></label></div>
            <button type="submit" class="cp-secondary-button" wire:loading.attr="disabled" wire:target="addCompanyCollaborator">＋ Tambah Kolaborator</button>
        </form>
        <p class="cp-account-footnote">Kolaborator harus sudah memiliki akun dengan role COMPANY di POLAR. Data ini mencatat delegasi tim; pembatasan akses menu per kolaborator perlu diaktifkan terpisah sebelum penggunaan multi-admin.</p>
    </section>

    <section class="cp-account-card">
        <div class="cp-account-card-heading"><div><h2>♧ Preferensi Notifikasi & Kanal Komunikasi</h2><p>Atur saluran pemberitahuan aktivitas rekrutmen dan dokumen perusahaan.</p></div><span class="cp-live-label">● Preferensi Akun</span></div>
        <div class="cp-preference-list">
            <label class="cp-preference-row"><span class="cp-pref-icon">✉</span><span class="cp-pref-copy"><strong>Rekap Harian & Alert Berkas Urgent via Email Korporat</strong><small>Pengaturan preferensi ringkasan email. Pengiriman email otomatis bergantung pada konfigurasi mail server POLAR.</small></span><input type="checkbox" wire:model="notifyEmailDigest"></label>
            <label class="cp-preference-row"><span class="cp-pref-icon blue">♧</span><span class="cp-pref-copy"><strong>Push Notification Browser Web POLAR</strong><small>Notifikasi dalam portal POLAR ketika ada aktivitas penting pada akun perusahaan.</small></span><input type="checkbox" wire:model="notifyBrowserPush"></label>
            <label class="cp-preference-row"><span class="cp-pref-icon">▦</span><span class="cp-pref-copy"><strong>Sinkronisasi Kalender Wawancara</strong><small>Preferensi kalender untuk integrasi jadwal. Koneksi Google Calendar/Workspace belum diaktifkan pada project ini.</small></span><input type="checkbox" wire:model="notifyCalendarSync"></label>
        </div>
        <div class="cp-account-form-actions"><span>Preferensi tersimpan pada akun perusahaan ini.</span><button type="button" class="cp-dark-button" wire:click="saveAccountPreferences">▣ Simpan Preferensi</button></div>
    </section>

    <section class="cp-account-card">
        <div class="cp-account-card-heading">
            <div><h2>♧ Rekening Pembayaran &amp; Penerimaan Dana</h2><p>Kelola rekening perusahaan untuk referensi pembayaran dan tujuan pengembalian dana/refund.</p></div>
            <span class="cp-account-status verified">Aktif Otomatis</span>
        </div>
        @include('livewire.shared.financial-account-manager')
    </section>

</div>
