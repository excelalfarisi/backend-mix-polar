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

    protected string $paginationTheme = 'tailwind';

    private const STATUS_FILTERS = [
        'ALL' => 'Semua',
        'PENDING' => 'Menunggu Verifikasi',
        'UNDER_REVIEW' => 'Sedang Ditinjau',
        'APPROVED' => 'Disetujui',
        'REJECTED' => 'Perlu Perbaikan',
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

    public function approveJob(): void
    {
        $this->requireAdmin();
        abort_unless($this->selectedJobId !== null, 404);
        $jobId = $this->selectedJobId;

        $jobTitle = DB::transaction(function () use ($jobId): string {
            abort_unless(Schema::hasTable('jobs') && Schema::hasTable('companies'), 503, 'Data lowongan atau perusahaan belum tersedia.');

            $job = DB::table('jobs')->where('id_job', $jobId)->lockForUpdate()->first();
            abort_unless($job, 404, 'Lowongan tidak ditemukan.');

            $detail = null;
            if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'id_job')) {
                $detail = DB::table('job_details')->where('id_job', $jobId)->lockForUpdate()->first();
            }
            $currentStatus = strtoupper((string) ($detail->baak_review_status ?? $job->status ?? 'PENDING'));
            abort_unless(in_array($currentStatus, ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION'], true), 409, 'Lowongan sudah diproses atau tidak lagi menunggu verifikasi.');

            if ($detail && Schema::hasColumn('job_details', 'baak_review_status')) {
                $detailUpdate = ['baak_review_status' => 'APPROVED'];
                if (Schema::hasColumn('job_details', 'baak_reviewed_at')) $detailUpdate['baak_reviewed_at'] = now();
                if (Schema::hasColumn('job_details', 'baak_review_note')) $detailUpdate['baak_review_note'] = 'Disetujui oleh Admin POLAR.';
                if (Schema::hasColumn('job_details', 'updated_at')) $detailUpdate['updated_at'] = now();
                DB::table('job_details')->where('id_job', $jobId)->update($detailUpdate);
            }

            $jobUpdate = [];
            if (Schema::hasColumn('jobs', 'status')) $jobUpdate['status'] = 'PUBLISHED';
            if (Schema::hasColumn('jobs', 'updated_at')) $jobUpdate['updated_at'] = now();
            if ($jobUpdate !== []) DB::table('jobs')->where('id_job', $jobId)->update($jobUpdate);

            $company = DB::table('companies')->where('id_company', $job->id_company)->first();
            if ($company && ! empty($company->id_user)) {
                $this->sendJobNotification(
                    (int) $company->id_user,
                    'Lowongan berhasil diverifikasi',
                    'Lowongan “'.(string) $job->title.'” telah disetujui dan dipublikasikan oleh Admin POLAR.',
                    'JOB_VERIFICATION_APPROVED'
                );
            }

            $this->recordAdminActivity('Verifikasi Lowongan', 'JOB_APPROVED', 'Menyetujui dan memublikasikan lowongan #'.$jobId.'.', 'job', $jobId);

            return (string) $job->title;
        }, 3);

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

        $jobTitle = DB::transaction(function () use ($jobId, $reason): string {
            abort_unless(Schema::hasTable('jobs') && Schema::hasTable('companies'), 503, 'Data lowongan atau perusahaan belum tersedia.');

            $job = DB::table('jobs')->where('id_job', $jobId)->lockForUpdate()->first();
            abort_unless($job, 404, 'Lowongan tidak ditemukan.');

            $detail = null;
            if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'id_job')) {
                $detail = DB::table('job_details')->where('id_job', $jobId)->lockForUpdate()->first();
            }
            $currentStatus = strtoupper((string) ($detail->baak_review_status ?? $job->status ?? 'PENDING'));
            abort_unless(in_array($currentStatus, ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION'], true), 409, 'Lowongan sudah diproses atau tidak lagi menunggu verifikasi.');

            if ($detail && Schema::hasColumn('job_details', 'baak_review_status')) {
                $detailUpdate = ['baak_review_status' => 'REJECTED'];
                if (Schema::hasColumn('job_details', 'baak_reviewed_at')) $detailUpdate['baak_reviewed_at'] = now();
                if (Schema::hasColumn('job_details', 'baak_review_note')) $detailUpdate['baak_review_note'] = $reason;
                if (Schema::hasColumn('job_details', 'updated_at')) $detailUpdate['updated_at'] = now();
                DB::table('job_details')->where('id_job', $jobId)->update($detailUpdate);
            }

            $jobUpdate = [];
            if (Schema::hasColumn('jobs', 'status')) $jobUpdate['status'] = 'REJECTED';
            if (Schema::hasColumn('jobs', 'updated_at')) $jobUpdate['updated_at'] = now();
            if ($jobUpdate !== []) DB::table('jobs')->where('id_job', $jobId)->update($jobUpdate);

            $company = DB::table('companies')->where('id_company', $job->id_company)->first();
            if ($company && ! empty($company->id_user)) {
                $this->sendJobNotification(
                    (int) $company->id_user,
                    'Lowongan memerlukan perbaikan',
                    'Pengajuan lowongan “'.(string) $job->title.'” belum dapat dipublikasikan. Catatan Admin: '.$reason,
                    'JOB_VERIFICATION_REJECTED'
                );
            }

            $this->recordAdminActivity('Verifikasi Lowongan', 'JOB_REJECTED', 'Menolak lowongan #'.$jobId.'. Alasan: '.$reason, 'job', $jobId);

            return (string) $job->title;
        }, 3);

        $this->closeJobDetail();
        $this->statusFilter = 'PENDING';
        $this->resetPage();
        session()->flash('admin-module-notice', 'Pengajuan lowongan “'.$jobTitle.'” ditolak. Catatan perbaikan sudah dikirim ke perusahaan.');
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
        if ($hasDetails && Schema::hasColumn('job_details', 'baak_review_status')) {
            $select[] = DB::raw('COALESCE(d.baak_review_status, j.status) as review_status');
        } else {
            $select[] = 'j.status as review_status';
        }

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

    private function reviewStatusExpression(): string
    {
        if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'id_job') && Schema::hasColumn('job_details', 'baak_review_status')) {
            return "UPPER(COALESCE(d.baak_review_status, j.status))";
        }
        return 'UPPER(j.status)';
    }

    private function applyStatusFilter($query, string $filter): void
    {
        if ($filter === 'ALL') return;
        $statuses = match ($filter) {
            'PENDING' => ['PENDING', 'SUBMITTED', 'PENDING_VERIFICATION'],
            'UNDER_REVIEW' => ['UNDER_REVIEW'],
            'APPROVED' => ['APPROVED', 'PUBLISHED', 'ACTIVE'],
            'REJECTED' => ['REJECTED', 'REVISION_REQUESTED'],
            default => ['PENDING', 'SUBMITTED', 'PENDING_VERIFICATION'],
        };
        $query->whereRaw($this->reviewStatusExpression().' IN ('.implode(',', array_fill(0, count($statuses), '?')).')', $statuses);
    }

    private function verificationStats(): array
    {
        if (! $this->jobTablesReady()) return ['all' => 0, 'pending' => 0, 'review' => 0, 'approved' => 0, 'rejected' => 0];
        return [
            'all' => $this->countAllJobs(),
            'pending' => $this->countStatuses(['PENDING', 'SUBMITTED', 'PENDING_VERIFICATION']),
            'review' => $this->countStatuses(['UNDER_REVIEW']),
            'approved' => $this->countStatuses(['APPROVED', 'PUBLISHED', 'ACTIVE']),
            'rejected' => $this->countStatuses(['REJECTED', 'REVISION_REQUESTED']),
        ];
    }

    private function countAllJobs(): int
    {
        $query = $this->baseJobQuery();
        return $query === null ? 0 : (int) $query->count('j.id_job');
    }

    private function countStatuses(array $statuses): int
    {
        $query = $this->baseJobQuery();
        if ($query === null) return 0;
        $query->whereRaw($this->reviewStatusExpression().' IN ('.implode(',', array_fill(0, count($statuses), '?')).')', $statuses);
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
        return in_array(strtoupper((string) ($job['review_status'] ?? '')), ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION'], true);
    }

    private function sendJobNotification(int $userId, string $title, string $message, string $type): void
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
        $payload = array_intersect_key($payload, array_flip($columns));
        if (isset($payload['id_user'], $payload['title'], $payload['message'])) {
            DB::table('notifications')->insert($payload);
        }
    }
}
