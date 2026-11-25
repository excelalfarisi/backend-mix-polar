<?php

namespace App\Livewire\Company;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class JobPublished extends Component
{
    public string $search = '';
    public int $jobId;

    private ?int $companyId = null;
    private array $companyData = [];

    public function mount(int $job): void
    {
        $this->resolveCompany();
        $this->jobId = $job;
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
            $userId = DB::table('users')
                ->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))
                ->where('role', 'COMPANY')
                ->value('id_user');
        }

        abort_unless($userId, 403, 'Silakan masuk menggunakan akun perusahaan.');
        $company = DB::table('companies as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)
            ->first(['c.id_company', 'c.company_name', 'c.address', 'c.logo', 'u.full_name as pic_name']);
        abort_unless($company, 403, 'Profil perusahaan belum terdaftar.');

        $verification = Schema::hasTable('company_verifications')
            ? DB::table('company_verifications')->where('id_company', $company->id_company)->orderByDesc('id_verification')->first(['verification_status'])
            : null;

        $this->companyId = (int) $company->id_company;
        $verificationStatus = (string) ($verification->verification_status ?? 'BELUM DIVERIFIKASI');
        $this->companyData = [
            'id' => $this->companyId,
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? ''),
            'logo' => $company->logo,
            'pic_name' => (string) ($company->pic_name ?? 'PIC Perusahaan'),
            'verification_status' => $verificationStatus,
            'verified' => $verificationStatus === 'APPROVED',
        ];
    }

    public function render()
    {
        if (! $this->companyId || $this->companyData === []) {
            $this->resolveCompany();
        }

        $job = DB::table('jobs as j')
            ->join('job_categories as jc', 'jc.id_job_category', '=', 'j.id_job_category')
            ->leftJoin('job_details as jd', 'jd.id_job', '=', 'j.id_job')
            ->where('j.id_job', $this->jobId)
            ->where('j.id_company', $this->companyId)
            ->first([
                'j.id_job', 'j.title', 'j.description', 'j.location', 'j.job_type',
                'j.salary_min', 'j.salary_max', 'j.deadline', 'j.status', 'j.created_at',
                'jc.name as category_name', 'jd.employment_type', 'jd.contract_duration',
                'jd.placement_address', 'jd.benefits',
                'jd.responsibilities', 'jd.recommended_majors', 'jd.required_competencies',
                'jd.preferred_competencies', 'jd.work_model', 'jd.minimum_semester',
                'jd.minimum_gpa', 'jd.baak_review_status', 'jd.baak_review_submitted_at',
            ]);

        abort_unless($job, 404, 'Lowongan tidak ditemukan pada akun perusahaan ini.');

        $skills = DB::table('job_skills as js')
            ->join('skills as s', 's.id_skill', '=', 'js.id_skill')
            ->where('js.id_job', $this->jobId)
            ->orderBy('s.name')
            ->pluck('s.name')->all();

        $decode = static function ($value): array {
            if (is_array($value)) return $value;
            $decoded = json_decode((string) $value, true);
            return is_array($decoded) ? $decoded : [];
        };

        $reference = 'LWG-'.Carbon::parse($job->created_at)->format('Y').'-'.str_pad((string) $this->companyId, 3, '0', STR_PAD_LEFT).'-'.str_pad((string) $job->id_job, 3, '0', STR_PAD_LEFT);
        $salary = 'Rp '.number_format((float) $job->salary_min, 0, ',', '.').' - Rp '.number_format((float) $job->salary_max, 0, ',', '.').' / bln';

        return view('livewire.company.job-published', [
            'company' => $this->companyData,
            'job' => $job,
            'reference' => $reference,
            'salary' => $salary,
            'skills' => $skills,
            'benefits' => $decode($job->benefits),
            'responsibilities' => $decode($job->responsibilities),
            'majors' => $decode($job->recommended_majors),
            'requiredCompetencies' => $decode($job->required_competencies),
            'preferredCompetencies' => $decode($job->preferred_competencies),
            'createdLabel' => Carbon::parse($job->created_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            'reviewStatus' => strtoupper((string) ($job->baak_review_status ?? 'PENDING')),
        ])->layout('layouts.company', [
            'activeMenu' => '',
            'pageTitle' => 'Publikasi Lowongan Berhasil',
            'companyData' => $this->companyData,
        ]);
    }
}
