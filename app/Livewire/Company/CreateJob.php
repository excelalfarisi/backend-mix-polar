<?php

namespace App\Livewire\Company;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class CreateJob extends Component
{
    public string $search = '';
    public string $title = '';
    public string $employmentType = 'PERMANENT';
    public string $contractDuration = '';
    public ?int $categoryId = null;
    public string $applicationDeadline = '';

    public string $workModel = 'HYBRID';
    public string $placementAddress = '';

    public string $salaryMin = '';
    public string $salaryMax = '';
    public array $benefits = [];

    public string $description = '';
    public array $responsibilities = ['', '', ''];

    public array $recommendedMajors = [
        'D4 Rekayasa Perangkat Lunak (TRPL)',
        'D3 Manajemen Informatika (MI)',
        'D4 Teknik Komputer (TK)',
    ];
    public int $minimumSemester = 5;
    public string $minimumGpa = '3.00';
    public array $requiredCompetencies = [];
    public array $preferredCompetencies = [];
    public string $requiredSkillInput = '';
    public string $preferredSkillInput = '';

    public array $companyData = [];
    public bool $companyVerified = false;
    public string $companyVerificationStatus = 'BELUM DIVERIFIKASI';
    public ?int $editingJobId = null;
    public bool $isEditMode = false;
    public bool $isCorrectionMode = false;
    public string $adminCorrectionNote = '';

    private ?int $companyId = null;

    private const EMPLOYMENT_TYPES = [
        'PERMANENT' => 'Karyawan Tetap',
        'CONTRACT' => 'Karyawan Kontrak',
    ];

    private const WORK_MODELS = [
        'HYBRID' => 'Hybrid (WFO & WFH)',
        'ONSITE' => 'On-site (WFO Penuh)',
        'REMOTE' => 'Full Remote (WFH)',
    ];

    private const MAJORS = [
        'D4 Rekayasa Perangkat Lunak (TRPL)',
        'D3 Manajemen Informatika (MI)',
        'D4 Teknik Komputer (TK)',
        'D3 Komunikasi Rekayasa Multimedia',
        'D4 Akuntansi Perpajakan',
    ];

    private const BENEFIT_OPTIONS = [
        'BPJS Kesehatan & Ketenagakerjaan',
        'Tunjangan Makan dan Transportasi',
        'Laptop / Perangkat Kerja',
        'Asuransi Kesehatan Tambahan',
        'Pelatihan dan Sertifikasi Profesional',
        'Bonus / Insentif Kinerja',
    ];

    public function mount(?int $job = null): void
    {
        $this->resolveCompany();
        $this->placementAddress = (string) ($this->companyData['address'] ?? '');

        if (Schema::hasTable('job_categories')) {
            $this->categoryId = DB::table('job_categories')->where('name', 'TI & RPL')->value('id_job_category')
                ?? DB::table('job_categories')->orderBy('name')->value('id_job_category');
        }

        if ($job !== null) {
            $this->loadJobForEditing($job);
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
            ->first([
                'c.id_company', 'c.company_name', 'c.address', 'c.logo', 'c.phone', 'c.website',
                'u.full_name as pic_name', 'u.email as pic_email',
            ]);
        abort_unless($company, 403, 'Profil perusahaan untuk akun ini belum terdaftar.');

        $verification = Schema::hasTable('company_verifications')
            ? DB::table('company_verifications')->where('id_company', $company->id_company)->orderByDesc('id_verification')->first(['verification_status'])
            : null;

        $this->companyId = (int) $company->id_company;
        $this->companyVerified = ($verification->verification_status ?? null) === 'APPROVED';
        $this->companyVerificationStatus = (string) ($verification->verification_status ?? 'BELUM DIVERIFIKASI');
        $this->companyData = [
            'id' => $this->companyId,
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? ''),
            'logo' => $company->logo,
            'phone' => (string) ($company->phone ?? ''),
            'website' => (string) ($company->website ?? ''),
            'pic_name' => (string) ($company->pic_name ?? ''),
            'pic_email' => (string) ($company->pic_email ?? ''),
            'verification_status' => $this->companyVerificationStatus,
            'verified' => $this->companyVerified,
        ];
    }

    private function decodeFieldArray(mixed $value): array
    {
        if (is_array($value)) return array_values(array_filter(array_map(static fn ($item) => trim((string) $item), $value)));
        if (! is_string($value) || trim($value) === '') return [];
        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_values(array_filter(array_map(static fn ($item) => trim((string) $item), $decoded)));
        }
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $value) ?: [])));
    }

    private function loadJobForEditing(int $jobId): void
    {
        abort_unless(Schema::hasTable('jobs') && Schema::hasTable('job_details'), 503, 'Data detail lowongan belum tersedia.');

        // Always scope the record to the authenticated company. A guessed job ID
        // from another company must never expose or modify its vacancy data.
        $job = DB::table('jobs')
            ->where('id_job', $jobId)
            ->where('id_company', $this->companyId)
            ->first();
        abort_unless($job, 404, 'Lowongan tidak ditemukan pada akun perusahaan ini.');

        $detail = DB::table('job_details')->where('id_job', $jobId)->first();
        $jobStatus = strtoupper((string) ($job->status ?? ''));
        $reviewStatus = strtoupper((string) ($detail->baak_review_status ?? ''));

        $this->editingJobId = $jobId;
        $this->isEditMode = true;
        $this->isCorrectionMode = $jobStatus === 'REVISION_REQUESTED' || $reviewStatus === 'REVISION_REQUESTED';
        $this->adminCorrectionNote = $this->isCorrectionMode ? (string) ($detail->baak_review_note ?? '') : '';
        $this->title = (string) ($job->title ?? '');
        $this->applicationDeadline = ! empty($job->deadline) ? date('Y-m-d', strtotime((string) $job->deadline)) : '';
        $this->employmentType = strtoupper((string) ($detail->employment_type ?? 'PERMANENT')) === 'CONTRACT' ? 'CONTRACT' : 'PERMANENT';
        $this->contractDuration = (string) ($detail->contract_duration ?? '');
        $this->categoryId = isset($job->id_job_category) ? (int) $job->id_job_category : $this->categoryId;
        $this->workModel = in_array(strtoupper((string) ($detail->work_model ?? 'HYBRID')), ['HYBRID', 'ONSITE', 'REMOTE'], true)
            ? strtoupper((string) ($detail->work_model ?? 'HYBRID')) : 'HYBRID';
        $this->placementAddress = (string) (($detail->placement_address ?? '') ?: ($job->location ?? '') ?: ($this->companyData['address'] ?? ''));
        $this->salaryMin = (string) ($job->salary_min ?? '');
        $this->salaryMax = (string) ($job->salary_max ?? '');
        $this->benefits = $this->decodeFieldArray($detail->benefits ?? null);
        $this->description = (string) ($job->description ?? '');
        $this->responsibilities = $this->decodeFieldArray($detail->responsibilities ?? null);
        while (count($this->responsibilities) < 3) $this->responsibilities[] = '';
        $this->recommendedMajors = $this->decodeFieldArray($detail->recommended_majors ?? null);
        if ($this->recommendedMajors === []) $this->recommendedMajors = [self::MAJORS[0]];
        $this->minimumSemester = max(1, min(14, (int) ($detail->minimum_semester ?? 5)));
        $this->minimumGpa = (string) ($detail->minimum_gpa ?? '3.00');
        $this->requiredCompetencies = $this->decodeFieldArray($detail->required_competencies ?? null);
        if (Schema::hasTable('job_skills') && Schema::hasTable('skills')) {
            $skillNames = DB::table('job_skills as js')->join('skills as sk', 'sk.id_skill', '=', 'js.id_skill')
                ->where('js.id_job', $jobId)->orderBy('sk.name')->pluck('sk.name')->all();
            if ($skillNames !== []) $this->requiredCompetencies = array_values(array_unique(array_merge($this->requiredCompetencies, $skillNames)));
        }
        $this->preferredCompetencies = $this->decodeFieldArray($detail->preferred_competencies ?? null);
    }

    private function notifyAdminsOfJobSubmission(int $jobId, string $title, bool $resubmitted = false): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('users')) return;
        $adminIds = DB::table('users')->where('role', 'ADMIN')->pluck('id_user')->all();
        if ($adminIds === []) return;
        $columns = Schema::getColumnListing('notifications');
        $actionUrl = route('admin.job-verification', [], false);
        foreach ($adminIds as $adminId) {
            $row = [
                'id_user' => (int) $adminId,
                'title' => $resubmitted ? 'Lowongan diperbaiki dan diajukan ulang' : 'Lowongan baru menunggu verifikasi',
                'message' => ($resubmitted ? 'Perusahaan mengajukan ulang perbaikan lowongan: ' : 'Perusahaan mengajukan lowongan baru: ').$title.'. Periksa kelengkapan sebelum menyetujui publikasi.',
                'type' => 'JOB_VERIFICATION_PENDING',
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (in_array('action_url', $columns, true)) $row['action_url'] = $actionUrl;
            DB::table('notifications')->insert(array_intersect_key($row, array_flip($columns)));
        }
    }

    private function saveJobSkills(int $jobId, array $skills): void
    {
        if (! Schema::hasTable('job_skills') || ! Schema::hasTable('skills')) return;
        DB::table('job_skills')->where('id_job', $jobId)->delete();
        foreach ($skills as $skillName) {
            $normalized = trim((string) $skillName);
            if ($normalized === '') continue;
            $skillId = DB::table('skills')->whereRaw('LOWER(name) = ?', [mb_strtolower($normalized)])->value('id_skill');
            if (! $skillId) {
                $insert = ['name' => $normalized];
                if (Schema::hasColumn('skills', 'created_at')) $insert['created_at'] = now();
                if (Schema::hasColumn('skills', 'updated_at')) $insert['updated_at'] = now();
                $skillId = DB::table('skills')->insertGetId($insert);
            }
            DB::table('job_skills')->insertOrIgnore(['id_job' => $jobId, 'id_skill' => $skillId]);
        }
    }

    public function addResponsibility(): void
    {
        if (count($this->responsibilities) < 10) {
            $this->responsibilities[] = '';
        }
    }

    public function removeResponsibility(int $index): void
    {
        if (count($this->responsibilities) <= 3 || ! array_key_exists($index, $this->responsibilities)) {
            return;
        }

        unset($this->responsibilities[$index]);
        $this->responsibilities = array_values($this->responsibilities);
    }

    public function addRequiredSkill(): void
    {
        $this->addSkillTo($this->requiredCompetencies, $this->requiredSkillInput, 'requiredSkillInput');
    }

    public function addPreferredSkill(): void
    {
        $this->addSkillTo($this->preferredCompetencies, $this->preferredSkillInput, 'preferredSkillInput');
    }

    private function addSkillTo(array &$items, string &$input, string $field): void
    {
        $name = trim(preg_replace('/\s+/', ' ', $input));
        if ($name === '') {
            return;
        }
        if (mb_strlen($name) > 80) {
            $this->addError($field, 'Nama keahlian maksimal 80 karakter.');
            return;
        }

        if (! collect($items)->contains(fn ($item) => mb_strtolower($item) === mb_strtolower($name))) {
            $items[] = $name;
        }
        $input = '';
        $this->resetValidation($field);
    }

    public function removeRequiredSkill(int $index): void
    {
        if (isset($this->requiredCompetencies[$index])) {
            unset($this->requiredCompetencies[$index]);
            $this->requiredCompetencies = array_values($this->requiredCompetencies);
        }
    }

    public function removePreferredSkill(int $index): void
    {
        if (isset($this->preferredCompetencies[$index])) {
            unset($this->preferredCompetencies[$index]);
            $this->preferredCompetencies = array_values($this->preferredCompetencies);
        }
    }

    public function updatedEmploymentType(string $value): void
    {
        if (! array_key_exists($value, self::EMPLOYMENT_TYPES)) {
            $this->employmentType = 'PERMANENT';
        }

        if ($this->employmentType !== 'CONTRACT') {
            $this->contractDuration = '';
            $this->resetValidation('contractDuration');
        }
    }

    public function publish()
    {
        $this->resolveCompany();

        if (! $this->companyVerified) {
            $this->addError('company', 'Perusahaan harus terverifikasi oleh Admin POLAR sebelum dapat memublikasikan lowongan.');
            return null;
        }

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'employmentType' => ['required', 'in:PERMANENT,CONTRACT'],
            'contractDuration' => $this->employmentType === 'CONTRACT'
                ? ['required', 'string', 'max:100', 'regex:/^\d+\s*(bulan|tahun)$/i']
                : ['nullable', 'string', 'max:100'],
            'categoryId' => ['required', 'integer', 'exists:job_categories,id_job_category'],
            'applicationDeadline' => ['nullable', 'date', 'after_or_equal:today'],
            'workModel' => ['required', 'in:HYBRID,ONSITE,REMOTE'],
            'placementAddress' => ['required', 'string', 'max:255'],
            'salaryMin' => ['required', 'numeric', 'min:0'],
            'salaryMax' => ['required', 'numeric', 'gte:salaryMin'],
            'benefits' => ['array'],
            'benefits.*' => ['string', 'in:'.implode(',', self::BENEFIT_OPTIONS)],
            'description' => ['required', 'string', 'min:30'],
            'responsibilities' => ['required', 'array', 'min:3', 'max:10'],
            'responsibilities.*' => ['required', 'string', 'min:8', 'max:500'],
            'recommendedMajors' => ['required', 'array', 'min:1'],
            'recommendedMajors.*' => ['string', 'in:'.implode(',', self::MAJORS)],
            'minimumSemester' => ['required', 'integer', 'min:1', 'max:14'],
            'minimumGpa' => ['required', 'numeric', 'min:0', 'max:4'],
            'requiredCompetencies' => ['required', 'array', 'min:1'],
            'requiredCompetencies.*' => ['required', 'string', 'max:80'],
            'preferredCompetencies' => ['array'],
            'preferredCompetencies.*' => ['string', 'max:80'],
        ], [
            'title.required' => 'Judul posisi lowongan wajib diisi.',
            'employmentType.required' => 'Pilih jenis hubungan kerja.',
            'contractDuration.required' => 'Durasi kontrak wajib diisi untuk karyawan kontrak.',
            'contractDuration.regex' => 'Gunakan format durasi seperti 6 bulan, 12 bulan, atau 2 tahun.',
            'categoryId.required' => 'Pilih kategori bidang lowongan.',
            'placementAddress.required' => 'Alamat penempatan wajib diisi.',
            'salaryMin.required' => 'Isi gaji minimum per bulan.',
            'salaryMax.required' => 'Isi gaji maksimum per bulan.',
            'salaryMax.gte' => 'Gaji maksimum harus sama dengan atau lebih besar dari minimum.',
            'description.min' => 'Deskripsi pekerjaan minimal 30 karakter.',
            'responsibilities.min' => 'Isi minimal tiga poin tanggung jawab.',
            'responsibilities.*.required' => 'Setiap poin tanggung jawab wajib diisi.',
            'recommendedMajors.min' => 'Pilih minimal satu program studi sasaran.',
            'requiredCompetencies.min' => 'Tambahkan minimal satu keahlian wajib.',
        ]);

        abort_unless(Schema::hasTable('jobs') && Schema::hasTable('job_details') && Schema::hasTable('job_skills') && Schema::hasTable('skills'), 503, 'Tabel lowongan dan detail lowongan belum lengkap.');
        abort_unless(Schema::hasColumn('job_details', 'employment_type')
            && Schema::hasColumn('job_details', 'contract_duration')
            && Schema::hasColumn('job_details', 'work_model')
            && Schema::hasColumn('job_details', 'minimum_semester')
            && Schema::hasColumn('job_details', 'minimum_gpa')
            && Schema::hasColumn('job_details', 'baak_review_status'), 503, 'Jalankan migration detail lowongan terlebih dahulu.');

        $jobId = DB::transaction(function () use ($validated): int {
            $requirements = [
                'Hubungan kerja: '.($validated['employmentType'] === 'CONTRACT' ? 'Karyawan Kontrak' : 'Karyawan Tetap'),
                $validated['employmentType'] === 'CONTRACT' ? 'Durasi kontrak: '.$validated['contractDuration'] : 'Hubungan kerja tetap',
                'Jurusan: '.implode(', ', $validated['recommendedMajors']),
                'Minimal semester: '.$validated['minimumSemester'],
                'Minimal IPK: '.$validated['minimumGpa'],
                'Keahlian wajib: '.implode(', ', $validated['requiredCompetencies']),
            ];

            $jobPayload = [
                'id_company' => $this->companyId,
                'id_job_category' => $validated['categoryId'],
                'title' => trim($validated['title']),
                'description' => trim($validated['description']),
                'requirements' => implode("\n", $requirements),
                'location' => mb_substr(trim($validated['placementAddress']), 0, 150),
                'job_type' => $validated['employmentType'] === 'CONTRACT' ? 'KARYAWAN_KONTRAK' : 'KARYAWAN_TETAP',
                'salary_min' => $validated['salaryMin'],
                'salary_max' => $validated['salaryMax'],
                'deadline' => ($validated['applicationDeadline'] ?? '') !== '' ? $validated['applicationDeadline'] : null,
                'status' => 'PENDING_VERIFICATION',
            ];
            if (Schema::hasColumn('jobs', 'updated_at')) $jobPayload['updated_at'] = now();

            if ($this->editingJobId !== null) {
                $existing = DB::table('jobs')->where('id_job', $this->editingJobId)
                    ->where('id_company', $this->companyId)->lockForUpdate()->first();
                abort_unless($existing, 404, 'Lowongan tidak ditemukan.');
                // A company may edit its own vacancy from any manageable state.
                // Every edit is resubmitted to admin verification before it is
                // visible to students again. Existing applications are retained.
                DB::table('jobs')->where('id_job', $this->editingJobId)->update($jobPayload);
                $jobId = $this->editingJobId;
                $isResubmission = true;
            } else {
                $jobPayload['created_at'] = now();
                $jobId = (int) DB::table('jobs')->insertGetId($jobPayload);
                $isResubmission = false;
            }

            $detailPayload = [
                'id_job' => $jobId,
                'employment_type' => $validated['employmentType'],
                'contract_duration' => $validated['employmentType'] === 'CONTRACT' ? trim($validated['contractDuration']) : null,
                'internship_duration' => null,
                'internship_period' => null,
                'quota_students' => null,
                'placement_address' => trim($validated['placementAddress']),
                'conversion_sks' => null,
                'benefits' => json_encode(array_values($validated['benefits'] ?? []), JSON_UNESCAPED_UNICODE),
                'responsibilities' => json_encode(array_values($validated['responsibilities']), JSON_UNESCAPED_UNICODE),
                'recommended_majors' => json_encode(array_values($validated['recommendedMajors']), JSON_UNESCAPED_UNICODE),
                'required_competencies' => json_encode(array_values($validated['requiredCompetencies']), JSON_UNESCAPED_UNICODE),
                'preferred_competencies' => json_encode(array_values($validated['preferredCompetencies'] ?? []), JSON_UNESCAPED_UNICODE),
                'work_model' => $validated['workModel'],
                'minimum_semester' => $validated['minimumSemester'],
                'minimum_gpa' => $validated['minimumGpa'],
                'baak_review_status' => 'PENDING',
                'baak_review_submitted_at' => now(),
                'baak_reviewed_at' => null,
                'updated_at' => now(),
            ];

            if ($isResubmission && Schema::hasColumn('job_details', 'baak_review_note')) {
                if ($this->isCorrectionMode) {
                    // Keep the admin's correction note visible during resubmission.
                    unset($detailPayload['baak_review_note']);
                } else {
                    // Do not carry an unrelated, old review note into a fresh edit.
                    $detailPayload['baak_review_note'] = null;
                }
            }

            $detailColumns = Schema::getColumnListing('job_details');
            $detailPayload = array_intersect_key($detailPayload, array_flip($detailColumns));
            if ($isResubmission && DB::table('job_details')->where('id_job', $jobId)->exists()) {
                DB::table('job_details')->where('id_job', $jobId)->update($detailPayload);
            } else {
                if (in_array('created_at', $detailColumns, true)) $detailPayload['created_at'] = now();
                DB::table('job_details')->insert($detailPayload);
            }

            $this->saveJobSkills($jobId, $validated['requiredCompetencies']);
            $this->notifyAdminsOfJobSubmission($jobId, trim($validated['title']), $isResubmission);

            return $jobId;
        }, 3);

        if ($this->editingJobId !== null) {
            $message = $this->isCorrectionMode
                ? 'Perbaikan lowongan berhasil dikirim ulang. Lowongan kembali menunggu verifikasi Admin POLAR.'
                : 'Perubahan lowongan berhasil disimpan. Lowongan masuk antrean verifikasi Admin POLAR sebelum ditayangkan kembali.';
            session()->flash('company-notice', $message);
            return $this->redirect(route('company.jobs.management', ['filter' => 'pending']), navigate: true);
        }

        return $this->redirect(route('company.jobs.success', ['job' => $jobId]), navigate: true);
    }

    public function render()
    {
        if (! $this->companyId || $this->companyData === []) {
            $this->resolveCompany();
        }

        $categories = Schema::hasTable('job_categories')
            ? DB::table('job_categories')->orderBy('name')->get(['id_job_category', 'name'])
            : collect();
        $skills = Schema::hasTable('skills')
            ? DB::table('skills')->orderBy('name')->pluck('name')->all()
            : [];

        return view('livewire.company.create-job', [
            'company' => $this->companyData,
            'categories' => $categories,
            'skillSuggestions' => $skills,
            'employmentTypes' => self::EMPLOYMENT_TYPES,
            'workModels' => self::WORK_MODELS,
            'majorOptions' => self::MAJORS,
            'benefitOptions' => self::BENEFIT_OPTIONS,
            'isCorrectionMode' => $this->isCorrectionMode,
            'isEditMode' => $this->isEditMode,
            'adminCorrectionNote' => $this->adminCorrectionNote,
        ])->layout('layouts.company', [
            'activeMenu' => 'jobs',
            'pageTitle' => $this->isCorrectionMode ? 'Perbaiki Lowongan' : ($this->isEditMode ? 'Edit Lowongan' : 'Tambah Lowongan Baru'),
            'companyData' => $this->companyData,
        ]);
    }
}
