<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class JobVerification extends Component
{
    use ResolvesAdmin;
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'PENDING';
    public string $sort = 'newest';
    public ?int $selectedJobId = null;
    public array $selectedJob = [];
    public array $selectedHistory = [];
    public string $activeTab = 'overview';
    public bool $rejectModalOpen = false;
    public string $rejectionReason = '';
    public bool $revisionModalOpen = false;
    public string $revisionNote = '';

    protected string $paginationTheme = 'tailwind';

    private const STATUS_FILTERS = [
        'ALL' => 'Semua',
        'PENDING' => 'Menunggu Verifikasi',
        'UNDER_REVIEW' => 'Sedang Ditinjau',
        'APPROVED' => 'Disetujui',
        'REVISION_REQUESTED' => 'Perlu Perbaikan',
        'REJECTED' => 'Ditolak Permanen',
    ];

    public function mount(): void
    {
        $this->requireAdmin();
        $requested = strtoupper((string) request()->query('status', 'PENDING'));
        $this->statusFilter = array_key_exists($requested, self::STATUS_FILTERS) ? $requested : 'PENDING';
        $this->search = trim((string) request()->query('q', ''));
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, ['newest', 'oldest', 'title'], true)) {
            $this->sort = 'newest';
        }
        $this->resetPage();
    }

    public function setStatusFilter(string $filter): void
    {
        $this->requireAdmin();
        abort_unless(array_key_exists($filter, self::STATUS_FILTERS), 422);
        $this->statusFilter = $filter;
        $this->resetPage();
        $this->closeJobDetail();
    }

    public function openJob(int $jobId): void
    {
        $this->requireAdmin();
        $detail = $this->loadJobDetail($jobId);
        abort_unless($detail !== null, 404, 'Detail lowongan tidak ditemukan.');

        $this->selectedJobId = $jobId;
        $this->selectedJob = $detail['job'];
        $this->selectedHistory = $detail['history'];
        $this->activeTab = 'overview';
        $this->rejectModalOpen = false;
        $this->rejectionReason = '';
        $this->revisionModalOpen = false;
        $this->revisionNote = '';
    }

    public function switchTab(string $tab): void
    {
        $this->requireAdmin();
        abort_unless(in_array($tab, ['overview', 'qualification', 'company', 'history'], true), 422);
        abort_unless($this->selectedJobId !== null, 404);
        $this->activeTab = $tab;
    }

    public function closeJobDetail(): void
    {
        $this->selectedJobId = null;
        $this->selectedJob = [];
        $this->selectedHistory = [];
        $this->activeTab = 'overview';
        $this->rejectModalOpen = false;
        $this->rejectionReason = '';
        $this->revisionModalOpen = false;
        $this->revisionNote = '';
        $this->resetValidation();
    }

    public function startReject(): void
    {
        $this->requireAdmin();
        abort_unless($this->selectedJobId !== null, 404);
        abort_unless($this->isPendingReview($this->selectedJob), 409, 'Lowongan ini sudah tidak berada dalam antrean verifikasi.');
        $this->rejectModalOpen = true;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function cancelReject(): void
    {
        $this->requireAdmin();
        $this->rejectModalOpen = false;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function startRevisionRequest(): void
    {
        $this->requireAdmin();
        abort_unless($this->selectedJobId !== null, 404);
        abort_unless($this->isPendingReview($this->selectedJob), 409, 'Lowongan ini sudah tidak berada dalam antrean verifikasi.');
        $this->revisionModalOpen = true;
        $this->revisionNote = '';
        $this->resetValidation();
    }

    public function cancelRevisionRequest(): void
    {
        $this->requireAdmin();
        $this->revisionModalOpen = false;
        $this->revisionNote = '';
        $this->resetValidation();
    }

    public function approveJob(): void
    {
        $this->requireAdmin();
        abort_unless($this->selectedJobId !== null, 404);
        $jobId = $this->selectedJobId;

        try {
            $jobTitle = $this->reviewJobVerification($jobId, 'APPROVED');
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('admin-module-error', 'Persetujuan lowongan belum berhasil disimpan. Periksa status terbaru atau storage/logs/laravel.log.');
            return;
        }

        $this->closeJobDetail();
        $this->statusFilter = 'PENDING';
        $this->resetPage();
        session()->flash('admin-module-notice', 'Lowongan “'.$jobTitle.'” berhasil disetujui dan dipublikasikan.');
    }

    public function submitRejection(): void
    {
        $this->requireAdmin();
        abort_unless($this->selectedJobId !== null && $this->rejectModalOpen, 404);
        $validated = $this->validate([
            'rejectionReason' => ['required', 'string', 'min:8', 'max:2000'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan wajib diisi.',
            'rejectionReason.min' => 'Alasan penolakan minimal 8 karakter.',
            'rejectionReason.max' => 'Alasan penolakan maksimal 2.000 karakter.',
        ]);
        $reason = trim($validated['rejectionReason']);
        $jobId = $this->selectedJobId;

        try {
            $jobTitle = $this->reviewJobVerification($jobId, 'REJECTED', $reason);
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('admin-module-error', 'Penolakan lowongan belum berhasil disimpan. Periksa status terbaru atau storage/logs/laravel.log.');
            return;
        }

        $this->closeJobDetail();
        $this->statusFilter = 'PENDING';
        $this->resetPage();
        session()->flash('admin-module-notice', 'Lowongan “'.$jobTitle.'” ditolak permanen.');
    }

    public function submitRevisionRequest(): void
    {
        $this->requireAdmin();
        abort_unless($this->selectedJobId !== null && $this->revisionModalOpen, 404);
        $validated = $this->validate([
            'revisionNote' => ['required', 'string', 'min:8', 'max:2000'],
        ], [
            'revisionNote.required' => 'Catatan perbaikan wajib diisi.',
            'revisionNote.min' => 'Catatan perbaikan minimal 8 karakter.',
            'revisionNote.max' => 'Catatan perbaikan maksimal 2.000 karakter.',
        ]);

        $jobId = $this->selectedJobId;
        try {
            $jobTitle = $this->reviewJobVerification($jobId, 'REVISION_REQUESTED', trim($validated['revisionNote']));
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('admin-module-error', 'Permintaan perbaikan belum berhasil disimpan. Periksa storage/logs/laravel.log.');
            return;
        }

        $this->closeJobDetail();
        $this->statusFilter = 'PENDING';
        $this->resetPage();
        session()->flash('admin-module-notice', 'Catatan perbaikan untuk “'.$jobTitle.'” berhasil dikirim ke perusahaan.');
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $query = $this->baseJobQuery();
        $jobs = collect();

        if ($query !== null) {
            $this->applyStatusFilter($query, $this->statusFilter);
            if ($this->search !== '') {
                $term = '%'.$this->search.'%';
                $query->where(function ($builder) use ($term): void {
                    $builder->where('j.title', 'like', $term)
                        ->orWhere('c.company_name', 'like', $term);
                    if (Schema::hasColumn('jobs', 'location')) $builder->orWhere('j.location', 'like', $term);
                });
            }

            if ($this->sort === 'title') $query->orderBy('j.title');
            elseif ($this->sort === 'oldest') $query->orderBy('j.created_at');
            else $query->orderByDesc('j.created_at');

            $jobs = $query->paginate(10);
        }

        return view('livewire.admin.job-verification', [
            'jobs' => $jobs,
            'stats' => $this->verificationStats(),
            'statusOptions' => self::STATUS_FILTERS,
            'databaseReady' => $this->jobTablesReady(),
        ])->layout('layouts.admin', [
            'activeMenu' => 'verifikasi-lowongan',
            'pageTitle' => 'Verifikasi Lowongan',
            'adminUser' => $admin,
        ]);
    }

    private function jobTablesReady(): bool
    {
        return Schema::hasTable('jobs') && Schema::hasTable('companies');
    }

    private function baseJobQuery()
    {
        if (! $this->jobTablesReady() || ! Schema::hasColumn('jobs', 'id_job') || ! Schema::hasColumn('companies', 'id_company')) {
            return null;
        }

        $query = DB::table('jobs as j')->join('companies as c', 'c.id_company', '=', 'j.id_company');
        $hasDetails = Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'id_job');
        if ($hasDetails) $query->leftJoin('job_details as d', 'd.id_job', '=', 'j.id_job');

        $hasCategory = Schema::hasTable('job_categories')
            && Schema::hasColumn('job_categories', 'id_job_category')
            && Schema::hasColumn('job_categories', 'name')
            && Schema::hasColumn('jobs', 'id_job_category');
        if ($hasCategory) $query->leftJoin('job_categories as cat', 'cat.id_job_category', '=', 'j.id_job_category');

        $hasUser = Schema::hasTable('users') && Schema::hasColumn('companies', 'id_user') && Schema::hasColumn('users', 'id_user');
        if ($hasUser) $query->leftJoin('users as u', 'u.id_user', '=', 'c.id_user');

        $select = [
            'j.id_job', 'j.title', 'j.status as job_status', 'c.company_name',
        ];
        $jobColumns = [
            'location' => 'job_location', 'job_type' => 'job_type', 'salary_min' => 'salary_min',
            'salary_max' => 'salary_max', 'description' => 'job_description', 'requirements' => 'job_requirements',
            'deadline' => 'job_deadline', 'created_at' => 'job_created_at', 'updated_at' => 'job_updated_at',
        ];
        foreach ($jobColumns as $column => $alias) {
            $select[] = Schema::hasColumn('jobs', $column)
                ? 'j.'.$column.' as '.$alias
                : DB::raw('NULL as '.$alias);
        }

        $companyColumns = [
            'id_user' => 'company_user_id', 'address' => 'company_address', 'phone' => 'company_phone',
            'website' => 'company_website', 'logo' => 'company_logo', 'description' => 'company_description',
        ];
        foreach ($companyColumns as $column => $alias) {
            $select[] = Schema::hasColumn('companies', $column)
                ? 'c.'.$column.' as '.$alias
                : DB::raw('NULL as '.$alias);
        }

        $detailColumns = [
            'quota_students', 'conversion_sks', 'work_model', 'employment_type', 'contract_duration',
            'internship_duration', 'internship_period', 'minimum_semester', 'minimum_gpa', 'placement_address',
            'responsibilities', 'benefits', 'recommended_majors', 'required_competencies', 'preferred_competencies',
            'baak_review_submitted_at', 'baak_reviewed_at', 'baak_review_note',
        ];
        foreach ($detailColumns as $column) {
            $select[] = $hasDetails && Schema::hasColumn('job_details', $column)
                ? 'd.'.$column
                : DB::raw('NULL as '.$column);
        }
        $select[] = DB::raw($this->effectiveReviewStatusSql($hasDetails && Schema::hasColumn('job_details', 'baak_review_status')).' as review_status');

        $select[] = $hasCategory ? 'cat.name as category_name' : DB::raw('NULL as category_name');
        foreach ([
            'full_name' => 'pic_name', 'email' => 'pic_email', 'phone' => 'pic_phone',
        ] as $column => $alias) {
            $select[] = $hasUser && Schema::hasColumn('users', $column)
                ? 'u.'.$column.' as '.$alias
                : DB::raw('NULL as '.$alias);
        }

        return $query->select($select);
    }

    private function effectiveReviewStatusSql(bool $hasReviewColumn): string
    {
        $pending = "'PENDING','SUBMITTED','UNDER_REVIEW','PENDING_VERIFICATION','PENDING_REVIEW','PENDING_ADMIN','IN_REVIEW'";
        $revision = "'REVISION_REQUESTED'";
        $rejected = "'REJECTED'";

        if (! $hasReviewColumn) {
            return "CASE "
                ."WHEN UPPER(COALESCE(j.status, '')) IN ($revision) THEN 'REVISION_REQUESTED' "
                ."WHEN UPPER(COALESCE(j.status, '')) IN ($rejected) THEN 'REJECTED' "
                ."WHEN UPPER(COALESCE(j.status, '')) IN ($pending) THEN "
                ."CASE WHEN UPPER(COALESCE(j.status, '')) IN ('UNDER_REVIEW','IN_REVIEW') THEN 'UNDER_REVIEW' ELSE 'PENDING' END "
                ."WHEN UPPER(COALESCE(j.status, '')) IN ('PUBLISHED','ACTIVE','OPEN') THEN 'APPROVED' "
                ."ELSE UPPER(COALESCE(j.status, 'UNKNOWN')) END";
        }

        // Decision states have priority over legacy pending/default values.
        // For example, a previously approved detail row must not hide a pending
        // job, and a revision request must not be grouped with permanent rejection.
        return "CASE "
            ."WHEN UPPER(COALESCE(j.status, '')) IN ($revision) OR UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), '')) IN ($revision) THEN 'REVISION_REQUESTED' "
            ."WHEN UPPER(COALESCE(j.status, '')) IN ($rejected) OR UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), '')) IN ($rejected) THEN 'REJECTED' "
            ."WHEN UPPER(COALESCE(j.status, '')) IN ($pending) THEN "
            ."CASE WHEN UPPER(COALESCE(j.status, '')) IN ('UNDER_REVIEW','IN_REVIEW') THEN 'UNDER_REVIEW' ELSE 'PENDING' END "
            ."WHEN UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), '')) IN ($pending) THEN "
            ."CASE WHEN UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), '')) IN ('UNDER_REVIEW','IN_REVIEW') THEN 'UNDER_REVIEW' ELSE 'PENDING' END "
            ."WHEN UPPER(COALESCE(j.status, '')) IN ('PUBLISHED','ACTIVE','OPEN') "
            ."AND (d.baak_review_status IS NULL OR UPPER(TRIM(d.baak_review_status)) = 'APPROVED') THEN 'APPROVED' "
            ."ELSE UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), j.status, 'UNKNOWN')) END";
    }

    private function applyStatusFilter($query, string $filter): void
    {
        if ($filter === 'ALL') return;

        $hasReviewColumn = Schema::hasTable('job_details')
            && Schema::hasColumn('job_details', 'id_job')
            && Schema::hasColumn('job_details', 'baak_review_status');

        $effectiveStatus = $this->effectiveReviewStatusSql($hasReviewColumn);
        $query->whereRaw('('.$effectiveStatus.') = ?', [$filter]);
    }

    private function verificationStats(): array
    {
        if (! $this->jobTablesReady()) return ['all' => 0, 'pending' => 0, 'review' => 0, 'approved' => 0, 'revision' => 0, 'rejected' => 0];
        return [
            'all' => $this->countAllJobs(),
            'pending' => $this->countForFilter('PENDING'),
            'review' => $this->countForFilter('UNDER_REVIEW'),
            'approved' => $this->countForFilter('APPROVED'),
            'revision' => $this->countForFilter('REVISION_REQUESTED'),
            'rejected' => $this->countForFilter('REJECTED'),
        ];
    }

    private function countAllJobs(): int
    {
        $query = $this->baseJobQuery();
        return $query === null ? 0 : (int) $query->count('j.id_job');
    }

    private function countForFilter(string $filter): int
    {
        $query = $this->baseJobQuery();
        if ($query === null) return 0;
        $this->applyStatusFilter($query, $filter);
        return (int) $query->count('j.id_job');
    }

    private function loadJobDetail(int $jobId): ?array
    {
        $query = $this->baseJobQuery();
        if ($query === null) return null;
        $record = $query->where('j.id_job', $jobId)->first();
        if (! $record) return null;

        $job = get_object_vars($record);
        // Keep the view stable even when an older database snapshot is missing
        // optional company, category, or job-detail columns.
        foreach ([
            'title' => '', 'company_name' => '', 'category_name' => '',
            'job_location' => '', 'job_type' => '', 'job_description' => '',
            'job_requirements' => '', 'company_address' => '', 'company_phone' => '',
            'company_website' => '', 'pic_name' => '', 'pic_email' => '', 'pic_phone' => '',
            'placement_address' => '', 'quota_students' => null, 'conversion_sks' => null,
            'internship_duration' => '', 'contract_duration' => '', 'minimum_semester' => null,
            'minimum_gpa' => null, 'baak_review_note' => '', 'baak_review_submitted_at' => null,
            'baak_reviewed_at' => null, 'salary_min' => null, 'salary_max' => null,
            'job_deadline' => null, 'job_created_at' => null,
        ] as $key => $default) {
            $job[$key] ??= $default;
        }
        $job['review_status'] = strtoupper((string) ($job['review_status'] ?? $job['job_status'] ?? 'PENDING'));
        $job['location_display'] = (string) (($job['placement_address'] ?? '') ?: ($job['job_location'] ?? '') ?: ($job['company_address'] ?? 'Lokasi belum dicatat'));
        $job['employment_label'] = $this->employmentLabel($job);
        $job['work_model_label'] = $this->workModelLabel((string) ($job['work_model'] ?? ''));
        $job['benefits_list'] = $this->decodeList($job['benefits'] ?? null);
        $job['responsibilities_list'] = $this->decodeList($job['responsibilities'] ?? null);
        $job['majors_list'] = $this->decodeList($job['recommended_majors'] ?? null);
        $job['required_skills'] = $this->decodeList($job['required_competencies'] ?? null);
        $job['preferred_skills'] = $this->decodeList($job['preferred_competencies'] ?? null);

        if (Schema::hasTable('job_skills') && Schema::hasTable('skills')
            && Schema::hasColumn('job_skills', 'id_job') && Schema::hasColumn('job_skills', 'id_skill')
            && Schema::hasColumn('skills', 'id_skill') && Schema::hasColumn('skills', 'name')) {
            $skills = DB::table('job_skills as js')->join('skills as s', 's.id_skill', '=', 'js.id_skill')
                ->where('js.id_job', $jobId)->orderBy('s.name')->pluck('s.name')->all();
            if ($skills !== []) $job['required_skills'] = array_values(array_unique(array_merge($job['required_skills'], $skills)));
        }

        $history = [];
        $createdAt = $job['job_created_at'] ?? null;
        $submittedAt = $job['baak_review_submitted_at'] ?? $createdAt;
        if ($createdAt) $history[] = ['title' => 'Lowongan dibuat oleh perusahaan', 'description' => 'Data lowongan pertama kali disimpan pada sistem POLAR.', 'date' => $createdAt, 'kind' => 'submitted'];
        if ($submittedAt && $submittedAt !== $createdAt) $history[] = ['title' => 'Pengajuan dikirim ke BAAK', 'description' => 'Lowongan masuk ke antrean pemeriksaan Admin POLAR.', 'date' => $submittedAt, 'kind' => 'submitted'];

        if (Schema::hasTable('admin_activity_logs')
            && Schema::hasColumn('admin_activity_logs', 'subject_type')
            && Schema::hasColumn('admin_activity_logs', 'subject_id')
            && Schema::hasColumn('admin_activity_logs', 'created_at')) {
            $logsQuery = DB::table('admin_activity_logs')->where('subject_type', 'job')->where('subject_id', $jobId)->orderBy('created_at');
            $columns = Schema::getColumnListing('admin_activity_logs');
            $logSelect = array_values(array_intersect(['event_type', 'description', 'created_at', 'admin_user_id'], $columns));
            foreach ($logsQuery->get($logSelect) as $log) {
                $history[] = [
                    'title' => str_replace('_', ' ', (string) ($log->event_type ?? 'Pembaruan verifikasi')),
                    'description' => (string) ($log->description ?? 'Aktivitas verifikasi dicatat oleh Admin POLAR.'),
                    'date' => $log->created_at ?? null,
                    'kind' => 'review',
                ];
            }
        }

        if ($history === []) {
            $history[] = ['title' => 'Riwayat belum tersedia', 'description' => 'Belum ada catatan pengajuan atau tindakan verifikasi yang tersimpan.', 'date' => null, 'kind' => 'neutral'];
        }

        return ['job' => $job, 'history' => $history];
    }

    private function reviewJobVerification(int $jobId, string $status, ?string $note = null): string
    {
        $this->requireAdmin();
        abort_unless(in_array($status, ['APPROVED', 'REVISION_REQUESTED', 'REJECTED'], true), 422);
        abort_unless($this->jobTablesReady(), 503, 'Tabel lowongan belum tersedia.');

        return DB::transaction(function () use ($jobId, $status, $note): string {
            $job = DB::table('jobs')->where('id_job', $jobId)->lockForUpdate()->first();
            abort_unless($job, 404, 'Lowongan tidak ditemukan.');

            $detail = Schema::hasTable('job_details')
                ? DB::table('job_details')->where('id_job', $jobId)->lockForUpdate()->first()
                : null;

            $pending = ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_REVIEW', 'PENDING_ADMIN', 'IN_REVIEW'];
            $jobStatus = strtoupper((string) ($job->status ?? ''));
            $detailStatus = strtoupper((string) ($detail->baak_review_status ?? ''));
            abort_unless(in_array($jobStatus, $pending, true) || in_array($detailStatus, $pending, true), 409,
                'Lowongan sudah diproses atau tidak lagi berada dalam antrean verifikasi.');

            $jobUpdate = ['status' => $status === 'APPROVED' ? 'PUBLISHED' : $status];
            if (Schema::hasColumn('jobs', 'updated_at')) $jobUpdate['updated_at'] = now();
            DB::table('jobs')->where('id_job', $jobId)->update($jobUpdate);

            if ($detail && Schema::hasColumn('job_details', 'baak_review_status')) {
                $detailUpdate = ['baak_review_status' => $status];
                if (Schema::hasColumn('job_details', 'baak_review_note')) {
                    $detailUpdate['baak_review_note'] = $status === 'APPROVED' ? null : trim((string) $note);
                }
                if (Schema::hasColumn('job_details', 'baak_reviewed_at')) $detailUpdate['baak_reviewed_at'] = now();
                if (Schema::hasColumn('job_details', 'updated_at')) $detailUpdate['updated_at'] = now();
                DB::table('job_details')->where('id_job', $jobId)->update($detailUpdate);
            }

            $company = DB::table('companies')->where('id_company', $job->id_company)->first(['id_company', 'id_user', 'company_name']);
            $title = (string) ($job->title ?? 'Lowongan');
            $companyName = (string) ($company->company_name ?? 'Perusahaan');
            $notificationTitle = match ($status) {
                'APPROVED' => 'Lowongan disetujui',
                'REVISION_REQUESTED' => 'Lowongan memerlukan perbaikan',
                default => 'Pengajuan lowongan ditolak',
            };
            $notificationMessage = match ($status) {
                'APPROVED' => 'Lowongan "'.$title.'" dari '.$companyName.' telah disetujui dan dipublikasikan.',
                'REVISION_REQUESTED' => 'Lowongan "'.$title.'" perlu diperbaiki sebelum dapat dipublikasikan. Catatan Admin: '.trim((string) $note),
                default => 'Pengajuan lowongan "'.$title.'" ditolak permanen. Catatan Admin: '.trim((string) $note),
            };

            $actionUrl = $status === 'REVISION_REQUESTED'
                ? route('company.jobs.edit', ['job' => $jobId], false)
                : route('company.jobs.management', [], false);
            if ($company && ! empty($company->id_user)) {
                $this->sendJobNotification((int) $company->id_user, $notificationTitle, $notificationMessage,
                    $status === 'REVISION_REQUESTED' ? 'JOB_VERIFICATION_REVISION_REQUESTED' : 'JOB_VERIFICATION_'.$status,
                    $actionUrl);
            }

            $event = match ($status) {
                'APPROVED' => 'JOB_APPROVED',
                'REVISION_REQUESTED' => 'JOB_REVISION_REQUESTED',
                default => 'JOB_REJECTED',
            };
            $description = match ($status) {
                'APPROVED' => 'Menyetujui dan memublikasikan lowongan "'.$title.'" (#'.$jobId.').',
                'REVISION_REQUESTED' => 'Meminta perbaikan lowongan "'.$title.'" (#'.$jobId.'). Catatan: '.trim((string) $note),
                default => 'Menolak permanen lowongan "'.$title.'" (#'.$jobId.'). Catatan: '.trim((string) $note),
            };
            $this->recordAdminActivity('Verifikasi Lowongan', $event, $description, 'job', $jobId);

            return $title;
        }, 3);
    }

    private function decodeList(mixed $value): array
    {
        if (is_array($value)) return array_values(array_filter(array_map(static fn ($item) => trim((string) $item), $value)));
        if (! is_string($value) || trim($value) === '') return [];
        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_values(array_filter(array_map(static fn ($item) => trim((string) $item), $decoded)));
        }
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $value) ?: [])));
    }

    private function employmentLabel(array $job): string
    {
        $type = strtoupper((string) ($job['employment_type'] ?? $job['job_type'] ?? ''));
        if ($type === 'CONTRACT' || str_contains($type, 'KONTRAK')) {
            $duration = trim((string) ($job['contract_duration'] ?? ''));
            return 'Karyawan Kontrak'.($duration !== '' ? ' · '.$duration : '');
        }
        if ($type === 'PERMANENT' || str_contains($type, 'TETAP')) return 'Karyawan Tetap';
        if (str_contains($type, 'MAGANG')) return 'Program Magang';
        return $type !== '' ? str_replace('_', ' ', $type) : 'Tipe kerja belum dicatat';
    }

    private function workModelLabel(string $model): string
    {
        return match (strtoupper($model)) {
            'ONSITE' => 'On-site (WFO penuh)',
            'REMOTE' => 'Full remote (WFH)',
            'HYBRID' => 'Hybrid (WFO & WFH)',
            default => $model !== '' ? str_replace('_', ' ', $model) : 'Belum dicatat',
        };
    }

    private function isPendingReview(array $job): bool
    {
        return in_array(strtoupper((string) ($job['review_status'] ?? '')), ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_REVIEW', 'PENDING_ADMIN', 'IN_REVIEW'], true);
    }

    private function sendJobNotification(int $userId, string $title, string $message, string $type, ?string $actionUrl = null): void
    {
        if (! Schema::hasTable('notifications')) return;
        $columns = Schema::getColumnListing('notifications');
        $payload = [
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (in_array('action_url', $columns, true) && $actionUrl) $payload['action_url'] = $actionUrl;
        $payload = array_intersect_key($payload, array_flip($columns));
        if (isset($payload['id_user'], $payload['title'], $payload['message'])) {
            DB::table('notifications')->insert($payload);
        }
    }
}
