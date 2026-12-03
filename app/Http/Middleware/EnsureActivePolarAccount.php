<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePolarAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Schema::hasTable('users') && Schema::hasColumn('users', 'account_status')) {
            $user = Auth::user();
            $status = strtoupper((string) ($user->account_status ?? 'ACTIVE'));
            $deleted = ! empty($user->deleted_at);

            if ($status !== 'ACTIVE' || $deleted) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = match ($status) {
                    'BLOCKED' => 'Akun POLAR Anda sedang diblokir oleh administrator.',
                    'INACTIVE' => 'Akun POLAR Anda sedang dinonaktifkan. Hubungi administrator untuk mengaktifkan kembali.',
                    'DELETED' => 'Akun POLAR Anda sudah dikeluarkan dari portal.',
                    default => 'Akun POLAR Anda tidak aktif. Hubungi administrator.',
                };

                return redirect()->route('login')->withErrors(['email' => $message]);
            }
        }

        return $next($request);
    }
}
