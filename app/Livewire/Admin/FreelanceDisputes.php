<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Throwable;

class FreelanceDisputes extends Component
{
    use ResolvesAdmin;

    public string $search = '';
    public string $adminNote = '';
    public ?int $selectedDisputeId = null;

    public function mount(): void
    {
        $this->requireAdmin();
        $requestedDispute = (int) request()->query('dispute', 0);
        if ($requestedDispute > 0 && $this->disputeExists($requestedDispute)) {
            $this->selectedDisputeId = $requestedDispute;
        }
    }

    public function selectDispute(int $disputeId): void
    {
        $this->requireAdmin();
        abort_unless($this->disputeExists($disputeId), 404);
        $this->selectedDisputeId = $disputeId;
        $this->adminNote = '';
        $this->resetValidation();
    }

    public function resolveDispute(int $disputeId, string $decision): void
    {
        $admin = $this->requireAdmin();
        abort_unless(in_array($decision, ['REFUND_BUYER', 'CONTINUE_PROJECT', 'RELEASE_TO_SELLER'], true), 422);

        $validated = $this->validate([
            'adminNote' => ['required', 'string', 'min:20', 'max:3000'],
        ], [
            'adminNote.required' => 'Catatan keputusan admin wajib diisi.',
            'adminNote.min' => 'Catatan keputusan minimal 20 karakter.',
        ]);

        try {
            $result = DB::transaction(function () use ($disputeId, $decision, $validated, $admin): array {
                $dispute = DB::table('student_freelance_marketplace_disputes')
                    ->where('id_dispute', $disputeId)
                    ->lockForUpdate()
                    ->first();

                if (! $dispute) {
                    throw new DomainException('Pengajuan pembatalan tidak ditemukan. Muat ulang halaman Admin.');
                }

                if (! in_array(strtoupper((string) $dispute->status), ['UNDER_REVIEW', 'APPEALED'], true)) {
                    throw new DomainException('Pengajuan ini sudah diputus sebelumnya. Muat ulang daftar moderasi.');
                }

                $order = DB::table('student_freelance_marketplace_orders')
                    ->where('id_marketplace_order', $dispute->marketplace_order_id)
                    ->lockForUpdate()
                    ->first();

                if (! $order) {
                    throw new DomainException('Pesanan terkait tidak ditemukan. Keputusan tidak disimpan.');
                }

                $now = now();
                $note = trim((string) $validated['adminNote']);
                $adminUserId = (int) ($admin->id_user ?? $admin->getAuthIdentifier());
                $message = '';
                $event = '';

                if ($decision === 'REFUND_BUYER') {
                    // An admin may decide before the 48-hour review window expires once
                    // the evidence is sufficient. The deadline is a review target, not
                    // a hard lock that causes the active button to throw a 409 error.
                    if (! Schema::hasTable('student_freelance_marketplace_payments')) {
                        throw new DomainException('Data pembayaran belum tersedia. Pastikan migrasi marketplace sudah dijalankan.');
                    }

                    $payment = DB::table('student_freelance_marketplace_payments')
                        ->where('marketplace_order_id', $order->id_marketplace_order)
                        ->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])
                        ->orderByDesc('id_marketplace_payment')
                        ->lockForUpdate()
                        ->first();

                    if (! $payment) {
                        throw new DomainException('Pembayaran pesanan belum terverifikasi. Refund belum dapat disetujui.');
                    }

                    if (! Schema::hasTable('student_freelance_marketplace_payouts')) {
                        throw new DomainException('Ledger pencairan belum tersedia. Jalankan migrasi marketplace terlebih dahulu.');
                    }

                    $payout = DB::table('student_freelance_marketplace_payouts')
                        ->where('marketplace_order_id', $order->id_marketplace_order)
                        ->lockForUpdate()
                        ->first();

                    if ($payout && ! empty($payout->paid_at)) {
                        throw new DomainException('Dana sudah tercatat dicairkan ke penyedia jasa. Refund tidak dapat diproses dari antrean sengketa ini.');
                    }

                    $payoutValues = [
                        'marketplace_payment_id' => (int) $payment->id_marketplace_payment,
                        'seller_student_id' => (string) $order->seller_student_id,
                        'gross_amount' => (float) $payment->amount,
                        'platform_fee' => (float) ($payout->platform_fee ?? 0),
                        'net_amount' => (float) $payment->amount,
                        'holding_status' => 'REFUND_PENDING',
                        'payout_status' => 'REFUND_PENDING',
                        'payout_provider' => (string) ($payout->payout_provider ?? 'MANUAL_BANK_TRANSFER'),
                        'admin_note' => 'Keputusan Admin: refund pembeli disetujui. Pengembalian dana ke payment provider masih menunggu proses resmi. '.$note,
                        'updated_at' => $now,
                    ];

                    if ($payout) {
                        DB::table('student_freelance_marketplace_payouts')
                            ->where('id_marketplace_payout', $payout->id_marketplace_payout)
                            ->update($payoutValues);
                    } else {
                        DB::table('student_freelance_marketplace_payouts')->insert($payoutValues + [
                            'payout_account_id' => null,
                            'requested_at' => null,
                            'created_at' => $now,
                        ]);
                    }

                    DB::table('student_freelance_marketplace_orders')
                        ->where('id_marketplace_order', $order->id_marketplace_order)
                        ->update([
                            'status' => 'CANCELLED',
                            'under_review_at' => null,
                            'updated_at' => $now,
                        ]);

                    DB::table('student_freelance_marketplace_disputes')
                        ->where('id_dispute', $disputeId)
                        ->update([
                            'status' => 'RESOLVED',
                            'decision' => $decision,
                            'refund_status' => 'PENDING_PROVIDER_REFUND',
                            'admin_note' => $note,
                            'decided_by_user_id' => $adminUserId,
                            'decided_at' => $now,
                            'updated_at' => $now,
                        ]);

                    // Reputation is auxiliary; a missing optional reputation table
                    // must not prevent the cancellation/refund decision from saving.
                    $this->addReputationEvent(
                        (string) $order->seller_student_id,
                        'DISPUTE_UPHELD',
                        'MARKETPLACE_DISPUTE',
                        $disputeId,
                        -10,
                        'Sengketa diputus merugikan penyedia jasa oleh Admin POLAR.'
                    );

                    $event = 'DISPUTE_REFUND_APPROVED';
                    $message = 'Admin menyetujui pengembalian dana untuk pesanan '.$order->order_code.'. Status refund tercatat menunggu proses resmi dari payment provider.';
                } elseif ($decision === 'CONTINUE_PROJECT') {
                    $restoreStatus = strtoupper((string) ($dispute->order_status_before_dispute ?: 'IN_PROGRESS'));
                    if (! in_array($restoreStatus, ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED'], true)) {
                        $restoreStatus = 'IN_PROGRESS';
                    }

                    DB::table('student_freelance_marketplace_orders')
                        ->where('id_marketplace_order', $order->id_marketplace_order)
                        ->update([
                            'status' => $restoreStatus,
                            'under_review_at' => null,
                            'updated_at' => $now,
                        ]);

                    if (Schema::hasTable('student_freelance_marketplace_payouts')) {
                        DB::table('student_freelance_marketplace_payouts')
                            ->where('marketplace_order_id', $order->id_marketplace_order)
                            ->update([
                                'holding_status' => 'INTERNAL_HOLD',
                                'payout_status' => 'AWAITING_BUYER_COMPLETION',
                                'admin_note' => 'Proyek dilanjutkan sesuai status sebelum pemeriksaan. '.$note,
                                'updated_at' => $now,
                            ]);
                    }

                    DB::table('student_freelance_marketplace_disputes')
                        ->where('id_dispute', $disputeId)
                        ->update([
                            'status' => 'RESOLVED',
                            'decision' => $decision,
                            'refund_status' => 'NOT_REQUESTED',
                            'admin_note' => $note,
                            'decided_by_user_id' => $adminUserId,
                            'decided_at' => $now,
                            'updated_at' => $now,
                        ]);

                    $event = 'DISPUTE_PROJECT_CONTINUED';
                    $message = 'Admin memutuskan proyek '.$order->order_code.' dilanjutkan. Status pekerjaan telah dipulihkan.';
                } else {
                    if (! Schema::hasTable('student_freelance_marketplace_payments')) {
                        throw new DomainException('Data pembayaran belum tersedia. Pastikan migrasi marketplace sudah dijalankan.');
                    }

                    $payment = DB::table('student_freelance_marketplace_payments')
                        ->where('marketplace_order_id', $order->id_marketplace_order)
                        ->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])
                        ->orderByDesc('id_marketplace_payment')
                        ->lockForUpdate()
                        ->first();

                    if (! $payment) {
                        throw new DomainException('Dana belum terverifikasi dibayar. Dana tidak dapat dilepas ke mahasiswa.');
                    }
                    if (! Schema::hasTable('student_freelance_marketplace_payouts')) {
                        throw new DomainException('Ledger pencairan belum tersedia. Jalankan migrasi marketplace terlebih dahulu.');
                    }

                    $payoutAccount = Schema::hasTable('student_payout_accounts')
                        ? DB::table('student_payout_accounts')
                            ->where('id_student', (string) $order->seller_student_id)
                            ->where('verification_status', 'VERIFIED')
                            ->where('is_primary', 1)
                            ->orderByDesc('id_payout_account')
                            ->first()
                        : null;

                    DB::table('student_freelance_marketplace_orders')
                        ->where('id_marketplace_order', $order->id_marketplace_order)
                        ->update([
                            'status' => 'COMPLETED',
                            'completed_at' => $now,
                            'under_review_at' => null,
                            'updated_at' => $now,
                        ]);

                    DB::table('student_freelance_marketplace_payouts')->updateOrInsert(
                        ['marketplace_order_id' => $order->id_marketplace_order],
                        [
                            'marketplace_payment_id' => (int) $payment->id_marketplace_payment,
                            'seller_student_id' => (string) $order->seller_student_id,
                            'payout_account_id' => $payoutAccount->id_payout_account ?? null,
                            'gross_amount' => (float) $payment->amount,
                            'platform_fee' => 0,
                            'net_amount' => (float) $payment->amount,
                            'holding_status' => 'RELEASE_READY',
                            'payout_status' => $payoutAccount ? 'READY_FOR_PAYOUT' : 'WAITING_STUDENT_ACCOUNT',
                            'payout_provider' => 'MANUAL_BANK_TRANSFER',
                            'requested_at' => $now,
                            'admin_note' => 'Admin memutuskan hasil pekerjaan diterima dan payout masuk antrean internal. '.$note,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );

                    DB::table('student_freelance_marketplace_disputes')
                        ->where('id_dispute', $disputeId)
                        ->update([
                            'status' => 'RESOLVED',
                            'decision' => $decision,
                            'refund_status' => 'NOT_REQUESTED',
                            'admin_note' => $note,
                            'decided_by_user_id' => $adminUserId,
                            'decided_at' => $now,
                            'updated_at' => $now,
                        ]);

                    $this->addReputationEvent(
                        (string) $order->seller_student_id,
                        'JOB_COMPLETED',
                        'MARKETPLACE_ORDER',
                        (int) $order->id_marketplace_order,
                        2,
                        'Pekerjaan diselesaikan melalui keputusan Admin POLAR.'
                    );

                    $event = 'DISPUTE_RELEASE_TO_SELLER';
                    $message = 'Admin memutuskan hasil pekerjaan '.$order->order_code.' diterima. Dana masuk antrean payout internal POLAR.';
                }

                $this->insertAvailableColumns('student_freelance_marketplace_order_events', [
                    'marketplace_order_id' => $order->id_marketplace_order,
                    'actor_role' => 'ADMIN',
                    'actor_user_id' => (string) $adminUserId,
                    'event_type' => $event,
                    'notes' => $note,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $this->insertAvailableColumns('admin_activity_logs', [
                    'admin_user_id' => $adminUserId,
                    'module' => 'Moderasi Freelance',
                    'event_type' => $event,
                    'description' => 'Memutus sengketa '.$order->order_code.' dengan keputusan '.$decision.'. '.$note,
                    'subject_type' => 'freelance_dispute',
                    'subject_id' => $disputeId,
                    'ip_address' => request()->ip(),
                    'user_agent' => substr((string) request()->userAgent(), 0, 500),
                    'created_at' => $now,
                ]);

                return [
                    'order_code' => (string) $order->order_code,
                    'message' => $message,
                    'event' => $event,
                    'order' => $order,
                ];
            });
        } catch (DomainException $exception) {
            $this->addError('adminNote', $exception->getMessage());
            return;
        } catch (Throwable $exception) {
            report($exception);
            Log::error('Gagal menyimpan keputusan sengketa freelance dari Admin.', [
                'dispute_id' => $disputeId,
                'decision' => $decision,
                'admin_user_id' => (int) ($admin->id_user ?? $admin->getAuthIdentifier()),
                'exception' => $exception->getMessage(),
            ]);

            session()->flash('freelance-dispute-error', 'Keputusan belum berhasil disimpan karena terjadi kesalahan sistem. Data belum diubah. Periksa log Laravel atau hubungi pengelola aplikasi.');
            return;
        }

        // Notifications are best-effort and run after the financial decision commits.
        // A notification schema/route problem must not roll back the Admin decision.
        try {
            $this->notifyParties($result['order'], $result['message'], 'FREELANCE_DISPUTE_RESOLVED');
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Keputusan sengketa tersimpan, tetapi notifikasi pihak terkait gagal dikirim.', [
                'dispute_id' => $disputeId,
                'exception' => $exception->getMessage(),
            ]);
        }

        $this->selectedDisputeId = null;
        $this->adminNote = '';
        $this->resetValidation();
        session()->flash('freelance-dispute-notice', 'Keputusan sengketa '.$result['order_code'].' berhasil disimpan. Status refund tercatat menunggu proses resmi payment provider dan belum berarti dana sudah dikembalikan.');
    }

    private function disputeExists(int $id): bool
    {
        return Schema::hasTable('student_freelance_marketplace_disputes')
            && DB::table('student_freelance_marketplace_disputes')->where('id_dispute', $id)->exists();
    }

    private function addReputationEvent(string $studentId, string $type, string $sourceType, int $sourceId, int $delta, string $description): void
    {
        if (! Schema::hasTable('student_freelance_reputation_events')
            || ! Schema::hasTable('student_freelance_reputations')
            || ! Schema::hasTable('student_freelance_marketplace_orders')) {
            return;
        }

        DB::table('student_freelance_reputation_events')->insertOrIgnore([
            'id_student' => $studentId,
            'event_type' => $type,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'score_delta' => $delta,
            'description' => mb_substr($description, 0, 255),
            'created_at' => now(),
        ]);

        $completed = (int) DB::table('student_freelance_marketplace_orders')
            ->where('seller_student_id', $studentId)->where('status', 'COMPLETED')->count();
        $total = (int) DB::table('student_freelance_marketplace_orders')
            ->where('seller_student_id', $studentId)->where('status', '<>', 'DECLINED')->count();
        $active = (int) DB::table('student_freelance_marketplace_orders')
            ->where('seller_student_id', $studentId)
            ->whereIn('status', ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'UNDER_REVIEW'])->count();
        $cancelled = (int) DB::table('student_freelance_marketplace_orders')
            ->where('seller_student_id', $studentId)->where('status', 'CANCELLED')->count();

        $count = 0;
        $average = 0.0;
        if (Schema::hasTable('student_freelance_marketplace_reviews')) {
            $reviews = DB::table('student_freelance_marketplace_reviews')
                ->where('seller_student_id', $studentId)->where('is_visible', 1);
            $count = (int) (clone $reviews)->count();
            $average = (float) ((clone $reviews)->avg('rating') ?? 0);
        }

        $penalty = abs((int) DB::table('student_freelance_reputation_events')
            ->where('id_student', $studentId)->where('event_type', 'DISPUTE_UPHELD')->sum('score_delta'));
        $score = max(0, min(100, round(60 + min(20, $completed * 2) + ($count ? (($average - 3) * 10) : 0) - $penalty, 2)));

        DB::table('student_freelance_reputations')->updateOrInsert(['id_student' => $studentId], [
            'reputation_score' => $score,
            'average_rating' => round($average, 2),
            'review_count' => $count,
            'jobs_total' => $total,
            'jobs_completed' => $completed,
            'jobs_active' => $active,
            'jobs_cancelled' => $cancelled,
            'calculated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertAvailableColumns(string $table, array $values): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing($table));
        $filtered = array_intersect_key($values, $columns);
        if ($filtered !== []) {
            DB::table($table)->insert($filtered);
        }
    }

    private function notifyParties(object $order, string $message, string $type): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('users')) {
            return;
        }

        $userIds = [];
        if (Schema::hasTable('students')) {
            $sellerId = DB::table('students')->where('id_student', (string) $order->seller_student_id)->value('id_user');
            if ($sellerId) $userIds[] = (int) $sellerId;
        }

        $buyerId = match (strtoupper((string) $order->buyer_type)) {
            'STUDENT' => Schema::hasTable('students') && ! empty($order->buyer_student_id)
                ? DB::table('students')->where('id_student', (string) $order->buyer_student_id)->value('id_user') : null,
            'COMPANY' => Schema::hasTable('companies') && ! empty($order->buyer_company_id)
                ? DB::table('companies')->where('id_company', (int) $order->buyer_company_id)->value('id_user') : null,
            'CLIENT' => Schema::hasTable('clients') && ! empty($order->buyer_client_id)
                ? DB::table('clients')->where('id_client', (int) $order->buyer_client_id)->value('id_user') : null,
            default => null,
        };
        if ($buyerId) $userIds[] = (int) $buyerId;

        foreach (array_unique($userIds) as $userId) {
            $role = strtoupper((string) DB::table('users')->where('id_user', $userId)->value('role'));
            $parameters = ['tab' => 'orders', 'order' => (int) $order->id_marketplace_order];
            $actionUrl = match ($role) {
                'STUDENT' => route('student.freelance', $parameters, false),
                'CLIENT' => route('client.freelance', $parameters, false),
                'COMPANY' => route('company.freelance', $parameters, false),
                default => null,
            };
            if ($actionUrl) $actionUrl .= '#freelance-order-'.(int) $order->id_marketplace_order;

            $this->insertAvailableColumns('notifications', [
                'id_user' => $userId,
                'title' => 'Keputusan pemeriksaan freelance',
                'message' => $message,
                'type' => $type,
                'action_url' => $actionUrl,
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $databaseReady = Schema::hasTable('student_freelance_marketplace_disputes')
            && Schema::hasTable('student_freelance_marketplace_orders');
        $records = collect();
        $stats = ['open' => 0, 'appealed' => 0, 'resolved' => 0, 'refund_pending' => 0];
        if ($databaseReady) {
            $stats['open'] = DB::table('student_freelance_marketplace_disputes')->where('status', 'UNDER_REVIEW')->count();
            $stats['appealed'] = DB::table('student_freelance_marketplace_disputes')->where('status', 'APPEALED')->count();
            $stats['resolved'] = DB::table('student_freelance_marketplace_disputes')->where('status', 'RESOLVED')->count();
            $stats['refund_pending'] = DB::table('student_freelance_marketplace_disputes')->where('refund_status', 'PENDING_PROVIDER_REFUND')->count();

            $query = DB::table('student_freelance_marketplace_disputes as d')
                ->join('student_freelance_marketplace_orders as o', 'o.id_marketplace_order', '=', 'd.marketplace_order_id')
                ->join('students as seller', 'seller.id_student', '=', 'o.seller_student_id')
                ->leftJoin('users as seller_user', 'seller_user.id_user', '=', 'seller.id_user')
                ->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'o.buyer_student_id')
                ->leftJoin('users as buyer_student_user', 'buyer_student_user.id_user', '=', 'buyer_student.id_user')
                ->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'o.buyer_company_id')
                ->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'o.buyer_client_id')
                ->leftJoin('users as buyer_client_user', 'buyer_client_user.id_user', '=', 'buyer_client.id_user')
                ->select([
                    'd.*', 'o.order_code', 'o.service_title', 'o.amount', 'o.status as current_order_status',
                    'o.deadline', 'seller.name as seller_name', 'seller_user.full_name as seller_full_name',
                    'buyer_student.name as buyer_student_name', 'buyer_student_user.full_name as buyer_student_full_name',
                    'buyer_company.company_name as buyer_company_name', 'buyer_client.client_name as buyer_client_name',
                    'buyer_client_user.full_name as buyer_client_full_name',
                ])->orderByRaw("CASE WHEN d.status IN ('UNDER_REVIEW','APPEALED') THEN 0 ELSE 1 END")
                ->orderBy('d.review_deadline_at')->orderByDesc('d.created_at');
            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($where) use ($term): void {
                    $where->where('o.order_code', 'like', $term)->orWhere('o.service_title', 'like', $term)
                        ->orWhere('seller.name', 'like', $term)->orWhere('buyer_client.client_name', 'like', $term)
                        ->orWhere('buyer_company.company_name', 'like', $term)->orWhere('d.details', 'like', $term);
                });
            }
            $records = $query->limit(100)->get()->map(function ($row): array {
                $item = (array) $row;
                $item['seller_display'] = $row->seller_full_name ?: $row->seller_name;
                $item['buyer_display'] = $row->buyer_student_full_name ?: ($row->buyer_student_name ?: ($row->buyer_company_name ?: ($row->buyer_client_full_name ?: $row->buyer_client_name ?: 'Pemesan POLAR')));
                $item['evidence'] = DB::table('student_freelance_marketplace_dispute_evidence')->where('dispute_id', $row->id_dispute)->orderBy('created_at')->get()->map(fn ($evidence): array => (array) $evidence)->all();
                return $item;
            });
        }
        return view('livewire.admin.freelance-disputes', compact('admin', 'databaseReady', 'records', 'stats'))
            ->layout('layouts.admin', ['activeMenu' => 'moderasi-freelance', 'pageTitle' => 'Moderasi Freelance', 'adminUser' => $admin]);
    }
}
