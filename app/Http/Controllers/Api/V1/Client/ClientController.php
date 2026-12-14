<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    use ApiResponse;

    public function dashboard(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $clientId = $client?->id_client;
        $orderCount = $clientId ? DB::table('student_freelance_marketplace_orders')->where('buyer_type', 'CLIENT')->where('buyer_client_id', (string) $clientId)->count() : 0;

        return $this->success([
            'profile' => $client,
            'statistics' => [
                'marketplace_orders' => $orderCount,
                'support_tickets' => $clientId && DB::table('client_support_tickets')->where('id_client', $clientId)->count() ?: 0,
            ],
        ], 'Dashboard klien');
    }

    public function profile(Request $request): JsonResponse
    {
        $client = $this->client($request);
        if (! $client) {
            return response()->json(['success' => false, 'message' => 'Profil klien tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($client, 'Profil klien');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $client = $this->client($request);
        if (! $client) {
            return response()->json(['success' => false, 'message' => 'Profil klien tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'client_name' => ['sometimes', 'string', 'min:3', 'max:180'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $updates = array_intersect_key($validated, array_flip(['client_name', 'phone', 'address']));
        if ($updates !== []) {
            $updates['updated_at'] = now();
            DB::table('clients')->where('id_client', $client->id_client)->update($updates);
        }

        return $this->success($this->client($request), 'Profil klien diperbarui');
    }

    public function orders(Request $request): JsonResponse
    {
        $client = $this->client($request);
        if (! $client) {
            return response()->json(['success' => false, 'message' => 'Profil klien tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $paginator = DB::table('student_freelance_marketplace_orders')
            ->where('buyer_type', 'CLIENT')
            ->where('buyer_client_id', (string) $client->id_client)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return $this->collection($paginator, 'Pesanan klien');
    }

    public function talents(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = DB::table('students')->orderByDesc('id_student');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return $this->collection($query->paginate($perPage)->withQueryString(), 'Daftar talenta mahasiswa');
    }

    private function client(Request $request): ?object
    {
        return DB::table('clients')->where('id_user', $request->user()->id_user)->first();
    }
}
