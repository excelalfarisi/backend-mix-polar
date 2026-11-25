<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class Module extends Component
{
    use ResolvesAdmin;
    use WithPagination;

    public string $section = '';
    public string $search = '';
    public ?string $rejectTargetType = null;
    public ?int $rejectTargetId = null;
    public string $rejectionReason = '';

    private array $modules = [
        'aktivitas-terbaru' => ['title' => 'Aktivitas Terbaru & Log Audit Sistem', 'description' => 'Jejak aktivitas terbaru yang dihimpun dari perubahan data dan log tindakan administrator.'],
        'notifikasi-sistem' => ['title' => 'Pusat Notifikasi & Peringatan Sistem', 'description' => 'Pemantauan notifikasi yang tercatat untuk seluruh pengguna POLAR.'],
        'mahasiswa-alumni' => ['title' => 'Direktori & Manajemen Mahasiswa & Alumni Vokasi', 'description' => 'Data mahasiswa dan alumni yang tersimpan pada basis data POLAR.'],
        'mitra-perusahaan' => ['title' => 'Direktori Mitra Industri & MBKM', 'description' => 'Data perusahaan, status verifikasi, profil industri, serta dokumen legalitas mitra.'],
        'verifikasi-lowongan' => ['title' => 'Verifikasi & Kurasi Lowongan Magang & Industri', 'description' => 'Daftar lowongan yang berstatus menunggu pemeriksaan BAAK.'],
        'laporan-komplain' => ['title' => 'Pusat Eskalasi & Resolusi Komplain', 'description' => 'Laporan dari mahasiswa, perusahaan, dan klien yang masuk ke database POLAR.'],
        'chat-pelapor' => ['title' => 'Ruang Mediasi & Live Helpdesk POLAR', 'description' => 'Percakapan lintas pengguna yang tersimpan pada sistem pesan POLAR.'],
        'data-administrator' => ['title' => 'Data Administrator', 'description' => 'Akun yang memiliki role ADMIN dan tercatat pada tabel admins.'],
        'roles-hak-akses' => ['title' => 'Manajemen Roles & Hak Akses Pengguna', 'description' => 'Ringkasan role yang tersedia pada akun POLAR. Pengaturan matriks izin rinci memerlukan tabel hak akses khusus.'],
        'keamanan-backup' => ['title' => 'Keamanan & Backup', 'description' => 'Informasi koneksi dan kesiapan struktur penyimpanan data POLAR.'],
    ];

    public function mount(string $section): void
    {
        $this->requireAdmin();
        abort_unless(array_key_exists($section, $this->modules), 404);
        $this->section = $section;
        $this->search = (string) request()->query('q', '');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }


    /** Run fresh, read-only checks for the Security & Backup page. */
    public function refreshSecurityStatus(): void
    {
        $this->requireAdmin();
        abort_unless($this->section === 'keamanan-backup', 403);
        session()->flash('admin-module-notice', 'Pemeriksaan keamanan berhasil diperbarui.');
    }

    /** Create a private database backup; no backup is ever written to public/. */
    public function createDatabaseBackup(): void
    {
        $this->requireAdmin();
        abort_unless($this->section === 'keamanan-backup', 403);

        $disk = Storage::disk('local');
        $disk->makeDirectory('polar-backups');
        $driver = DB::connection()->getDriverName();
        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql.gz';
        $filename = 'polar-db-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.'.$extension;
        $relativePath = 'polar-backups/'.$filename;
        $absolutePath = $disk->path($relativePath);

        try {
            if ($driver === 'sqlite') {
                $databasePath = (string) config('database.connections.'.config('database.default').'.database');
                if ($databasePath === '' || $databasePath === ':memory:') {
                    throw new \RuntimeException('Database SQLite berada di memori atau lokasinya tidak tersedia.');
                }
                if (!str_starts_with($databasePath, DIRECTORY_SEPARATOR) && !preg_match('/^[A-Za-z]:[\\\\\/]/', $databasePath)) {
                    $databasePath = base_path($databasePath);
                }
                if (!is_file($databasePath) || !is_readable($databasePath)) {
                    throw new \RuntimeException('File database SQLite tidak ditemukan atau tidak dapat dibaca.');
                }
                try { DB::statement('PRAGMA wal_checkpoint(FULL)'); } catch (\Throwable $ignored) {}
                if (!@copy($databasePath, $absolutePath)) {
                    throw new \RuntimeException('File database tidak berhasil disalin ke penyimpanan backup.');
                }
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->writeMysqlBackup($absolutePath);
            } else {
                throw new \RuntimeException('Backup otomatis dari driver '.$driver.' belum didukung.');
            }

            $size = is_file($absolutePath) ? filesize($absolutePath) : 0;
            if (!$size) {
                throw new \RuntimeException('File backup kosong. Tidak ada file backup yang disimpan.');
            }

            $this->recordAdminActivity(
                'Keamanan & Backup',
                'DATABASE_BACKUP_CREATED',
                'Membuat backup database '.$filename.' ('.number_format($size / 1024, 1, ',', '.').' KB).'
            );
            session()->flash('admin-module-notice', 'Backup database berhasil dibuat: '.$filename);
        } catch (\Throwable $exception) {
            if (is_file($absolutePath)) @unlink($absolutePath);
            Log::warning('POLAR admin database backup failed', [
                'driver' => $driver,
                'admin_user_id' => $this->adminUserId(),
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
            ]);
            session()->flash('admin-module-error', 'Backup gagal dibuat: '.$exception->getMessage());
        }
    }

    /** Download only a generated backup filename from the private backup directory. */
    public function downloadDatabaseBackup(string $filename)
    {
        $this->requireAdmin();
        abort_unless($this->section === 'keamanan-backup', 403);
        abort_unless((bool) preg_match('/\\Apolar-db-[0-9]{8}-[0-9]{6}-[a-z0-9]{8}\\.(?:sqlite|sql\\.gz)\\z/i', $filename), 404);

        $relativePath = 'polar-backups/'.$filename;
        $disk = Storage::disk('local');
        abort_unless($disk->exists($relativePath), 404);

        $this->recordAdminActivity('Keamanan & Backup', 'DATABASE_BACKUP_DOWNLOADED', 'Mengunduh backup database '.$filename.'.');
        return $disk->download($relativePath, $filename);
    }

    /**
     * Stream a MySQL/MariaDB SQL export through gzip without invoking a shell command.
     * This keeps credentials out of process arguments and supports Windows/XAMPP installs.
     */
    private function writeMysqlBackup(string $absolutePath): void
    {
        $tables = DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $pdo = DB::connection()->getPdo();
        $handle = @gzopen($absolutePath, 'wb9');
        if (!$handle) throw new \RuntimeException('Tidak dapat membuat file backup terkompresi.');

        try {
            gzwrite($handle, "-- POLAR database backup\n-- Created: ".now()->toDateTimeString()."\nSET FOREIGN_KEY_CHECKS=0;\n");
            foreach ($tables as $tableRow) {
                $tableValues = array_values((array) $tableRow);
                $table = (string) ($tableValues[0] ?? '');
                if ($table === '') continue;
                $quotedTable = '`'.str_replace('`', '``', $table).'`';

                $createRows = DB::select('SHOW CREATE TABLE '.$quotedTable);
                if (!$createRows) continue;
                $createData = (array) $createRows[0];
                $createSql = $createData['Create Table'] ?? ($createData['Create View'] ?? (array_values($createData)[1] ?? null));
                if (!is_string($createSql) || $createSql === '') continue;
                gzwrite($handle, "\nDROP TABLE IF EXISTS {$quotedTable};\n{$createSql};\n");

                $columnRows = DB::select('SHOW FULL COLUMNS FROM '.$quotedTable);
                $columns = [];
                $binaryColumns = [];
                foreach ($columnRows as $columnRow) {
                    $column = (string) ($columnRow->Field ?? '');
                    $extra = strtoupper((string) ($columnRow->Extra ?? ''));
                    if ($column === '' || str_contains($extra, 'GENERATED')) continue;
                    $columns[] = $column;
                    $type = strtolower((string) ($columnRow->Type ?? ''));
                    if (preg_match('/(?:tiny|medium|long)?blob|\\b(binary|varbinary|bit)\\b/', $type)) $binaryColumns[$column] = true;
                }
                if (!$columns) continue;

                foreach (DB::table($table)->cursor() as $row) {
                    $values = (array) $row;
                    $sqlValues = [];
                    foreach ($columns as $column) {
                        $value = $values[$column] ?? null;
                        if ($value === null) {
                            $sqlValues[] = 'NULL';
                        } elseif (isset($binaryColumns[$column])) {
                            $sqlValues[] = '0x'.bin2hex((string) $value);
                        } else {
                            $quoted = $pdo->quote((string) $value);
                            if ($quoted === false) throw new \RuntimeException('Ada nilai database yang tidak dapat dikutip dengan aman.');
                            $sqlValues[] = $quoted;
                        }
                    }
                    $quotedColumns = implode(', ', array_map(fn ($column) => '`'.str_replace('`', '``', $column).'`', $columns));
                    gzwrite($handle, 'INSERT INTO '.$quotedTable.' ('.$quotedColumns.') VALUES ('.implode(', ', $sqlValues).");\n");
                }
            }
            gzwrite($handle, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        } catch (\Throwable $exception) {
            gzclose($handle);
            throw $exception;
        }
        gzclose($handle);
    }

    private function securityTableCount(): int|string
    {
        try {
            $driver = DB::connection()->getDriverName();
            if ($driver === 'mysql' || $driver === 'mariadb') return count(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
            if ($driver === 'sqlite') return (int) DB::selectOne("SELECT COUNT(*) AS aggregate FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->aggregate;
            if ($driver === 'pgsql') return (int) DB::selectOne("SELECT COUNT(*) AS aggregate FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE'")->aggregate;
        } catch (\Throwable $exception) {
            return '—';
        }
        return '—';
    }

    private function securityCheckData(): array
    {
        $driver = (string) config('database.default');
        $databaseName = 'Tidak diketahui';
        $tableCount = 0;
        $databaseOk = false;
        $databaseMessage = 'Koneksi database belum dapat diperiksa.';
        try {
            $connection = DB::connection();
            $connection->getPdo();
            $driver = $connection->getDriverName();
            $databaseName = (string) $connection->getDatabaseName();
            $databaseOk = true;
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $tableCount = count(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
            } elseif ($driver === 'sqlite') {
                $tableCount = (int) DB::selectOne("SELECT COUNT(*) AS aggregate FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->aggregate;
            } elseif ($driver === 'pgsql') {
                $tableCount = (int) DB::selectOne("SELECT COUNT(*) AS aggregate FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE'")->aggregate;
            }
            $databaseMessage = strtoupper($driver).' · '.$databaseName;
        } catch (\Throwable $exception) {
            $databaseMessage = 'Koneksi gagal: '.$exception->getMessage();
        }

        $backupDirectory = Storage::disk('local')->path('polar-backups');
        $privateDirectory = storage_path('app/private');
        $storageOk = (is_dir($privateDirectory) || @mkdir($privateDirectory, 0770, true)) && is_writable($privateDirectory);
        $backupOk = (is_dir($backupDirectory) || @mkdir($backupDirectory, 0770, true)) && is_writable($backupDirectory);
        $keyOk = filled(config('app.key'));
        $debug = (bool) config('app.debug');
        $productionDebugRisk = app()->environment('production') && $debug;

        return [
            ['key' => 'database', 'title' => 'Koneksi Database', 'value' => $databaseMessage, 'description' => $databaseOk ? 'Database dapat diakses oleh aplikasi.' : 'Periksa konfigurasi DB pada file .env.', 'status' => $databaseOk ? 'success' : 'danger', 'label' => $databaseOk ? 'Terhubung' : 'Perlu diperiksa', 'icon' => 'database'],
            ['key' => 'app-key', 'title' => 'Application Key', 'value' => $keyOk ? 'APP_KEY tersedia' : 'APP_KEY belum tersedia', 'description' => $keyOk ? 'Kunci aplikasi sudah dikonfigurasi.' : 'Buat APP_KEY sebelum aplikasi digunakan.', 'status' => $keyOk ? 'success' : 'danger', 'label' => $keyOk ? 'Aktif' : 'Belum diatur', 'icon' => 'lock'],
            ['key' => 'storage', 'title' => 'Penyimpanan Privat', 'value' => $storageOk ? 'Folder privat dapat ditulis' : 'Folder privat tidak dapat ditulis', 'description' => 'File backup disimpan di storage/app/private, bukan folder public.', 'status' => $storageOk ? 'success' : 'warning', 'label' => $storageOk ? 'Siap' : 'Periksa izin', 'icon' => 'folder'],
            ['key' => 'backup', 'title' => 'Direktori Backup', 'value' => $backupOk ? 'Lokasi backup siap' : 'Lokasi backup tidak tersedia', 'description' => 'Folder khusus untuk menyimpan arsip database.', 'status' => $backupOk ? 'success' : 'danger', 'label' => $backupOk ? 'Siap' : 'Tidak tersedia', 'icon' => 'clipboard'],
            ['key' => 'debug', 'title' => 'Mode Debug', 'value' => $debug ? 'APP_DEBUG aktif' : 'APP_DEBUG nonaktif', 'description' => $productionDebugRisk ? 'Nonaktifkan APP_DEBUG pada server produksi.' : ($debug ? 'Mode debug cocok untuk pengembangan lokal.' : 'Detail error tidak ditampilkan ke pengguna umum.'), 'status' => $productionDebugRisk ? 'danger' : ($debug ? 'info' : 'success'), 'label' => $productionDebugRisk ? 'Risiko produksi' : ($debug ? 'Pengembangan' : 'Aman'), 'icon' => 'shield'],
        ];
    }

    private function backupHistory(): \Illuminate\Support\Collection
    {
        $disk = Storage::disk('local');
        if (!$disk->exists('polar-backups')) return collect();
        return collect($disk->files('polar-backups'))
            ->filter(fn ($path) => (bool) preg_match('/\\Apolar-backups\\/polar-db-[0-9]{8}-[0-9]{6}-[a-z0-9]{8}\\.(?:sqlite|sql\\.gz)\\z/i', $path))
            ->map(function ($path) use ($disk) {
                $name = basename($path);
                $timestamp = $disk->lastModified($path);
                return [
                    'filename' => $name,
                    'format' => str_ends_with($name, '.sqlite') ? 'SQLite' : 'SQL · GZIP',
                    'size' => $disk->size($path),
                    'timestamp' => $timestamp,
                    'created_at' => \Illuminate\Support\Carbon::createFromTimestamp($timestamp)->timezone(config('app.timezone')),
                ];
            })
            ->sortByDesc('timestamp')
            ->values();
    }

    public function approveCompany(int $companyId): void
    {
        $this->requireAdmin();
        abort_unless($this->section === 'mitra-perusahaan' && Schema::hasTable('company_verifications'), 403);

        $verification = DB::table('company_verifications')->where('id_company', $companyId)->orderByDesc('id_verification')->first();
        abort_unless($verification && $verification->verification_status === 'PENDING', 404);

        DB::table('company_verifications')->where('id_verification', $verification->id_verification)->update([
            'verification_status' => 'APPROVED',
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        $company = DB::table('companies')->where('id_company', $companyId)->first();
        if ($company && Schema::hasTable('notifications')) {
            DB::table('notifications')->insert([
                'id_user' => $company->id_user,
                'title' => 'Verifikasi mitra disetujui',
                'message' => 'Data legalitas perusahaan Anda telah disetujui oleh Admin POLAR.',
                'type' => 'COMPANY_VERIFICATION_APPROVED',
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->recordAdminActivity('Mitra Perusahaan', 'COMPANY_APPROVED', 'Menyetujui verifikasi mitra #'.$companyId.'.', 'company', $companyId);
        $this->emailCompanyVerificationDecision($companyId, 'APPROVED');
        session()->flash('admin-module-notice', 'Verifikasi mitra berhasil disetujui. Email pemberitahuan dikirim jika SMTP tersedia.');
    }

    private function emailCompanyVerificationDecision(int $companyId, string $status, ?string $reason = null): void
    {
        if (! Schema::hasTable('companies') || ! Schema::hasTable('users')) {
            return;
        }

        $recipient = DB::table('companies as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_company', $companyId)
            ->value('u.email');
        $companyName = DB::table('companies')->where('id_company', $companyId)->value('company_name') ?: 'Perusahaan POLAR';
        if (! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $subject = $status === 'APPROVED'
            ? 'Akun Mitra POLAR Disetujui Admin'
            : 'Hasil Pemeriksaan Pendaftaran Mitra POLAR';
        $body = $status === 'APPROVED'
            ? "Selamat, pendaftaran perusahaan {$companyName} telah disetujui oleh Admin POLAR. Akun perusahaan sekarang dapat digunakan untuk masuk melalui Portal Mitra POLAR."
            : "Pendaftaran perusahaan {$companyName} belum dapat disetujui oleh Admin POLAR. Catatan pemeriksaan: ".trim((string) $reason).". Silakan hubungi Pusat Bantuan POLAR untuk informasi tindak lanjut.";

        try {
            Mail::raw($body, function ($message) use ($recipient, $subject): void {
                $message->to($recipient)->subject($subject);
            });
        } catch (\Throwable $exception) {
            Log::warning('Email keputusan verifikasi perusahaan gagal dikirim.', [
                'company_id' => $companyId,
                'status' => $status,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    public function approveJob(int $jobId): void
    {
        $this->requireAdmin();
        abort_unless($this->section === 'verifikasi-lowongan' && Schema::hasTable('job_details'), 403);

        $detail = DB::table('job_details')->where('id_job', $jobId)->first();
        abort_unless($detail && in_array($detail->baak_review_status, ['PENDING', 'SUBMITTED', 'UNDER_REVIEW'], true), 404);

        DB::table('job_details')->where('id_job', $jobId)->update([
            'baak_review_status' => 'APPROVED',
            'baak_reviewed_at' => now(),
            'baak_review_note' => 'Disetujui oleh Admin POLAR.',
        ]);
        DB::table('jobs')->where('id_job', $jobId)->update(['status' => 'PUBLISHED', 'updated_at' => now()]);

        $job = DB::table('jobs as j')->join('companies as c', 'c.id_company', '=', 'j.id_company')->where('j.id_job', $jobId)->first(['j.title', 'c.id_user']);
        if ($job && Schema::hasTable('notifications')) {
            DB::table('notifications')->insert([
                'id_user' => $job->id_user,
                'title' => 'Lowongan berhasil diverifikasi',
                'message' => 'Lowongan “'.$job->title.'” telah disetujui dan dipublikasikan oleh Admin POLAR.',
                'type' => 'JOB_VERIFICATION_APPROVED',
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->recordAdminActivity('Verifikasi Lowongan', 'JOB_APPROVED', 'Menyetujui dan mempublikasikan lowongan #'.$jobId.'.', 'job', $jobId);
        session()->flash('admin-module-notice', 'Lowongan berhasil disetujui dan dipublikasikan.');
    }

    public function startReject(string $type, int $id): void
    {
        $this->requireAdmin();
        abort_unless(in_array($type, ['company', 'job'], true), 422);
        abort_unless(($type === 'company' && $this->section === 'mitra-perusahaan') || ($type === 'job' && $this->section === 'verifikasi-lowongan'), 403);
        $this->rejectTargetType = $type;
        $this->rejectTargetId = $id;
        $this->rejectionReason = '';
    }

    public function cancelReject(): void
    {
        $this->requireAdmin();
        $this->rejectTargetType = null;
        $this->rejectTargetId = null;
        $this->rejectionReason = '';
    }

    public function submitRejection(): void
    {
        $this->requireAdmin();
        $validated = $this->validate(['rejectionReason' => ['required', 'string', 'min:8', 'max:2000']]);
        $reason = trim($validated['rejectionReason']);
        abort_unless($this->rejectTargetId && in_array($this->rejectTargetType, ['company', 'job'], true), 422);

        if ($this->rejectTargetType === 'company') {
            abort_unless($this->section === 'mitra-perusahaan', 403);
            $verification = DB::table('company_verifications')->where('id_company', $this->rejectTargetId)->orderByDesc('id_verification')->first();
            abort_unless($verification && $verification->verification_status === 'PENDING', 404);
            DB::table('company_verifications')->where('id_verification', $verification->id_verification)->update([
                'verification_status' => 'REJECTED', 'verified_at' => now(), 'rejection_reason' => $reason,
            ]);
            $company = DB::table('companies')->where('id_company', $this->rejectTargetId)->first();
            if ($company && Schema::hasTable('notifications')) {
                DB::table('notifications')->insert([
                    'id_user' => $company->id_user,
                    'title' => 'Verifikasi mitra memerlukan perbaikan',
                    'message' => 'Verifikasi perusahaan belum dapat disetujui. Catatan Admin: '.$reason,
                    'type' => 'COMPANY_VERIFICATION_REJECTED',
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $this->recordAdminActivity('Mitra Perusahaan', 'COMPANY_REJECTED', 'Menolak verifikasi mitra #'.$this->rejectTargetId.'. Alasan: '.$reason, 'company', $this->rejectTargetId);
            $this->emailCompanyVerificationDecision($this->rejectTargetId, 'REJECTED', $reason);
        } else {
            abort_unless($this->section === 'verifikasi-lowongan', 403);
            $detail = DB::table('job_details')->where('id_job', $this->rejectTargetId)->first();
            abort_unless($detail && in_array($detail->baak_review_status, ['PENDING', 'SUBMITTED', 'UNDER_REVIEW'], true), 404);
            DB::table('job_details')->where('id_job', $this->rejectTargetId)->update([
                'baak_review_status' => 'REJECTED', 'baak_reviewed_at' => now(), 'baak_review_note' => $reason,
            ]);
            DB::table('jobs')->where('id_job', $this->rejectTargetId)->update(['status' => 'REJECTED', 'updated_at' => now()]);
            $job = DB::table('jobs as j')->join('companies as c', 'c.id_company', '=', 'j.id_company')->where('j.id_job', $this->rejectTargetId)->first(['j.title', 'c.id_user']);
            if ($job && Schema::hasTable('notifications')) {
                DB::table('notifications')->insert([
                    'id_user' => $job->id_user,
                    'title' => 'Lowongan memerlukan perbaikan',
                    'message' => 'Pengajuan lowongan “'.$job->title.'” belum dapat dipublikasikan. Catatan Admin: '.$reason,
                    'type' => 'JOB_VERIFICATION_REJECTED',
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $this->recordAdminActivity('Verifikasi Lowongan', 'JOB_REJECTED', 'Menolak lowongan #'.$this->rejectTargetId.'. Alasan: '.$reason, 'job', $this->rejectTargetId);
        }

        session()->flash('admin-module-notice', 'Penolakan berhasil disimpan dan masuk ke log audit.');
        $this->cancelReject();
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $definition = $this->modules[$this->section] ?? ['title' => 'Admin POLAR', 'description' => ''];
        [$rows, $columns, $summary, $note] = $this->buildModuleData();
        $isSecurityPage = $this->section === 'keamanan-backup';
        $securityChecks = $isSecurityPage ? $this->securityCheckData() : [];
        $backupHistory = $isSecurityPage ? $this->backupHistory() : collect();
        $securityMetrics = $isSecurityPage ? [
            'environment' => app()->environment(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'database' => (string) config('database.default'),
            'database_name' => DB::connection()->getDatabaseName(),
            'table_count' => $this->securityTableCount(),
            'backup_count' => $backupHistory->count(),
            'latest_backup' => $backupHistory->first()['created_at'] ?? null,
        ] : [];

        return view('livewire.admin.module', [
            'heading' => $definition['title'],
            'description' => $definition['description'],
            'rows' => $rows,
            'columns' => $columns,
            'summary' => $summary,
            'note' => $note,
            'isSecurityPage' => $isSecurityPage,
            'securityChecks' => $securityChecks,
            'backupHistory' => $backupHistory,
            'securityMetrics' => $securityMetrics,
        ])->layout('layouts.admin', [
            'activeMenu' => $this->section,
            'pageTitle' => $definition['title'],
            'adminUser' => $admin,
        ]);
    }

    private function buildModuleData(): array
    {
        return match ($this->section) {
            'aktivitas-terbaru' => $this->activityData(),
            'notifikasi-sistem' => $this->notificationData(),
            'mahasiswa-alumni' => $this->studentData(),
            'mitra-perusahaan' => $this->companyData(),
            'verifikasi-lowongan' => $this->jobVerificationData(),
            'laporan-komplain' => $this->reportData(),
            'chat-pelapor' => $this->conversationData(),
            'data-administrator' => $this->administratorData(),
            'roles-hak-akses' => $this->roleData(),
            'keamanan-backup' => $this->securityData(),
            default => [collect(), [], [], ''],
        };
    }

    private function activityData(): array
    {
        $items = collect();

        if (Schema::hasTable('admin_activity_logs')) {
            $items = $items->merge(DB::table('admin_activity_logs as l')
                ->leftJoin('users as u', 'u.id_user', '=', 'l.admin_user_id')
                ->orderByDesc('l.created_at')->limit(50)
                ->get(['l.module', 'l.event_type', 'l.description', 'l.created_at', 'u.full_name as actor'])
                ->map(fn ($r) => (object) ['module' => $r->module, 'event' => $r->event_type, 'description' => $r->description, 'actor' => $r->actor ?: 'Admin POLAR', 'created_at' => $r->created_at]));
        }

        if (Schema::hasTable('users')) {
            $items = $items->merge(DB::table('users')->orderByDesc('created_at')->limit(12)
                ->get(['full_name', 'role', 'created_at'])
                ->map(fn ($r) => (object) ['module' => 'Pengguna', 'event' => 'PENDAFTARAN', 'description' => $r->full_name.' membuat akun '.$r->role.'.', 'actor' => $r->full_name, 'created_at' => $r->created_at]));
        }
        if (Schema::hasTable('jobs') && Schema::hasTable('companies')) {
            $items = $items->merge(DB::table('jobs as j')->join('companies as c', 'c.id_company', '=', 'j.id_company')
                ->orderByDesc('j.created_at')->limit(12)->get(['j.title', 'j.status', 'j.created_at', 'c.company_name'])
                ->map(fn ($r) => (object) ['module' => 'Lowongan', 'event' => strtoupper((string) $r->status), 'description' => $r->company_name.' menambahkan lowongan '.$r->title.'.', 'actor' => $r->company_name, 'created_at' => $r->created_at]));
        }
        if (Schema::hasTable('orders') && Schema::hasTable('clients')) {
            $items = $items->merge(DB::table('orders as o')->join('clients as c', 'c.id_client', '=', 'o.id_client')
                ->orderByDesc('o.created_at')->limit(12)->get(['o.id_order', 'o.status', 'o.price', 'o.created_at', 'c.client_name'])
                ->map(fn ($r) => (object) ['module' => 'Proyek', 'event' => strtoupper((string) $r->status), 'description' => $r->client_name.' membuat pesanan #PRJ-'.$r->id_order.' senilai Rp '.number_format((float) $r->price, 0, ',', '.').'.', 'actor' => $r->client_name, 'created_at' => $r->created_at]));
        }

        $filtered = $this->filterCollection($items, ['module', 'event', 'description', 'actor']);
        $filtered = $filtered->sortByDesc(fn ($r) => strtotime((string) $r->created_at))->values();
        return [$this->paginateCollection($filtered), [
            ['label' => 'Waktu', 'key' => 'created_at'], ['label' => 'Modul', 'key' => 'module'], ['label' => 'Aktivitas', 'key' => 'description'], ['label' => 'Aktor / Sumber', 'key' => 'actor'], ['label' => 'Status', 'key' => 'event'],
        ], [['label' => 'Entri aktivitas', 'value' => $filtered->count()]], 'Aktivitas pendaftaran, lowongan, dan pesanan ditampilkan dari timestamp data yang tersedia. Log tindakan Admin akan tercatat setelah migrasi admin_activity_logs dijalankan.'];
    }

    private function notificationData(): array
    {
        if (!Schema::hasTable('notifications')) return [collect(), [], [], 'Tabel notifications belum tersedia.'];
        $query = DB::table('notifications as n')->leftJoin('users as u', 'u.id_user', '=', 'n.id_user')
            ->select(['n.id_notification', 'n.title', 'n.message', 'n.type', 'n.is_read', 'n.created_at', 'u.full_name', 'u.role', 'u.email'])
            ->selectRaw("CASE WHEN n.is_read = 1 THEN 'Dibaca' ELSE 'Belum dibaca' END as read_label")
            ->orderByDesc('n.created_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('n.title', 'like', '%'.$this->search.'%')->orWhere('n.message', 'like', '%'.$this->search.'%')->orWhere('u.full_name', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        $unread = DB::table('notifications')->where('is_read', 0)->count();
        return [$query->paginate(15), [
            ['label' => 'Tanggal', 'key' => 'created_at'], ['label' => 'Notifikasi', 'key' => 'title'], ['label' => 'Pesan', 'key' => 'message'], ['label' => 'Penerima', 'key' => 'full_name'], ['label' => 'Role', 'key' => 'role'], ['label' => 'Jenis', 'key' => 'type'], ['label' => 'Status', 'key' => 'read_label'],
        ], [['label' => 'Total notifikasi', 'value' => $total], ['label' => 'Belum dibaca', 'value' => $unread]], 'Pusat ini menampilkan notifikasi yang tersimpan untuk seluruh penerima. Admin tidak mengubah status baca milik akun mahasiswa/perusahaan/klien.' ];
    }

    private function studentData(): array
    {
        if (!Schema::hasTable('students')) return [collect(), [], [], 'Tabel students belum tersedia.'];
        $query = DB::table('students as s')->join('users as u', 'u.id_user', '=', 's.id_user')
            ->leftJoinSub(DB::table('student_portfolios')->selectRaw('id_student, COUNT(*) as portfolio_count')->groupBy('id_student'), 'pf', function ($join) {
                $join->on('pf.id_student', '=', DB::raw('CAST(s.id_student AS CHAR)'));
            })
            ->select(['s.id_student', 's.name', 's.student_number', 's.phone', 's.created_at', 'u.email', 'u.full_name', 'pf.portfolio_count'])
            ->orderByDesc('s.created_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('s.name', 'like', '%'.$this->search.'%')->orWhere('s.student_number', 'like', '%'.$this->search.'%')->orWhere('u.email', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID', 'key' => 'id_student'], ['label' => 'Mahasiswa', 'key' => 'name'], ['label' => 'NIM', 'key' => 'student_number'], ['label' => 'Email', 'key' => 'email'], ['label' => 'Telepon', 'key' => 'phone'], ['label' => 'Portofolio', 'key' => 'portfolio_count'], ['label' => 'Terdaftar', 'key' => 'created_at'],
        ], [['label' => 'Mahasiswa terdaftar', 'value' => $total]], 'Data berasal dari tabel students dan users. Jumlah portofolio dihitung dari student_portfolios berdasarkan id_student.' ];
    }

    private function companyData(): array
    {
        if (!Schema::hasTable('companies')) return [collect(), [], [], 'Tabel companies belum tersedia.'];
        $latestVerification = DB::table('company_verifications')->selectRaw('id_company, MAX(id_verification) as latest_id')->groupBy('id_company');
        $query = DB::table('companies as c')->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->leftJoin('company_profile_details as p', 'p.id_company', '=', 'c.id_company')
            ->leftJoinSub($latestVerification, 'lv', fn ($join) => $join->on('lv.id_company', '=', 'c.id_company'))
            ->leftJoin('company_verifications as v', 'v.id_verification', '=', 'lv.latest_id')
            ->leftJoinSub(DB::table('company_legal_documents')->selectRaw('id_company, COUNT(*) as document_count')->groupBy('id_company'), 'docs', fn ($join) => $join->on('docs.id_company', '=', 'c.id_company'))
            ->select(['c.id_company', 'c.company_name', 'c.address', 'c.phone', 'c.website', 'c.created_at', 'u.full_name as pic_name', 'u.email', 'p.industry_sector', 'p.ownership_type', 'v.verification_status', 'docs.document_count'])
            ->orderByDesc('c.created_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('c.company_name', 'like', '%'.$this->search.'%')->orWhere('u.full_name', 'like', '%'.$this->search.'%')->orWhere('u.email', 'like', '%'.$this->search.'%')->orWhere('c.address', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID', 'key' => 'id_company'], ['label' => 'Perusahaan', 'key' => 'company_name'], ['label' => 'Domisili', 'key' => 'address'], ['label' => 'PIC', 'key' => 'pic_name'], ['label' => 'Email', 'key' => 'email'], ['label' => 'Bidang Industri', 'key' => 'industry_sector'], ['label' => 'Dokumen', 'key' => 'document_count'], ['label' => 'Status Legalitas', 'key' => 'verification_status'],
        ], [['label' => 'Mitra terdaftar', 'value' => $total]], 'Status legalitas diambil dari catatan verifikasi terbaru pada company_verifications.' ];
    }

    private function jobVerificationData(): array
    {
        if (!Schema::hasTable('jobs')) return [collect(), [], [], 'Tabel jobs belum tersedia.'];
        $query = DB::table('jobs as j')->join('companies as c', 'c.id_company', '=', 'j.id_company')
            ->leftJoin('job_details as d', 'd.id_job', '=', 'j.id_job')
            ->select(['j.id_job', 'j.title', 'j.status', 'j.created_at', 'j.deadline', 'c.company_name', 'j.location', 'j.job_type', 'd.quota_students', 'd.conversion_sks', 'd.baak_review_status', 'd.baak_review_submitted_at'])
            ->where(function ($q) {
                $q->whereIn('d.baak_review_status', ['PENDING', 'SUBMITTED', 'UNDER_REVIEW'])
                    ->orWhereIn('j.status', ['PENDING', 'PENDING_VERIFICATION', 'SUBMITTED', 'UNDER_REVIEW']);
            })->orderByDesc('j.created_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('j.title', 'like', '%'.$this->search.'%')->orWhere('c.company_name', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID', 'key' => 'id_job'], ['label' => 'Posisi', 'key' => 'title'], ['label' => 'Perusahaan', 'key' => 'company_name'], ['label' => 'Tipe', 'key' => 'job_type'], ['label' => 'Lokasi', 'key' => 'location'], ['label' => 'Kuota', 'key' => 'quota_students'], ['label' => 'Konversi SKS', 'key' => 'conversion_sks'], ['label' => 'Review BAAK', 'key' => 'baak_review_status'], ['label' => 'Diajukan', 'key' => 'baak_review_submitted_at'],
        ], [['label' => 'Menunggu verifikasi', 'value' => $total]], 'Daftar mengikuti status baak_review_status pada job_details atau status pengajuan pada jobs.'];
    }

    private function reportData(): array
    {
        $items = collect();
        if (Schema::hasTable('student_issue_reports')) {
            $items = $items->merge(DB::table('student_issue_reports as r')->leftJoin('students as s', function ($join) {
                $join->on('s.student_number', '=', 'r.id_student')->orOn(DB::raw('CAST(s.id_student AS CHAR)'), '=', 'r.id_student');
            })->orderByDesc('r.created_at')->limit(100)->get(['r.ticket_code', 'r.category', 'r.subject', 'r.chronology', 'r.status', 'r.priority', 'r.created_at', 's.name as reporter', 'r.id_order'])
                ->map(fn ($r) => (object) ['ticket' => $r->ticket_code, 'category' => $r->category, 'subject' => $r->subject, 'description' => $r->chronology, 'status' => $r->status, 'priority' => $r->priority, 'created_at' => $r->created_at, 'reporter' => $r->reporter ?: 'Mahasiswa', 'source' => 'Mahasiswa', 'reference' => $r->id_order ? 'Order #'.$r->id_order : '—']));
        }
        if (Schema::hasTable('company_issue_reports')) {
            $items = $items->merge(DB::table('company_issue_reports as r')->join('companies as c', 'c.id_company', '=', 'r.id_company')->orderByDesc('r.created_at')->limit(100)->get(['r.ticket_code', 'r.category', 'r.subject', 'r.chronology', 'r.status', 'r.priority', 'r.created_at', 'c.company_name', 'r.id_job'])
                ->map(fn ($r) => (object) ['ticket' => $r->ticket_code, 'category' => $r->category, 'subject' => $r->subject, 'description' => $r->chronology, 'status' => $r->status, 'priority' => $r->priority, 'created_at' => $r->created_at, 'reporter' => $r->company_name, 'source' => 'Perusahaan', 'reference' => $r->id_job ? 'Job #'.$r->id_job : '—']));
        }
        if (Schema::hasTable('client_support_tickets')) {
            $items = $items->merge(DB::table('client_support_tickets as r')->join('clients as c', 'c.id_client', '=', 'r.id_client')->orderByDesc('r.created_at')->limit(100)->get(['r.ticket_code', 'r.category', 'r.subject', 'r.chronology', 'r.status', 'r.priority', 'r.created_at', 'c.client_name', 'r.id_order'])
                ->map(fn ($r) => (object) ['ticket' => $r->ticket_code, 'category' => $r->category, 'subject' => $r->subject, 'description' => $r->chronology, 'status' => $r->status, 'priority' => $r->priority, 'created_at' => $r->created_at, 'reporter' => $r->client_name, 'source' => 'Klien', 'reference' => $r->id_order ? 'Order #'.$r->id_order : '—']));
        }
        if (Schema::hasTable('issue_reports')) {
            $linkedReportIds = collect();
            foreach (['company_issue_reports', 'client_support_tickets'] as $sourceTable) {
                if (Schema::hasTable($sourceTable) && Schema::hasColumn($sourceTable, 'id_issue_report')) {
                    $linkedReportIds = $linkedReportIds->merge(DB::table($sourceTable)->whereNotNull('id_issue_report')->pluck('id_issue_report'));
                }
            }
            $generalReports = DB::table('issue_reports as r')->leftJoin('users as u', 'u.id_user', '=', 'r.id_user');
            if ($linkedReportIds->isNotEmpty()) $generalReports->whereNotIn('r.id_issue_report', $linkedReportIds->unique()->values());
            $items = $items->merge($generalReports->orderByDesc('r.created_at')->limit(100)->get(['r.id_issue_report', 'r.description', 'r.status', 'r.created_at', 'u.full_name', 'u.role'])
                ->map(fn ($r) => (object) ['ticket' => 'ISS-'.$r->id_issue_report, 'category' => 'Laporan umum', 'subject' => 'Laporan pengguna', 'description' => $r->description, 'status' => $r->status, 'priority' => 'NORMAL', 'created_at' => $r->created_at, 'reporter' => $r->full_name ?: 'Pengguna', 'source' => $r->role ?: 'Umum', 'reference' => '—']));
        }
        $items = $this->filterCollection($items, ['ticket', 'category', 'subject', 'description', 'reporter', 'source', 'status']);
        $items = $items->sortByDesc(fn ($r) => strtotime((string) $r->created_at))->values();
        $open = $items->filter(fn ($r) => !in_array(strtoupper((string) $r->status), ['RESOLVED', 'CLOSED', 'COMPLETED'], true))->count();
        return [$this->paginateCollection($items), [
            ['label' => 'Tiket', 'key' => 'ticket'], ['label' => 'Kategori', 'key' => 'category'], ['label' => 'Subjek', 'key' => 'subject'], ['label' => 'Pelapor', 'key' => 'reporter'], ['label' => 'Sumber', 'key' => 'source'], ['label' => 'Prioritas', 'key' => 'priority'], ['label' => 'Status', 'key' => 'status'], ['label' => 'Dibuat', 'key' => 'created_at'],
        ], [['label' => 'Total tiket', 'value' => $items->count()], ['label' => 'Belum selesai', 'value' => $open]], 'Laporan dihimpun dari student_issue_reports, company_issue_reports, client_support_tickets, dan issue_reports tanpa menggandakan record antar tabel.'];
    }

    private function conversationData(): array
    {
        if (!Schema::hasTable('conversations') || !Schema::hasTable('messages')) return [collect(), [], [], 'Tabel percakapan belum tersedia.'];
        $lastMessage = DB::table('messages')->selectRaw('id_conversation, MAX(id_message) as latest_message_id')->groupBy('id_conversation');
        $participants = DB::table('conversation_participants')->selectRaw("id_conversation, GROUP_CONCAT(COALESCE(display_name, organization_name) ORDER BY id_participant SEPARATOR ' • ') as participant_names")->groupBy('id_conversation');
        $query = DB::table('conversations as c')->leftJoinSub($lastMessage, 'lm', fn ($join) => $join->on('lm.id_conversation', '=', 'c.id_conversation'))
            ->leftJoin('messages as m', 'm.id_message', '=', 'lm.latest_message_id')
            ->leftJoin('users as u', 'u.id_user', '=', 'm.id_user')
            ->leftJoinSub($participants, 'p', fn ($join) => $join->on('p.id_conversation', '=', 'c.id_conversation'))
            ->select(['c.id_conversation', 'c.context_type', 'c.context_label', 'c.updated_at', 'm.message as last_message', 'm.sent_at', 'u.full_name as last_sender', 'p.participant_names'])
            ->orderByDesc('c.updated_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('c.context_label', 'like', '%'.$this->search.'%')->orWhere('m.message', 'like', '%'.$this->search.'%')->orWhere('p.participant_names', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID', 'key' => 'id_conversation'], ['label' => 'Konteks', 'key' => 'context_label'], ['label' => 'Jenis', 'key' => 'context_type'], ['label' => 'Peserta', 'key' => 'participant_names'], ['label' => 'Pesan Terakhir', 'key' => 'last_message'], ['label' => 'Pengirim', 'key' => 'last_sender'], ['label' => 'Aktivitas', 'key' => 'sent_at'],
        ], [['label' => 'Percakapan', 'value' => $total]], 'Daftar percakapan dibaca dari conversations, conversation_participants, dan messages. Panel mediasi belum mengirim pesan atas nama Admin pada tahap ini.'];
    }

    private function administratorData(): array
    {
        if (!Schema::hasTable('admins')) return [collect(), [], [], 'Tabel admins belum tersedia.'];
        $query = DB::table('admins as a')->join('users as u', 'u.id_user', '=', 'a.id_user')
            ->select(['a.id_admin', 'a.id_user', 'u.full_name', 'u.email', 'u.phone', 'u.created_at', 'a.created_at as admin_since'])
            ->orderBy('a.id_admin');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('u.full_name', 'like', '%'.$this->search.'%')->orWhere('u.email', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID Admin', 'key' => 'id_admin'], ['label' => 'ID User', 'key' => 'id_user'], ['label' => 'Nama', 'key' => 'full_name'], ['label' => 'Email', 'key' => 'email'], ['label' => 'Telepon', 'key' => 'phone'], ['label' => 'Terdaftar', 'key' => 'admin_since'],
        ], [['label' => 'Administrator', 'value' => $total]], 'Data administrator berasal dari tabel admins yang terhubung ke users.' ];
    }

    private function roleData(): array
    {
        if (!Schema::hasTable('users')) return [collect(), [], [], 'Tabel users belum tersedia.'];
        $query = DB::table('users')->select(['id_user', 'full_name', 'email', 'role', 'created_at'])->orderBy('role')->orderBy('full_name');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('full_name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%')->orWhere('role', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        $counts = DB::table('users')->select('role', DB::raw('COUNT(*) as total'))->groupBy('role')->pluck('total', 'role')->all();
        $summary = collect($counts)->map(fn ($v, $k) => ['label' => $k, 'value' => $v])->values()->all();
        return [$query->paginate(20), [
            ['label' => 'ID User', 'key' => 'id_user'], ['label' => 'Nama Pengguna', 'key' => 'full_name'], ['label' => 'Email', 'key' => 'email'], ['label' => 'Role', 'key' => 'role'], ['label' => 'Dibuat', 'key' => 'created_at'],
        ], $summary, 'Role dasar berasal dari kolom users.role (STUDENT, CLIENT, COMPANY, ADMIN). Matriks izin per modul seperti Figma belum memiliki tabel penyimpanan pada database yang dikirim, jadi belum ditampilkan sebagai kontrol yang bisa diubah.' ];
    }

    private function securityData(): array
    {
        return [collect(), [], [], ''];
    }

    private function filterCollection(Collection $items, array $keys): Collection
    {
        if ($this->search === '') return $items;
        $needle = mb_strtolower($this->search);
        return $items->filter(function ($item) use ($keys, $needle) {
            foreach ($keys as $key) {
                if (str_contains(mb_strtolower((string) data_get($item, $key)), $needle)) return true;
            }
            return false;
        })->values();
    }

    private function paginateCollection(Collection $items): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;
        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }
}
