<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Throwable;

class FreelancePayouts extends Component
{
    use ResolvesAdmin;

    public string $notice = '';
    public string $noticeType = 'success';
    public string $reviewNote = '';
    public string $payoutReference = '';
    public ?int $revealedAccountId = null;
    public string $revealedAccountNumber = '';

    public function mount(): void
    {
        $this->requireAdmin();
    }

    public function revealAccount(int $accountId): void
    {
        $this->requireAdmin();
        $account = DB::table('student_payout_accounts')->where('id_payout_account', $accountId)->first();
        abort_unless($account, 404);
        try {
            $this->revealedAccountNumber = Crypt::decryptString((string) $account->account_number_encrypted);
            $this->revealedAccountId = $accountId;
        } catch (Throwable $exception) {
            report($exception);
            $this->setNotice('Nomor rekening tidak dapat dibuka. Periksa APP_KEY dan data rekening mahasiswa.', 'error');
        }
    }

    public function hideAccount(): void
    {
        $this->revealedAccountId = null;
        $this->revealedAccountNumber = '';
    }

    public function verifyAccount(int $accountId): void
    {
        $admin = $this->requireAdmin();
        $data = $this->validate(['reviewNote' => ['nullable', 'string', 'max:1000']]);
        $account = DB::table('student_payout_accounts')->where('id_payout_account', $accountId)->first();
        abort_unless($account, 404);
        abort_unless(in_array($account->verification_status, ['PENDING_VERIFICATION', 'REJECTED'], true), 409, 'Rekening sudah diverifikasi.');

        DB::transaction(function () use ($account, $data): void {
            DB::table('student_payout_accounts')->where('id_student', $account->id_student)->update([
                'is_primary' => 0,
                'updated_at' => now(),
            ]);
            DB::table('student_payout_accounts')->where('id_payout_account', $account->id_payout_account)->update([
                'verification_status' => 'VERIFIED',
                'is_primary' => 1,
                'review_note' => filled($data['reviewNote'] ?? null) ? trim($data['reviewNote']) : null,
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('student_freelance_marketplace_payouts')) {
                DB::table('student_freelance_marketplace_payouts')
                    ->where('seller_student_id', (string) $account->id_student)
                    ->where('payout_status', 'WAITING_STUDENT_ACCOUNT')
                    ->update([
                        'payout_account_id' => $account->id_payout_account,
                        'payout_status' => 'READY_FOR_PAYOUT',
                        'holding_status' => 'RELEASE_READY',
                        'updated_at' => now(),
                    ]);
            }
        });

        $studentUserId = DB::table('students')->where('id_student', $account->id_student)->value('id_user');
        $this->notifyStudent($studentUserId ? (int) $studentUserId : null, 'Rekening pencairan terverifikasi', 'Rekening '.$account->provider_name.' atas nama '.$account->account_holder.' sudah diverifikasi Admin POLAR dan dapat digunakan untuk pencairan.', 'PAYOUT_ACCOUNT_VERIFIED');
        $this->recordAdminActivity('Pencairan Freelance', 'PAYOUT_ACCOUNT_VERIFIED', 'Memverifikasi rekening pencairan mahasiswa #'.$account->id_student.'.', 'payout_account', $accountId);
        $this->setNotice('Rekening berhasil diverifikasi. Antrean pencairan mahasiswa terkait diperbarui.');
        $this->reviewNote = '';
    }

    public function rejectAccount(int $accountId): void
    {
        $this->requireAdmin();
        $data = $this->validate(['reviewNote' => ['required', 'string', 'min:5', 'max:1000']]);
        $account = DB::table('student_payout_accounts')->where('id_payout_account', $accountId)->first();
        abort_unless($account, 404);
        DB::table('student_payout_accounts')->where('id_payout_account', $accountId)->update([
            'verification_status' => 'REJECTED',
            'is_primary' => 0,
            'review_note' => trim($data['reviewNote']),
            'updated_at' => now(),
        ]);
        $studentUserId = DB::table('students')->where('id_student', $account->id_student)->value('id_user');
        $this->notifyStudent($studentUserId ? (int) $studentUserId : null, 'Rekening pencairan perlu diperbaiki', 'Rekening '.$account->provider_name.' belum dapat diverifikasi: '.trim($data['reviewNote']), 'PAYOUT_ACCOUNT_REJECTED');
        $this->setNotice('Rekening ditolak dan mahasiswa sudah menerima catatan perbaikan.', 'error');
        $this->reviewNote = '';
    }

    /** Record a manual bank transfer only after the admin has actually sent the money. */
    public function markPayoutSent(int $payoutId): void
    {
        $this->requireAdmin();
        $data = $this->validate(['payoutReference' => ['required', 'string', 'min:4', 'max:120']]);

        $payout = DB::table('student_freelance_marketplace_payouts')->where('id_marketplace_payout', $payoutId)->first();
        abort_unless($payout, 404);
        abort_unless($payout->payout_status === 'READY_FOR_PAYOUT', 409, 'Pencairan belum siap atau sudah diproses.');
        abort_unless($payout->holding_status === 'RELEASE_READY', 409, 'Dana internal POLAR belum dilepas oleh persetujuan pemesan.');
        abort_unless($payout->payout_account_id, 409, 'Mahasiswa belum memiliki rekening utama terverifikasi.');
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $payout->marketplace_order_id)->first();
        abort_unless($order && strtoupper((string) $order->status) === 'COMPLETED', 409, 'Pesanan belum disetujui dan diselesaikan oleh pemesan.');
        $payment = DB::table('student_freelance_marketplace_payments')->where('id_marketplace_payment', $payout->marketplace_payment_id)->first();
        abort_unless($payment && strtoupper((string) $payment->status) === 'PAID', 409, 'Pembayaran Midtrans belum terverifikasi PAID.');
        $account = DB::table('student_payout_accounts')->where('id_payout_account', $payout->payout_account_id)->first();
        abort_unless($account && $account->verification_status === 'VERIFIED' && $account->is_primary, 409, 'Rekening pencairan tidak lagi terverifikasi.');

        DB::transaction(function () use ($payout, $data): void {
            $locked = DB::table('student_freelance_marketplace_payouts')->where('id_marketplace_payout', $payout->id_marketplace_payout)->lockForUpdate()->first();
            abort_unless($locked && $locked->payout_status === 'READY_FOR_PAYOUT' && $locked->holding_status === 'RELEASE_READY', 409, 'Status pencairan berubah.');
            $lockedOrder = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $locked->marketplace_order_id)->lockForUpdate()->first();
            $lockedPayment = DB::table('student_freelance_marketplace_payments')->where('id_marketplace_payment', $locked->marketplace_payment_id)->lockForUpdate()->first();
            abort_unless($lockedOrder && strtoupper((string) $lockedOrder->status) === 'COMPLETED', 409, 'Pesanan belum selesai.');
            abort_unless($lockedPayment && strtoupper((string) $lockedPayment->status) === 'PAID', 409, 'Pembayaran belum PAID.');
            DB::table('student_freelance_marketplace_payouts')->where('id_marketplace_payout', $payout->id_marketplace_payout)->update([
                'payout_status' => 'PAID',
                'holding_status' => 'RELEASED',
                'provider_reference' => trim($data['payoutReference']),
                'paid_at' => now(),
                'admin_note' => 'Transfer bank manual dikonfirmasi oleh Admin POLAR. Referensi: '.trim($data['payoutReference']),
                'updated_at' => now(),
            ]);
        });

        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $payout->marketplace_order_id)->first();
        $studentUserId = DB::table('students')->where('id_student', $payout->seller_student_id)->value('id_user');
        $amountLabel = 'Rp '.number_format((float) $payout->net_amount, 0, ',', '.');
        $orderLabel = $order?->order_code ?: ('Pesanan #'.$payout->marketplace_order_id);
        $this->notifyStudent(
            $studentUserId ? (int) $studentUserId : null,
            'Pencairan freelance berhasil',
            'Transfer '.$amountLabel.' untuk '.$orderLabel.' telah dikonfirmasi admin setelah dana benar-benar dikirim ke rekening terverifikasi. Referensi transfer: '.trim($data['payoutReference']),
            'FREELANCE_PAYOUT_PAID'
        );
        $this->recordAdminActivity('Pencairan Freelance', 'PAYOUT_RECORDED_PAID', 'Mencatat pencairan marketplace #'.$payoutId.' telah ditransfer. Referensi: '.trim($data['payoutReference']), 'marketplace_payout', $payoutId);
        $this->payoutReference = '';
        $this->setNotice('Pencairan dicatat selesai. Pastikan dana memang sudah ditransfer melalui bank / provider sebelum mengonfirmasi tindakan ini.');
    }

    private function notifyStudent(?int $userId, string $title, string $message, string $type): void
    {
        if (! $userId || ! Schema::hasTable('notifications')) return;
        $values = ['id_user' => $userId, 'title' => $title, 'message' => $message, 'type' => $type, 'is_read' => 0, 'created_at' => now(), 'updated_at' => now()];
        $insert = [];
        foreach ($values as $column => $value) if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
        if (isset($insert['id_user'], $insert['title'], $insert['message'])) DB::table('notifications')->insert($insert);
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $pendingAccounts = Schema::hasTable('student_payout_accounts')
            ? DB::table('student_payout_accounts as a')
                ->join('students as s', 's.id_student', '=', 'a.id_student')
                ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
                ->whereIn('a.verification_status', ['PENDING_VERIFICATION', 'REJECTED'])
                ->orderBy('a.created_at')->get(['a.*', 's.name as student_name', 'u.full_name as user_name', 'u.email'])
            : collect();

        $payouts = collect();
        if (Schema::hasTable('student_freelance_marketplace_payouts')) {
            $payouts = DB::table('student_freelance_marketplace_payouts as p')
                ->join('student_freelance_marketplace_orders as o', 'o.id_marketplace_order', '=', 'p.marketplace_order_id')
                ->join('students as s', 's.id_student', '=', 'p.seller_student_id')
                ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
                ->leftJoin('student_payout_accounts as a', 'a.id_payout_account', '=', 'p.payout_account_id')
                ->whereIn('p.payout_status', ['WAITING_STUDENT_ACCOUNT', 'READY_FOR_PAYOUT'])
                ->orderBy('p.created_at')->get([
                    'p.*', 'o.order_code', 'o.service_title', 's.name as student_name', 'u.full_name as user_name',
                    'a.provider_name', 'a.account_holder', 'a.account_last4', 'a.verification_status as account_status',
                ]);
        }

        return view('livewire.admin.freelance-payouts', compact('pendingAccounts', 'payouts'))
            ->layout('layouts.admin', ['activeMenu' => 'freelance-payouts', 'pageTitle' => 'Pencairan Freelance', 'adminUser' => $admin]);
    }

    private function setNotice(string $message, string $type = 'success'): void
    {
        $this->notice = $message;
        $this->noticeType = $type;
    }
}
