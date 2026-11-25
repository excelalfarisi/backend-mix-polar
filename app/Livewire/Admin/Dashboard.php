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
        $companyName = $this->reviewCompanyVerification($companyId, 'APPROVED');
        $this->successNotice = 'Legalitas dan akun '.$companyName.' telah disetujui. Status verifikasi perusahaan kini APPROVED.';
    }

    public function dismissNotice(): void
    {
        $this->requireAdmin();
        $this->successNotice = '';
    }

    public function approveJob(int $jobId): void
    {
        $this->requireAdmin();
        abort_unless(Schema::hasTable('job_details') && Schema::hasTable('jobs'), 404);

        $detail = DB::table('job_details')
            ->where('id_job', $jobId)
            ->whereIn('baak_review_status', ['PENDING', 'SUBMITTED', 'UNDER_REVIEW'])
            ->first();
        abort_unless($detail, 404);

        DB::transaction(function () use ($jobId): void {
            DB::table('job_details')->where('id_job', $jobId)->update([
                'baak_review_status' => 'APPROVED',
                'baak_reviewed_at' => now(),
                'baak_review_note' => null,
            ]);

            DB::table('jobs')->where('id_job', $jobId)->update([
                'status' => 'PUBLISHED',
                'updated_at' => now(),
            ]);

            $job = DB::table('jobs as j')
                ->join('companies as c', 'c.id_company', '=', 'j.id_company')
                ->where('j.id_job', $jobId)
                ->first(['j.title', 'c.id_user']);

            if ($job && Schema::hasTable('notifications')) {
                DB::table('notifications')->insert([
                    'id_user' => $job->id_user,
                    'title' => 'Lowongan berhasil diverifikasi',
                    'message' => 'Lowongan "' . $job->title . '" telah disetujui oleh Admin POLAR.',
                    'type' => 'JOB_VERIFICATION_APPROVED',
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->recordAdminActivity('Verifikasi Lowongan', 'JOB_APPROVED', 'Menyetujui lowongan #' . $jobId . '.', 'job', $jobId);
        $this->successNotice = 'Lowongan berhasil disetujui dan dipublikasikan.';
    }

    private function latestCompanyVerificationQuery()
    {
        $latest = DB::table('company_verifications')
            ->select('id_company')
            ->selectRaw('MAX(id_verification) AS latest_verification_id')
            ->groupBy('id_company');

        return DB::table('company_verifications as v')
            ->joinSub($latest, 'latest_v', function ($join): void {
                $join->on('latest_v.latest_verification_id', '=', 'v.id_verification');
            });
    }

    private function pendingCompanyActionCount(): int
    {
        // The dashboard tab contains account-verification requests only.
        // Legal-document review has a separate workflow and is not added to this badge.
        return Schema::hasTable('company_verifications')
            ? $this->latestCompanyVerificationQuery()
                ->where('v.verification_status', 'PENDING')
                ->distinct()
                ->count('v.id_company')
            : 0;
    }

    private function pendingJobCount(): int
    {
        return Schema::hasTable('job_details')
            ? DB::table('job_details')->whereIn('baak_review_status', ['PENDING', 'SUBMITTED', 'UNDER_REVIEW'])->count()
            : 0;
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $has = static fn (string $table): bool => Schema::hasTable($table);

        $totalCompanies = $has('companies') ? DB::table('companies')->count() : 0;

        $verifiedCompanies = 0;
        $pendingCompanies = 0;
        if ($has('company_verifications')) {
            $verifiedCompanies = $this->latestCompanyVerificationQuery()
                ->where('v.verification_status', 'APPROVED')
                ->distinct()
                ->count('v.id_company');

            $pendingCompanies = $this->latestCompanyVerificationQuery()
                ->where('v.verification_status', 'PENDING')
                ->distinct()
                ->count('v.id_company');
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
                ->join('companies as c', 'c.id_company', '=', 'v.id_company')
                ->leftJoin('users as u', 'u.id_user', '=', 'c.id_user')
                ->where('v.verification_status', 'PENDING')
                ->orderByDesc('v.id_verification')
                ->limit(5)
                ->get([
                    'c.id_company', 'c.company_name', 'c.address', 'c.created_at',
                    'u.full_name as pic_name', 'v.verification_status',
                ]);
        }

        $pendingJobRows = collect();
        if ($has('jobs') && $has('job_details') && $has('companies')) {
            $pendingJobRows = DB::table('jobs as j')
                ->join('job_details as d', 'd.id_job', '=', 'j.id_job')
                ->join('companies as c', 'c.id_company', '=', 'j.id_company')
                ->leftJoin('users as u', 'u.id_user', '=', 'c.id_user')
                ->whereIn('d.baak_review_status', ['PENDING', 'SUBMITTED', 'UNDER_REVIEW'])
                ->orderByRaw('COALESCE(d.baak_review_submitted_at, j.created_at) DESC')
                ->limit(5)
                ->get([
                    'j.id_job', 'j.title', 'j.status', 'j.created_at', 'j.location',
                    'c.company_name', 'u.full_name as pic_name', 'd.quota_students',
                    'd.conversion_sks', 'd.baak_review_status', 'd.baak_review_submitted_at',
                ]);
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
