<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class ClientAuthController extends Controller
{
    private const OTP_TTL_MINUTES = 10;
    private const OTP_MAX_ATTEMPTS = 5;

    public function showRegister(): View
    {
        return view('auth.client-register');
    }

    public function register(Request $request): RedirectResponse
    {
        $this->assertClientSchema();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()->symbols()],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'Email tersebut sudah terdaftar di POLAR. Silakan masuk menggunakan akun Anda.',
            'terms.accepted' => 'Anda harus menyetujui Ketentuan Layanan dan Kebijakan Privasi POLAR.',
        ]);

        $name = trim($validated['name']);
        $email = Str::lower(trim($validated['email']));
        $now = now();

        DB::transaction(function () use ($name, $email, $validated, $now): void {
            $userValues = $this->onlyExistingColumns('users', [
                'full_name' => $name,
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'phone' => null,
                'role' => 'CLIENT',
                'email_verified_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $userId = (int) DB::table('users')->insertGetId($userValues, 'id_user');

            $clientValues = $this->onlyExistingColumns('clients', [
                'id_user' => $userId,
                'client_name' => $name,
                'phone' => null,
                'profile_photo' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('clients')->insert($clientValues);
        });

        return redirect()->route('login.client')->with(
            'status',
            'Akun Klien berhasil dibuat. Silakan masuk menggunakan email dan kata sandi Anda.'
        );
    }

    public function showForgotEmail(): View
    {
        return view('auth.client-forgot-password', [
            'channel' => 'email',
            'pageTitle' => 'Pemulihan Akun Klien POLAR',
            'pageDescription' => 'Atur ulang kata sandi akun Klien Anda melalui email terdaftar untuk kembali mengelola proyek freelance dan rekrutmen talenta vokasi unggulan Politeknik Negeri Lampung.',
        ]);
    }

    public function sendEmailOtp(Request $request): RedirectResponse
    {
        $this->assertOtpTable();
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'polar-client-email-otp|'.sha1($email).'|'.$request->ip();
        $this->ensureOtpSendAllowed($throttleKey);
        RateLimiter::hit($throttleKey, 60);

        $user = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'CLIENT')
            ->first(['id_user', 'email']);

        if ($user && Schema::hasTable('clients')) {
            $profileExists = DB::table('clients')->where('id_user', $user->id_user)->exists();
            if (! $profileExists) {
                $user = null;
            }
        } else {
            $user = null;
        }

        $otp = $this->createOtpChallenge(
            $user ? (int) $user->id_user : null,
            $email
        );

        if ($user) {
            try {
                Mail::raw(
                    "Kode verifikasi pemulihan akun POLAR Anda adalah {$otp['code']}. Kode berlaku selama ".self::OTP_TTL_MINUTES." menit. Jangan bagikan kode ini kepada siapa pun.",
                    function ($message) use ($email): void {
                        $message->to($email)->subject('Kode OTP Pemulihan Akun Klien POLAR');
                    }
                );
            } catch (Throwable $exception) {
                $this->discardCurrentChallenge();
                report($exception);
                return back()->withInput()->withErrors([
                    'email' => 'Email belum dapat dikirim. Periksa konfigurasi SMTP aplikasi atau hubungi Pusat Bantuan.',
                ]);
            }
        }

        return redirect()->route('client.password.otp')->with(
            'status',
            'Jika email tersebut terdaftar sebagai akun Klien, kode verifikasi akan dikirim ke alamat email tersebut.'
        );
    }

    public function showOtp(): View|RedirectResponse
    {
        $challenge = $this->currentChallenge();
        if (! $challenge || Carbon::parse($challenge->expires_at)->isPast()) {
            $this->discardCurrentChallenge();
            return redirect()->route('client.password.request.email')->withErrors([
                'email' => 'Sesi OTP tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.',
            ]);
        }

        return view('auth.client-otp', [
            'channel' => 'email',
            'destination' => $this->maskEmail((string) $challenge->destination),
            'showVerifiedModal' => session()->pull('client_otp_verified', false),
            'statusMessage' => session('status'),
            'expiresAt' => $challenge->expires_at,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Masukkan kode OTP enam digit.',
            'otp.digits' => 'Kode OTP harus terdiri dari enam digit.',
        ]);

        $challenge = $this->currentChallenge();
        if (! $challenge || ! $challenge->id_user || $challenge->consumed_at
            || $challenge->verified_at || Carbon::parse($challenge->expires_at)->isPast()) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Minta kode baru.']);
        }

        if ((int) $challenge->attempts >= self::OTP_MAX_ATTEMPTS) {
            $this->consumeChallenge($challenge->id_client_password_otp);
            return redirect()->route('client.password.request.email')->withErrors([
                'email' => 'Batas percobaan OTP telah tercapai. Silakan mulai pemulihan kembali.',
            ]);
        }

        if (! Hash::check($request->string('otp')->toString(), (string) $challenge->code_hash)) {
            DB::table('client_password_otps')
                ->where('id_client_password_otp', $challenge->id_client_password_otp)
                ->increment('attempts');

            return back()->withErrors(['otp' => 'Kode OTP yang Anda masukkan tidak sesuai.']);
        }

        DB::table('client_password_otps')
            ->where('id_client_password_otp', $challenge->id_client_password_otp)
            ->update(['verified_at' => now(), 'updated_at' => now()]);

        session(['client_otp_verified' => true]);

        return redirect()->route('client.password.otp');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $challenge = $this->currentChallenge();
        if (! $challenge || ! $challenge->id_user || $challenge->consumed_at
            || Carbon::parse($challenge->expires_at)->isPast()) {
            $this->discardCurrentChallenge();
            return redirect()->route('client.password.request.email')->withErrors([
                'email' => 'Sesi pemulihan tidak tersedia. Silakan minta kode baru.',
            ]);
        }

        $throttleKey = 'polar-client-resend-otp|'.sha1((string) $challenge->challenge_key).'|'.$request->ip();
        $this->ensureOtpSendAllowed($throttleKey);
        RateLimiter::hit($throttleKey, 60);

        $code = $this->generateOtp();
        try {
            Mail::raw(
                "Kode verifikasi pemulihan akun POLAR Anda adalah {$code}. Kode berlaku selama ".self::OTP_TTL_MINUTES." menit. Jangan bagikan kode ini kepada siapa pun.",
                function ($message) use ($challenge): void {
                    $message->to($challenge->destination)->subject('Kode OTP Pemulihan Akun Klien POLAR');
                }
            );
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['otp' => 'Kode baru belum dapat dikirim. Periksa konfigurasi SMTP aplikasi.']);
        }

        DB::table('client_password_otps')
            ->where('id_client_password_otp', $challenge->id_client_password_otp)
            ->update([
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'verified_at' => null,
                'consumed_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        session()->forget('client_otp_verified');

        return back()->with('status', 'Kode verifikasi baru telah dikirim ke email terdaftar Anda.');
    }

    public function showResetPassword(): View|RedirectResponse
    {
        $challenge = $this->verifiedChallenge();
        if (! $challenge) {
            $this->discardCurrentChallenge();
            return redirect()->route('client.password.request.email')->withErrors([
                'email' => 'Verifikasi OTP diperlukan sebelum membuat kata sandi baru.',
            ]);
        }

        return view('auth.client-reset-password', [
            'passwordUpdated' => false,
            'destination' => $this->maskEmail((string) $challenge->destination),
        ]);
    }

    public function updatePassword(Request $request): View|RedirectResponse
    {
        $challenge = $this->verifiedChallenge();
        if (! $challenge) {
            $this->discardCurrentChallenge();
            return redirect()->route('client.password.request.email')->withErrors([
                'email' => 'Sesi verifikasi telah berakhir. Silakan ulangi pemulihan akun.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        DB::transaction(function () use ($challenge, $validated): void {
            DB::table('users')
                ->where('id_user', $challenge->id_user)
                ->where('role', 'CLIENT')
                ->update([
                    'password' => Hash::make($validated['password']),
                    'updated_at' => now(),
                ]);

            DB::table('client_password_otps')
                ->where('id_client_password_otp', $challenge->id_client_password_otp)
                ->update(['consumed_at' => now(), 'updated_at' => now()]);
        });

        session()->forget(['polar_client_otp_challenge', 'polar_client_otp_channel', 'client_otp_verified']);

        return view('auth.client-reset-password', [
            'passwordUpdated' => true,
            'destination' => $this->maskEmail((string) $challenge->destination),
        ]);
    }

    private function assertClientSchema(): void
    {
        abort_unless(Schema::hasTable('users') && Schema::hasTable('clients'), 503,
            'Tabel users atau clients belum tersedia pada database POLAR. Periksa koneksi database utama terlebih dahulu.');

        $required = [
            'users' => ['id_user', 'full_name', 'email', 'password', 'role'],
            'clients' => ['id_user', 'client_name'],
        ];

        foreach ($required as $table => $columns) {
            foreach ($columns as $column) {
                abort_unless(Schema::hasColumn($table, $column), 503,
                    "Kolom {$table}.{$column} belum tersedia pada database POLAR.");
            }
        }
    }

    private function assertOtpTable(): void
    {
        abort_unless(Schema::hasTable('client_password_otps'), 503,
            'Tabel OTP belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        $this->assertClientSchema();
    }

    private function onlyExistingColumns(string $table, array $values): array
    {
        $available = [];
        foreach ($values as $column => $value) {
            if (Schema::hasColumn($table, $column)) {
                $available[$column] = $value;
            }
        }

        return $available;
    }

    private function createOtpChallenge(?int $userId, string $destination): array
    {
        $this->discardCurrentChallenge();

        $key = Str::random(64);
        $code = $this->generateOtp();
        DB::table('client_password_otps')->insert([
            'id_user' => $userId,
            'channel' => 'email',
            'destination' => $destination,
            'challenge_key' => $key,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            'verified_at' => null,
            'consumed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session([
            'polar_client_otp_challenge' => $key,
            'polar_client_otp_channel' => 'email',
            'client_otp_verified' => false,
        ]);

        return ['code' => $code, 'challenge_key' => $key];
    }

    private function currentChallenge(): ?object
    {
        $key = session('polar_client_otp_challenge');
        if (! is_string($key) || $key === '' || ! Schema::hasTable('client_password_otps')) {
            return null;
        }

        return DB::table('client_password_otps')
            ->where('challenge_key', $key)
            ->where('channel', 'email')
            ->first();
    }

    private function verifiedChallenge(): ?object
    {
        $challenge = $this->currentChallenge();
        if (! $challenge || $challenge->channel !== 'email' || ! $challenge->id_user
            || ! $challenge->verified_at || $challenge->consumed_at
            || Carbon::parse($challenge->expires_at)->isPast()) {
            return null;
        }

        return $challenge;
    }

    private function discardCurrentChallenge(): void
    {
        $key = session('polar_client_otp_challenge');
        if (is_string($key) && $key !== '' && Schema::hasTable('client_password_otps')) {
            DB::table('client_password_otps')
                ->where('challenge_key', $key)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now(), 'updated_at' => now()]);
        }

        session()->forget(['polar_client_otp_challenge', 'polar_client_otp_channel', 'client_otp_verified']);
    }

    private function consumeChallenge(int $id): void
    {
        DB::table('client_password_otps')->where('id_client_password_otp', $id)
            ->update(['consumed_at' => now(), 'updated_at' => now()]);
        session()->forget(['polar_client_otp_challenge', 'polar_client_otp_channel', 'client_otp_verified']);
    }

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function ensureOtpSendAllowed(string $key): void
    {
        if (RateLimiter::tooManyAttempts($key, 3)) {
            abort(429, 'Terlalu banyak permintaan kode. Silakan tunggu satu menit sebelum mencoba kembali.');
        }
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) return 'email terdaftar';
        [$name, $domain] = explode('@', $email, 2);
        $visible = mb_substr($name, 0, 1);
        return $visible.str_repeat('*', max(3, mb_strlen($name) - 1)).'@'.$domain;
    }


}
