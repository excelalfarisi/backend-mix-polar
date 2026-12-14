<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    private const STUDENT_EMAIL_PATTERN = '/^[A-Z0-9._%+-]+@(?:student\.)?polinela\.ac\.id$/i';

    public function register(Request $request): JsonResponse
    {
        if (! $request->filled('full_name') && $request->filled('name')) {
            $request->merge(['full_name' => $request->input('name')]);
        }
        if (! $request->filled('password_confirmation') && $request->filled('password')) {
            $request->merge(['password_confirmation' => $request->input('password')]);
        }
        if (! $request->has('terms')) {
            $request->merge(['terms' => true]);
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:STUDENT,CLIENT,COMPANY,student,client,company'],
            'full_name' => ['required', 'string', 'min:2', 'max:180'],
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'confirmed', 'min:6'],
            'student_number' => ['required_if:role,STUDENT,student', 'nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company_name' => ['nullable', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:255'],
            'terms' => ['accepted'],
        ]);

        $role = strtoupper((string) $validated['role']);
        $email = Str::lower(trim($validated['email']));
        if ($role === 'COMPANY' && empty($validated['company_name'])) {
            $validated['company_name'] = $validated['full_name'];
        }
        if ($role === 'COMPANY' && empty($validated['address'])) {
            $validated['address'] = 'Bandar Lampung';
        }

        if ($role === 'STUDENT' && preg_match(self::STUDENT_EMAIL_PATTERN, $email) !== 1) {
            throw ValidationException::withMessages(['email' => 'Gunakan email kampus @polinela.ac.id atau @student.polinela.ac.id.']);
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => 'Email tersebut sudah terdaftar.']);
        }

        if ($role === 'STUDENT' && DB::table('students')->where('student_number', $validated['student_number'])->exists()) {
            throw ValidationException::withMessages(['student_number' => 'NPM tersebut sudah terdaftar.']);
        }

        $now = now();
        $userId = DB::transaction(function () use ($validated, $role, $email, $now): int {
            $userId = (int) DB::table('users')->insertGetId([
                'full_name' => trim($validated['full_name']),
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
                'role' => $role,
                'email_verified_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ], 'id_user');

            if ($role === 'STUDENT') {
                DB::table('students')->insert([
                    'id_user' => $userId,
                    'student_number' => $validated['student_number'],
                    'name' => trim($validated['full_name']),
                    'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } elseif ($role === 'CLIENT') {
                DB::table('clients')->insert([
                    'id_user' => $userId,
                    'client_name' => trim($validated['full_name']),
                    'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $companyId = (int) DB::table('companies')->insertGetId([
                    'id_user' => $userId,
                    'company_name' => trim($validated['company_name']),
                    'description' => 'Pendaftaran melalui mobile API. Menunggu persetujuan Admin POLAR.',
                    'address' => trim($validated['address']),
                    'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], 'id_company');

                if (Schema::hasTable('company_verifications')) {
                    $cvCols = Schema::getColumnListing('company_verifications');
                    DB::table('company_verifications')->insert(array_intersect_key([
                        'id_company' => $companyId,
                        'verification_status' => 'PENDING',
                        'verified_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], array_flip($cvCols)));
                }
            }

            return $userId;
        });

        $user = User::findOrFail($userId);
        $this->issueRegistrationOtp($email, $role);

        $message = $role === 'COMPANY'
            ? 'Pendaftaran perusahaan dikirim. Kode OTP verifikasi telah dikirim ke email Anda.'
            : 'Akun POLAR berhasil dibuat. Kode OTP verifikasi telah dikirim ke email Anda.';

        return $this->success($this->profilePayload($user), $message, 201);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $otp = trim($validated['otp']);
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Pengguna dengan email ini tidak ditemukan.'], 404);
        }

        $record = DB::table('registration_otps')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('consumed_at')
            ->orderByDesc('id_registration_otp')
            ->first();

        if (! $record || now()->greaterThan($record->expires_at)) {
            return response()->json(['success' => false, 'message' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa.'], 400);
        }

        if ((int) $record->attempts >= 5) {
            return response()->json(['success' => false, 'message' => 'Batas percobaan OTP terlampaui. Silakan kirim ulang kode baru.'], 429);
        }

        if (! Hash::check($otp, (string) $record->code_hash)) {
            DB::table('registration_otps')
                ->where('id_registration_otp', $record->id_registration_otp)
                ->update(['attempts' => (int) $record->attempts + 1, 'updated_at' => now()]);

            return response()->json(['success' => false, 'message' => 'Kode OTP salah.'], 400);
        }

        DB::transaction(function () use ($record, $user): void {
            DB::table('registration_otps')
                ->where('id_registration_otp', $record->id_registration_otp)
                ->update(['consumed_at' => now(), 'updated_at' => now()]);
            DB::table('users')
                ->where('id_user', $user->id_user)
                ->update(['email_verified_at' => now(), 'updated_at' => now()]);
        });

        return $this->success(['email' => $email], 'Verifikasi OTP berhasil.');
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Pengguna dengan email ini tidak ditemukan.'], 404);
        }

        $this->issueRegistrationOtp($email, strtoupper((string) $user->role));

        return $this->success(['email' => $email], 'Kode OTP baru telah dikirim ke email Anda.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Akun dengan alamat email tersebut tidak ditemukan.'], 404);
        }

        $this->issueResetOtp($email);

        return $this->success(['email' => $email], 'Kode OTP reset kata sandi telah dikirim ke email Anda.');
    }

    public function resendResetOtp(Request $request): JsonResponse
    {
        return $this->forgotPassword($request);
    }

    public function verifyResetOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $record || ! $record->created_at || now()->subMinutes(15)->greaterThan($record->created_at)) {
            return response()->json(['success' => false, 'message' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa.'], 400);
        }

        if (! Hash::check(trim($validated['otp']), (string) $record->token)) {
            return response()->json(['success' => false, 'message' => 'Kode OTP salah.'], 400);
        }

        return $this->success(['email' => $email], 'Kode OTP valid.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'otp' => ['required', 'string', 'size:6'],
            'new_password' => ['required', 'string', 'min:6', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        $record = DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $record || ! $record->created_at || now()->subMinutes(15)->greaterThan($record->created_at) || ! Hash::check(trim($validated['otp']), (string) $record->token)) {
            return response()->json(['success' => false, 'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'], 400);
        }

        DB::transaction(function () use ($user, $email, $validated): void {
            DB::table('users')->where('id_user', $user->id_user)->update([
                'password' => Hash::make($validated['new_password']),
                'updated_at' => now(),
            ]);
            DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->delete();
        });

        return $this->success(null, 'Kata sandi berhasil diperbarui.');
    }

    private function issueRegistrationOtp(string $email, string $role): void
    {
        $otp = (string) random_int(100000, 999999);
        DB::table('registration_otps')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now(), 'updated_at' => now()]);

        DB::table('registration_otps')->insert([
            'role' => $role,
            'email' => $email,
            'destination' => $email,
            'challenge_key' => Str::random(40),
            'code_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->sendOtpMail($email, "[POLAR] Kode OTP Pendaftaran: {$otp}", "Kode OTP verifikasi akun POLAR Anda adalah: {$otp}. Berlaku selama 10 menit.");
    }

    private function issueResetOtp(string $email): void
    {
        $otp = (string) random_int(100000, 999999);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($otp), 'created_at' => now()]
        );

        $this->sendOtpMail($email, "[POLAR] Kode OTP Reset Kata Sandi: {$otp}", "Kode OTP reset kata sandi akun POLAR Anda adalah: {$otp}. Berlaku selama 15 menit.");
    }

    private function sendOtpMail(string $to, string $subject, string $body): void
    {
        try {
            Mail::raw($body, function ($message) use ($to, $subject): void {
                $message->to($to)->subject($subject);
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $key = 'polar-api-login|'.sha1($email).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan masuk.']);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->getAuthPassword())) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $role = strtoupper((string) $user->role);
        $profileTable = match ($role) {
            'STUDENT' => 'students',
            'CLIENT' => 'clients',
            'COMPANY' => 'companies',
            'ADMIN' => 'admins',
            default => null,
        };

        if (! $profileTable || ! Schema::hasTable($profileTable)
            || ! DB::table($profileTable)->where('id_user', $user->id_user)->exists()) {
            throw ValidationException::withMessages(['email' => 'Profil akun POLAR belum tersedia.']);
        }

        if (Schema::hasColumn('users', 'account_status')) {
            $status = strtoupper((string) ($user->account_status ?? 'ACTIVE'));
            if ($status !== 'ACTIVE' || $user->deleted_at !== null) {
                throw ValidationException::withMessages(['email' => 'Akun POLAR tidak aktif atau diblokir.']);
            }
        }

        if ($role === 'STUDENT' && preg_match(self::STUDENT_EMAIL_PATTERN, $email) !== 1) {
            throw ValidationException::withMessages(['email' => 'Gunakan email kampus yang terdaftar.']);
        }

        if ($role === 'COMPANY' && Schema::hasTable('company_verifications')) {
            $companyId = DB::table('companies')->where('id_user', $user->id_user)->value('id_company');
            $verification = DB::table('company_verifications')->where('id_company', $companyId)->orderByDesc('id_verification')->first();
            if (! $verification || strtoupper((string) $verification->verification_status) !== 'APPROVED') {
                $status = strtoupper((string) ($verification->verification_status ?? ''));
                $message = $status === 'PENDING'
                    ? 'Pendaftaran perusahaan masih menunggu persetujuan Admin POLAR.'
                    : 'Akun perusahaan belum disetujui untuk masuk.';
                throw ValidationException::withMessages(['email' => $message]);
            }
        }

        RateLimiter::clear($key);
        $token = $user->createToken(trim((string) ($credentials['device_name'] ?? 'mobile-app')), ['api'])->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'profile' => $this->profilePayload($user),
        ], 'Login berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($this->profilePayload($request->user()), 'Profil pengguna');
    }

    public function refreshProfile(Request $request): JsonResponse
    {
        $user = $request->user()->fresh();

        return $this->success($this->profilePayload($user), 'Profil diperbarui');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->success(null, 'Logout berhasil');
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->success(null, 'Seluruh sesi berhasil dicabut');
    }

    private function profilePayload(User $user): array
    {
        $role = strtoupper((string) $user->role);
        $profile = match ($role) {
            'STUDENT' => DB::table('students')->where('id_user', $user->id_user)->first(),
            'CLIENT' => DB::table('clients')->where('id_user', $user->id_user)->first(),
            'COMPANY' => DB::table('companies')->where('id_user', $user->id_user)->first(),
            'ADMIN' => DB::table('admins')->where('id_user', $user->id_user)->first(),
            default => null,
        };

        return [
            'id_user' => (int) $user->id_user,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $role,
            'account_status' => $user->account_status ?? 'ACTIVE',
            'profile' => $profile,
        ];
    }
}
