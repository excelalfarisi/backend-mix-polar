<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class FreelancePayouts extends Component
{
    use ResolvesAdmin;

    public string $notice = '';
    public string $noticeType = 'success';
    public string $payoutReference = '';

    public function mount(): void
    {
        $this->requireAdmin();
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
        abort_unless($payout->payout_account_id, 409, 'Mahasiswa belum memiliki rekening utama aktif.');

        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $payout->marketplace_order_id)->first();
        abort_unless($order && strtoupper((string) $order->status) === 'COMPLETED', 409, 'Pesanan belum disetujui dan diselesaikan oleh pemesan.');
        $payment = DB::table('student_freelance_marketplace_payments')->where('id_marketplace_payment', $payout->marketplace_payment_id)->first();
        abort_unless($payment && strtoupper((string) $payment->status) === 'PAID', 409, 'Pembayaran Midtrans belum terverifikasi PAID.');
        $account = DB::table('student_payout_accounts')->where('id_payout_account', $payout->payout_account_id)->first();
        abort_unless($account && $account->verification_status === 'VERIFIED' && $account->is_primary, 409, 'Rekening pencairan tidak aktif atau bukan rekening utama.');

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
        if ($studentUserId && Schema::hasTable('notifications')) {
            $values = [
                'id_user' => (int) $studentUserId,
                'title' => 'Pencairan freelance berhasil',
                'message' => 'Transfer '.$amountLabel.' untuk '.$orderLabel.' telah dikonfirmasi admin setelah dana benar-benar dikirim ke rekening utama. Referensi transfer: '.trim($data['payoutReference']),
                'type' => 'FREELANCE_PAYOUT_PAID',
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $insert = [];
            foreach ($values as $column => $value) {
                if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
            }
            if (isset($insert['id_user'], $insert['title'], $insert['message'])) DB::table('notifications')->insert($insert);
        }

        $this->recordAdminActivity('Pencairan Freelance', 'PAYOUT_RECORDED_PAID', 'Mencatat pencairan marketplace #'.$payoutId.' telah ditransfer. Referensi: '.trim($data['payoutReference']), 'marketplace_payout', $payoutId);
        $this->payoutReference = '';
        $this->setNotice('Pencairan dicatat selesai. Pastikan dana memang sudah ditransfer melalui bank / provider sebelum mengonfirmasi tindakan ini.');
    }

    public function render()
    {
        $admin = $this->requireAdmin();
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

        return view('livewire.admin.freelance-payouts', compact('payouts'))
            ->layout('layouts.admin', ['activeMenu' => 'freelance-payouts', 'pageTitle' => 'Pencairan Freelance', 'adminUser' => $admin]);
    }

    private function setNotice(string $message, string $type = 'success'): void
    {
        $this->notice = $message;
        $this->noticeType = $type;
    }
}
