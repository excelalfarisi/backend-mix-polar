<?php

namespace App\Livewire\Company;

use App\Support\CompanyAccountPhoto;
use App\Livewire\Concerns\ManagesStakeholderFinancialAccounts;
use App\Support\CompanyLogoUrl;
use App\Support\StudentProfilePhoto;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Module extends Component
{
    use WithFileUploads;
    use ManagesStakeholderFinancialAccounts;

    public string $section = '';
    public string $search = '';

    // Manajemen lowongan
    public string $jobTab = 'all';
    public string $jobScheme = 'all';
    public string $jobMajor = 'all';
    public string $jobSort = 'newest';

    // Pencarian talenta
    public string $talentProgram = 'all';
    public string $talentSemester = 'all';
    public string $talentLocation = 'all';
    public string $talentConversion = 'all';
    public string $talentView = 'all';
    public array $talentSkills = [];
    public int $talentPage = 1;

    // Pesan
    public string $chatFilter = 'all';

    // Notifikasi perusahaan
    public string $notificationFilter = 'all';

    // Profil perusahaan
    public string $profileTab = 'company';
    public string $profileName = '';
    public string $profileDescription = '';
    public string $profileAddress = '';
    public string $profilePhone = '';
    public string $profileWebsite = '';
    public string $picName = '';
    public string $picEmail = '';
    public string $picPhone = '';
    public string $industrySector = '';
    public string $ownershipType = '';
    public string $operationalArea = '';
    public string $officialHrEmail = '';
    public string $officialHrPhone = '';
    public string $accountPicName = '';
    public string $accountEmail = '';
    public string $accountPhone = '';
    public string $accountWhatsapp = '';
    public string $accountTitle = '';
    public string $accountDepartment = '';
    public string $accountLinkedin = '';
    public $picPhotoUpload = null;
    public $companyLogoUpload = null;
    public string $collaboratorEmail = '';
    public string $collaboratorTitle = '';
    public string $collaboratorPermission = 'REVIEW_ONLY';
    public bool $notifyEmailDigest = true;
    public bool $notifyBrowserPush = true;
    public bool $notifyCalendarSync = false;
    public string $currentPassword = '';
    public string $newPassword = '';
    public string $newPasswordConfirmation = '';
    public string $twoFactorSetupSecret = '';
    public string $twoFactorSetupUri = '';
    public string $verificationCode = '';
    public string $disableTwoFactorPassword = '';
    public array $twoFactorRecoveryCodes = [];
    public string $securityNotice = '';
    public string $securityNoticeType = 'success';
    public $coverUpload = null;

    // Pusat laporan
    public string $reportFilter = 'all';
    public bool $showReportForm = false;
    public ?int $expandedReportId = null;
    public string $reportCategory = 'Kendala Akademik & SiAKAD';
    public string $reportSubject = '';
    public string $reportChronology = '';
    public string $reportImpact = '';
    public ?int $reportStudentId = null;
    public ?int $reportJobId = null;
    public $reportAttachment = null;
    public bool $reportAcknowledged = false;
    public bool $reportSubmitted = false;
    public array $submittedReport = [];

    public string $notice = '';

    private ?int $companyId = null;
    private ?int $companyUserId = null;
    private array $companyData = [];

    private const PAGE_META = [
        'lowongan' => ['active' => 'jobs', 'title' => 'Manajemen Lowongan'],
        'talenta' => ['active' => 'talent', 'title' => 'Pencarian Talenta'],
        'pesan' => ['active' => 'messages', 'title' => 'Chat / Pesan'],
        'notifikasi' => ['active' => 'notifications', 'title' => 'Notifikasi'],
        'profil' => ['active' => 'profile', 'title' => 'Profil Perusahaan'],
        'bantuan' => ['active' => 'support', 'title' => 'Pusat Bantuan & Laporan'],
    ];

    public function mount(string $section): void
    {
        abort_unless(isset(self::PAGE_META[$section]), 404);
        $this->section = $section;
        $this->resolveCompany();
        $this->fillProfileForm();
        if ($this->section === 'profil') $this->fillAccountForm();
    }

    private function currentCompanyUserId(): ?int
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403, 'Halaman ini hanya untuk akun perusahaan.');
            return (int) ($user->id_user ?? $user->getAuthIdentifier());
        }

        if (app()->environment('local')) {
            $id = DB::table('users')
                ->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))
                ->where('role', 'COMPANY')
                ->value('id_user');

            return $id ? (int) $id : null;
        }

        return null;
    }

    private function resolveCompany(): void
    {
        abort_unless(Schema::hasTable('companies') && Schema::hasTable('users'), 503, 'Data perusahaan belum tersedia.');

        $userId = $this->currentCompanyUserId();
        abort_unless($userId, 403, 'Silakan masuk menggunakan akun perusahaan.');

        $companySelect = [
                'c.id_company', 'c.id_user', 'c.company_name', 'c.description', 'c.address',
                'c.phone', 'c.website', 'c.logo', 'c.updated_at', 'u.full_name as pic_name',
                'u.email as pic_email', 'u.phone as pic_phone',
            ];
        if (Schema::hasColumn('companies', 'cover_image')) $companySelect[] = 'c.cover_image';
        $company = DB::table('companies as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)
            ->first($companySelect);

        abort_unless($company, 403, 'Profil perusahaan untuk akun ini belum terdaftar.');

        $verification = Schema::hasTable('company_verifications')
            ? DB::table('company_verifications')->where('id_company', $company->id_company)->orderByDesc('id_verification')->first(['verification_status', 'verified_at', 'rejection_reason'])
            : null;
        $profile = Schema::hasTable('company_profile_details')
            ? DB::table('company_profile_details')->where('id_company', $company->id_company)->first()
            : null;

        $this->companyId = (int) $company->id_company;
        $this->companyUserId = (int) $userId;
        $picPhotoPath = Schema::hasTable('company_account_profiles')
            ? DB::table('company_account_profiles')->where('id_company', $this->companyId)->where('id_user', $this->companyUserId)->value('profile_photo')
            : null;
        $this->companyData = [
            'id' => $this->companyId,
            'user_id' => $this->companyUserId,
            'name' => (string) $company->company_name,
            'description' => (string) ($company->description ?? ''),
            'address' => (string) ($company->address ?? ''),
            'phone' => (string) ($company->phone ?? ''),
            'website' => (string) ($company->website ?? ''),
            'logo' => $company->logo,
            'logo_url' => CompanyLogoUrl::make($company->logo ?? null, $this->companyId, $company->updated_at ?? null),
            'pic_photo_url' => CompanyAccountPhoto::url($picPhotoPath, $this->companyId, $this->companyUserId),
            'cover' => $company->cover_image ?? null,
            'pic_name' => (string) ($company->pic_name ?: 'PIC Perusahaan'),
            'pic_email' => (string) ($company->pic_email ?? ''),
            'pic_phone' => (string) ($company->pic_phone ?? ''),
            'verification_status' => (string) ($verification->verification_status ?? 'BELUM DIVERIFIKASI'),
            'verified' => ($verification->verification_status ?? null) === 'APPROVED',
            'verified_at' => $verification->verified_at ?? null,
            'rejection_reason' => $verification->rejection_reason ?? null,
            'industry' => (string) ($profile->industry_sector ?? ''),
            'ownership' => (string) ($profile->ownership_type ?? ''),
            'operational_area' => (string) ($profile->operational_area ?? ''),
            'employee_scale' => (string) ($profile->employee_scale ?? ''),
            'official_hr_email' => (string) ($profile->official_hr_email ?? ''),
            'official_hr_phone' => (string) ($profile->official_hr_phone ?? ''),
        ];
    }

    private function fillProfileForm(): void
    {
        if ($this->profileName !== '' || $this->companyData === []) {
            return;
        }
        $this->profileName = $this->companyData['name'];
        $this->profileDescription = $this->companyData['description'];
        $this->profileAddress = $this->companyData['address'];
        $this->profilePhone = $this->companyData['phone'];
        $this->profileWebsite = $this->companyData['website'];
        $this->picName = $this->companyData['pic_name'];
        $this->picEmail = $this->companyData['pic_email'];
        $this->picPhone = $this->companyData['pic_phone'];
        $this->industrySector = $this->companyData['industry'];
        $this->ownershipType = $this->companyData['ownership'];
        $this->operationalArea = $this->companyData['operational_area'];
        $this->officialHrEmail = $this->companyData['official_hr_email'];
        $this->officialHrPhone = $this->companyData['official_hr_phone'];
    }

    private function ensureCompanyResolved(): void
    {
        if (! $this->companyId || $this->companyData === []) {
            $this->resolveCompany();
            $this->fillProfileForm();
        }
    }

    private function optionalColumn(string $table, array $columns): ?string
    {
        foreach ($columns as $column) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                return $column;
            }
        }
        return null;
    }

    public function setJobTab(string $tab): void
    {
        abort_unless(in_array($tab, ['all', 'active', 'review', 'inactive', 'draft'], true), 422);
        $this->jobTab = $tab;
    }

    public function setTalentView(string $view): void
    {
        abort_unless(in_array($view, ['all', 'recommended', 'ready'], true), 422);
        $this->talentView = $view;
        $this->talentPage = 1;
    }

    public function setTalentPage(int $page): void
    {
        $this->talentPage = max(1, $page);
    }

    public function toggleTalentSkill(string $skill): void
    {
        $skill = trim($skill);
        if ($skill === '' || mb_strlen($skill) > 80) return;
        if (in_array($skill, $this->talentSkills, true)) {
            $this->talentSkills = array_values(array_diff($this->talentSkills, [$skill]));
        } else {
            $this->talentSkills[] = $skill;
        }
        $this->talentPage = 1;
    }

    public function resetTalentFilters(): void
    {
        $this->talentProgram = 'all';
        $this->talentSemester = 'all';
        $this->talentLocation = 'all';
        $this->talentConversion = 'all';
        $this->talentView = 'all';
        $this->talentSkills = [];
        $this->search = '';
        $this->talentPage = 1;
        $this->notice = 'Semua filter pencarian talenta telah direset.';
    }

    public function updatedSearch(): void
    {
        if ($this->section === 'talenta') {
            $this->talentPage = 1;
        }
    }

    public function updatedTalentProgram(): void { $this->talentPage = 1; }
    public function updatedTalentSemester(): void { $this->talentPage = 1; }
    public function updatedTalentLocation(): void { $this->talentPage = 1; }
    public function updatedTalentConversion(): void { $this->talentPage = 1; }

    public function toggleTalentSaved(string $studentId): void
    {
        $this->ensureCompanyResolved();

        if (! Schema::hasTable('company_saved_talents')) {
            $this->notice = 'Fitur simpan kandidat belum aktif. Jalankan php artisan migrate untuk menyiapkan tabel kandidat tersimpan.';
            return;
        }

        $isStudent = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $studentId)
            ->where('u.role', 'STUDENT')
            ->exists();
        abort_unless($isStudent, 404, 'Data mahasiswa tidak ditemukan.');

        $savedQuery = DB::table('company_saved_talents')
            ->where('id_company', $this->companyId)
            ->where('id_student', $studentId);

        if ($savedQuery->exists()) {
            $savedQuery->delete();
            $this->notice = 'Kandidat berhasil dihapus dari daftar tersimpan.';
        } else {
            DB::table('company_saved_talents')->insert([
                'id_company' => $this->companyId,
                'id_student' => $studentId,
                'created_at' => now(),
            ]);
            $this->notice = 'Kandidat berhasil disimpan.';
        }
    }

    public function setChatFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'unread'], true), 422);
        $this->chatFilter = $filter;
    }

    public function setProfileTab(string $tab): void
    {
        abort_unless(in_array($tab, ['company', 'account'], true), 422);
        $this->ensureCompanyResolved();
        $this->profileTab = $tab;
        $this->notice = '';
        if ($tab === 'account') {
            $this->fillAccountForm(true);
            $this->loadFinancialAccountsForCurrentOwner();
        }
    }

    private function fillAccountForm(bool $refresh = false): void
    {
        if (! $this->companyId || (! $refresh && $this->accountPicName !== '')) return;
        $account = Schema::hasTable('company_account_profiles')
            ? DB::table('company_account_profiles')->where('id_company', $this->companyId)->where('id_user', $this->companyUserId)->first()
            : null;
        $this->accountPicName = $this->companyData['pic_name'] ?? '';
        $this->accountEmail = $this->companyData['pic_email'] ?? '';
        $this->accountPhone = $this->companyData['pic_phone'] ?? '';
        $this->accountWhatsapp = (string) ($account->whatsapp_number ?? $this->accountPhone);
        $this->accountTitle = (string) ($account->recruiter_title ?? 'HR / Talent Acquisition');
        $this->accountDepartment = (string) ($account->department ?? $this->companyData['operational_area'] ?? '');
        $this->accountLinkedin = (string) ($account->linkedin_url ?? '');
        $this->accountPicPhoto = (string) ($account->profile_photo ?? '');
        $prefs = Schema::hasTable('company_account_preferences')
            ? DB::table('company_account_preferences')->where('id_company', $this->companyId)->first()
            : null;
        $this->notifyEmailDigest = (bool) ($prefs->email_digest ?? true);
        $this->notifyBrowserPush = (bool) ($prefs->browser_push ?? true);
        $this->notifyCalendarSync = (bool) ($prefs->calendar_sync ?? false);
    }

    public string $accountPicPhoto = '';

    protected function financialAccountOwnerContext(): ?array
    {
        $this->ensureCompanyResolved();
        if (! $this->companyId || ! $this->companyUserId) return null;

        return [
            'owner_type' => 'COMPANY',
            'owner_id' => (int) $this->companyId,
            'owner_user_id' => (int) $this->companyUserId,
            'default_holder' => (string) ($this->accountPicName ?: ($this->companyData['pic_name'] ?? '')),
        ];
    }

    public function saveAccountProfile(): void
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasTable('company_account_profiles'), 503, 'Jalankan php artisan migrate untuk mengaktifkan data PIC perusahaan.');
        $validated = $this->validate([
            'accountPicName' => ['required', 'string', 'min:3', 'max:150'],
            'accountEmail' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($this->companyUserId, 'id_user')],
            'accountPhone' => ['nullable', 'string', 'max:40'],
            'accountWhatsapp' => ['nullable', 'string', 'max:40'],
            'accountTitle' => ['required', 'string', 'max:150'],
            'accountDepartment' => ['nullable', 'string', 'max:150'],
            'accountLinkedin' => ['nullable', 'url', 'max:255'],
            'picPhotoUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $photoPath = $this->accountPicPhoto;
        if ($this->picPhotoUpload) {
            $photoPath = $this->picPhotoUpload->storePublicly('company-pic/'.$this->companyId, 'public');
        }
        DB::transaction(function () use ($photoPath): void {
            $userValues = [
                'full_name' => trim($this->accountPicName),
                'email' => trim($this->accountEmail),
                'phone' => $this->accountPhone !== '' ? trim($this->accountPhone) : null,
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('users', 'email_verified_at') && $this->accountEmail !== ($this->companyData['pic_email'] ?? '')) {
                $userValues['email_verified_at'] = null;
            }
            DB::table('users')->where('id_user', $this->companyUserId)->update($userValues);
            DB::table('company_account_profiles')->updateOrInsert(
                ['id_company' => $this->companyId, 'id_user' => $this->companyUserId],
                [
                    'recruiter_title' => trim($this->accountTitle),
                    'department' => $this->accountDepartment !== '' ? trim($this->accountDepartment) : null,
                    'whatsapp_number' => $this->accountWhatsapp !== '' ? trim($this->accountWhatsapp) : null,
                    'linkedin_url' => $this->accountLinkedin !== '' ? trim($this->accountLinkedin) : null,
                    'profile_photo' => $photoPath ?: null,
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        });
        $this->picPhotoUpload = null;
        $this->accountPicPhoto = $photoPath ?: '';
        $this->companyData = [];
        $this->resolveCompany();
        $this->fillAccountForm(true);
        $this->notice = 'Data PIC dan pengaturan akun berhasil diperbarui.';
    }

    public function saveAccountPreferences(): void
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasTable('company_account_preferences'), 503, 'Jalankan php artisan migrate untuk mengaktifkan preferensi akun.');
        DB::table('company_account_preferences')->updateOrInsert(
            ['id_company' => $this->companyId],
            [
                'email_digest' => $this->notifyEmailDigest,
                'browser_push' => $this->notifyBrowserPush,
                'calendar_sync' => $this->notifyCalendarSync,
                'updated_at' => now(), 'created_at' => now(),
            ]
        );
        $this->notice = 'Preferensi notifikasi berhasil disimpan.';
    }

    public function addCompanyCollaborator(): void
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasTable('company_collaborators'), 503, 'Jalankan php artisan migrate untuk mengaktifkan delegasi tim.');
        $this->validate([
            'collaboratorEmail' => ['required', 'email', 'max:191'],
            'collaboratorTitle' => ['required', 'string', 'max:120'],
            'collaboratorPermission' => ['required', Rule::in(['REVIEW_ONLY', 'RECRUITER', 'MANAGER'])],
        ]);
        $person = DB::table('users')->where('email', trim($this->collaboratorEmail))->where('role', 'COMPANY')->first(['id_user']);
        if (! $person) {
            $this->addError('collaboratorEmail', 'Email belum terdaftar sebagai akun perusahaan POLAR.');
            return;
        }
        if ((int) $person->id_user === (int) $this->companyUserId) {
            $this->addError('collaboratorEmail', 'Akun PIC utama tidak perlu ditambahkan sebagai kolaborator.');
            return;
        }
        $assignedElsewhere = DB::table('company_collaborators')->where('id_user', $person->id_user)->where('id_company', '<>', $this->companyId)->exists();
        if ($assignedElsewhere) {
            $this->addError('collaboratorEmail', 'Akun tersebut sudah ditautkan ke perusahaan lain.');
            return;
        }
        DB::table('company_collaborators')->updateOrInsert(
            ['id_company' => $this->companyId, 'id_user' => $person->id_user],
            ['job_title' => trim($this->collaboratorTitle), 'permission_level' => $this->collaboratorPermission, 'is_active' => 1, 'updated_at' => now(), 'created_at' => now()]
        );
        $this->collaboratorEmail = $this->collaboratorTitle = '';
        $this->notice = 'Kolaborator berhasil ditambahkan ke tim perusahaan.';
    }

    public function removeCompanyCollaborator(int $idUser): void
    {
        $this->ensureCompanyResolved();
        if (Schema::hasTable('company_collaborators')) {
            DB::table('company_collaborators')->where('id_company', $this->companyId)->where('id_user', $idUser)->delete();
            $this->notice = 'Akses kolaborator telah dicabut.';
        }
    }

    public function changeCompanyPassword(): void
    {
        $this->ensureCompanyResolved();
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:12', 'same:newPasswordConfirmation'],
        ], [
            'newPassword.min' => 'Kata sandi baru minimal 12 karakter.',
            'newPassword.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);
        $stored = DB::table('users')->where('id_user', $this->companyUserId)->value('password');
        if (! $stored || ! Hash::check($this->currentPassword, $stored)) {
            $this->addError('currentPassword', 'Kata sandi saat ini tidak sesuai.');
            return;
        }
        DB::table('users')->where('id_user', $this->companyUserId)->update(['password' => Hash::make($this->newPassword), 'updated_at' => now()]);
        if (Schema::hasTable('company_security_settings')) {
            DB::table('company_security_settings')->updateOrInsert(
                ['id_company' => $this->companyId],
                ['id_user' => $this->companyUserId, 'password_changed_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );
        }
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->securityNotice = 'Kata sandi berhasil diperbarui.';
        $this->securityNoticeType = 'success';
    }

    public function startTwoFactorSetup(): void
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasTable('company_security_settings'), 503, 'Jalankan php artisan migrate untuk mengaktifkan pengaturan keamanan.');
        $existingSecurity = DB::table('company_security_settings')->where('id_company', $this->companyId)->first();
        if ($existingSecurity && ! empty($existingSecurity->two_factor_enabled_at)) {
            $this->securityNotice = 'Verifikasi dua langkah sudah aktif pada akun ini.';
            $this->securityNoticeType = 'info';
            return;
        }
        $secret = $this->base32Encode(random_bytes(20));
        DB::table('company_security_settings')->updateOrInsert(
            ['id_company' => $this->companyId],
            ['id_user' => $this->companyUserId, 'two_factor_secret' => Crypt::encryptString($secret), 'two_factor_enabled_at' => null, 'recovery_codes' => json_encode([]), 'updated_at' => now(), 'created_at' => now()]
        );
        $label = rawurlencode('POLAR:'.($this->companyData['pic_email'] ?? 'company'));
        $this->twoFactorSetupSecret = $secret;
        $this->twoFactorSetupUri = 'otpauth://totp/'.$label.'?secret='.$secret.'&issuer=POLAR&digits=6&period=30';
        $this->verificationCode = '';
        $this->securityNotice = 'Tambahkan akun POLAR ke aplikasi authenticator menggunakan secret atau URI di bawah, lalu masukkan kode 6 digit.';
        $this->securityNoticeType = 'info';
    }

    public function confirmTwoFactorSetup(): void
    {
        $this->ensureCompanyResolved();
        $this->validate(['verificationCode' => ['required', 'digits:6']]);
        $row = DB::table('company_security_settings')->where('id_company', $this->companyId)->first();
        if (! $row || ! $row->two_factor_secret) {
            $this->addError('verificationCode', 'Mulai konfigurasi authenticator terlebih dahulu.');
            return;
        }
        $secret = Crypt::decryptString($row->two_factor_secret);
        if (! $this->verifyTotp($secret, $this->verificationCode)) {
            $this->addError('verificationCode', 'Kode authenticator tidak valid atau sudah kedaluwarsa.');
            return;
        }
        $codes = [];
        $hashed = [];
        for ($i = 0; $i < 8; $i++) {
            $code = strtoupper(Str::random(4).'-'.Str::random(4));
            $codes[] = $code;
            $hashed[] = Hash::make($code);
        }
        DB::table('company_security_settings')->where('id_company', $this->companyId)->update([
            'two_factor_enabled_at' => now(), 'recovery_codes' => json_encode($hashed), 'updated_at' => now(),
        ]);
        $this->twoFactorRecoveryCodes = $codes;
        $this->twoFactorSetupSecret = $this->twoFactorSetupUri = '';
        $this->verificationCode = '';
        $this->securityNotice = 'Verifikasi dua langkah aktif. Simpan kode pemulihan di tempat aman; kode hanya ditampilkan pada sesi ini.';
        $this->securityNoticeType = 'success';
    }

    public function disableTwoFactor(): void
    {
        $this->ensureCompanyResolved();
        $this->validate(['disableTwoFactorPassword' => ['required', 'string']]);
        $stored = DB::table('users')->where('id_user', $this->companyUserId)->value('password');
        if (! $stored || ! Hash::check($this->disableTwoFactorPassword, $stored)) {
            $this->addError('disableTwoFactorPassword', 'Kata sandi saat ini tidak sesuai.');
            return;
        }
        DB::table('company_security_settings')->where('id_company', $this->companyId)->update([
            'two_factor_enabled_at' => null, 'two_factor_secret' => null, 'recovery_codes' => json_encode([]), 'updated_at' => now(),
        ]);
        $this->disableTwoFactorPassword = '';
        $this->twoFactorRecoveryCodes = [];
        $this->securityNotice = 'Verifikasi dua langkah telah dinonaktifkan.';
        $this->securityNoticeType = 'success';
    }

    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($data) as $char) $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        $output = '';
        foreach (str_split($bits, 5) as $chunk) $output .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
        return $output;
    }

    private function base32Decode(string $value): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split(strtoupper(rtrim($value, '='))) as $char) {
            $position = strpos($alphabet, $char);
            if ($position === false) return '';
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $binary = '';
        foreach (str_split($bits, 8) as $chunk) if (strlen($chunk) === 8) $binary .= chr(bindec($chunk));
        return $binary;
    }

    private function verifyTotp(string $secret, string $code): bool
    {
        $key = $this->base32Decode($secret);
        if ($key === '') return false;
        $counter = intdiv(time(), 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $value = $counter + $offset;
            $hash = hash_hmac('sha1', pack('N2', 0, $value), $key, true);
            $index = ord(substr($hash, -1)) & 0x0f;
            $number = ((ord($hash[$index]) & 0x7f) << 24) | ((ord($hash[$index + 1]) & 0xff) << 16) | ((ord($hash[$index + 2]) & 0xff) << 8) | (ord($hash[$index + 3]) & 0xff);
            if (hash_equals(sprintf('%06d', $number % 1000000), $code)) return true;
        }
        return false;
    }

    public function saveCompanyProfile(): void
    {
        $this->ensureCompanyResolved();
        $this->validate([
            'profileName' => ['required', 'string', 'min:3', 'max:180'],
            'profileDescription' => ['nullable', 'string', 'max:5000'],
            'profileAddress' => ['nullable', 'string', 'max:255'],
            'profilePhone' => ['nullable', 'string', 'max:40'],
            'profileWebsite' => ['nullable', 'url', 'max:255'],
            'picName' => ['required', 'string', 'max:150'],
            'picEmail' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($this->companyUserId, 'id_user')],
            'picPhone' => ['nullable', 'string', 'max:40'],
            'industrySector' => ['nullable', 'string', 'max:150'],
            'ownershipType' => ['nullable', 'string', 'max:150'],
            'operationalArea' => ['nullable', 'string', 'max:150'],
            'officialHrEmail' => ['nullable', 'email', 'max:150'],
            'officialHrPhone' => ['nullable', 'string', 'max:30'],
        ]);

        DB::transaction(function (): void {
            DB::table('companies')->where('id_company', $this->companyId)->update([
                'company_name' => trim($this->profileName),
                'description' => $this->profileDescription !== '' ? trim($this->profileDescription) : null,
                'address' => $this->profileAddress !== '' ? trim($this->profileAddress) : null,
                'phone' => $this->profilePhone !== '' ? trim($this->profilePhone) : null,
                'website' => $this->profileWebsite !== '' ? trim($this->profileWebsite) : null,
                'updated_at' => now(),
            ]);

            DB::table('users')->where('id_user', $this->companyUserId)->update([
                'full_name' => trim($this->picName),
                'email' => trim($this->picEmail),
                'phone' => $this->picPhone !== '' ? trim($this->picPhone) : null,
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('company_profile_details')) {
                DB::table('company_profile_details')->updateOrInsert(
                    ['id_company' => $this->companyId],
                    [
                        'industry_sector' => $this->industrySector !== '' ? trim($this->industrySector) : null,
                        'ownership_type' => $this->ownershipType !== '' ? trim($this->ownershipType) : null,
                        'operational_area' => $this->operationalArea !== '' ? trim($this->operationalArea) : null,
                        'official_hr_email' => $this->officialHrEmail !== '' ? trim($this->officialHrEmail) : null,
                        'official_hr_phone' => $this->officialHrPhone !== '' ? trim($this->officialHrPhone) : null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        $this->companyData = [];
        $this->resolveCompany();
        $this->notice = 'Informasi perusahaan berhasil disimpan.';
    }

    public function saveCompanyLogo(): void
    {
        $this->ensureCompanyResolved();
        $this->validate([
            'companyLogoUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $this->companyLogoUpload->storePublicly('company-logos/'.$this->companyId, 'public');
        DB::table('companies')->where('id_company', $this->companyId)->update([
            'logo' => $path,
            'updated_at' => now(),
        ]);

        $this->companyLogoUpload = null;
        $this->companyData = [];
        $this->resolveCompany();
        $this->notice = 'Logo perusahaan berhasil diperbarui.';
    }

    public function saveCompanyCover(): void
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasColumn('companies', 'cover_image'), 503, 'Kolom cover_image belum tersedia. Jalankan php artisan migrate.');
        $this->validate(['coverUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $path = $this->coverUpload->storePublicly('company-covers/'.$this->companyId, 'public');
        DB::table('companies')->where('id_company', $this->companyId)->update(['cover_image' => $path, 'updated_at' => now()]);
        $this->coverUpload = null;
        $this->companyData = [];
        $this->resolveCompany();
        $this->notice = 'Sampul profil perusahaan berhasil diperbarui.';
    }


    public function showNewChatInfo(): void
    {
        $this->notice = 'Pilih mahasiswa pada Pencarian Talenta untuk memulai komunikasi melalui percakapan POLAR yang terhubung.';
    }

    public function toggleReportForm(): void
    {
        $this->ensureCompanyResolved();
        if (! Schema::hasTable('company_issue_reports')) {
            $this->notice = 'Tabel laporan perusahaan belum tersedia. Jalankan php artisan migrate terlebih dahulu.';
            return;
        }
        $this->reportSubmitted = false;
        $this->showReportForm = ! $this->showReportForm;
        $this->resetValidation();
    }

    public function updatedReportStudentId(): void
    {
        $this->reportJobId = null;
    }

    public function backToReportHistory(): void
    {
        $this->reportSubmitted = false;
        $this->showReportForm = false;
        $this->submittedReport = [];
        $this->resetReportForm();
    }

    public function viewSubmittedReport(): void
    {
        $reportId = (int) ($this->submittedReport['id'] ?? 0);
        $this->reportSubmitted = false;
        $this->showReportForm = false;
        $this->expandedReportId = $reportId > 0 ? $reportId : null;
    }

    public function resetReportForm(): void
    {
        $this->reportCategory = 'Kendala Akademik & SiAKAD';
        $this->reportSubject = '';
        $this->reportChronology = '';
        $this->reportImpact = '';
        $this->reportStudentId = null;
        $this->reportJobId = null;
        $this->reportAttachment = null;
        $this->reportAcknowledged = false;
        $this->resetValidation();
    }

    public function submitReport(): void
    {
        $this->ensureCompanyResolved();

        if (! Schema::hasTable('company_issue_reports')) {
            $this->notice = 'Tabel company_issue_reports belum tersedia. Jalankan migration Pusat Bantuan terlebih dahulu.';
            return;
        }

        $key = $this->companyReportKey();
        if (! $key || ! Schema::hasColumn('company_issue_reports', 'id_company')
            || ! Schema::hasColumn('company_issue_reports', 'id_user')
            || ! Schema::hasColumn('company_issue_reports', 'ticket_code')
            || ! Schema::hasColumn('company_issue_reports', 'subject')
            || ! Schema::hasColumn('company_issue_reports', 'chronology')) {
            $this->notice = 'Struktur tabel laporan belum lengkap. Jalankan php artisan migrate, lalu periksa kolom company_issue_reports.';
            return;
        }

        $studentRows = $this->supportStudentOptions();
        $rules = [
            'reportCategory' => ['required', Rule::in([
                'Kendala Akademik & SiAKAD',
                'Kehadiran & Disiplin Mahasiswa',
                'Scope Creep & Kesesuaian CPL 20 SKS',
                'Escrow, Honorarium & Termin BNI',
                'Lainnya / Permohonan Addendum SPK',
            ])],
            'reportSubject' => ['required', 'string', 'min:8', 'max:180'],
            'reportChronology' => ['required', 'string', 'min:20', 'max:8000'],
            'reportImpact' => ['nullable', 'string', 'max:3000'],
            'reportJobId' => ['nullable', 'integer', Rule::exists('jobs', 'id_job')->where('id_company', $this->companyId)],
            'reportStudentId' => ['nullable', 'integer'],
            'reportAttachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
            'reportAcknowledged' => ['accepted'],
        ];
        if (count($studentRows) > 0) {
            $rules['reportStudentId'] = ['required', 'integer'];
        }

        $this->validate($rules, [
            'reportSubject.required' => 'Judul laporan wajib diisi.',
            'reportSubject.min' => 'Judul laporan minimal 8 karakter.',
            'reportChronology.required' => 'Kronologi laporan wajib diisi.',
            'reportChronology.min' => 'Kronologi minimal 20 karakter.',
            'reportAcknowledged.accepted' => 'Centang pernyataan kebenaran kronologi sebelum mengirim laporan.',
            'reportAttachment.max' => 'Ukuran berkas maksimal 10 MB.',
            'reportAttachment.mimes' => 'Berkas harus berupa PDF, PNG, atau JPG.',
        ]);

        if ($this->reportStudentId && ! collect($studentRows)->contains(fn ($row) => (int) $row['id'] === (int) $this->reportStudentId)) {
            $this->addError('reportStudentId', 'Mahasiswa yang dipilih tidak terkait dengan lowongan perusahaan ini.');
            return;
        }
        if ($this->reportJobId && $this->reportStudentId && Schema::hasTable('job_applications')) {
            $belongs = DB::table('job_applications as ja')
                ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
                ->where('j.id_company', $this->companyId)
                ->where('ja.id_student', $this->reportStudentId)
                ->where('ja.id_job', $this->reportJobId)
                ->exists();
            if (! $belongs) {
                $this->addError('reportJobId', 'Posisi yang dipilih tidak sesuai dengan mahasiswa tersebut.');
                return;
            }
        }

        $ticketCode = 'TKT-MITRA-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        $attachmentPath = null;
        $attachmentName = $this->reportAttachment?->getClientOriginalName();

        try {
            if ($this->reportAttachment) {
                $attachmentPath = $this->reportAttachment->store('company-reports/'.$this->companyId, 'local');
            }

            // Persist the company ticket first. Optional synchronization to the
            // shared issue_reports queue must never roll back the company's ticket.
            $reportId = DB::transaction(function () use ($key, $ticketCode, $attachmentPath): int {
                $columns = Schema::getColumnListing('company_issue_reports');
                $payload = [
                    'id_company' => $this->companyId,
                    'id_user' => $this->companyUserId,
                    'ticket_code' => $ticketCode,
                    'category' => $this->reportCategory,
                    'subject' => trim($this->reportSubject),
                    'chronology' => trim($this->reportChronology),
                    'status' => 'OPEN',
                    'priority' => 'NORMAL',
                    'response_due_at' => now()->addHours(24),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $optional = [
                    'id_job' => $this->reportJobId,
                    'id_student' => $this->reportStudentId,
                    'impact' => trim($this->reportImpact) !== '' ? trim($this->reportImpact) : null,
                    'attachment_path' => $attachmentPath,
                ];
                foreach ($optional as $column => $value) {
                    if (in_array($column, $columns, true)) {
                        $payload[$column] = $value;
                    }
                }
                $payload = array_intersect_key($payload, array_flip($columns));

                // Respect legacy schemas that use a different primary-key name.
                if ($key === 'id_company_report') {
                    // Existing POLAR repair migration creates this as a unique BIGINT
                    // (not AUTO_INCREMENT), therefore allocate the next numeric key.
                    $nextId = ((int) DB::table('company_issue_reports')->max($key)) + 1;
                    $payload[$key] = $nextId;
                    DB::table('company_issue_reports')->insert($payload);
                    return $nextId;
                }

                // For legacy auto-increment keys, let the database generate the ID.
                $filtered = array_intersect_key($payload, array_flip($columns));
                return (int) DB::table('company_issue_reports')->insertGetId($filtered, $key);
            });
        } catch (\Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }
            report($exception);
            $this->notice = app()->environment('local')
                ? 'Laporan gagal disimpan: '.$exception->getMessage()
                : 'Laporan belum berhasil disimpan. Periksa isian dan coba lagi. Jika berulang, hubungi Admin POLAR.';
            return;
        }

        // Synchronize into the shared Admin issue queue on a best-effort basis.
        // This is deliberately outside the ticket transaction so a differing
        // legacy issue_reports schema cannot discard the company-side report.
        $sharedSynced = false;
        if (Schema::hasTable('issue_reports')
            && Schema::hasColumn('issue_reports', 'id_user')
            && Schema::hasColumn('issue_reports', 'description')
            && Schema::hasColumn('issue_reports', 'id_issue_report')) {
            try {
                $sharedColumns = Schema::getColumnListing('issue_reports');
                $sharedPayload = [
                    'id_user' => $this->companyUserId,
                    'description' => trim($this->reportSubject)."\n\n".trim($this->reportChronology),
                ];
                foreach ([
                    'subject' => trim($this->reportSubject),
                    'title' => trim($this->reportSubject),
                    'category' => $this->reportCategory,
                    'status' => 'OPEN',
                    'priority' => 'NORMAL',
                    'created_at' => now(),
                    'updated_at' => now(),
                ] as $column => $value) {
                    if (in_array($column, $sharedColumns, true)) {
                        $sharedPayload[$column] = $value;
                    }
                }
                $sharedId = (int) DB::table('issue_reports')->insertGetId($sharedPayload, 'id_issue_report');
                if ($sharedId && Schema::hasColumn('company_issue_reports', 'id_issue_report')) {
                    DB::table('company_issue_reports')->where($key, $reportId)
                        ->where('id_company', $this->companyId)
                        ->update(['id_issue_report' => $sharedId, 'updated_at' => now()]);
                    $sharedSynced = true;
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $student = $this->reportStudentId && Schema::hasTable('students')
            ? DB::table('students')->where('id_student', $this->reportStudentId)->first()
            : null;
        $advisorName = '';
        if ($student) {
            foreach (['advisor_name', 'academic_advisor', 'dosen_pa', 'lecturer_name'] as $advisorColumn) {
                if (Schema::hasColumn('students', $advisorColumn) && ! empty($student->{$advisorColumn})) {
                    $advisorName = (string) $student->{$advisorColumn};
                    break;
                }
            }
        }
        $job = $this->reportJobId
            ? DB::table('jobs')->where('id_job', $this->reportJobId)->where('id_company', $this->companyId)->first()
            : null;

        $this->submittedReport = [
            'id' => $reportId,
            'code' => $ticketCode,
            'category' => $this->reportCategory,
            'subject' => trim($this->reportSubject),
            'chronology' => trim($this->reportChronology),
            'impact' => trim($this->reportImpact),
            'created' => now()->translatedFormat('d M Y, H:i'),
            'due' => now()->addHours(24)->translatedFormat('d M Y, H:i'),
            'student_name' => (string) ($student->name ?? 'Tidak dikaitkan ke mahasiswa tertentu'),
            'student_number' => (string) ($student->student_number ?? '-'),
            'advisor_name' => $advisorName,
            'job_title' => (string) ($job->title ?? 'Tidak terkait lowongan tertentu'),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'shared_synced' => $sharedSynced,
        ];

        $this->reportFilter = 'all';
        $this->showReportForm = false;
        $this->reportSubmitted = true;
        $this->resetReportForm();
        $this->notice = $sharedSynced
            ? 'Laporan berhasil disimpan dan diteruskan ke antrean laporan Admin.'
            : 'Laporan berhasil disimpan di riwayat perusahaan. Sinkronisasi antrean Admin akan dilanjutkan setelah skema issue_reports tersedia.';
    }

    private function companyReportKey(): ?string
    {
        if (! Schema::hasTable('company_issue_reports')) return null;
        $columns = Schema::getColumnListing('company_issue_reports');
        foreach (['id_company_report', 'id_report', 'id_ticket', 'id_company_issue_report', 'id'] as $candidate) {
            if (in_array($candidate, $columns, true)) return $candidate;
        }
        return null;
    }

    private function supportStudentOptions(): array
    {
        if (! (Schema::hasTable('job_applications') && Schema::hasTable('jobs') && Schema::hasTable('students'))) return [];
        $query = DB::table('job_applications as ja')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->join('students as s', 's.id_student', '=', 'ja.id_student')
            ->where('j.id_company', $this->companyId)
            ->select(['s.id_student', 's.name', 's.student_number', 'j.id_job', 'j.title as job_title'])
            ->orderBy('s.name');
        if (Schema::hasColumn('job_applications', 'status')) {
            $query->whereNotIn('ja.status', ['REJECTED', 'WITHDRAWN']);
        }
        return $query->get()->map(fn ($row) => [
            'id' => (int) $row->id_student,
            'name' => (string) $row->name,
            'number' => (string) $row->student_number,
            'job_id' => (int) $row->id_job,
            'job_title' => (string) $row->job_title,
        ])->unique('id')->values()->all();
    }

    public function downloadReportAttachment(int $reportId)
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasTable('company_issue_reports') && Schema::hasColumn('company_issue_reports', 'attachment_path'), 404);
        $key = $this->companyReportKey();
        abort_unless($key, 404);
        $report = DB::table('company_issue_reports')->where($key, $reportId)->where('id_company', $this->companyId)->first(['attachment_path']);
        abort_unless($report && $report->attachment_path && Storage::disk('local')->exists($report->attachment_path), 404);
        return Storage::disk('local')->download($report->attachment_path);
    }

    public function toggleReportDetails(int $reportId): void
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasTable('company_issue_reports'), 404);
        $key = $this->companyReportKey();
        abort_unless($key && DB::table('company_issue_reports')->where($key, $reportId)->where('id_company', $this->companyId)->exists(), 404);
        $this->expandedReportId = $this->expandedReportId === $reportId ? null : $reportId;
    }

    public function cancelReport(int $reportId): void
    {
        $this->ensureCompanyResolved();
        abort_unless(Schema::hasTable('company_issue_reports'), 404);
        $key = $this->companyReportKey();
        abort_unless($key, 404);
        $report = DB::table('company_issue_reports')
            ->where($key, $reportId)
            ->where('id_company', $this->companyId)
            ->where('status', 'OPEN')
            ->first(Schema::hasColumn('company_issue_reports', 'id_issue_report') ? ['id_issue_report'] : [$key]);
        if (! $report) {
            $this->notice = 'Tiket tidak dapat dibatalkan karena sudah diproses atau tidak ditemukan.';
            return;
        }

        DB::transaction(function () use ($reportId, $report, $key): void {
            DB::table('company_issue_reports')->where($key, $reportId)->update([
                'status' => 'CANCELLED', 'updated_at' => now(),
            ]);
            if (isset($report->id_issue_report) && $report->id_issue_report && Schema::hasTable('issue_reports')) {
                DB::table('issue_reports')->where('id_issue_report', $report->id_issue_report)->update(['status' => 'CANCELLED']);
            }
        });
        $this->notice = 'Tiket yang belum ditangani berhasil dibatalkan.';
    }

    public function showCreateJobInfo(): void
    {
        $this->notice = 'Alur dan tampilan form Pasang Lowongan Baru belum disertakan dalam frame Figma yang dikirim. Saya tidak membuat form alternatif agar tetap mengikuti desain kamu.';
    }

    public function showJobActionInfo(int $jobId, string $action): void
    {
        $this->ensureCompanyResolved();
        abort_unless(DB::table('jobs')->where('id_job', $jobId)->where('id_company', $this->companyId)->exists(), 404);
        $this->notice = $action === 'applicants'
            ? 'Daftar dan verifikasi pelamar untuk posisi ini akan mengikuti layar detail pelamar pada Figma berikutnya.'
            : 'Pengaturan lowongan ini tetap tersimpan pada data perusahaan. Form edit/publikasi detail memerlukan desain Figma berikutnya.';
    }

    private function decodeJsonList(mixed $value): array
    {
        if (is_array($value)) {
            $items = $value;
        } elseif (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            $items = is_array($decoded) ? $decoded : [$value];
        } else {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($item) => is_scalar($item) ? trim((string) $item) : '',
            $items
        ), static fn ($item) => $item !== '')));
    }

    private function jobsPageData(): array
    {
        $today = Carbon::today()->toDateString();
        if (! Schema::hasTable('jobs')) {
            return ['stats' => ['total' => 0, 'active' => 0, 'review' => 0, 'inactive' => 0, 'applicants' => 0, 'submitted' => 0, 'reviewing' => 0, 'accepted' => 0], 'jobs' => [], 'schemes' => [], 'majors' => []];
        }

        $base = DB::table('jobs')->where('id_company', $this->companyId);
        $total = (clone $base)->count();
        $activeQuery = (clone $base)->where('status', 'PUBLISHED')->where(fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', $today));
        if (empty($this->companyData['verified'])) $activeQuery->whereRaw('1 = 0');
        $active = (clone $activeQuery)->count();
        $review = (clone $base)->whereIn('status', ['PENDING', 'PENDING_ADMIN', 'IN_REVIEW', 'UNDER_REVIEW'])->count();
        $draft = (clone $base)->where('status', 'DRAFT')->count();
        $inactive = max(0, $total - $active - $review - $draft);

        $applicationBase = Schema::hasTable('job_applications')
            ? DB::table('job_applications as ja')->join('jobs as j', 'j.id_job', '=', 'ja.id_job')->where('j.id_company', $this->companyId)
            : null;
        $applicants = $applicationBase ? (clone $applicationBase)->count() : 0;
        $submitted = $applicationBase ? (clone $applicationBase)->where('ja.status', 'SUBMITTED')->count() : 0;
        $reviewing = $applicationBase ? (clone $applicationBase)->whereIn('ja.status', ['REVIEWING', 'INTERVIEW', 'INTERVIEWING'])->count() : 0;
        $accepted = $applicationBase ? (clone $applicationBase)->whereIn('ja.status', ['ACCEPTED', 'HIRED', 'ONBOARDING'])->count() : 0;

        $query = DB::table('jobs as j')->where('j.id_company', $this->companyId);
        if (Schema::hasTable('job_categories')) {
            $query->leftJoin('job_categories as jc', 'jc.id_job_category', '=', 'j.id_job_category')->addSelect('jc.name as category_name');
        } else {
            $query->addSelect(DB::raw("'Kategori belum diatur' as category_name"));
        }
        if (Schema::hasTable('job_details')) {
            $query->leftJoin('job_details as jd', 'jd.id_job', '=', 'j.id_job')->addSelect(['jd.quota_students', 'jd.conversion_sks', 'jd.recommended_majors']);
        } else {
            $query->addSelect([DB::raw('NULL as quota_students'), DB::raw('NULL as conversion_sks'), DB::raw('NULL as recommended_majors')]);
        }
        $query->addSelect([
            'j.id_job', 'j.title', 'j.description', 'j.requirements', 'j.location', 'j.job_type',
            'j.salary_min', 'j.salary_max', 'j.deadline', 'j.status', 'j.created_at', 'j.id_job_category',
        ]);
        if (Schema::hasTable('job_applications')) {
            $query->addSelect([
                DB::raw('(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job=j.id_job) as applicants_count'),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job=j.id_job AND ja.status='SUBMITTED') as submitted_count"),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job=j.id_job AND ja.status IN ('REVIEWING','INTERVIEW','INTERVIEWING')) as reviewing_count"),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job=j.id_job AND ja.status IN ('ACCEPTED','HIRED','ONBOARDING')) as accepted_count"),
            ]);
        } else {
            $query->addSelect([DB::raw('0 as applicants_count'), DB::raw('0 as submitted_count'), DB::raw('0 as reviewing_count'), DB::raw('0 as accepted_count')]);
        }

        if ($this->jobTab === 'active') {
            $query->where('j.status', 'PUBLISHED')->where(fn ($q) => $q->whereNull('j.deadline')->orWhere('j.deadline', '>=', $today));
            if (empty($this->companyData['verified'])) $query->whereRaw('1 = 0');
        } elseif ($this->jobTab === 'review') {
            $query->whereIn('j.status', ['PENDING', 'PENDING_ADMIN', 'IN_REVIEW', 'UNDER_REVIEW']);
        } elseif ($this->jobTab === 'inactive') {
            $query->where(function ($q) use ($today) { $q->whereIn('j.status', ['CLOSED', 'REJECTED', 'ARCHIVED', 'COMPLETED'])->orWhere(fn ($x) => $x->where('j.status', 'PUBLISHED')->whereNotNull('j.deadline')->where('j.deadline', '<', $today)); });
        } elseif ($this->jobTab === 'draft') {
            $query->where('j.status', 'DRAFT');
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(fn ($q) => $q->where('j.title', 'like', $term)->orWhere('j.location', 'like', $term)->orWhere('j.description', 'like', $term));
        }
        if ($this->jobScheme !== 'all') $query->where('j.job_type', $this->jobScheme);
        if ($this->jobMajor !== 'all' && Schema::hasTable('job_details')) $query->whereJsonContains('jd.recommended_majors', $this->jobMajor);
        match ($this->jobSort) {
            'oldest' => $query->orderBy('j.created_at'),
            'applicants' => $query->orderByDesc('applicants_count'),
            default => $query->orderByDesc('j.created_at'),
        };

        $rows = $query->limit(50)->get();
        $jobIds = $rows->pluck('id_job')->all();
        $skills = [];
        if ($jobIds && Schema::hasTable('job_skills') && Schema::hasTable('skills')) {
            foreach (DB::table('job_skills as js')->join('skills as s', 's.id_skill', '=', 'js.id_skill')->whereIn('js.id_job', $jobIds)->orderBy('s.name')->get(['js.id_job', 's.name']) as $skill) {
                $skills[(int) $skill->id_job][] = $skill->name;
            }
        }
        $jobs = $rows->map(function ($job) use ($skills, $today): array {
            $deadline = $job->deadline ? Carbon::parse($job->deadline) : null;
            $status = strtoupper((string) $job->status);
            $isActive = $status === 'PUBLISHED' && (! $deadline || $deadline->gte(Carbon::parse($today))) && ! empty($this->companyData['verified']);
            $salaryMin = $job->salary_min !== null ? (float) $job->salary_min : null;
            $salaryMax = $job->salary_max !== null ? (float) $job->salary_max : null;
            $salary = ($salaryMin !== null || $salaryMax !== null)
                ? 'Rp '.number_format($salaryMin ?? $salaryMax, 0, ',', '.').' – Rp '.number_format($salaryMax ?? $salaryMin, 0, ',', '.').' / bln'
                : 'Belum dicantumkan';
            $label = match ($status) {
                'PUBLISHED' => $isActive ? 'Aktif • Dipublikasikan' : 'Nonaktif • Tenggat lewat / verifikasi',
                'PENDING', 'PENDING_ADMIN', 'IN_REVIEW', 'UNDER_REVIEW' => 'Dalam Kurasi BAAK Polinela',
                'DRAFT' => 'Draft',
                'CLOSED', 'ARCHIVED', 'COMPLETED' => 'Nonaktif • Selesai',
                'REJECTED' => 'Ditolak',
                default => str_replace('_', ' ', $status),
            };
            return [
                'id' => (int) $job->id_job, 'title' => (string) $job->title,
                'description' => (string) ($job->description ?? ''), 'category' => (string) ($job->category_name ?? 'Kategori belum diatur'),
                'location' => (string) ($job->location ?? 'Lokasi belum diisi'), 'type' => (string) ($job->job_type ?? 'Jenis pekerjaan belum diatur'),
                'salary' => $salary, 'deadline' => $deadline?->translatedFormat('d M Y') ?? 'Tidak ditentukan',
                'days_left' => $deadline ? (int) now()->startOfDay()->diffInDays($deadline, false) : null,
                'status' => $status, 'status_label' => $label, 'active' => $isActive,
                'quota' => $job->quota_students !== null ? (int) $job->quota_students : null,
                'conversion_sks' => $job->conversion_sks !== null ? (int) $job->conversion_sks : null,
                'applicants' => (int) ($job->applicants_count ?? 0), 'submitted' => (int) ($job->submitted_count ?? 0),
                'reviewing' => (int) ($job->reviewing_count ?? 0), 'accepted' => (int) ($job->accepted_count ?? 0),
                'skills' => $skills[(int) $job->id_job] ?? [], 'majors' => $this->decodeJsonList($job->recommended_majors), 'created' => $job->created_at ? Carbon::parse($job->created_at)->translatedFormat('d M Y') : '',
            ];
        })->all();

        $schemes = DB::table('jobs')->where('id_company', $this->companyId)->whereNotNull('job_type')->distinct()->orderBy('job_type')->pluck('job_type')->all();
        $majors = [];
        if (Schema::hasTable('job_details')) {
            $recommendedRows = DB::table('jobs as j')
                ->join('job_details as jd', 'jd.id_job', '=', 'j.id_job')
                ->where('j.id_company', $this->companyId)
                ->whereNotNull('jd.recommended_majors')
                ->pluck('jd.recommended_majors');
            foreach ($recommendedRows as $recommendedRow) {
                foreach ($this->decodeJsonList($recommendedRow) as $major) {
                    if (! in_array($major, $majors, true)) $majors[] = $major;
                }
            }
            sort($majors, SORT_NATURAL | SORT_FLAG_CASE);
        }

        return [
            'stats' => ['total' => $total, 'active' => $active, 'review' => $review, 'inactive' => $inactive, 'draft' => $draft, 'applicants' => $applicants, 'submitted' => $submitted, 'reviewing' => $reviewing, 'accepted' => $accepted],
            'jobs' => $jobs, 'schemes' => $schemes, 'majors' => $majors,
        ];
    }

    private function talentPageData(): array
    {
        if (! Schema::hasTable('students') || ! Schema::hasTable('users')) {
            return [
                'students' => [], 'total' => 0, 'talentPage' => 1, 'talentPageCount' => 1,
                'majors' => [], 'semesters' => [], 'locations' => [], 'skills' => [],
            ];
        }

        $majorColumn = $this->optionalColumn('students', ['program_study', 'study_program', 'major', 'department', 'student_major']);
        $semesterColumn = $this->optionalColumn('students', ['semester', 'current_semester', 'semester_level']);
        $ipkColumn = $this->optionalColumn('students', ['ipk', 'gpa']);
        $locationColumn = $this->optionalColumn('students', ['domicile', 'address', 'city']);
        $query = DB::table('students as s')->join('users as u', 'u.id_user', '=', 's.id_user')->where('u.role', 'STUDENT');
        if ($majorColumn) $query->addSelect("s.$majorColumn as major"); else $query->addSelect(DB::raw("'Belum diisi' as major"));
        if ($semesterColumn) $query->addSelect("s.$semesterColumn as semester"); else $query->addSelect(DB::raw('NULL as semester'));
        if ($ipkColumn) $query->addSelect("s.$ipkColumn as ipk"); else $query->addSelect(DB::raw('NULL as ipk'));
        if ($locationColumn) $query->addSelect("s.$locationColumn as domicile"); else $query->addSelect(DB::raw('NULL as domicile'));
        if (Schema::hasTable('student_profile_details')) {
            $query->leftJoin('student_profile_details as spd', 'spd.id_student', '=', 's.id_student')
                ->addSelect(['spd.domicile as profile_domicile', 'spd.bio as profile_bio']);
        } else {
            $query->addSelect([DB::raw('NULL as profile_domicile'), DB::raw('NULL as profile_bio')]);
        }
        $query->addSelect(['s.id_student', 's.student_number', 's.name as student_name', 's.profile_photo', 's.bio', 'u.full_name', 'u.email']);
        if (Schema::hasColumn('students', 'cv_url')) {
            $query->addSelect('s.cv_url');
        } else {
            $query->addSelect(DB::raw('NULL as cv_url'));
        }

        if ($this->talentProgram !== 'all' && $majorColumn) $query->where("s.$majorColumn", $this->talentProgram);
        if ($this->talentSemester !== 'all' && $semesterColumn) $query->where("s.$semesterColumn", $this->talentSemester);
        if ($this->talentLocation !== 'all') {
            if ($locationColumn) {
                $query->where("s.$locationColumn", $this->talentLocation);
            } elseif (Schema::hasTable('student_profile_details') && Schema::hasColumn('student_profile_details', 'domicile')) {
                $query->where('spd.domicile', $this->talentLocation);
            }
        }
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term, $majorColumn): void {
                $q->where('s.name', 'like', $term)
                    ->orWhere('s.student_number', 'like', $term)
                    ->orWhere('u.full_name', 'like', $term);

                if ($majorColumn) {
                    $q->orWhere("s.$majorColumn", 'like', $term);
                }

                if (Schema::hasTable('student_skills') && Schema::hasTable('skills')) {
                    $q->orWhereExists(function ($skillQuery) use ($term): void {
                        $skillQuery->selectRaw('1')
                            ->from('student_skills as ss')
                            ->join('skills as sk', 'sk.id_skill', '=', 'ss.id_skill')
                            ->whereColumn('ss.id_student', 's.id_student')
                            ->where('sk.name', 'like', $term);
                    });
                }

                if (Schema::hasTable('student_portfolios')
                    && Schema::hasColumn('student_portfolios', 'tech_stack')
                    && Schema::hasColumn('student_portfolios', 'publication_status')) {
                    $q->orWhereExists(function ($portfolioQuery) use ($term): void {
                        $portfolioQuery->selectRaw('1')
                            ->from('student_portfolios as sp')
                            ->whereColumn('sp.id_student', 's.id_student')
                            ->where('sp.publication_status', 'PUBLISHED')
                            ->where('sp.tech_stack', 'like', $term);
                    });
                }
            });
        }

        $rows = $query->orderBy('s.name')->limit(120)->get();
        $ids = $rows->pluck('id_student')->map(fn ($id) => (string) $id)->all();
        $portfolioMap = [];
        $skillsByStudent = [];
        $allSkills = [];
        $cvUrlsByStudent = [];
        $savedStudentIds = [];

        if ($ids && Schema::hasTable('student_documents')
            && Schema::hasColumn('student_documents', 'document_type')
            && Schema::hasColumn('student_documents', 'file_url')
            && Schema::hasColumn('student_documents', 'verification_status')) {
            $cvDocuments = DB::table('student_documents')
                ->whereIn('id_student', $ids)
                ->where('document_type', 'CV')
                ->whereIn('verification_status', ['VERIFIED', 'APPROVED', 'DEMO'])
                ->whereNotNull('file_url')
                ->where('file_url', '<>', '')
                ->get(['id_student', 'file_url']);

            foreach ($cvDocuments as $cvDocument) {
                $cvUrlsByStudent[(string) $cvDocument->id_student] = (string) $cvDocument->file_url;
            }
        }

        if ($ids && Schema::hasTable('company_saved_talents')) {
            $savedStudentIds = DB::table('company_saved_talents')
                ->where('id_company', $this->companyId)
                ->whereIn('id_student', $ids)
                ->pluck('id_student')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        if ($ids && Schema::hasTable('student_skills') && Schema::hasTable('skills')) {
            $studentSkillRows = DB::table('student_skills as ss')
                ->join('skills as sk', 'sk.id_skill', '=', 'ss.id_skill')
                ->whereIn('ss.id_student', array_map('intval', $ids))
                ->orderBy('sk.name')
                ->get(['ss.id_student', 'sk.name']);
            foreach ($studentSkillRows as $skillRow) {
                $studentKey = (string) $skillRow->id_student;
                // Skill name yang terlalu panjang biasanya merupakan data teks uji/hasil tempel,
                // bukan nama keahlian. Abaikan dari filter dan kartu agar tidak merusak layout.
                $skillName = trim(preg_replace('/\s+/u', ' ', (string) $skillRow->name) ?? '');
                if ($skillName !== '' && mb_strlen($skillName) <= 48
                    && ! in_array($skillName, $skillsByStudent[$studentKey] ?? [], true)) {
                    $skillsByStudent[$studentKey][] = $skillName;
                    $allSkills[$skillName] = true;
                }
            }
        }

        if ($ids && Schema::hasTable('student_portfolios')) {
            $portfolios = DB::table('student_portfolios')->whereIn('id_student', $ids)->where('publication_status', 'PUBLISHED')->orderByDesc('updated_at')->get(['id_portfolio', 'id_student', 'title', 'category', 'summary', 'tech_stack', 'thumbnail_path', 'review_score']);
            foreach ($portfolios as $portfolio) {
                $key = (string) $portfolio->id_student;
                $portfolioMap[$key][] = [
                    'id' => (int) $portfolio->id_portfolio,
                    'title' => $portfolio->title, 'category' => $portfolio->category,
                    'summary' => $portfolio->summary, 'tech' => $portfolio->tech_stack,
                    'thumbnail' => $portfolio->thumbnail_path, 'score' => $portfolio->review_score,
                ];
                foreach (preg_split('/[,;|\n]+/', (string) $portfolio->tech_stack) as $skill) {
                    $skill = trim(preg_replace('/\s+/u', ' ', $skill) ?? '');
                    if ($skill !== '' && mb_strlen($skill) <= 48) $allSkills[$skill] = true;
                }
            }
        }
        $majorOptions = $majorColumn ? DB::table('students')->whereNotNull($majorColumn)->where($majorColumn, '<>', '')->distinct()->orderBy($majorColumn)->pluck($majorColumn)->all() : [];
        $semesterOptions = $semesterColumn ? DB::table('students')->whereNotNull($semesterColumn)->distinct()->orderBy($semesterColumn)->pluck($semesterColumn)->all() : [];
        if ($locationColumn) {
            $locationOptions = DB::table('students')->whereNotNull($locationColumn)->where($locationColumn, '<>', '')->distinct()->orderBy($locationColumn)->pluck($locationColumn)->all();
        } elseif (Schema::hasTable('student_profile_details') && Schema::hasColumn('student_profile_details', 'domicile')) {
            $locationOptions = DB::table('student_profile_details')->whereNotNull('domicile')->where('domicile', '<>', '')->distinct()->orderBy('domicile')->pluck('domicile')->all();
        } else {
            $locationOptions = [];
        }

        $students = $rows->map(function ($row) use ($portfolioMap, $skillsByStudent, $cvUrlsByStudent, $savedStudentIds): array {
            $portfolios = $portfolioMap[(string) $row->id_student] ?? [];
            $skills = $skillsByStudent[(string) $row->id_student] ?? [];
            foreach ($portfolios as $portfolio) {
                foreach (preg_split('/[,;|\n]+/', (string) $portfolio['tech']) as $skill) {
                    $skill = trim(preg_replace('/\s+/u', ' ', $skill) ?? '');
                    if ($skill !== '' && mb_strlen($skill) <= 48 && ! in_array($skill, $skills, true)) $skills[] = $skill;
                }
            }
            $scoreValues = collect($portfolios)->pluck('score')->filter(fn ($score) => $score !== null)->map(fn ($score) => (float) $score);
            $name = trim((string) ($row->student_name ?: $row->full_name));
            $studentId = (string) $row->id_student;
            $cvAvailable = trim((string) ($row->cv_url ?? '')) !== '' || ! empty($cvUrlsByStudent[$studentId]);
            $portfolioCount = count($portfolios);
            return [
                'id' => $studentId,
                'name' => $name !== '' ? $name : 'Mahasiswa',
                'npm' => (string) ($row->student_number ?? '-'),
                'major' => (string) ($row->major ?: 'Program studi belum diisi'),
                'semester' => $row->semester ? (string) $row->semester : 'Belum diisi',
                'ipk' => $row->ipk !== null ? number_format((float) $row->ipk, 2) : null,
                'location' => (string) ($row->profile_domicile ?: $row->domicile ?: 'Domisili belum diisi'),
                'bio' => (string) ($row->profile_bio ?: $row->bio ?: ''),
                'photo' => $row->profile_photo,
                'photo_url' => StudentProfilePhoto::url($row->profile_photo ?? null, $studentId),
                'cv_available' => $cvAvailable,
                'saved' => in_array($studentId, $savedStudentIds, true),
                'ready' => $cvAvailable && $portfolioCount > 0,
                'skills' => array_slice($skills, 0, 7),
                'portfolios' => array_slice($portfolios, 0, 2),
                'portfolio_count' => $portfolioCount,
                'score' => $scoreValues->isNotEmpty() ? number_format($scoreValues->avg(), 1) : null,
            ];
        })->filter(function ($student) {
            if ($this->talentSkills !== []) {
                foreach ($this->talentSkills as $skill) if (! in_array($skill, $student['skills'], true)) return false;
            }
            return true;
        });
        if ($this->talentConversion === 'cv') {
            $students = $students->filter(fn ($student) => $student['cv_available']);
        }
        if ($this->talentConversion === 'portfolio') {
            $students = $students->filter(fn ($student) => $student['portfolio_count'] > 0);
        }
        if ($this->talentConversion === 'ready' || $this->talentView === 'ready') {
            $students = $students->filter(fn ($student) => $student['ready']);
        }
        if ($this->talentView === 'recommended') {
            $students = $students->sortByDesc(fn ($student) => $student['score'] !== null ? (float) $student['score'] : -1);
        }

        $total = $students->count();
        $perPage = 6;
        $pageCount = max(1, (int) ceil($total / $perPage));
        $this->talentPage = min($this->talentPage, $pageCount);
        $pagedStudents = $students->slice(($this->talentPage - 1) * $perPage, $perPage)->values();

        return [
            'students' => $pagedStudents->all(), 'total' => $total, 'talentPage' => $this->talentPage, 'talentPageCount' => $pageCount,
            'majors' => $majorOptions, 'semesters' => $semesterOptions, 'locations' => $locationOptions,
            'skills' => array_slice(array_keys($allSkills), 0, 18),
        ];
    }

    private function messagesPageData(): array
    {
        if (! Schema::hasTable('conversation_participants') || ! Schema::hasTable('conversations') || ! Schema::hasTable('messages')) {
            return ['conversations' => [], 'unread' => 0, 'total' => 0, 'available' => false];
        }

        $userId = $this->companyUserId;
        $latestMessage = DB::table('messages as lm')->select('lm.message')->whereColumn('lm.id_conversation', 'c.id_conversation')->orderByDesc('lm.sent_at')->orderByDesc('lm.id_message')->limit(1);
        $latestAt = DB::table('messages as lt')->select('lt.sent_at')->whereColumn('lt.id_conversation', 'c.id_conversation')->orderByDesc('lt.sent_at')->orderByDesc('lt.id_message')->limit(1);
        $unread = DB::table('messages as um')->selectRaw('COUNT(*)')->whereColumn('um.id_conversation', 'c.id_conversation')->where('um.id_user', '<>', $userId)->whereNull('um.read_at');

        $query = DB::table('conversations as c')
            ->join('conversation_participants as mine', 'mine.id_conversation', '=', 'c.id_conversation')
            ->join('conversation_participants as other', function ($join) {
                $join->on('other.id_conversation', '=', 'c.id_conversation')->whereColumn('other.id_user', '<>', 'mine.id_user');
            })
            ->join('users as partner', 'partner.id_user', '=', 'other.id_user')
            ->where('mine.id_user', $userId)
            ->select([
                'c.id_conversation', 'other.id_user as partner_user_id', 'other.participant_type',
                'other.display_name', 'other.organization_name', 'other.avatar_label', 'partner.full_name', 'partner.role as partner_role',
            ])
            ->selectSub($latestMessage, 'last_message')
            ->selectSub($latestAt, 'last_message_at')
            ->selectSub($unread, 'unread_count');
        if (Schema::hasColumn('conversations', 'context_label')) $query->addSelect('c.context_label'); else $query->addSelect(DB::raw('NULL as context_label'));
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('other.display_name', 'like', $term)
                    ->orWhere('other.organization_name', 'like', $term)
                    ->orWhere('partner.full_name', 'like', $term);
                if (Schema::hasColumn('conversations', 'context_label')) {
                    $q->orWhere('c.context_label', 'like', $term);
                }
            });
        }
        if ($this->chatFilter === 'unread') {
            $query->whereExists(function ($q) use ($userId) {
                $q->selectRaw('1')->from('messages as unread_filter')->whereColumn('unread_filter.id_conversation', 'c.id_conversation')->where('unread_filter.id_user', '<>', $userId)->whereNull('unread_filter.read_at');
            });
        }

        $rows = $query->orderByDesc('last_message_at')->orderByDesc('c.updated_at')->limit(100)->get();
        $conversations = $rows->map(function ($row): array {
            $name = (string) ($row->display_name ?: $row->full_name);
            $lastAt = $row->last_message_at ? Carbon::parse($row->last_message_at) : null;
            $time = $lastAt ? ($lastAt->isToday() ? $lastAt->format('H:i') : ($lastAt->isYesterday() ? 'Kemarin' : $lastAt->translatedFormat('d M'))) : '';
            $initial = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
            return [
                'id' => (int) $row->id_conversation, 'name' => $name, 'initial' => $row->avatar_label ?: $initial,
                'role' => (string) ($row->organization_name ?: $row->participant_type),
                'context' => (string) ($row->context_label ?? ''), 'preview' => (string) ($row->last_message ?? 'Mulai percakapan ini.'),
                'time' => $time, 'unread' => (int) $row->unread_count, 'partner_role' => (string) $row->partner_role,
            ];
        })->all();
        $unreadTotal = (int) DB::table('messages as m')->join('conversation_participants as cp', 'cp.id_conversation', '=', 'm.id_conversation')->where('cp.id_user', $userId)->where('m.id_user', '<>', $userId)->whereNull('m.read_at')->count();

        return ['conversations' => $conversations, 'unread' => $unreadTotal, 'total' => count($conversations), 'available' => true];
    }

    private function profilePageData(): array
    {
        $jobs = Schema::hasTable('jobs') ? DB::table('jobs')->where('id_company', $this->companyId) : null;
        $active = $jobs ? (clone $jobs)->where('status', 'PUBLISHED')->where(fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', today()))->count() : 0;
        if (empty($this->companyData['verified'])) $active = 0;
        $applicants = Schema::hasTable('job_applications') && $jobs
            ? DB::table('job_applications as ja')->join('jobs as j', 'j.id_job', '=', 'ja.id_job')->where('j.id_company', $this->companyId)->distinct('ja.id_student')->count('ja.id_student')
            : 0;
        $documents = Schema::hasTable('company_legal_documents')
            ? DB::table('company_legal_documents')->where('id_company', $this->companyId)->whereNotNull('document_url')->orderBy('document_type')->get()->map(fn ($doc) => [
                'id' => (int) $doc->id_company_document,
                'type' => $doc->document_type, 'number' => $doc->document_number, 'status' => 'PUBLISHED',
                'valid_until' => $doc->valid_until,
                'url' => route('company.legal-documents.show', ['company' => $this->companyId, 'document' => $doc->id_company_document], false),
            ])->all()
            : [];
        $collaborators = Schema::hasTable('company_collaborators') && Schema::hasTable('users')
            ? DB::table('company_collaborators as cc')->join('users as u', 'u.id_user', '=', 'cc.id_user')
                ->where('cc.id_company', $this->companyId)->orderBy('u.full_name')
                ->get(['cc.id_user', 'cc.job_title', 'cc.permission_level', 'cc.is_active', 'u.full_name', 'u.email'])
            : collect();
        $accountPhoto = Schema::hasTable('company_account_profiles')
            ? DB::table('company_account_profiles')->where('id_company', $this->companyId)->where('id_user', $this->companyUserId)->value('profile_photo')
            : null;
        $security = Schema::hasTable('company_security_settings')
            ? DB::table('company_security_settings')->where('id_company', $this->companyId)->first()
            : null;
        $sessions = collect();
        $sessionsAvailable = Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id') && Schema::hasColumn('sessions', 'last_activity');
        if ($sessionsAvailable) {
            $sessions = DB::table('sessions')->where('user_id', $this->companyUserId)->orderByDesc('last_activity')->limit(10)->get(['id', 'ip_address', 'user_agent', 'last_activity']);
        }
        $emailVerified = Schema::hasColumn('users', 'email_verified_at')
            ? DB::table('users')->where('id_user', $this->companyUserId)->value('email_verified_at')
            : null;
        $recoveryCodes = json_decode((string) ($security->recovery_codes ?? '[]'), true) ?: [];
        return [
            'stats' => ['active_jobs' => $active, 'applicants' => $applicants, 'batches' => null, 'mentor_rating' => null],
            'documents' => $documents,
            'accountPhoto' => $accountPhoto,
            'collaborators' => $collaborators,
            'securityData' => [
                'two_factor_enabled' => ! empty($security->two_factor_enabled_at),
                'two_factor_enabled_at' => $security->two_factor_enabled_at ?? null,
                'recovery_codes_remaining' => count($recoveryCodes),
                'password_changed_at' => $security->password_changed_at ?? null,
                'email_verified' => ! empty($emailVerified),
                'sessions_available' => $sessionsAvailable,
                'sessions' => $sessions,
                'current_session_id' => session()->getId(),
                'api_connected' => false,
            ],
        ];
    }

    private function supportPageData(): array
    {
        $jobs = Schema::hasTable('jobs')
            ? DB::table('jobs')->where('id_company', $this->companyId)->orderByDesc('created_at')->get(['id_job', 'title'])
            : collect();
        $students = $this->supportStudentOptions();
        if (! Schema::hasTable('company_issue_reports')) {
            return ['reports' => [], 'stats' => ['all' => 0, 'processing' => 0, 'resolved' => 0], 'jobs' => $jobs, 'students' => $students, 'tableReady' => false];
        }

        $key = $this->companyReportKey();
        if (! $key || ! Schema::hasColumn('company_issue_reports', 'id_company')) {
            return ['reports' => [], 'stats' => ['all' => 0, 'processing' => 0, 'resolved' => 0], 'jobs' => $jobs, 'students' => $students, 'tableReady' => false];
        }

        $hasSharedLink = Schema::hasTable('issue_reports')
            && Schema::hasColumn('company_issue_reports', 'id_issue_report')
            && Schema::hasColumn('issue_reports', 'id_issue_report')
            && Schema::hasColumn('issue_reports', 'status');
        $base = DB::table('company_issue_reports as r')->where('r.id_company', $this->companyId);
        if ($hasSharedLink) {
            $base->leftJoin('issue_reports as ir', 'ir.id_issue_report', '=', 'r.id_issue_report');
        }
        $hasStatus = Schema::hasColumn('company_issue_reports', 'status');
        $statusSql = $hasSharedLink && $hasStatus ? 'COALESCE(ir.status, r.status)' : ($hasStatus ? 'r.status' : "'OPEN'");

        $stats = [
            'all' => (clone $base)->count(),
            'processing' => $hasStatus ? (clone $base)->whereRaw($statusSql.' IN (?, ?)', ['IN_PROGRESS', 'PROCESSING'])->count() : 0,
            'resolved' => $hasStatus ? (clone $base)->whereRaw($statusSql.' IN (?, ?)', ['RESOLVED', 'CLOSED'])->count() : 0,
        ];

        $query = DB::table('company_issue_reports as r')->where('r.id_company', $this->companyId);
        if ($hasSharedLink) {
            $query->leftJoin('issue_reports as ir', 'ir.id_issue_report', '=', 'r.id_issue_report');
        }
        if (Schema::hasTable('jobs') && Schema::hasColumn('company_issue_reports', 'id_job')) {
            $query->leftJoin('jobs as j', 'j.id_job', '=', 'r.id_job');
        }
        if (Schema::hasTable('students') && Schema::hasColumn('company_issue_reports', 'id_student')) {
            $query->leftJoin('students as s', 's.id_student', '=', 'r.id_student');
        }

        if ($this->reportFilter === 'processing' && $hasStatus) {
            $query->whereRaw($statusSql.' IN (?, ?)', ['IN_PROGRESS', 'PROCESSING']);
        } elseif ($this->reportFilter === 'resolved' && $hasStatus) {
            $query->whereRaw($statusSql.' IN (?, ?)', ['RESOLVED', 'CLOSED']);
        }
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($where) use ($term): void {
                foreach (['ticket_code', 'subject', 'category', 'chronology'] as $column) {
                    if (Schema::hasColumn('company_issue_reports', $column)) {
                        $where->orWhere('r.'.$column, 'like', $term);
                    }
                }
            });
        }

        $selects = [DB::raw('r.'.$key.' as report_id')];
        $reportColumns = [
            'ticket_code', 'category', 'subject', 'chronology', 'status', 'priority',
            'response_due_at', 'admin_response', 'resolution_document', 'attachment_path',
            'impact', 'id_student', 'created_at', 'updated_at',
        ];
        foreach ($reportColumns as $column) {
            if (Schema::hasColumn('company_issue_reports', $column)) {
                $selects[] = 'r.'.$column;
            } else {
                $selects[] = DB::raw('NULL as '.$column);
            }
        }
        $selects[] = $hasSharedLink ? DB::raw('COALESCE(ir.status, r.status) as synchronized_status') : DB::raw(($hasStatus ? 'r.status' : "'OPEN'").' as synchronized_status');
        $selects[] = (Schema::hasTable('jobs') && Schema::hasColumn('company_issue_reports', 'id_job'))
            ? DB::raw('j.title as job_title') : DB::raw('NULL as job_title');
        $selects[] = (Schema::hasTable('students') && Schema::hasColumn('company_issue_reports', 'id_student'))
            ? DB::raw('s.name as student_name') : DB::raw('NULL as student_name');
        $selects[] = (Schema::hasTable('students') && Schema::hasColumn('company_issue_reports', 'id_student') && Schema::hasColumn('students', 'student_number'))
            ? DB::raw('s.student_number as student_number') : DB::raw('NULL as student_number');

        $reports = $query->orderByDesc(Schema::hasColumn('company_issue_reports', 'created_at') ? 'r.created_at' : 'r.'.$key)
            ->get($selects)
            ->map(function ($r): array {
                $status = strtoupper((string) ($r->synchronized_status ?? $r->status ?? 'OPEN'));
                return [
                    'id' => (int) ($r->report_id ?? 0),
                    'code' => (string) ($r->ticket_code ?? 'TIKET-'.($r->report_id ?? '')),
                    'category' => (string) ($r->category ?? 'Lainnya'),
                    'subject' => (string) ($r->subject ?? 'Laporan perusahaan'),
                    'chronology' => (string) ($r->chronology ?? ''),
                    'impact' => (string) ($r->impact ?? ''),
                    'status' => $status,
                    'status_label' => match ($status) {
                        'OPEN' => 'Menunggu Ditangani Admin', 'IN_PROGRESS', 'PROCESSING' => 'Sedang Ditangani Admin CS',
                        'RESOLVED' => 'Selesai Ditangani', 'CLOSED' => 'Selesai / Ditutup',
                        'CANCELLED' => 'Dibatalkan Perusahaan', default => str_replace('_', ' ', $status),
                    },
                    'priority' => (string) ($r->priority ?? 'NORMAL'),
                    'due_at' => $r->response_due_at,
                    'admin_response' => (string) ($r->admin_response ?? ''),
                    'document' => $r->resolution_document,
                    'attachment_path' => $r->attachment_path,
                    'created' => $r->created_at ? Carbon::parse($r->created_at)->translatedFormat('d M Y, H:i') : '-',
                    'job_title' => (string) ($r->job_title ?? ''),
                    'student_name' => (string) ($r->student_name ?? ''),
                    'student_number' => (string) ($r->student_number ?? ''),
                ];
            })->all();

        return ['reports' => $reports, 'stats' => $stats, 'jobs' => $jobs, 'students' => $students, 'tableReady' => true];
    }

    public function setNotificationFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'applicants', 'baak', 'chat', 'system'], true)) {
            $this->notificationFilter = $filter;
        }
    }

    public function markCompanyNotificationRead(string $key): void
    {
        if (str_starts_with($key, 'db:')) {
            $id = (int) substr($key, 3);
            if ($id > 0 && Schema::hasTable('notifications')) {
                DB::table('notifications')
                    ->where('id_notification', $id)
                    ->where('id_user', $this->companyUserId)
                    ->update(['is_read' => 1]);
            }
            return;
        }

        if (Schema::hasTable('notification_event_reads') && $this->companyUserId) {
            DB::table('notification_event_reads')->updateOrInsert(
                ['id_user' => $this->companyUserId, 'event_key' => $key],
                ['read_at' => now(), 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function companyNotificationCategory(string $type): string
    {
        $value = strtoupper($type);
        if (str_contains($value, 'APPLICATION') || str_contains($value, 'APPLICANT') || str_contains($value, 'LAMARAN')) return 'applicants';
        if (str_contains($value, 'BAAK') || str_contains($value, 'CURATION') || str_contains($value, 'KURASI')
            || str_contains($value, 'JOB_VERIFICATION') || str_contains($value, 'REVISION') || str_contains($value, 'PERBAIKAN')) return 'baak';
        if (str_contains($value, 'MESSAGE') || str_contains($value, 'CHAT') || str_contains($value, 'INTERVIEW') || str_contains($value, 'SCHEDULE') || str_contains($value, 'JADWAL')) return 'chat';
        return 'system';
    }

    private function companyNotificationWasRead(string $eventKey): bool
    {
        if (! Schema::hasTable('notification_event_reads')) return false;
        return DB::table('notification_event_reads')
            ->where('id_user', $this->companyUserId)
            ->where('event_key', $eventKey)
            ->exists();
    }

    private function companyNotificationDateGroup(Carbon $date): string
    {
        if ($date->isToday()) return 'HARI INI';
        if ($date->isYesterday()) return 'KEMARIN';
        if ($date->greaterThanOrEqualTo(Carbon::now()->startOfWeek()) && $date->lessThanOrEqualTo(Carbon::now())) return 'MINGGU INI';
        return mb_strtoupper($date->translatedFormat('d M Y'));
    }

    private function notificationsPageData(): array
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('users')) {
            return ['groups' => [], 'counts' => [], 'total' => 0, 'unread' => 0, 'available' => false];
        }

        $events = collect();
        $companyUserId = (int) $this->companyUserId;
        $companyId = (int) $this->companyId;

        // A. Notifikasi persisten untuk akun perusahaan yang sedang masuk.
        $notificationSelect = ['id_notification', 'title', 'message', 'type', 'is_read', 'created_at'];
        if (Schema::hasColumn('notifications', 'action_url')) $notificationSelect[] = 'action_url';
        $stored = DB::table('notifications')
            ->where('id_user', $companyUserId)
            ->orderByDesc('created_at')
            ->orderByDesc('id_notification')
            ->limit(200)
            ->get($notificationSelect);

        foreach ($stored as $row) {
            $type = (string) ($row->type ?? 'SYSTEM');
            $category = $this->companyNotificationCategory($type);
            $date = Carbon::parse($row->created_at);
            $title = (string) $row->title;
            $message = (string) ($row->message ?? 'Ada pembaruan aktivitas pada akun perusahaan.');
            $tags = [];
            $avatar = 'PL';
            $icon = 'bell';
            $actionSection = 'bantuan';
            $actionLabel = 'Lihat Detail';
            $actionUrl = ! empty($row->action_url) ? (string) $row->action_url : null;

            if (strtoupper($type) === 'JOB_VERIFICATION_REVISION_REQUESTED') {
                $category = 'baak';
                $tags = ['Kurasi BAAK', 'Perlu Perbaikan'];
                $avatar = 'BA';
                $icon = 'edit-3';
                $actionSection = 'lowongan';
                $actionLabel = 'Perbaiki Lowongan';
                $actionUrl = $actionUrl ?: route('company.jobs.management', ['filter' => 'revision'], false);
            } elseif ($category === 'chat') {
                $tags = ['Jadwal & Chat', 'Pesan Baru'];
                $avatar = 'CH';
                $icon = 'message-circle';
                $actionSection = 'pesan';
                $actionLabel = 'Buka Chat';

                // notifications has no conversation_id; the current schema links its message event
                // by timestamp. Enrich only when a matching incoming message is actually found.
                if (strtoupper($type) === 'NEW_MESSAGE'
                    && Schema::hasTable('messages')
                    && Schema::hasTable('conversation_participants')) {
                    $matchedMessage = DB::table('messages as m')
                        ->join('conversation_participants as mine', 'mine.id_conversation', '=', 'm.id_conversation')
                        ->join('users as sender', 'sender.id_user', '=', 'm.id_user')
                        ->leftJoin('conversations as c', 'c.id_conversation', '=', 'm.id_conversation')
                        ->where('mine.id_user', $companyUserId)
                        ->where('m.id_user', '<>', $companyUserId)
                        ->whereBetween('m.sent_at', [$date->copy()->subSeconds(5), $date->copy()->addSeconds(5)])
                        ->orderByRaw('ABS(TIMESTAMPDIFF(SECOND, m.sent_at, ?))', [$date->format('Y-m-d H:i:s')])
                        ->first(['m.message', 'sender.full_name', 'c.context_label']);

                    if ($matchedMessage) {
                        $context = $matchedMessage->context_label ? ' pada '.$matchedMessage->context_label : '';
                        $message = trim((string) $matchedMessage->full_name).' mengirim pesan'.$context.': “'.Str::limit((string) $matchedMessage->message, 220).'”';
                        $avatar = collect(preg_split('/\s+/', trim((string) $matchedMessage->full_name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                    }
                }
            } elseif ($category === 'applicants') {
                $tags = ['Pelamar Baru']; $avatar = 'HR'; $icon = 'user-cog';
                $actionSection = 'lowongan'; $actionLabel = 'Tinjau Lamaran';
            } elseif ($category === 'baak') {
                $tags = ['Kurasi BAAK']; $avatar = 'BA'; $icon = 'check';
                $actionSection = 'lowongan'; $actionLabel = 'Lihat Status Publikasi';
            } else {
                $tags = ['Sistem & SPK']; $avatar = 'PL'; $icon = 'file-check';
                $actionSection = 'bantuan'; $actionLabel = 'Lihat Informasi';
            }

            $events->push([
                'key' => 'db:'.$row->id_notification,
                'category' => $category,
                'title' => $title,
                'message' => $message,
                'tags' => $tags,
                'avatar' => $avatar,
                'icon' => $icon,
                'created_at' => $date,
                'date_group' => $this->companyNotificationDateGroup($date),
                'time_label' => $date->locale('id')->diffForHumans(),
                'date_label' => $date->translatedFormat('d M Y, H:i'),
                'is_read' => (bool) $row->is_read,
                'action_section' => $actionSection,
                'action_label' => $actionLabel,
                'action_url' => $actionUrl,
                'meta' => [],
            ]);
        }

        // B. Backfill activity from actual job applications for older records that predate JOB_APPLICATION notifications.
        // New submissions already write to notifications in Student\JobDetail; this fallback avoids leaving this SQL snapshot empty.
        if (Schema::hasTable('job_applications') && Schema::hasTable('jobs') && Schema::hasTable('students')) {
            $applications = DB::table('job_applications as ja')
                ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
                ->join('students as s', 's.id_student', '=', 'ja.id_student')
                ->where('j.id_company', $companyId)
                ->orderByDesc('ja.applied_at')
                ->get(['ja.id_application', 'ja.status', 'ja.applied_at', 'ja.portfolio_url', 'ja.cv_url', 'j.title as job_title', 's.name as student_name', 's.student_number']);

            foreach ($applications as $application) {
                $existingStoredEvent = $stored->contains(function ($notification) use ($application): bool {
                    return strtoupper((string) $notification->type) === 'JOB_APPLICATION'
                        && str_contains((string) $notification->message, (string) $application->student_name)
                        && str_contains((string) $notification->message, (string) $application->job_title);
                });
                if ($existingStoredEvent) continue;

                $date = Carbon::parse($application->applied_at);
                $eventKey = 'company:application:'.$application->id_application;
                $status = strtoupper((string) $application->status);
                $statusLabel = match ($status) {
                    'SUBMITTED' => 'Menunggu tinjauan berkas',
                    'REVIEWING' => 'Sedang ditinjau perusahaan',
                    'ACCEPTED' => 'Diterima',
                    'REJECTED' => 'Tidak dilanjutkan',
                    default => str_replace('_', ' ', $status),
                };
                $message = $application->student_name.' (NPM '.$application->student_number.') mengirim lamaran untuk posisi '.$application->job_title.'. Status saat ini: '.$statusLabel.'.';
                if ($application->portfolio_url) $message .= ' Tautan portofolio tersedia pada berkas lamaran.';

                $events->push([
                    'key' => $eventKey,
                    'category' => 'applicants',
                    'title' => 'Lamaran baru diterima · '.$application->job_title,
                    'message' => $message,
                    'tags' => ['Pelamar Baru', $statusLabel],
                    'avatar' => collect(preg_split('/\s+/', trim((string) $application->student_name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode(''),
                    'icon' => 'user-round-plus',
                    'created_at' => $date,
                    'date_group' => $this->companyNotificationDateGroup($date),
                    'time_label' => $date->locale('id')->diffForHumans(),
                    'date_label' => $date->translatedFormat('d M Y, H:i'),
                    'is_read' => $this->companyNotificationWasRead($eventKey),
                    'action_section' => 'lowongan',
                    'action_label' => 'Tinjau Berkas Portofolio',
                    'action_url' => route('company.applicants.index', ['job' => (int) DB::table('job_applications')->where('id_application', $application->id_application)->value('id_job')], false),
                    'meta' => array_values(array_filter(['NPM '.$application->student_number, $application->cv_url ? 'CV tersedia' : null, $application->portfolio_url ? 'Portofolio tersedia' : 'Portofolio belum dilampirkan'])),
                ]);
            }
        }

        // C. Company verification is a real system event in this schema (verified_at), not a fabricated SPK record.
        if (Schema::hasTable('company_verifications')) {
            $verification = DB::table('company_verifications')->where('id_company', $companyId)->orderByDesc('id_verification')->first();
            if ($verification && $verification->verified_at) {
                $eventKey = 'company:verification:'.$verification->id_verification;
                $alreadyNotified = $stored->contains(fn ($notification) => in_array(strtoupper((string) $notification->type), ['COMPANY_VERIFICATION', 'COMPANY_VERIFIED', 'COMPANY_REJECTED'], true));
                if (! $alreadyNotified) {
                    $date = Carbon::parse($verification->verified_at);
                    $approved = strtoupper((string) $verification->verification_status) === 'APPROVED';
                    $events->push([
                        'key' => $eventKey,
                        'category' => 'system',
                        'title' => $approved ? 'Verifikasi mitra perusahaan disetujui' : 'Status verifikasi perusahaan diperbarui',
                        'message' => $approved
                            ? 'Profil '.$this->companyData['name'].' telah berstatus terverifikasi oleh pengelola POLAR.'
                            : 'Status verifikasi profil perusahaan: '.str_replace('_', ' ', (string) $verification->verification_status).'.',
                        'tags' => ['Sistem POLAR', 'Verifikasi Mitra'],
                        'avatar' => 'PL', 'icon' => 'shield',
                        'created_at' => $date,
                        'date_group' => $this->companyNotificationDateGroup($date),
                        'time_label' => $date->locale('id')->diffForHumans(),
                        'date_label' => $date->translatedFormat('d M Y, H:i'),
                        'is_read' => $this->companyNotificationWasRead($eventKey),
                        'action_section' => 'profil', 'action_label' => 'Lihat Profil Perusahaan', 'action_url' => route('company.module', ['section' => 'profil'], false),
                        'meta' => ['Status '.$verification->verification_status],
                    ]);
                }
            }
        }

        // D. Keep only BAAK-related job status events that actually exist in the jobs table.
        if (Schema::hasTable('jobs')) {
            $baakJobs = DB::table('jobs')->where('id_company', $companyId)
                ->where(function ($query): void {
                    $query->whereRaw('UPPER(status) LIKE ?', ['%BAAK%'])
                        ->orWhereRaw('UPPER(status) LIKE ?', ['%CURASI%']);
                })->orderByDesc('updated_at')->get(['id_job', 'title', 'status', 'updated_at']);
            foreach ($baakJobs as $job) {
                $eventKey = 'company:baak-job:'.$job->id_job.':'.$job->status.':'.$job->updated_at;
                $date = Carbon::parse($job->updated_at);
                $events->push([
                    'key' => $eventKey, 'category' => 'baak',
                    'title' => 'Pembaruan kurasi BAAK · '.$job->title,
                    'message' => 'Status publikasi lowongan saat ini: '.str_replace('_', ' ', (string) $job->status).'.',
                    'tags' => ['Kurasi BAAK', str_replace('_', ' ', (string) $job->status)],
                    'avatar' => 'BA', 'icon' => 'check',
                    'created_at' => $date, 'date_group' => $this->companyNotificationDateGroup($date),
                    'time_label' => $date->locale('id')->diffForHumans(), 'date_label' => $date->translatedFormat('d M Y, H:i'),
                    'is_read' => $this->companyNotificationWasRead($eventKey),
                    'action_section' => 'lowongan', 'action_label' => 'Lihat Status Publikasi', 'action_url' => route('company.jobs.management', [], false), 'meta' => [],
                ]);
            }
        }

        $events = $events->sortByDesc(fn ($event) => $event['created_at']->timestamp)->values();
        $counts = [
            'all' => $events->count(),
            'applicants' => $events->where('category', 'applicants')->count(),
            'baak' => $events->where('category', 'baak')->count(),
            'chat' => $events->where('category', 'chat')->count(),
            'system' => $events->where('category', 'system')->count(),
        ];
        $unread = $events->where('is_read', false)->count();

        if (trim($this->search) !== '') {
            $term = mb_strtolower(trim($this->search));
            $events = $events->filter(function ($event) use ($term): bool {
                $haystack = mb_strtolower($event['title'].' '.$event['message'].' '.implode(' ', $event['tags']).' '.implode(' ', $event['meta']));
                return str_contains($haystack, $term);
            })->values();
        }
        if ($this->notificationFilter !== 'all') {
            $events = $events->where('category', $this->notificationFilter)->values();
        }

        $groups = $events->groupBy('date_group')->map(function ($items, $label): array {
            return [
                'label' => $label,
                'count' => $items->count(),
                'items' => $items->values()->all(),
            ];
        })->values()->all();

        return [
            'groups' => $groups,
            'counts' => $counts,
            'total' => $counts['all'],
            'unread' => $unread,
            'available' => true,
        ];
    }

    public function render()
    {
        $this->ensureCompanyResolved();
        $meta = self::PAGE_META[$this->section];

        $pageData = match ($this->section) {
            'lowongan' => $this->jobsPageData(),
            'talenta' => $this->talentPageData(),
            'pesan' => $this->messagesPageData(),
            'profil' => $this->profilePageData(),
            'bantuan' => $this->supportPageData(),
            'notifikasi' => $this->notificationsPageData(),
            default => [],
        };

        // companyData is passed to the page view AND the shared layout/sidebar.
        return view('livewire.company.'.$this->section, array_merge($pageData, [
            'companyData' => $this->companyData,
            'notice' => $this->notice,
        ]))->layout('layouts.company', [
            'activeMenu' => $meta['active'],
            'pageTitle' => $meta['title'],
            'companyData' => $this->companyData,
        ]);
    }
}
