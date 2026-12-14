<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && Schema::hasTable('users') && Schema::hasColumn('users', 'account_status')) {
            $status = strtoupper((string) ($user->account_status ?? 'ACTIVE'));
            if ($status !== 'ACTIVE' || $user->deleted_at !== null) {
                $user->currentAccessToken()?->delete();

                return response()->json([
                    'success' => false,
                    'message' => 'Akun POLAR tidak aktif atau diblokir.',
                    'errors' => (object) [],
                ], 403);
            }
        }

        return $next($request);
    }
}
