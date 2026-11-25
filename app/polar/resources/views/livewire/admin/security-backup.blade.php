<div class="admin-page polar-security-page">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14" />
        <span>Pengaturan</span><x-polar-icon name="chevron-right" size="14" />
        <strong>Keamanan &amp; Backup</strong>
    </div>

    <section class="polar-security-heading">
        <div>
            <span class="polar-security-kicker">PUSAT KONTROL ADMINISTRATOR</span>
            <h1>Keamanan &amp; Backup</h1>
            <p>Pantau kesiapan sistem POLAR dan kelola salinan database dari satu halaman.</p>
        </div>
        <button type="button" class="polar-security-refresh" wire:click="refreshSecurityStatus" wire:loading.attr="disabled" wire:target="refreshSecurityStatus">
            <x-polar-icon name="workflow" size="17" />
            <span wire:loading.remove wire:target="refreshSecurityStatus">Periksa Ulang</span>
            <span wire:loading wire:target="refreshSecurityStatus">Memeriksa...</span>
        </button>
    </section>

    @if(session()->has('admin-module-notice'))
        <div class="polar-security-alert success"><x-polar-icon name="check-circle" size="18" /><span>{{ session('admin-module-notice') }}</span></div>
    @endif
    @if(session()->has('admin-module-error'))
        <div class="polar-security-alert danger"><x-polar-icon name="alert-circle" size="18" /><span>{{ session('admin-module-error') }}</span></div>
    @endif

    <section class="polar-security-hero">
        <div class="polar-security-hero-icon"><x-polar-icon name="shield" size="34" /></div>
        <div class="polar-security-hero-copy">
            <span class="polar-security-hero-label">STATUS SISTEM POLAR</span>
            <h2>Keamanan aplikasi dalam pemantauan</h2>
            <p>Hasil di bawah diperoleh dari konfigurasi aplikasi dan pemeriksaan koneksi saat halaman ini dibuka.</p>
        </div>
        <div class="polar-security-hero-meta">
            <span class="polar-security-env">{{ strtoupper($securityMetrics['environment'] ?? 'UNKNOWN') }}</span>
            <small>PHP {{ $securityMetrics['php'] ?? PHP_VERSION }} · Laravel {{ $securityMetrics['laravel'] ?? '—' }}</small>
        </div>
    </section>

    <section class="polar-security-metrics">
        <article class="polar-security-metric">
            <span class="polar-security-metric-icon navy"><x-polar-icon name="database" size="20" /></span>
            <div><small>Driver Database</small><strong>{{ strtoupper($securityMetrics['database'] ?? '—') }}</strong><em>{{ $securityMetrics['database_name'] ?? 'Database POLAR' }}</em></div>
        </article>
        <article class="polar-security-metric">
            <span class="polar-security-metric-icon teal"><x-polar-icon name="folder" size="20" /></span>
            <div><small>Total Tabel</small><strong>{{ is_numeric($securityMetrics['table_count'] ?? null) ? number_format((int) $securityMetrics['table_count'], 0, ',', '.') : ($securityMetrics['table_count'] ?? '—') }}</strong><em>Struktur tabel database</em></div>
        </article>
        <article class="polar-security-metric">
            <span class="polar-security-metric-icon blue"><x-polar-icon name="clipboard" size="20" /></span>
            <div><small>Backup Tersimpan</small><strong>{{ number_format((int) ($securityMetrics['backup_count'] ?? 0), 0, ',', '.') }}</strong><em>Arsip pada penyimpanan privat</em></div>
        </article>
        <article class="polar-security-metric">
            <span class="polar-security-metric-icon amber"><x-polar-icon name="clock" size="20" /></span>
            <div><small>Backup Terakhir</small><strong class="polar-security-date">{{ !empty($securityMetrics['latest_backup']) ? $securityMetrics['latest_backup']->format('d M Y') : 'Belum ada' }}</strong><em>{{ !empty($securityMetrics['latest_backup']) ? $securityMetrics['latest_backup']->format('H:i') : 'Buat backup pertama' }}</em></div>
        </article>
    </section>

    <section class="polar-security-main-grid">
        <article class="polar-security-card polar-security-backup-card">
            <div class="polar-security-card-heading">
                <span class="polar-security-card-icon"><x-polar-icon name="clipboard" size="21" /></span>
                <div><h2>Backup Database</h2><p>Buat salinan database untuk menjaga ketersediaan data.</p></div>
            </div>
            <div class="polar-security-backup-illustration">
                <div class="polar-security-database-stack"><span></span><span></span><span></span></div>
                <div><strong>Cadangkan data POLAR</strong><small>Backup disimpan di folder privat aplikasi dan tidak dapat diakses langsung dari URL publik.</small></div>
            </div>
            <div class="polar-security-backup-details">
                <div><span>Termasuk dalam backup</span><b>Struktur dan isi tabel database</b></div>
                <div><span>Format file</span><b>{{ ($securityMetrics['database'] ?? '') === 'sqlite' ? 'SQLite database' : 'SQL terkompresi (GZIP)' }}</b></div>
                <div><span>Lokasi penyimpanan</span><b>storage/app/private/polar-backups</b></div>
            </div>
            <button type="button" class="polar-security-create-button" wire:click="createDatabaseBackup" wire:confirm="Buat salinan database POLAR sekarang? Proses ini tidak mengubah data utama." wire:loading.attr="disabled" wire:target="createDatabaseBackup">
                <x-polar-icon name="folder" size="18" />
                <span wire:loading.remove wire:target="createDatabaseBackup">Buat Backup Sekarang</span>
                <span wire:loading wire:target="createDatabaseBackup">Membuat backup...</span>
            </button>
            <p class="polar-security-note"><x-polar-icon name="info" size="15" /> Backup manual akan tercatat pada log aktivitas Admin. Simpan salinan unduhan di lokasi aman.</p>
        </article>

        <article class="polar-security-card polar-security-check-card">
            <div class="polar-security-card-heading">
                <span class="polar-security-card-icon teal"><x-polar-icon name="shield" size="21" /></span>
                <div><h2>Pemeriksaan Keamanan</h2><p>Status konfigurasi penting saat ini.</p></div>
            </div>
            <div class="polar-security-check-list">
                @foreach($securityChecks as $check)
                    <div class="polar-security-check-row">
                        <span class="polar-security-check-icon {{ $check['status'] }}"><x-polar-icon :name="$check['icon']" size="17" /></span>
                        <div class="polar-security-check-copy"><strong>{{ $check['title'] }}</strong><small>{{ $check['description'] }}</small><em>{{ $check['value'] }}</em></div>
                        <span class="polar-security-check-badge {{ $check['status'] }}">{{ $check['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="polar-security-auto-backup">
                <span class="polar-security-auto-icon"><x-polar-icon name="clock" size="18" /></span>
                <div><strong>Backup otomatis</strong><small>Jadwal otomatis belum dikonfigurasi. Gunakan backup manual atau atur scheduler pada server.</small></div>
                <span class="polar-security-check-badge warning">Belum aktif</span>
            </div>
        </article>
    </section>

    <section class="polar-security-card polar-security-history-card">
        <div class="polar-security-history-heading">
            <div><h2><x-polar-icon name="activity" size="19" /> Riwayat Backup</h2><p>Daftar backup yang tersimpan pada penyimpanan privat aplikasi.</p></div>
            <span class="polar-security-count">{{ $backupHistory->count() }} arsip</span>
        </div>
        @if($backupHistory->isNotEmpty())
            <div class="polar-security-history-table-wrap">
                <table class="polar-security-history-table">
                    <thead><tr><th>Nama File</th><th>Format</th><th>Ukuran</th><th>Tanggal Dibuat</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach($backupHistory as $backup)
                            <tr wire:key="polar-backup-{{ $backup['filename'] }}">
                                <td><span class="polar-security-file"><x-polar-icon name="folder" size="18" /><b>{{ $backup['filename'] }}</b></span></td>
                                <td><span class="polar-security-format">{{ $backup['format'] }}</span></td>
                                <td>{{ number_format($backup['size'] / 1024, 1, ',', '.') }} KB</td>
                                <td>{{ $backup['created_at']->format('d M Y · H:i') }}</td>
                                <td><button type="button" class="polar-security-download" wire:click="downloadDatabaseBackup('{{ $backup['filename'] }}')"><x-polar-icon name="share" size="15" /> Unduh</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="polar-security-empty"><span><x-polar-icon name="folder" size="26" /></span><strong>Belum ada backup database</strong><p>Backup yang dibuat akan muncul di sini dan dapat diunduh oleh Administrator.</p></div>
        @endif
    </section>

    <section class="polar-security-guidance">
        <span><x-polar-icon name="info" size="19" /></span>
        <div><strong>Pengingat keamanan</strong><p>Jangan bagikan file .env, APP_KEY, atau file backup database kepada orang lain. Backup yang diunduh sebaiknya disimpan pada lokasi privat dengan akses terbatas. Fitur pemulihan (restore) tidak diaktifkan pada halaman ini untuk mencegah penimpaan data tanpa prosedur pemulihan yang terverifikasi.</p></div>
    </section>
</div>
