<?php

namespace App\Livewire\Student;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobBookmark;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Support\CompanyLogoUrl;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class JobDetail extends Component
{
    public int $jobId;
    public string $activeTab = 'details';
    public string $portfolioUrl = '';
    public string $coverLetter = '';
    public string $notice = '';
    public bool $isBookmarked = false;
    public ?int $submittedApplicationId = null;

    public function mount(int $job): void
    {
        $this->jobId = $job;
        $record = $this->publishedJobQuery()->firstOrFail();
        $student = $this->currentStudent();

        if ($student) {
            $this->isBookmarked = JobBookmark::query()
                ->where('id_job', $record->id_job)
                ->where('id_student', $student->id_student)
                ->exists();

            $application = JobApplication::query()
                ->where('id_job', $record->id_job)
                ->where('id_student', $student->id_student)
                ->first();

            if ($application) {
                $this->submittedApplicationId = (int) $application->id_application;
                $this->activeTab = 'status';
            }

            $this->portfolioUrl = (string) DB::table('portfolios')
                ->where('id_student', $student->id_student)
                ->whereNotNull('project_url')
                ->orderByDesc('created_at')
                ->value('project_url');
        }

        $this->coverLetter = 'Saya tertarik melamar posisi pekerjaan ini dan siap berkontribusi sesuai kualifikasi serta kebutuhan perusahaan. Saya bersedia berdiskusi lebih lanjut mengenai proses seleksi.';
    }

    private function publishedJobQuery(): Builder
    {
        return Job::query()
            ->with([
                'company.user',
                'company.verification',
                'company.profileDetails',
                'company.legalDocuments',
                'category',
                'skills',
                'details',
            ])
            ->where('id_job', $this->jobId)
            ->where('status', 'PUBLISHED')
            ->whereRaw("UPPER(COALESCE(title, '')) NOT LIKE '%MAGANG%'")
            ->whereRaw("UPPER(COALESCE(title, '')) NOT LIKE '%INTERN%'")
            ->whereRaw("UPPER(COALESCE(job_type, '')) NOT LIKE '%MAGANG%'")
            ->whereRaw("UPPER(COALESCE(job_type, '')) NOT LIKE '%PKL%'")
            ->whereHas('company.verification', fn (Builder $query) => $query->where('verification_status', 'APPROVED'))
            ->where(function (Builder $query) {
                $query->whereDoesntHave('details')
                    ->orWhereHas('details', function (Builder $details) {
                        $details->whereNull('baak_review_status')
                            ->orWhere('baak_review_status', 'APPROVED');
                    });
            });
    }

    private function currentStudent(): ?Student
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);

            return Student::query()->where('id_user', $user->getAuthIdentifier())->first();
        }

        // Local-only fallback because POLAR's login UI is intentionally not implemented yet.
        if (app()->environment('local')) {
            return Student::query()
                ->whereHas('user', fn (Builder $query) => $query->where('email', config('polar.demo_student_email', 'demo.student@polar.test')))
                ->first();
        }

        return null;
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['details', 'company', 'status'], true)) {
            return;
        }

        if ($tab === 'status' && ! $this->submittedApplicationId) {
            return;
        }

        $this->activeTab = $tab;
        $this->notice = '';
    }

    public function toggleBookmark(): void
    {
        $student = $this->currentStudent();
        if (! $student) {
            $this->notice = 'Masuk sebagai mahasiswa untuk menyimpan lowongan.';
            return;
        }

        $bookmark = JobBookmark::query()
            ->where('id_job', $this->jobId)
            ->where('id_student', $student->id_student)
            ->first();

        if ($bookmark) {
            $bookmark->delete();
            $this->isBookmarked = false;
            $this->notice = 'Lowongan dihapus dari daftar simpanan.';
            return;
        }

        JobBookmark::query()->create([
            'id_job' => $this->jobId,
            'id_student' => $student->id_student,
            'created_at' => now(),
        ]);

        $this->isBookmarked = true;
        $this->notice = 'Lowongan berhasil disimpan.';
    }

    public function submitApplication(): void
    {
        $this->resetErrorBag();
        $this->validate([
            'portfolioUrl' => ['nullable', 'url', 'max:255'],
            'coverLetter' => ['required', 'string', 'min:30', 'max:5000'],
        ], [
            'portfolioUrl.url' => 'Masukkan URL portofolio yang valid, termasuk https://.',
            'coverLetter.required' => 'Catatan singkat untuk HRD wajib diisi.',
            'coverLetter.min' => 'Catatan untuk HRD minimal 30 karakter.',
        ]);

        $student = $this->currentStudent();
        if (! $student) {
            $this->addError('application', 'Sesi mahasiswa tidak ditemukan. Login mahasiswa akan diaktifkan pada tahap autentikasi.');
            return;
        }

        $job = $this->publishedJobQuery()->first();
        if (! $job) {
            $this->addError('application', 'Lowongan tidak ditemukan atau perusahaan belum terverifikasi.');
            return;
        }

        if ($job->deadline && Carbon::parse($job->deadline)->lt(Carbon::today())) {
            $this->addError('application', 'Pendaftaran untuk lowongan ini sudah ditutup.');
            return;
        }

        $existing = JobApplication::query()
            ->where('id_job', $job->id_job)
            ->where('id_student', $student->id_student)
            ->first();

        if ($existing) {
            $this->submittedApplicationId = (int) $existing->id_application;
            $this->activeTab = 'status';
            $this->notice = 'Kamu sudah pernah mengirim lamaran untuk lowongan ini.';
            return;
        }

        $cvDocument = StudentDocument::query()
            ->where('id_student', $student->id_student)
            ->where('document_type', 'CV')
            ->whereIn('verification_status', ['PENDING', 'VERIFIED', 'APPROVED', 'DEMO'])
            ->whereNotNull('file_url')
            ->orderByDesc('updated_at')
            ->first();

        $cvUrl = $student->cv_url ?: $cvDocument?->file_url;
        if (! $cvUrl && ! ($cvDocument && $cvDocument->verification_status === 'DEMO' && app()->environment('local'))) {
            $this->addError('application', 'CV belum tersedia. Lengkapi dokumen CV pada Menu & Akun sebelum mengirim lamaran.');
            return;
        }

        try {
            $application = DB::transaction(function () use ($job, $student, $cvUrl) {
                $application = JobApplication::query()->create([
                    'id_job' => $job->id_job,
                    'id_student' => $student->id_student,
                    'cv_url' => $cvUrl,
                    'portfolio_url' => $this->portfolioUrl,
                    'cover_letter' => trim($this->coverLetter),
                    'status' => 'SUBMITTED',
                    'applied_at' => now(),
                ]);

                DB::table('application_status_histories')->insert([
                    'id_application' => $application->id_application,
                    'status' => 'SUBMITTED',
                    'note' => 'Lamaran berhasil dikirim oleh mahasiswa melalui portal POLAR.',
                    'changed_at' => now(),
                ]);

                $companyUserId = $job->company?->id_user;
                if ($companyUserId) {
                    DB::table('notifications')->insert([
                        'id_user' => $companyUserId,
                        'title' => 'Lamaran baru diterima',
                        'message' => $student->name.' mengirim lamaran untuk posisi '.$job->title.'.',
                        'type' => 'JOB_APPLICATION',
                        'is_read' => 0,
                        'created_at' => now(),
                    ]);
                }

                return $application;
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            report($exception);
            $this->addError('application', 'Lamaran belum dapat disimpan. Periksa koneksi database dan coba kembali.');
            return;
        }

        $this->submittedApplicationId = (int) $application->id_application;
        $this->activeTab = 'status';
        $this->notice = 'Lamaran berhasil dikirim. Perusahaan akan meninjau berkasmu.';
    }

    public function render()
    {
        $job = $this->publishedJobQuery()->firstOrFail();
        $student = $this->currentStudent();
        $application = null;
        $documents = collect();
        $timeline = collect();

        if ($student) {
            $documents = StudentDocument::query()
                ->where('id_student', $student->id_student)
                ->whereIn('document_type', ['CV', 'TRANSCRIPT'])
                ->orderByRaw("FIELD(document_type, 'CV', 'TRANSCRIPT')")
                ->get();

            $application = JobApplication::query()
                ->with('job')
                ->where('id_job', $job->id_job)
                ->where('id_student', $student->id_student)
                ->first();

            if ($application) {
                $timeline = DB::table('application_status_histories')
                    ->where('id_application', $application->id_application)
                    ->orderBy('changed_at')
                    ->get();
            }
        }

        $deadlineClosed = $job->deadline !== null && Carbon::parse($job->deadline)->lt(Carbon::today());
        $detail = $job->details;
        $rawJobType = strtoupper((string) $job->job_type);
        $employmentLabel = match ($detail?->employment_type) {
            'CONTRACT' => 'Karyawan Kontrak',
            'PERMANENT' => 'Karyawan Tetap',
            default => (str_contains($rawJobType, 'KONTRAK') ? 'Karyawan Kontrak' : (str_contains($rawJobType, 'TETAP') ? 'Karyawan Tetap' : ($job->job_type ?: 'Tidak dicantumkan'))),
        };
        $contractDuration = $detail?->contract_duration;
        if (! $contractDuration && str_contains($rawJobType, 'KONTRAK') && preg_match('/(\d+\s*(?:BULAN|TAHUN))/i', (string) $job->job_type, $durationMatch)) {
            $contractDuration = mb_convert_case(mb_strtolower($durationMatch[1]), MB_CASE_TITLE, 'UTF-8');
        }
        $company = $job->company;
        $companyLogoUrl = $company
            ? CompanyLogoUrl::make($company->logo ?? null, (int) $company->id_company, $company->updated_at ?? null)
            : null;
        $verification = $company?->verification;
        $profile = $company?->profileDetails;
        $benefits = $detail?->benefits ?? [];
        $responsibilities = $detail?->responsibilities ?? [];
        $majors = $detail?->recommended_majors ?? [];
        $requiredSkills = $detail?->required_competencies ?? $job->skills->pluck('name')->all();
        $preferredSkills = $detail?->preferred_competencies ?? [];

        return view('livewire.student.job-detail', [
            'job' => $job,
            'student' => $student,
            'application' => $application,
            'documents' => $documents,
            'timeline' => $timeline,
            'deadlineClosed' => $deadlineClosed,
            'detail' => $detail,
            'employmentLabel' => $employmentLabel,
            'contractDuration' => $contractDuration,
            'company' => $company,
            'companyLogoUrl' => $companyLogoUrl,
            'verification' => $verification,
            'profile' => $profile,
            'benefits' => $benefits,
            'responsibilities' => $responsibilities,
            'majors' => $majors,
            'requiredSkills' => $requiredSkills,
            'preferredSkills' => $preferredSkills,
            'legalDocuments' => $company?->legalDocuments ?? collect(),
        ])->layout('layouts.student', [
            'activeMenu' => 'jobs',
            'pageTitle' => 'Detail Lowongan',
        ]);
    }
}
