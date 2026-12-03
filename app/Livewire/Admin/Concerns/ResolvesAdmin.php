<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

trait ResolvesAdmin
{
    /**
     * Only accounts with ADMIN role and an admins record may enter the portal.
     * The unauthenticated demo account is available exclusively in local mode.
     */
    protected function requireAdmin(): object
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'ADMIN', 403);

            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
            $adminExists = DB::table('admins')->where('id_user', $userId)->exists();
            abort_unless($adminExists, 403);

            return $user;
        }

        abort_unless(app()->environment('local'), 403);

        // Demo access is permitted only from loopback hosts. Do not expose the
        // unauthenticated demo administrator through ngrok or another public host.
        $host = strtolower((string) request()->getHost());
        abort_unless(in_array($host, ['localhost', '127.0.0.1', '::1'], true), 403);

        $email = config('polar.demo_admin_email', 'demo.admin.dosen@polar.test');
        $user = DB::table('users')
            ->where('email', $email)
            ->where('role', 'ADMIN')
            ->first();

        abort_unless($user, 403, 'Akun demo Admin tidak ditemukan.');
        abort_unless(DB::table('admins')->where('id_user', $user->id_user)->exists(), 403);

        return $user;
    }


    /**
     * Apply a company verification decision atomically.
     *
     * company_verifications is the source of truth for whether a COMPANY
     * account may log in. The login flow must check the newest verification
     * record and allow access only when verification_status === 'APPROVED'.
     */
    protected function reviewCompanyVerification(int $companyId, string $status, ?string $reason = null): string
    {
        $this->requireAdmin();

        $status = strtoupper(trim($status));
        abort_unless(in_array($status, ['APPROVED', 'REJECTED'], true), 422);
        abort_unless(Schema::hasTable('company_verifications') && Schema::hasTable('companies'), 503);
        abort_unless(Schema::hasColumn('company_verifications', 'id_company')
            && Schema::hasColumn('company_verifications', 'verification_status'), 503);

        // Commit the verification decision independently from optional notification/audit work.
        // A missing optional column or notification failure must never roll back approval.
        $result = DB::transaction(function () use ($companyId, $status, $reason): array {
            $company = DB::table('companies')
                ->where('id_company', $companyId)
                ->lockForUpdate()
                ->first(['id_company', 'id_user', 'company_name']);

            if (! $company) {
                throw new \RuntimeException('Data perusahaan tidak ditemukan. Muat ulang antrean verifikasi.');
            }

            $verificationQuery = DB::table('company_verifications')
                ->where('id_company', $companyId);
            if (Schema::hasColumn('company_verifications', 'id_verification')) {
                $verificationQuery->orderByDesc('id_verification');
            } elseif (Schema::hasColumn('company_verifications', 'verified_at')) {
                $verificationQuery->orderByDesc('verified_at');
            }
            $verification = $verificationQuery->lockForUpdate()->first();

            // Older company accounts may predate the verification table workflow.
            // Create a PENDING record on demand so Admin can still review them.
            if (! $verification) {
                $verificationColumns = array_flip(Schema::getColumnListing('company_verifications'));
                $pendingRecord = array_intersect_key([
                    'id_company' => $companyId,
                    'verification_status' => 'PENDING',
                    'document_url' => null,
                    'verified_at' => null,
                    'rejection_reason' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $verificationColumns);
                DB::table('company_verifications')->insert($pendingRecord);

                $verificationQuery = DB::table('company_verifications')->where('id_company', $companyId);
                if (Schema::hasColumn('company_verifications', 'id_verification')) {
                    $verificationQuery->orderByDesc('id_verification');
                } elseif (Schema::hasColumn('company_verifications', 'verified_at')) {
                    $verificationQuery->orderByDesc('verified_at');
                }
                $verification = $verificationQuery->lockForUpdate()->first();
            }

            if (! $verification) {
                throw new \RuntimeException('Catatan verifikasi perusahaan gagal dibuat. Periksa struktur company_verifications.');
            }

            $currentStatus = strtoupper((string) ($verification->verification_status ?? ''));
            if ($currentStatus === $status) {
                return [
                    'company_name' => (string) $company->company_name,
                    'id_user' => (int) ($company->id_user ?? 0),
                    'changed' => false,
                ];
            }

            if ($currentStatus !== 'PENDING') {
                throw new \RuntimeException('Pengajuan ini sudah diproses dengan status '.$currentStatus.'. Muat ulang halaman untuk melihat status terbaru.');
            }

            $updates = ['verification_status' => $status];
            if (Schema::hasColumn('company_verifications', 'verified_at')) {
                $updates['verified_at'] = now();
            }
            if (Schema::hasColumn('company_verifications', 'rejection_reason')) {
                $updates['rejection_reason'] = $status === 'REJECTED' ? trim((string) $reason) : null;
            }

            $verificationKey = Schema::hasColumn('company_verifications', 'id_verification')
                ? 'id_verification'
                : 'id_company';
            $verificationValue = Schema::hasColumn('company_verifications', 'id_verification')
                ? $verification->id_verification
                : $companyId;

            DB::table('company_verifications')
                ->where($verificationKey, $verificationValue)
                ->update($updates);

            return [
                'company_name' => (string) $company->company_name,
                'id_user' => (int) ($company->id_user ?? 0),
                'changed' => true,
            ];
        }, 3);

        if (! $result['changed']) {
            return $result['company_name'];
        }

        // In-app notification is best-effort; it must not block the approval itself.
        try {
            if ($result['id_user'] > 0 && Schema::hasTable('notifications')) {
                $columns = array_flip(Schema::getColumnListing('notifications'));
                $notification = array_intersect_key([
                    'id_user' => $result['id_user'],
                    'title' => $status === 'APPROVED'
                        ? 'Verifikasi mitra disetujui'
                        : 'Verifikasi mitra memerlukan perbaikan',
                    'message' => $status === 'APPROVED'
                        ? 'Pendaftaran perusahaan '.$result['company_name'].' telah disetujui oleh Admin POLAR.'
                        : 'Pendaftaran perusahaan '.$result['company_name'].' belum dapat disetujui. Catatan Admin: '.trim((string) $reason),
                    'type' => 'COMPANY_VERIFICATION_'.$status,
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $columns);

                if (isset($notification['id_user'], $notification['title'])) {
                    DB::table('notifications')->insert($notification);
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('POLAR company verification notification failed after decision was saved.', [
                'company_id' => $companyId,
                'status' => $status,
                'error' => $exception->getMessage(),
            ]);
        }

        try {
            $decisionLabel = $status === 'APPROVED' ? 'Menyetujui' : 'Menolak';
            $description = $decisionLabel.' verifikasi perusahaan '.$result['company_name'].' (#'.$companyId.').';
            if ($status === 'REJECTED' && trim((string) $reason) !== '') {
                $description .= ' Alasan: '.trim((string) $reason);
            }
            $this->recordAdminActivity('Mitra Perusahaan', 'COMPANY_'.$status, $description, 'company', $companyId);
        } catch (\Throwable $exception) {
            Log::warning('POLAR company verification audit log failed after decision was saved.', [
                'company_id' => $companyId,
                'status' => $status,
                'error' => $exception->getMessage(),
            ]);
        }

        return $result['company_name'];
    }

    /**
     * Apply a job review decision once, regardless of whether it came from the
     * dashboard shortcut or the dedicated verification queue.
     */
    protected function reviewJobVerification(int $jobId, string $status, ?string $reason = null): string
    {
        $this->requireAdmin();
        $status = strtoupper(trim($status));
        abort_unless(in_array($status, ['APPROVED', 'REJECTED'], true), 422);
        abort_unless(Schema::hasTable('jobs') && Schema::hasTable('companies'), 503, 'Tabel lowongan atau perusahaan belum tersedia.');

        $result = DB::transaction(function () use ($jobId, $status, $reason): array {
            $job = DB::table('jobs')->where('id_job', $jobId)->lockForUpdate()->first();
            if (! $job) {
                throw new \RuntimeException('Lowongan tidak ditemukan. Muat ulang antrean verifikasi.');
            }

            $detail = null;
            if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'id_job')) {
                $detail = DB::table('job_details')->where('id_job', $jobId)->lockForUpdate()->first();
            }

            // Some legacy job_details rows have baak_review_status=APPROVED as a
            // database default even though jobs.status is still pending. Treat a
            // pending value in either source as an item that Admin must review.
            $jobStatus = strtoupper(trim((string) ($job->status ?? '')));
            $detailStatus = strtoupper(trim((string) ($detail->baak_review_status ?? '')));
            $pendingStatuses = ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_REVIEW', 'PENDING_ADMIN', 'IN_REVIEW'];
            $isPending = in_array($jobStatus, $pendingStatuses, true)
                || in_array($detailStatus, $pendingStatuses, true);
            $isApproved = in_array($jobStatus, ['PUBLISHED', 'ACTIVE', 'OPEN'], true)
                && ($detailStatus === '' || $detailStatus === 'APPROVED');
            $isRejected = $jobStatus === 'REJECTED' || in_array($detailStatus, ['REJECTED', 'REVISION_REQUESTED'], true);
            $reviewStatus = $isPending ? 'PENDING' : ($isRejected ? 'REJECTED' : ($isApproved ? 'APPROVED' : ($detailStatus ?: $jobStatus ?: 'UNKNOWN')));

            if ($status === 'APPROVED' && $isApproved) {
                return ['title' => (string) $job->title, 'id_user' => (int) DB::table('companies')->where('id_company', $job->id_company)->value('id_user'), 'changed' => false];
            }
            if ($status === 'REJECTED' && $isRejected) {
                return ['title' => (string) $job->title, 'id_user' => (int) DB::table('companies')->where('id_company', $job->id_company)->value('id_user'), 'changed' => false];
            }

            if (! $isPending) {
                throw new \RuntimeException('Lowongan ini tidak berada dalam antrean verifikasi. Status saat ini: '.$reviewStatus.'. Muat ulang halaman untuk melihat status terbaru.');
            }

            if ($detail && Schema::hasColumn('job_details', 'baak_review_status')) {
                $detailUpdate = ['baak_review_status' => $status];
                if (Schema::hasColumn('job_details', 'baak_reviewed_at')) $detailUpdate['baak_reviewed_at'] = now();
                if (Schema::hasColumn('job_details', 'baak_review_note')) $detailUpdate['baak_review_note'] = $status === 'REJECTED' ? trim((string) $reason) : 'Disetujui oleh Admin POLAR.';
                if (Schema::hasColumn('job_details', 'updated_at')) $detailUpdate['updated_at'] = now();
                DB::table('job_details')->where('id_job', $jobId)->update($detailUpdate);
            }

            $jobUpdate = [];
            if (Schema::hasColumn('jobs', 'status')) $jobUpdate['status'] = $status === 'APPROVED' ? 'PUBLISHED' : 'REJECTED';
            if (Schema::hasColumn('jobs', 'updated_at')) $jobUpdate['updated_at'] = now();
            if ($jobUpdate !== []) DB::table('jobs')->where('id_job', $jobId)->update($jobUpdate);

            $companyUserId = (int) DB::table('companies')->where('id_company', $job->id_company)->value('id_user');

            return ['title' => (string) $job->title, 'id_user' => $companyUserId, 'changed' => true];
        }, 3);

        if ($result['changed']) {
            try {
                if ($result['id_user'] > 0 && Schema::hasTable('notifications')) {
                    $columns = array_flip(Schema::getColumnListing('notifications'));
                    $notification = array_intersect_key([
                        'id_user' => $result['id_user'],
                        'title' => $status === 'APPROVED' ? 'Lowongan berhasil diverifikasi' : 'Lowongan memerlukan perbaikan',
                        'message' => $status === 'APPROVED'
                            ? 'Lowongan “'.$result['title'].'” telah disetujui dan dipublikasikan oleh Admin POLAR.'
                            : 'Pengajuan lowongan “'.$result['title'].'” belum dapat dipublikasikan. Catatan Admin: '.trim((string) $reason),
                        'type' => 'JOB_VERIFICATION_'.$status,
                        'is_read' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ], $columns);
                    if (isset($notification['id_user'], $notification['title'])) {
                        DB::table('notifications')->insert($notification);
                    }
                }
            } catch (\Throwable $exception) {
                Log::warning('POLAR job verification notification failed after decision was saved.', [
                    'job_id' => $jobId, 'status' => $status, 'error' => $exception->getMessage(),
                ]);
            }

            try {
                $description = ($status === 'APPROVED' ? 'Menyetujui dan memublikasikan' : 'Menolak') .' lowongan “'.$result['title'].'” (#'.$jobId.').';
                if ($status === 'REJECTED' && trim((string) $reason) !== '') $description .= ' Alasan: '.trim((string) $reason);
                $this->recordAdminActivity('Verifikasi Lowongan', 'JOB_'.$status, $description, 'job', $jobId);
            } catch (\Throwable $exception) {
                Log::warning('POLAR job verification audit log failed after decision was saved.', [
                    'job_id' => $jobId, 'status' => $status, 'error' => $exception->getMessage(),
                ]);
            }
        }

        return $result['title'];
    }

    protected function adminUserId(): int
    {
        $user = $this->requireAdmin();

        return (int) ($user->id_user ?? $user->getAuthIdentifier());
    }

    protected function recordAdminActivity(string $module, string $event, string $description, ?string $subjectType = null, ?int $subjectId = null): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('admin_activity_logs')) {
            return;
        }

        DB::table('admin_activity_logs')->insert([
            'admin_user_id' => $this->adminUserId(),
            'module' => $module,
            'event_type' => $event,
            'description' => $description,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }
}
