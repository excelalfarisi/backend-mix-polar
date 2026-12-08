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
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class StudentAuthController extends Controller
{
    private const OTP_TTL_MINUTES = 10;
    private const OTP_MAX_ATTEMPTS = 5;

    public function showRegister(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('student.dashboard');
        }

        return view('auth.student-register');
    }

    public function register(Request $request): RedirectResponse
    {
        $this->assertStudentSchema();

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:180'],
            'student_number' => ['required', 'regex:/^[0-9]{8}$/', 'unique:students,student_number'],
            'email' => [
                'required', 'email', 'max:100',
                'regex:/^[A-Z0-9._%+-]+@(?:student\.)?polinela\.ac\.id$/i',
                'unique:users,email',
            ],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'terms' => ['accepted'],
        ], [
            'student_number.regex' => 'NPM harus terdiri dari 8 angka sesuai KTM.',
            'student_number.unique' => 'NPM tersebut sudah terdaftar di POLAR.',
            'email.regex' => 'Gunakan email kampus @polinela.ac.id atau @student.polinela.ac.id.',
            'email.unique' => 'Email kampus tersebut sudah terdaftar. Silakan masuk ke akun Anda.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'terms.accepted' => 'Anda harus menyetujui Ketentuan Layanan dan Kebijakan Privasi POLAR.',
        ]);

        $fullName = trim($validated['full_name']);
        $studentNumber = trim($validated['student_number']);
        $email = Str::lower(trim($validated['email']));
        $now = now();

        DB::transaction(function () use ($fullName, $studentNumber, $email, $validated, $now): void {
            $userValues = $this->onlyExistingColumns('users', [
                'full_name' => $fullName,
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'phone' => null,
                'role' => 'STUDENT',
                'email_verified_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $userId = (int) DB::table('users')->insertGetId($userValues, 'id_user');

            $studentValues = $this->onlyExistingColumns('students', [
                'id_user' => $userId,
                'student_number' => $studentNumber,
                'name' => $fullName,
                'phone' => null,
                'bio' => null,
                'profile_photo' => null,
                'cv_url' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('students')->insert($studentValues);
        });

        return redirect()->route('login.student')->with(
            'status',
            'Akun mahasiswa POLAR berhasil dibuat. Silakan masuk menggunakan email kampus dan kata sandi Anda.'
        );
    }

    public function showForgotEmail(): View
    {
        return view('auth.student-forgot-password');
    }

    public function sendEmailOtp(Request $request): RedirectResponse
    {
        $this->assertOtpTable();
        $validated = $request->validate([
            'email' => [
                'required', 'email', 'max:100',
                'regex:/^[A-Z0-9._%+-]+@(?:student\.)?polinela\.ac\.id$/i',
            ],
        ], [
            'email.regex' => 'Masukkan email kampus @polinela.ac.id atau @student.polinela.ac.id.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'polar-student-email-otp|'.sha1($email).'|'.$request->ip();
        $this->ensureOtpSendAllowed($throttleKey);
        RateLimiter::hit($throttleKey, 60);

        $user = DB::table('users as u')
            ->join('students as s', 's.id_user', '=', 'u.id_user')
            ->whereRaw('LOWER(u.email) = ?', [$email])
            ->whereRaw('UPPER(u.role) = ?', ['STUDENT'])
            ->first(['u.id_user', 'u.email']);

        $challenge = $this->createOtpChallenge(
            $user ? (int) $user->id_user : null,
            $email
        );

        if ($user) {
            try {
                Mail::raw(
                    "Kode OTP pemulihan akun mahasiswa POLAR Anda adalah {$challenge['code']}. Kode berlaku selama ".self::OTP_TTL_MINUTES." menit. Jangan bagikan kode ini kepada siapa pun.",
                    function ($message) use ($email): void {
                        $message->to($email)->subject('Kode OTP Pemulihan Akun Mahasiswa POLAR');
                    }
                );
            } catch (Throwable $exception) {
                $this->discardCurrentChallenge();
                report($exception);
                return back()->withInput()->withErrors([
                    'email' => 'Email belum dapat dikirim. Periksa konfigurasi SMTP aplikasi atau hubungi Helpdesk Polinela.',
                ]);
            }
        }

        return redirect()->route('student.password.otp')->with(
            'status',
            'Jika email tersebut terdaftar sebagai akun mahasiswa POLAR, kode verifikasi akan dikirim ke alamat email tersebut.'
        );
    }

    public function showOtp(): View|RedirectResponse
    {
        $challenge = $this->currentChallenge();
        if (! $challenge || Carbon::parse($challenge->expires_at)->isPast()) {
            $this->discardCurrentChallenge();

            return redirect()->route('student.password.request.email')->withErrors([
                'email' => 'Sesi OTP tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.',
            ]);
        }

        return view('auth.student-otp', [
            'destination' => $this->maskEmail((string) $challenge->destination),
            'showVerifiedModal' => session()->pull('student_otp_verified', false),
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
        if (! $challenge || ! $challenge->id_user || $challenge->verified_at || $challenge->consumed_at
            || Carbon::parse($challenge->expires_at)->isPast()) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Minta kode baru.']);
        }

        if ((int) $challenge->attempts >= self::OTP_MAX_ATTEMPTS) {
            $this->consumeChallenge((int) $challenge->id_student_password_otp);
            return redirect()->route('student.password.request.email')->withErrors([
                'email' => 'Batas percobaan OTP telah tercapai. Silakan mulai pemulihan kembali.',
            ]);
        }

        if (! Hash::check($request->string('otp')->toString(), (string) $challenge->code_hash)) {
            DB::table('student_password_otps')
                ->where('id_student_password_otp', $challenge->id_student_password_otp)
                ->increment('attempts');

            return back()->withErrors(['otp' => 'Kode OTP yang Anda masukkan tidak sesuai.']);
        }

        DB::table('student_password_otps')
            ->where('id_student_password_otp', $challenge->id_student_password_otp)
            ->update(['verified_at' => now(), 'updated_at' => now()]);

        session(['student_otp_verified' => true]);

        return redirect()->route('student.password.otp');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $challenge = $this->currentChallenge();
        if (! $challenge || ! $challenge->id_user || $challenge->consumed_at
            || $challenge->verified_at || Carbon::parse($challenge->expires_at)->isPast()) {
            return redirect()->route('student.password.request.email')->withErrors([
                'email' => 'Sesi pemulihan tidak tersedia. Silakan minta kode baru.',
            ]);
        }

        $throttleKey = 'polar-student-resend-otp|'.sha1((string) $challenge->challenge_key).'|'.$request->ip();
        $this->ensureOtpSendAllowed($throttleKey);
        RateLimiter::hit($throttleKey, 60);

        $code = $this->generateOtp();
        try {
            Mail::raw(
                "Kode OTP pemulihan akun mahasiswa POLAR Anda adalah {$code}. Kode berlaku selama ".self::OTP_TTL_MINUTES." menit. Jangan bagikan kode ini kepada siapa pun.",
                function ($message) use ($challenge): void {
                    $message->to($challenge->destination)->subject('Kode OTP Pemulihan Akun Mahasiswa POLAR');
                }
            );
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['otp' => 'Kode baru belum dapat dikirim. Periksa konfigurasi SMTP aplikasi.']);
        }

        DB::table('student_password_otps')
            ->where('id_student_password_otp', $challenge->id_student_password_otp)
            ->update([
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'verified_at' => null,
                'consumed_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        session()->forget('student_otp_verified');

        return back()->with('status', 'Kode verifikasi baru telah dikirim ke email kampus Anda.');
    }

    public function showResetPassword(): View|RedirectResponse
    {
        $challenge = $this->verifiedChallenge();
        if (! $challenge) {
            return redirect()->route('student.password.request.email')->withErrors([
                'email' => 'Verifikasi OTP diperlukan sebelum membuat kata sandi baru.',
            ]);
        }

        return view('auth.student-reset-password', [
            'passwordUpdated' => false,
            'destination' => $this->maskEmail((string) $challenge->destination),
        ]);
    }

    public function updatePassword(Request $request): View|RedirectResponse
    {
        $challenge = $this->verifiedChallenge();
        if (! $challenge) {
            return redirect()->route('student.password.request.email')->withErrors([
                'email' => 'Sesi verifikasi telah berakhir. Silakan ulangi pemulihan akun.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $destination = $this->maskEmail((string) $challenge->destination);

        DB::transaction(function () use ($challenge, $validated): void {
            $updated = DB::table('users')
                ->where('id_user', $challenge->id_user)
                ->whereRaw('UPPER(role) = ?', ['STUDENT'])
                ->update([
                    'password' => Hash::make($validated['password']),
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'password' => 'Akun mahasiswa tidak ditemukan. Silakan hubungi Helpdesk Polinela.',
                ]);
            }

            DB::table('student_password_otps')
                ->where('id_student_password_otp', $challenge->id_student_password_otp)
                ->update(['consumed_at' => now(), 'updated_at' => now()]);
        });

        session()->forget(['polar_student_otp_challenge', 'polar_student_otp_channel', 'student_otp_verified']);

        return view('auth.student-reset-password', [
            'passwordUpdated' => true,
            'destination' => $destination,
        ]);
    }

    private function assertStudentSchema(): void
    {
        abort_unless(Schema::hasTable('users') && Schema::hasTable('students'), 503,
            'Tabel users atau students belum tersedia pada database POLAR. Periksa koneksi database utama terlebih dahulu.');

        $required = [
            'users' => ['id_user', 'full_name', 'email', 'password', 'role'],
            'students' => ['id_user', 'student_number', 'name'],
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
        abort_unless(Schema::hasTable('student_password_otps'), 503,
            'Tabel OTP mahasiswa belum tersedia. Jalankan migration OTP mahasiswa terlebih dahulu.');
        $this->assertStudentSchema();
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
        DB::table('student_password_otps')->insert([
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
            'polar_student_otp_challenge' => $key,
            'polar_student_otp_channel' => 'email',
            'student_otp_verified' => false,
        ]);

        return ['code' => $code, 'challenge_key' => $key];
    }

    private function currentChallenge(): ?object
    {
        $key = session('polar_student_otp_challenge');
        if (! is_string($key) || $key === '' || ! Schema::hasTable('student_password_otps')) {
            return null;
        }

        return DB::table('student_password_otps')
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
        $key = session('polar_student_otp_challenge');
        if (is_string($key) && $key !== '' && Schema::hasTable('student_password_otps')) {
            DB::table('student_password_otps')
                ->where('challenge_key', $key)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now(), 'updated_at' => now()]);
        }

        session()->forget(['polar_student_otp_challenge', 'polar_student_otp_channel', 'student_otp_verified']);
    }

    private function consumeChallenge(int $id): void
    {
        DB::table('student_password_otps')
            ->where('id_student_password_otp', $id)
            ->update(['consumed_at' => now(), 'updated_at' => now()]);
        session()->forget(['polar_student_otp_challenge', 'polar_student_otp_channel', 'student_otp_verified']);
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
        if (! str_contains($email, '@')) {
            return 'email kampus terdaftar';
        }

        [$name, $domain] = explode('@', $email, 2);
        return mb_substr($name, 0, 1).str_repeat('*', max(3, mb_strlen($name) - 1)).'@'.$domain;
    }


}
