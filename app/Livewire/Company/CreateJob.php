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

    public function mount(): void
    {
        $this->resolveCompany();
        $this->placementAddress = (string) ($this->companyData['address'] ?? '');

        if (Schema::hasTable('job_categories')) {
            $this->categoryId = DB::table('job_categories')->where('name', 'TI & RPL')->value('id_job_category')
                ?? DB::table('job_categories')->orderBy('name')->value('id_job_category');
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

            $jobId = (int) DB::table('jobs')->insertGetId([
                'id_company' => $this->companyId,
                'id_job_category' => $validated['categoryId'],
                'title' => trim($validated['title']),
                'description' => trim($validated['description']),
                'requirements' => implode("\n", $requirements),
                'location' => mb_substr(trim($validated['placementAddress']), 0, 150),
                'job_type' => $validated['employmentType'] === 'CONTRACT' ? 'KARYAWAN_KONTRAK' : 'KARYAWAN_TETAP',
                'salary_min' => $validated['salaryMin'],
                'salary_max' => $validated['salaryMax'],
                'deadline' => null,
                'status' => 'PUBLISHED',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('job_details')->insert([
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
                'baak_review_note' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($validated['requiredCompetencies'] as $skillName) {
                $skillId = DB::table('skills')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($skillName))])
                    ->value('id_skill');

                if (! $skillId) {
                    $skillId = DB::table('skills')->insertGetId([
                        'name' => trim($skillName),
                    ]);
                }

                DB::table('job_skills')->insertOrIgnore([
                    'id_job' => $jobId,
                    'id_skill' => $skillId,
                ]);
            }

            return $jobId;
        });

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
        ])->layout('layouts.company', [
            'activeMenu' => '',
            'pageTitle' => 'Tambah Lowongan Baru',
            'companyData' => $this->companyData,
        ]);
    }
}
