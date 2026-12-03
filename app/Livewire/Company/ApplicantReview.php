<?php

namespace App\Livewire\Company;

use App\Support\CompanyAccountPhoto;
use App\Support\CompanyLogoUrl;
use App\Support\StudentProfilePhoto;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class ApplicantReview extends Component
{
    use WithPagination;

    public int $jobId;
    public ?int $applicationId = null;
    public string $filter = 'all';
    public string $search = '';
    public string $decisionNote = '';
    public string $notice = '';

    private ?int $companyId = null;
    private ?int $companyUserId = null;
    private array $companyData = [];

    private const APPLICATION_STATUSES = ['SUBMITTED', 'REVIEWING', 'ACCEPTED', 'REJECTED'];

    public function mount(int $job, ?int $application = null): void
    {
        $this->jobId = $job;
        $this->applicationId = $application;
        $this->resolveCompany();
        $this->companyJob();

        if ($this->applicationId) {
            abort_unless($this->applicationQuery()->exists(), 404);
        }
    }

    private function currentCompanyUserId(): ?int
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403, 'Halaman ini hanya untuk akun perusahaan.');

            return (int) ($user->id_user ?? $user->getAuthIdentifier());
        }

        if (app()->environment('local')) {
            $id = DB::table('users')
                ->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))
                ->where('role', 'COMPANY')
                ->value('id_user');

            return $id ? (int) $id : null;
        }

        return null;
    }

    private function resolveCompany(): void
    {
        abort_unless(Schema::hasTable('companies') && Schema::hasTable('users'), 503, 'Data perusahaan belum tersedia.');

        $userId = $this->currentCompanyUserId();
        abort_unless($userId, 403, 'Silakan masuk menggunakan akun perusahaan.');

        $company = DB::table('companies as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)
            ->first(['c.id_company', 'c.id_user', 'c.company_name', 'c.address', 'c.logo', 'c.updated_at', 'u.full_name as pic_name']);

        abort_unless($company, 403, 'Profil perusahaan belum terdaftar.');

        $this->companyId = (int) $company->id_company;
        $this->companyUserId = (int) $userId;
        $picPhotoPath = Schema::hasTable('company_account_profiles')
            ? DB::table('company_account_profiles')->where('id_company', $this->companyId)->where('id_user', $userId)->value('profile_photo')
            : null;

        $verification = Schema::hasTable('company_verifications')
            ? DB::table('company_verifications')
                ->where('id_company', $this->companyId)
                ->orderByDesc('id_verification')
                ->value('verification_status')
            : null;

        $this->companyData = [
            'id' => $this->companyId,
            'user_id' => $this->companyUserId,
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? ''),
            'logo' => $company->logo,
            'logo_url' => CompanyLogoUrl::make($company->logo ?? null, $this->companyId, $company->updated_at ?? null),
            'pic_photo_url' => CompanyAccountPhoto::url($picPhotoPath, $this->companyId, $userId),
            'pic_name' => (string) ($company->pic_name ?? 'PIC Perusahaan'),
            'verification_status' => (string) ($verification ?? 'BELUM DIVERIFIKASI'),
            'verified' => $verification === 'APPROVED',
        ];
    }

    private function ensureCompanyResolved(): void
    {
        if (! $this->companyId || $this->companyData === []) {
            $this->resolveCompany();
        }
    }

    private function companyJob(): object
    {
        $this->ensureCompanyResolved();

        $job = DB::table('jobs')
            ->where('id_job', $this->jobId)
            ->where('id_company', $this->companyId)
            ->first();

        abort_unless($job, 404, 'Lowongan tidak ditemukan pada perusahaan ini.');

        return $job;
    }

    private function applicationQuery()
    {
        return DB::table('job_applications as ja')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->join('students as s', 's.id_student', '=', 'ja.id_student')
            ->where('j.id_company', $this->companyId)
            ->where('j.id_job', $this->jobId)
            ->where('ja.id_application', $this->applicationId);
    }

    private function optionalColumn(string $table, array $candidates): ?string
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        foreach ($candidates as $column) {
            if (Schema::hasColumn($table, $column)) {
                return $column;
            }
        }

        return null;
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return '';
    }

    private function statusLabel(string $status): string
    {
        return match (strtoupper($status)) {
            'SUBMITTED' => 'Review Berkas',
            'REVIEWING' => 'Screening & Wawancara',
            'ACCEPTED' => 'Siap SPK / Diterima',
            'REJECTED' => 'Tidak Lolos',
            default => Str::headline(strtolower($status)),
        };
    }

    private function statusClass(string $status): string
    {
        return match (strtoupper($status)) {
            'SUBMITTED' => 'submitted',
            'REVIEWING' => 'reviewing',
            'ACCEPTED' => 'accepted',
            'REJECTED' => 'rejected',
            default => 'submitted',
        };
    }

    private function requiredJobSkills(int $jobId): array
    {
        $skills = [];

        if (Schema::hasTable('job_skills') && Schema::hasTable('skills')
            && Schema::hasColumn('job_skills', 'id_job')
            && Schema::hasColumn('job_skills', 'id_skill')
            && Schema::hasColumn('skills', 'id_skill')
            && Schema::hasColumn('skills', 'name')) {
            $skills = DB::table('job_skills as js')
                ->join('skills as sk', 'sk.id_skill', '=', 'js.id_skill')
                ->where('js.id_job', $jobId)
                ->orderBy('sk.name')
                ->pluck('sk.name')
                ->map(fn ($name) => trim((string) $name))
                ->filter()
                ->unique(fn ($name) => mb_strtolower($name))
                ->values()
                ->all();
        }

        if ($skills === [] && Schema::hasTable('job_details')
            && Schema::hasColumn('job_details', 'id_job')
            && Schema::hasColumn('job_details', 'required_competencies')) {
            $raw = DB::table('job_details')->where('id_job', $jobId)->value('required_competencies');
            $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
            if (is_array($decoded)) {
                $skills = collect($decoded)
                    ->map(fn ($name) => trim((string) $name))
                    ->filter()
                    ->unique(fn ($name) => mb_strtolower($name))
                    ->values()
                    ->all();
            }
        }

        return $skills;
    }

    private function parseTechStack(?string $stack): array
    {
        $stack = trim((string) $stack);
        if ($stack === '') {
            return [];
        }

        $decoded = json_decode($stack, true);
        if (is_array($decoded)) {
            $parts = $decoded;
        } else {
            $parts = preg_split('/[,;|\r\n]+/', $stack) ?: [];
        }

        return collect($parts)
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique(fn ($value) => mb_strtolower($value))
            ->values()
            ->all();
    }

    private function skillMatches(array $candidateSkills, array $requiredSkills): array
    {
        if ($requiredSkills === []) {
            return [[], null];
        }

        $normalise = static fn (string $value): string => trim((string) preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($value)));
        $candidateNormalised = array_map($normalise, $candidateSkills);
        $matched = [];

        foreach ($requiredSkills as $required) {
            $needle = $normalise((string) $required);
            if ($needle === '') {
                continue;
            }

            foreach ($candidateNormalised as $candidateSkill) {
                if ($candidateSkill === $needle
                    || str_contains(' '.$candidateSkill.' ', ' '.$needle.' ')
                    || str_contains(' '.$needle.' ', ' '.$candidateSkill.' ')) {
                    $matched[] = $required;
                    break;
                }
            }
        }

        $total = count($requiredSkills);
        $percent = $total > 0 ? (int) round((count($matched) / $total) * 100) : null;

        return [$matched, $percent];
    }

    /**
     * Load skills and portfolio score for a small set of applicants in bulk.
     * Student capabilities come only from student_skills or published portfolio tech_stack.
     */
    private function applicantCompetencyData(array $studentIds): array
    {
        $ids = array_values(array_unique(array_filter($studentIds, fn ($id) => $id !== null && $id !== '')));
        if ($ids === []) {
            return ['skills' => [], 'scores' => [], 'portfolios' => []];
        }

        $skillsByStudent = [];
        $scoresByStudent = [];
        $portfoliosByStudent = [];

        if (Schema::hasTable('student_skills') && Schema::hasTable('skills')
            && Schema::hasColumn('student_skills', 'id_student')
            && Schema::hasColumn('student_skills', 'id_skill')
            && Schema::hasColumn('skills', 'id_skill')
            && Schema::hasColumn('skills', 'name')) {
            $studentSkills = DB::table('student_skills as ss')
                ->join('skills as sk', 'sk.id_skill', '=', 'ss.id_skill')
                ->whereIn('ss.id_student', $ids)
                ->orderBy('sk.name')
                ->get(['ss.id_student', 'sk.name']);

            foreach ($studentSkills as $row) {
                $key = (string) $row->id_student;
                $name = trim((string) $row->name);
                if ($name !== '' && ! in_array($name, $skillsByStudent[$key] ?? [], true)) {
                    $skillsByStudent[$key][] = $name;
                }
            }
        }

        if (Schema::hasTable('student_portfolios')
            && Schema::hasColumn('student_portfolios', 'id_portfolio')
            && Schema::hasColumn('student_portfolios', 'id_student')) {
            $availablePortfolioColumns = Schema::getColumnListing('student_portfolios');
            $select = array_values(array_intersect([
                'id_portfolio', 'id_student', 'title', 'category', 'summary',
                'tech_stack', 'thumbnail_path', 'publication_status', 'review_score',
            ], $availablePortfolioColumns));
            $hasScore = in_array('review_score', $availablePortfolioColumns, true);
            $portfolioQuery = DB::table('student_portfolios')->whereIn('id_student', $ids);
            if (in_array('publication_status', $availablePortfolioColumns, true)) {
                $portfolioQuery->where('publication_status', 'PUBLISHED');
            }
            if (in_array('updated_at', $availablePortfolioColumns, true)) {
                $portfolioQuery->orderByDesc('updated_at');
            } elseif (in_array('created_at', $availablePortfolioColumns, true)) {
                $portfolioQuery->orderByDesc('created_at');
            }
            $portfolioRows = $portfolioQuery->get($select);

            foreach ($portfolioRows as $portfolio) {
                $key = (string) $portfolio->id_student;
                $portfoliosByStudent[$key][] = $portfolio;

                if ($hasScore && $portfolio->review_score !== null && is_numeric($portfolio->review_score)) {
                    $scoresByStudent[$key][] = (float) $portfolio->review_score;
                }

                if (($skillsByStudent[$key] ?? []) === []) {
                    foreach ($this->parseTechStack($portfolio->tech_stack ?? null) as $skill) {
                        if (! in_array($skill, $skillsByStudent[$key] ?? [], true)) {
                            $skillsByStudent[$key][] = $skill;
                        }
                    }
                }
            }
        }

        $scoresByStudent = collect($scoresByStudent)
            ->map(fn ($scores) => count($scores) ? array_sum($scores) / count($scores) : null)
            ->all();

        return [
            'skills' => $skillsByStudent,
            'scores' => $scoresByStudent,
            'portfolios' => $portfoliosByStudent,
        ];
    }

    private function decorateApplicant(object $applicant, array $jobSkills, array $competencyData): object
    {
        $studentId = (string) $applicant->id_student;
        $candidateSkills = $competencyData['skills'][$studentId] ?? [];
        [$matchedSkills, $matchPercent] = $this->skillMatches($candidateSkills, $jobSkills);

        $applicant->display_name = (string) (($applicant->full_name ?? null) ?: ($applicant->name ?? 'Mahasiswa POLAR'));
        $applicant->major = (string) ($applicant->profile_major ?? '');
        $applicant->semester = (string) ($applicant->profile_semester ?? '');
        $applicant->gpa = (string) ($applicant->profile_gpa ?? '');
        $applicant->entry_year = (string) ($applicant->profile_entry_year ?? '');
        $applicant->domicile = (string) ($applicant->profile_domicile ?? '');
        $applicant->skills = $candidateSkills;
        $applicant->matched_skills = $matchedSkills;
        $applicant->match_percent = $matchPercent;
        $applicant->portfolio_score = $competencyData['scores'][$studentId] ?? null;
        $applicant->portfolios = $competencyData['portfolios'][$studentId] ?? [];
        $applicant->status_label = $this->statusLabel((string) $applicant->status);
        $applicant->status_class = $this->statusClass((string) $applicant->status);
        $applicant->photo_url = $this->photoUrl($applicant->profile_photo ?? null, $studentId);
        $applicant->education_caption = trim(implode(' · ', array_filter([
            $applicant->major ?: null,
            'Polinela'.($applicant->entry_year !== '' ? ' (Angkatan '.$applicant->entry_year.')' : ''),
        ])));

        return $applicant;
    }

    private function photoUrl(?string $photo, string|int|null $studentId): ?string
    {
        return StudentProfilePhoto::url($photo, $studentId);
    }

    private function safePortfolioUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        if (str_starts_with($url, '/')) {
            return url($url);
        }

        return null;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setFilter(string $filter): void
    {
        abort_unless(in_array($filter, array_merge(['all'], self::APPLICATION_STATUSES), true), 422);
        $this->filter = $filter;
        $this->resetPage();
    }

    private function addHistory(int $applicationId, string $status, string $note): void
    {
        if (! Schema::hasTable('application_status_histories')) {
            return;
        }

        $columns = Schema::getColumnListing('application_status_histories');
        $row = [];
        foreach ([
            'id_application' => $applicationId,
            'status' => $status,
            'note' => $note,
            'changed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ] as $column => $value) {
            if (in_array($column, $columns, true)) {
                $row[$column] = $value;
            }
        }

        if (isset($row['id_application'], $row['status'])) {
            DB::table('application_status_histories')->insert($row);
        }
    }

    private function notifyStudent(int $applicationId, string $title, string $message): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasColumn('students', 'id_user')) {
            return;
        }

        $userId = DB::table('job_applications as ja')
            ->join('students as s', 's.id_student', '=', 'ja.id_student')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->where('ja.id_application', $applicationId)
            ->where('j.id_company', $this->companyId)
            ->value('s.id_user');

        if (! $userId) {
            return;
        }

        $requiredColumns = ['id_user', 'title', 'message', 'type', 'is_read', 'created_at'];
        foreach ($requiredColumns as $column) {
            if (! Schema::hasColumn('notifications', $column)) {
                return;
            }
        }

        DB::table('notifications')->insert([
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => 'JOB_APPLICATION_STATUS',
            'is_read' => 0,
            'created_at' => now(),
        ]);
    }

    private function updateApplicationStatus(int $applicationId, string $status, ?string $note = null): void
    {
        abort_unless(in_array($status, ['REVIEWING', 'ACCEPTED', 'REJECTED'], true), 422);

        $this->ensureCompanyResolved();

        $defaultNote = match ($status) {
            'REVIEWING' => 'Perusahaan mulai meninjau berkas dan kualifikasi kandidat.',
            'ACCEPTED' => 'Kandidat disetujui oleh perusahaan untuk melanjutkan proses penerimaan.',
            'REJECTED' => 'Kandidat belum sesuai dengan kebutuhan posisi saat ini.',
        };
        $historyNote = trim((string) $note) !== '' ? trim((string) $note) : $defaultNote;

        DB::transaction(function () use ($applicationId, $status, $historyNote): void {
            $application = DB::table('job_applications as ja')
                ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
                ->where('ja.id_application', $applicationId)
                ->where('ja.id_job', $this->jobId)
                ->where('j.id_company', $this->companyId)
                ->lockForUpdate()
                ->first(['ja.status']);

            abort_unless($application, 404, 'Lamaran tidak ditemukan pada lowongan perusahaan ini.');
            abort_unless(in_array($application->status, ['SUBMITTED', 'REVIEWING'], true), 422, 'Keputusan untuk lamaran ini sudah pernah diberikan.');
            if ($status === 'REVIEWING') {
                abort_unless($application->status === 'SUBMITTED', 422, 'Lamaran sudah masuk tahap peninjauan.');
            }

            $updated = DB::table('job_applications')
                ->where('id_application', $applicationId)
                ->where('id_job', $this->jobId)
                ->whereIn('status', ['SUBMITTED', 'REVIEWING'])
                ->update(['status' => $status]);

            abort_unless($updated === 1, 409, 'Status lamaran berubah. Muat ulang antrean sebelum mencoba kembali.');
            $this->addHistory($applicationId, $status, $historyNote);

            $notification = match ($status) {
                'REVIEWING' => ['Lamaran sedang ditinjau', 'Perusahaan mulai meninjau berkas lamaran pekerjaan yang kamu kirim.'],
                'ACCEPTED' => ['Lamaran diterima', 'Selamat, perusahaan menyetujui lamaranmu. Pantau informasi lanjutan melalui POLAR.'],
                'REJECTED' => ['Pembaruan hasil lamaran', 'Terima kasih telah melamar. Untuk posisi ini, perusahaan belum dapat melanjutkan lamaranmu.'],
            };

            $this->notifyStudent($applicationId, $notification[0], $notification[1]);
        });
    }

    public function markReviewing(): void
    {
        abort_unless($this->applicationId, 404);
        $this->updateApplicationStatus($this->applicationId, 'REVIEWING');
        $this->notice = 'Lamaran ditandai sedang ditinjau.';
    }

    public function decide(string $status): void
    {
        abort_unless($this->applicationId, 404);
        abort_unless(in_array($status, ['ACCEPTED', 'REJECTED'], true), 422);

        $this->updateApplicationStatus($this->applicationId, $status, $this->decisionNote);
        $this->decisionNote = '';
        $this->notice = $status === 'ACCEPTED'
            ? 'Kandidat berhasil disetujui untuk melanjutkan proses penerimaan.'
            : 'Lamaran kandidat ditandai tidak lolos.';
    }

    public function decideApplicant(int $applicationId, string $status): void
    {
        abort_unless(in_array($status, ['ACCEPTED', 'REJECTED'], true), 422);

        $this->updateApplicationStatus($applicationId, $status, $this->decisionNote);
        $this->decisionNote = '';
        $this->notice = $status === 'ACCEPTED'
            ? 'Kandidat berhasil disetujui. Status dan notifikasi mahasiswa telah diperbarui.'
            : 'Lamaran kandidat ditandai tidak lolos. Status dan notifikasi mahasiswa telah diperbarui.';
        $this->resetPage();
    }

    private function applicantListingQuery()
    {
        $query = DB::table('job_applications as ja')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->join('students as s', 's.id_student', '=', 'ja.id_student')
            ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
            ->where('j.id_company', $this->companyId)
            ->where('j.id_job', $this->jobId)
            ->select([
                'ja.id_application', 'ja.id_job', 'ja.id_student', 'ja.cv_url', 'ja.cover_letter', 'ja.status', 'ja.applied_at',
                's.name', 's.student_number', 's.phone', 's.bio', 's.profile_photo', 's.cv_url as student_cv_url',
                'u.full_name', 'u.email',
            ]);
        if (Schema::hasColumn('job_applications', 'portfolio_url')) {
            $query->addSelect('ja.portfolio_url');
        } else {
            $query->addSelect(DB::raw('NULL as portfolio_url'));
        }

        $majorColumn = $this->optionalColumn('students', ['program_study', 'study_program', 'program_name', 'prodi', 'major', 'department', 'student_major']);
        $semesterColumn = $this->optionalColumn('students', ['semester_label', 'semester', 'current_semester', 'semester_number']);
        $gpaColumn = $this->optionalColumn('students', ['ipk', 'gpa', 'grade_point_average']);
        $yearColumn = $this->optionalColumn('students', ['admission_year', 'entry_year', 'angkatan', 'year_of_entry']);

        $query->addSelect(
            $majorColumn ? "s.$majorColumn as profile_major" : DB::raw('NULL as profile_major'),
            $semesterColumn ? "s.$semesterColumn as profile_semester" : DB::raw('NULL as profile_semester'),
            $gpaColumn ? "s.$gpaColumn as profile_gpa" : DB::raw('NULL as profile_gpa'),
            $yearColumn ? "s.$yearColumn as profile_entry_year" : DB::raw('NULL as profile_entry_year')
        );

        if (Schema::hasTable('student_profile_details')) {
            $query->leftJoin('student_profile_details as sp', 'sp.id_student', '=', 's.id_student');
            $query->addSelect(
                Schema::hasColumn('student_profile_details', 'domicile') ? 'sp.domicile as profile_domicile' : DB::raw('NULL as profile_domicile'),
                Schema::hasColumn('student_profile_details', 'bio') ? 'sp.bio as profile_bio' : DB::raw('NULL as profile_bio'),
                Schema::hasColumn('student_profile_details', 'whatsapp_number') ? 'sp.whatsapp_number' : DB::raw('NULL as whatsapp_number')
            );
        } else {
            $query->addSelect(DB::raw('NULL as profile_domicile'), DB::raw('NULL as profile_bio'), DB::raw('NULL as whatsapp_number'));
        }

        if (Schema::hasTable('student_portfolios')
            && Schema::hasColumn('student_portfolios', 'id_student')
            && Schema::hasColumn('student_portfolios', 'review_score')) {
            $scoreQuery = DB::table('student_portfolios as score_portfolio')
                ->selectRaw('AVG(score_portfolio.review_score)')
                ->whereColumn('score_portfolio.id_student', 'ja.id_student');
            if (Schema::hasColumn('student_portfolios', 'publication_status')) {
                $scoreQuery->where('score_portfolio.publication_status', 'PUBLISHED');
            }
            $query->selectSub($scoreQuery, 'portfolio_score');
        } else {
            $query->addSelect(DB::raw('NULL as portfolio_score'));
        }

        return $query;
    }

    private function applyListingFilters($query): void
    {
        if ($this->filter !== 'all') {
            $query->where('ja.status', $this->filter);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(fn ($builder) => $builder
                ->where('s.name', 'LIKE', $term)
                ->orWhere('u.full_name', 'LIKE', $term)
                ->orWhere('s.student_number', 'LIKE', $term)
                ->orWhere('j.title', 'LIKE', $term));
        }
    }

    private function decorateApplicantRows($rows, array $requiredSkills)
    {
        $studentIds = $rows->pluck('id_student')->map(fn ($id) => (string) $id)->all();
        $competencyData = $this->applicantCompetencyData($studentIds);

        return $rows->map(fn ($row) => $this->decorateApplicant($row, $requiredSkills, $competencyData));
    }

    private function applicantSummary(int $jobId, object $job): array
    {
        $base = DB::table('job_applications as ja')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->where('j.id_company', $this->companyId)
            ->where('j.id_job', $jobId);

        $counts = ['all' => (clone $base)->count()];
        foreach (self::APPLICATION_STATUSES as $status) {
            $counts[$status] = (clone $base)->where('ja.status', $status)->count();
        }

        $counts['new_24h'] = (clone $base)
            ->where('ja.applied_at', '>=', now()->subDay())
            ->count();

        $quota = null;
        if (Schema::hasTable('job_details') && Schema::hasColumn('job_details', 'quota_students')) {
            $quota = DB::table('job_details')->where('id_job', $jobId)->value('quota_students');
        }
        $counts['quota'] = is_numeric($quota) ? (int) $quota : null;
        $counts['remaining_slots'] = $counts['quota'] !== null
            ? max(0, $counts['quota'] - $counts['ACCEPTED'])
            : null;

        $job->quota_students = $counts['quota'];
        $job->job_code = $job->job_code ?? null;

        return $counts;
    }

    public function render()
    {
        $this->ensureCompanyResolved();
        $job = $this->companyJob();

        if ($this->applicationId) {
            $query = $this->applicationQuery()
                ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
                ->select([
                    'ja.id_application', 'ja.id_job', 'ja.id_student', 'ja.cv_url', 'ja.cover_letter', 'ja.status', 'ja.applied_at',
                    's.name', 's.student_number', 's.phone', 's.bio', 's.profile_photo', 's.cv_url as student_cv_url',
                    'u.full_name', 'u.email',
                ]);

            if (Schema::hasColumn('job_applications', 'portfolio_url')) {
                $query->addSelect('ja.portfolio_url');
            } else {
                $query->addSelect(DB::raw('NULL as portfolio_url'));
            }

            if (Schema::hasTable('student_profile_details')) {
                $query->leftJoin('student_profile_details as sp', 'sp.id_student', '=', 's.id_student')
                    ->addSelect(
                        Schema::hasColumn('student_profile_details', 'whatsapp_number') ? 'sp.whatsapp_number' : DB::raw('NULL as whatsapp_number'),
                        Schema::hasColumn('student_profile_details', 'industry_email') ? 'sp.industry_email' : DB::raw('NULL as industry_email'),
                        Schema::hasColumn('student_profile_details', 'domicile') ? 'sp.domicile' : DB::raw('NULL as domicile'),
                        Schema::hasColumn('student_profile_details', 'bio') ? 'sp.bio as profile_bio' : DB::raw('NULL as profile_bio')
                    );
            } else {
                $query->addSelect(DB::raw('NULL as whatsapp_number'), DB::raw('NULL as industry_email'), DB::raw('NULL as domicile'), DB::raw('NULL as profile_bio'));
            }

            $candidate = $query->first();
            abort_unless($candidate, 404);

            $student = (array) DB::table('students')->where('id_student', $candidate->id_student)->first();
            $candidate->program_study = $this->firstValue($student, ['program_study', 'study_program', 'program_name', 'prodi', 'major', 'department']);
            $candidate->semester = $this->firstValue($student, ['semester_label', 'semester', 'current_semester', 'semester_number', 'semester']);
            $candidate->gpa = $this->firstValue($student, ['ipk', 'gpa', 'grade_point_average']);
            $candidate->entry_year = $this->firstValue($student, ['admission_year', 'entry_year', 'angkatan', 'year_of_entry']);
            $candidate->bio = (string) ($candidate->profile_bio ?: $candidate->bio ?: 'Belum ada ringkasan profil yang ditambahkan.');
            $candidate->display_name = (string) ($candidate->full_name ?: $candidate->name ?: 'Mahasiswa POLAR');
            $candidate->photo_url = $this->photoUrl($candidate->profile_photo ?? null, (string) $candidate->id_student);

            $documents = Schema::hasTable('student_documents') && Schema::hasColumn('student_documents', 'id_student')
                ? DB::table('student_documents')->where('id_student', $candidate->id_student)
                    ->when(Schema::hasColumn('student_documents', 'created_at'), fn ($query) => $query->orderByDesc('created_at'))
                    ->get()
                : collect();
            $cvDocument = $documents->first(fn ($document) => strtoupper((string) $document->document_type) === 'CV');
            $cvAvailable = (bool) ($candidate->cv_url ?: $candidate->student_cv_url ?: $cvDocument?->file_url);

            $portfolios = collect();
            if (Schema::hasTable('student_portfolios') && Schema::hasColumn('student_portfolios', 'id_student')) {
                $portfolioQuery = DB::table('student_portfolios')->where('id_student', (string) $candidate->id_student);
                if (Schema::hasColumn('student_portfolios', 'publication_status')) {
                    $portfolioQuery->where('publication_status', 'PUBLISHED');
                }
                if (Schema::hasColumn('student_portfolios', 'updated_at')) {
                    $portfolioQuery->orderByDesc('updated_at');
                } elseif (Schema::hasColumn('student_portfolios', 'created_at')) {
                    $portfolioQuery->orderByDesc('created_at');
                }
                $portfolios = $portfolioQuery->get();
            }

            $legacyPortfolioUrl = $this->safePortfolioUrl($candidate->portfolio_url ?? null);
            $skills = collect($this->applicantCompetencyData([(string) $candidate->id_student])['skills'][(string) $candidate->id_student] ?? []);

            $histories = collect();
            if (Schema::hasTable('application_status_histories')) {
                $historyOrder = $this->optionalColumn('application_status_histories', ['changed_at', 'created_at', 'id_history']);
                $historyQuery = DB::table('application_status_histories')->where('id_application', $this->applicationId);
                if ($historyOrder) {
                    $historyQuery->orderByDesc($historyOrder);
                }
                $histories = $historyQuery->get();
            }

            return view('livewire.company.applicant-review', [
                'job' => $job,
                'counts' => $this->applicantSummary($this->jobId, $job),
                'candidate' => $candidate,
                'documents' => $documents,
                'cvAvailable' => $cvAvailable,
                'portfolios' => $portfolios,
                'legacyPortfolioUrl' => $legacyPortfolioUrl,
                'skills' => $skills,
                'histories' => $histories,
            ])->layout('layouts.company', [
                'activeMenu' => 'jobs',
                'pageTitle' => 'Tinjau Berkas Kandidat',
                'companyData' => $this->companyData,
            ]);
        }

        $counts = $this->applicantSummary($this->jobId, $job);
        $jobSkills = $this->requiredJobSkills($this->jobId);

        $featuredQuery = $this->applicantListingQuery();
        $this->applyListingFilters($featuredQuery);
        if (Schema::hasTable('student_portfolios') && Schema::hasColumn('student_portfolios', 'review_score')) {
            $featuredQuery->orderByDesc('portfolio_score');
        }
        $featured = $featuredQuery
            ->orderByRaw("CASE ja.status WHEN 'SUBMITTED' THEN 1 WHEN 'REVIEWING' THEN 2 WHEN 'ACCEPTED' THEN 3 WHEN 'REJECTED' THEN 4 ELSE 5 END")
            ->orderByDesc('ja.applied_at')
            ->first();

        $queueQuery = $this->applicantListingQuery();
        $this->applyListingFilters($queueQuery);
        if ($featured) {
            $queueQuery->where('ja.id_application', '<>', $featured->id_application);
        }
        $queueQuery
            ->orderByRaw("CASE ja.status WHEN 'SUBMITTED' THEN 1 WHEN 'REVIEWING' THEN 2 WHEN 'ACCEPTED' THEN 3 WHEN 'REJECTED' THEN 4 ELSE 5 END")
            ->orderByDesc('ja.applied_at');

        $applicants = $queueQuery->paginate(4);
        $applicants->setCollection($this->decorateApplicantRows($applicants->getCollection(), $jobSkills));

        if ($featured) {
            $featured = $this->decorateApplicantRows(collect([$featured]), $jobSkills)->first();

            $documents = Schema::hasTable('student_documents')
                ? DB::table('student_documents')->where('id_student', $featured->id_student)->orderByDesc('created_at')->get()
                : collect();
            $featured->cv_document = $documents->first(fn ($document) => strtoupper((string) $document->document_type) === 'CV');
            $featured->transcript_document = $documents->first(function ($document): bool {
                $type = strtoupper((string) $document->document_type);
                return str_contains($type, 'TRANSCRIPT') || str_contains($type, 'TRANSKRIP');
            });
            $featured->cv_available = (bool) ($featured->cv_url ?: $featured->student_cv_url ?: $featured->cv_document?->file_url);
            $featured->transcript_available = (bool) ($featured->transcript_document?->file_url);
            $featured->legacy_portfolio_url = $this->safePortfolioUrl($featured->portfolio_url ?? null);
            $featured->primary_portfolio = collect($featured->portfolios)->first();
        }

        return view('livewire.company.applicant-review', [
            'job' => $job,
            'counts' => $counts,
            'featuredApplicant' => $featured,
            'applicants' => $applicants,
            'jobSkills' => $jobSkills,
        ])->layout('layouts.company', [
            'activeMenu' => 'jobs',
            'pageTitle' => 'Verifikasi & Kelola Pelamar',
            'companyData' => $this->companyData,
        ]);
    }
}
