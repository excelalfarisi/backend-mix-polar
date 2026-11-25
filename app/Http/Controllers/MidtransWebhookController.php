<?php

namespace App\Http\Controllers;

use App\Services\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request, MidtransSnapService $midtrans): JsonResponse
    {
        $notification = $request->all();
        $gatewayOrderId = (string)($notification['order_id'] ?? '');
        $statusCode = (string)($notification['status_code'] ?? '');
        $grossAmount = (string)($notification['gross_amount'] ?? '');
        $receivedSignature = strtolower((string)($notification['signature_key'] ?? ''));

        if ($gatewayOrderId === '' || $statusCode === '' || $grossAmount === '' || $receivedSignature === '') {
            return response()->json(['message' => 'Payload notifikasi tidak lengkap.'], 422);
        }

        // Current Midtrans accounts use Signature Secret Key (separate from Server Key).
        $secrets = array_filter([
            (string) config('midtrans.signature_key'),
            (string) config('midtrans.previous_signature_key'),
        ]);
        $signatureValid = false;
        foreach ($secrets as $secret) {
            $expected = hash('sha512', $gatewayOrderId.$statusCode.$grossAmount.$secret);
            if (hash_equals(strtolower($expected), $receivedSignature)) {
                $signatureValid = true;
                break;
            }
        }
        if (! $signatureValid) {
            Log::warning('Midtrans webhook ditolak: signature tidak valid.', ['gateway_order_id' => $gatewayOrderId]);
            return response()->json(['message' => 'Signature notifikasi tidak valid.'], 403);
        }

        // Marketplace freelance uses its own buyer model (student or company)
        // and payment tables, while sharing the exact same Midtrans Snap service.
        if (Schema::hasTable('student_freelance_marketplace_gateway_transactions')) {
            $marketplaceGateway = DB::table('student_freelance_marketplace_gateway_transactions')
                ->where('gateway_order_id', $gatewayOrderId)->first();
            if ($marketplaceGateway) {
                return $this->handleMarketplaceNotification(
                    $marketplaceGateway,
                    $gatewayOrderId,
                    $grossAmount,
                    $notification,
                    $midtrans
                );
            }
        }

        $gateway = DB::table('payment_gateway_transactions')
            ->where('gateway_order_id', $gatewayOrderId)->first();
        if (! $gateway) {
            Log::warning('Midtrans webhook diterima untuk order_id yang tidak dikenal.', ['gateway_order_id' => $gatewayOrderId]);
            return response()->json(['message' => 'Referensi pembayaran tidak ditemukan.'], 404);
        }

        try {
            // Confirm the current provider-side status, not just the browser redirect or posted body.
            $providerStatus = $midtrans->getTransactionStatus($gatewayOrderId);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json(['message' => 'Status transaksi belum dapat diverifikasi; Midtrans dapat mencoba mengirim notifikasi kembali.'], 503);
        }

        if ((string)($providerStatus['order_id'] ?? '') !== $gatewayOrderId
            || (string)($providerStatus['status_code'] ?? '') !== '200') {
            Log::warning('Midtrans Get Status tidak cocok dengan referensi webhook.', ['gateway_order_id' => $gatewayOrderId]);
            return response()->json(['message' => 'Referensi transaksi dari Midtrans tidak cocok.'], 409);
        }

        $payment = DB::table('payments')->where('id_payment', $gateway->id_payment)->first();
        if (! $payment) return response()->json(['message' => 'Record pembayaran tidak ditemukan.'], 404);

        $expectedAmount = number_format((float)$payment->amount, 2, '.', '');
        $providerAmount = number_format((float)($providerStatus['gross_amount'] ?? 0), 2, '.', '');
        $notificationAmount = number_format((float)$grossAmount, 2, '.', '');
        if ($expectedAmount !== $providerAmount || $expectedAmount !== $notificationAmount) {
            Log::critical('Midtrans webhook ditolak karena nominal tidak sesuai.', [
                'gateway_order_id' => $gatewayOrderId,
                'expected_amount' => $expectedAmount,
                'provider_amount' => $providerAmount,
                'notification_amount' => $notificationAmount,
            ]);
            return response()->json(['message' => 'Nominal pembayaran tidak sesuai dengan tagihan POLAR.'], 422);
        }

        $providerTransactionStatus = strtolower((string)($providerStatus['transaction_status'] ?? ''));
        $notificationTransactionStatus = strtolower((string)($notification['transaction_status'] ?? ''));
        if ($providerTransactionStatus === '' || ($notificationTransactionStatus !== '' && $notificationTransactionStatus !== $providerTransactionStatus)) {
            return response()->json(['message' => 'Status notifikasi belum cocok dengan status provider.'], 409);
        }

        $isSuccessful = in_array($providerTransactionStatus, ['settlement', 'capture'], true)
            && strtolower((string)($providerStatus['fraud_status'] ?? 'accept')) === 'accept';
        $isFailed = in_array($providerTransactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);
        $targetPaymentStatus = $isSuccessful ? 'PAID' : ($isFailed ? 'FAILED' : 'PENDING');

        DB::transaction(function () use ($gateway, $payment, $providerStatus, $notification, $targetPaymentStatus, $isSuccessful): void {
            $lockedPayment = DB::table('payments')->where('id_payment', $gateway->id_payment)->lockForUpdate()->first();
            if (! $lockedPayment) return;

            // Idempotency: Midtrans may resend a notification; do not duplicate a release/order transition.
            $alreadyPaid = strtoupper((string)$lockedPayment->status) === 'PAID';
            $paymentValues = ['status' => $alreadyPaid ? 'PAID' : $targetPaymentStatus];
            foreach ([
                'gateway_transaction_id' => $providerStatus['transaction_id'] ?? null,
                'payment_method' => $providerStatus['payment_type'] ?? ($lockedPayment->payment_method ?? 'MIDTRANS_SNAP'),
                'paid_at' => $isSuccessful ? ($providerStatus['settlement_time'] ?? now()) : ($lockedPayment->paid_at ?? null),
            ] as $column => $value) {
                if ($value !== null && Schema::hasColumn('payments', $column)) $paymentValues[$column] = $value;
            }
            DB::table('payments')->where('id_payment', $gateway->id_payment)->update($paymentValues);

            $gatewayValues = [
                'status' => $alreadyPaid ? 'PAID' : ($isSuccessful ? 'PAID' : ($targetPaymentStatus === 'FAILED' ? 'FAILED' : 'PENDING')),
                'transaction_id' => $providerStatus['transaction_id'] ?? null,
                'payment_type' => $providerStatus['payment_type'] ?? null,
                'raw_response' => json_encode(['provider' => $providerStatus, 'notification' => $notification], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ];
            DB::table('payment_gateway_transactions')->where('id_gateway_transaction', $gateway->id_gateway_transaction)->update($gatewayValues);

            // Reconcile the order state even when the payment row was already
            // marked PAID by an earlier callback. This repairs old out-of-order
            // webhook deliveries without duplicating history or notifications.
            if ($isSuccessful) {
                $order = DB::table('orders')->where('id_order', $lockedPayment->id_order)->lockForUpdate()->first();
                if ($order && in_array(strtoupper((string)$order->status), ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true)) {
                    DB::table('orders')->where('id_order', $order->id_order)->update(['status' => 'IN_PROGRESS', 'updated_at' => now()]);
                    if (Schema::hasTable('order_status_histories')) {
                        $historyExists = DB::table('order_status_histories')
                            ->where('id_order', $order->id_order)
                            ->where('status', 'IN_PROGRESS')
                            ->exists();
                        if (! $historyExists) {
                            DB::table('order_status_histories')->insert([
                                'id_order' => $order->id_order,
                                'status' => 'IN_PROGRESS',
                                'notes' => 'Pembayaran Midtrans berhasil diverifikasi melalui webhook. Pesanan dapat mulai dikerjakan.',
                                'changed_at' => now(),
                            ]);
                        }
                    }
                    $this->notifyOrderParties((int)$order->id_order, 'Pembayaran berhasil', 'Pembayaran jasa freelance telah diverifikasi oleh Midtrans. Pesanan kini dapat mulai dikerjakan.', 'PAYMENT_PAID');
                    Log::info('Midtrans memperbarui pesanan POLAR ke IN_PROGRESS.', [
                        'id_order' => $order->id_order,
                        'gateway_order_id' => $gateway->gateway_order_id,
                        'payment_was_already_paid' => $alreadyPaid,
                    ]);
                }
            }
        });

        return response()->json(['message' => 'Notifikasi pembayaran berhasil diproses.']);
    }


    private function handleMarketplaceNotification(
        object $gateway,
        string $gatewayOrderId,
        string $grossAmount,
        array $notification,
        MidtransSnapService $midtrans
    ): JsonResponse {
        try {
            $providerStatus = $midtrans->getTransactionStatus($gatewayOrderId);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json(['message' => 'Status transaksi marketplace belum dapat diverifikasi.'], 503);
        }

        if ((string) ($providerStatus['order_id'] ?? '') !== $gatewayOrderId
            || (string) ($providerStatus['status_code'] ?? '') !== '200') {
            return response()->json(['message' => 'Referensi transaksi marketplace tidak cocok.'], 409);
        }

        $payment = DB::table('student_freelance_marketplace_payments')
            ->where('id_marketplace_payment', $gateway->marketplace_payment_id)->first();
        if (! $payment) return response()->json(['message' => 'Pembayaran marketplace tidak ditemukan.'], 404);

        $expectedAmount = number_format((float) $payment->amount, 2, '.', '');
        $providerAmount = number_format((float) ($providerStatus['gross_amount'] ?? 0), 2, '.', '');
        $notificationAmount = number_format((float) $grossAmount, 2, '.', '');
        if ($expectedAmount !== $providerAmount || $expectedAmount !== $notificationAmount) {
            Log::critical('Midtrans marketplace webhook ditolak karena nominal tidak sesuai.', [
                'gateway_order_id' => $gatewayOrderId,
                'expected_amount' => $expectedAmount,
                'provider_amount' => $providerAmount,
                'notification_amount' => $notificationAmount,
            ]);
            return response()->json(['message' => 'Nominal pembayaran marketplace tidak sesuai.'], 422);
        }

        $providerTransactionStatus = strtolower((string) ($providerStatus['transaction_status'] ?? ''));
        $notificationTransactionStatus = strtolower((string) ($notification['transaction_status'] ?? ''));
        if ($providerTransactionStatus === '' || ($notificationTransactionStatus !== '' && $notificationTransactionStatus !== $providerTransactionStatus)) {
            return response()->json(['message' => 'Status notifikasi marketplace belum cocok dengan status Midtrans.'], 409);
        }

        $isSuccessful = in_array($providerTransactionStatus, ['settlement', 'capture'], true)
            && strtolower((string) ($providerStatus['fraud_status'] ?? 'accept')) === 'accept';
        $isFailed = in_array($providerTransactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);
        $targetPaymentStatus = $isSuccessful ? 'PAID' : ($isFailed ? 'FAILED' : 'PENDING');

        DB::transaction(function () use ($gateway, $payment, $providerStatus, $notification, $targetPaymentStatus, $isSuccessful): void {
            $wasPromoted = false;
            $lockedPayment = DB::table('student_freelance_marketplace_payments')
                ->where('id_marketplace_payment', $gateway->marketplace_payment_id)
                ->lockForUpdate()->first();
            if (! $lockedPayment) return;

            $alreadyPaid = strtoupper((string) $lockedPayment->status) === 'PAID';
            DB::table('student_freelance_marketplace_payments')
                ->where('id_marketplace_payment', $gateway->marketplace_payment_id)
                ->update([
                    'status' => $alreadyPaid ? 'PAID' : $targetPaymentStatus,
                    'gateway_transaction_id' => $providerStatus['transaction_id'] ?? $lockedPayment->gateway_transaction_id,
                    'payment_method' => $providerStatus['payment_type'] ?? $lockedPayment->payment_method,
                    'paid_at' => $isSuccessful ? ($providerStatus['settlement_time'] ?? now()) : $lockedPayment->paid_at,
                    'updated_at' => now(),
                ]);

            DB::table('student_freelance_marketplace_gateway_transactions')
                ->where('id_marketplace_gateway', $gateway->id_marketplace_gateway)
                ->update([
                    'status' => $alreadyPaid ? 'PAID' : ($isSuccessful ? 'PAID' : ($targetPaymentStatus === 'FAILED' ? 'FAILED' : 'PENDING')),
                    'transaction_id' => $providerStatus['transaction_id'] ?? null,
                    'payment_type' => $providerStatus['payment_type'] ?? null,
                    'raw_response' => json_encode(['provider' => $providerStatus, 'notification' => $notification], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

            if ($isSuccessful) {
                $order = DB::table('student_freelance_marketplace_orders')
                    ->where('id_marketplace_order', $lockedPayment->marketplace_order_id)
                    ->lockForUpdate()->first();
                if ($order) {
                    if (in_array(strtoupper((string) $order->status), ['WAITING_PAYMENT', 'PENDING_PAYMENT'], true)) {
                        DB::table('student_freelance_marketplace_orders')
                            ->where('id_marketplace_order', $order->id_marketplace_order)
                            ->update(['status' => 'IN_PROGRESS', 'paid_at' => $providerStatus['settlement_time'] ?? now(), 'updated_at' => now()]);
                        $wasPromoted = true;
                        Log::info('Midtrans memperbarui pesanan marketplace ke IN_PROGRESS.', [
                            'marketplace_order_id' => $order->id_marketplace_order,
                            'order_code' => $order->order_code,
                            'gateway_order_id' => $gatewayOrderId,
                            'payment_was_already_paid' => $alreadyPaid,
                        ]);
                    }

                    if ($wasPromoted && Schema::hasTable('student_freelance_marketplace_order_events')) {
                        $eventExists = DB::table('student_freelance_marketplace_order_events')
                            ->where('marketplace_order_id', $order->id_marketplace_order)
                            ->where('event_type', 'PAYMENT_CONFIRMED')->exists();
                        if (! $eventExists) {
                            DB::table('student_freelance_marketplace_order_events')->insert([
                                'marketplace_order_id' => $order->id_marketplace_order,
                                'actor_role' => 'SYSTEM',
                                'actor_user_id' => null,
                                'event_type' => 'PAYMENT_CONFIRMED',
                                'notes' => 'Pembayaran Midtrans diverifikasi dan pesanan masuk tahap pengerjaan.',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                    // Idempotent internal POLAR ledger. This does not represent a Midtrans escrow balance.
                    if (Schema::hasTable('student_freelance_marketplace_payouts')) {
                        $payoutExists = DB::table('student_freelance_marketplace_payouts')
                            ->where('marketplace_order_id', $order->id_marketplace_order)->exists();
                        if (! $payoutExists) {
                            DB::table('student_freelance_marketplace_payouts')->insert([
                                'marketplace_order_id' => $order->id_marketplace_order,
                                'marketplace_payment_id' => $lockedPayment->id_marketplace_payment,
                                'seller_student_id' => (string) $order->seller_student_id,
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
                        $this->notifyMarketplaceOrderParties(
                            $order,
                            'Pembayaran marketplace berhasil',
                            'Pembayaran untuk '.$order->service_title.' telah diverifikasi Midtrans. Mahasiswa dapat mulai mengerjakan pesanan.',
                            'FREELANCE_MARKETPLACE_PAID'
                        );
                    }
                }
            }
        });

        return response()->json(['message' => 'Notifikasi pembayaran marketplace berhasil diproses.']);
    }

    private function notifyMarketplaceOrderParties(object $order, string $title, string $message, string $type): void
    {
        if (! Schema::hasTable('notifications')) return;

        $userIds = [];
        $sellerUserId = DB::table('students')->where('id_student', $order->seller_student_id)->value('id_user');
        if ($sellerUserId) $userIds[] = (int) $sellerUserId;

        if ($order->buyer_type === 'STUDENT' && $order->buyer_student_id) {
            $buyerUserId = DB::table('students')->where('id_student', $order->buyer_student_id)->value('id_user');
            if ($buyerUserId) $userIds[] = (int) $buyerUserId;
        } elseif ($order->buyer_type === 'COMPANY' && $order->buyer_company_id) {
            $buyerUserId = DB::table('companies')->where('id_company', $order->buyer_company_id)->value('id_user');
            if ($buyerUserId) $userIds[] = (int) $buyerUserId;
        } elseif ($order->buyer_type === 'CLIENT' && ($order->buyer_client_id ?? null)) {
            $buyerUserId = DB::table('clients')->where('id_client', $order->buyer_client_id)->value('id_user');
            if ($buyerUserId) $userIds[] = (int) $buyerUserId;
        }

        foreach (array_unique($userIds) as $userId) {
            $values = [
                'id_user' => $userId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $insert = [];
            foreach ($values as $column => $value) {
                if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
            }
            if (isset($insert['id_user'], $insert['title'], $insert['message'])) {
                DB::table('notifications')->insert($insert);
            }
        }
    }

    private function notifyOrderParties(int $orderId, string $title, string $message, string $type): void
    {
        if (! Schema::hasTable('notifications')) return;
        $order = DB::table('orders')->where('id_order', $orderId)->first(['id_client', 'id_student']);
        if (! $order) return;

        $userIds = [];
        if (Schema::hasTable('clients')) {
            $clientUserId = DB::table('clients')->where('id_client', $order->id_client)->value('id_user');
            if ($clientUserId) $userIds[] = (int)$clientUserId;
        }
        if (Schema::hasTable('students')) {
            $studentUserId = DB::table('students')->where('id_student', $order->id_student)->value('id_user');
            if ($studentUserId) $userIds[] = (int)$studentUserId;
        }

        foreach (array_unique($userIds) as $userId) {
            $values = [
                'id_user' => $userId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $insert = [];
            foreach ($values as $column => $value) {
                if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
            }
            if (isset($insert['id_user'], $insert['title'], $insert['message'])) {
                DB::table('notifications')->insert($insert);
            }
        }
    }
}
