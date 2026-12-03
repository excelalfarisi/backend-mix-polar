<?php

namespace App\Livewire\Company;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class TalentOffer extends Component
{
    public string $studentId;
    public string $search = '';
    public string $selectedJob = '';

    // Field names deliberately mirror CreateJob so both forms stay consistent.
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
    public string $divisionName = '';
    public string $terms = 'Penawaran ini berlaku setelah disetujui oleh kandidat melalui akun POLAR. Hubungan kerja, hak dan kewajiban para pihak, serta ketentuan lebih lanjut dituangkan dalam perjanjian kerja tertulis yang ditandatangani kedua pihak sesuai peraturan yang berlaku.';
    public bool $confirmOffer = false;
    public string $notice = '';
    public string $noticeType = 'success';
    public ?string $submittedCode = null;

    // A separate project contract flow: freelance proposals are not employment offers.
    public string $offerMode = 'EMPLOYMENT';
    public string $projectTitle = '';
    public string $projectType = 'WEBSITE';
    public string $projectReference = '';
    public string $projectSummary = '';
    public string $projectScope = '';
    public string $projectExclusions = 'Pekerjaan di luar ruang lingkup dan deliverables di atas, biaya layanan pihak ketiga, domain/hosting, serta fitur baru setelah scope disetujui tidak termasuk kecuali disepakati tertulis sebagai change request.';
    public array $projectDeliverables = [
        'Website responsif yang berjalan pada desktop, tablet, dan ponsel',
        'Panel admin untuk mengelola konten yang disepakati',
        'Source code, panduan instalasi, dan dokumen serah terima',
    ];
    public string $projectTechStack = 'Laravel, Vue.js, MySQL, Tailwind CSS';
    public string $projectWorkModel = 'REMOTE';
    public string $projectLocation = '';
    public string $projectStartDate = '';
    public string $projectEndDate = '';
    public string $projectDuration = '6 minggu';
    public string $projectBudget = '';
    public int $projectPaymentDueDays = 7;
    public array $projectMilestones = [
        ['title' => 'Uang muka & discovery', 'description' => 'Kick-off, pengumpulan kebutuhan, pemetaan alur, dan konfirmasi ruang lingkup.', 'percent' => '30', 'due_date' => ''],
        ['title' => 'Desain & versi staging', 'description' => 'Penyelesaian desain dan implementasi fitur utama pada lingkungan staging untuk ditinjau klien.', 'percent' => '40', 'due_date' => ''],
        ['title' => 'UAT & serah terima', 'description' => 'Perbaikan hasil UAT, deployment, dokumentasi, dan penyerahan source code setelah kewajiban pembayaran dipenuhi.', 'percent' => '30', 'due_date' => ''],
    ];
    public int $projectRevisionRounds = 2;
    public int $projectAcceptanceDays = 5;
    public int $projectWarrantyDays = 30;
    public int $projectSupportDays = 30;
    public string $projectClientInputs = 'Klien menyediakan materi teks, foto/video yang memiliki hak penggunaan, logo/brand guideline, akses domain dan hosting, akun layanan pihak ketiga, serta PIC yang berwenang memberi keputusan dan feedback.';
    public string $projectAcceptanceCriteria = 'Setiap deliverable diperiksa berdasarkan ruang lingkup, daftar fitur, dukungan browser/perangkat, dan kriteria yang disepakati. Klien menyampaikan daftar temuan yang dapat direproduksi secara tertulis dalam masa pemeriksaan. Penerimaan milestone dikonfirmasi secara tertulis oleh kedua pihak.';
    public string $projectChangeTerms = 'Permintaan fitur, perubahan alur, integrasi, atau revisi di luar ruang lingkup dianggap change request. Pekerjaan tambahan dimulai setelah para pihak menyetujui dampak biaya dan jadwal secara tertulis. Perubahan tidak dianggap termasuk dalam revisi desain minor.';
    public string $projectIpTerms = 'Hak ekonomi atas deliverables khusus yang dibuat untuk proyek dialihkan kepada klien setelah seluruh pembayaran proyek dilunasi. Developer tetap memiliki hak atas tools, template, komponen generik, know-how, dan material yang telah dimiliki sebelumnya; komponen pihak ketiga mengikuti lisensinya masing-masing. Source code diserahkan sesuai daftar deliverables setelah kewajiban pembayaran dipenuhi.';
    public string $projectConfidentialityTerms = 'Kedua pihak wajib menjaga informasi bisnis, kredensial, data pengguna, dokumen internal, dan informasi non-publik yang diperoleh selama proyek. Informasi hanya boleh digunakan untuk pelaksanaan proyek dan tidak dibagikan kepada pihak lain tanpa persetujuan, kecuali diwajibkan hukum. Kewajiban kerahasiaan berlaku selama proyek dan 2 tahun setelah berakhir.';
    public string $projectSecurityTerms = 'Developer menggunakan akses minimum yang diperlukan, tidak menanam backdoor, menjaga kerahasiaan kredensial, dan menghapus salinan data rahasia setelah serah terima kecuali diwajibkan untuk dukungan. Klien bertanggung jawab atas legalitas data, konten, persetujuan pengguna, serta akun infrastruktur yang disediakan.';
    public string $projectTerminationTerms = 'Salah satu pihak dapat mengakhiri kerja sama dengan pemberitahuan tertulis 7 hari kalender dan kesempatan memperbaiki pelanggaran material. Pada pengakhiran, klien membayar milestone yang telah diterima serta pekerjaan berjalan yang dapat dibuktikan secara proporsional; deliverables yang telah dibayar diserahkan. Akses dan pekerjaan yang belum dibayar ditangani melalui berita acara penyelesaian.';
    public string $projectDisputeTerms = 'Perselisihan terlebih dahulu diselesaikan melalui musyawarah dengan itikad baik selama 30 hari kalender. Jika tidak tercapai, para pihak dapat menempuh mediasi atau mekanisme hukum yang berwenang sesuai hukum Republik Indonesia.';
    public string $projectTaxTerms = 'Nilai proyek dinyatakan dalam Rupiah. Para pihak mencantumkan dan melaksanakan kewajiban pajak masing-masing sesuai ketentuan perpajakan yang berlaku. Biaya domain, hosting, lisensi, payment gateway, dan layanan pihak ketiga dibebankan kepada pihak yang disebutkan dalam ruang lingkup atau kesepakatan tertulis.';
    public string $projectCommunication = 'Koordinasi melalui email resmi dan WhatsApp grup proyek; rapat daring mingguan atau sesuai kebutuhan. Keputusan yang berdampak pada scope, biaya, jadwal, dan penerimaan milestone harus dikonfirmasi secara tertulis.';
    public bool $projectPortfolioPermission = false;
    public bool $confirmFreelanceOffer = false;
    public ?string $submittedFreelanceCode = null;

    private ?int $companyId = null;
    private ?int $companyUserId = null;
    private array $companyData = [];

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

    public function mount(string $student): void
    {
        $this->studentId = $student;
        $this->resolveCompany();
        abort_unless(
            DB::table('students as s')
                ->join('users as u', 'u.id_user', '=', 's.id_user')
                ->where('s.id_student', $this->studentId)
                ->where('u.role', 'STUDENT')
                ->exists(),
            404
        );
        $this->placementAddress = (string) ($this->companyData['address'] ?? '');
        if (Schema::hasTable('job_categories')) {
            $this->categoryId = DB::table('job_categories')->where('name', 'TI & RPL')->value('id_job_category')
                ?? DB::table('job_categories')->orderBy('name')->value('id_job_category');
        }
        $this->loadAvailableJobs();
    }

    private function resolveCompany(): void
    {
        abort_unless(Schema::hasTable('companies') && Schema::hasTable('users'), 503, 'Data perusahaan belum tersedia.');
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403, 'Halaman ini hanya untuk akun perusahaan.');
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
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
            ->first(['c.id_company', 'c.company_name', 'c.address', 'c.logo', 'c.phone', 'c.website', 'u.full_name as pic_name', 'u.email as pic_email']);
        abort_unless($company, 403, 'Profil perusahaan untuk akun ini belum terdaftar.');

        $profile = Schema::hasTable('company_profile_details')
            ? DB::table('company_profile_details')->where('id_company', $company->id_company)->first()
            : null;

        $this->companyId = (int) $company->id_company;
        $this->companyUserId = (int) $userId;
        $this->companyData = [
            'id' => $this->companyId,
            'user_id' => $this->companyUserId,
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? ''),
            'logo' => $company->logo,
            'phone' => (string) ($company->phone ?? ''),
            'website' => (string) ($company->website ?? ''),
            'pic_name' => (string) ($company->pic_name ?: 'PIC Perusahaan'),
            'pic_email' => (string) ($company->pic_email ?? ''),
            'industry' => (string) ($profile->industry_sector ?? ''),
        ];
    }

    private function ensureCompany(): void
    {
        if (! $this->companyId || $this->companyData === []) {
            $this->resolveCompany();
        }
    }

    private function availableJobs()
    {
        $this->ensureCompany();
        $query = DB::table('jobs as j')
            ->where('j.id_company', $this->companyId)
            ->where('j.status', 'PUBLISHED')
            ->leftJoin('job_categories as jc', 'jc.id_job_category', '=', 'j.id_job_category')
            ->select([
                'j.id_job', 'j.id_job_category', 'j.title', 'j.job_type', 'j.salary_min', 'j.salary_max',
                'j.location', 'j.description', 'j.deadline', 'jc.name as category_name',
            ]);

        $detailColumns = [
            'employment_type', 'contract_duration', 'work_model', 'placement_address', 'benefits',
            'responsibilities', 'recommended_majors', 'minimum_semester', 'minimum_gpa',
            'required_competencies', 'preferred_competencies',
        ];
        if (Schema::hasTable('job_details')) {
            $query->leftJoin('job_details as jd', 'jd.id_job', '=', 'j.id_job');
            foreach ($detailColumns as $column) {
                $query->addSelect(Schema::hasColumn('job_details', $column)
                    ? 'jd.'.$column
                    : DB::raw('NULL as '.$column));
            }
        } else {
            foreach ($detailColumns as $column) {
                $query->addSelect(DB::raw('NULL as '.$column));
            }
        }

        return $query->orderByDesc('j.created_at')->get();
    }

    private function normalizedEmployment(object $job): string
    {
        $type = strtoupper((string) ($job->employment_type ?? ''));
        if (in_array($type, ['CONTRACT', 'PERMANENT'], true)) {
            return $type;
        }
        return str_contains(strtoupper((string) $job->job_type), 'KONTRAK') ? 'CONTRACT' : 'PERMANENT';
    }

    private function decodeList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map(fn ($item) => trim((string) $item), $value)));
        }
        $value = trim((string) $value);
        if ($value === '') {
            return [];
        }
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(fn ($item) => is_scalar($item) ? trim((string) $item) : '', $decoded)));
        }
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $value))));
    }

    private function loadAvailableJobs(): void
    {
        $jobs = $this->availableJobs();
        if ($jobs->isEmpty()) {
            return;
        }
        if ($this->selectedJob === '' || ! $jobs->contains(fn ($job) => (int) $job->id_job === (int) $this->selectedJob)) {
            $this->selectedJob = (string) $jobs->first()->id_job;
        }
        $this->applySelectedJobDefaults($jobs->firstWhere('id_job', (int) $this->selectedJob));
    }

    public function updatedSelectedJob(): void
    {
        $job = $this->availableJobs()->firstWhere('id_job', (int) $this->selectedJob);
        abort_unless($job, 422, 'Pilih lowongan aktif milik perusahaan ini.');
        $this->applySelectedJobDefaults($job);
        $this->resetValidation();
        $this->submittedCode = null;
        $this->notice = '';
    }

    private function applySelectedJobDefaults(?object $job): void
    {
        if (! $job) {
            return;
        }

        $this->title = (string) $job->title;
        $this->employmentType = $this->normalizedEmployment($job);
        $this->contractDuration = $this->employmentType === 'CONTRACT' ? (string) ($job->contract_duration ?? '') : '';
        $this->categoryId = $job->id_job_category ? (int) $job->id_job_category : $this->categoryId;
        $this->workModel = (string) ($job->work_model ?: 'HYBRID');
        $this->placementAddress = (string) ($job->placement_address ?: $job->location ?: ($this->companyData['address'] ?? ''));
        $this->salaryMin = (string) ($job->salary_min ?? '');
        $this->salaryMax = (string) ($job->salary_max ?? '');
        $this->benefits = $this->decodeList($job->benefits ?? null);
        $this->description = (string) ($job->description ?? '');
        $this->responsibilities = $this->decodeList($job->responsibilities ?? null);
        while (count($this->responsibilities) < 3) {
            $this->responsibilities[] = '';
        }
        $this->recommendedMajors = $this->decodeList($job->recommended_majors ?? null) ?: array_slice(self::MAJORS, 0, 3);
        $this->minimumSemester = (int) ($job->minimum_semester ?: 5);
        $this->minimumGpa = (string) ($job->minimum_gpa ?: '3.00');
        $this->requiredCompetencies = $this->decodeList($job->required_competencies ?? null);
        $this->preferredCompetencies = $this->decodeList($job->preferred_competencies ?? null);

        if ($this->requiredCompetencies === [] && Schema::hasTable('job_skills') && Schema::hasTable('skills')) {
            $this->requiredCompetencies = DB::table('job_skills as js')
                ->join('skills as sk', 'sk.id_skill', '=', 'js.id_skill')
                ->where('js.id_job', $job->id_job)
                ->orderBy('sk.name')
                ->pluck('sk.name')->all();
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

    private function currentStudent(): object
    {
        $student = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $this->studentId)
            ->where('u.role', 'STUDENT')
            ->first([
                's.id_student', 's.id_user', 's.name', 's.student_number', 's.profile_photo', 's.cv_url', 's.phone', 's.bio',
                'u.full_name', 'u.email',
            ]);
        abort_unless($student, 404);
        return $student;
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

    public function setOfferMode(string $mode): void
    {
        abort_unless(in_array($mode, ['EMPLOYMENT', 'FREELANCE'], true), 422);
        $this->offerMode = $mode;
        $this->notice = '';
        $this->noticeType = 'success';
        $this->submittedCode = null;
        $this->submittedFreelanceCode = null;
        $this->resetValidation();
    }

    public function addProjectDeliverable(): void
    {
        if (count($this->projectDeliverables) < 15) {
            $this->projectDeliverables[] = '';
        }
    }

    public function removeProjectDeliverable(int $index): void
    {
        if (count($this->projectDeliverables) > 2 && array_key_exists($index, $this->projectDeliverables)) {
            unset($this->projectDeliverables[$index]);
            $this->projectDeliverables = array_values($this->projectDeliverables);
        }
    }

    public function addProjectMilestone(): void
    {
        if (count($this->projectMilestones) < 8) {
            $this->projectMilestones[] = ['title' => '', 'description' => '', 'percent' => '', 'due_date' => ''];
        }
    }

    public function removeProjectMilestone(int $index): void
    {
        if (count($this->projectMilestones) > 2 && array_key_exists($index, $this->projectMilestones)) {
            unset($this->projectMilestones[$index]);
            $this->projectMilestones = array_values($this->projectMilestones);
        }
    }

    public function fillPahawangExample(): void
    {
        abort_unless($this->offerMode === 'FREELANCE', 403);
        $start = now()->addDays(7);
        $middle = $start->copy()->addDays(25);
        $end = $start->copy()->addWeeks(6);

        $this->projectTitle = 'Pembuatan Website Wisata Pulau Pahawang';
        $this->projectType = 'WEBSITE';
        $this->projectReference = 'PHW-WEB-2026';
        $this->projectSummary = 'Klien membutuhkan website resmi destinasi wisata Pulau Pahawang sebagai pusat informasi bagi calon wisatawan. Website harus menampilkan daya tarik pulau, pilihan paket wisata, galeri, informasi akses dan kontak, serta formulir pertanyaan/pemesanan yang dapat dikelola oleh admin klien. Sasaran utamanya adalah meningkatkan kepercayaan calon wisatawan dan memudahkan pengelola memperbarui informasi.';
        $this->projectScope = "1. Discovery dan konfirmasi kebutuhan, sitemap, user flow, dan struktur konten.
2. UI/UX responsif untuk halaman Beranda, Destinasi, Paket Wisata, Galeri, Artikel, Tentang, dan Kontak.
3. Frontend website mobile-first sesuai desain yang disetujui klien.
4. Backend dan CMS untuk mengelola destinasi, paket, galeri, artikel, dan informasi kontak.
5. Formulir inquiry/pemesanan yang mengirim ringkasan permintaan ke email atau WhatsApp pengelola.
6. Pengujian fungsi, responsivitas, validasi form, keamanan dasar, dan optimasi performa.
7. Deployment ke hosting milik klien serta serah terima source code dan dokumentasi.";
        $this->projectExclusions = 'Tidak termasuk biaya domain, hosting, email bisnis, lisensi plugin berbayar, payment gateway, pemotretan/video, copywriting profesional, iklan digital, SEO berkelanjutan, aplikasi mobile native, dan fitur baru di luar daftar scope. Pekerjaan tersebut dapat ditambahkan melalui change request tertulis.';
        $this->projectDeliverables = [
            'Website wisata responsif dengan halaman Beranda, Destinasi, Paket, Galeri, Artikel, Tentang, dan Kontak',
            'Panel CMS untuk mengelola konten destinasi, paket wisata, galeri, dan artikel',
            'Formulir inquiry/pemesanan yang terhubung ke kanal kontak pengelola',
            'Source code, struktur database, panduan instalasi, dan panduan penggunaan admin',
            'Deployment production dan sesi serah terima singkat kepada admin klien',
        ];
        $this->projectTechStack = 'Laravel, Vue.js, MySQL, Tailwind CSS, REST API';
        $this->projectWorkModel = 'HYBRID';
        $this->projectLocation = 'Bandar Lampung dan Pulau Pahawang, Lampung; koordinasi rutin dapat dilakukan secara daring.';
        $this->projectStartDate = $start->toDateString();
        $this->projectEndDate = $end->toDateString();
        $this->projectDuration = '6 minggu kalender';
        $this->projectBudget = '15000000';
        $this->projectPaymentDueDays = 7;
        $this->projectMilestones = [
            ['title' => 'Kick-off, discovery & persetujuan desain', 'description' => 'Kebutuhan dan sitemap disetujui, user flow serta desain UI/UX halaman utama dan komponen kunci diterima tertulis oleh klien.', 'percent' => '30', 'due_date' => $start->copy()->addWeeks(2)->toDateString()],
            ['title' => 'Implementasi fitur & staging review', 'description' => 'Frontend, backend CMS, halaman konten, dan formulir inquiry tersedia pada staging; klien dapat menguji alur utama sesuai acceptance criteria.', 'percent' => '40', 'due_date' => $middle->toDateString()],
            ['title' => 'UAT, deployment & serah terima', 'description' => 'Temuan UAT dalam ruang lingkup telah diperbaiki, website dipasang pada hosting klien, source code dan dokumentasi diserahkan setelah pembayaran diselesaikan.', 'percent' => '30', 'due_date' => $end->toDateString()],
        ];
        $this->projectRevisionRounds = 2;
        $this->projectAcceptanceDays = 5;
        $this->projectWarrantyDays = 30;
        $this->projectSupportDays = 30;
        $this->projectClientInputs = 'Klien menyediakan logo dan panduan merek, teks resmi destinasi/paket, foto/video yang memiliki hak penggunaan, daftar harga dan jadwal, kontak pengelola, akses domain/hosting, serta satu PIC yang dapat memberi keputusan dan feedback maksimal 3 hari kerja setelah materi dikirim untuk ditinjau.';
        $this->projectAcceptanceCriteria = 'Halaman wajib tampil responsif pada viewport ponsel, tablet, dan desktop; navigasi dan tautan bekerja; admin dapat membuat/mengubah/menghapus konten sesuai hak akses; formulir inquiry tervalidasi dan mengirim data ke kanal yang disepakati; tidak ada bug kritis yang menghalangi alur utama; serta deployment dan dokumentasi dapat digunakan oleh admin klien.';
        $this->projectChangeTerms = 'Termasuk 2 putaran revisi terhimpun untuk setiap fase desain dan 2 putaran penyesuaian minor selama UAT, sepanjang tidak mengubah scope. Perubahan fitur, penambahan halaman/modul, integrasi layanan baru, atau perubahan desain setelah persetujuan dianggap change request dan harus disetujui tertulis beserta biaya serta dampak jadwal sebelum dikerjakan.';
        $this->projectIpTerms = 'Setelah seluruh invoice proyek dilunasi, hak ekonomi atas desain dan kode khusus yang dibuat untuk proyek dialihkan kepada klien dan source code diserahkan. Developer tetap memiliki tools, template, komponen generik, know-how, dan material yang telah dimiliki sebelumnya. Library/framework/font/plugin pihak ketiga tetap tunduk pada lisensi masing-masing.';
        $this->projectConfidentialityTerms = 'Kedua pihak menjaga kerahasiaan data bisnis, kredensial hosting, data pemesan, dokumen internal, dan informasi non-publik. Developer hanya menggunakan data untuk melaksanakan proyek, menerapkan akses minimum, dan tidak mempublikasikan data pengguna. Kewajiban kerahasiaan berlaku selama proyek dan 2 tahun setelah berakhir.';
        $this->projectSecurityTerms = 'Akses admin, domain, dan hosting diberikan melalui kanal aman dan dicabut/diganti setelah serah terima. Developer tidak menanam backdoor, tidak menggunakan data pengunjung untuk tujuan lain, dan menerapkan validasi input serta proteksi dasar aplikasi. Klien bertanggung jawab atas dasar hukum dan izin penggunaan konten/foto/data yang disediakan.';
        $this->projectTerminationTerms = 'Salah satu pihak dapat mengakhiri kerja sama dengan pemberitahuan tertulis 7 hari kalender dan kesempatan memperbaiki pelanggaran material. Klien membayar milestone yang telah diterima serta pekerjaan berjalan yang dapat dibuktikan secara proporsional. Deliverable yang telah dibayar diserahkan; akses dan pekerjaan yang belum dibayar diselesaikan melalui berita acara kedua pihak.';
        $this->projectDisputeTerms = 'Perselisihan diselesaikan terlebih dahulu melalui musyawarah dengan itikad baik selama 30 hari kalender. Jika tidak tercapai, para pihak dapat menempuh mediasi atau mekanisme hukum yang berwenang sesuai hukum Republik Indonesia.';
        $this->projectTaxTerms = 'Nilai proyek sebesar Rp15.000.000 dinyatakan dalam Rupiah untuk ruang lingkup yang tercantum. Kewajiban pajak dilaksanakan masing-masing pihak sesuai aturan yang berlaku. Domain, hosting, lisensi berbayar, dan layanan pihak ketiga tidak termasuk kecuali dicantumkan sebagai deliverable atau disepakati tertulis.';
        $this->projectCommunication = 'Koordinasi melalui email resmi dan grup WhatsApp proyek. Rapat daring mingguan; perubahan scope, persetujuan desain, penerimaan milestone, dan keputusan biaya/jadwal wajib dikonfirmasi tertulis oleh PIC klien.';
        $this->projectPortfolioPermission = false;
        $this->confirmFreelanceOffer = false;
        $this->submittedCode = null;
        $this->submittedFreelanceCode = null;
        $this->resetValidation();
        $this->notice = 'Contoh proyek Wisata Pulau Pahawang dimuat. Periksa dan sesuaikan semua angka, jadwal, serta ketentuan sebelum mengirim.';
    }

    public function submitFreelanceOffer(): void
    {
        abort_unless($this->offerMode === 'FREELANCE', 403);
        $this->ensureCompany();
        abort_unless(Schema::hasTable('company_freelance_offers') && Schema::hasTable('company_freelance_offer_milestones'), 503, 'Jalankan php artisan migrate untuk mengaktifkan penawaran proyek freelance.');
        $student = $this->currentStudent();

        $this->notice = '';
        $this->noticeType = 'success';
        $this->submittedFreelanceCode = null;

        try {
            $validated = $this->validate([
            'projectTitle' => ['required', 'string', 'min:5', 'max:180'],
            'projectType' => ['required', Rule::in(['WEBSITE', 'WEB_APP', 'MOBILE_APP', 'UI_UX', 'API', 'INTEGRATION', 'OTHER'])],
            'projectReference' => ['nullable', 'string', 'max:80'],
            'projectSummary' => ['required', 'string', 'min:40', 'max:4000'],
            'projectScope' => ['required', 'string', 'min:60', 'max:12000'],
            'projectExclusions' => ['required', 'string', 'min:20', 'max:6000'],
            'projectDeliverables' => ['required', 'array', 'min:2', 'max:15'],
            'projectDeliverables.*' => ['required', 'string', 'min:5', 'max:500'],
            'projectTechStack' => ['nullable', 'string', 'max:1000'],
            'projectWorkModel' => ['required', Rule::in(['REMOTE', 'HYBRID', 'ONSITE'])],
            'projectLocation' => ['nullable', 'string', 'max:255', 'required_if:projectWorkModel,HYBRID,ONSITE'],
            'projectStartDate' => ['required', 'date', 'after_or_equal:today'],
            'projectEndDate' => ['required', 'date', 'after_or_equal:projectStartDate'],
            'projectDuration' => ['required', 'string', 'max:80'],
            'projectBudget' => ['required', 'numeric', 'min:100000', 'max:999999999999'],
            'projectPaymentDueDays' => ['required', 'integer', 'min:1', 'max:30'],
            'projectMilestones' => ['required', 'array', 'min:2', 'max:8'],
            'projectMilestones.*.title' => ['required', 'string', 'min:3', 'max:150'],
            'projectMilestones.*.description' => ['required', 'string', 'min:10', 'max:1500'],
            'projectMilestones.*.percent' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'projectMilestones.*.due_date' => ['nullable', 'date', 'after_or_equal:projectStartDate', 'before_or_equal:projectEndDate'],
            'projectRevisionRounds' => ['required', 'integer', 'min:0', 'max:10'],
            'projectAcceptanceDays' => ['required', 'integer', 'min:2', 'max:20'],
            'projectWarrantyDays' => ['required', 'integer', 'min:0', 'max:365'],
            'projectSupportDays' => ['required', 'integer', 'min:0', 'max:365'],
            'projectClientInputs' => ['required', 'string', 'min:20', 'max:6000'],
            'projectAcceptanceCriteria' => ['required', 'string', 'min:30', 'max:6000'],
            'projectChangeTerms' => ['required', 'string', 'min:30', 'max:6000'],
            'projectIpTerms' => ['required', 'string', 'min:30', 'max:6000'],
            'projectConfidentialityTerms' => ['required', 'string', 'min:30', 'max:6000'],
            'projectSecurityTerms' => ['required', 'string', 'min:30', 'max:6000'],
            'projectTerminationTerms' => ['required', 'string', 'min:30', 'max:6000'],
            'projectDisputeTerms' => ['required', 'string', 'min:30', 'max:6000'],
            'projectTaxTerms' => ['required', 'string', 'min:20', 'max:6000'],
            'projectCommunication' => ['required', 'string', 'min:10', 'max:2000'],
            'projectPortfolioPermission' => ['boolean'],
            'confirmFreelanceOffer' => ['accepted'],
        ], [
            'confirmFreelanceOffer.accepted' => 'Setujui pernyataan bahwa rincian kontrak sudah diperiksa.',
            'projectEndDate.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai proyek.',
            'projectDeliverables.min' => 'Cantumkan minimal dua deliverable yang akan diserahkan.',
            'projectMilestones.min' => 'Buat minimal dua milestone pembayaran.',
        ]);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());
            $this->noticeType = 'error';
            $this->notice = 'Penawaran belum dikirim. Lengkapi semua kolom wajib yang ditandai (*) dan perbaiki isian berwarna merah.';
            $this->dispatch('polar-offer-focus-invalid');
            return;
        }

        $milestoneTotal = collect($validated['projectMilestones'])->sum(fn ($milestone) => (float) $milestone['percent']);
        if (abs(round($milestoneTotal, 2) - 100.00) > 0.01) {
            $this->addError('projectMilestones', 'Total persentase pembayaran semua milestone harus tepat 100%. Saat ini: '.number_format($milestoneTotal, 2, ',', '.').'%.');
            $this->noticeType = 'error';
            $this->notice = 'Penawaran belum dikirim. Periksa kembali pembagian termin pembayaran; totalnya harus tepat 100%.';
            $this->dispatch('polar-offer-focus-invalid');
            return;
        }

        $duplicate = DB::table('company_freelance_offers')
            ->where('id_company', $this->companyId)
            ->where('id_student', $this->studentId)
            ->whereRaw('LOWER(project_title) = ?', [mb_strtolower(trim($validated['projectTitle']))])
            ->where('status', 'SENT')
            ->exists();
        if ($duplicate) {
            $this->addError('projectTitle', 'Penawaran proyek dengan judul sama masih menunggu jawaban kandidat.');
            $this->noticeType = 'error';
            $this->notice = 'Penawaran belum dikirim karena proyek dengan judul yang sama masih menunggu jawaban mahasiswa.';
            $this->dispatch('polar-offer-focus-invalid');
            return;
        }

        $code = 'POLAR-FRL-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        $techStack = array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', (string) ($validated['projectTechStack'] ?? '')))));
        $termsSnapshot = [
            'offer_code' => $code,
            'company' => $this->companyData['name'],
            'pic_name' => $this->companyData['pic_name'],
            'project_title' => trim($validated['projectTitle']),
            'project_type' => $validated['projectType'],
            'project_summary' => trim($validated['projectSummary']),
            'scope_of_work' => trim($validated['projectScope']),
            'exclusions' => trim($validated['projectExclusions']),
            'deliverables' => array_values($validated['projectDeliverables']),
            'technology_stack' => $techStack,
            'work_model' => $validated['projectWorkModel'],
            'work_location' => trim((string) ($validated['projectLocation'] ?? '')),
            'start_date' => $validated['projectStartDate'],
            'target_end_date' => $validated['projectEndDate'],
            'estimated_duration' => trim($validated['projectDuration']),
            'budget_amount' => $validated['projectBudget'],
            'payment_due_days' => $validated['projectPaymentDueDays'],
            'milestones' => array_values($validated['projectMilestones']),
            'revision_rounds' => $validated['projectRevisionRounds'],
            'acceptance_period_days' => $validated['projectAcceptanceDays'],
            'bugfix_warranty_days' => $validated['projectWarrantyDays'],
            'support_period_days' => $validated['projectSupportDays'],
            'client_inputs' => trim($validated['projectClientInputs']),
            'acceptance_criteria' => trim($validated['projectAcceptanceCriteria']),
            'change_request_terms' => trim($validated['projectChangeTerms']),
            'intellectual_property_terms' => trim($validated['projectIpTerms']),
            'confidentiality_terms' => trim($validated['projectConfidentialityTerms']),
            'security_terms' => trim($validated['projectSecurityTerms']),
            'termination_terms' => trim($validated['projectTerminationTerms']),
            'dispute_terms' => trim($validated['projectDisputeTerms']),
            'tax_terms' => trim($validated['projectTaxTerms']),
            'communication_terms' => trim($validated['projectCommunication']),
            'portfolio_permission' => (bool) $validated['projectPortfolioPermission'],
        ];

        try {
            DB::transaction(function () use ($validated, $student, $code, $techStack, $termsSnapshot): void {
            $offer = [
                'offer_code' => $code,
                'id_company' => $this->companyId,
                'id_student' => $this->studentId,
                'project_title' => trim($validated['projectTitle']),
                'project_type' => $validated['projectType'],
                'client_reference' => trim((string) ($validated['projectReference'] ?? '')) ?: null,
                'project_summary' => trim($validated['projectSummary']),
                'scope_of_work' => trim($validated['projectScope']),
                'scope_exclusions' => trim($validated['projectExclusions']),
                'deliverables' => json_encode(array_values($validated['projectDeliverables']), JSON_UNESCAPED_UNICODE),
                'technology_stack' => json_encode($techStack, JSON_UNESCAPED_UNICODE),
                'work_model' => $validated['projectWorkModel'],
                'work_location' => trim((string) ($validated['projectLocation'] ?? '')) ?: null,
                'start_date' => $validated['projectStartDate'],
                'target_end_date' => $validated['projectEndDate'],
                'estimated_duration' => trim($validated['projectDuration']),
                'budget_amount' => $validated['projectBudget'],
                'currency' => 'IDR',
                'payment_due_days' => $validated['projectPaymentDueDays'],
                'revision_rounds' => $validated['projectRevisionRounds'],
                'acceptance_period_days' => $validated['projectAcceptanceDays'],
                'bugfix_warranty_days' => $validated['projectWarrantyDays'],
                'support_period_days' => $validated['projectSupportDays'],
                'client_inputs' => trim($validated['projectClientInputs']),
                'acceptance_criteria' => trim($validated['projectAcceptanceCriteria']),
                'change_request_terms' => trim($validated['projectChangeTerms']),
                'intellectual_property_terms' => trim($validated['projectIpTerms']),
                'confidentiality_terms' => trim($validated['projectConfidentialityTerms']),
                'security_terms' => trim($validated['projectSecurityTerms']),
                'termination_terms' => trim($validated['projectTerminationTerms']),
                'dispute_terms' => trim($validated['projectDisputeTerms']),
                'tax_terms' => trim($validated['projectTaxTerms']),
                'communication_terms' => trim($validated['projectCommunication']),
                'portfolio_permission' => (bool) $validated['projectPortfolioPermission'],
                'terms_snapshot' => json_encode($termsSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status' => 'SENT',
                'sent_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $columns = Schema::getColumnListing('company_freelance_offers');
            $offerId = (int) DB::table('company_freelance_offers')->insertGetId(array_intersect_key($offer, array_flip($columns)));

            $now = now();
            $milestoneRows = [];
            foreach (array_values($validated['projectMilestones']) as $index => $milestone) {
                $milestoneRows[] = [
                    'id_freelance_offer' => $offerId,
                    'milestone_order' => $index + 1,
                    'milestone_title' => trim($milestone['title']),
                    'description' => trim($milestone['description']),
                    'payment_percent' => $milestone['percent'],
                    'due_date' => ($milestone['due_date'] ?? '') !== '' ? $milestone['due_date'] : null,
                    'status' => 'PENDING',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('company_freelance_offer_milestones')->insert($milestoneRows);

            // Penawaran proyek adalah sumber data utama. Notifikasi disisipkan di transaksi yang sama
            // bila skema tabel mendukung; jika gagal, penawaran tetap tersimpan dan feed mahasiswa
            // akan membangkitkan notifikasi dari company_freelance_offers.
            if (Schema::hasTable('notifications')) {
                try {
                    $columns = Schema::getColumnListing('notifications');
                    $notification = [
                        'id_user' => (int) $student->id_user,
                        'title' => 'Penawaran proyek freelance dari '.$this->companyData['name'],
                        'message' => 'Kamu menerima penawaran proyek "'.trim($validated['projectTitle']).'" dengan nilai Rp '.number_format((float) $validated['projectBudget'], 0, ',', '.').'. Kode '.$code.'. Buka Penawaran Kerja & Proyek untuk memeriksa ruang lingkup, deliverables, milestone, dan ketentuan kontrak.',
                        'type' => 'FREELANCE_OFFER',
                        'action_url' => route('student.freelance', ['tab' => 'company-offers'], false),
                        'is_read' => 0,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $notification = array_intersect_key($notification, array_flip($columns));
                    if (isset($notification['id_user'], $notification['title'], $notification['message'])) {
                        DB::table('notifications')->insert($notification);
                    } else {
                        report(new \RuntimeException('Skema notifications belum memiliki id_user, title, dan message; feed fallback akan digunakan untuk penawaran '.$code.'.'));
                    }
                } catch (Throwable $notificationException) {
                    report($notificationException);
                }
            }
        });
        } catch (Throwable $exception) {
            report($exception);
            $this->noticeType = 'error';
            $this->notice = 'Penawaran gagal disimpan. Tidak ada penawaran yang dikirim. Periksa koneksi database dan tabel penawaran proyek, lalu coba kembali.';
            $this->submittedFreelanceCode = null;
            $this->dispatch('polar-offer-feedback');
            return;
        }

        $this->submittedFreelanceCode = $code;
        $this->noticeType = 'success';
        $this->notice = 'Penawaran proyek freelance berhasil dikirim pada '.now()->timezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB. Mahasiswa dapat memeriksanya di Notifikasi dan menu Penawaran Kerja & Proyek.';
        $this->confirmFreelanceOffer = false;
        $this->dispatch(
            'polar-offer-submitted',
            offerType: 'freelance',
            code: $code,
            studentName: (string) ($student->full_name ?: $student->name),
            companyName: (string) ($this->companyData['name'] ?? 'Perusahaan'),
            sentAt: now('Asia/Jakarta')->format('d-m-Y H:i').' WIB',
        );
    }

    private const FREELANCE_PROJECT_TYPES = [
        'WEBSITE' => 'Website / Company Profile',
        'WEB_APP' => 'Web Application / Dashboard',
        'MOBILE_APP' => 'Aplikasi Mobile',
        'UI_UX' => 'UI/UX Design',
        'API' => 'API / Backend System',
        'INTEGRATION' => 'Integrasi Sistem',
        'OTHER' => 'Lainnya',
    ];

    public function sendOffer(): void
    {
        abort_unless($this->offerMode === 'EMPLOYMENT', 403);
        $this->notice = '';
        $this->noticeType = 'success';
        $this->submittedCode = null;
        $this->submittedFreelanceCode = null;
        $this->ensureCompany();
        abort_unless(Schema::hasTable('company_job_offers'), 503, 'Jalankan php artisan migrate untuk mengaktifkan penyimpanan penawaran kerja.');
        $job = $this->availableJobs()->firstWhere('id_job', (int) $this->selectedJob);
        if (! $job) {
            $this->addError('selectedJob', 'Pilih lowongan aktif milik perusahaan ini.');
            $this->noticeType = 'error';
            $this->notice = 'Penawaran belum dikirim. Pilih lowongan aktif yang akan ditawarkan kepada mahasiswa.';
            $this->dispatch('polar-offer-focus-invalid');
            return;
        }
        $student = $this->currentStudent();

        try {
            $validated = $this->validate([
            'selectedJob' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'employmentType' => ['required', Rule::in(['PERMANENT', 'CONTRACT'])],
            'contractDuration' => $this->employmentType === 'CONTRACT'
                ? ['required', 'string', 'max:100', 'regex:/^\d+\s*(bulan|tahun)$/i']
                : ['nullable', 'string', 'max:100'],
            'categoryId' => ['required', 'integer', 'exists:job_categories,id_job_category'],
            'workModel' => ['required', Rule::in(['HYBRID', 'ONSITE', 'REMOTE'])],
            'placementAddress' => ['required', 'string', 'max:255'],
            'salaryMin' => ['required', 'numeric', 'min:0'],
            'salaryMax' => ['required', 'numeric', 'gte:salaryMin'],
            'benefits' => ['array'],
            'benefits.*' => ['string', Rule::in(self::BENEFIT_OPTIONS)],
            'description' => ['required', 'string', 'min:30', 'max:12000'],
            'responsibilities' => ['required', 'array', 'min:3', 'max:10'],
            'responsibilities.*' => ['required', 'string', 'min:8', 'max:500'],
            'recommendedMajors' => ['required', 'array', 'min:1'],
            'recommendedMajors.*' => ['string', Rule::in(self::MAJORS)],
            'minimumSemester' => ['required', 'integer', 'min:1', 'max:14'],
            'minimumGpa' => ['required', 'numeric', 'min:0', 'max:4'],
            'requiredCompetencies' => ['required', 'array', 'min:1'],
            'requiredCompetencies.*' => ['required', 'string', 'max:80'],
            'preferredCompetencies' => ['array'],
            'preferredCompetencies.*' => ['string', 'max:80'],
            'terms' => ['required', 'string', 'min:20', 'max:12000'],
            'confirmOffer' => ['accepted'],
        ], [
            'confirmOffer.accepted' => 'Centang pernyataan sebelum menerbitkan penawaran.',
            'contractDuration.required' => 'Durasi kontrak wajib diisi untuk karyawan kontrak.',
            'contractDuration.regex' => 'Gunakan format seperti 6 bulan, 12 bulan, atau 2 tahun.',
            'salaryMax.gte' => 'Gaji maksimum harus sama dengan atau lebih besar dari minimum.',
            'responsibilities.min' => 'Isi minimal tiga poin tanggung jawab.',
            'recommendedMajors.min' => 'Pilih minimal satu program studi relevan.',
            'requiredCompetencies.min' => 'Tambahkan minimal satu keahlian wajib.',
            ]);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());
            $this->noticeType = 'error';
            $this->notice = 'Penawaran belum dikirim. Lengkapi semua kolom wajib yang ditandai (*) dan perbaiki isian berwarna merah.';
            $this->dispatch('polar-offer-focus-invalid');
            return;
        }

        $duplicate = DB::table('company_job_offers')
            ->where('id_company', $this->companyId)
            ->where('id_job', (int) $this->selectedJob)
            ->where('id_student', $this->studentId)
            ->where('status', 'SENT')
            ->exists();
        if ($duplicate) {
            $this->addError('selectedJob', 'Penawaran yang masih menunggu jawaban sudah pernah dikirim untuk posisi ini.');
            $this->noticeType = 'error';
            $this->notice = 'Penawaran belum dikirim karena penawaran untuk lowongan ini masih menunggu jawaban mahasiswa.';
            $this->dispatch('polar-offer-focus-invalid');
            return;
        }

        $code = 'POLAR-OFR-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        $salaryAverage = ((float) $validated['salaryMin'] + (float) $validated['salaryMax']) / 2;

        try {
            DB::transaction(function () use ($validated, $job, $student, $code, $salaryAverage): void {
            $offer = [
                'offer_code' => $code,
                'id_company' => $this->companyId,
                'id_job' => (int) $job->id_job,
                'id_student' => $this->studentId,
                'position_title' => trim($validated['title']),
                'division_name' => trim($this->divisionName) !== '' ? trim($this->divisionName) : null,
                'employment_type' => $validated['employmentType'],
                'contract_duration' => $validated['employmentType'] === 'CONTRACT' ? trim($validated['contractDuration']) : null,
                'salary_amount' => $salaryAverage,
                'salary_period' => 'MONTHLY',
                'work_mode' => $validated['workModel'],
                'work_schedule' => null,
                'work_location' => trim($validated['placementAddress']),
                'start_date' => null,
                'end_date' => null,
                'benefits' => json_encode(array_values($validated['benefits'] ?? []), JSON_UNESCAPED_UNICODE),
                'responsibilities' => json_encode(array_values($validated['responsibilities']), JSON_UNESCAPED_UNICODE),
                'terms' => trim($validated['terms']),
                'status' => 'SENT',
                'sent_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
                // Added by migration 2026_11_23_000001; intersect below keeps partial installations safe.
                'salary_min' => $validated['salaryMin'],
                'salary_max' => $validated['salaryMax'],
                'id_job_category' => $validated['categoryId'],
                'work_model' => $validated['workModel'],
                'description' => trim($validated['description']),
                'recommended_majors' => json_encode(array_values($validated['recommendedMajors']), JSON_UNESCAPED_UNICODE),
                'minimum_semester' => $validated['minimumSemester'],
                'minimum_gpa' => $validated['minimumGpa'],
                'required_competencies' => json_encode(array_values($validated['requiredCompetencies']), JSON_UNESCAPED_UNICODE),
                'preferred_competencies' => json_encode(array_values($validated['preferredCompetencies'] ?? []), JSON_UNESCAPED_UNICODE),
            ];
            $columns = Schema::getColumnListing('company_job_offers');
            DB::table('company_job_offers')->insert(array_intersect_key($offer, array_flip($columns)));

            if (Schema::hasTable('notifications')) {
                $columns = Schema::getColumnListing('notifications');
                $notification = [
                    'id_user' => (int) $student->id_user,
                    'title' => 'Penawaran kerja baru dari '.$this->companyData['name'],
                    'message' => 'Kamu menerima tawaran '.$validated['title'].' ('.($validated['employmentType'] === 'CONTRACT' ? 'Karyawan Kontrak' : 'Karyawan Tetap').'). Periksa detail dan berikan jawaban melalui akun POLAR.',
                    'type' => 'JOB_OFFER',
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (in_array('id_user', $columns, true) && in_array('title', $columns, true) && in_array('message', $columns, true)) {
                    DB::table('notifications')->insert(array_intersect_key($notification, array_flip($columns)));
                }
            }
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->noticeType = 'error';
            $this->notice = 'Penawaran kerja gagal disimpan. Tidak ada penawaran yang dikirim. Periksa koneksi database dan coba kembali.';
            $this->dispatch('polar-offer-feedback');
            return;
        }

        $this->submittedCode = $code;
        $this->noticeType = 'success';
        $this->notice = 'Penawaran kerja berhasil diterbitkan dan dikirim ke akun mahasiswa.';
        $this->dispatch(
            'polar-offer-submitted',
            offerType: 'employment',
            code: $code,
            studentName: (string) ($student->full_name ?: $student->name),
            companyName: (string) ($this->companyData['name'] ?? 'Perusahaan'),
            sentAt: now('Asia/Jakarta')->format('d-m-Y H:i').' WIB',
        );
    }

    public function render()
    {
        $this->ensureCompany();
        $student = $this->currentStudent();
        $studentData = (array) DB::table('students')->where('id_student', $this->studentId)->first();
        $profile = Schema::hasTable('student_profile_details')
            ? DB::table('student_profile_details')->where('id_student', $this->studentId)->first()
            : null;
        $jobs = $this->availableJobs();
        $categories = Schema::hasTable('job_categories')
            ? DB::table('job_categories')->orderBy('name')->get(['id_job_category', 'name'])
            : collect();
        $skillSuggestions = Schema::hasTable('skills')
            ? DB::table('skills')->orderBy('name')->pluck('name')->all()
            : [];
        $portfolios = Schema::hasTable('student_portfolios')
            ? DB::table('student_portfolios')->where('id_student', $this->studentId)->where('publication_status', 'PUBLISHED')->get(['review_score'])
            : collect();
        $portfolioScore = $portfolios->pluck('review_score')->filter(fn ($score) => $score !== null)->map(fn ($score) => (float) $score)->avg();

        return view('livewire.company.talent-offer', [
            'student' => $student,
            'studentProgram' => $this->firstValue($studentData, ['program_study', 'study_program', 'program_name', 'prodi', 'major']),
            'studentIpK' => $this->firstValue($studentData, ['ipk', 'gpa', 'grade_point_average']),
            'studentDomicile' => (string) ($profile->domicile ?? ''),
            'studentWhatsapp' => (string) ($profile->whatsapp_number ?? ''),
            'portfolioScore' => $portfolioScore,
            'jobs' => $jobs,
            'categories' => $categories,
            'skillSuggestions' => $skillSuggestions,
            'employmentTypes' => self::EMPLOYMENT_TYPES,
            'workModels' => self::WORK_MODELS,
            'majorOptions' => self::MAJORS,
            'benefitOptions' => self::BENEFIT_OPTIONS,
            'freelanceProjectTypes' => self::FREELANCE_PROJECT_TYPES,
            'freelanceWorkModels' => ['REMOTE' => 'Full Remote', 'HYBRID' => 'Hybrid', 'ONSITE' => 'On-site'],
            // This variable was missing and caused the Undefined variable exception in the screenshot.
            'companyData' => $this->companyData,
            'company' => $this->companyData,
        ])->layout('layouts.company', [
            'activeMenu' => 'talent',
            'pageTitle' => 'Buat Penawaran Kerja',
            'companyData' => $this->companyData,
        ]);
    }
}
