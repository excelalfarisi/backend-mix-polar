@php
    $securityScore = (int)$securityData['email_verified'] + (int)$securityData['two_factor_enabled'] + (int)!empty($securityData['password_changed_at']);
@endphp
<div class="cp-security-page">
    @if($securityNotice !== '')
        <div class="cp-security-alert {{ $securityNoticeType }}" role="status">{{ $securityNotice }}</div>
    @endif

    <div class="cp-security-grid">
        <div class="cp-security-main">
            <section class="cp-account-card">
                <div class="cp-account-card-heading"><div><h2>▣ Autentikasi & Kata Sandi Akun Mitra</h2><p>Kelola kredensial akses utama akun pengelola perusahaan.</p></div><span class="cp-account-status {{ $securityData['two_factor_enabled'] ? 'verified' : 'pending' }}">{{ $securityData['two_factor_enabled'] ? 'Authenticator Terverifikasi' : '2FA Belum Aktif' }}</span></div>
                <div class="cp-password-age"><span class="cp-security-icon">◷</span><div><strong>{{ $securityData['password_changed_at'] ? 'Kata sandi terakhir diperbarui '.\Carbon\Carbon::parse($securityData['password_changed_at'])->diffForHumans() : 'Riwayat pembaruan kata sandi belum tercatat' }}</strong><small>Gunakan kata sandi unik dan ganti secara berkala, terutama jika pernah dibagikan kepada pihak lain.</small></div></div>
                <form wire:submit="changeCompanyPassword" class="cp-security-form">
                    <label>Kata Sandi Saat Ini<input type="password" wire:model="currentPassword" autocomplete="current-password" required>@error('currentPassword')<small class="cp-field-error">{{ $message }}</small>@enderror</label>
                    <div class="cp-account-fields-grid">
                        <label>Kata Sandi Baru<input type="password" wire:model="newPassword" autocomplete="new-password" minlength="12" required><small class="cp-help-text">Minimal 12 karakter.</small>@error('newPassword')<small class="cp-field-error">{{ $message }}</small>@enderror</label>
                        <label>Konfirmasi Kata Sandi Baru<input type="password" wire:model="newPasswordConfirmation" autocomplete="new-password" minlength="12" required></label>
                    </div>
                    <div class="cp-security-actions"><button type="submit" class="cp-dark-button" wire:loading.attr="disabled" wire:target="changeCompanyPassword">⟳ Perbarui Kata Sandi</button><span wire:loading wire:target="changeCompanyPassword">Memperbarui...</span></div>
                </form>
            </section>

            <section class="cp-account-card">
                <div class="cp-account-card-heading"><div><h2>♙ Verifikasi Dua Langkah (2-Factor Authentication / 2FA)</h2><p>Tambahkan kode sekali pakai dari aplikasi authenticator untuk lapisan perlindungan tambahan.</p></div><span class="cp-account-status {{ $securityData['two_factor_enabled'] ? 'verified' : 'pending' }}">{{ $securityData['two_factor_enabled'] ? 'AUTHENTICATOR TERVERIFIKASI' : 'BELUM AKTIF' }}</span></div>
                @if($securityData['two_factor_enabled'])
                    <div class="cp-security-method active"><span class="cp-security-icon">▣</span><div><strong>Aplikasi Authenticator</strong><small>Authenticator berhasil diverifikasi sejak {{ \Carbon\Carbon::parse($securityData['two_factor_enabled_at'])->translatedFormat('d M Y, H:i') }} WIB.</small></div><span class="cp-state-good">● Terdaftar</span></div>
                    <div class="cp-recovery-info"><strong>Kode pemulihan tersimpan: {{ $securityData['recovery_codes_remaining'] }}</strong><small>Kode tersimpan dalam bentuk hash. Fitur pemakaian kode pemulihan memerlukan challenge 2FA pada proses login.</small></div><p class="cp-account-footnote">Authenticator sudah diverifikasi dan secret disimpan terenkripsi. Namun, autentikasi dua langkah belum menjadi challenge wajib saat login pada versi alur autentikasi project ini.</p>
                    @if(count($twoFactorRecoveryCodes))
                        <div class="cp-recovery-codes"><strong>Simpan kode pemulihan berikut sekarang</strong><div>@foreach($twoFactorRecoveryCodes as $code)<code>{{ $code }}</code>@endforeach</div><small>Kode ini hanya ditampilkan pada sesi saat ini. Salin ke tempat aman sebelum meninggalkan halaman.</small><button type="button" class="cp-secondary-button" onclick='navigator.clipboard?.writeText(@js(implode("\n", $twoFactorRecoveryCodes)))'>Salin Semua Kode</button></div>
                    @endif
                    <form wire:submit="disableTwoFactor" class="cp-security-disable"><label>Kata sandi untuk menonaktifkan 2FA<input type="password" wire:model="disableTwoFactorPassword" autocomplete="current-password" required>@error('disableTwoFactorPassword')<small class="cp-field-error">{{ $message }}</small>@enderror</label><button type="submit" class="cp-danger-button" wire:confirm="Nonaktifkan verifikasi dua langkah untuk akun perusahaan ini?">Nonaktifkan 2FA</button></form>
                @elseif($twoFactorSetupSecret === '')
                    <div class="cp-security-method"><span class="cp-security-icon">▣</span><div><strong>Google Authenticator / Microsoft Authenticator</strong><small>Belum tersambung. Buat secret khusus akun ini lalu verifikasi kode dari aplikasi authenticator.</small></div><span class="cp-state-muted">Belum aktif</span></div>
                    <button type="button" class="cp-dark-button" wire:click="startTwoFactorSetup">＋ Siapkan 2FA</button>
                @else
                    <div class="cp-2fa-setup"><strong>1. Tambahkan POLAR ke aplikasi authenticator</strong><p>Masukkan secret berikut secara manual pada Google Authenticator, Microsoft Authenticator, atau aplikasi TOTP tepercaya.</p><code class="cp-secret-key">{{ $twoFactorSetupSecret }}</code><button type="button" class="cp-secondary-button" onclick='navigator.clipboard?.writeText(@js($twoFactorSetupSecret))'>Salin Secret</button><small>URI otpauth: <code>{{ $twoFactorSetupUri }}</code></small>
                        <form wire:submit="confirmTwoFactorSetup"><label>2. Masukkan kode verifikasi 6 digit<input type="text" inputmode="numeric" maxlength="6" wire:model="verificationCode" placeholder="000000" required>@error('verificationCode')<small class="cp-field-error">{{ $message }}</small>@enderror</label><button type="submit" class="cp-dark-button">✓ Verifikasi & Aktifkan 2FA</button></form>
                    </div>
                @endif
            </section>

            <section class="cp-account-card">
                <div class="cp-account-card-heading"><div><h2>▣ Sesi Login & Perangkat Terhubung</h2><p>Perangkat yang tercatat pada penyimpanan sesi aplikasi.</p></div><span class="cp-live-label">{{ $securityData['sessions_available'] ? 'Database Session' : 'Session File' }}</span></div>
                @if($securityData['sessions_available'] && $securityData['sessions']->isNotEmpty())
                    @foreach($securityData['sessions'] as $item)
                        <div class="cp-session-row"><span class="cp-security-icon">▣</span><div><strong>{{ \Illuminate\Support\Str::limit($item->user_agent ?: 'Browser tidak teridentifikasi', 88) }}</strong><small>{{ $item->ip_address ?: 'IP tidak tersedia' }} · Aktivitas {{ \Carbon\Carbon::createFromTimestamp((int)$item->last_activity)->diffForHumans() }}</small></div><span class="cp-state-good">{{ $item->id === $securityData['current_session_id'] ? '● Aktif Sekarang' : 'Terhubung' }}</span></div>
                    @endforeach
                @else
                    <div class="cp-session-row"><span class="cp-security-icon">▣</span><div><strong>Perangkat ini · {{ \Illuminate\Support\Str::limit(request()->userAgent() ?: 'Browser aktif', 70) }}</strong><small>{{ request()->ip() }} · Sesi aktif saat ini</small></div><span class="cp-state-good">● Aktif Sekarang</span></div>
                    <p class="cp-account-footnote">Project menggunakan penyimpanan sesi file, sehingga daftar perangkat lain dan tombol keluar dari perangkat lain belum tersedia. Untuk mengelola semua sesi, ubah SESSION_DRIVER ke database dan siapkan tabel sessions.</p>
                @endif
            </section>
        </div>

        <aside class="cp-security-side">
            <section class="cp-account-card cp-security-score-card">
                <div class="cp-account-card-heading"><div><h2>⬡ Skor Keamanan Akun</h2></div><span class="cp-account-status {{ $securityScore === 3 ? 'verified' : 'pending' }}">{{ $securityScore === 3 ? 'Baik' : 'Perlu Tindakan' }}</span></div>
                <div class="cp-score-meter"><strong>{{ $securityScore }}<small>/ 3</small></strong><span>{{ $securityScore === 3 ? 'Praktik keamanan utama terpenuhi' : 'Lengkapi langkah keamanan akun' }}</span></div>
                <div class="cp-security-check"><span>{{ $securityData['email_verified'] ? '✓' : '○' }}</span><strong>Email perusahaan terverifikasi</strong><b>{{ $securityData['email_verified'] ? 'Valid' : 'Belum' }}</b></div>
                <div class="cp-security-check"><span>{{ $securityData['two_factor_enabled'] ? '✓' : '○' }}</span><strong>Authenticator terdaftar</strong><b>{{ $securityData['two_factor_enabled'] ? 'Terverifikasi' : 'Belum aktif' }}</b></div>
                <div class="cp-security-check"><span>{{ !empty($securityData['password_changed_at']) ? '✓' : '○' }}</span><strong>Riwayat kata sandi</strong><b>{{ !empty($securityData['password_changed_at']) ? 'Tercatat' : 'Belum tercatat' }}</b></div>
            </section>
            <section class="cp-account-card"><div class="cp-account-card-heading"><div><h2>⬡ Kebijakan Keamanan POLAR</h2><p>Praktik perlindungan akses akun mitra.</p></div></div><div class="cp-policy-item"><strong>♧ Perlindungan Data Pribadi</strong><p>Data kontak PIC dan dokumen perusahaan hanya ditampilkan pada konteks akun yang memiliki hak akses.</p></div><div class="cp-policy-item"><strong>▣ Kata Sandi & Verifikasi</strong><p>Kata sandi disimpan menggunakan mekanisme hashing Laravel. Secret authenticator disimpan terenkripsi; challenge 2FA login belum dipaksakan pada alur autentikasi saat ini.</p></div><div class="cp-policy-item"><strong>◷ Aktivitas Sesi</strong><p>Daftar perangkat bergantung pada driver sesi yang dikonfigurasi oleh administrator aplikasi.</p></div></section>
            <section class="cp-account-card"><div class="cp-account-card-heading"><div><h2>▣ Kredensial API & Integrasi SiAKAD</h2><p>Integrasi sistem eksternal untuk sinkronisasi data perusahaan.</p></div><span class="cp-account-status pending">Belum terhubung</span></div><div class="cp-api-not-ready"><strong>API Client belum diterbitkan</strong><p>Client ID, API key, dan webhook hanya akan ditampilkan setelah integrasi resmi dikonfigurasi oleh Admin POLAR. Jangan menggunakan kunci contoh untuk sistem produksi.</p></div></section>
        </aside>
    </div>
</div>
