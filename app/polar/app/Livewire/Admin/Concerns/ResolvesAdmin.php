<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        abort_unless(in_array($status, ['APPROVED', 'REJECTED'], true), 422);
        abort_unless(Schema::hasTable('company_verifications') && Schema::hasTable('companies'), 503);

        return DB::transaction(function () use ($companyId, $status, $reason): string {
            $verification = DB::table('company_verifications')
                ->where('id_company', $companyId)
                ->orderByDesc('id_verification')
                ->lockForUpdate()
                ->first();

            abort_unless(
                $verification && strtoupper((string) $verification->verification_status) === 'PENDING',
                409,
                'Pengajuan perusahaan sudah diproses atau tidak lagi menunggu verifikasi.'
            );

            $company = DB::table('companies')
                ->where('id_company', $companyId)
                ->lockForUpdate()
                ->first(['id_company', 'id_user', 'company_name']);

            abort_unless($company, 404, 'Data perusahaan tidak ditemukan.');

            DB::table('company_verifications')
                ->where('id_verification', $verification->id_verification)
                ->update([
                    'verification_status' => $status,
                    'verified_at' => now(),
                    'rejection_reason' => $status === 'REJECTED' ? trim((string) $reason) : null,
                ]);

            if (! empty($company->id_user) && Schema::hasTable('notifications')) {
                $notificationColumns = Schema::getColumnListing('notifications');
                $notification = [
                    'id_user' => (int) $company->id_user,
                    'title' => $status === 'APPROVED'
                        ? 'Verifikasi mitra disetujui'
                        : 'Verifikasi mitra memerlukan perbaikan',
                    'message' => $status === 'APPROVED'
                        ? 'Data perusahaan '.$company->company_name.' telah disetujui oleh Admin POLAR.'
                        : 'Verifikasi perusahaan '.$company->company_name.' belum dapat disetujui. Catatan Admin: '.trim((string) $reason),
                    'type' => 'COMPANY_VERIFICATION_'.$status,
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $notification = array_intersect_key($notification, array_flip($notificationColumns));
                if (isset($notification['id_user'], $notification['title'], $notification['message'])) {
                    DB::table('notifications')->insert($notification);
                }
            }

            $event = 'COMPANY_'.$status;
            $description = $status === 'APPROVED'
                ? 'Menyetujui verifikasi akun perusahaan '.$company->company_name.' (#'.$companyId.').'
                : 'Menolak verifikasi akun perusahaan '.$company->company_name.' (#'.$companyId.'). Alasan: '.trim((string) $reason);

            $this->recordAdminActivity('Mitra Perusahaan', $event, $description, 'company', $companyId);

            return (string) $company->company_name;
        });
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
