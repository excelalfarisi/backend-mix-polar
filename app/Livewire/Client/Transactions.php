<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ResolvesClient;
use App\Services\MidtransSnapService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Livewire\Component;
use Throwable;

class Transactions extends Component
{
    use ResolvesClient;

    public string $activeTab = 'history';
    public string $search = '';
    public string $statusFilter = 'all';

    public function openLegacyOrderChat(int $orderId): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);

        $conversationId = app(\App\Services\MarketplaceOrderChatService::class)
            ->ensureLegacyOrderConversation($orderId, (int) $client['user_id']);

        session()->put('polar.client.selected_conversation', $conversationId);
        $this->redirectRoute('client.messages', navigate: true);
    }

    public function openMarketplaceOrderChat(int $marketplaceOrderId): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);

        $conversationId = app(\App\Services\MarketplaceOrderChatService::class)
            ->ensureConversation($marketplaceOrderId, (int) $client['user_id']);

        session()->put('polar.client.selected_conversation', $conversationId);
        $this->redirectRoute('client.messages', navigate: true);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['history', 'waiting', 'accounts'], true)) $this->activeTab = $tab;
    }

    /** Reconcile a legacy POLAR order (POLAR-<id>-...) against Midtrans Get Status. */
    public function refreshLegacyPaymentStatus(int $orderId, MidtransSnapService $midtrans): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);

        try {
            $order = DB::table('orders')->where('id_order', $orderId)->where('id_client', $client['id'])->first();
            abort_unless($order, 404, 'Pesanan tidak ditemukan pada akun klien ini.');
            $payment = DB::table('payments')->where('id_order', $orderId)->orderByDesc('id_payment')->first();
            abort_unless($payment, 404, 'Catatan pembayaran pesanan belum tersedia.');
            $gateway = DB::table('payment_gateway_transactions')->where('id_payment', $payment->id_payment)
                ->whereNotNull('gateway_order_id')->orderByDesc('id_gateway_transaction')->first();
            abort_unless($gateway, 404, 'Referensi Midtrans belum tersedia untuk pesanan ini.');

            $provider = $midtrans->getTransactionStatus((string) $gateway->gateway_order_id);
            abort_unless((string) ($provider['order_id'] ?? '') === (string) $gateway->gateway_order_id, 409, 'Order ID dari Midtrans tidak cocok.');
            abort_unless((string) ($provider['status_code'] ?? '') === '200', 409, 'Midtrans belum mengonfirmasi transaksi ini.');
            $expected = number_format((float) $payment->amount, 2, '.', '');
            $received = number_format((float) ($provider['gross_amount'] ?? 0), 2, '.', '');
            abort_unless($expected === $received, 422, 'Nominal transaksi Midtrans tidak cocok dengan tagihan POLAR.');

            $transactionStatus = strtolower((string) ($provider['transaction_status'] ?? ''));
            $isPaid = in_array($transactionStatus, ['settlement', 'capture'], true)
                && strtolower((string) ($provider['fraud_status'] ?? 'accept')) === 'accept';
            $isFailed = in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);
            $targetStatus = $isPaid ? 'PAID' : ($isFailed ? 'FAILED' : 'PENDING');
            $wasPromoted = false;

            DB::transaction(function () use ($order, $payment, $gateway, $provider, $targetStatus, $isPaid, &$wasPromoted): void {
                $lockedPayment = DB::table('payments')->where('id_payment', $payment->id_payment)->lockForUpdate()->first();
                if (! $lockedPayment) return;
                $alreadyPaid = strtoupper((string) $lockedPayment->status) === 'PAID';
                $paymentValues = ['status' => $alreadyPaid ? 'PAID' : $targetStatus];
                foreach ([
                    'gateway_transaction_id' => $provider['transaction_id'] ?? null,
                    'payment_method' => $provider['payment_type'] ?? null,
                    'paid_at' => $isPaid ? ($provider['settlement_time'] ?? now()) : ($lockedPayment->paid_at ?? null),
                ] as $column => $value) {
                    if ($value !== null && Schema::hasColumn('payments', $column)) $paymentValues[$column] = $value;
                }
                DB::table('payments')->where('id_payment', $payment->id_payment)->update($paymentValues);
                DB::table('payment_gateway_transactions')->where('id_gateway_transaction', $gateway->id_gateway_transaction)->update([
                    'status' => $alreadyPaid ? 'PAID' : $targetStatus,
                    'transaction_id' => $provider['transaction_id'] ?? null,
                    'payment_type' => $provider['payment_type'] ?? null,
                    'raw_response' => json_encode(['client_status_check' => $provider], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

                if ($isPaid) {
                    $lockedOrder = DB::table('orders')->where('id_order', $order->id_order)->lockForUpdate()->first();
                    if ($lockedOrder && in_array(strtoupper((string) $lockedOrder->status), ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true)) {
                        DB::table('orders')->where('id_order', $lockedOrder->id_order)->update(['status' => 'IN_PROGRESS', 'updated_at' => now()]);
                        $wasPromoted = true;
                        if (Schema::hasTable('order_status_histories')) {
                            $exists = DB::table('order_status_histories')->where('id_order', $lockedOrder->id_order)->where('status', 'IN_PROGRESS')->exists();
                            if (! $exists) DB::table('order_status_histories')->insert([
                                'id_order' => $lockedOrder->id_order,
                                'status' => 'IN_PROGRESS',
                                'notes' => 'Status direkonsiliasi dengan Midtrans Get Status API dan pembayaran telah terverifikasi.',
                                'changed_at' => now(),
                            ]);
                        }
                        $studentUserId = DB::table('students')->where('id_student', $lockedOrder->id_student)->value('id_user');
                        if ($studentUserId && Schema::hasTable('notifications')) {
                            $values = [
                                'id_user' => (int) $studentUserId,
                                'title' => 'Pembayaran pesanan terverifikasi',
                                'message' => 'Pembayaran untuk pesanan klien telah terverifikasi. Pesanan dapat mulai dikerjakan.',
                                'type' => 'PAYMENT_PAID',
                                'action_url' => route('student.project-detail', ['order' => (int) $lockedOrder->id_order], false),
                                'is_read' => 0, 'created_at' => now(), 'updated_at' => now(),
                            ];
                            $insert = [];
                            foreach ($values as $column => $value) if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
                            if (isset($insert['id_user'], $insert['title'], $insert['message'])) DB::table('notifications')->insert($insert);
                        }
                    }
                }
            });

            $this->dispatch('client-payment-status-refreshed');
            session()->flash('payment_notice', $isPaid
                ? ($wasPromoted ? 'Pembayaran terverifikasi. Status pesanan sekarang IN_PROGRESS.' : 'Pembayaran sudah terverifikasi Midtrans.')
                : ($isFailed ? 'Midtrans menyatakan pembayaran gagal atau kedaluwarsa.' : 'Pembayaran masih berstatus '.$transactionStatus.'.'));
        } catch (Throwable $exception) {
            report($exception);
            session()->flash('payment_error', method_exists($exception, 'getStatusCode') ? $exception->getMessage() : 'Status belum dapat diperiksa ke Midtrans. Periksa log Laravel.');
        }
    }

    /** Reconcile a newer student marketplace order owned by this client. */
    public function refreshMarketplacePaymentStatus(int $orderId, MidtransSnapService $midtrans): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);

        try {
            abort_unless(Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id'), 503, 'Jalankan php artisan migrate untuk menyiapkan pemesan klien.');
            $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)
                ->where('buyer_client_id', $client['id'])->where('buyer_type', 'CLIENT')->first();
            abort_unless($order, 404, 'Pesanan marketplace tidak ditemukan pada akun klien ini.');
            $payment = DB::table('student_freelance_marketplace_payments')->where('marketplace_order_id', $orderId)->orderByDesc('id_marketplace_payment')->first();
            abort_unless($payment, 404, 'Data pembayaran marketplace belum tersedia.');
            $gateway = DB::table('student_freelance_marketplace_gateway_transactions')->where('marketplace_payment_id', $payment->id_marketplace_payment)
                ->whereNotNull('gateway_order_id')->orderByDesc('id_marketplace_gateway')->first();
            abort_unless($gateway, 404, 'Referensi transaksi Midtrans belum tersedia.');

            $provider = $midtrans->getTransactionStatus((string) $gateway->gateway_order_id);
            abort_unless((string) ($provider['order_id'] ?? '') === (string) $gateway->gateway_order_id, 409, 'Order ID dari Midtrans tidak cocok.');
            abort_unless((string) ($provider['status_code'] ?? '') === '200', 409, 'Midtrans belum mengonfirmasi transaksi ini.');
            $expected = number_format((float) $payment->amount, 2, '.', '');
            $received = number_format((float) ($provider['gross_amount'] ?? 0), 2, '.', '');
            abort_unless($expected === $received, 422, 'Nominal transaksi Midtrans tidak cocok dengan pesanan.');

            $transactionStatus = strtolower((string) ($provider['transaction_status'] ?? ''));
            $isPaid = in_array($transactionStatus, ['settlement', 'capture'], true)
                && strtolower((string) ($provider['fraud_status'] ?? 'accept')) === 'accept';
            $isFailed = in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);
            $targetStatus = $isPaid ? 'PAID' : ($isFailed ? 'FAILED' : 'PENDING');
            $wasPromoted = false;

            DB::transaction(function () use ($order, $payment, $gateway, $provider, $targetStatus, $isPaid, &$wasPromoted): void {
                $lockedPayment = DB::table('student_freelance_marketplace_payments')
                    ->where('id_marketplace_payment', $payment->id_marketplace_payment)->lockForUpdate()->first();
                if (! $lockedPayment) return;
                $alreadyPaid = strtoupper((string) $lockedPayment->status) === 'PAID';
                DB::table('student_freelance_marketplace_payments')->where('id_marketplace_payment', $payment->id_marketplace_payment)->update([
                    'status' => $alreadyPaid ? 'PAID' : $targetStatus,
                    'gateway_transaction_id' => $provider['transaction_id'] ?? $lockedPayment->gateway_transaction_id,
                    'payment_method' => $provider['payment_type'] ?? $lockedPayment->payment_method,
                    'paid_at' => $isPaid ? ($provider['settlement_time'] ?? now()) : $lockedPayment->paid_at,
                    'updated_at' => now(),
                ]);
                DB::table('student_freelance_marketplace_gateway_transactions')->where('id_marketplace_gateway', $gateway->id_marketplace_gateway)->update([
                    'status' => $alreadyPaid ? 'PAID' : $targetStatus,
                    'transaction_id' => $provider['transaction_id'] ?? null,
                    'payment_type' => $provider['payment_type'] ?? null,
                    'raw_response' => json_encode(['client_marketplace_status_check' => $provider], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
                if ($isPaid) {
                    $lockedOrder = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order->id_marketplace_order)->lockForUpdate()->first();
                    if ($lockedOrder) {
                        $orderState = strtoupper((string) $lockedOrder->status);
                        $wasPromoted = in_array($orderState, ['WAITING_PAYMENT', 'PENDING_PAYMENT'], true);
                        if ($wasPromoted) {
                            DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $lockedOrder->id_marketplace_order)
                                ->update(['status' => 'IN_PROGRESS', 'paid_at' => $provider['settlement_time'] ?? now(), 'updated_at' => now()]);
                            $orderState = 'IN_PROGRESS';
                        }

                        // Ensure a ledger hold exists even if the webhook arrived late
                        // or an earlier reconciliation only updated the payment row.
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

                        if ($wasPromoted) {
                            $sellerUserId = DB::table('students')->where('id_student', $lockedOrder->seller_student_id)->value('id_user');
                            if ($sellerUserId && Schema::hasTable('notifications')) {
                                $marketplaceOrderId = (int) $lockedOrder->id_marketplace_order;
                                $values = [
                                    'id_user' => (int) $sellerUserId,
                                    'title' => 'Pembayaran freelance terverifikasi',
                                    'message' => 'Pemesan telah menyelesaikan pembayaran untuk jasa '.$lockedOrder->service_title.'. Kamu dapat mulai mengerjakan pesanan.',
                                    'type' => 'FREELANCE_MARKETPLACE_PAID',
                                    'action_url' => route('student.freelance', ['tab' => 'orders', 'order' => $marketplaceOrderId], false).'#freelance-order-'.$marketplaceOrderId,
                                    'is_read' => 0, 'created_at' => now(), 'updated_at' => now(),
                                ];
                                $insert = [];
                                foreach ($values as $column => $value) if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
                                if (isset($insert['id_user'], $insert['title'], $insert['message'])) DB::table('notifications')->insert($insert);
                            }
                        }
                    }
                }
            });

            session()->flash('payment_notice', $isPaid
                ? ($wasPromoted ? 'Pembayaran marketplace terverifikasi. Pesanan sekarang IN_PROGRESS.' : 'Pembayaran marketplace sudah terverifikasi.')
                : ($isFailed ? 'Pembayaran marketplace gagal atau kedaluwarsa.' : 'Pembayaran marketplace masih berstatus '.$transactionStatus.'.'));
        } catch (Throwable $exception) {
            report($exception);
            session()->flash('payment_error', method_exists($exception, 'getStatusCode') ? $exception->getMessage() : 'Status marketplace belum dapat diperiksa ke Midtrans.');
        }
    }

    public function downloadTransactions(): StreamedResponse
    {
        $client = $this->clientContext();
        abort_unless($client, 403);
        abort_unless(Schema::hasTable('payments') && Schema::hasTable('orders'), 404, 'Data transaksi belum tersedia.');

        $rows = DB::table('payments as p')
            ->join('orders as o', 'o.id_order', '=', 'p.id_order')
            ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
            ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
            ->leftJoin('students as s', 's.id_student', '=', 'o.id_student')
            ->where('o.id_client', $client['id'])
            ->orderByDesc('p.id_payment')
            ->get([
                'p.id_payment', 'p.id_order', 'p.amount', 'p.status',
                DB::raw("COALESCE(offer.title, gig.title, CONCAT('Pesanan #', o.id_order)) as order_title"),
                's.name as student_name',
            ]);

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fprintf($output, "\xEF\xBB\xBF");
            fputcsv($output, ['ID Transaksi', 'ID Pesanan', 'Judul Pesanan', 'Mahasiswa', 'Nominal', 'Status']);
            foreach ($rows as $row) {
                fputcsv($output, [$row->id_payment, $row->id_order, $row->order_title, $row->student_name, $row->amount, $row->status]);
            }
            fclose($output);
        }, 'polar-rekap-transaksi-klien-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $client = $this->clientContext();
        $payments = collect();
        $orders = collect();
        $marketplaceOrders = collect();
        $pendingOffers = collect();
        $totals = ['escrow' => 0, 'paid' => 0, 'waiting' => 0, 'count' => 0];

        if ($client && Schema::hasTable('customer_offers')) {
            $offerQuery = DB::table('customer_offers as offer')
                ->leftJoin('students as s', 's.id_student', '=', 'offer.id_student')
                ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
                ->where('offer.id_client', $client['id'])
                ->where('offer.status', 'PENDING')
                ->orderByDesc('offer.created_at');
            $pendingOffers = $offerQuery->get(['offer.id_offer', 'offer.title', 'offer.description', 'offer.price', 'offer.deadline', 'offer.created_at', 's.name as student_name', 'u.full_name']);
        }

        if ($client && Schema::hasTable('orders')) {
            $ordersQuery = DB::table('orders as o')
                ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                ->leftJoin('students as s', 's.id_student', '=', 'o.id_student')
                ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
                ->where('o.id_client', $client['id'])
                ->select('o.id_order', 'o.id_student', 'o.price', 'o.deadline', 'o.status', 'o.created_at', 's.name as student_name', 'u.full_name')
                ->selectRaw("COALESCE(offer.title, gig.title, CONCAT('Pesanan #', o.id_order)) as order_title");
            if (Schema::hasTable('payments')) {
                $latestPaymentStatus = DB::table('payments as latest_payment')
                    ->select('latest_payment.status')
                    ->whereColumn('latest_payment.id_order', 'o.id_order')
                    ->orderByDesc('latest_payment.id_payment')
                    ->limit(1);
                $ordersQuery->selectSub($latestPaymentStatus, 'payment_status');
            } else {
                $ordersQuery->addSelect(DB::raw('NULL as payment_status'));
            }
            $orders = (clone $ordersQuery)->orderByDesc('o.updated_at')->get();

            // Include the new student-service marketplace orders next to legacy client orders.
            $marketplaceOrders = collect();
            if (Schema::hasTable('student_freelance_marketplace_orders')
                && Schema::hasTable('student_freelance_marketplace_payments')
                && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
                $latestMarketplacePayment = DB::table('student_freelance_marketplace_payments as mp')
                    ->select('mp.status')
                    ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')
                    ->orderByDesc('mp.id_marketplace_payment')->limit(1);
                $marketplaceOrders = DB::table('student_freelance_marketplace_orders as mo')
                    ->join('students as seller', 'seller.id_student', '=', 'mo.seller_student_id')
                    ->leftJoin('users as seller_user', 'seller_user.id_user', '=', 'seller.id_user')
                    ->where('mo.buyer_type', 'CLIENT')
                    ->where('mo.buyer_client_id', $client['id'])
                    ->select(['mo.id_marketplace_order', 'mo.order_code', 'mo.service_title', 'mo.brief', 'mo.amount', 'mo.deadline', 'mo.status', 'mo.paid_at', 'mo.created_at', 'mo.updated_at', 'seller.name as student_name', 'seller_user.full_name'])
                    ->selectSub($latestMarketplacePayment, 'payment_status')
                    ->orderByDesc('mo.updated_at')->limit(100)->get();

                $totals['count'] += $marketplaceOrders->count();
                $totals['paid'] += (float) $marketplaceOrders->filter(fn ($row) => strtoupper((string) $row->payment_status) === 'PAID')->sum('amount');
                $totals['waiting'] += (float) $marketplaceOrders->filter(fn ($row) => in_array(strtoupper((string) $row->payment_status), ['PENDING', 'WAITING_PAYMENT'], true))->sum('amount');
            }

            if (Schema::hasTable('payments')) {
                $paymentQuery = DB::table('payments as p')->join('orders as o', 'o.id_order', '=', 'p.id_order')
                    ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                    ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                    ->leftJoin('students as s', 's.id_student', '=', 'o.id_student')
                    ->where('o.id_client', $client['id']);
                $select = ['p.id_payment', 'p.id_order', 'p.amount', 'p.status', 's.name as student_name', 'o.status as order_status'];
                foreach (['payment_method', 'gateway_transaction_id', 'paid_at', 'created_at'] as $column) {
                    $select[] = Schema::hasColumn('payments', $column) ? 'p.'.$column : DB::raw('NULL as '.$column);
                }
                $paymentQuery->addSelect($select)->addSelect(DB::raw("COALESCE(offer.title, gig.title, CONCAT('Pesanan #', o.id_order)) as order_title"));
                if ($this->search !== '') {
                    $term = '%'.trim($this->search).'%';
                    $paymentQuery->where(function ($q) use ($term) { $q->where('offer.title', 'like', $term)->orWhere('gig.title', 'like', $term)->orWhere('s.name', 'like', $term); });
                }
                if ($this->statusFilter !== 'all') $paymentQuery->where('p.status', $this->statusFilter);
                if ($this->activeTab === 'waiting') $paymentQuery->whereIn('p.status', ['PENDING', 'WAITING_PAYMENT']);
                if ($this->activeTab === 'history') $paymentQuery->whereNotIn('p.status', ['PENDING', 'WAITING_PAYMENT']);
                $payments = $paymentQuery->orderByDesc('p.id_payment')->paginate(10);

                $paymentBase = DB::table('payments as p')->join('orders as o', 'o.id_order', '=', 'p.id_order')->where('o.id_client', $client['id']);
                $totals['escrow'] += (float) (clone $paymentBase)->whereIn('p.status', ['HELD', 'ESCROWED'])->sum('p.amount');
                $totals['paid'] += (float) (clone $paymentBase)->whereIn('p.status', ['PAID', 'SETTLED', 'COMPLETED'])->sum('p.amount');
                $totals['waiting'] += (float) (clone $paymentBase)->whereIn('p.status', ['PENDING', 'WAITING_PAYMENT'])->sum('p.amount');
                $totals['count'] += (int) (clone $paymentBase)->count();
            }
        }

        return view('livewire.client.transactions', compact('client', 'payments', 'orders', 'marketplaceOrders', 'pendingOffers', 'totals'))
            ->layout('layouts.client', ['activeMenu' => 'transactions', 'pageTitle' => 'Pesanan & Transaksi', 'clientData' => $client ?? []]);
    }
}
