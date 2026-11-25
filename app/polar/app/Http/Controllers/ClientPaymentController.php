<?php

namespace App\Http\Controllers;

use App\Services\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ClientPaymentController extends Controller
{
    private function currentClient(): ?array
    {
        if (! Schema::hasTable('clients') || ! Schema::hasTable('users')) return null;

        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(strtoupper((string)($user->role ?? '')) === 'CLIENT', 403, 'Checkout hanya tersedia untuk akun Klien.');
            $userId = $user->id_user ?? DB::table('users')->where('email', $user->email ?? '')->value('id_user');
        } elseif (app()->environment('local')) {
            $email = config('polar.demo_client_email', 'demo.project.pahawang@polar.test');
            $userId = DB::table('users')->where('email', $email)->where('role', 'CLIENT')->value('id_user');
        }

        if (! $userId) return null;
        $row = DB::table('clients as c')->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)
            ->first(['c.id_client', 'c.id_user', 'c.client_name', 'c.phone', 'u.full_name', 'u.email', 'u.phone as user_phone']);

        return $row ? [
            'id' => (int) $row->id_client,
            'user_id' => (int) $row->id_user,
            'name' => (string)($row->client_name ?: $row->full_name ?: 'Klien POLAR'),
            'email' => (string)($row->email ?? ''),
            'phone' => (string)($row->phone ?: $row->user_phone ?: ''),
        ] : null;
    }

    public function checkout(int $order, MidtransSnapService $midtrans): JsonResponse
    {
        $client = $this->currentClient();
        abort_unless($client, 403, 'Akun Klien tidak ditemukan.');
        abort_unless(Schema::hasTable('orders') && Schema::hasTable('payments') && Schema::hasTable('payment_gateway_transactions'), 503,
            'Tabel transaksi belum siap. Jalankan php artisan migrate terlebih dahulu.');

        $orderRow = DB::table('orders as o')
            ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
            ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
            ->leftJoin('students as s', 's.id_student', '=', 'o.id_student')
            ->where('o.id_order', $order)
            ->where('o.id_client', $client['id'])
            ->select(['o.id_order', 'o.id_client', 'o.id_student', 'o.price', 'o.status', 's.name as student_name'])
            ->selectRaw("COALESCE(offer.title, gig.title, CONCAT('Pesanan #', o.id_order)) as order_title")
            ->first();
        abort_unless($orderRow, 404, 'Pesanan tidak ditemukan pada akun Klien ini.');

        if (! in_array(strtoupper((string)$orderRow->status), ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true)) {
            return response()->json([
                'message' => 'Pembayaran hanya dapat dimulai untuk pesanan yang menunggu pembayaran.',
            ], 409);
        }

        try {
            // Reuse an existing pending invoice. A failed payment gets a fresh payment row on retry.
            $payment = DB::table('payments')->where('id_order', $orderRow->id_order)
                ->where('status', 'PENDING')->orderByDesc('id_payment')->first();

            // If the previous Snap attempt is beyond its normal 24-hour lifetime,
            // start a new payment row so an out-of-order late notification from the
            // old attempt cannot overwrite the newer pending invoice.
            if ($payment) {
                $lastGatewayAttempt = DB::table('payment_gateway_transactions')
                    ->where('id_payment', $payment->id_payment)
                    ->orderByDesc('id_gateway_transaction')->first();
                if ($lastGatewayAttempt && $lastGatewayAttempt->created_at
                    && \Carbon\Carbon::parse($lastGatewayAttempt->created_at)->lt(now()->subHours(24)->subMinutes(5))) {
                    $replacementPayment = [
                        'id_order' => (int) $orderRow->id_order,
                        'amount' => (float) $orderRow->price,
                        'payment_method' => 'MIDTRANS_SNAP',
                        'gateway_transaction_id' => null,
                        'status' => 'PENDING',
                        'paid_at' => null,
                    ];
                    if (Schema::hasColumn('payments', 'created_at')) $replacementPayment['created_at'] = now();
                    $paymentId = (int) DB::table('payments')->insertGetId($replacementPayment);
                    $payment = DB::table('payments')->where('id_payment', $paymentId)->first();
                }
            }

            if (! $payment) {
                $alreadyPaid = DB::table('payments')->where('id_order', $orderRow->id_order)
                    ->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])->exists();
                if ($alreadyPaid) {
                    return response()->json([
                        'message' => 'Pembayaran pesanan ini sudah tercatat.',
                        'already_paid' => true,
                    ], 409);
                }

                $paymentValues = [
                    'id_order' => (int) $orderRow->id_order,
                    'amount' => (float) $orderRow->price,
                    'payment_method' => 'MIDTRANS_SNAP',
                    'gateway_transaction_id' => null,
                    'status' => 'PENDING',
                    'paid_at' => null,
                ];
                if (Schema::hasColumn('payments', 'created_at')) $paymentValues['created_at'] = now();
                $paymentId = (int) DB::table('payments')->insertGetId($paymentValues);
                $payment = DB::table('payments')->where('id_payment', $paymentId)->first();
            }

            // Avoid duplicate Snap invoices when the client double-clicks Pay Now.
            // Reuse the active Snap token for up to 24 hours; the browser opens it in a popup.
            $existingGateway = DB::table('payment_gateway_transactions')
                ->where('id_payment', $payment->id_payment)
                ->whereIn('status', ['CREATED', 'PENDING'])
                ->whereNotNull('snap_token')
                ->where('created_at', '>=', now()->subHours(24)->subMinutes(5))
                ->orderByDesc('id_gateway_transaction')->first();
            if ($existingGateway) {
                return response()->json([
                    'token' => (string) $existingGateway->snap_token,
                    'gateway_order_id' => (string) $existingGateway->gateway_order_id,
                    'reused' => true,
                ]);
            }

            $amountValue = (float) $payment->amount;
            if (abs($amountValue - round($amountValue)) > 0.0001) {
                throw new \RuntimeException('Nominal IDR pada tagihan harus berupa bilangan bulat sebelum dikirim ke Midtrans.');
            }
            $amount = (int) round($amountValue);
            $gatewayOrderId = 'POLAR-'.$payment->id_payment.'-'.Str::upper(Str::random(10));
            $snap = $midtrans->createTransaction($gatewayOrderId, $amount, (string)$orderRow->order_title, [
                'name' => $client['name'],
                'email' => $client['email'],
                'phone' => $client['phone'],
            ]);

            DB::table('payment_gateway_transactions')->insert([
                'id_payment' => (int) $payment->id_payment,
                'provider' => 'MIDTRANS',
                'gateway_order_id' => $gatewayOrderId,
                'snap_token' => $snap['token'],
                'redirect_url' => $snap['redirect_url'],
                'status' => 'CREATED',
                'raw_response' => json_encode($snap['raw_response'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'expires_at' => now()->addHours(24),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('payments')->where('id_payment', $payment->id_payment)->update([
                'payment_method' => 'MIDTRANS_SNAP',
            ]);

            return response()->json([
                'token' => (string) $snap['token'],
                'gateway_order_id' => $gatewayOrderId,
                'reused' => false,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }
    }
}
