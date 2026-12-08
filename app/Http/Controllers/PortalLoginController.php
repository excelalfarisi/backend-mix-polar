<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * POLAR unified login UI for Student, Client and Company, with a separate Admin UI.
 * This controller owns login presentation and authentication. Registration,
 * password recovery, Google OAuth and logout are handled by their own routes
 * and controllers when those features are configured.
 */
class PortalLoginController extends Controller
{
    private const STAKEHOLDER_ROLES = ['STUDENT', 'CLIENT', 'COMPANY'];
    private const STUDENT_EMAIL_PATTERN = '/^[A-Z0-9._%+-]+@(?:student\.)?polinela\.ac\.id$/i';

    public function showDefault(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        // The main /login entry is the POLAR role-selection screen.
        return view('auth.choose-role');
    }

    public function showStudent(): View|RedirectResponse
    {
        return $this->showStakeholder('STUDENT');
    }

    public function showClient(): View|RedirectResponse
    {
        return $this->showStakeholder('CLIENT');
    }

    public function showCompany(): View|RedirectResponse
    {
        return $this->showStakeholder('COMPANY');
    }

    public function showAdmin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        return view('auth.login-admin');
    }

    public function authenticateStudent(Request $request): RedirectResponse
    {
        return $this->authenticateRole($request, 'STUDENT');
    }

    public function authenticateClient(Request $request): RedirectResponse
    {
        return $this->authenticateRole($request, 'CLIENT');
    }

    public function authenticateCompany(Request $request): RedirectResponse
    {
        return $this->authenticateRole($request, 'COMPANY');
    }

    public function authenticateAdmin(Request $request): RedirectResponse
    {
        return $this->authenticateRole($request, 'ADMIN');
    }

    private function showStakeholder(string $role): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        $data = match ($role) {
            'STUDENT' => [
                'role' => 'STUDENT',
                'roleLabel' => 'Mahasiswa',
                'roleDescription' => 'Akses lowongan, proyek freelance, portofolio, dan peluang karier vokasi.',
                'heroEyebrow' => 'EKOSISTEM TALENTA VOKASI POLINELA',
                'heroTitle' => 'Kembangkan Keahlian. Bangun Pengalaman Profesional.',
                'heroDescription' => 'Temukan proyek nyata, tawarkan keahlian, dan bangun portofolio melalui ekosistem POLAR.',
                'emailLabel' => 'Email kampus',
                'emailPlaceholder' => 'nama@student.polinela.ac.id',
                'registerUrl' => route('register.student'),
                'registerLabel' => 'Daftar sekarang',
                'showForgot' => true,
                'showGoogle' => false,
                'formAction' => route('login.student.authenticate'),
                'note' => 'Gunakan email kampus @polinela.ac.id atau @student.polinela.ac.id yang sudah terdaftar.',
            ],
            'CLIENT' => [
                'role' => 'CLIENT',
                'roleLabel' => 'Klien',
                'roleDescription' => 'Temukan mahasiswa bertalenta dan kelola kebutuhan proyek Anda.',
                'heroEyebrow' => 'PORTAL KLIEN POLAR',
                'heroTitle' => 'Wujudkan Ide Bersama Talenta Vokasi.',
                'heroDescription' => 'Publikasikan kebutuhan, pesan jasa, berkomunikasi, dan pantau pekerjaan dalam satu tempat.',
                'emailLabel' => 'Email terdaftar',
                'emailPlaceholder' => 'nama@perusahaan.com',
                'registerUrl' => route('register.client'),
                'registerLabel' => 'Daftar sekarang',
                'showForgot' => true,
                'showGoogle' => false,
                'formAction' => route('login.client.authenticate'),
                'note' => 'Gunakan email yang terdaftar pada akun Klien POLAR.',
            ],
            'COMPANY' => [
                'role' => 'COMPANY',
                'roleLabel' => 'Perusahaan',
                'roleDescription' => 'Temukan talenta, kelola lowongan, dan jalankan proyek bersama mahasiswa.',
                'heroEyebrow' => 'PORTAL MITRA INDUSTRI',
                'heroTitle' => 'Terhubung dengan Talenta Vokasi Siap Berkarya.',
                'heroDescription' => 'Jangkau talenta mahasiswa, publikasikan peluang, dan bangun kolaborasi industri melalui POLAR.',
                'emailLabel' => 'Email PIC perusahaan',
                'emailPlaceholder' => 'pic@perusahaan.com',
                'registerUrl' => route('register.company'),
                'registerLabel' => 'Daftar Sekarang',
                'showForgot' => true,
                'showGoogle' => false,
                'formAction' => route('login.company.authenticate'),
                'note' => 'Akses perusahaan aktif setelah verifikasi Admin POLAR disetujui.',
            ],
        };

        if ($role === 'CLIENT') {
            return view('auth.client-login', $data);
        }

        if ($role === 'STUDENT') {
            return view('auth.student-login', $data);
        }

        if ($role === 'COMPANY') {
            return view('auth.company-login', $data);
        }

        return view('auth.login-stakeholder', $data);
    }

    private function authenticateRole(Request $request, string $role): RedirectResponse
    {
        $allowed = [...self::STAKEHOLDER_ROLES, 'ADMIN'];
        abort_unless(in_array($role, $allowed, true), 404);

        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        if ($role === 'STUDENT' && preg_match(self::STUDENT_EMAIL_PATTERN, $email) !== 1) {
            throw ValidationException::withMessages([
                'email' => 'Gunakan email kampus @polinela.ac.id atau @student.polinela.ac.id.',
            ]);
        }

        $key = 'polar-login|'.$role.'|'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::query()->where('email', $email)->first();
        $passwordMatches = false;

        if ($user && strtoupper((string) $user->role) === $role) {
            try {
                $passwordMatches = Hash::check($credentials['password'], $user->getAuthPassword());
            } catch (Throwable) {
                $passwordMatches = false;
            }
        }

        if (! $user || strtoupper((string) $user->role) !== $role || ! $passwordMatches) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai untuk jenis akun yang dipilih.',
            ]);
        }

        $profileTable = $this->profileTable($role);
        if (! $profileTable || ! Schema::hasTable($profileTable)
            || ! DB::table($profileTable)->where('id_user', $user->id_user)->exists()) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'Profil akun POLAR belum tersedia. Hubungi administrator.',
            ]);
        }

        if (Schema::hasColumn('users', 'account_status')) {
            $accountStatus = strtoupper((string) ($user->account_status ?? 'ACTIVE'));
            $deletedAt = $user->deleted_at ?? null;
            if ($accountStatus !== 'ACTIVE' || $deletedAt !== null) {
                RateLimiter::clear($key);
                $message = match ($accountStatus) {
                    'BLOCKED' => 'Akun POLAR Anda sedang diblokir oleh administrator.',
                    'INACTIVE' => 'Akun POLAR Anda sedang dinonaktifkan. Hubungi administrator.',
                    'DELETED' => 'Akun POLAR Anda sudah dikeluarkan dari portal.',
                    default => 'Akun POLAR Anda tidak aktif. Hubungi administrator.',
                };
                throw ValidationException::withMessages(['email' => $message]);
            }
        }

        if ($role === 'COMPANY') {
            $companyId = DB::table('companies')->where('id_user', $user->id_user)->value('id_company');
            $verification = $companyId && Schema::hasTable('company_verifications')
                ? DB::table('company_verifications')->where('id_company', $companyId)
                    ->orderByDesc('id_verification')->first()
                : null;

            if (! $verification || strtoupper((string) $verification->verification_status) !== 'APPROVED') {
                RateLimiter::clear($key);
                $message = match (strtoupper((string) ($verification->verification_status ?? ''))) {
                    'PENDING' => 'Pendaftaran perusahaan Anda masih menunggu verifikasi Admin POLAR.',
                    'REJECTED' => 'Verifikasi perusahaan belum disetujui. '.(trim((string) ($verification->rejection_reason ?? '')) !== ''
                        ? 'Catatan Admin: '.$verification->rejection_reason
                        : 'Hubungi Admin POLAR untuk informasi lebih lanjut.'),
                    default => 'Akun perusahaan belum memiliki status verifikasi yang disetujui. Hubungi Admin POLAR.',
                };

                throw ValidationException::withMessages(['email' => $message]);
            }
        }

        RateLimiter::clear($key);
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route($this->dashboardRoute($role));
    }

    private function profileTable(string $role): ?string
    {
        return match ($role) {
            'STUDENT' => 'students',
            'CLIENT' => 'clients',
            'COMPANY' => 'companies',
            'ADMIN' => 'admins',
            default => null,
        };
    }

    private function dashboardRoute(string $role): string
    {
        return match ($role) {
            'STUDENT' => 'student.dashboard',
            'CLIENT' => 'client.dashboard',
            'COMPANY' => 'company.dashboard',
            'ADMIN' => 'admin.dashboard',
        };
    }

    private function redirectAuthenticatedUser(): RedirectResponse
    {
        $role = strtoupper((string) (Auth::user()->role ?? ''));
        if (in_array($role, [...self::STAKEHOLDER_ROLES, 'ADMIN'], true)) {
            return redirect()->route($this->dashboardRoute($role));
        }

        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    }
}
