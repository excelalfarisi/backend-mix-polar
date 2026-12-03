<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Dashboard extends Component
{
    use ResolvesAdmin;

    public string $priorityTab = 'companies';
    public string $successNotice = '';
    public string $errorNotice = '';

    public function mount(): void
    {
        $this->requireAdmin();

        // Open the tab that actually has work waiting in this database.
        if ($this->pendingCompanyActionCount() === 0 && $this->pendingJobCount() > 0) {
            $this->priorityTab = 'jobs';
        }
    }

    public function showPriorityTab(string $tab): void
    {
        $this->requireAdmin();
        abort_unless(in_array($tab, ['companies', 'jobs'], true), 422);
        $this->priorityTab = $tab;
    }

    public function approveCompany(int $companyId): void
    {
        $this->requireAdmin();
        $this->successNotice = '';
        $this->errorNotice = '';

        try {
            $companyName = $this->reviewCompanyVerification($companyId, 'APPROVED');
            $this->successNotice = 'Akun perusahaan '.$companyName.' telah disetujui dan sekarang dapat login.';
        } catch (\Throwable $exception) {
            report($exception);
            $this->errorNotice = 'Persetujuan belum berhasil disimpan. Muat ulang antrean dan periksa status perusahaan. Jika masih gagal, periksa storage/logs/laravel.log.';
        }
    }

    public function dismissNotice(): void
    {
        $this->requireAdmin();
        $this->successNotice = '';
        $this->errorNotice = '';
    }

    public function approveJob(int $jobId): void
    {
        $this->requireAdmin();
        $this->successNotice = '';
        $this->errorNotice = '';

        try {
            $jobTitle = $this->reviewJobVerification($jobId, 'APPROVED');
            $this->successNotice = 'Lowongan “'.$jobTitle.'” berhasil disetujui dan dipublikasikan.';
        } catch (\Throwable $exception) {
            report($exception);
            $this->errorNotice = 'Persetujuan lowongan belum berhasil. Muat ulang antrean dan periksa storage/logs/laravel.log.';
        }
    }

    private function latestCompanyVerificationQuery()
    {
        $latest = DB::table('company_verifications')
            ->select('id_company')
            ->selectRaw('MAX(id_verification) AS latest_verification_id')
            ->groupBy('id_company');

        return DB::table('companies as c')
            ->leftJoinSub($latest, 'latest_v', function ($join): void {
                $join->on('latest_v.id_company', '=', 'c.id_company');
            })
            ->leftJoin('company_verifications as v', 'v.id_verification', '=', 'latest_v.latest_verification_id');
    }

    private function pendingCompanyActionCount(): int
    {
        // Companies without a verification row are treated as pending so older
        // registrations can be reviewed instead of disappearing from the queue.
        if (! Schema::hasTable('companies') || ! Schema::hasTable('company_verifications')) return 0;

        return (int) $this->latestCompanyVerificationQuery()
            ->where(function ($query): void {
                $query->whereNull('v.verification_status')->orWhere('v.verification_status', 'PENDING');
            })
            ->distinct()
            ->count('c.id_company');
    }

    private function pendingJobCount(): int
    {
        if (! Schema::hasTable('jobs')) return 0;
        $query = DB::table('jobs as j');
        $statuses = ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_REVIEW', 'PENDING_ADMIN', 'IN_REVIEW'];
        if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'id_job') && Schema::hasColumn('job_details', 'baak_review_status')) {
            $query->leftJoin('job_details as d', 'd.id_job', '=', 'j.id_job')
                ->where(function ($pending) use ($statuses): void {
                    // Check both columns independently. A legacy default value
                    // in job_details must not hide PENDING_VERIFICATION in jobs.
                    $pending->whereIn(DB::raw("UPPER(COALESCE(j.status, ''))"), $statuses)
                        ->orWhereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), ''))"), $statuses);
                });
        } else {
            $query->whereIn(DB::raw('UPPER(j.status)'), $statuses);
        }
        return (int) $query->distinct()->count('j.id_job');
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $has = static fn (string $table): bool => Schema::hasTable($table);

        $totalCompanies = $has('companies') ? DB::table('companies')->count() : 0;

        $verifiedCompanies = 0;
        $pendingCompanies = 0;
        if ($has('company_verifications') && $has('companies')) {
            $verifiedCompanies = $this->latestCompanyVerificationQuery()
                ->where('v.verification_status', 'APPROVED')
                ->distinct()
                ->count('c.id_company');

            $pendingCompanies = $this->latestCompanyVerificationQuery()
                ->where(function ($query): void {
                    $query->whereNull('v.verification_status')->orWhere('v.verification_status', 'PENDING');
                })
                ->distinct()
                ->count('c.id_company');
        }

        $companiesNotApproved = max(0, $totalCompanies - $verifiedCompanies);
        $pendingLegalDocuments = $has('company_legal_documents')
            ? DB::table('company_legal_documents')->where('verification_status', 'PENDING')->count()
            : 0;
        $pendingCompanyActions = $pendingCompanies;
        $pendingJobs = $this->pendingJobCount();

        $activeJobQuery = null;
        if ($has('jobs')) {
            $activeJobQuery = DB::table('jobs as j')->whereIn('j.status', ['PUBLISHED', 'ACTIVE', 'OPEN']);
            if ($has('job_details')) {
                $activeJobQuery->leftJoin('job_details as d', 'd.id_job', '=', 'j.id_job')
                    ->where(function ($query): void {
                        $query->whereNull('d.baak_review_status')
                            ->orWhere('d.baak_review_status', 'APPROVED');
                    });
            }
        }
        $activeJobs = $activeJobQuery ? (clone $activeJobQuery)->distinct()->count('j.id_job') : 0;

        $activeMbkmPositions = 0;
        if ($has('jobs') && $has('job_details') && Schema::hasColumn('job_details', 'conversion_sks')) {
            $activeMbkmQuery = DB::table('job_details as d')
                ->join('jobs as j', 'j.id_job', '=', 'd.id_job')
                ->whereIn('j.status', ['PUBLISHED', 'ACTIVE', 'OPEN'])
                ->whereNotNull('d.conversion_sks')
                ->where('d.conversion_sks', '>', 0)
                ->where(function ($query): void {
                    $query->whereNull('d.baak_review_status')->orWhere('d.baak_review_status', 'APPROVED');
                });
            $activeMbkmPositions = (int) $activeMbkmQuery->sum('d.quota_students');
        }

        $activeGigs = $has('gigs')
            ? DB::table('gigs')->whereIn('status', ['ACTIVE', 'PUBLISHED', 'OPEN'])->count()
            : 0;

        // Match the dashboard metric in the reference design: MBKM student
        // quota plus active service listings. Fall back to active job count
        // only when this database has no MBKM quota data.
        $activePrimaryMetric = ($activeMbkmPositions + $activeGigs) > 0
            ? $activeMbkmPositions + $activeGigs
            : $activeJobs;
        $activePrimaryUnit = ($activeMbkmPositions + $activeGigs) > 0 ? 'Posisi' : 'Lowongan';

        $activeOrderStatuses = ['WAITING_CONFIRMATION', 'IN_PROGRESS', 'REVISION'];
        $activeProjectOrders = $has('orders')
            ? DB::table('orders')->whereIn('status', $activeOrderStatuses)->count()
            : 0;
        $activeProjectValue = $has('orders')
            ? (float) DB::table('orders')->whereIn('status', $activeOrderStatuses)->sum('price')
            : 0.0;

        $pendingCompanyRows = collect();
        if ($has('company_verifications') && $has('companies')) {
            $pendingCompanyRows = $this->latestCompanyVerificationQuery()
                ->leftJoin('users as u', 'u.id_user', '=', 'c.id_user')
                ->where(function ($query): void {
                    $query->whereNull('v.verification_status')->orWhere('v.verification_status', 'PENDING');
                })
                ->orderByDesc('c.created_at')
                ->limit(5)
                ->get([
                    'c.id_company', 'c.company_name', 'c.address', 'c.created_at',
                    'u.full_name as pic_name', DB::raw("COALESCE(v.verification_status, 'PENDING') as verification_status"),
                ]);
        }

        $pendingJobRows = collect();
        if ($has('jobs') && $has('companies')) {
            $jobQueue = DB::table('jobs as j')
                ->join('companies as c', 'c.id_company', '=', 'j.id_company')
                ->leftJoin('users as u', 'u.id_user', '=', 'c.id_user');
            $hasDetails = $has('job_details') && Schema::hasColumn('job_details', 'id_job');
            if ($hasDetails) $jobQueue->leftJoin('job_details as d', 'd.id_job', '=', 'j.id_job');
            $pendingStatuses = ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_REVIEW', 'PENDING_ADMIN', 'IN_REVIEW'];
            if ($hasDetails && Schema::hasColumn('job_details', 'baak_review_status')) {
                $jobQueue->where(function ($pending) use ($pendingStatuses): void {
                    $pending->whereIn(DB::raw("UPPER(COALESCE(j.status, ''))"), $pendingStatuses)
                        ->orWhereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), ''))"), $pendingStatuses);
                });
            } else {
                $jobQueue->whereIn(DB::raw('UPPER(j.status)'), $pendingStatuses);
            }
            $jobQueue->orderByRaw($hasDetails && Schema::hasColumn('job_details', 'baak_review_submitted_at') ? 'COALESCE(d.baak_review_submitted_at, j.created_at) DESC' : 'j.created_at DESC');
            $jobSelect = [
                'j.id_job', 'j.title', 'j.status', 'j.created_at', 'j.location', 'c.company_name',
                'u.full_name as pic_name',
                $hasDetails && Schema::hasColumn('job_details', 'quota_students') ? 'd.quota_students' : DB::raw('NULL as quota_students'),
                $hasDetails && Schema::hasColumn('job_details', 'conversion_sks') ? 'd.conversion_sks' : DB::raw('NULL as conversion_sks'),
                $hasDetails && Schema::hasColumn('job_details', 'baak_review_status') ? 'd.baak_review_status' : DB::raw('NULL as baak_review_status'),
                $hasDetails && Schema::hasColumn('job_details', 'baak_review_submitted_at') ? 'd.baak_review_submitted_at' : DB::raw('NULL as baak_review_submitted_at'),
            ];
            $pendingJobRows = $jobQueue->limit(5)->get($jobSelect);
        }

        return view('livewire.admin.dashboard', compact(
            'totalCompanies', 'verifiedCompanies', 'companiesNotApproved',
            'pendingCompanies', 'pendingLegalDocuments', 'pendingCompanyActions',
            'activeJobs', 'activeMbkmPositions', 'activeGigs', 'activePrimaryMetric', 'activePrimaryUnit',
            'activeProjectOrders', 'activeProjectValue', 'pendingJobs', 'pendingCompanyRows', 'pendingJobRows'
        ))->layout('layouts.admin', [
            'activeMenu' => 'dashboard',
            'pageTitle' => 'Dashboard Statistik',
            'adminUser' => $admin,
        ]);
    }
}
