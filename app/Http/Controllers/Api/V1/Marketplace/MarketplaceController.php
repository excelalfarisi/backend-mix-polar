<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class MarketplaceController extends Controller
{
    use ApiResponse;

    public function services(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = DB::table('student_freelance_services')->where('status', 'ACTIVE')->orderByDesc('created_at');
        if ($category = trim((string) $request->query('category', ''))) {
            $query->where('category', $category);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        return $this->collection($query->paginate($perPage)->withQueryString(), 'Layanan freelance');
    }

    public function service(int $service): JsonResponse
    {
        $row = DB::table('student_freelance_services')->where('id_service', $service)->where('status', 'ACTIVE')->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Layanan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail layanan');
    }

    public function createOrder(Request $request, MidtransSnapService $midtrans): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'brief' => ['required', 'string', 'min:10', 'max:5000'],
            'deadline' => ['required', 'date', 'after:today'],
        ]);

        $service = DB::table('student_freelance_services')->where('id_service', $validated['service_id'])->where('status', 'ACTIVE')->first();
        if (! $service) {
            return response()->json(['success' => false, 'message' => 'Layanan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $buyer = $this->resolveBuyer($request);
        $role = strtoupper((string) $request->user()->role);

        $orderId = (int) DB::transaction(function () use ($service, $validated, $buyer, $role): int {
            $orderCode = 'POLAR-FM-'.strtoupper(Str::random(12));
            $values = [
                'order_code' => $orderCode,
                'service_id' => (int) $service->id_service,
                'buyer_type' => $role,
                'seller_student_id' => (string) $service->id_student,
                'service_title' => (string) $service->title,
                'brief' => trim($validated['brief']),
                'amount' => (float) $service->price,
                'deadline' => $validated['deadline'],
                'status' => 'WAITING_PAYMENT',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($role === 'STUDENT') {
                $values['buyer_student_id'] = (string) $buyer['id'];
            }
            if ($role === 'CLIENT') {
                $values['buyer_client_id'] = (int) $buyer['id'];
            }
            if ($role === 'COMPANY') {
                $values['buyer_company_id'] = (int) $buyer['id'];
            }

            return (int) DB::table('student_freelance_marketplace_orders')->insertGetId($values, 'id_marketplace_order');
        });

        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->first();

        return $this->success($order, 'Pesanan marketplace berhasil dibuat', 201);
    }

    public function order(Request $request, int $order): JsonResponse
    {
        $row = $this->ownedOrder($request, $order);
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan pada akun ini.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail pesanan');
    }

    public function myOrders(Request $request): JsonResponse
    {
        $buyer = $this->resolveBuyer($request);
        $role = strtoupper((string) $request->user()->role);
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = DB::table('student_freelance_marketplace_orders')->orderByDesc('created_at');
        if ($role === 'STUDENT') {
            $query->where(function ($q) use ($buyer): void {
                $q->where(function ($seller) use ($buyer): void {
                    $seller->where('seller_student_id', (string) $buyer['id']);
                })->orWhere(function ($buyerQuery) use ($buyer): void {
                    $buyerQuery->where('buyer_type', 'STUDENT')->where('buyer_student_id', (string) $buyer['id']);
                });
            });
        } elseif ($role === 'CLIENT') {
            $query->where('buyer_type', 'CLIENT')->where('buyer_client_id', (int) $buyer['id']);
        } elseif ($role === 'COMPANY') {
            $query->where(function ($q) use ($buyer): void {
                $q->where('buyer_type', 'COMPANY')->where('buyer_company_id', (int) $buyer['id'])
                    ->orWhere('seller_student_id', (string) $buyer['id']);
            });
        }

        return $this->collection($query->paginate($perPage)->withQueryString(), 'Pesanan marketplace');
    }

    public function checkout(Request $request, int $order, MidtransSnapService $midtrans): JsonResponse
    {
        $row = $this->ownedOrder($request, $order);
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan pada akun ini.', 'errors' => (object) []], 404);
        }
        if (strtoupper((string) $row->status) !== 'WAITING_PAYMENT') {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak sedang menunggu pembayaran.', 'errors' => (object) []], 409);
        }

        try {
            $amountValue = (float) $row->amount;
            if ($amountValue < 1 || abs($amountValue - round($amountValue)) > 0.0001) {
                return response()->json(['success' => false, 'message' => 'Nominal pesanan tidak valid.', 'errors' => (object) []], 422);
            }
            $amount = (int) round($amountValue);

            $payment = DB::table('student_freelance_marketplace_payments')->where('marketplace_order_id', $order)->where('status', 'PENDING')->orderByDesc('id_marketplace_payment')->first();
            if (! $payment) {
                $paymentId = (int) DB::table('student_freelance_marketplace_payments')->insertGetId([
                    'marketplace_order_id' => $order,
                    'amount' => $amount,
                    'payment_method' => 'MIDTRANS_SNAP',
                    'status' => 'PENDING',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $payment = DB::table('student_freelance_marketplace_payments')->where('id_marketplace_payment', $paymentId)->first();
            }

            $existing = DB::table('student_freelance_marketplace_gateway_transactions')
                ->where('marketplace_payment_id', $payment->id_marketplace_payment)
                ->whereIn('status', ['CREATED', 'PENDING'])
                ->whereNotNull('snap_token')
                ->where('created_at', '>=', now()->subDay()->subMinutes(5))
                ->orderByDesc('id_marketplace_gateway')->first();
            if ($existing) {
                return $this->success(['snap_token' => $existing->snap_token, 'gateway_order_id' => $existing->gateway_order_id, 'reused' => true], 'Token pembayaran tersedia');
            }

            $buyer = $this->resolveBuyer($request);
            $gatewayOrderId = 'POLARFL-'.$payment->id_marketplace_payment.'-'.Str::upper(Str::random(10));
            $snap = $midtrans->createTransaction($gatewayOrderId, $amount, (string) $row->service_title, [
                'name' => $buyer['name'], 'email' => $buyer['email'], 'phone' => $buyer['phone'],
            ]);

            DB::table('student_freelance_marketplace_gateway_transactions')->insert([
                'marketplace_payment_id' => $payment->id_marketplace_payment,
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

            return $this->success(['snap_token' => $snap['token'], 'gateway_order_id' => $gatewayOrderId, 'reused' => false], 'Token Midtrans dibuat', 201);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['success' => false, 'message' => 'Pembayaran belum dapat dibuat.', 'errors' => (object) []], 502);
        }
    }

    public function paymentStatus(Request $request, int $order): JsonResponse
    {
        $row = $this->ownedOrder($request, $order);
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan pada akun ini.', 'errors' => (object) []], 404);
        }

        $payment = DB::table('student_freelance_marketplace_payments')->where('marketplace_order_id', $order)->orderByDesc('id_marketplace_payment')->first();
        $gateway = $payment ? DB::table('student_freelance_marketplace_gateway_transactions')->where('marketplace_payment_id', $payment->id_marketplace_payment)->orderByDesc('id_marketplace_gateway')->first() : null;

        return $this->success([
            'order_status' => $row->status,
            'payment_status' => $payment?->status,
            'gateway_order_id' => $gateway?->gateway_order_id,
            'paid_at' => $payment?->paid_at,
        ], 'Status pembayaran');
    }

    public function approveOrder(Request $request, int $order): JsonResponse
    {
        $row = $this->ownedOrder($request, $order);
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan pada akun ini.', 'errors' => (object) []], 404);
        }

        DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $order)
            ->update([
                'status' => 'COMPLETED',
                'buyer_approved_at' => now(),
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

        $updated = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order)->first();

        return $this->success($updated, 'Pesanan disetujui dan dana dirilis.');
    }

    public function revisionOrder(Request $request, int $order): JsonResponse
    {
        $row = $this->ownedOrder($request, $order);
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan pada akun ini.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $order)
            ->update([
                'status' => 'REVISION',
                'revision_message' => trim($validated['note']),
                'revision_count_used' => (int) ($row->revision_count_used ?? 0) + 1,
                'updated_at' => now(),
            ]);

        $updated = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order)->first();

        return $this->success($updated, 'Permintaan revisi berhasil dikirim.');
    }

    public function cancelOrder(Request $request, int $order): JsonResponse
    {
        $row = $this->ownedOrder($request, $order);
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan pada akun ini.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $order)
            ->update([
                'status' => 'CANCELLED',
                'decline_reason' => $validated['reason'] ?? 'Dibatalkan oleh pengguna',
                'declined_at' => now(),
                'updated_at' => now(),
            ]);

        return $this->success(null, 'Pesanan berhasil dibatalkan.');
    }

    public function reviewOrder(Request $request, int $order): JsonResponse
    {
        $row = $this->ownedOrder($request, $order);
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan pada akun ini.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $buyer = $this->resolveBuyer($request);
        $user = $request->user();

        DB::table('student_freelance_marketplace_reviews')->updateOrInsert(
            ['marketplace_order_id' => $order],
            [
                'seller_student_id' => (string) $row->seller_student_id,
                'buyer_type' => strtoupper((string) $user->role),
                'buyer_reference_id' => (string) $buyer['id'],
                'reviewer_user_id' => (int) $user->id_user,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'is_visible' => 1,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        $review = DB::table('student_freelance_marketplace_reviews')->where('marketplace_order_id', $order)->first();

        return $this->success($review, 'Ulasan berhasil disimpan.', 201);
    }

    public function transactions(Request $request): JsonResponse
    {
        $buyer = $this->resolveBuyer($request);
        $role = strtoupper((string) $request->user()->role);

        $query = DB::table('student_freelance_marketplace_payments as p')
            ->join('student_freelance_marketplace_orders as o', 'o.id_marketplace_order', '=', 'p.marketplace_order_id')
            ->select('p.*', 'o.order_code', 'o.service_title', 'o.seller_student_id')
            ->orderByDesc('p.created_at');

        if ($role === 'CLIENT') {
            $query->where('o.buyer_type', 'CLIENT')->where('o.buyer_client_id', (int) $buyer['id']);
        } elseif ($role === 'COMPANY') {
            $query->where('o.buyer_type', 'COMPANY')->where('o.buyer_company_id', (int) $buyer['id']);
        } else {
            $query->where('o.seller_student_id', (string) $buyer['id']);
        }

        return $this->success($query->get(), 'Riwayat transaksi marketplace');
    }

    private function ownedOrder(Request $request, int $order): ?object
    {
        $buyer = $this->resolveBuyer($request);
        $role = strtoupper((string) $request->user()->role);
        $query = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order);

        if ($role === 'STUDENT') {
            $query->where(function ($q) use ($buyer): void {
                $q->where('seller_student_id', (string) $buyer['id'])
                    ->orWhere(function ($q2) use ($buyer): void {
                        $q2->where('buyer_type', 'STUDENT')->where('buyer_student_id', (string) $buyer['id']);
                    });
            });
        } elseif ($role === 'CLIENT') {
            $query->where('buyer_type', 'CLIENT')->where('buyer_client_id', (int) $buyer['id']);
        } elseif ($role === 'COMPANY') {
            $query->where('buyer_type', 'COMPANY')->where('buyer_company_id', (int) $buyer['id']);
        } else {
            return null;
        }

        return $query->first();
    }

    private function resolveBuyer(Request $request): array
    {
        $user = $request->user();
        $role = strtoupper((string) $user->role);
        if ($role === 'STUDENT') {
            $row = DB::table('students')->where('id_user', $user->id_user)->first();
            abort_unless($row, 403, 'Profil mahasiswa tidak ditemukan.');

            return ['id' => (string) $row->id_student, 'name' => (string) ($row->name ?? $user->full_name), 'email' => (string) $user->email, 'phone' => (string) ($row->phone ?? $user->phone ?? '')];
        }
        if ($role === 'CLIENT') {
            $row = DB::table('clients')->where('id_user', $user->id_user)->first();
            abort_unless($row, 403, 'Profil klien tidak ditemukan.');

            return ['id' => (int) $row->id_client, 'name' => (string) ($row->client_name ?? $user->full_name), 'email' => (string) $user->email, 'phone' => (string) ($row->phone ?? $user->phone ?? '')];
        }
        if ($role === 'COMPANY') {
            $row = DB::table('companies')->where('id_user', $user->id_user)->first();
            abort_unless($row, 403, 'Profil perusahaan tidak ditemukan.');

            return ['id' => (int) $row->id_company, 'name' => (string) ($row->company_name ?? $user->full_name), 'email' => (string) $user->email, 'phone' => (string) ($row->phone ?? $user->phone ?? '')];
        }
        abort(403, 'Role tidak dapat membuat pesanan marketplace.');
    }
}
