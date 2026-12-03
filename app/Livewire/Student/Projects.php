<?php

namespace App\Livewire\Student;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\MidtransSnapService;
use Livewire\Component;
use Throwable;

class Projects extends Component
{
    public string $activeTab = 'active';
    public string $notice = '';
    public array $savedProjectIds = [];

    /**
     * Resolve the student record belonging to the authenticated account.
     * The demo fallback is intentionally restricted to APP_ENV=local.
     */
    private function currentStudentId(): ?string
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);

            $studentId = DB::table('students')
                ->where('id_user', $user->getAuthIdentifier())
                ->value('id_student');

            return $studentId !== null && $studentId !== '' ? (string) $studentId : null;
        }

        if (app()->environment('local')) {
            $studentId = DB::table('students')
                ->join('users', 'users.id_user', '=', 'students.id_user')
                ->where('users.email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('users.role', 'STUDENT')
                ->value('students.id_student');

            return $studentId !== null && $studentId !== '' ? (string) $studentId : null;
        }

        return null;
    }

    /**
     * Let the student (service provider) reconcile a marketplace order with
     * Midtrans directly when the webhook is delayed or was not delivered.
     * A PAID state is written only after Get Status confirms order ID and amount.
     */
    public function refreshMarketplacePaymentStatus(int $marketplaceOrderId, MidtransSnapService $midtrans): void
    {
        $studentId = $this->currentStudentId();
        abort_unless($studentId, 403);

        try {
            $order = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', $marketplaceOrderId)
                ->where('seller_student_id', (string) $studentId)
                ->first();
            abort_unless($order, 404, 'Pesanan marketplace tidak ditemukan pada akun mahasiswa ini.');

            $payment = DB::table('student_freelance_marketplace_payments')
                ->where('marketplace_order_id', $marketplaceOrderId)
                ->orderByDesc('id_marketplace_payment')
                ->first();
            abort_unless($payment, 404, 'Data pembayaran marketplace belum tersedia.');

            $gateway = DB::table('student_freelance_marketplace_gateway_transactions')
                ->where('marketplace_payment_id', $payment->id_marketplace_payment)
                ->whereNotNull('gateway_order_id')
                ->orderByDesc('id_marketplace_gateway')
                ->first();
            abort_unless($gateway, 404, 'Referensi Midtrans belum tersedia. Pembeli perlu membuka pembayaran terlebih dahulu.');

            $provider = $midtrans->getTransactionStatus((string) $gateway->gateway_order_id);
            abort_unless((string) ($provider['order_id'] ?? '') === (string) $gateway->gateway_order_id, 409, 'Order ID dari Midtrans tidak cocok.');
            abort_unless((string) ($provider['status_code'] ?? '') === '200', 409, 'Midtrans belum mengonfirmasi transaksi ini.');

            $expectedAmount = number_format((float) $payment->amount, 2, '.', '');
            $providerAmount = number_format((float) ($provider['gross_amount'] ?? 0), 2, '.', '');
            abort_unless($expectedAmount === $providerAmount, 422, 'Nominal pembayaran Midtrans tidak cocok dengan pesanan.');

            $transactionStatus = strtolower((string) ($provider['transaction_status'] ?? ''));
            $isPaid = in_array($transactionStatus, ['settlement', 'capture'], true)
                && strtolower((string) ($provider['fraud_status'] ?? 'accept')) === 'accept';
            $isFailed = in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);
            $paymentStatus = $isPaid ? 'PAID' : ($isFailed ? 'FAILED' : 'PENDING');
            $wasPromoted = false;

            DB::transaction(function () use ($order, $payment, $gateway, $provider, $paymentStatus, $isPaid, &$wasPromoted): void {
                $lockedPayment = DB::table('student_freelance_marketplace_payments')
                    ->where('id_marketplace_payment', $payment->id_marketplace_payment)
                    ->lockForUpdate()->first();
                if (! $lockedPayment) return;

                $alreadyPaid = strtoupper((string) $lockedPayment->status) === 'PAID';
                DB::table('student_freelance_marketplace_payments')
                    ->where('id_marketplace_payment', $payment->id_marketplace_payment)
                    ->update([
                        'status' => $alreadyPaid ? 'PAID' : $paymentStatus,
                        'gateway_transaction_id' => $provider['transaction_id'] ?? $lockedPayment->gateway_transaction_id,
                        'payment_method' => $provider['payment_type'] ?? $lockedPayment->payment_method,
                        'paid_at' => $isPaid ? ($provider['settlement_time'] ?? now()) : $lockedPayment->paid_at,
                        'updated_at' => now(),
                    ]);

                DB::table('student_freelance_marketplace_gateway_transactions')
                    ->where('id_marketplace_gateway', $gateway->id_marketplace_gateway)
                    ->update([
                        'status' => $alreadyPaid ? 'PAID' : $paymentStatus,
                        'transaction_id' => $provider['transaction_id'] ?? null,
                        'payment_type' => $provider['payment_type'] ?? null,
                        'raw_response' => json_encode(['student_project_status_check' => $provider], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);

                if ($isPaid) {
                    $lockedOrder = DB::table('student_freelance_marketplace_orders')
                        ->where('id_marketplace_order', $order->id_marketplace_order)
                        ->lockForUpdate()->first();

                    if ($lockedOrder) {
                        $orderState = strtoupper((string) $lockedOrder->status);
                        if (in_array($orderState, ['WAITING_PAYMENT', 'PENDING_PAYMENT'], true)) {
                            DB::table('student_freelance_marketplace_orders')
                                ->where('id_marketplace_order', $lockedOrder->id_marketplace_order)
                                ->update(['status' => 'IN_PROGRESS', 'paid_at' => $provider['settlement_time'] ?? now(), 'updated_at' => now()]);
                            $wasPromoted = true;
                            $orderState = 'IN_PROGRESS';
                        }

                        // Make the internal hold row idempotently even if this status check
                        // repairs a payment after a missed webhook. Never release it here.
                        if (in_array($orderState, ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'COMPLETED'], true)
                            && Schema::hasTable('student_freelance_marketplace_payouts')) {
                            $payoutExists = DB::table('student_freelance_marketplace_payouts')
                                ->where('marketplace_order_id', $lockedOrder->id_marketplace_order)->exists();
                            if (! $payoutExists) {
                                DB::table('student_freelance_marketplace_payouts')->insert([
                                    'marketplace_order_id' => $lockedOrder->id_marketplace_order,
                                    'marketplace_payment_id' => $payment->id_marketplace_payment,
                                    'seller_student_id' => (string) $lockedOrder->seller_student_id,
                                    'gross_amount' => (float) $lockedPayment->amount,
                                    'platform_fee' => 0,
                                    'net_amount' => (float) $lockedPayment->amount,
                                    'holding_status' => 'INTERNAL_HOLD',
                                    'payout_status' => 'AWAITING_BUYER_COMPLETION',
                                    'payout_provider' => 'MANUAL_BANK_TRANSFER',
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }

                        if ($wasPromoted && Schema::hasTable('notifications')) {
                            $userIds = [];
                            $sellerUserId = DB::table('students')->where('id_student', $lockedOrder->seller_student_id)->value('id_user');
                            if ($sellerUserId) $userIds[] = (int) $sellerUserId;
                            $buyerUserId = null;
                            if ($lockedOrder->buyer_type === 'STUDENT' && $lockedOrder->buyer_student_id) {
                                $buyerUserId = DB::table('students')->where('id_student', $lockedOrder->buyer_student_id)->value('id_user');
                            } elseif ($lockedOrder->buyer_type === 'COMPANY' && $lockedOrder->buyer_company_id) {
                                $buyerUserId = DB::table('companies')->where('id_company', $lockedOrder->buyer_company_id)->value('id_user');
                            } elseif ($lockedOrder->buyer_type === 'CLIENT' && ($lockedOrder->buyer_client_id ?? null)) {
                                $buyerUserId = DB::table('clients')->where('id_client', $lockedOrder->buyer_client_id)->value('id_user');
                            }
                            if ($buyerUserId) $userIds[] = (int) $buyerUserId;
                            foreach (array_unique($userIds) as $recipientUserId) {
                                $recipientRole = strtoupper((string) DB::table('users')->where('id_user', $recipientUserId)->value('role'));
                                $orderId = (int) $lockedOrder->id_marketplace_order;
                                $orderParameters = ['tab' => 'orders', 'order' => $orderId];
                                $actionUrl = match ($recipientRole) {
                                    'STUDENT' => route('student.freelance', $orderParameters, false),
                                    'CLIENT' => route('client.freelance', $orderParameters, false),
                                    'COMPANY' => route('company.freelance', $orderParameters, false),
                                    default => null,
                                };
                                if ($actionUrl) $actionUrl .= '#freelance-order-'.$orderId;
                                $notice = [
                                    'id_user' => $recipientUserId,
                                    'title' => 'Pembayaran freelance terverifikasi',
                                    'message' => 'Pembayaran untuk '.$lockedOrder->service_title.' sudah diverifikasi Midtrans. Pesanan kini masuk ke tahap pengerjaan.',
                                    'type' => 'FREELANCE_MARKETPLACE_PAID',
                                    'action_url' => $actionUrl,
                                    'is_read' => 0,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ];
                                $insert = [];
                                foreach ($notice as $column => $value) {
                                    if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
                                }
                                if (isset($insert['id_user'], $insert['title'], $insert['message'])) DB::table('notifications')->insert($insert);
                            }
                        }
                    }
                }
            });

            $this->notice = $isPaid
                ? ($wasPromoted ? 'Pembayaran sudah terverifikasi. Pesanan masuk ke proyek aktif.' : 'Pembayaran sudah terverifikasi oleh Midtrans.')
                : ($isFailed ? 'Midtrans menyatakan pembayaran gagal atau kedaluwarsa.' : 'Status pembayaran dari Midtrans masih '.$transactionStatus.'.');
        } catch (Throwable $exception) {
            report($exception);
            $this->notice = method_exists($exception, 'getStatusCode')
                ? $exception->getMessage()
                : 'Status belum dapat diperiksa ke Midtrans. Coba lagi beberapa saat lagi.';
        }
    }

    /**
     * Reconcile a legacy POLAR order (POLAR-<id>-...) from the seller's project page.
     * This is useful when Midtrans has settled the payment but the webhook was delayed.
     */
    public function refreshLegacyPaymentStatus(int $orderId, MidtransSnapService $midtrans): void
    {
        $studentId = $this->currentStudentId();
        abort_unless($studentId, 403);

        try {
            abort_unless(
                Schema::hasTable('orders') && Schema::hasTable('payments') && Schema::hasTable('payment_gateway_transactions'),
                503,
                'Tabel pembayaran lama belum tersedia.'
            );

            $order = DB::table('orders')
                ->where('id_order', $orderId)
                ->where('id_student', $studentId)
                ->first();
            abort_unless($order, 404, 'Proyek tidak ditemukan pada akun mahasiswa ini.');

            $payment = DB::table('payments')->where('id_order', $orderId)->orderByDesc('id_payment')->first();
            abort_unless($payment, 404, 'Tagihan proyek belum tersedia.');

            $gateway = DB::table('payment_gateway_transactions')
                ->where('id_payment', $payment->id_payment)
                ->whereNotNull('gateway_order_id')
                ->orderByDesc('id_gateway_transaction')
                ->first();
            abort_unless($gateway, 404, 'Referensi transaksi Midtrans belum tersedia. Pembeli perlu memulai checkout terlebih dahulu.');

            $provider = $midtrans->getTransactionStatus((string) $gateway->gateway_order_id);
            abort_unless((string) ($provider['order_id'] ?? '') === (string) $gateway->gateway_order_id, 409, 'Order ID Midtrans tidak cocok.');
            abort_unless((string) ($provider['status_code'] ?? '') === '200', 409, 'Midtrans belum mengonfirmasi transaksi ini.');

            $expectedAmount = number_format((float) $payment->amount, 2, '.', '');
            $providerAmount = number_format((float) ($provider['gross_amount'] ?? 0), 2, '.', '');
            abort_unless($expectedAmount === $providerAmount, 422, 'Nominal pembayaran Midtrans tidak cocok dengan tagihan proyek.');

            $transactionStatus = strtolower((string) ($provider['transaction_status'] ?? ''));
            $isPaid = in_array($transactionStatus, ['settlement', 'capture'], true)
                && strtolower((string) ($provider['fraud_status'] ?? 'accept')) === 'accept';
            $isFailed = in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);
            $targetPaymentStatus = $isPaid ? 'PAID' : ($isFailed ? 'FAILED' : 'PENDING');
            $wasPromoted = false;

            DB::transaction(function () use ($order, $payment, $gateway, $provider, $targetPaymentStatus, $isPaid, &$wasPromoted): void {
                $lockedPayment = DB::table('payments')
                    ->where('id_payment', $payment->id_payment)
                    ->lockForUpdate()
                    ->first();
                if (! $lockedPayment) return;

                $alreadyPaid = strtoupper((string) $lockedPayment->status) === 'PAID';
                $paymentValues = [
                    'status' => $alreadyPaid ? 'PAID' : $targetPaymentStatus,
                    'updated_at' => now(),
                ];
                foreach ([
                    'gateway_transaction_id' => $provider['transaction_id'] ?? null,
                    'payment_method' => $provider['payment_type'] ?? null,
                    'paid_at' => $isPaid ? ($provider['settlement_time'] ?? now()) : ($lockedPayment->paid_at ?? null),
                ] as $column => $value) {
                    if ($value !== null && Schema::hasColumn('payments', $column)) $paymentValues[$column] = $value;
                }
                DB::table('payments')->where('id_payment', $payment->id_payment)->update($paymentValues);

                $gatewayValues = [
                    'status' => $alreadyPaid ? 'PAID' : $targetPaymentStatus,
                    'transaction_id' => $provider['transaction_id'] ?? null,
                    'payment_type' => $provider['payment_type'] ?? null,
                    'raw_response' => json_encode(['student_project_status_check' => $provider], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ];
                DB::table('payment_gateway_transactions')
                    ->where('id_gateway_transaction', $gateway->id_gateway_transaction)
                    ->update($gatewayValues);

                if (! $isPaid) return;

                $lockedOrder = DB::table('orders')->where('id_order', $order->id_order)->lockForUpdate()->first();
                if (! $lockedOrder || ! in_array(strtoupper((string) $lockedOrder->status), ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true)) return;

                DB::table('orders')->where('id_order', $lockedOrder->id_order)->update([
                    'status' => 'IN_PROGRESS',
                    'updated_at' => now(),
                ]);
                $wasPromoted = true;

                if (Schema::hasTable('order_status_histories')) {
                    $historyExists = DB::table('order_status_histories')
                        ->where('id_order', $lockedOrder->id_order)
                        ->where('status', 'IN_PROGRESS')
                        ->exists();
                    if (! $historyExists) {
                        DB::table('order_status_histories')->insert([
                            'id_order' => $lockedOrder->id_order,
                            'status' => 'IN_PROGRESS',
                            'notes' => 'Status disinkronkan dengan Midtrans Get Status API setelah pembayaran terverifikasi.',
                            'changed_at' => now(),
                        ]);
                    }
                }

                $clientUserId = DB::table('clients')->where('id_client', $lockedOrder->id_client)->value('id_user');
                if ($clientUserId && Schema::hasTable('notifications')) {
                    $notice = [
                        'id_user' => (int) $clientUserId,
                        'title' => 'Pembayaran proyek terverifikasi',
                        'message' => 'Pembayaran proyek telah diverifikasi Midtrans. Mahasiswa mulai mengerjakan pesanan.',
                        'type' => 'PAYMENT_PAID',
                        'action_url' => route('client.orders', [], false),
                        'is_read' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $insert = [];
                    foreach ($notice as $column => $value) {
                        if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
                    }
                    if (isset($insert['id_user'], $insert['title'], $insert['message'])) DB::table('notifications')->insert($insert);
                }
            });

            $this->notice = $isPaid
                ? ($wasPromoted ? 'Pembayaran terverifikasi. Proyek sekarang masuk ke daftar Sedang Aktif.' : 'Pembayaran proyek sudah terverifikasi Midtrans.')
                : ($isFailed ? 'Midtrans menyatakan pembayaran gagal atau kedaluwarsa.' : 'Pembayaran masih berstatus '.$transactionStatus.'.');
        } catch (Throwable $exception) {
            report($exception);
            $this->notice = method_exists($exception, 'getStatusCode')
                ? $exception->getMessage()
                : 'Status pembayaran belum dapat diperiksa. Periksa koneksi Midtrans dan log Laravel.';
        }
    }

    /**
     * All projects are scoped to the logged-in student's id_student.
     * Tables added by the Project Figma support SQL are joined only when present,
     * so the list can still render while optional metadata is being installed.
     */
    private function projectQuery(string $studentId)
    {
        $latestPaymentStatus = DB::table('payments as p')
            ->select('p.status')
            ->whereColumn('p.id_order', 'o.id_order')
            ->orderByDesc('p.id_payment')
            ->limit(1);

        $latestPaymentDate = DB::table('payments as p')
            ->select('p.paid_at')
            ->whereColumn('p.id_order', 'o.id_order')
            ->whereNotNull('p.paid_at')
            ->orderByDesc('p.id_payment')
            ->limit(1);

        $query = DB::table('orders as o')
            ->join('clients as c', 'c.id_client', '=', 'o.id_client')
            ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
            ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
            ->where('o.id_student', $studentId)
            ->select([
                'o.id_order',
                'o.id_student',
                'o.price',
                'o.deadline',
                'o.status',
                'o.created_at',
                'o.updated_at',
                'c.client_name',
            ])
            ->selectRaw("COALESCE(offer.title, gig.title, 'Proyek freelance') AS project_title")
            ->selectSub($latestPaymentStatus, 'payment_status')
            ->selectSub($latestPaymentDate, 'paid_at');

        if (Schema::hasTable('order_project_metadata')) {
            $query->leftJoin('order_project_metadata as meta', 'meta.id_order', '=', 'o.id_order')
                ->addSelect('meta.project_code', 'meta.escrow_status', 'meta.escrow_amount', 'meta.escrow_provider');
        } else {
            $query->selectRaw('NULL AS project_code')
                ->selectRaw('NULL AS escrow_status')
                ->selectRaw('NULL AS escrow_amount')
                ->selectRaw('NULL AS escrow_provider');
        }

        if (Schema::hasTable('order_project_progress')) {
            $query->leftJoin('order_project_progress as progress', 'progress.id_order', '=', 'o.id_order')
                ->addSelect('progress.progress_percent', 'progress.current_stage', 'progress.total_stages');
        } else {
            $query->selectRaw('NULL AS progress_percent')
                ->selectRaw('NULL AS current_stage')
                ->selectRaw('NULL AS total_stages');
        }

        if (Schema::hasTable('order_revision_requests')) {
            $latestRevisionFeedback = DB::table('order_revision_requests as revisions')
                ->select('revisions.feedback_text')
                ->whereColumn('revisions.id_order', 'o.id_order')
                ->orderByDesc('revisions.revision_number')
                ->orderByDesc('revisions.id_revision')
                ->limit(1);

            $query->selectSub($latestRevisionFeedback, 'revision_feedback');
        } else {
            $query->selectRaw('NULL AS revision_feedback');
        }

        return $query;
    }

    /**
     * Marketplace orders live in their own tables rather than legacy orders/payments.
     * Include seller-side marketplace work in the student's project workspace.
     */
    private function marketplaceProjects(string $studentId)
    {
        if (! Schema::hasTable('student_freelance_marketplace_orders')
            || ! Schema::hasTable('student_freelance_marketplace_payments')
            || ! Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            return collect();
        }

        $latestPaymentStatus = DB::table('student_freelance_marketplace_payments as mp')
            ->select('mp.status')
            ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')
            ->orderByDesc('mp.id_marketplace_payment')
            ->limit(1);
        $latestPayoutStatus = Schema::hasTable('student_freelance_marketplace_payouts')
            ? DB::table('student_freelance_marketplace_payouts as payout')
                ->select('payout.payout_status')
                ->whereColumn('payout.marketplace_order_id', 'mo.id_marketplace_order')
                ->limit(1)
            : null;

        $rows = DB::table('student_freelance_marketplace_orders as mo')
            ->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'mo.buyer_student_id')
            ->leftJoin('users as buyer_student_user', 'buyer_student_user.id_user', '=', 'buyer_student.id_user')
            ->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'mo.buyer_company_id')
            ->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'mo.buyer_client_id')
            ->select([
                'mo.id_marketplace_order', 'mo.order_code', 'mo.buyer_type',
                'mo.service_title', 'mo.amount', 'mo.deadline', 'mo.status',
                'mo.paid_at', 'mo.created_at', 'mo.updated_at',
                'buyer_student.name as buyer_student_name',
                'buyer_student_user.full_name as buyer_student_full_name',
                'buyer_company.company_name as buyer_company_name',
                'buyer_client.client_name as buyer_client_name',
            ])
            ->selectSub($latestPaymentStatus, 'payment_status')
            ->when($latestPayoutStatus !== null, fn ($query) => $query->selectSub($latestPayoutStatus, 'payout_status'))
            ->where('mo.seller_student_id', $studentId)
            ->orderByDesc('mo.updated_at')
            ->orderByDesc('mo.id_marketplace_order')
            ->limit(100)
            ->get();

        return $rows->map(function (object $row): array {
            $rawStatus = strtoupper((string) $row->status);
            $paymentStatus = strtoupper((string) ($row->payment_status ?? ''));
            $paidStatuses = ['PAID', 'SUCCESS', 'SETTLEMENT'];
            $statusKey = match ($rawStatus) {
                'REQUESTED' => 'WAITING_CONFIRMATION',
                'WAITING_PAYMENT', 'PENDING_PAYMENT' => in_array($paymentStatus, $paidStatuses, true) ? 'IN_PROGRESS' : 'WAITING_CONFIRMATION',
                'IN_PROGRESS' => 'IN_PROGRESS',
                'SUBMITTED_FOR_REVIEW' => 'REVIEW',
                'REVISION_REQUESTED' => 'REVISION',
                'COMPLETED' => 'COMPLETED',
                'DECLINED', 'CANCELLED', 'FAILED' => 'CANCELLED',
                default => 'WAITING_CONFIRMATION',
            };
            $statusLabel = match ($statusKey) {
                'IN_PROGRESS' => 'Berjalan',
                'REVIEW' => 'Menunggu Persetujuan',
                'REVISION' => 'Perlu Revisi',
                'COMPLETED' => 'Selesai',
                'CANCELLED' => 'Ditolak / Dibatalkan',
                default => $rawStatus === 'REQUESTED' ? 'Menunggu Respons Mahasiswa' : 'Menunggu Pembayaran',
            };
            $buyerName = match (strtoupper((string) $row->buyer_type)) {
                'COMPANY' => (string) ($row->buyer_company_name ?: 'Perusahaan POLAR'),
                'CLIENT' => (string) ($row->buyer_client_name ?: 'Klien POLAR'),
                default => (string) ($row->buyer_student_name ?: $row->buyer_student_full_name ?: 'Mahasiswa POLAR'),
            };
            $deadline = $row->deadline
                ? Carbon::parse($row->deadline)->locale('id')->translatedFormat('d M Y')
                : 'Belum ditentukan';
            $stage = match ($statusKey) {
                'WAITING_CONFIRMATION' => $rawStatus === 'REQUESTED' ? 'Tinjau permintaan dan terima / tolak di Marketplace' : 'Menunggu pembayaran terverifikasi',
                'IN_PROGRESS' => 'Pesanan marketplace siap dikerjakan',
                'REVIEW' => 'Hasil pekerjaan dikirim; menunggu persetujuan pemesan',
                'REVISION' => 'Pemesan meminta revisi hasil pekerjaan',
                'COMPLETED' => 'Pesanan marketplace selesai dan menunggu / dalam antrean pencairan',
                default => 'Permintaan ditolak atau pesanan dibatalkan',
            };

            return [
                'order_id' => null,
                'marketplace_order_id' => (int) $row->id_marketplace_order,
                'marketplace_order_status' => $rawStatus,
                'payout_status' => $row->payout_status ?? null,
                'is_marketplace' => true,
                'id' => (string) $row->order_code,
                'status' => $statusLabel,
                'status_key' => $statusKey,
                'title' => (string) $row->service_title,
                'client' => $buyerName,
                'progress' => null,
                'has_progress' => false,
                'stage' => $stage,
                'deadline' => $deadline,
                'amount' => $this->formatMoney($row->amount),
                'amount_value' => (float) $row->amount,
                'feedback' => '',
                'payment_status' => $row->payment_status ?: 'PENDING',
                'payment_date' => $row->paid_at,
                'escrow_status' => null,
                'escrow_amount' => null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ];
        })->values();
    }

    private function formatMoney(int|float|string|null $amount): string
    {
        return 'Rp '.number_format((float) ($amount ?? 0), 0, ',', '.');
    }

    private function mapProject(object $row): array
    {
        $rawStatusKey = strtoupper((string) $row->status);
        $statusKey = in_array($rawStatusKey, ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true)
            ? 'WAITING_CONFIRMATION'
            : $rawStatusKey;
        $statusLabel = match ($statusKey) {
            'IN_PROGRESS' => 'Berjalan',
            'REVISION' => 'Perlu Revisi',
            'WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT' => 'Menunggu Pembayaran',
            'COMPLETED' => 'Selesai',
            'CANCELLED' => 'Dibatalkan',
            default => str($statusKey)->replace('_', ' ')->title()->toString(),
        };

        $deadline = $row->deadline
            ? Carbon::parse($row->deadline)->locale('id')->translatedFormat('d M Y')
            : 'Belum ditentukan';

        $progress = $row->progress_percent !== null
            ? max(0, min(100, (int) $row->progress_percent))
            : null;

        $currentStage = (int) ($row->current_stage ?? 0);
        $totalStages = (int) ($row->total_stages ?? 0);
        $stageLabel = match ($statusKey) {
            'WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT' => 'Menunggu pembayaran',
            'REVISION' => 'Menunggu perbaikan revisi',
            'COMPLETED' => 'Proyek selesai',
            'CANCELLED' => 'Pesanan dibatalkan',
            default => $totalStages > 0 && $currentStage > 0
                ? 'Tahap '.$currentStage.' dari '.$totalStages
                : 'Progres belum diperbarui',
        };

        $projectCode = trim((string) ($row->project_code ?? ''));
        if ($projectCode === '') {
            $projectCode = 'PRJ-'.str_pad((string) $row->id_order, 4, '0', STR_PAD_LEFT);
        }

        return [
            // Keep the existing Blade keys, and add the numeric id for route binding.
            'order_id' => (int) $row->id_order,
            'id' => $projectCode,
            'status' => $statusLabel,
            'status_key' => $statusKey,
            'title' => (string) $row->project_title,
            'client' => (string) $row->client_name,
            'progress' => $progress,
            'has_progress' => $progress !== null,
            'stage' => $stageLabel,
            'deadline' => $deadline,
            'amount' => $this->formatMoney($row->price),
            'amount_value' => (float) $row->price,
            'feedback' => (string) ($row->revision_feedback ?? ''),
            'payment_status' => $row->payment_status,
            'payment_date' => $row->paid_at,
            'escrow_status' => $row->escrow_status ?? null,
            'escrow_amount' => $row->escrow_amount ?? null,
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
        ];
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['active', 'waiting', 'all'], true)) {
            $this->activeTab = $tab;
            $this->notice = '';
        }
    }

    public function toggleSaveProject(int $orderId): void
    {
        $studentId = $this->currentStudentId();
        if (! $studentId) {
            $this->notice = 'Masuk sebagai mahasiswa untuk menyimpan proyek.';
            return;
        }

        if (! Schema::hasTable('project_bookmarks')) {
            $this->notice = 'Fitur simpan proyek belum siap. Jalankan database/project_bookmarks.sql terlebih dahulu.';
            return;
        }

        $ownsProject = DB::table('orders')
            ->where('id_order', $orderId)
            ->where('id_student', $studentId)
            ->exists();
        abort_unless($ownsProject, 404);

        $bookmark = DB::table('project_bookmarks')
            ->where('id_order', $orderId)
            ->where('id_student', $studentId)
            ->first();

        if ($bookmark) {
            DB::table('project_bookmarks')
                ->where('id_order', $orderId)
                ->where('id_student', $studentId)
                ->delete();
            $this->notice = 'Proyek dihapus dari daftar simpanan.';
        } else {
            DB::table('project_bookmarks')->insertOrIgnore([
                'id_order' => $orderId,
                'id_student' => $studentId,
                'created_at' => now(),
            ]);
            $this->notice = 'Proyek berhasil disimpan.';
        }

        $this->savedProjectIds = DB::table('project_bookmarks')
            ->where('id_student', $studentId)
            ->pluck('id_order')
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    /** Compatibility with the current projects.blade.php buttons. */
    public function showNotice(string $message): void
    {
        $this->notice = $message;
    }

    public function render()
    {
        $studentId = $this->currentStudentId();
        $allProjects = collect();
        if ($studentId) {
            $legacyProjects = $this->projectQuery($studentId)
                ->orderByDesc('o.updated_at')
                ->orderByDesc('o.id_order')
                ->get()
                ->map(fn ($row) => $this->mapProject($row));

            $allProjects = $legacyProjects
                ->concat($this->marketplaceProjects($studentId))
                ->sortByDesc(fn (array $project) => $project['updated_at'] ?? $project['created_at'] ?? '')
                ->values();
        }

        $activeProjects = $allProjects
            ->whereIn('status_key', ['IN_PROGRESS', 'REVISION', 'REVIEW'])
            ->values();

        $waitingProjects = $allProjects
            ->filter(function (array $project) {
                if ($project['status_key'] === 'WAITING_CONFIRMATION') {
                    return true;
                }

                // Include explicitly pending payments only for orders that are not
                // already active, completed, or cancelled.
                return $project['payment_status'] === 'PENDING'
                    && ! in_array($project['status_key'], ['IN_PROGRESS', 'REVISION', 'REVIEW', 'COMPLETED', 'CANCELLED'], true);
            })
            ->values();

        $visibleProjects = match ($this->activeTab) {
            'waiting' => $waitingProjects,
            'all' => $allProjects,
            default => $activeProjects,
        };

        $activeIncome = $activeProjects->sum('amount_value');
        $completedCount = $allProjects->where('status_key', 'COMPLETED')->count();
        $this->savedProjectIds = ($studentId && Schema::hasTable('project_bookmarks'))
            ? DB::table('project_bookmarks')->where('id_student', $studentId)->pluck('id_order')->map(fn ($value) => (int) $value)->all()
            : [];

        return view('livewire.student.projects', [
            'studentId' => $studentId,
            'visibleProjects' => $visibleProjects,
            'activeCount' => $activeProjects->count(),
            'waitingCount' => $waitingProjects->count(),
            'allCount' => $allProjects->count(),
            'completedCount' => $completedCount,
            'activeIncomeLabel' => $this->formatMoney($activeIncome),
            'isDemoStudent' => ! Auth::check() && app()->environment('local'),
        ])->layout('layouts.student', [
            'activeMenu' => 'projects',
            'pageTitle' => 'Proyek Saya',
        ]);
    }
}
