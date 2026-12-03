<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CompanyAuthController extends Controller
{
    private const OTP_TTL_MINUTES = 10;
    private const OTP_MAX_ATTEMPTS = 5;

    public function showRegister(): View
    {
        return view('auth.company-register');
    }

    /**
     * Create the company account immediately, then leave it pending admin review.
     * No registration OTP or SMTP delivery is required. Company access remains
     * blocked by PortalLoginController until company_verifications is APPROVED.
     */
    public function register(Request $request): RedirectResponse
    {
        $this->assertCompanySchema();

        $validated = $request->validate([
            'pic_name' => ['required', 'string', 'max:150'],
            'company_name' => ['required', 'string', 'max:180'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+().\\s-]{8,40}$/'],
            'address' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'industry_sector' => ['required', 'string', 'max:150'],
            'ownership_type' => ['required', 'in:SWASTA,UMKM,BUMN,INSTANSI'],
            'nib' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Anda harus menyetujui Ketentuan Layanan dan Kebijakan Privasi POLAR.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'phone.regex' => 'Masukkan nomor telepon PIC yang valid.',
            'email.required' => 'Masukkan email aktif PIC. Gmail pribadi maupun email institusi boleh digunakan.',
            'email.email' => 'Format email tidak valid. Gunakan Gmail pribadi atau alamat email aktif lainnya.',
            'email.max' => 'Alamat email maksimal 100 karakter.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $companyName = trim($validated['company_name']);
        $picName = trim($validated['pic_name']);

        if (DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()->withInput()->withErrors([
                'email' => 'Email ini sudah terdaftar. Silakan masuk atau hubungi Pusat Bantuan.',
            ]);
        }

        try {
            $result = DB::transaction(function () use ($validated, $email, $companyName, $picName): array {
            // Recheck under transaction to avoid duplicate registrations racing each other.
            $existingUser = DB::table('users')
                ->whereRaw('LOWER(email) = ?', [$email])
                ->lockForUpdate()
                ->first(['id_user']);

            if ($existingUser) {
                throw new RuntimeException('Email ini sudah terdaftar. Silakan masuk atau hubungi Pusat Bantuan.');
            }

            $now = now();
            $phone = trim($validated['phone']);
            $userId = (int) DB::table('users')->insertGetId($this->onlyColumns('users', [
                'full_name' => $picName,
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'phone' => $phone,
                'role' => 'COMPANY',
                // Registration does not verify email. Admin approval is the access gate.
                'email_verified_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]), 'id_user');

            $companyId = (int) DB::table('companies')->insertGetId($this->onlyColumns('companies', [
                'id_user' => $userId,
                'company_name' => $companyName,
                'description' => 'Pendaftaran mitra baru melalui Portal POLAR. Menunggu pemeriksaan dan persetujuan Admin POLAR.',
                'address' => trim($validated['address']),
                'phone' => $phone,
                'website' => trim((string) ($validated['website'] ?? '')) ?: null,
                'logo' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]), 'id_company');

            DB::table('company_verifications')->insert($this->onlyColumns('company_verifications', [
                'id_company' => $companyId,
                'verification_status' => 'PENDING',
                'document_url' => null,
                'verified_at' => null,
                'rejection_reason' => null,
            ]));

            if (Schema::hasTable('company_profile_details')) {
                DB::table('company_profile_details')->insert($this->onlyColumns('company_profile_details', [
                    'id_company' => $companyId,
                    'industry_sector' => trim($validated['industry_sector']),
                    'ownership_type' => $validated['ownership_type'],
                    // Login email is a PIC contact, not automatically an official HR email.
                    'official_hr_email' => null,
                    'official_hr_phone' => $phone,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            if (Schema::hasTable('company_account_profiles')) {
                DB::table('company_account_profiles')->insert($this->onlyColumns('company_account_profiles', [
                    'id_company' => $companyId,
                    'id_user' => $userId,
                    'whatsapp_number' => $phone,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            $nib = trim((string) ($validated['nib'] ?? ''));
            if ($nib !== '' && Schema::hasTable('company_legal_documents')) {
                DB::table('company_legal_documents')->insert($this->onlyColumns('company_legal_documents', [
                    'id_company' => $companyId,
                    'document_type' => 'NIB',
                    'document_number' => $nib,
                    'verification_status' => 'PENDING',
                    'valid_until' => null,
                    'document_url' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            return [
                'id_user' => $userId,
                'id_company' => $companyId,
                'company_name' => $companyName,
                'email' => $email,
            ];
            });
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors([
                'email' => $exception->getMessage(),
            ]);
        }

        // Persist an in-app notification for admins. No registration email is sent.
        $this->notifyAdminsOfApplication(
            $result['id_user'],
            $result['id_company'],
            $result['company_name'],
            $result['email']
        );

        return redirect()->route('login.company')->with(
            'status',
            'Pendaftaran perusahaan berhasil dikirim. Akun Anda berstatus MENUNGGU PERSETUJUAN ADMIN POLAR. Silakan masuk setelah Admin menyetujui pendaftaran.'
        );
    }

    public function showRegistrationOtp(): View|RedirectResponse
    {
        $success = session()->pull('company_registration_success');
        if (is_array($success)) {
            return view('auth.company-registration-otp', [
                'success' => $success,
                'destination' => $this->maskEmail((string) ($success['email'] ?? '')),
                'challenge' => null,
            ]);
        }

        $challenge = $this->currentChallenge('REGISTRATION');
        if (! $challenge || $challenge->consumed_at || Carbon::parse($challenge->expires_at)->isPast()) {
            $this->clearChallengeSession();
            return redirect()->route('register.company')->withErrors([
                'email' => 'Sesi pendaftaran atau kode OTP sudah berakhir. Silakan isi formulir kembali.',
            ]);
        }

        return view('auth.company-registration-otp', [
            'success' => null,
            'destination' => $this->maskEmail((string) $challenge->destination),
            'challenge' => $challenge,
        ]);
    }

    public function verifyRegistrationOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate(['otp' => ['required', 'digits:6']], [
            'otp.required' => 'Masukkan kode OTP enam digit dari email perusahaan.',
            'otp.digits' => 'Kode OTP harus terdiri dari enam digit.',
        ]);

        $challenge = $this->currentChallenge('REGISTRATION');
        if (! $challenge || $challenge->consumed_at || $challenge->verified_at
            || Carbon::parse($challenge->expires_at)->isPast()) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Silakan minta kode baru.']);
        }

        if ((int) $challenge->attempts >= self::OTP_MAX_ATTEMPTS) {
            $this->consumeChallenge((int) $challenge->id_company_auth_otp);
            return redirect()->route('register.company')->withErrors([
                'email' => 'Batas percobaan OTP tercapai. Silakan mulai pendaftaran kembali.',
            ]);
        }

        if (! Hash::check($validated['otp'], (string) $challenge->code_hash)) {
            DB::table('company_auth_otps')->where('id_company_auth_otp', $challenge->id_company_auth_otp)->increment('attempts');
            return back()->withErrors(['otp' => 'Kode verifikasi yang Anda masukkan tidak sesuai.']);
        }

        $payload = json_decode((string) $challenge->payload, true);
        abort_unless(is_array($payload) && ! empty($payload['email']) && ! empty($payload['password_hash']), 422,
            'Data pendaftaran tidak lengkap. Silakan ulangi pendaftaran.');

        $result = DB::transaction(function () use ($challenge, $payload): array {
            $existingUser = DB::table('users')->whereRaw('LOWER(email) = ?', [Str::lower($payload['email'])])->lockForUpdate()->first(['id_user']);
            if ($existingUser) {
                throw new RuntimeException('Email sudah dipakai akun POLAR lain. Silakan hubungi Pusat Bantuan.');
            }

            $now = now();
            $userId = (int) DB::table('users')->insertGetId($this->onlyColumns('users', [
                'full_name' => $payload['pic_name'],
                'email' => $payload['email'],
                'password' => $payload['password_hash'],
                'phone' => $payload['phone'],
                'role' => 'COMPANY',
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]), 'id_user');

            $companyId = (int) DB::table('companies')->insertGetId($this->onlyColumns('companies', [
                'id_user' => $userId,
                'company_name' => $payload['company_name'],
                'description' => 'Pendaftaran mitra baru melalui Portal POLAR. Menunggu pemeriksaan dan persetujuan Admin POLAR.',
                'address' => $payload['address'],
                'phone' => $payload['phone'],
                'website' => $payload['website'] !== '' ? $payload['website'] : null,
                'logo' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]), 'id_company');

            DB::table('company_verifications')->insert($this->onlyColumns('company_verifications', [
                'id_company' => $companyId,
                'verification_status' => 'PENDING',
                'document_url' => null,
                'verified_at' => null,
                'rejection_reason' => null,
            ]));

            if (Schema::hasTable('company_profile_details')) {
                DB::table('company_profile_details')->insert($this->onlyColumns('company_profile_details', [
                    'id_company' => $companyId,
                    'industry_sector' => $payload['industry_sector'],
                    'ownership_type' => $payload['ownership_type'],
                    'official_hr_email' => null, // Email login PIC (termasuk Gmail) bukan otomatis email HR resmi perusahaan.
                    'official_hr_phone' => $payload['phone'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            if (Schema::hasTable('company_account_profiles')) {
                DB::table('company_account_profiles')->insert($this->onlyColumns('company_account_profiles', [
                    'id_company' => $companyId,
                    'id_user' => $userId,
                    'whatsapp_number' => $payload['phone'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            if ($payload['nib'] !== '' && Schema::hasTable('company_legal_documents')) {
                DB::table('company_legal_documents')->insert($this->onlyColumns('company_legal_documents', [
                    'id_company' => $companyId,
                    'document_type' => 'NIB',
                    'document_number' => $payload['nib'],
                    'verification_status' => 'PENDING',
                    'valid_until' => null,
                    'document_url' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            DB::table('company_auth_otps')
                ->where('id_company_auth_otp', $challenge->id_company_auth_otp)
                ->update([
                    'id_user' => $userId,
                    'company_id' => $companyId,
                    'verified_at' => $now,
                    'consumed_at' => $now,
                    'payload' => null,
                    'updated_at' => $now,
                ]);

            return [
                'id_user' => $userId,
                'id_company' => $companyId,
                'company_name' => $payload['company_name'],
                'email' => $payload['email'],
            ];
        });

        $this->notifyAdminsOfApplication($result['id_user'], $result['id_company'], $result['company_name'], $result['email']);
        $notificationSent = $this->notifyApplicantPendingReview($result['email'], $result['company_name']);
        $this->clearChallengeSession();
        session(['company_registration_success' => [
            'company_name' => $result['company_name'],
            'email' => $result['email'],
            'notification_sent' => $notificationSent,
        ]]);

        return redirect()->route('company.registration.otp');
    }

    public function resendRegistrationOtp(Request $request): RedirectResponse
    {
        $challenge = $this->currentChallenge('REGISTRATION');
        if (! $challenge || $challenge->consumed_at || $challenge->verified_at || ! $challenge->payload) {
            return redirect()->route('register.company')->withErrors(['email' => 'Sesi pendaftaran tidak tersedia. Silakan isi formulir kembali.']);
        }

        $this->checkSendLimit('polar-company-registration-resend|'.$challenge->challenge_key.'|'.$request->ip());
        $code = $this->generateOtp();
        try {
            $this->sendOtpEmail(
                (string) $challenge->destination,
                $code,
                'Kode OTP Pendaftaran Mitra POLAR',
                "Kode OTP pendaftaran mitra POLAR Anda adalah {$code}. Kode berlaku selama ".self::OTP_TTL_MINUTES." menit. Jangan bagikan kode ini kepada siapa pun."
            );
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['otp' => 'Kode OTP baru belum dapat dikirim. Periksa konfigurasi SMTP.']);
        }

        DB::table('company_auth_otps')->where('id_company_auth_otp', $challenge->id_company_auth_otp)->update([
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            'updated_at' => now(),
        ]);
        RateLimiter::hit('polar-company-registration-resend|'.$challenge->challenge_key.'|'.$request->ip(), 60);

        return back()->with('status', 'Kode verifikasi baru telah dikirim ke email PIC perusahaan.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.company-forgot-password');
    }

    public function sendPasswordOtp(Request $request): RedirectResponse
    {
        $this->assertAuthOtpTable();
        $validated = $request->validate(['email' => ['required', 'email', 'max:100']], [
            'email.required' => 'Masukkan email akun PIC yang digunakan saat mendaftar. Gmail pribadi boleh digunakan.',
            'email.email' => 'Format email tidak valid. Masukkan Gmail atau alamat email aktif lainnya.',
        ]);
        $email = Str::lower(trim($validated['email']));
        $this->checkSendLimit('polar-company-password-otp|'.sha1($email).'|'.$request->ip());

        $user = DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->where('role', 'COMPANY')->first(['id_user', 'email']);
        if ($user && Schema::hasTable('companies')) {
            $hasCompany = DB::table('companies')->where('id_user', $user->id_user)->exists();
            if (! $hasCompany) $user = null;
        } else {
            $user = null;
        }

        $challenge = $this->createChallenge('PASSWORD_RESET', $user ? (int) $user->id_user : null, $email, null);
        if ($user) {
            try {
                $this->sendOtpEmail(
                    $email,
                    $challenge['code'],
                    'Kode OTP Pemulihan Kata Sandi Perusahaan POLAR',
                    "Kode verifikasi untuk pemulihan kata sandi akun perusahaan POLAR Anda adalah {$challenge['code']}. Kode berlaku selama ".self::OTP_TTL_MINUTES." menit. Jangan bagikan kode ini kepada siapa pun."
                );
            } catch (Throwable $exception) {
                $this->consumeChallenge($challenge['id']);
                report($exception);
                return back()->withInput()->withErrors(['email' => 'Email OTP belum dapat dikirim. Periksa konfigurasi SMTP atau hubungi Pusat Bantuan.']);
            }
        }

        RateLimiter::hit('polar-company-password-otp|'.sha1($email).'|'.$request->ip(), 60);
        return redirect()->route('company.password.otp')->with('status', 'Jika email tersebut terdaftar sebagai akun Perusahaan, kode OTP akan dikirim ke alamat tersebut.');
    }

    public function showPasswordOtp(): View|RedirectResponse
    {
        $challenge = $this->currentChallenge('PASSWORD_RESET');
        if (! $challenge || $challenge->consumed_at || Carbon::parse($challenge->expires_at)->isPast()) {
            $this->clearChallengeSession();
            return redirect()->route('company.password.request')->withErrors(['email' => 'Sesi OTP tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.']);
        }

        return view('auth.company-otp', [
            'purpose' => 'PASSWORD_RESET',
            'destination' => $this->maskEmail((string) $challenge->destination),
            'status' => session('status'),
        ]);
    }

    public function verifyPasswordOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate(['otp' => ['required', 'digits:6']]);
        $challenge = $this->currentChallenge('PASSWORD_RESET');
        if (! $challenge || ! $challenge->id_user || $challenge->consumed_at || $challenge->verified_at
            || Carbon::parse($challenge->expires_at)->isPast()) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);
        }

        if ((int) $challenge->attempts >= self::OTP_MAX_ATTEMPTS) {
            $this->consumeChallenge((int) $challenge->id_company_auth_otp);
            return redirect()->route('company.password.request')->withErrors(['email' => 'Batas percobaan OTP tercapai. Silakan minta kode baru.']);
        }

        if (! Hash::check($validated['otp'], (string) $challenge->code_hash)) {
            DB::table('company_auth_otps')->where('id_company_auth_otp', $challenge->id_company_auth_otp)->increment('attempts');
            return back()->withErrors(['otp' => 'Kode OTP yang Anda masukkan tidak sesuai.']);
        }

        DB::table('company_auth_otps')->where('id_company_auth_otp', $challenge->id_company_auth_otp)->update([
            'verified_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('company.password.reset');
    }

    public function resendPasswordOtp(Request $request): RedirectResponse
    {
        $challenge = $this->currentChallenge('PASSWORD_RESET');
        if (! $challenge || ! $challenge->id_user || $challenge->consumed_at || Carbon::parse($challenge->expires_at)->isPast()) {
            return redirect()->route('company.password.request')->withErrors(['email' => 'Sesi pemulihan tidak tersedia. Silakan minta kode baru.']);
        }

        $this->checkSendLimit('polar-company-password-resend|'.$challenge->challenge_key.'|'.$request->ip());
        $code = $this->generateOtp();
        try {
            $this->sendOtpEmail(
                (string) $challenge->destination,
                $code,
                'Kode OTP Pemulihan Kata Sandi Perusahaan POLAR',
                "Kode OTP baru untuk pemulihan akun perusahaan POLAR Anda adalah {$code}. Kode berlaku selama ".self::OTP_TTL_MINUTES." menit."
            );
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['otp' => 'Kode baru belum dapat dikirim. Periksa konfigurasi SMTP.']);
        }

        DB::table('company_auth_otps')->where('id_company_auth_otp', $challenge->id_company_auth_otp)->update([
            'code_hash' => Hash::make($code), 'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES), 'verified_at' => null, 'updated_at' => now(),
        ]);
        RateLimiter::hit('polar-company-password-resend|'.$challenge->challenge_key.'|'.$request->ip(), 60);

        return back()->with('status', 'Kode OTP baru telah dikirim ke email perusahaan Anda.');
    }

    public function showResetPassword(): View|RedirectResponse
    {
        $success = session()->pull('company_password_reset_success');
        if (is_array($success)) {
            return view('auth.company-reset-password', ['success' => $success, 'destination' => $this->maskEmail((string) ($success['email'] ?? ''))]);
        }

        $challenge = $this->verifiedPasswordChallenge();
        if (! $challenge) {
            return redirect()->route('company.password.request')->withErrors(['email' => 'Verifikasi OTP diperlukan sebelum memperbarui kata sandi.']);
        }

        return view('auth.company-reset-password', [
            'success' => null,
            'destination' => $this->maskEmail((string) $challenge->destination),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $challenge = $this->verifiedPasswordChallenge();
        if (! $challenge) {
            return redirect()->route('company.password.request')->withErrors(['email' => 'Sesi verifikasi telah berakhir. Silakan ulangi pemulihan akun.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], ['password.confirmed' => 'Konfirmasi kata sandi tidak sama.']);

        DB::transaction(function () use ($challenge, $validated): void {
            DB::table('users')->where('id_user', $challenge->id_user)->where('role', 'COMPANY')->update([
                'password' => Hash::make($validated['password']), 'updated_at' => now(),
            ]);
            DB::table('company_auth_otps')->where('id_company_auth_otp', $challenge->id_company_auth_otp)->update([
                'consumed_at' => now(), 'updated_at' => now(),
            ]);
        });

        $this->clearChallengeSession();
        session(['company_password_reset_success' => ['email' => (string) $challenge->destination]]);
        return redirect()->route('company.password.reset');
    }

    private function assertCompanySchema(): void
    {
        $required = [
            'users' => ['id_user', 'full_name', 'email', 'password', 'role'],
            'companies' => ['id_company', 'id_user', 'company_name'],
            'company_verifications' => ['id_verification', 'id_company', 'verification_status'],
        ];

        foreach ($required as $table => $columns) {
            abort_unless(Schema::hasTable($table), 503, "Tabel {$table} belum tersedia pada database POLAR.");
            foreach ($columns as $column) {
                abort_unless(Schema::hasColumn($table, $column), 503, "Kolom {$table}.{$column} belum tersedia pada database POLAR.");
            }
        }
    }

    private function assertAuthOtpTable(): void
    {
        abort_unless(Schema::hasTable('company_auth_otps'), 503,
            'Tabel OTP perusahaan belum tersedia. Jalankan migration company_auth_otps terlebih dahulu.');
    }

    private function createChallenge(string $purpose, ?int $userId, string $destination, ?array $payload): array
    {
        $this->assertAuthOtpTable();
        $this->clearChallengeSession();
        $key = Str::random(64);
        $code = $this->generateOtp();
        $id = DB::table('company_auth_otps')->insertGetId([
            'id_user' => $userId,
            'purpose' => $purpose,
            'channel' => 'EMAIL',
            'destination' => $destination,
            'challenge_key' => $key,
            'payload' => $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            'verified_at' => null,
            'consumed_at' => null,
            'company_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_company_auth_otp');

        session([
            'polar_company_auth_challenge' => $key,
            'polar_company_auth_purpose' => $purpose,
        ]);

        return ['id' => (int) $id, 'code' => $code, 'key' => $key];
    }

    private function currentChallenge(string $purpose): ?object
    {
        $key = session('polar_company_auth_challenge');
        if (! is_string($key) || $key === '' || session('polar_company_auth_purpose') !== $purpose
            || ! Schema::hasTable('company_auth_otps')) {
            return null;
        }

        return DB::table('company_auth_otps')->where('challenge_key', $key)->where('purpose', $purpose)->first();
    }

    private function verifiedPasswordChallenge(): ?object
    {
        $challenge = $this->currentChallenge('PASSWORD_RESET');
        if (! $challenge || ! $challenge->id_user || ! $challenge->verified_at || $challenge->consumed_at
            || Carbon::parse($challenge->expires_at)->isPast()) {
            return null;
        }
        return $challenge;
    }

    private function consumeChallenge(int $id): void
    {
        DB::table('company_auth_otps')->where('id_company_auth_otp', $id)->update([
            'consumed_at' => now(), 'updated_at' => now(),
        ]);
        $this->clearChallengeSession();
    }

    private function clearChallengeSession(): void
    {
        session()->forget(['polar_company_auth_challenge', 'polar_company_auth_purpose']);
    }

    private function onlyColumns(string $table, array $values): array
    {
        $available = array_flip(Schema::getColumnListing($table));
        return array_intersect_key($values, $available);
    }

    private function sendOtpEmail(string $email, string $code, string $subject, string $body): void
    {
        Mail::raw($body, function ($message) use ($email, $subject): void {
            $message->to($email)->subject($subject);
        });
    }

    private function notifyApplicantPendingReview(string $email, string $companyName): bool
    {
        try {
            Mail::raw(
                "Email PIC perusahaan {$companyName} telah berhasil diverifikasi. Permohonan akun telah diteruskan kepada Admin POLAR dan saat ini berstatus MENUNGGU VERIFIKASI. Anda akan menerima email kembali setelah Admin menyelesaikan pemeriksaan. Akun belum dapat digunakan untuk masuk sebelum disetujui.",
                function ($message) use ($email): void {
                    $message->to($email)->subject('Permohonan Mitra POLAR Diterima — Menunggu Verifikasi Admin');
                }
            );
            return true;
        } catch (Throwable $exception) {
            report($exception);
            return false;
        }
    }

    private function notifyAdminsOfApplication(int $userId, int $companyId, string $companyName, string $email): void
    {
        $message = "Pendaftaran perusahaan baru menunggu pemeriksaan: {$companyName}. PIC: {$email}. ID Perusahaan: {$companyId}. Buka Admin POLAR > Mitra Perusahaan untuk memeriksa data dan mengambil keputusan.";

        if (Schema::hasTable('notifications')) {
            try {
                $columns = Schema::getColumnListing('notifications');
                $adminIds = DB::table('users')->where('role', 'ADMIN')->pluck('id_user');
                foreach ($adminIds as $adminId) {
                    $notification = array_intersect_key([
                        'id_user' => (int) $adminId,
                        'title' => 'Pendaftaran mitra perusahaan baru',
                        'message' => $message,
                        'type' => 'COMPANY_REGISTRATION_PENDING',
                        'is_read' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ], array_flip($columns));
                    if (isset($notification['id_user'], $notification['title'], $notification['message'])) {
                        DB::table('notifications')->insert($notification);
                    }
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        // Admins are notified in-app above. Registration intentionally does not send email.

    }

    private function checkSendLimit(string $key): void
    {
        if (RateLimiter::tooManyAttempts($key, 3)) {
            abort(429, 'Terlalu banyak permintaan kode OTP. Silakan tunggu satu menit sebelum mencoba kembali.');
        }
    }

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) return 'email perusahaan terdaftar';
        [$name, $domain] = explode('@', $email, 2);
        return mb_substr($name, 0, 1).str_repeat('*', max(3, mb_strlen($name) - 1)).'@'.$domain;
    }
}
