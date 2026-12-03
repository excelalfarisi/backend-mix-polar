<?php

namespace App\Livewire\Student;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobBookmark;
use App\Models\Student;
use App\Support\CompanyLogoUrl;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Jobs extends Component
{
    public string $search = '';
    public string $activeFilter = 'Semua';
    public bool $showFilters = false;
    public array $savedJobs = [];
    public string $notice = '';

    // Nilai filter tipe khusus dipakai oleh chip cepat; pilihan dropdown memakai
    // nilai job_type yang tersimpan pada database.
    public string $typeFilter = '';
    public string $categoryFilter = '';
    public string $locationFilter = '';
    public bool $minimumSalary = false;
    public string $sortBy = 'recommended';

    public bool $showDetailModal = false;
    public ?array $selectedJob = null;

    public function mount(): void
    {
        $this->search = trim((string) request()->query('q', ''));
    }

    /**
     * Lowongan yang tampil wajib berstatus PUBLISHED dan perusahaan telah
     * disetujui admin (aturan BR-02 pada SKPL POLAR).
     */
    private function publishedJobsQuery(): Builder
    {
        return Job::query()
            ->with(['company.verification', 'category', 'skills', 'details'])
            ->where('status', 'PUBLISHED')
            ->whereRaw("UPPER(COALESCE(title, '')) NOT LIKE '%MAGANG%'")
            ->whereRaw("UPPER(COALESCE(title, '')) NOT LIKE '%INTERN%'")
            ->whereRaw("UPPER(COALESCE(job_type, '')) NOT LIKE '%MAGANG%'")
            ->whereRaw("UPPER(COALESCE(job_type, '')) NOT LIKE '%PKL%'")
            ->whereHas('company.verification', function (Builder $query) {
                $query->where('verification_status', 'APPROVED');
            })
            ->where(function (Builder $query) {
                $query->whereDoesntHave('details')
                    ->orWhereHas('details', function (Builder $details) {
                        $details->whereNull('baak_review_status')
                            ->orWhere('baak_review_status', 'APPROVED');
                    });
            });
    }

    private function typeLabel(?string $jobType, ?string $employmentType = null, ?string $contractDuration = null): string
    {
        $raw = strtoupper(trim((string) $jobType));

        if ($employmentType === 'CONTRACT' || str_contains($raw, 'KARYAWAN_KONTRAK') || str_contains($raw, 'KONTRAK')) {
            return 'Karyawan Kontrak'.($contractDuration ? ' • '.$contractDuration : '');
        }
        if ($employmentType === 'PERMANENT' || str_contains($raw, 'KARYAWAN_TETAP')) {
            return 'Karyawan Tetap';
        }

        return match (true) {
            str_contains($raw, 'PART-TIME') => 'Part-time',
            str_contains($raw, 'FULL-TIME') => 'Full-time',
            str_contains($raw, 'KONTRAK') => 'Kontrak',
            str_contains($raw, 'REMOTE') => 'Full Remote',
            default => $jobType ?: 'Jenis pekerjaan tidak dicantumkan',
        };
    }

    private function locationGroup(Job $job): string
    {
        $location = mb_strtolower((string) $job->location.' '.($job->company?->address ?? ''));

        if (str_contains($location, 'remote') || str_contains($location, 'rumah')) {
            return 'Remote';
        }

        if (str_contains($location, 'lampung selatan') || str_contains($location, 'natar') || str_contains($location, 'branti')) {
            return 'Lampung Selatan';
        }

        if (str_contains($location, 'bandar lampung')) {
            return 'Bandar Lampung';
        }

        return $job->location ?: 'Lokasi tidak dicantumkan';
    }

    private function toCardData(Job $job, bool $hasApplied): array
    {
        $company = $job->company;
        $detail = $job->details;
        $contractDuration = (string) ($detail?->contract_duration ?? '');
        if ($contractDuration === '' && str_contains(strtoupper((string) $job->job_type), 'KONTRAK')
            && preg_match('/(\d+\s*(?:BULAN|TAHUN))/i', (string) $job->job_type, $durationMatch)) {
            $contractDuration = mb_convert_case(mb_strtolower($durationMatch[1]), MB_CASE_TITLE, 'UTF-8');
        }
        $category = $job->category?->name ?? 'Lainnya';
        $location = (string) ($job->location ?: 'Lokasi tidak dicantumkan');
        $closed = $job->deadline !== null && Carbon::parse($job->deadline)->lt(Carbon::today());

        $companyLine = $company?->company_name ?? 'Perusahaan';
        if ($company?->address) {
            $companyLine .= ' • '.$company->address;
        }

        $requirements = preg_split('/\r\n|\r|\n/', (string) $job->requirements) ?: [];
        $requirements = array_values(array_filter(array_map('trim', $requirements)));

        $icon = match (mb_strtolower($category)) {
            'desain' => 'palette',
            'administrasi' => 'building',
            'pertanian' => 'project',
            default => 'code',
        };

        return [
            'id' => (int) $job->id_job,
            'badge' => 'Perusahaan Terverifikasi',
            'type' => $this->typeLabel($job->job_type, $detail?->employment_type, $contractDuration),
            'employment_type' => (string) ($detail?->employment_type ?? ''),
            'contract_duration' => $contractDuration,
            'type_raw' => (string) $job->job_type,
            'category' => $category,
            'category_short' => $category === 'TI & RPL' ? 'TI' : '',
            'title' => (string) $job->title,
            'company' => $companyLine,
            'company_name' => (string) ($company?->company_name ?? 'Perusahaan'),
            'company_id' => (int) ($company?->id_company ?? 0),
            'company_user_id' => (int) ($company?->id_user ?? 0),
            'company_logo_url' => $company
                ? CompanyLogoUrl::make($company->logo ?? null, (int) $company->id_company, $company->updated_at ?? null)
                : null,
            'location' => $location,
            'location_group' => $this->locationGroup($job),
            'salary' => $this->formatSalary($job->salary_min, $job->salary_max),
            'tags' => $job->skills->pluck('name')->values()->all(),
            'extra' => $job->deadline ? 'Batas '.$job->deadline->format('d/m/Y') : '',
            'note' => $job->created_at ? 'Dipublikasikan '.$job->created_at->format('d/m/Y') : 'Lowongan terbaru',
            'closed' => $closed,
            'icon' => $icon,
            'description' => (string) $job->description,
            'requirements' => $requirements,
            'partner_type' => 'Perusahaan telah diverifikasi admin',
            'has_applied' => $hasApplied,
        ];
    }

    private function formatSalary(mixed $minimum, mixed $maximum): string
    {
        if ($minimum === null && $maximum === null) {
            return 'Gaji mengikuti kebijakan perusahaan';
        }

        $format = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');

        if ($minimum !== null && $maximum !== null) {
            return $format($minimum).' – '.$format($maximum).' / bln';
        }

        return $minimum !== null ? 'Mulai '.$format($minimum) : 'Hingga '.$format($maximum);
    }

    /**
     * Login belum dibuat. Akun demo hanya digunakan di APP_ENV=local.
     * Sesudah autentikasi aktif, id mahasiswa diambil dari akun yang login.
     */
    private function resolveStudentId(): ?int
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (($user->role ?? null) !== 'STUDENT') {
                return null;
            }

            $studentId = Student::query()
                ->where('id_user', $user->getAuthIdentifier())
                ->value('id_student');

            return $studentId ? (int) $studentId : null;
        }

        if (app()->environment('local')) {
            $studentId = Student::query()
                ->whereHas('user', fn (Builder $query) => $query->where('email', config('polar.demo_student_email', 'demo.student@polar.test')))
                ->value('id_student');

            return $studentId ? (int) $studentId : null;
        }

        return null;
    }

    public function toggleFilters(): void
    {
        $this->showFilters = ! $this->showFilters;
    }

    public function closeFilters(): void
    {
        $this->showFilters = false;
    }

    public function applyFilters(): void
    {
        $this->showFilters = false;
        $this->activeFilter = 'Kustom';
    }

    public function setFilter(string $filter): void
    {
        $this->activeFilter = $filter;
        $this->typeFilter = '';
        $this->categoryFilter = '';
        $this->locationFilter = '';
        $this->minimumSalary = false;

        match ($filter) {
            'Bandar Lampung' => $this->locationFilter = 'Bandar Lampung',
            'Karyawan Tetap' => $this->typeFilter = '__permanent__',
            'Karyawan Kontrak' => $this->typeFilter = '__contract__',
            'TI & RPL' => $this->categoryFilter = 'TI & RPL',
            'Gaji > Rp 2 Jt' => $this->minimumSalary = true,
            'Kontrak' => $this->typeFilter = '__kontrak__',
            'Remote' => $this->locationFilter = 'Remote',
            default => null,
        };
    }

    public function clearFilters(): void
    {
        $this->activeFilter = 'Semua';
        $this->typeFilter = '';
        $this->categoryFilter = '';
        $this->locationFilter = '';
        $this->minimumSalary = false;
        $this->sortBy = 'recommended';
        $this->showFilters = false;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->clearFilters();
    }

    private function applyTypeConstraint(Builder $query): void
    {
        match ($this->typeFilter) {
            '__permanent__' => $query->where(function (Builder $q) {
                $q->where('job_type', 'KARYAWAN_TETAP')
                    ->orWhereHas('details', fn (Builder $details) => $details->where('employment_type', 'PERMANENT'));
            }),
            '__contract__', '__kontrak__' => $query->where(function (Builder $q) {
                $q->where('job_type', 'KARYAWAN_KONTRAK')
                    ->orWhere('job_type', 'LIKE', '%KONTRAK%')
                    ->orWhereHas('details', fn (Builder $details) => $details->where('employment_type', 'CONTRACT'));
            }),
            '__remote__' => $query->where(function (Builder $q) {
                $q->where('job_type', 'LIKE', '%REMOTE%')->orWhere('location', 'LIKE', '%REMOTE%');
            }),
            '__part_time__' => $query->where('job_type', 'LIKE', '%PART-TIME%'),
            '__full_time__' => $query->where('job_type', 'LIKE', '%FULL-TIME%'),
            default => $query->where('job_type', $this->typeFilter),
        };
    }

    private function applyLocationConstraint(Builder $query): void
    {
        $location = $this->locationFilter;

        $query->where(function (Builder $q) use ($location) {
            if ($location === 'Bandar Lampung') {
                $q->where('location', 'LIKE', '%Bandar Lampung%')
                    ->orWhereHas('company', fn (Builder $company) => $company->where('address', 'LIKE', '%Bandar Lampung%'));
                return;
            }

            if ($location === 'Lampung Selatan') {
                $q->where(function (Builder $area) {
                    $area->where('location', 'LIKE', '%Lampung Selatan%')
                        ->orWhere('location', 'LIKE', '%Natar%')
                        ->orWhere('location', 'LIKE', '%Branti%');
                })->orWhereHas('company', function (Builder $company) {
                    $company->where('address', 'LIKE', '%Lampung Selatan%')
                        ->orWhere('address', 'LIKE', '%Natar%')
                        ->orWhere('address', 'LIKE', '%Branti%');
                });
                return;
            }

            if ($location === 'Remote') {
                $q->where('location', 'LIKE', '%Remote%')
                    ->orWhere('location', 'LIKE', '%Rumah%')
                    ->orWhere('job_type', 'LIKE', '%REMOTE%');
                return;
            }

            $q->where('location', 'LIKE', '%'.$location.'%');
        });
    }

    public function toggleSave(int $id): void
    {
        $studentId = $this->resolveStudentId();
        if (! $studentId) {
            $this->notice = 'Masuk sebagai mahasiswa untuk menyimpan lowongan.';
            return;
        }

        $bookmark = JobBookmark::query()
            ->where('id_job', $id)
            ->where('id_student', $studentId)
            ->first();

        if ($bookmark) {
            $bookmark->delete();
            $this->notice = 'Lowongan dihapus dari daftar simpanan.';
        } else {
            JobBookmark::query()->create([
                'id_job' => $id,
                'id_student' => $studentId,
                'created_at' => now(),
            ]);
            $this->notice = 'Lowongan berhasil disimpan.';
        }

        $this->savedJobs = JobBookmark::query()->where('id_student', $studentId)
            ->pluck('id_job')->map(fn ($value) => (int) $value)->all();
    }

    public function openDetails(int $id)
    {
        $exists = $this->publishedJobsQuery()->where('id_job', $id)->exists();
        if (! $exists) {
            $this->notice = 'Lowongan tidak ditemukan atau belum memenuhi syarat publikasi.';
            return null;
        }

        return redirect()->route('student.job-detail', ['job' => $id]);
    }

    public function closeDetails(): void
    {
        $this->showDetailModal = false;
        $this->selectedJob = null;
    }

    /** Form UC-03 akan dibuat sebelum record lamaran baru disimpan. */
    public function apply(int $id)
    {
        $exists = $this->publishedJobsQuery()->where('id_job', $id)->exists();
        if (! $exists) {
            $this->notice = 'Lowongan tidak ditemukan atau belum memenuhi syarat publikasi.';
            return null;
        }

        return redirect()->route('student.job-detail', ['job' => $id]);
    }

    public function showApplicationHistory(): void
    {
        $studentId = $this->resolveStudentId();
        if (! $studentId) {
            $this->notice = 'Riwayat lamaran tersedia setelah kamu masuk sebagai mahasiswa.';
            return;
        }

        $total = JobApplication::query()->where('id_student', $studentId)->count();
        $reviewing = JobApplication::query()->where('id_student', $studentId)->where('status', 'REVIEWING')->count();
        $this->notice = "Riwayat lamaran tersimpan di database: {$total} lamaran, {$reviewing} sedang ditinjau.";
    }

    public function render()
    {
        $baseQuery = $this->publishedJobsQuery();
        $publishedCount = (clone $baseQuery)->count();
        $query = clone $baseQuery;
        $term = trim($this->search);

        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('title', 'LIKE', $like)
                    ->orWhere('description', 'LIKE', $like)
                    ->orWhere('requirements', 'LIKE', $like)
                    ->orWhere('location', 'LIKE', $like)
                    ->orWhereHas('company', function (Builder $company) use ($like) {
                        $company->where('company_name', 'LIKE', $like)->orWhere('address', 'LIKE', $like);
                    })
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'LIKE', $like))
                    ->orWhereHas('skills', fn (Builder $skill) => $skill->where('name', 'LIKE', $like));
            });
        }

        if ($this->typeFilter !== '') {
            $this->applyTypeConstraint($query);
        }

        if ($this->categoryFilter !== '') {
            $query->whereHas('category', fn (Builder $category) => $category->where('name', $this->categoryFilter));
        }

        if ($this->locationFilter !== '') {
            $this->applyLocationConstraint($query);
        }

        if ($this->minimumSalary) {
            $query->where('salary_min', '>=', 2000000);
        }

        if ($this->sortBy === 'salary_desc') {
            $query->orderByDesc('salary_min')->orderByDesc('salary_max');
        } elseif ($this->sortBy === 'deadline') {
            $query->orderByRaw('deadline IS NULL ASC')->orderBy('deadline');
        } else {
            $query->orderByDesc('created_at');
        }

        $studentId = $this->resolveStudentId();
        $this->savedJobs = $studentId
            ? JobBookmark::query()->where('id_student', $studentId)->pluck('id_job')->map(fn ($value) => (int) $value)->all()
            : [];
        $appliedJobIds = $studentId
            ? JobApplication::query()->where('id_student', $studentId)->pluck('id_job')->map(fn ($id) => (int) $id)->all()
            : [];

        $jobRecords = $query->get();
        $resultCount = $jobRecords->count();
        $jobs = $jobRecords
            ->map(fn (Job $job) => $this->toCardData($job, in_array((int) $job->id_job, $appliedJobIds, true)))
            ->values();

        $applicationActiveCount = $studentId
            ? JobApplication::query()->where('id_student', $studentId)->whereIn('status', ['SUBMITTED', 'REVIEWING'])->count()
            : 0;
        $applicationReviewingCount = $studentId
            ? JobApplication::query()->where('id_student', $studentId)->where('status', 'REVIEWING')->count()
            : 0;

        // Opsi dropdown dibangun dari lowongan terverifikasi yang tersedia di database.
        $allPublished = (clone $baseQuery)->get();
        $typeOptions = $allPublished->pluck('job_type')->filter()->unique()->sort()->values()
            ->map(fn ($value) => ['value' => (string) $value, 'label' => $this->typeLabel((string) $value)])->all();
        $categoryOptions = $allPublished->pluck('category.name')->filter()->unique()->sort()->values()->all();
        $locationOptions = $allPublished
            ->map(fn (Job $job) => $this->locationGroup($job))
            ->filter()->unique()->sort()->values()->all();

        $quickFilters = [
            ['value' => 'Semua', 'label' => 'Semua ('.$publishedCount.')'],
            ['value' => 'Bandar Lampung', 'label' => 'Bandar Lampung'],
            ['value' => 'Karyawan Tetap', 'label' => 'Karyawan Tetap'],
            ['value' => 'Karyawan Kontrak', 'label' => 'Karyawan Kontrak'],
            ['value' => 'TI & RPL', 'label' => 'TI & RPL'],
            ['value' => 'Gaji > Rp 2 Jt', 'label' => 'Gaji > Rp 2 Jt'],
            ['value' => 'Kontrak', 'label' => 'Kontrak'],
            ['value' => 'Remote', 'label' => 'Remote'],
        ];

        $filterCount = (int) ($this->typeFilter !== '')
            + (int) ($this->categoryFilter !== '')
            + (int) ($this->locationFilter !== '')
            + (int) $this->minimumSalary;

        return view('livewire.student.jobs', [
            'jobs' => $jobs,
            'publishedCount' => $publishedCount,
            'resultCount' => $resultCount,
            'applicationActiveCount' => $applicationActiveCount,
            'applicationReviewingCount' => $applicationReviewingCount,
            'quickFilters' => $quickFilters,
            'filterCount' => $filterCount,
            'typeOptions' => $typeOptions,
            'categoryOptions' => $categoryOptions,
            'locationOptions' => $locationOptions,
        ])->layout('layouts.student', [
            'activeMenu' => 'jobs',
            'pageTitle' => 'Lowongan Kerja',
        ]);
    }
}
