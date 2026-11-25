<?php

namespace App\Http\Controllers;

use App\Services\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class FreelanceMarketplacePaymentController extends Controller
{
    public function checkoutStudent(int $order, MidtransSnapService $midtrans): JsonResponse
    {
        return $this->checkoutFor('STUDENT', $order, $midtrans);
    }

    public function checkoutCompany(int $order, MidtransSnapService $midtrans): JsonResponse
    {
        return $this->checkoutFor('COMPANY', $order, $midtrans);
    }

    public function checkoutClient(int $order, MidtransSnapService $midtrans): JsonResponse
    {
        return $this->checkoutFor('CLIENT', $order, $midtrans);
    }

    private function checkoutFor(string $role, int $orderId, MidtransSnapService $midtrans): JsonResponse
    {
        try {
            $buyer = $this->resolveBuyer($role);
            abort_unless(
                Schema::hasTable('student_freelance_marketplace_orders')
                && Schema::hasTable('student_freelance_marketplace_payments')
                && Schema::hasTable('student_freelance_marketplace_gateway_transactions'),
                503,
                'Tabel marketplace freelance belum siap. Jalankan php artisan migrate.'
            );

            $query = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId);
            if ($role === 'STUDENT') {
                $query->where('buyer_type', 'STUDENT')->where('buyer_student_id', (string) $buyer['id']);
            } elseif ($role === 'COMPANY') {
                $query->where('buyer_type', 'COMPANY')->where('buyer_company_id', (int) $buyer['id']);
            } else {
                $query->where('buyer_type', 'CLIENT')->where('buyer_client_id', (int) $buyer['id']);
            }
            $order = $query->first();
            abort_unless($order, 404, 'Pesanan tidak ditemukan pada akun ini.');
            if (strtoupper((string) $order->status) !== 'WAITING_PAYMENT') {
                return response()->json(['message' => 'Pesanan tidak sedang menunggu pembayaran.'], 409);
            }

            $amountValue = (float) $order->amount;
            if ($amountValue < 1 || abs($amountValue - round($amountValue)) > 0.0001) {
                return response()->json(['message' => 'Nominal pesanan harus berupa Rupiah bulat sebelum dikirim ke Midtrans.'], 422);
            }
            $amount = (int) round($amountValue);

            $payment = DB::table('student_freelance_marketplace_payments')
                ->where('marketplace_order_id', $orderId)
                ->where('status', 'PENDING')
                ->orderByDesc('id_marketplace_payment')
                ->first();

            if (! $payment) {
                $alreadyPaid = DB::table('student_freelance_marketplace_payments')
                    ->where('marketplace_order_id', $orderId)
                    ->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])
                    ->exists();
                if ($alreadyPaid) {
                    return response()->json(['message' => 'Pesanan ini sudah dibayar.'], 409);
                }

                $paymentId = (int) DB::table('student_freelance_marketplace_payments')->insertGetId([
                    'marketplace_order_id' => $orderId,
                    'amount' => $amount,
                    'payment_method' => 'MIDTRANS_SNAP',
                    'status' => 'PENDING',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $payment = DB::table('student_freelance_marketplace_payments')
                    ->where('id_marketplace_payment', $paymentId)->first();
            }

            $existingGateway = DB::table('student_freelance_marketplace_gateway_transactions')
                ->where('marketplace_payment_id', $payment->id_marketplace_payment)
                ->whereIn('status', ['CREATED', 'PENDING'])
                ->whereNotNull('snap_token')
                ->where('created_at', '>=', now()->subHours(24)->subMinutes(5))
                ->orderByDesc('id_marketplace_gateway')
                ->first();

            if ($existingGateway) {
                return response()->json([
                    'token' => (string) $existingGateway->snap_token,
                    'gateway_order_id' => (string) $existingGateway->gateway_order_id,
                    'reused' => true,
                ]);
            }

            $gatewayOrderId = 'POLARFL-'.$payment->id_marketplace_payment.'-'.Str::upper(Str::random(10));
            $snap = $midtrans->createTransaction(
                $gatewayOrderId,
                $amount,
                (string) $order->service_title,
                [
                    'name' => $buyer['name'],
                    'email' => $buyer['email'],
                    'phone' => $buyer['phone'],
                ]
            );

            DB::table('student_freelance_marketplace_gateway_transactions')->insert([
                'marketplace_payment_id' => (int) $payment->id_marketplace_payment,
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

            return response()->json([
                'token' => (string) $snap['token'],
                'gateway_order_id' => $gatewayOrderId,
                'reused' => false,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $status = method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 502;
            if ($status < 400 || $status > 599) $status = 502;
            return response()->json([
                'message' => $status === 502 ? 'Midtrans belum dapat menyiapkan pembayaran. Periksa konfigurasi Sandbox dan log Laravel.' : $exception->getMessage(),
            ], $status);
        }
    }

    private function resolveBuyer(string $role): array
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(strtoupper((string) ($user->role ?? '')) === $role, 403, 'Akun tidak sesuai dengan portal pembayaran.');
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local')) {
            $email = match ($role) {
                'STUDENT' => config('polar.demo_student_email', 'demo.student@polar.test'),
                'CLIENT' => config('polar.demo_client_email', 'demo.project.pahawang@polar.test'),
                default => config('polar.demo_company_email', 'demo.company.telkom@polar.test'),
            };
            $userId = DB::table('users')->where('email', $email)->where('role', $role)->value('id_user');
        }
        abort_unless($userId, 403, 'Silakan login menggunakan akun yang sesuai.');

        if ($role === 'STUDENT') {
            $row = DB::table('students as s')->join('users as u', 'u.id_user', '=', 's.id_user')
                ->where('s.id_user', $userId)->where('u.role', 'STUDENT')
                ->first(['s.id_student', 's.name', 'u.full_name', 'u.email', 'u.phone']);
            abort_unless($row, 403, 'Profil mahasiswa tidak ditemukan.');
            return [
                'id' => (string) $row->id_student,
                'name' => (string) ($row->name ?: $row->full_name ?: 'Mahasiswa POLAR'),
                'email' => (string) ($row->email ?? ''),
                'phone' => (string) ($row->phone ?? ''),
            ];
        }

        if ($role === 'CLIENT') {
            $row = DB::table('clients as c')->join('users as u', 'u.id_user', '=', 'c.id_user')
                ->where('c.id_user', $userId)->where('u.role', 'CLIENT')
                ->first(['c.id_client', 'c.client_name', 'c.phone', 'u.full_name', 'u.email', 'u.phone as user_phone']);
            abort_unless($row, 403, 'Profil klien tidak ditemukan.');
            return [
                'id' => (int) $row->id_client,
                'name' => (string) ($row->client_name ?: $row->full_name ?: 'Klien POLAR'),
                'email' => (string) ($row->email ?? ''),
                'phone' => (string) ($row->phone ?: $row->user_phone ?: ''),
            ];
        }

        $row = DB::table('companies as c')->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)->where('u.role', 'COMPANY')
            ->first(['c.id_company', 'c.company_name', 'c.phone', 'u.full_name', 'u.email', 'u.phone as user_phone']);
        abort_unless($row, 403, 'Profil perusahaan tidak ditemukan.');
        return [
            'id' => (int) $row->id_company,
            'name' => (string) ($row->company_name ?: $row->full_name ?: 'Perusahaan POLAR'),
            'email' => (string) ($row->email ?? ''),
            'phone' => (string) ($row->phone ?: $row->user_phone ?: ''),
        ];
    }
}
