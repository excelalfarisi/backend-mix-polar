<?php

namespace App\Livewire\Student;

use App\Models\Job;
use App\Models\JobApplication;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Dashboard extends Component
{
    public string $notice = '';

    /**
     * Resolve the student using the same account mapping as the Account page.
     * In local mode, use only the configured demo account while login is not
     * yet enforced by the student routes.
     */
    private function currentStudent(): ?object
    {
        $userId = null;

        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);
            $userId = $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')
                ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('role', 'STUDENT')
                ->value('id_user');
        }

        if (! $userId) {
            return null;
        }

        return DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_user', $userId)
            ->select([
                's.id_student', 's.id_user', 's.name as student_name',
                's.student_number', 's.profile_photo', 's.cv_url',
                'u.full_name', 'u.email',
            ])
            ->first();
    }

    /**
     * Match the eligibility rules used by the Lowongan page so the homepage
     * count and cards never point to unpublished or unverified vacancies.
     */
    private function publishedJobsQuery(): Builder
    {
        $query = Job::query()
            ->with(['company.verification', 'category']);

        if (Schema::hasTable('skills') && Schema::hasTable('job_skills')) {
            $query->with('skills');
        }

        if (Schema::hasTable('job_details')) {
            $query->with('details');
        }

        $query->where('status', 'PUBLISHED')
            ->whereRaw("UPPER(COALESCE(title, '')) NOT LIKE '%MAGANG%'")
            ->whereRaw("UPPER(COALESCE(title, '')) NOT LIKE '%INTERN%'")
            ->whereRaw("UPPER(COALESCE(job_type, '')) NOT LIKE '%MAGANG%'")
            ->whereRaw("UPPER(COALESCE(job_type, '')) NOT LIKE '%PKL%'")
            ->whereHas('company.verification', function (Builder $verification): void {
                $verification->where('verification_status', 'APPROVED');
            });

        if (Schema::hasTable('job_details')) {
            $query->where(function (Builder $eligible): void {
                $eligible->whereDoesntHave('details')
                    ->orWhereHas('details', function (Builder $details): void {
                        $details->whereNull('baak_review_status')
                            ->orWhere('baak_review_status', 'APPROVED');
                    });
            });
        }

        return $query;
    }

    private function jobTypeLabel(?string $jobType, ?string $employmentType = null): string
    {
        $raw = strtoupper(trim((string) $jobType));

        if ($employmentType === 'CONTRACT' || str_contains($raw, 'KONTRAK')) {
            return 'Kontrak';
        }
        if ($employmentType === 'PERMANENT' || str_contains($raw, 'TETAP')) {
            return 'Karyawan Tetap';
        }

        return match (true) {
            str_contains($raw, 'PART_TIME'), str_contains($raw, 'PART-TIME') => 'Part-time',
            str_contains($raw, 'FULL_TIME'), str_contains($raw, 'FULL-TIME') => 'Full-time',
            str_contains($raw, 'REMOTE') => 'Full Remote',
            default => $jobType ?: 'Jenis pekerjaan tidak dicantumkan',
        };
    }

    private function formatSalary(mixed $minimum, mixed $maximum): string
    {
        if ($minimum === null && $maximum === null) {
            return 'Kompensasi mengikuti kebijakan mitra';
        }

        $format = static fn ($value): string => 'Rp '.number_format((float) $value, 0, ',', '.');

        if ($minimum !== null && $maximum !== null) {
            return $format($minimum).' – '.$format($maximum).' / bln';
        }

        return $minimum !== null ? 'Mulai '.$format($minimum) : 'Hingga '.$format($maximum);
    }

    private function mapJob(Job $job, array $savedJobIds, array $appliedJobIds): array
    {
        $detail = Schema::hasTable('job_details') ? $job->details : null;
        $category = $job->category?->name ?? 'Lainnya';
        $company = $job->company;
        $companyName = (string) ($company?->company_name ?? 'Mitra POLAR');
        $location = (string) ($job->location ?: $company?->address ?: 'Lokasi tidak dicantumkan');
        $skills = $job->relationLoaded('skills') ? $job->skills->pluck('name')->take(4)->values()->all() : [];
        $rawCategory = mb_strtolower($category);

        $icon = match (true) {
            str_contains($rawCategory, 'desain') => 'palette',
            str_contains($rawCategory, 'administrasi') => 'building',
            str_contains($rawCategory, 'pertanian') => 'project',
            default => 'code',
        };

        $createdAt = $job->created_at ? Carbon::parse($job->created_at)->locale('id')->diffForHumans() : 'Lowongan terbaru';
        $deadline = $job->deadline ? Carbon::parse($job->deadline) : null;

        return [
            'id' => (int) $job->id_job,
            'title' => (string) $job->title,
            'company' => $companyName,
            'location' => $location,
            'salary' => $this->formatSalary($job->salary_min, $job->salary_max),
            'type' => $this->jobTypeLabel($job->job_type, $detail?->employment_type),
            'category' => $category,
            'icon' => $icon,
            'tags' => $skills,
            'published_note' => 'Dipublikasikan '.$createdAt,
            'deadline' => $deadline?->locale('id')->translatedFormat('d M Y'),
            'closed' => $deadline ? $deadline->lt(Carbon::today()) : false,
            'saved' => in_array((int) $job->id_job, $savedJobIds, true),
            'has_applied' => in_array((int) $job->id_job, $appliedJobIds, true),
        ];
    }

    private function buildProjectQuery(int $studentId)
    {
        $query = DB::table('orders as o')
            ->where('o.id_student', $studentId)
            ->leftJoin('clients as c', 'c.id_client', '=', 'o.id_client');

        if (Schema::hasTable('customer_offers')) {
            $query->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer');
        }
        if (Schema::hasTable('gigs')) {
            $query->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig');
        }

        $offerTitle = Schema::hasTable('customer_offers') ? 'offer.title' : 'NULL';
        $gigTitle = Schema::hasTable('gigs') ? 'gig.title' : 'NULL';
        $query->select([
            'o.id_order', 'o.price', 'o.deadline', 'o.status', 'o.created_at', 'o.updated_at',
            'c.client_name',
        ])->selectRaw("COALESCE({$offerTitle}, {$gigTitle}, CONCAT('Proyek #', o.id_order)) AS project_title");

        if (Schema::hasTable('order_project_metadata')) {
            $query->leftJoin('order_project_metadata as meta', 'meta.id_order', '=', 'o.id_order')
                ->addSelect('meta.project_code');
        } else {
            $query->selectRaw('NULL AS project_code');
        }

        if (Schema::hasTable('order_project_progress')) {
            $query->leftJoin('order_project_progress as progress', 'progress.id_order', '=', 'o.id_order')
                ->addSelect('progress.progress_percent', 'progress.current_stage', 'progress.total_stages');
        } else {
            $query->selectRaw('NULL AS progress_percent, NULL AS current_stage, NULL AS total_stages');
        }

        return $query;
    }

    private function mapProject(object $project): array
    {
        $status = (string) $project->status;
        $statusLabel = match ($status) {
            'IN_PROGRESS' => 'Berjalan',
            'REVISION' => 'Perlu Revisi',
            'WAITING_CONFIRMATION' => 'Menunggu Konfirmasi',
            'COMPLETED' => 'Selesai',
            'CANCELLED' => 'Dibatalkan',
            default => str($status)->replace('_', ' ')->title()->toString(),
        };

        $orderId = (int) $project->id_order;
        $projectCode = trim((string) ($project->project_code ?? ''));
        if ($projectCode === '') {
            $projectCode = 'PRJ-'.str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
        }

        $deadline = $project->deadline
            ? Carbon::parse($project->deadline)->locale('id')->translatedFormat('d M Y')
            : 'Belum ditentukan';

        return [
            'order_id' => $orderId,
            'code' => $projectCode,
            'title' => (string) $project->project_title,
            'client' => (string) ($project->client_name ?? 'Klien POLAR'),
            'status' => $statusLabel,
            'status_key' => $status,
            'price' => (float) $project->price,
            'price_label' => 'Rp '.number_format((float) $project->price, 0, ',', '.'),
            'deadline' => $deadline,
            'progress' => $project->progress_percent !== null
                ? max(0, min(100, (int) $project->progress_percent))
                : null,
            'current_stage' => (int) ($project->current_stage ?? 0),
            'total_stages' => (int) ($project->total_stages ?? 0),
        ];
    }

    public function toggleSave(int $jobId): void
    {
        $student = $this->currentStudent();
        if (! $student) {
            $this->notice = 'Akun mahasiswa belum terhubung ke data mahasiswa.';
            return;
        }

        if (! Schema::hasTable('job_bookmarks')) {
            $this->notice = 'Fitur simpan lowongan belum tersedia pada database.';
            return;
        }

        abort_unless($this->publishedJobsQuery()->where('id_job', $jobId)->exists(), 404);

        $existing = DB::table('job_bookmarks')
            ->where('id_student', $student->id_student)
            ->where('id_job', $jobId)
            ->first();

        if ($existing) {
            DB::table('job_bookmarks')
                ->where('id_student', $student->id_student)
                ->where('id_job', $jobId)
                ->delete();
            $this->notice = 'Lowongan dihapus dari simpanan.';
        } else {
            DB::table('job_bookmarks')->insertOrIgnore([
                'id_student' => $student->id_student,
                'id_job' => $jobId,
                'created_at' => now(),
            ]);
            $this->notice = 'Lowongan berhasil disimpan.';
        }
    }

    public function render()
    {
        $student = $this->currentStudent();
        $studentId = $student ? (int) $student->id_student : null;
        $studentName = trim((string) (($student->full_name ?? null) ?: ($student->student_name ?? 'Mahasiswa')));

        $jobQuery = $this->publishedJobsQuery();
        $availableJobsCount = (clone $jobQuery)->count();
        $weekStart = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->startOfWeek();
        $weekEnd = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->endOfWeek();
        $newJobsThisWeek = (clone $jobQuery)
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->count();

        $savedJobIds = ($studentId && Schema::hasTable('job_bookmarks'))
            ? DB::table('job_bookmarks')->where('id_student', $studentId)->pluck('id_job')->map(fn ($id) => (int) $id)->all()
            : [];
        $appliedJobIds = $studentId
            ? JobApplication::query()->where('id_student', $studentId)->pluck('id_job')->map(fn ($id) => (int) $id)->all()
            : [];

        $recommendedJobs = (clone $jobQuery)
            ->orderByDesc('created_at')
            ->orderByDesc('id_job')
            ->limit(4)
            ->get()
            ->map(fn (Job $job) => $this->mapJob($job, $savedJobIds, $appliedJobIds))
            ->values();

        $applicationQuery = $studentId ? JobApplication::query()->where('id_student', $studentId) : JobApplication::query()->whereRaw('1 = 0');
        $applicationTotalCount = (clone $applicationQuery)->count();
        $applicationActiveCount = (clone $applicationQuery)->whereIn('status', ['SUBMITTED', 'REVIEWING'])->count();
        $applicationReviewingCount = (clone $applicationQuery)->where('status', 'REVIEWING')->count();

        $activeProjects = collect();
        $activeProjectCount = 0;
        $activeProjectValue = 0.0;
        $completedProjectCount = 0;
        $completedProjectValue = 0.0;

        if ($studentId && Schema::hasTable('orders')) {
            $ordersQuery = $this->buildProjectQuery($studentId);
            $activeRows = (clone $ordersQuery)
                ->whereIn('o.status', ['IN_PROGRESS', 'REVISION'])
                ->orderByDesc('o.updated_at')
                ->orderByDesc('o.id_order')
                ->limit(2)
                ->get();

            $activeProjects = $activeRows->map(fn ($row) => $this->mapProject($row))->values();
            $activeProjectCount = DB::table('orders')->where('id_student', $studentId)->whereIn('status', ['IN_PROGRESS', 'REVISION'])->count();
            $activeProjectValue = (float) DB::table('orders')->where('id_student', $studentId)->whereIn('status', ['IN_PROGRESS', 'REVISION'])->sum('price');
            $completedProjectCount = DB::table('orders')->where('id_student', $studentId)->where('status', 'COMPLETED')->count();
            $completedProjectValue = (float) DB::table('orders')->where('id_student', $studentId)->where('status', 'COMPLETED')->sum('price');
        }

        return view('livewire.student.dashboard', compact(
            'studentName', 'availableJobsCount', 'newJobsThisWeek', 'recommendedJobs',
            'applicationTotalCount', 'applicationActiveCount', 'applicationReviewingCount',
            'activeProjects', 'activeProjectCount', 'activeProjectValue',
            'completedProjectCount', 'completedProjectValue'
        ))->layout('layouts.student', [
            'activeMenu' => 'home',
            'pageTitle' => 'Beranda Mahasiswa',
        ]);
    }
}
