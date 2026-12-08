<?php

namespace App\Livewire\Company;

use App\Support\CompanyLogoUrl;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class JobManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filter = 'all';
    public ?int $pendingJobId = null;
    public string $pendingAction = '';

    private ?int $companyId = null;
    private array $companyData = [];

    public function mount(): void
    {
        $this->resolveCompany();
        $requestedFilter = (string) request()->query('filter', 'all');
        if (in_array($requestedFilter, ['all', 'active', 'pending', 'revision', 'draft', 'closed'], true)) {
            $this->filter = $requestedFilter;
        }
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
            ->first(['c.id_company', 'c.company_name', 'c.address', 'c.logo', 'c.updated_at', 'u.full_name as pic_name']);

        abort_unless($company, 403, 'Profil perusahaan belum terdaftar.');

        $this->companyId = (int) $company->id_company;
        $verification = Schema::hasTable('company_verifications')
            ? DB::table('company_verifications')->where('id_company', $this->companyId)->orderByDesc('id_verification')->value('verification_status')
            : null;

        $this->companyData = [
            'id' => $this->companyId,
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? ''),
            'logo' => $company->logo,
            'logo_url' => CompanyLogoUrl::make($company->logo ?? null, (int) $company->id_company, $company->updated_at ?? null),
            'pic_name' => (string) ($company->pic_name ?? 'PIC Perusahaan'),
            'verification_status' => (string) ($verification ?? 'BELUM DIVERIFIKASI'),
            'verified' => $verification === 'APPROVED',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'active', 'pending', 'revision', 'draft', 'closed'], true), 422);
        $this->filter = $filter;
        $this->resetPage();
    }

    /** Open the confirmation dialog for an action on a company-owned vacancy. */
    public function requestJobAction(int $jobId, string $action): void
    {
        $this->cancelJobAction();
        $this->resolveCompany();
        abort_unless(in_array($action, ['delete', 'deactivate', 'activate'], true), 422, 'Aksi lowongan tidak valid.');

        $job = DB::table('jobs')
            ->where('id_job', $jobId)
            ->where('id_company', $this->companyId)
            ->first(['id_job', 'title', 'status', 'deadline']);
        abort_unless($job, 404, 'Lowongan tidak ditemukan pada akun perusahaan ini.');

        if ($action === 'delete' && Schema::hasTable('job_applications')) {
            $hasApplications = DB::table('job_applications')->where('id_job', $jobId)->exists();
            if ($hasApplications) {
                session()->flash('company-error', 'Lowongan tidak dapat dihapus karena sudah memiliki riwayat lamaran. Nonaktifkan lowongan untuk menghentikan lamaran baru tanpa menghilangkan riwayat seleksi.');
                return;
            }
        }

        if ($action === 'activate') {
            abort_unless(strtoupper((string) $job->status) === 'CLOSED', 409, 'Hanya lowongan nonaktif yang dapat diajukan untuk diaktifkan kembali.');
            abort_if($job->deadline && Carbon::parse($job->deadline)->lt(Carbon::today()), 409, 'Tenggat lowongan sudah lewat. Perbarui informasi lowongan terlebih dahulu sebelum mengajukan aktivasi.');
        }

        if ($action === 'deactivate') {
            abort_if(in_array(strtoupper((string) $job->status), ['CLOSED', 'ARCHIVED', 'COMPLETED'], true), 409, 'Lowongan ini sudah nonaktif atau selesai.');
        }

        $this->pendingJobId = $jobId;
        $this->pendingAction = $action;
    }

    public function cancelJobAction(): void
    {
        $this->pendingJobId = null;
        $this->pendingAction = '';
    }

    /** Execute the confirmed action after re-checking company ownership in the transaction. */
    public function confirmJobAction(): void
    {
        $this->resolveCompany();
        $jobId = $this->pendingJobId;
        $action = $this->pendingAction;
        abort_unless($jobId && in_array($action, ['delete', 'deactivate', 'activate'], true), 422, 'Aksi lowongan tidak ditemukan.');

        $result = DB::transaction(function () use ($jobId, $action): array {
            $job = DB::table('jobs')
                ->where('id_job', $jobId)
                ->where('id_company', $this->companyId)
                ->lockForUpdate()
                ->first();
            abort_unless($job, 404, 'Lowongan tidak ditemukan pada akun perusahaan ini.');

            $status = strtoupper((string) ($job->status ?? ''));
            if ($action === 'delete') {
                $hasApplications = Schema::hasTable('job_applications')
                    && DB::table('job_applications')->where('id_job', $jobId)->exists();
                if ($hasApplications) {
                    return [
                        'ok' => false,
                        'message' => 'Lowongan tidak dapat dihapus karena sudah memiliki riwayat lamaran. Gunakan fitur Nonaktifkan agar riwayat kandidat tetap aman.',
                    ];
                }

                // The current schema cascades job_details, job_skills, and bookmarks.
                // Hard deletion is deliberately blocked once an application exists.
                DB::table('jobs')->where('id_job', $jobId)->where('id_company', $this->companyId)->delete();

                return ['ok' => true, 'message' => 'Lowongan berhasil dihapus.'];
            }

            if ($action === 'deactivate') {
                if (in_array($status, ['CLOSED', 'ARCHIVED', 'COMPLETED'], true)) {
                    return ['ok' => false, 'message' => 'Lowongan ini sudah nonaktif atau selesai.'];
                }

                $payload = ['status' => 'CLOSED'];
                if (Schema::hasColumn('jobs', 'updated_at')) $payload['updated_at'] = now();
                DB::table('jobs')->where('id_job', $jobId)->where('id_company', $this->companyId)->update($payload);

                return ['ok' => true, 'message' => 'Lowongan berhasil dinonaktifkan dan tidak lagi tampil pada daftar lowongan mahasiswa.'];
            }

            if ($status !== 'CLOSED') {
                return ['ok' => false, 'message' => 'Status lowongan berubah. Muat ulang halaman sebelum mencoba kembali.'];
            }
            if (! empty($job->deadline) && Carbon::parse($job->deadline)->lt(Carbon::today())) {
                return ['ok' => false, 'message' => 'Tenggat lowongan sudah lewat. Edit informasi lowongan terlebih dahulu sebelum mengajukan aktivasi.'];
            }

            $jobPayload = ['status' => 'PENDING_VERIFICATION'];
            if (Schema::hasColumn('jobs', 'updated_at')) $jobPayload['updated_at'] = now();
            DB::table('jobs')->where('id_job', $jobId)->where('id_company', $this->companyId)->update($jobPayload);

            if (Schema::hasTable('job_details') && DB::table('job_details')->where('id_job', $jobId)->exists()) {
                $detailPayload = [];
                if (Schema::hasColumn('job_details', 'baak_review_status')) $detailPayload['baak_review_status'] = 'PENDING';
                if (Schema::hasColumn('job_details', 'baak_review_submitted_at')) $detailPayload['baak_review_submitted_at'] = now();
                if (Schema::hasColumn('job_details', 'baak_reviewed_at')) $detailPayload['baak_reviewed_at'] = null;
                if (Schema::hasColumn('job_details', 'baak_review_note')) $detailPayload['baak_review_note'] = null;
                if (Schema::hasColumn('job_details', 'updated_at')) $detailPayload['updated_at'] = now();
                if ($detailPayload !== []) DB::table('job_details')->where('id_job', $jobId)->update($detailPayload);
            }

            $this->notifyAdminsOfJobSubmission((int) $jobId, (string) $job->title);

            return ['ok' => true, 'message' => 'Pengajuan aktivasi berhasil dikirim. Lowongan akan tampil kembali setelah disetujui Admin POLAR.'];
        }, 3);

        $this->cancelJobAction();
        if ($result['ok']) {
            session()->flash('company-notice', $result['message']);
        } else {
            session()->flash('company-error', $result['message']);
        }
        $this->resetPage();
    }

    private function notifyAdminsOfJobSubmission(int $jobId, string $title): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('users')) return;

        $adminIds = DB::table('users')->where('role', 'ADMIN')->pluck('id_user')->all();
        if ($adminIds === []) return;
        $columns = Schema::getColumnListing('notifications');
        $rowTemplate = [
            'title' => 'Lowongan diaktifkan kembali dan menunggu verifikasi',
            'message' => 'Perusahaan mengajukan aktivasi kembali lowongan: '.$title.'. Periksa lowongan sebelum menyetujui publikasi.',
            'type' => 'JOB_VERIFICATION_PENDING',
            'is_read' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (in_array('action_url', $columns, true)) $rowTemplate['action_url'] = route('admin.job-verification', [], false);

        foreach ($adminIds as $adminId) {
            $row = ['id_user' => (int) $adminId] + $rowTemplate;
            DB::table('notifications')->insert(array_intersect_key($row, array_flip($columns)));
        }
    }

    public function render()
    {
        if (! $this->companyId || $this->companyData === []) {
            $this->resolveCompany();
        }

        $today = Carbon::today()->toDateString();
        $base = DB::table('jobs as j')->where('j.id_company', $this->companyId);

        $counts = [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->where('j.status', 'PUBLISHED')
                ->where(fn ($query) => $query->whereNull('j.deadline')->orWhere('j.deadline', '>=', $today))
                ->when(Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status'), function ($query): void {
                    $query->whereNotExists(function ($details): void {
                        $details->selectRaw('1')->from('job_details as jd_not_approved')
                            ->whereColumn('jd_not_approved.id_job', 'j.id_job')
                            ->whereNotNull('jd_not_approved.baak_review_status')
                            ->whereRaw("UPPER(TRIM(jd_not_approved.baak_review_status)) <> 'APPROVED'");
                    });
                })->count(),
            'pending' => (clone $base)->where(function ($query) {
                $pendingStatuses = ['PENDING', 'SUBMITTED', 'PENDING_REVIEW', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_ADMIN', 'IN_REVIEW'];
                $query->whereIn(DB::raw("UPPER(COALESCE(j.status, ''))"), $pendingStatuses);
                if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status')) {
                    $query->orWhereExists(function ($details) use ($pendingStatuses) {
                        $details->selectRaw('1')->from('job_details as jd_pending')
                            ->whereColumn('jd_pending.id_job', 'j.id_job')
                            ->whereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(jd_pending.baak_review_status), ''), ''))"), $pendingStatuses);
                    });
                }
            })->count(),
            'revision' => (clone $base)->where(function ($query): void {
                $query->whereRaw("UPPER(TRIM(COALESCE(j.status, ''))) = 'REVISION_REQUESTED'");
                if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status')) {
                    $query->orWhereExists(function ($details): void {
                        $details->selectRaw('1')->from('job_details as jd_revision')
                            ->whereColumn('jd_revision.id_job', 'j.id_job')
                            ->whereRaw("UPPER(TRIM(COALESCE(jd_revision.baak_review_status, ''))) = 'REVISION_REQUESTED'");
                    });
                }
            })->count(),
            'draft' => (clone $base)->where('j.status', 'DRAFT')->count(),
            'closed' => (clone $base)->where(function ($query) use ($today) {
                $query->whereIn('j.status', ['CLOSED', 'ARCHIVED', 'COMPLETED'])
                    ->orWhere(fn ($expired) => $expired->where('j.status', 'PUBLISHED')->whereNotNull('j.deadline')->where('j.deadline', '<', $today));
            })->count(),
        ];

        $query = (clone $base)
            ->leftJoin('job_categories as jc', 'jc.id_job_category', '=', 'j.id_job_category')
            ->select([
                'j.id_job', 'j.title', 'j.location', 'j.job_type', 'j.salary_min', 'j.salary_max',
                'j.deadline', 'j.status', 'j.created_at', 'jc.name as category_name',
            ]);

        if (Schema::hasTable('job_details')) {
            $query->leftJoin('job_details as jd', 'jd.id_job', '=', 'j.id_job');
            $query->addSelect(
                Schema::hasColumn('job_details', 'employment_type') ? 'jd.employment_type' : DB::raw('NULL as employment_type'),
                Schema::hasColumn('job_details', 'contract_duration') ? 'jd.contract_duration' : DB::raw('NULL as contract_duration'),
                Schema::hasColumn('job_details', 'baak_review_status') ? 'jd.baak_review_status' : DB::raw('NULL as baak_review_status'),
                Schema::hasColumn('job_details', 'baak_review_note') ? 'jd.baak_review_note' : DB::raw('NULL as baak_review_note')
            );
        } else {
            $query->addSelect(DB::raw('NULL as employment_type'), DB::raw('NULL as contract_duration'), DB::raw('NULL as baak_review_status'), DB::raw('NULL as baak_review_note'));
        }

        if (Schema::hasTable('job_applications')) {
            $query->addSelect([
                DB::raw('(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job) as applicants_count'),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job AND ja.status = 'SUBMITTED') as submitted_count"),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job AND ja.status = 'REVIEWING') as reviewing_count"),
                DB::raw("(SELECT COUNT(*) FROM job_applications ja WHERE ja.id_job = j.id_job AND ja.status = 'ACCEPTED') as accepted_count"),
            ]);
        } else {
            $query->addSelect(DB::raw('0 as applicants_count'), DB::raw('0 as submitted_count'), DB::raw('0 as reviewing_count'), DB::raw('0 as accepted_count'));
        }

        if ($this->filter === 'active') {
            $query->where('j.status', 'PUBLISHED')->where(fn ($q) => $q->whereNull('j.deadline')->orWhere('j.deadline', '>=', $today));
            if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status')) {
                $query->where(function ($review): void {
                    $review->whereNull('jd.baak_review_status')
                        ->orWhereRaw("UPPER(TRIM(jd.baak_review_status)) = 'APPROVED'");
                });
            }
        } elseif ($this->filter === 'pending') {
            $query->where(function ($q) {
                $pendingStatuses = ['PENDING', 'SUBMITTED', 'PENDING_REVIEW', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_ADMIN', 'IN_REVIEW'];
                $q->whereIn(DB::raw("UPPER(COALESCE(j.status, ''))"), $pendingStatuses);
                if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status')) {
                    $q->orWhereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(jd.baak_review_status), ''), ''))"), $pendingStatuses);
                }
            });
        } elseif ($this->filter === 'revision') {
            $query->where(function ($q): void {
                $q->whereRaw("UPPER(TRIM(COALESCE(j.status, ''))) = 'REVISION_REQUESTED'");
                if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'baak_review_status')) {
                    $q->orWhereRaw("UPPER(TRIM(COALESCE(jd.baak_review_status, ''))) = 'REVISION_REQUESTED'");
                }
            });
        } elseif ($this->filter === 'draft') {
            $query->where('j.status', 'DRAFT');
        } elseif ($this->filter === 'closed') {
            $query->where(function ($q) use ($today) {
                $q->whereIn('j.status', ['CLOSED', 'ARCHIVED', 'COMPLETED'])
                    ->orWhere(fn ($expired) => $expired->where('j.status', 'PUBLISHED')->whereNotNull('j.deadline')->where('j.deadline', '<', $today));
            });
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(fn ($q) => $q->where('j.title', 'LIKE', $term)->orWhere('j.location', 'LIKE', $term));
        }

        $jobs = $query->orderByDesc('j.created_at')->paginate(8);

        // Pass companyData to the Livewire component view as well as the layout.
        // The page header reads the organization name/logo directly from this variable.
        return view('livewire.company.job-management', compact('jobs', 'counts') + ['companyData' => $this->companyData])
            ->layout('layouts.company', [
                'activeMenu' => 'jobs',
                'pageTitle' => 'Manajemen Lowongan',
                'companyData' => $this->companyData,
            ]);
    }
}
