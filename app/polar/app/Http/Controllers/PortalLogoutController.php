<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalLogoutController extends Controller
{
    /**
     * End the shared POLAR web session for Admin, Student, Client, or Company.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Invalidate the previous session ID and rotate the CSRF token so the
        // browser cannot continue using the old authenticated session.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda berhasil keluar dari akun POLAR.');
    }
}
