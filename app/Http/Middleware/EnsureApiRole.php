<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $role = strtoupper((string) ($user?->role ?? ''));

        if (! $user || ! in_array($role, array_map('strtoupper', $roles), true)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke resource ini.',
                'errors' => (object) [],
            ], 403);
        }

        return $next($request);
    }
}
