<?php

namespace App\Livewire\Company;

use App\Support\CompanyAccountPhoto;
use App\Support\CompanyLogoUrl;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Dashboard extends Component
{
    public string $search = '';
    public string $jobFilter = 'active';
    public string $notice = '';

    private ?int $companyId = null;
    private array $companyData = [];

    public function mount(): void
    {
        $this->resolveCompany();
    }

    private function resolveCompany(): void
    {
        abort_unless(Schema::hasTable('companies') && Schema::hasTable('users'), 503, 'Data perusahaan belum tersedia.');

        $userId = null;

        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403, 'Halaman ini hanya untuk akun perusahaan.');
            $userId = $user->id_user ?? $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $demoEmail = config('polar.demo_company_email', 'demo.company.telkom@polar.test');
            $demoUser = DB::table('users')
                ->where('email', $demoEmail)
                ->where('role', 'COMPANY')
                ->first(['id_user']);
            $userId = $demoUser?->id_user;
        }

        abort_unless($userId, 403, 'Silakan masuk menggunakan akun perusahaan.');

        $company = DB::table('companies as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)
            ->first([
                'c.id_company', 'c.id_user', 'c.company_name', 'c.description',
                'c.address', 'c.phone', 'c.website', 'c.logo', 'c.updated_at',
                'u.full_name as pic_name', 'u.email as pic_email', 'u.phone as pic_phone',
            ]);

        abort_unless($company, 403, 'Profil perusahaan untuk akun ini belum terdaftar.');

        $this->companyId = (int) $company->id_company;
        $verification = null;
        if (Schema::hasTable('company_verifications')) {
            $verification = DB::table('company_verifications')
                ->where('id_company', $this->companyId)
                ->orderByDesc('id_verification')
                ->first(['verification_status', 'verified_at', 'rejection_reason']);
        }

        $profile = null;
        if (Schema::hasTable('company_profile_details')) {
            $profile = DB::table('company_profile_details')
                ->where('id_company', $this->companyId)
                ->first(['industry_sector', 'ownership_type', 'employee_scale']);
        }

        $picPhotoPath = Schema::hasTable('company_account_profiles')
            ? DB::table('company_account_profiles')->where('id_company', $this->companyId)->where('id_user', $userId)->value('profile_photo')
            : null;
        $this->companyData = [
            'id' => $this->companyId,
            'user_id' => (int) $userId,
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? 'Lokasi belum diisi'),
            'description' => (string) ($company->description ?? ''),
            'website' => (string) ($company->website ?? ''),
            'logo' => $company->logo,
            'logo_url' => CompanyLogoUrl::make($company->logo ?? null, $this->companyId, $company->updated_at ?? null),
            'pic_photo_url' => CompanyAccountPhoto::url($picPhotoPath, $this->companyId, $userId),
            'pic_name' => (string) ($company->pic_name ?: 'PIC Perusahaan'),
            'pic_email' => (string) ($company->pic_email ?? ''),
            'pic_phone' => (string) ($company->pic_phone ?? $company->phone ?? ''),
            'verification_status' => (string) ($verification->verification_status ?? 'BELUM DIVERIFIKASI'),
            'verified' => ($verification->verification_status ?? null) === 'APPROVED',
            'industry' => (string) ($profile->industry_sector ?? ''),
            'ownership' => (string) ($profile->ownership_type ?? ''),
            'employee_scale' => (string) ($profile->employee_scale ?? ''),
        ];
    }

    public function setFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['active', 'all'], true), 422);
        $this->jobFilter = $filter;
    }

    public function showComingSoon(string $feature): void
    {
        $allowed = [
            'jobs' => 'Modul Manajemen Lowongan akan menjadi tahap berikutnya. Data dashboard sudah terhubung dengan tabel lowongan perusahaan.',
            'applicants' => 'Modul seleksi dan detail pelamar akan kita kerjakan setelah Beranda Perusahaan selesai.',
            'create' => 'Form Pasang Lowongan Baru akan dibuat pada modul Manajemen Lowongan. Untuk saat ini dashboard hanya membaca data lowongan yang sudah tersimpan.',
            'talent' => 'Modul Pencarian Talenta akan kita kerjakan setelah dashboard perusahaan.',
            'messages' => 'Modul Chat / Pesan Perusahaan akan disambungkan ke percakapan mahasiswa pada tahap berikutnya.',
            'notifications' => 'Modul Notifikasi Perusahaan akan menggunakan peristiwa yang sama dengan notifikasi mahasiswa.',
            'profile' => 'Modul Profil Perusahaan akan mengelola data companies dan company_profile_details.',
            'support' => 'Pusat Bantuan & Laporan menunggu desain Figma yang akan kamu kirim.',
        ];
        $this->notice = $allowed[$feature] ?? 'Fitur ini akan dikerjakan pada tahap berikutnya.';
    }

    private function companyJobsQuery()
    {
        $query = DB::table('jobs as j')->where('j.id_company', $this->companyId);

        if (Schema::hasTable('job_categories')) {
            $query->leftJoin('job_categories as jc', 'jc.id_job_category', '=', 'j.id_job_category')
                ->addSelect('jc.name as category_name');
        } else {
            $query->addSelect(DB::raw("'Kategori belum diatur' AS category_name"));
        }

        if (Schema::hasTable('job_details')) {
            $query->leftJoin('job_details as jd', 'jd.id_job', '=', 'j.id_job')
                ->addSelect('jd.quota_students', 'jd.conversion_sks')
                ->when(Schema::hasColumn('job_details', 'employment_type'), fn ($q) => $q->addSelect('jd.employment_type'), fn ($q) => $q->addSelect(DB::raw('NULL AS employment_type')))
                ->when(Schema::hasColumn('job_details', 'contract_duration'), fn ($q) => $q->addSelect('jd.contract_duration'), fn ($q) => $q->addSelect(DB::raw('NULL AS contract_duration')))
                ->when(Schema::hasColumn('job_details', 'baak_review_status'), fn ($q) => $q->addSelect('jd.baak_review_status'));
        } else {
            $query->addSelect(DB::raw('NULL AS quota_students'), DB::raw('NULL AS conversion_sks'), DB::raw('NULL AS employment_type'), DB::raw('NULL AS contract_duration'), DB::raw('NULL AS baak_review_status'));
        }

        if (Schema::hasTable('job_applications')) {
            $query->addSelect([
                DB::raw('(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job) AS applicants_count'),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job AND ja.status = 'SUBMITTED') AS new_applicants_count"),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job AND ja.status = 'REVIEWING') AS reviewing_count"),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job AND ja.status IN ('ACCEPTED','HIRED','ONBOARDING')) AS accepted_count"),
            ]);
        } else {
            $query->addSelect(DB::raw('0 AS applicants_count'), DB::raw('0 AS new_applicants_count'), DB::raw('0 AS reviewing_count'), DB::raw('0 AS accepted_count'));
        }

        return $query->addSelect([
            'j.id_job', 'j.title', 'j.description', 'j.location', 'j.job_type',
            'j.salary_min', 'j.salary_max', 'j.deadline', 'j.status', 'j.created_at',
        ]);
    }

    private function dashboardData(): array
    {
        $today = Carbon::today()->toDateString();
        $jobsBase = DB::table('jobs')->where('id_company', $this->companyId);
        $activeJobs = clone $jobsBase;
        if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status')) {
            $activeJobs->leftJoin('job_details as jd_active', 'jd_active.id_job', '=', 'jobs.id_job')
                ->where(function ($query) {
                    $query->whereNull('jd_active.baak_review_status')
                        ->orWhere('jd_active.baak_review_status', 'APPROVED');
                });
        }
        $activeJobs->where('jobs.status', 'PUBLISHED')
            ->where(function ($query) use ($today) {
                $query->whereNull('jobs.deadline')->orWhere('jobs.deadline', '>=', $today);
            });
        // Only postings already cleared by BAAK count as active for student discovery.
        if (empty($this->companyData['verified'])) {
            $activeJobs->whereRaw('1 = 0');
        }

        $totalJobs = (clone $jobsBase)->count();
        $activeCount = (clone $activeJobs)->count();
        $newThisWeek = (clone $jobsBase)->where('created_at', '>=', now()->startOfWeek())->count();

        $applicationBase = null;
        if (Schema::hasTable('job_applications')) {
            $applicationBase = DB::table('job_applications as ja')
                ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
                ->where('j.id_company', $this->companyId);
        }

        $totalApplicants = $applicationBase ? (clone $applicationBase)->count() : 0;
        $submitted = $applicationBase ? (clone $applicationBase)->where('ja.status', 'SUBMITTED')->count() : 0;
        $reviewing = $applicationBase ? (clone $applicationBase)->where('ja.status', 'REVIEWING')->count() : 0;
        $accepted = $applicationBase ? (clone $applicationBase)->whereIn('ja.status', ['ACCEPTED', 'HIRED', 'ONBOARDING'])->count() : 0;
        $rejected = $applicationBase ? (clone $applicationBase)->where('ja.status', 'REJECTED')->count() : 0;
        $uniqueApplicants = $applicationBase ? (clone $applicationBase)->distinct('ja.id_student')->count('ja.id_student') : 0;

        $jobsQuery = $this->companyJobsQuery();
        if ($this->jobFilter === 'active') {
            $jobsQuery->where('j.status', 'PUBLISHED')
                ->where(function ($query) use ($today) {
                    $query->whereNull('j.deadline')->orWhere('j.deadline', '>=', $today);
                });
            if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status')) {
                $jobsQuery->where(function ($query) {
                    $query->whereNull('jd.baak_review_status')
                        ->orWhere('jd.baak_review_status', 'APPROVED');
                });
            }
            if (empty($this->companyData['verified'])) {
                $jobsQuery->whereRaw('1 = 0');
            }
        }
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $jobsQuery->where(function ($query) use ($term) {
                $query->where('j.title', 'LIKE', $term)
                    ->orWhere('j.location', 'LIKE', $term)
                    ->orWhere('j.job_type', 'LIKE', $term);
            });
        }

        $jobs = $jobsQuery->orderByDesc('j.created_at')->limit(8)->get();
        $jobIds = $jobs->pluck('id_job')->map(fn ($id) => (int) $id)->all();
        $skillsByJob = [];
        if ($jobIds && Schema::hasTable('job_skills') && Schema::hasTable('skills')) {
            $skills = DB::table('job_skills as js')
                ->join('skills as s', 's.id_skill', '=', 'js.id_skill')
                ->whereIn('js.id_job', $jobIds)
                ->orderBy('s.name')
                ->get(['js.id_job', 's.name']);
            foreach ($skills as $skill) {
                $skillsByJob[(int) $skill->id_job][] = $skill->name;
            }
        }

        $jobCards = $jobs->map(function ($job) use ($skillsByJob, $today): array {
            $deadline = $job->deadline ? Carbon::parse($job->deadline) : null;
            $contractDuration = (string) ($job->contract_duration ?? '');
            if ($contractDuration === '' && str_contains(strtoupper((string) $job->job_type), 'KONTRAK')
                && preg_match('/(\d+\s*(?:BULAN|TAHUN))/i', (string) $job->job_type, $durationMatch)) {
                $contractDuration = mb_convert_case(mb_strtolower($durationMatch[1]), MB_CASE_TITLE, 'UTF-8');
            }
            $employmentLabel = ($job->employment_type ?? null) === 'CONTRACT'
                ? 'Karyawan Kontrak'
                : ((($job->employment_type ?? null) === 'PERMANENT')
                    ? 'Karyawan Tetap'
                    : (str_contains(strtoupper((string) $job->job_type), 'KONTRAK') ? 'Karyawan Kontrak' : ($job->job_type ?? 'Belum diatur')));
            $status = (string) $job->status;
            $isExpired = $deadline && $deadline->lt(Carbon::parse($today));
            $salaryMin = $job->salary_min !== null ? (float) $job->salary_min : null;
            $salaryMax = $job->salary_max !== null ? (float) $job->salary_max : null;
            $salary = 'Kompensasi belum dicantumkan';
            if ($salaryMin !== null && $salaryMax !== null) {
                $salary = 'Rp '.number_format($salaryMin, 0, ',', '.').' – Rp '.number_format($salaryMax, 0, ',', '.').' / bln';
            } elseif ($salaryMin !== null || $salaryMax !== null) {
                $amount = $salaryMin ?? $salaryMax;
                $salary = 'Rp '.number_format($amount, 0, ',', '.').' / bln';
            }

            return [
                'id' => (int) $job->id_job,
                'title' => (string) $job->title,
                'description' => (string) ($job->description ?? ''),
                'category' => (string) ($job->category_name ?? 'Kategori belum diatur'),
                'location' => (string) ($job->location ?? 'Lokasi belum diisi'),
                'job_type' => (string) ($job->job_type ?? 'Jenis pekerjaan belum diatur'),
                'employment_type' => (string) ($job->employment_type ?? ''),
                'employment_label' => $employmentLabel,
                'contract_duration' => $contractDuration,
                'salary' => $salary,
                'deadline' => $deadline?->translatedFormat('d M Y') ?? 'Tidak ditentukan',
                'deadline_days' => $deadline ? (int) now()->startOfDay()->diffInDays($deadline, false) : null,
                'status' => $status,
                'company_verified' => !empty($this->companyData['verified']),
                'expired' => (bool) $isExpired,
                'quota' => $job->quota_students !== null ? (int) $job->quota_students : null,
                'conversion_sks' => $job->conversion_sks !== null ? (int) $job->conversion_sks : null,
                'baak_review_status' => (string) ($job->baak_review_status ?? 'APPROVED'),
                'applicants' => (int) ($job->applicants_count ?? 0),
                'new_applicants' => (int) ($job->new_applicants_count ?? 0),
                'reviewing' => (int) ($job->reviewing_count ?? 0),
                'accepted' => (int) ($job->accepted_count ?? 0),
                'skills' => $skillsByJob[(int) $job->id_job] ?? [],
                'created_at' => $job->created_at ? Carbon::parse($job->created_at)->translatedFormat('d M Y') : '',
            ];
        })->all();

        $categorySummary = collect($jobCards)
            ->where('status', 'PUBLISHED')
            ->groupBy('category')
            ->map(fn ($rows, $category) => ['category' => $category, 'count' => $rows->count()])
            ->values()->take(3)->all();

        return [
            'company' => $this->companyData,
            'stats' => [
                'total_jobs' => $totalJobs,
                'active_jobs' => $activeCount,
                'applicants' => $totalApplicants,
                'unique_applicants' => $uniqueApplicants,
                'submitted' => $submitted,
                'reviewing' => $reviewing,
                'accepted' => $accepted,
                'rejected' => $rejected,
                'new_jobs_week' => $newThisWeek,
                'category_summary' => $categorySummary,
            ],
            'jobs' => $jobCards,
            'pipeline' => [
                'submitted' => $submitted,
                'reviewing' => $reviewing,
                'accepted' => $accepted,
                'rejected' => $rejected,
            ],
        ];
    }

    public function render()
    {
        // Livewire rehydrates public state only; resolve scoped company again for each request.
        if (! $this->companyId || $this->companyData === []) {
            $this->resolveCompany();
        }

        return view('livewire.company.dashboard', $this->dashboardData())
            ->layout('layouts.company', [
                'activeMenu' => 'home',
                'pageTitle' => 'Beranda Perusahaan',
                'companyData' => $this->companyData,
            ]);
    }
}
