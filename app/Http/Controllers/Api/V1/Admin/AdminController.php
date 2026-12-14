<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    use ApiResponse;

    public function dashboard(): JsonResponse
    {
        $counts = [
            'users' => DB::table('users')->count(),
            'students' => DB::table('students')->count(),
            'clients' => DB::table('clients')->count(),
            'companies' => DB::table('companies')->count(),
            'jobs' => DB::table('jobs')->count(),
            'marketplace_orders' => DB::table('student_freelance_marketplace_orders')->count(),
            'open_issues' => DB::table('issue_reports')->where('status', 'OPEN')->count(),
        ];

        return $this->success(['statistics' => $counts], 'Dashboard administrator');
    }

    public function users(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = DB::table('users')->select(['id_user', 'full_name', 'email', 'phone', 'role', 'account_status', 'created_at'])->orderByDesc('created_at');
        if ($role = strtoupper(trim((string) $request->query('role', '')))) {
            if (in_array($role, ['STUDENT', 'CLIENT', 'COMPANY', 'ADMIN'], true)) {
                $query->where('role', $role);
            }
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $this->collection($query->paginate($perPage)->withQueryString(), 'Daftar pengguna');
    }

    public function updateAccountStatus(Request $request, int $user): JsonResponse
    {
        $validated = $request->validate([
            'account_status' => ['required', 'in:ACTIVE,BLOCKED,INACTIVE,DELETED'],
        ]);

        $target = DB::table('users')->where('id_user', $user)->first();
        if (! $target) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.', 'errors' => (object) []], 404);
        }

        DB::table('users')->where('id_user', $user)->update([
            'account_status' => $validated['account_status'],
            'deleted_at' => $validated['account_status'] === 'DELETED' ? now() : null,
            'updated_at' => now(),
        ]);

        return $this->success(null, 'Status akun berhasil diperbarui');
    }
}
