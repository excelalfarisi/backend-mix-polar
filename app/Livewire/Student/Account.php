<?php

namespace App\Livewire\Student;

use App\Support\StudentProfilePhoto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class Account extends Component
{
    use WithFileUploads;

    #[Url(as: 'tab', except: 'orders')]
    public string $activeTab = 'orders';
    public string $notice = '';
    public string $noticeType = 'info';

    // Editable profile fields.
    public string $fullName = '';
    public string $whatsappNumber = '';
    public string $industryEmail = '';
    public string $domicile = '';
    public string $bio = '';
    public $cvUpload = null;
    public $profilePhotoUpload = null;
    public string $profilePhotoUrl = '';
    public string $cvFileName = '';
    public string $cvStatus = 'Belum diunggah';
    public bool $cvAvailable = false;

    // Read-only identity / academic fields.
    public string $campusEmail = '';
    public string $studentNumber = '';
    public string $programStudy = '';
    public string $institution = '';
    public string $academicStatus = '';
    public string $semesterLabel = '';
    public string $advisorName = '';
    public bool $profileReady = false;
    public array $freelanceReputation = [];
    public array $freelanceRecentReviews = [];
    public array $freelanceRecentProjects = [];
    public string $publicFreelancerProfileUrl = '';

    // Portfolio wizard (four stages, aligned with the POLAR Figma form).
    public bool $portfolioFormOpen = false;
    public ?int $editingPortfolioId = null;
    public bool $portfolioUpdateMode = false;
    public ?string $editingPortfolioThumbnailPath = null;
    public int $portfolioStep = 1;
    public string $portfolioTitle = '';
    public string $portfolioCategory = 'UI/UX & Riset Desain';
    public string $portfolioExecutionType = 'Proyek Magang Industri MBKM';
    public string $portfolioClient = '';
    public string $portfolioPeriod = '';
    public string $portfolioSummary = '';
    public string $portfolioResponsibilities = '';
    public string $portfolioTechStack = '';
    public string $portfolioFigmaUrl = '';
    public string $portfolioGithubUrl = '';
    public string $portfolioDemoUrl = '';
    public $portfolioThumbnail = null;
    public $portfolioReport = null;
    public array $portfolioGalleryImages = [];
    public array $portfolios = [];
    public int $publishedPortfolioCount = 0;
    public int $pendingPortfolioCount = 0;
    public array $savedJobItems = [];
    public array $savedProjectItems = [];

    // Student advocacy/support ticket form.
    public bool $issueFormOpen = false;
    public string $issueCategory = 'Freelance & Pencairan';
    public string $issueSubject = '';
    public string $issueChronology = '';
    public string $issueOrderId = '';
    public $issueAttachment = null;
    public array $studentOrders = [];
    public array $issueReports = [];

    // Orders, incoming offers, payment history and payout-account management.
    public array $pendingOffers = [];
    public array $transactions = [];
    public array $walletAccounts = [];
    public string $orderFilter = 'all';
    public string $walletTab = 'accounts';
    public bool $payoutFormOpen = false;
    public string $payoutAccountType = 'BANK';
    public string $payoutProvider = 'BNI';
    public string $payoutAccountHolder = '';
    public string $payoutAccountNumber = '';
    public $payoutProof = null;
    public int $attentionCount = 0;
    public string $escrowBalanceLabel = 'Belum tersedia';

    public function mount(): void
    {
        $this->loadProfile();
        $this->loadFreelanceReputation();
        $this->loadPortfolioRecords();
        $this->loadIssueReports();
        $this->loadStudentOrders();
        $this->loadPendingOffers();
        $this->loadTransactions();
        $this->loadWalletAccounts();
        $this->loadMarketplaceBalance();
        $this->loadSavedItems();
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['orders', 'profile', 'portfolio', 'saved', 'help'], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->notice = '';
        $this->resetValidation();

        if ($tab === 'orders') {
            $this->loadStudentOrders();
            $this->loadPendingOffers();
            $this->loadTransactions();
            $this->loadWalletAccounts();
            $this->loadMarketplaceBalance();
        } elseif ($tab === 'profile') {
            $this->loadProfile();
            $this->loadFreelanceReputation();
        } elseif ($tab === 'portfolio') {
            $this->loadPortfolioRecords();
        } elseif ($tab === 'saved') {
            $this->loadSavedItems();
        } elseif ($tab === 'help') {
            $this->loadIssueReports();
            $this->loadStudentOrders();
        }
    }

    public function showNotice(string $message): void
    {
        $this->notice = $message;
        $this->noticeType = 'info';
    }

    public function refreshAcademicData(): void
    {
        $this->loadProfile();
        $this->notice = 'Data profil dan akademik dimuat ulang dari database POLAR. Integrasi API SIAKAD resmi belum diaktifkan.';
        $this->noticeType = 'info';
    }

    public function saveProfile(): void
    {
        $student = $this->currentStudent();

        if (! $student) {
            $this->setNotice('Data mahasiswa untuk akun ini belum ditemukan. Periksa relasi users dan students.', 'error');
            return;
        }

        if (! Schema::hasTable('student_profile_details')) {
            $this->setNotice('Tabel student_profile_details belum tersedia. Jalankan SQL pendukung profil terlebih dahulu.', 'error');
            return;
        }

        $validated = $this->validate([
            'fullName' => ['required', 'string', 'min:3', 'max:120'],
            'whatsappNumber' => ['required', 'string', 'max:25', 'regex:/^\\+?[0-9][0-9\\s().-]{7,22}$/'],
            'industryEmail' => ['nullable', 'email:rfc', 'max:191'],
            'domicile' => ['required', 'string', 'min:3', 'max:180'],
            'bio' => ['nullable', 'string', 'max:600'],
        ], [
            'fullName.required' => 'Nama lengkap wajib diisi.',
            'fullName.min' => 'Nama lengkap minimal 3 karakter.',
            'whatsappNumber.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsappNumber.regex' => 'Format nomor WhatsApp belum benar.',
            'industryEmail.email' => 'Email kontak industri harus berupa alamat email yang valid.',
            'domicile.required' => 'Domisili wajib diisi.',
            'bio.max' => 'Bio maksimal 600 karakter.',
        ]);

        $userId = (int) $student->id_user;
        $studentId = (string) $student->id_student;

        DB::transaction(function () use ($validated, $userId, $studentId): void {
            if (Schema::hasColumn('users', 'full_name')) {
                DB::table('users')->where('id_user', $userId)->update(['full_name' => trim($validated['fullName'])]);
            }
            if (Schema::hasColumn('students', 'name')) {
                DB::table('students')->where('id_student', $studentId)->update(['name' => trim($validated['fullName'])]);
            }

            $values = [
                'whatsapp_number' => trim($validated['whatsappNumber']),
                'industry_email' => filled($validated['industryEmail']) ? trim($validated['industryEmail']) : null,
                'domicile' => trim($validated['domicile']),
                'bio' => filled($validated['bio']) ? trim($validated['bio']) : null,
                'updated_at' => now(),
            ];

            DB::table('student_profile_details')->updateOrInsert(
                ['id_student' => $studentId],
                $values + ['created_at' => now()]
            );
        });

        $this->resetValidation();
        $this->loadProfile();
        $this->setNotice('Perubahan informasi profil berhasil disimpan.', 'success');
    }

    // ------------------------- Foto Profil Mahasiswa -------------------------

    public function updatedProfilePhotoUpload(): void
    {
        $this->validate([
            'profilePhotoUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'profilePhotoUpload.image' => 'Foto profil harus berupa gambar.',
            'profilePhotoUpload.mimes' => 'Gunakan format JPG, PNG, atau WEBP.',
            'profilePhotoUpload.max' => 'Ukuran foto maksimal 4 MB.',
        ]);
    }

    public function uploadProfilePhoto(): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $validated = $this->validate([
            'profilePhotoUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'profilePhotoUpload.required' => 'Pilih foto profil terlebih dahulu.',
            'profilePhotoUpload.image' => 'Foto profil harus berupa gambar.',
            'profilePhotoUpload.mimes' => 'Gunakan format JPG, PNG, atau WEBP.',
            'profilePhotoUpload.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $studentId = (string) $student->id_student;
        $disk = Storage::disk('public');
        $upload = $validated['profilePhotoUpload'];
        $extension = strtolower((string) ($upload->guessExtension() ?: $upload->getClientOriginalExtension() ?: 'jpg'));
        $fileName = Str::uuid()->toString().'.'.$extension;
        $directory = 'student-profiles/'.$studentId;
        $newPath = $upload->storeAs($directory, $fileName, 'public');

        // Never point the database at a path that was not actually written.
        if (! is_string($newPath) || $newPath === '' || ! $disk->exists($newPath)) {
            $this->setNotice('Foto gagal disimpan. Periksa izin tulis folder storage/app/public.', 'error');
            return;
        }

        $oldPath = (string) DB::table('students')->where('id_student', $studentId)->value('profile_photo');

        try {
            DB::transaction(function () use ($studentId, $newPath): void {
                $affected = DB::table('students')
                    ->where('id_student', $studentId)
                    ->update([
                        'profile_photo' => $newPath,
                        'updated_at' => now(),
                    ]);

                if ($affected < 1) {
                    throw new \RuntimeException('Data mahasiswa tidak berhasil diperbarui.');
                }
            });
        } catch (Throwable $exception) {
            $disk->delete($newPath);
            Log::error('POLAR student profile photo update failed.', [
                'student_id' => $studentId,
                'exception' => $exception->getMessage(),
            ]);
            $this->setNotice('Foto gagal diperbarui ke database. Foto sebelumnya tetap digunakan.', 'error');
            return;
        }

        // Remove the old generated file only after the new path is committed.
        // External URLs and legacy non-profile paths are intentionally preserved.
        if ($oldPath !== '' && $oldPath !== $newPath && ! Str::startsWith($oldPath, ['http://', 'https://']) && str_starts_with($oldPath, 'student-profiles/')) {
            $disk->delete($oldPath);
        }

        $this->profilePhotoUpload = null;
        $this->resetValidation('profilePhotoUpload');
        $this->loadProfile();
        $this->dispatch('student-profile-photo-updated', photoUrl: $this->profilePhotoUrl);
        $this->setNotice('Foto profil berhasil diperbarui. Tampilan seluruh stakeholder akan memakai foto terbaru saat halaman dimuat ulang.', 'success');
    }

    // ------------------------- Curriculum Vitae -------------------------

    public function updatedCvUpload(): void
    {
        $this->validate([
            'cvUpload' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'cvUpload.file' => 'Berkas CV tidak valid.',
            'cvUpload.mimes' => 'CV harus berformat PDF, DOC, atau DOCX.',
            'cvUpload.max' => 'Ukuran CV maksimal 10 MB.',
        ]);
    }

    public function uploadCv(): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        if (! Schema::hasTable('student_documents')) {
            $this->setNotice('Tabel dokumen mahasiswa belum tersedia. Jalankan php artisan migrate terlebih dahulu.', 'error');
            return;
        }

        $validated = $this->validate([
            'cvUpload' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'cvUpload.required' => 'Pilih berkas CV terlebih dahulu.',
            'cvUpload.file' => 'Berkas CV tidak valid.',
            'cvUpload.mimes' => 'CV harus berformat PDF, DOC, atau DOCX.',
            'cvUpload.max' => 'Ukuran CV maksimal 10 MB.',
        ], [
            'cvUpload' => 'Berkas CV',
        ]);

        $studentId = (string) $student->id_student;
        $extension = strtolower($validated['cvUpload']->getClientOriginalExtension() ?: 'pdf');
        $fileName = mb_substr(basename($validated['cvUpload']->getClientOriginalName()), 0, 180);
        $path = $validated['cvUpload']->storeAs(
            'student-documents/'.$studentId.'/cv',
            Str::uuid().'.'.$extension,
            'local'
        );

        if (! $path) {
            $this->setNotice('CV gagal disimpan ke penyimpanan. Periksa hak akses folder storage.', 'error');
            return;
        }

        try {
            DB::transaction(function () use ($studentId, $path, $fileName): void {
                $documentValues = [
                    'file_name' => $fileName,
                    'file_url' => $path,
                    'verification_status' => 'PENDING',
                    'verification_note' => 'CV diunggah oleh mahasiswa dan siap digunakan untuk melamar lowongan. Menunggu peninjauan bila diperlukan.',
                    'verified_at' => null,
                    'updated_at' => now(),
                ];
                $existingDocument = DB::table('student_documents')
                    ->where('id_student', $studentId)
                    ->where('document_type', 'CV')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id_student_document')
                    ->first();

                if ($existingDocument) {
                    DB::table('student_documents')
                        ->where('id_student_document', $existingDocument->id_student_document)
                        ->update($documentValues);
                } else {
                    $insertValues = $documentValues + [
                        'id_student' => $studentId,
                        'document_type' => 'CV',
                    ];
                    if (Schema::hasColumn('student_documents', 'created_at')) {
                        $insertValues['created_at'] = now();
                    }
                    DB::table('student_documents')->insert($insertValues);
                }

                if (Schema::hasColumn('students', 'cv_url')) {
                    DB::table('students')->where('id_student', $studentId)->update([
                        'cv_url' => $path,
                        ...(Schema::hasColumn('students', 'updated_at') ? ['updated_at' => now()] : []),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            report($exception);
            $this->setNotice('CV gagal disimpan ke database. Periksa migrasi tabel student_documents dan kolom students.cv_url.', 'error');
            return;
        }

        $this->cvUpload = null;
        $this->resetValidation('cvUpload');
        $this->loadProfile();
        $this->setNotice('CV berhasil diunggah dan sekarang dapat dilampirkan pada lamaran kerja.', 'success');
    }

    // ------------------------- Portfolio -------------------------

    public function openPortfolioForm(): void
    {
        $this->resetPortfolioForm();
        $this->editingPortfolioId = null;
        $this->portfolioUpdateMode = false;
        $this->editingPortfolioThumbnailPath = null;
        $this->portfolioFormOpen = true;
        $this->portfolioStep = 1;
        $this->resetValidation();
    }

    public function closePortfolioForm(): void
    {
        $this->portfolioFormOpen = false;
        $this->editingPortfolioId = null;
        $this->portfolioUpdateMode = false;
        $this->editingPortfolioThumbnailPath = null;
        $this->resetPortfolioForm();
        $this->resetValidation();
    }

    public function nextPortfolioStep(): void
    {
        match ($this->portfolioStep) {
            1 => $this->validate([
                'portfolioTitle' => ['required', 'string', 'min:5', 'max:80'],
                'portfolioCategory' => ['required', 'string', 'max:100'],
                'portfolioExecutionType' => ['required', 'string', 'max:100'],
                'portfolioClient' => ['nullable', 'string', 'max:180'],
                'portfolioPeriod' => ['nullable', 'string', 'max:100'],
            ]),
            2 => $this->validate([
                'portfolioSummary' => ['required', 'string', 'min:40', 'max:3000'],
                'portfolioResponsibilities' => ['required', 'string', 'min:10', 'max:1500'],
                'portfolioTechStack' => ['required', 'string', 'min:2', 'max:800'],
            ]),
            3 => $this->validate([
                'portfolioFigmaUrl' => ['nullable', 'url', 'max:255'],
                'portfolioGithubUrl' => ['nullable', 'url', 'regex:/^https?:\\/\\/(www\\.)?github\\.com\\//i', 'max:255'],
                'portfolioDemoUrl' => ['nullable', 'url', 'max:255'],
                'portfolioThumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'portfolioGalleryImages' => ['nullable', 'array', 'max:4'],
                'portfolioGalleryImages.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'portfolioReport' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            ]),
            default => [],
        };

        $this->portfolioStep = min(4, $this->portfolioStep + 1);
    }

    public function previousPortfolioStep(): void
    {
        $this->portfolioStep = max(1, $this->portfolioStep - 1);
        $this->resetValidation();
    }

    public function savePortfolioDraft(): void
    {
        $this->persistPortfolio(false);
    }

    public function editPortfolioDraft(int $portfolioId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $portfolio = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolioId)
            ->where('id_student', (string) $student->id_student)
            ->where('publication_status', 'DRAFT')
            ->first();

        abort_unless($portfolio, 404);

        $this->editingPortfolioId = (int) $portfolio->id_portfolio;
        $this->portfolioTitle = (string) $portfolio->title;
        $this->portfolioCategory = (string) $portfolio->category;
        $this->portfolioExecutionType = (string) $portfolio->execution_type;
        $this->portfolioClient = (string) ($portfolio->client_name ?? '');
        $this->portfolioPeriod = (string) ($portfolio->period_label ?? '');
        $this->portfolioSummary = (string) $portfolio->summary;
        $this->portfolioResponsibilities = (string) $portfolio->responsibilities;
        $this->portfolioTechStack = (string) $portfolio->tech_stack;
        $this->portfolioFigmaUrl = (string) ($portfolio->figma_url ?? '');
        $this->portfolioGithubUrl = (string) ($portfolio->github_url ?? '');
        $this->portfolioDemoUrl = (string) ($portfolio->demo_url ?? '');
        $this->portfolioThumbnail = null;
        $this->portfolioReport = null;
        $this->portfolioGalleryImages = [];
        $this->portfolioUpdateMode = false;
        $this->editingPortfolioThumbnailPath = ($portfolio->thumbnail_path && Storage::disk('local')->exists($portfolio->thumbnail_path)) ? $portfolio->thumbnail_path : null;
        $this->portfolioStep = 1;
        $this->portfolioFormOpen = true;
        $this->resetValidation();
    }

    public function editPublishedPortfolio(int $portfolioId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $portfolio = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolioId)
            ->where('id_student', (string) $student->id_student)
            ->where('publication_status', 'PUBLISHED')
            ->first();

        abort_unless($portfolio, 404);

        $this->editingPortfolioId = (int) $portfolio->id_portfolio;
        $this->portfolioUpdateMode = true;
        $this->editingPortfolioThumbnailPath = ($portfolio->thumbnail_path && Storage::disk('local')->exists($portfolio->thumbnail_path)) ? $portfolio->thumbnail_path : null;
        $this->portfolioTitle = (string) $portfolio->title;
        $this->portfolioCategory = (string) $portfolio->category;
        $this->portfolioExecutionType = (string) $portfolio->execution_type;
        $this->portfolioClient = (string) ($portfolio->client_name ?? '');
        $this->portfolioPeriod = (string) ($portfolio->period_label ?? '');
        $this->portfolioSummary = (string) $portfolio->summary;
        $this->portfolioResponsibilities = (string) $portfolio->responsibilities;
        $this->portfolioTechStack = (string) $portfolio->tech_stack;
        $this->portfolioFigmaUrl = (string) ($portfolio->figma_url ?? '');
        $this->portfolioGithubUrl = (string) ($portfolio->github_url ?? '');
        $this->portfolioDemoUrl = (string) ($portfolio->demo_url ?? '');
        $this->portfolioThumbnail = null;
        $this->portfolioReport = null;
        $this->portfolioGalleryImages = [];
        $this->portfolioStep = 1;
        $this->portfolioFormOpen = true;
        $this->resetValidation();
    }

    public function deletePortfolioDraft(int $portfolioId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $portfolio = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolioId)
            ->where('id_student', (string) $student->id_student)
            ->where('publication_status', 'DRAFT')
            ->first();

        abort_unless($portfolio, 404);

        if (Schema::hasTable('student_portfolio_media')) {
            $mediaRows = DB::table('student_portfolio_media')->where('id_portfolio', $portfolioId)->get();
            foreach ($mediaRows as $mediaRow) Storage::disk('local')->delete($mediaRow->media_path);
            DB::table('student_portfolio_media')->where('id_portfolio', $portfolioId)->delete();
        }
        DB::table('student_portfolios')->where('id_portfolio', $portfolioId)->delete();
        if ($portfolio->thumbnail_path) Storage::disk('local')->delete($portfolio->thumbnail_path);
        if ($portfolio->report_path) Storage::disk('local')->delete($portfolio->report_path);

        $this->loadPortfolioRecords();
        $this->setNotice('Draft portofolio berhasil dihapus.', 'success');
    }

    public function submitPortfolio(): void
    {
        $this->persistPortfolio(true);
    }

    private function persistPortfolio(bool $submitForReview): void
    {
        $student = $this->currentStudent();
        if (! $student) {
            $this->setNotice('Akun mahasiswa tidak ditemukan. Portofolio tidak disimpan.', 'error');
            return;
        }
        if (! Schema::hasTable('student_portfolios')) {
            $this->setNotice('Tabel portofolio mahasiswa belum tersedia. Jalankan php artisan migrate terlebih dahulu.', 'error');
            return;
        }

        $requiredPortfolioColumns = [
            'id_portfolio', 'id_student', 'title', 'category', 'execution_type', 'client_name',
            'period_label', 'summary', 'responsibilities', 'tech_stack', 'figma_url', 'github_url',
            'demo_url', 'thumbnail_path', 'report_path', 'publication_status', 'created_at', 'updated_at',
        ];
        $missingPortfolioColumns = array_values(array_diff($requiredPortfolioColumns, Schema::getColumnListing('student_portfolios')));
        if ($missingPortfolioColumns !== []) {
            $this->setNotice('Struktur tabel portofolio belum lengkap ('.implode(', ', $missingPortfolioColumns).'). Jalankan php artisan migrate, lalu coba lagi.', 'error');
            return;
        }

        $existingRecord = null;
        if ($this->editingPortfolioId) {
            $existingRecord = DB::table('student_portfolios')
                ->where('id_portfolio', $this->editingPortfolioId)
                ->where('id_student', (string) $student->id_student)
                ->when(
                    $this->portfolioUpdateMode,
                    fn ($query) => $query->where('publication_status', 'PUBLISHED'),
                    fn ($query) => $query->where('publication_status', 'DRAFT')
                )
                ->first();
            abort_unless($existingRecord, 404);
        }

        if (count($this->portfolioGalleryImages) > 0 && ! Schema::hasTable('student_portfolio_media')) {
            $this->setNotice('Tabel galeri portofolio belum tersedia. Jalankan php artisan migrate terlebih dahulu atau hapus gambar galeri tambahan.', 'error');
            return;
        }

        // Portofolio baru dan pembaruan portofolio publik langsung diterbitkan.
        // Tombol Simpan Draft tetap menghasilkan DRAFT untuk karya baru/belum terbit.
        $publishImmediately = $submitForReview || $this->portfolioUpdateMode;
        $thumbnailRequired = $publishImmediately && ! ($existingRecord && $existingRecord->thumbnail_path);
        $rules = [
            'portfolioTitle' => ['required', 'string', 'min:5', 'max:80'],
            'portfolioCategory' => ['required', 'string', 'max:100'],
            'portfolioExecutionType' => ['required', 'string', 'max:100'],
            'portfolioClient' => ['nullable', 'string', 'max:180'],
            'portfolioPeriod' => ['nullable', 'string', 'max:100'],
            'portfolioSummary' => [$publishImmediately ? 'required' : 'nullable', 'string', 'min:'.($publishImmediately ? '40' : '0'), 'max:3000'],
            'portfolioResponsibilities' => [$publishImmediately ? 'required' : 'nullable', 'string', 'min:'.($publishImmediately ? '10' : '0'), 'max:1500'],
            'portfolioTechStack' => [$publishImmediately ? 'required' : 'nullable', 'string', 'min:'.($publishImmediately ? '2' : '0'), 'max:800'],
            'portfolioFigmaUrl' => ['nullable', 'url', 'max:255'],
            'portfolioGithubUrl' => ['nullable', 'url', 'regex:/^https?:\/\/(www\.)?github\.com\//i', 'max:255'],
            'portfolioDemoUrl' => ['nullable', 'url', 'max:255'],
            'portfolioThumbnail' => [$thumbnailRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'portfolioGalleryImages' => ['nullable', 'array', 'max:4'],
            'portfolioGalleryImages.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'portfolioReport' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];

        $messages = [
            'portfolioTitle.required' => 'Judul proyek wajib diisi.',
            'portfolioTitle.min' => 'Judul proyek minimal 5 karakter.',
            'portfolioSummary.min' => 'Ringkasan proyek minimal 40 karakter.',
            'portfolioResponsibilities.required' => 'Jelaskan peran dan kontribusi utama kamu.',
            'portfolioThumbnail.required' => 'Thumbnail wajib diunggah untuk menerbitkan portofolio.',
            'portfolioThumbnail.max' => 'Thumbnail maksimal 5 MB.',
            'portfolioGalleryImages.max' => 'Maksimal 4 gambar galeri tambahan.',
            'portfolioGalleryImages.*.max' => 'Setiap gambar galeri maksimal 5 MB.',
            'portfolioReport.max' => 'Dokumen laporan maksimal 10 MB.',
            'portfolioGithubUrl.regex' => 'Repository harus menggunakan URL GitHub.',
        ];

        try {
            $this->validate($rules, $messages, [
                'portfolioTitle' => 'Judul proyek',
                'portfolioSummary' => 'Ringkasan proyek',
                'portfolioResponsibilities' => 'Peran dan kontribusi',
                'portfolioTechStack' => 'Teknologi yang digunakan',
                'portfolioThumbnail' => 'Thumbnail proyek',
                'portfolioReport' => 'Dokumen laporan',
            ]);
        } catch (ValidationException $exception) {
            $firstError = (string) array_key_first($exception->errors());
            $this->portfolioStep = match (true) {
                str_starts_with($firstError, 'portfolioTitle'),
                str_starts_with($firstError, 'portfolioCategory'),
                str_starts_with($firstError, 'portfolioExecutionType'),
                str_starts_with($firstError, 'portfolioClient'),
                str_starts_with($firstError, 'portfolioPeriod') => 1,
                str_starts_with($firstError, 'portfolioSummary'),
                str_starts_with($firstError, 'portfolioResponsibilities'),
                str_starts_with($firstError, 'portfolioTechStack') => 2,
                str_starts_with($firstError, 'portfolioFigmaUrl'),
                str_starts_with($firstError, 'portfolioGithubUrl'),
                str_starts_with($firstError, 'portfolioDemoUrl'),
                str_starts_with($firstError, 'portfolioThumbnail'),
                str_starts_with($firstError, 'portfolioGalleryImages'),
                str_starts_with($firstError, 'portfolioReport') => 3,
                default => $this->portfolioStep,
            };
            throw $exception;
        }

        $studentId = (string) $student->id_student;
        $storedPaths = [];
        $databaseSaved = false;

        try {
            $targetFolder = 'student-portfolios/'.$studentId;
            $thumbnailPath = $this->portfolioThumbnail?->store($targetFolder.'/thumbnails', 'local');
            if ($thumbnailPath) $storedPaths[] = $thumbnailPath;
            $reportPath = $this->portfolioReport?->store($targetFolder.'/reports', 'local');
            if ($reportPath) $storedPaths[] = $reportPath;

            $galleryPaths = [];
            foreach ($this->portfolioGalleryImages as $galleryImage) {
                $path = $galleryImage->store($targetFolder.'/gallery', 'local');
                $galleryPaths[] = $path;
                $storedPaths[] = $path;
            }

            $portfolioValues = [
                'id_student' => $studentId,
                'title' => trim($this->portfolioTitle),
                'category' => trim($this->portfolioCategory),
                'execution_type' => trim($this->portfolioExecutionType),
                'client_name' => filled($this->portfolioClient) ? trim($this->portfolioClient) : null,
                'period_label' => filled($this->portfolioPeriod) ? trim($this->portfolioPeriod) : null,
                'summary' => trim($this->portfolioSummary),
                'responsibilities' => trim($this->portfolioResponsibilities),
                'tech_stack' => trim($this->portfolioTechStack),
                'figma_url' => filled($this->portfolioFigmaUrl) ? trim($this->portfolioFigmaUrl) : null,
                'github_url' => filled($this->portfolioGithubUrl) ? trim($this->portfolioGithubUrl) : null,
                'demo_url' => filled($this->portfolioDemoUrl) ? trim($this->portfolioDemoUrl) : null,
                'thumbnail_path' => $thumbnailPath ?: ($existingRecord->thumbnail_path ?? null),
                'report_path' => $reportPath ?: ($existingRecord->report_path ?? null),
                'publication_status' => $publishImmediately ? 'PUBLISHED' : 'DRAFT',
                'updated_at' => now(),
            ];

            $oldPathsToDelete = [];
            $portfolioId = DB::transaction(function () use ($portfolioValues, $galleryPaths, $existingRecord, $studentId, $thumbnailPath, $reportPath, &$oldPathsToDelete): int {
                if ($existingRecord) {
                    DB::table('student_portfolios')
                        ->where('id_portfolio', $this->editingPortfolioId)
                        ->where('id_student', $studentId)
                        ->update($portfolioValues);
                    $portfolioId = (int) $this->editingPortfolioId;

                    if ($thumbnailPath && $existingRecord->thumbnail_path) {
                        $oldPathsToDelete[] = $existingRecord->thumbnail_path;
                    }
                    if ($reportPath && $existingRecord->report_path) {
                        $oldPathsToDelete[] = $existingRecord->report_path;
                    }
                } else {
                    $portfolioValues['created_at'] = now();
                    // Kolom auto-increment POLAR bernama id_portfolio.
                    $portfolioId = (int) DB::table('student_portfolios')->insertGetId($portfolioValues, 'id_portfolio');
                    if ($portfolioId < 1) {
                        throw new \RuntimeException('Database tidak mengembalikan id_portfolio setelah insert.');
                    }
                }

                if ($galleryPaths !== []) {
                    $existingSort = (int) DB::table('student_portfolio_media')
                        ->where('id_portfolio', $portfolioId)
                        ->max('sort_order');
                    foreach ($galleryPaths as $index => $path) {
                        DB::table('student_portfolio_media')->insert([
                            'id_portfolio' => $portfolioId,
                            'media_path' => $path,
                            'caption' => null,
                            'sort_order' => $existingSort + $index + 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                return $portfolioId;
            }, 3);

            $databaseSaved = true;
            foreach (array_unique($oldPathsToDelete) as $oldPath) {
                Storage::disk('local')->delete($oldPath);
            }

            $resultType = $this->portfolioUpdateMode ? 'updated' : 'submitted';
            $this->closePortfolioForm();
            $this->loadPortfolioRecords();

            if ($publishImmediately) {
                $this->redirectRoute('student.portfolio.result', [
                    'portfolio' => $portfolioId,
                    'type' => $resultType,
                ]);
                return;
            }

            $this->setNotice('Draft portofolio berhasil disimpan. Kamu dapat menerbitkannya kapan saja setelah siap.', 'success');
        } catch (\Illuminate\Database\QueryException $exception) {
            if (! $databaseSaved) {
                foreach ($storedPaths as $path) Storage::disk('local')->delete($path);
            }
            report($exception);
            $this->setNotice('Database menolak penyimpanan portofolio. Jalankan php artisan migrate, pastikan id_portfolio merupakan AUTO_INCREMENT, lalu coba kembali.', 'error');
        } catch (Throwable $exception) {
            if (! $databaseSaved) {
                foreach ($storedPaths as $path) Storage::disk('local')->delete($path);
            }
            report($exception);
            $this->setNotice($databaseSaved
                ? 'Portofolio sudah tersimpan, tetapi daftar gagal dimuat ulang. Muat ulang halaman untuk melihat hasilnya.'
                : 'Portofolio gagal disimpan. Berkas unggahan dibersihkan; periksa log Laravel untuk rincian kesalahan.', 'error');
        }
    }

    private function resetPortfolioForm(): void
    {
        $this->editingPortfolioId = null;
        $this->portfolioUpdateMode = false;
        $this->editingPortfolioThumbnailPath = null;
        $this->portfolioGalleryImages = [];
        $this->portfolioTitle = '';
        $this->portfolioCategory = 'UI/UX & Riset Desain';
        $this->portfolioExecutionType = 'Proyek Magang Industri MBKM';
        $this->portfolioClient = '';
        $this->portfolioPeriod = '';
        $this->portfolioSummary = '';
        $this->portfolioResponsibilities = '';
        $this->portfolioTechStack = '';
        $this->portfolioFigmaUrl = '';
        $this->portfolioGithubUrl = '';
        $this->portfolioDemoUrl = '';
        $this->portfolioThumbnail = null;
        $this->portfolioReport = null;
    }

    private function loadSavedItems(): void
    {
        $student = $this->currentStudent();
        $this->savedJobItems = [];
        $this->savedProjectItems = [];

        if (! $student) {
            return;
        }

        if (Schema::hasTable('job_bookmarks') && Schema::hasTable('jobs')) {
            $jobs = DB::table('job_bookmarks as bookmark')
                ->join('jobs as job', 'job.id_job', '=', 'bookmark.id_job')
                ->leftJoin('companies as company', 'company.id_company', '=', 'job.id_company')
                ->leftJoin('company_verifications as verification', 'verification.id_company', '=', 'company.id_company')
                ->where('bookmark.id_student', $student->id_student)
                ->select([
                    'job.id_job', 'job.title', 'job.job_type', 'job.location', 'job.deadline',
                    'job.status', 'company.company_name', 'verification.verification_status', 'bookmark.created_at as saved_at',
                ])
                ->orderByDesc('bookmark.created_at')
                ->get();

            $this->savedJobItems = $jobs->map(fn ($job): array => [
                'id' => (int) $job->id_job,
                'title' => (string) $job->title,
                'company' => (string) ($job->company_name ?: 'Perusahaan'),
                'type' => (string) ($job->job_type ?: 'Jenis pekerjaan tidak dicantumkan'),
                'location' => (string) ($job->location ?: 'Lokasi tidak dicantumkan'),
                'deadline' => $job->deadline,
                'status' => (string) $job->status,
                'saved_at' => $job->saved_at,
                'is_available' => strtoupper((string) $job->status) === 'PUBLISHED'
                    && strtoupper((string) ($job->verification_status ?? '')) === 'APPROVED'
                    && (! $job->deadline || \Illuminate\Support\Carbon::parse($job->deadline)->startOfDay()->gte(now()->startOfDay())),
            ])->all();
        }

        if (Schema::hasTable('project_bookmarks') && Schema::hasTable('orders')) {
            $query = DB::table('project_bookmarks as bookmark')
                ->join('orders as o', 'o.id_order', '=', 'bookmark.id_order')
                ->leftJoin('clients as client', 'client.id_client', '=', 'o.id_client')
                ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                ->where('bookmark.id_student', $student->id_student)
                ->select([
                    'o.id_order', 'o.status', 'o.price', 'o.deadline',
                    'client.client_name', 'bookmark.created_at as saved_at',
                ])
                ->selectRaw("COALESCE(offer.title, gig.title, 'Proyek freelance') AS project_title")
                ->orderByDesc('bookmark.created_at');

            $this->savedProjectItems = $query->get()->map(fn ($project): array => [
                'id' => (int) $project->id_order,
                'title' => (string) $project->project_title,
                'client' => (string) ($project->client_name ?: 'Klien POLAR'),
                'status' => (string) $project->status,
                'deadline' => $project->deadline,
                'price' => (float) ($project->price ?? 0),
                'saved_at' => $project->saved_at,
            ])->all();
        }
    }

    public function removeSavedJob(int $jobId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        if (Schema::hasTable('job_bookmarks')) {
            DB::table('job_bookmarks')
                ->where('id_job', $jobId)
                ->where('id_student', $student->id_student)
                ->delete();
        }

        $this->loadSavedItems();
        $this->setNotice('Lowongan dihapus dari daftar simpanan.', 'success');
    }

    public function removeSavedProject(int $orderId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        if (Schema::hasTable('project_bookmarks')) {
            DB::table('project_bookmarks')
                ->where('id_order', $orderId)
                ->where('id_student', $student->id_student)
                ->delete();
        }

        $this->loadSavedItems();
        $this->setNotice('Proyek dihapus dari daftar simpanan.', 'success');
    }

    private function loadPortfolioRecords(): void
    {
        $student = $this->currentStudent();
        if (! $student || ! Schema::hasTable('student_portfolios')) {
            $this->portfolios = [];
            $this->publishedPortfolioCount = 0;
            $this->pendingPortfolioCount = 0;
            return;
        }

        $rows = DB::table('student_portfolios')
            ->where('id_student', (string) $student->id_student)
            ->orderByDesc('created_at')
            ->get();

        $this->portfolios = $rows->map(function ($row): array {
            $data = (array) $row;
            $data['thumbnail_available'] = ! empty($row->thumbnail_path)
                && Storage::disk('local')->exists($row->thumbnail_path);
            return $data;
        })->all();
        $this->publishedPortfolioCount = $rows->where('publication_status', 'PUBLISHED')->count();
        $this->pendingPortfolioCount = $rows->where('publication_status', 'DRAFT')->count();
    }

    public function downloadPortfolioAsset(int $portfolioId, string $asset): ?StreamedResponse
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);
        abort_unless(in_array($asset, ['thumbnail', 'report'], true), 404);

        $portfolio = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolioId)
            ->where('id_student', (string) $student->id_student)
            ->first();
        abort_unless($portfolio, 404);

        $path = $asset === 'thumbnail' ? $portfolio->thumbnail_path : $portfolio->report_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    // ------------------------- Issue reports / advocacy -------------------------

    public function openIssueForm(): void
    {
        // The CTA is also available from the Orders tab summary card.
        // Switch to the dedicated Help tab before opening the form.
        $this->activeTab = 'help';
        $this->issueFormOpen = true;
        $this->issueCategory = 'Freelance & Pencairan';
        $this->issueSubject = '';
        $this->issueChronology = '';
        $this->issueOrderId = '';
        $this->issueAttachment = null;
        $this->resetValidation();
        $this->loadStudentOrders();
    }

    public function closeIssueForm(): void
    {
        $this->issueFormOpen = false;
        $this->issueAttachment = null;
        $this->resetValidation();
    }

    public function submitIssueReport(): void
    {
        $student = $this->currentStudent();
        if (! $student) {
            $this->setNotice('Akun mahasiswa tidak ditemukan. Laporan tidak dapat dibuat.', 'error');
            return;
        }
        if (! Schema::hasTable('student_issue_reports')) {
            $this->setNotice('Tabel student_issue_reports belum tersedia. Jalankan SQL student_account_features.sql terlebih dahulu.', 'error');
            return;
        }

        $validated = $this->validate([
            'issueCategory' => ['required', 'in:Freelance & Pencairan,Escrow & Honor BNI,Konversi SKS SIAKAD,Scope Creep Mitra,Teknis / Akun POLAR,Lainnya'],
            'issueSubject' => ['required', 'string', 'min:8', 'max:180'],
            'issueChronology' => ['required', 'string', 'min:30', 'max:5000'],
            'issueOrderId' => ['nullable', 'integer'],
            'issueAttachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,doc,docx', 'max:10240'],
        ], [
            'issueSubject.min' => 'Subjek laporan minimal 8 karakter.',
            'issueChronology.min' => 'Kronologi masalah minimal 30 karakter.',
            'issueAttachment.mimes' => 'Lampiran harus PDF, PNG, JPG, DOC, atau DOCX.',
            'issueAttachment.max' => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $studentId = (string) $student->id_student;
        if (filled($validated['issueOrderId'])) {
            $orderBelongsToStudent = DB::table('orders')
                ->where('id_order', (int) $validated['issueOrderId'])
                ->where('id_student', $studentId)
                ->exists();
            if (! $orderBelongsToStudent) {
                $this->addError('issueOrderId', 'Pesanan yang dipilih bukan milik akun mahasiswa ini.');
                return;
            }
        }

        $attachmentPath = null;
        try {
            $attachmentPath = $this->issueAttachment?->store('student-issue-reports/'.$studentId, 'local');

            $ticketCode = 'TKT-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
            DB::table('student_issue_reports')->insert([
                'ticket_code' => $ticketCode,
                'id_student' => $studentId,
                'id_order' => filled($validated['issueOrderId']) ? (int) $validated['issueOrderId'] : null,
                'category' => $validated['issueCategory'],
                'subject' => trim($validated['issueSubject']),
                'chronology' => trim($validated['issueChronology']),
                'attachment_path' => $attachmentPath,
                'status' => 'OPEN',
                'priority' => 'NORMAL',
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->issueFormOpen = false;
            $this->issueAttachment = null;
            $this->issueSubject = '';
            $this->issueChronology = '';
            $this->issueOrderId = '';
            $this->loadIssueReports();
            $this->setNotice('Laporan berhasil dikirim dengan nomor tiket '.$ticketCode.'. Simpan nomor tiket untuk memantau tindak lanjut.', 'success');
        } catch (Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }
            report($exception);
            $this->setNotice('Laporan gagal disimpan. Periksa log Laravel dan struktur tabel student_issue_reports.', 'error');
        }
    }

    private function loadIssueReports(): void
    {
        $student = $this->currentStudent();
        if (! $student || ! Schema::hasTable('student_issue_reports')) {
            $this->issueReports = [];
            return;
        }

        $this->issueReports = DB::table('student_issue_reports')
            ->where('id_student', (string) $student->id_student)
            ->orderByDesc('submitted_at')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function downloadIssueAttachment(int $reportId): ?StreamedResponse
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $report = DB::table('student_issue_reports')
            ->where('id_report', $reportId)
            ->where('id_student', (string) $student->id_student)
            ->first();
        abort_unless($report && $report->attachment_path, 404);
        abort_unless(Storage::disk('local')->exists($report->attachment_path), 404);

        return Storage::disk('local')->download($report->attachment_path);
    }

    // ------------------------- Orders & incoming offers -------------------------

    public function setOrderFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'active', 'revision', 'waiting', 'completed'], true)) {
            $this->orderFilter = $filter;
        }
    }

    public function filteredStudentOrders(): array
    {
        return array_values(array_filter($this->studentOrders, function (array $order): bool {
            $status = strtoupper((string) ($order['status'] ?? ''));

            if (! empty($order['is_marketplace'])) {
                return match ($this->orderFilter) {
                    'active' => in_array($status, ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW'], true),
                    'revision' => $status === 'REVISION_REQUESTED',
                    'waiting' => in_array($status, ['REQUESTED', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true),
                    'completed' => $status === 'COMPLETED',
                    default => true,
                };
            }

            return match ($this->orderFilter) {
                'active' => in_array($status, ['IN_PROGRESS', 'ACTIVE', 'PROCESSING'], true),
                'revision' => in_array($status, ['REVISION', 'REVISION_REQUESTED'], true),
                'waiting' => in_array($status, ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true),
                'completed' => in_array($status, ['COMPLETED', 'FINISHED'], true),
                default => true,
            };
        }));
    }

    /** Refresh the inbox without requiring the student to leave and reopen Menu & Akun. */
    public function refreshOfferInbox(): void
    {
        $this->loadStudentOrders();
        $this->loadPendingOffers();
        $this->loadTransactions();
        $this->loadWalletAccounts();
        $this->loadMarketplaceBalance();
    }

    private function ensurePendingPayment(int $orderId, float $amount): void
    {
        if (! Schema::hasTable('payments')
            || ! Schema::hasColumn('payments', 'id_order')
            || ! Schema::hasColumn('payments', 'amount')
            || ! Schema::hasColumn('payments', 'status')) {
            return;
        }

        $existing = DB::table('payments')->where('id_order', $orderId)
            ->whereIn('status', ['PENDING', 'PAID', 'SUCCESS', 'SETTLEMENT'])
            ->orderByDesc('id_payment')->first();
        if ($existing) return;

        $values = [
            'id_order' => $orderId,
            'amount' => $amount,
            'payment_method' => 'MIDTRANS_SNAP',
            'gateway_transaction_id' => null,
            'status' => 'PENDING',
            'paid_at' => null,
            'created_at' => now(),
        ];
        $insert = [];
        foreach ($values as $column => $value) {
            if (Schema::hasColumn('payments', $column)) $insert[$column] = $value;
        }
        DB::table('payments')->insert($insert);
    }

    public function acceptOffer(int $offerId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);
        abort_unless(Schema::hasTable('customer_offers') && Schema::hasTable('orders'), 500, 'Tabel penawaran atau pesanan belum tersedia.');

        $processed = false;
        DB::transaction(function () use ($student, $offerId, &$processed): void {
            $offer = DB::table('customer_offers')
                ->where('id_offer', $offerId)
                ->where('id_student', (string) $student->id_student)
                ->lockForUpdate()
                ->first();

            abort_unless($offer, 404);
            if (strtoupper((string) $offer->status) !== 'PENDING') {
                return;
            }

            $processed = true;
            DB::table('customer_offers')->where('id_offer', $offerId)->update(['status' => 'ACCEPTED']);

            $existingOrder = DB::table('orders')->where('id_offer', $offerId)->first();
            if ($existingOrder) {
                DB::table('orders')->where('id_order', $existingOrder->id_order)->update([
                    'status' => 'WAITING_CONFIRMATION',
                    'updated_at' => now(),
                ]);
                $orderId = (int) $existingOrder->id_order;
            } else {
                $orderId = (int) DB::table('orders')->insertGetId([
                    'id_offer' => $offerId,
                    'id_gig' => null,
                    'id_package' => null,
                    'id_client' => $offer->id_client,
                    'id_student' => $student->id_student,
                    'price' => $offer->price,
                    'deadline' => $offer->deadline,
                    'status' => 'WAITING_CONFIRMATION',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Accepted offer becomes a payable client invoice; payment is still PENDING until Midtrans confirms it.
            $this->ensurePendingPayment((int) $orderId, (float) $offer->price);

            if (Schema::hasTable('order_status_histories')) {
                DB::table('order_status_histories')->insert([
                    'id_order' => $orderId,
                    'status' => 'WAITING_CONFIRMATION',
                    'notes' => 'Mahasiswa menerima penawaran klien. Menunggu konfirmasi dan proses pembayaran sesuai alur POLAR.',
                    'changed_at' => now(),
                ]);
            }

            $clientUserId = Schema::hasTable('clients')
                ? DB::table('clients')->where('id_client', $offer->id_client)->value('id_user')
                : null;
            $this->createUserNotification(
                $clientUserId ? (int) $clientUserId : null,
                'Penawaran diterima mahasiswa',
                'Mahasiswa menerima penawaran "'.$offer->title.'". Tagihan sudah tersedia pada menu Pesanan & Transaksi; silakan lanjutkan pembayaran melalui Midtrans.',
                'STUDENT_ACCEPTED_OFFER'
            );
        });

        if (! $processed) {
            $this->setNotice('Penawaran ini sudah diproses dan tidak dapat diterima kembali.', 'error');
            return;
        }

        $this->loadPendingOffers();
        $this->loadStudentOrders();
        $this->setNotice('Penawaran berhasil diterima. Tagihan PENDING telah dibuat dan klien dapat membayar melalui menu Pesanan & Transaksi.', 'success');
    }

    public function rejectOffer(int $offerId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $processed = false;
        DB::transaction(function () use ($student, $offerId, &$processed): void {
            $offer = DB::table('customer_offers')
                ->where('id_offer', $offerId)
                ->where('id_student', (string) $student->id_student)
                ->lockForUpdate()
                ->first();

            abort_unless($offer, 404);
            if (strtoupper((string) $offer->status) !== 'PENDING') {
                return;
            }

            $processed = true;
            DB::table('customer_offers')->where('id_offer', $offerId)->update(['status' => 'REJECTED']);

            $order = DB::table('orders')->where('id_offer', $offerId)->first();
            if ($order && in_array(strtoupper((string) $order->status), ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true)) {
                $paid = Schema::hasTable('payments') && DB::table('payments')
                    ->where('id_order', $order->id_order)
                    ->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])
                    ->exists();

                if (! $paid) {
                    DB::table('orders')->where('id_order', $order->id_order)->update([
                        'status' => 'CANCELLED',
                        'updated_at' => now(),
                    ]);
                    if (Schema::hasTable('order_status_histories')) {
                        DB::table('order_status_histories')->insert([
                            'id_order' => $order->id_order,
                            'status' => 'CANCELLED',
                            'notes' => 'Penawaran ditolak oleh mahasiswa sebelum pembayaran berhasil.',
                            'changed_at' => now(),
                        ]);
                    }
                }
            }

            $clientUserId = Schema::hasTable('clients')
                ? DB::table('clients')->where('id_client', $offer->id_client)->value('id_user')
                : null;
            $this->createUserNotification(
                $clientUserId ? (int) $clientUserId : null,
                'Penawaran ditolak mahasiswa',
                'Mahasiswa menolak penawaran "'.$offer->title.'".',
                'STUDENT_REJECTED_OFFER'
            );
        });

        if (! $processed) {
            $this->setNotice('Penawaran ini sudah diproses.', 'error');
            return;
        }

        $this->loadPendingOffers();
        $this->loadStudentOrders();
        $this->setNotice('Penawaran ditolak. Status penawaran telah diperbarui.', 'success');
    }

    public function openLegacyOrderChat(int $orderId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $conversationId = app(\App\Services\MarketplaceOrderChatService::class)
            ->ensureLegacyOrderConversation($orderId, (int) $student->id_user);

        session()->put('polar.student.selected_conversation', $conversationId);
        $this->redirectRoute('student.messages', navigate: true);
    }

    public function openMarketplaceOrderChat(int $marketplaceOrderId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $conversationId = app(\App\Services\MarketplaceOrderChatService::class)
            ->ensureConversation($marketplaceOrderId, (int) $student->id_user);

        session()->put('polar.student.selected_conversation', $conversationId);
        $this->redirectRoute('student.messages', navigate: true);
    }

    private function loadPendingOffers(): void
    {
        $student = $this->currentStudent();
        $this->pendingOffers = [];

        if ($student && Schema::hasTable('customer_offers') && Schema::hasTable('clients')) {
            $this->pendingOffers = DB::table('customer_offers as offer')
                ->join('clients as c', 'c.id_client', '=', 'offer.id_client')
                ->where('offer.id_student', (string) $student->id_student)
                ->where('offer.status', 'PENDING')
                ->orderByDesc('offer.created_at')
                ->get([
                    'offer.id_offer', 'offer.title', 'offer.description', 'offer.price', 'offer.deadline',
                    'offer.created_at', 'c.client_name',
                ])
                ->map(fn ($row) => (array) $row)
                ->all();
        }

        $marketplaceRequests = count(array_filter($this->studentOrders, fn (array $row) =>
            ! empty($row['is_marketplace']) && ! empty($row['is_seller'])
            && strtoupper((string) ($row['status'] ?? '')) === 'REQUESTED'
        ));
        $otherAttention = count(array_filter($this->studentOrders, function (array $row): bool {
            $status = strtoupper((string) ($row['status'] ?? ''));
            if (! empty($row['is_marketplace'])) {
                // Seller must respond to revision requests; student buyers must review deliveries.
                return (! empty($row['is_seller']) && $status === 'REVISION_REQUESTED')
                    || (! empty($row['is_buyer']) && $status === 'SUBMITTED_FOR_REVIEW');
            }
            return in_array($status, ['REVISION', 'REVISION_REQUESTED', 'WAITING_CONFIRMATION'], true);
        }));

        $this->attentionCount = count($this->pendingOffers) + $marketplaceRequests + $otherAttention;
    }

    private function loadTransactions(): void
    {
        $student = $this->currentStudent();
        if (! $student) {
            $this->transactions = [];
            return;
        }

        $transactions = collect();

        // Legacy payments/orders.
        if (Schema::hasTable('payments') && Schema::hasTable('orders')) {
            $query = DB::table('payments as p')
                ->join('orders as o', 'o.id_order', '=', 'p.id_order')
                ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                ->where('o.id_student', (string) $student->id_student)
                ->orderByDesc('p.id_payment');

            $paymentSelects = [
                'p.id_payment', 'p.id_order', 'p.status',
                DB::raw("COALESCE(offer.title, gig.title, CONCAT('Pesanan #', o.id_order)) AS order_title"),
            ];
            foreach (['amount', 'payment_method', 'gateway_transaction_id', 'paid_at', 'created_at'] as $optionalColumn) {
                $paymentSelects[] = Schema::hasColumn('payments', $optionalColumn)
                    ? 'p.'.$optionalColumn
                    : DB::raw('NULL AS '.$optionalColumn);
            }
            $legacyRows = $query->get($paymentSelects)->map(function ($row): array {
                return array_merge((array) $row, [
                    'is_marketplace' => false,
                    'transaction_key' => 'legacy-'.(string) $row->id_payment,
                    'order_code' => null,
                    'order_status' => null,
                    'payout_status' => null,
                    'payout_reference' => null,
                    'payout_paid_at' => null,
                    'gateway_order_id' => null,
                ]);
            });
            $transactions = $transactions->concat($legacyRows);
        }

        // Marketplace payments belong to marketplace orders, not the legacy orders/payments tables.
        if (Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasTable('student_freelance_marketplace_payments')
            && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            $query = DB::table('student_freelance_marketplace_payments as mp')
                ->join('student_freelance_marketplace_orders as mo', 'mo.id_marketplace_order', '=', 'mp.marketplace_order_id')
                ->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'mo.buyer_student_id')
                ->leftJoin('users as buyer_student_user', 'buyer_student_user.id_user', '=', 'buyer_student.id_user')
                ->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'mo.buyer_company_id')
                ->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'mo.buyer_client_id')
                ->leftJoin('students as seller_student', 'seller_student.id_student', '=', 'mo.seller_student_id')
                ->leftJoin('users as seller_user', 'seller_user.id_user', '=', 'seller_student.id_user')
                ->where(function ($where) use ($student): void {
                    $where->where('mo.seller_student_id', (string) $student->id_student)
                        ->orWhere(function ($buyerWhere) use ($student): void {
                            $buyerWhere->where('mo.buyer_type', 'STUDENT')
                                ->where('mo.buyer_student_id', (string) $student->id_student);
                        });
                });

            $latestGatewayTransactionId = Schema::hasTable('student_freelance_marketplace_gateway_transactions')
                ? DB::table('student_freelance_marketplace_gateway_transactions as g')
                    ->select('g.transaction_id')->whereColumn('g.marketplace_payment_id', 'mp.id_marketplace_payment')
                    ->orderByDesc('g.id_marketplace_gateway')->limit(1)
                : null;
            $latestGatewayOrderId = Schema::hasTable('student_freelance_marketplace_gateway_transactions')
                ? DB::table('student_freelance_marketplace_gateway_transactions as g')
                    ->select('g.gateway_order_id')->whereColumn('g.marketplace_payment_id', 'mp.id_marketplace_payment')
                    ->orderByDesc('g.id_marketplace_gateway')->limit(1)
                : null;
            $latestGatewayPaymentType = Schema::hasTable('student_freelance_marketplace_gateway_transactions')
                ? DB::table('student_freelance_marketplace_gateway_transactions as g')
                    ->select('g.payment_type')->whereColumn('g.marketplace_payment_id', 'mp.id_marketplace_payment')
                    ->orderByDesc('g.id_marketplace_gateway')->limit(1)
                : null;
            $latestPayoutStatus = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.payout_status')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;
            $latestPayoutReference = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.provider_reference')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;
            $latestPayoutPaidAt = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.paid_at')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;

            $query->select([
                'mp.id_marketplace_payment', 'mp.amount', 'mp.status', 'mp.payment_method', 'mp.gateway_transaction_id',
                'mp.paid_at', 'mp.created_at', 'mo.id_marketplace_order', 'mo.order_code', 'mo.service_title as order_title',
                'mo.status as order_status', 'mo.seller_student_id', 'mo.buyer_type', 'mo.buyer_student_id',
                'mo.buyer_company_id', 'mo.buyer_client_id', 'buyer_student.name as buyer_student_name',
                'buyer_student_user.full_name as buyer_student_full_name', 'buyer_company.company_name as buyer_company_name',
                'buyer_client.client_name as buyer_client_name', 'seller_student.name as seller_student_name',
                'seller_user.full_name as seller_full_name',
            ]);
            if ($latestGatewayTransactionId) $query->selectSub($latestGatewayTransactionId, 'latest_gateway_transaction_id');
            else $query->addSelect(DB::raw('NULL AS latest_gateway_transaction_id'));
            if ($latestGatewayOrderId) $query->selectSub($latestGatewayOrderId, 'gateway_order_id');
            else $query->addSelect(DB::raw('NULL AS gateway_order_id'));
            if ($latestGatewayPaymentType) $query->selectSub($latestGatewayPaymentType, 'gateway_payment_type');
            else $query->addSelect(DB::raw('NULL AS gateway_payment_type'));
            if ($latestPayoutStatus) $query->selectSub($latestPayoutStatus, 'payout_status');
            else $query->addSelect(DB::raw('NULL AS payout_status'));
            if ($latestPayoutReference) $query->selectSub($latestPayoutReference, 'payout_reference');
            else $query->addSelect(DB::raw('NULL AS payout_reference'));
            if ($latestPayoutPaidAt) $query->selectSub($latestPayoutPaidAt, 'payout_paid_at');
            else $query->addSelect(DB::raw('NULL AS payout_paid_at'));

            $marketRows = $query->orderByDesc('mp.id_marketplace_payment')->get()->map(function ($row) use ($student): array {
                $paymentStatus = strtoupper((string) $row->status);
                $rawOrderStatus = strtoupper((string) $row->order_status);
                $effectiveOrderStatus = in_array($rawOrderStatus, ['WAITING_PAYMENT', 'PENDING_PAYMENT'], true)
                    && in_array($paymentStatus, ['PAID', 'SUCCESS', 'SETTLEMENT'], true)
                    ? 'IN_PROGRESS'
                    : $rawOrderStatus;
                $reference = $row->gateway_transaction_id ?: ($row->latest_gateway_transaction_id ?: $row->gateway_order_id);
                $isSeller = (string) $row->seller_student_id === (string) $student->id_student;
                $counterpartyName = $isSeller
                    ? match (strtoupper((string) $row->buyer_type)) {
                        'COMPANY' => (string) ($row->buyer_company_name ?: 'Perusahaan POLAR'),
                        'CLIENT' => (string) ($row->buyer_client_name ?: 'Klien POLAR'),
                        default => (string) ($row->buyer_student_name ?: $row->buyer_student_full_name ?: 'Mahasiswa POLAR'),
                    }
                    : (string) ($row->seller_student_name ?: $row->seller_full_name ?: 'Mahasiswa penyedia jasa');
                return [
                    'id_payment' => 'FM-'.$row->id_marketplace_payment,
                    'id_order' => (int) $row->id_marketplace_order,
                    'status' => $paymentStatus,
                    'order_title' => (string) $row->order_title,
                    'amount' => (float) $row->amount,
                    'payment_method' => $row->gateway_payment_type ?: $row->payment_method ?: 'MIDTRANS_SNAP',
                    'gateway_transaction_id' => $reference,
                    'paid_at' => $row->paid_at,
                    'created_at' => $row->created_at,
                    'is_marketplace' => true,
                    'is_seller' => $isSeller,
                    'is_buyer' => ! $isSeller,
                    'counterparty_label' => $isSeller ? 'Pemesan' : 'Penyedia jasa',
                    'counterparty_name' => $counterpartyName,
                    'transaction_key' => 'marketplace-'.(string) $row->id_marketplace_payment,
                    'order_code' => (string) $row->order_code,
                    'order_status' => $effectiveOrderStatus,
                    'payout_status' => $isSeller ? $row->payout_status : null,
                    'payout_reference' => $isSeller ? $row->payout_reference : null,
                    'payout_paid_at' => $isSeller ? $row->payout_paid_at : null,
                    'gateway_order_id' => $row->gateway_order_id,
                ];
            });
            $transactions = $transactions->concat($marketRows);
        }

        $this->transactions = $transactions
            ->sortByDesc(fn (array $row) => (string) ($row['paid_at'] ?? $row['created_at'] ?? ''))
            ->values()->all();
    }

    /**
     * Download a real PDF report using only PHP/Laravel (no DomPDF package required).
     * Rows are re-read from the database and scoped to the authenticated student's orders.
     */
    public function downloadTransactionReport(): StreamedResponse
    {
        $student = $this->currentStudent();
        abort_unless($student, 403, 'Akun mahasiswa tidak ditemukan.');

        $this->loadTransactions();
        $rows = collect($this->transactions);
        $user = DB::table('users')->where('id_user', $student->id_user)->first();
        $studentName = (string) (($user->full_name ?? null) ?: ($student->name ?? 'Mahasiswa POLAR'));
        $studentNumber = (string) ($student->student_number ?? '-');

        $lines = [
            'Nama mahasiswa : '.$studentName,
            'NPM            : '.$studentNumber,
            'Tanggal cetak : '.now()->format('d-m-Y H:i').' WIB',
            'Jumlah catatan : '.$rows->count().' transaksi',
            '',
            'RINCIAN TRANSAKSI',
            str_repeat('-', 78),
        ];

        if ($rows->isEmpty()) {
            $lines[] = 'Belum ada transaksi pembayaran yang tercatat untuk akun mahasiswa ini.';
        } else {
            foreach ($rows as $row) {
                $date = $row['paid_at'] ?? $row['created_at'] ?? null;
                $dateLabel = $date ? \Illuminate\Support\Carbon::parse($date)->format('d-m-Y H:i').' WIB' : 'Belum tercatat';
                $orderLabel = ! empty($row['is_marketplace']) ? ($row['order_code'] ?? 'Marketplace') : ('#'.($row['id_order'] ?? '-'));
                $lines[] = 'Order '.$orderLabel.' - '.($row['order_title'] ?? 'Pesanan POLAR');
                $lines[] = 'Waktu      : '.$dateLabel;
                $lines[] = 'Nominal    : Rp '.number_format((float) ($row['amount'] ?? 0), 0, ',', '.');
                $lines[] = 'Metode     : '.($row['payment_method'] ?: 'Belum dicatat');
                $lines[] = 'Status     : '.strtoupper((string) ($row['status'] ?: 'UNKNOWN'));
                $lines[] = 'Referensi  : '.($row['gateway_transaction_id'] ?: 'Belum ada referensi gateway');
                if (! empty($row['is_marketplace'])) {
                    $lines[] = ($row['counterparty_label'] ?? 'Pihak terkait').': '.($row['counterparty_name'] ?? '-');
                    $lines[] = 'Status kerja: '.($row['order_status'] ?? '-');
                    $lines[] = 'Pencairan  : '.($row['payout_status'] ?? 'BELUM ADA CATATAN');
                    if (! empty($row['payout_reference'])) $lines[] = 'Ref transfer: '.$row['payout_reference'];
                }
                $lines[] = str_repeat('-', 78);
            }
        }

        $pdf = $this->buildTransactionReportPdf($lines);
        $fileName = 'POLAR-Rekap-Transaksi-'.$studentNumber.'-'.now()->format('Ymd-His').'.pdf';

        return response()->streamDownload(
            static function () use ($pdf): void { echo $pdf; },
            $fileName,
            ['Content-Type' => 'application/pdf']
        );
    }

    /** Build a small valid PDF with built-in Helvetica; keeps this feature dependency-free. */
    private function buildTransactionReportPdf(array $lines): string
    {
        $wrapped = [];
        foreach ($lines as $line) {
            $line = (string) $line;
            $converted = function_exists('iconv')
                ? iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $line)
                : $line;
            $converted = $converted === false ? $line : $converted;
            $parts = wordwrap($converted, 88, "\n", true);
            foreach (explode("\n", $parts) as $part) {
                $wrapped[] = $part;
            }
        }

        $pages = array_chunk($wrapped, 48);
        if ($pages === []) {
            $pages = [[]];
        }

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
        ];
        $fontId = 3 + (count($pages) * 2);
        $pageRefs = [];

        foreach ($pages as $index => $pageLines) {
            $pageId = 3 + ($index * 2);
            $contentId = $pageId + 1;
            $pageRefs[] = $pageId.' 0 R';

            $stream = "BT /F1 15 Tf 48 800 Td (POLAR - REKAP TRANSAKSI KEUANGAN) Tj ET\n";
            $stream .= "BT /F1 9 Tf 48 783 Td (Portal Karier POLINELA) Tj ET\n";
            $y = 758;
            foreach ($pageLines as $line) {
                $safe = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ''], $line);
                $stream .= 'BT /F1 9 Tf 48 '.$y.' Td ('.$safe.") Tj ET\n";
                $y -= 14;
            }
            $stream .= 'BT /F1 8 Tf 48 32 Td (Dicetak dari POLAR - '.now()->format('d-m-Y H:i').' WIB) Tj ET' . "\n";

            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 '.$fontId.' 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
        }

        $objects[2] = '<< /Type /Pages /Count '.count($pageRefs).' /Kids ['.implode(' ', $pageRefs).'] >>';
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        $maxObjectId = max(array_keys($objects));
        for ($objectId = 1; $objectId <= $maxObjectId; $objectId++) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= $objectId." 0 obj\n".($objects[$objectId] ?? 'null')."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".($maxObjectId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($objectId = 1; $objectId <= $maxObjectId; $objectId++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$objectId]);
        }
        $pdf .= "trailer\n<< /Size ".($maxObjectId + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private function createUserNotification(?int $userId, string $title, string $message, string $type): void
    {
        if (! $userId || ! Schema::hasTable('notifications')) {
            return;
        }

        $required = ['id_user', 'title', 'message', 'type', 'is_read', 'created_at'];
        foreach ($required as $column) {
            if (! Schema::hasColumn('notifications', $column)) return;
        }

        DB::table('notifications')->insert([
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => 0,
            'created_at' => now(),
        ]);
    }

    // ------------------------- Payout bank / e-wallet accounts -------------------------

    public function openPayoutForm(string $type = 'BANK'): void
    {
        $this->payoutAccountType = in_array($type, ['BANK', 'EWALLET'], true) ? $type : 'BANK';
        $this->payoutProvider = $this->payoutAccountType === 'BANK' ? 'BNI' : 'GoPay';
        $this->payoutAccountHolder = $this->fullName;
        $this->payoutAccountNumber = '';
        $this->payoutProof = null;
        $this->payoutFormOpen = true;
        $this->walletTab = 'add';
        $this->resetValidation();
    }

    public function updatedPayoutAccountType(string $value): void
    {
        $this->payoutProvider = $value === 'EWALLET' ? 'GoPay' : 'BNI';
        $this->resetValidation('payoutProvider');
    }

    public function closePayoutForm(): void
    {
        $this->payoutFormOpen = false;
        $this->payoutAccountNumber = '';
        $this->payoutProof = null;
        $this->walletTab = 'accounts';
        $this->resetValidation();
    }

    public function savePayoutAccount(): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);
        if (! Schema::hasTable('student_payout_accounts')) {
            $this->setNotice('Tabel student_payout_accounts belum tersedia. Jalankan migrasi pengelolaan rekening terlebih dahulu.', 'error');
            return;
        }

        $providers = $this->payoutAccountType === 'BANK'
            ? 'BNI,BRI,Mandiri,BCA,BSI,BTN,OTHER'
            : 'GoPay,ShopeePay,DANA,OVO,LinkAja';
        $validated = $this->validate([
            'payoutAccountType' => ['required', 'in:BANK,EWALLET'],
            'payoutProvider' => ['required', 'in:'.$providers],
            'payoutAccountHolder' => ['required', 'string', 'min:3', 'max:120'],
            'payoutAccountNumber' => ['required', 'string', 'min:8', 'max:32', 'regex:/^\+?[0-9][0-9\s-]{6,30}$/'],
            'payoutProof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'payoutAccountNumber.regex' => 'Nomor rekening atau nomor HP e-wallet tidak valid.',
            'payoutProof.mimes' => 'Bukti rekening harus JPG, PNG, atau PDF.',
            'payoutProof.max' => 'Ukuran bukti rekening maksimal 5 MB.',
        ]);

        $normalized = preg_replace('/\s+|-/', '', $validated['payoutAccountNumber']);
        $proofPath = null;
        try {
            $proofPath = $this->payoutProof?->store('student-payout-accounts/'.$student->id_student, 'local');

            DB::transaction(function () use ($student, $validated, $normalized, $proofPath): void {
                DB::table('student_payout_accounts')
                    ->where('id_student', (string) $student->id_student)
                    ->update(['is_primary' => 0, 'updated_at' => now()]);

                $accountId = DB::table('student_payout_accounts')->insertGetId([
                    'id_student' => (string) $student->id_student,
                    'account_type' => $validated['payoutAccountType'],
                    'provider_name' => $validated['payoutProvider'],
                    'account_holder' => trim($validated['payoutAccountHolder']),
                    'account_number_encrypted' => Crypt::encryptString($normalized),
                    'account_last4' => substr($normalized, -4),
                    'proof_path' => $proofPath,
                    'verification_status' => 'VERIFIED',
                    'is_primary' => 1,
                    'review_note' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if (Schema::hasTable('student_freelance_marketplace_payouts')) {
                    $payoutUpdates = [
                        'payout_account_id' => $accountId,
                        'payout_status' => 'READY_FOR_PAYOUT',
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('student_freelance_marketplace_payouts', 'holding_status')) {
                        $payoutUpdates['holding_status'] = 'RELEASE_READY';
                    }
                    DB::table('student_freelance_marketplace_payouts')
                        ->where('seller_student_id', (string) $student->id_student)
                        ->whereIn('payout_status', ['WAITING_STUDENT_ACCOUNT', 'READY_FOR_PAYOUT'])
                        ->update(['payout_account_id' => $accountId, 'updated_at' => now()]);

                    DB::table('student_freelance_marketplace_payouts')
                        ->where('seller_student_id', (string) $student->id_student)
                        ->where('payout_status', 'WAITING_STUDENT_ACCOUNT')
                        ->update($payoutUpdates);
                }
            });

            $this->closePayoutForm();
            $this->loadWalletAccounts();
            $this->walletTab = 'accounts';
            $this->setNotice('Rekening berhasil disimpan, langsung aktif, dan menjadi rekening utama untuk pencairan.', 'success');
        } catch (Throwable $exception) {
            if ($proofPath) Storage::disk('local')->delete($proofPath);
            report($exception);
            $this->setNotice('Rekening gagal disimpan. Periksa tabel student_payout_accounts dan log Laravel.', 'error');
        }
    }

    public function setWalletTab(string $tab): void
    {
        if ($tab === 'add') {
            $this->openPayoutForm('BANK');
            return;
        }

        if (in_array($tab, ['accounts', 'verification'], true)) {
            $this->walletTab = 'accounts';
            $this->payoutFormOpen = false;
            $this->loadWalletAccounts();
        }
    }

    public function makePrimaryPayoutAccount(int $accountId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $account = DB::table('student_payout_accounts')
            ->where('id_payout_account', $accountId)
            ->where('id_student', (string) $student->id_student)
            ->first();
        abort_unless($account, 404);
        abort_unless($account->verification_status === 'VERIFIED', 409, 'Rekening tidak aktif. Hapus lalu daftarkan ulang rekening yang benar.');

        DB::transaction(function () use ($student, $accountId): void {
            DB::table('student_payout_accounts')
                ->where('id_student', (string) $student->id_student)
                ->update(['is_primary' => 0, 'updated_at' => now()]);
            DB::table('student_payout_accounts')
                ->where('id_payout_account', $accountId)
                ->where('id_student', (string) $student->id_student)
                ->update(['is_primary' => 1, 'updated_at' => now()]);

            if (Schema::hasTable('student_freelance_marketplace_payouts')) {
                $payoutUpdates = [
                    'payout_account_id' => $accountId,
                    'payout_status' => 'READY_FOR_PAYOUT',
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('student_freelance_marketplace_payouts', 'holding_status')) {
                    $payoutUpdates['holding_status'] = 'RELEASE_READY';
                }
                DB::table('student_freelance_marketplace_payouts')
                    ->where('seller_student_id', (string) $student->id_student)
                    ->whereIn('payout_status', ['WAITING_STUDENT_ACCOUNT', 'READY_FOR_PAYOUT'])
                    ->update(['payout_account_id' => $accountId, 'updated_at' => now()]);

                DB::table('student_freelance_marketplace_payouts')
                    ->where('seller_student_id', (string) $student->id_student)
                    ->where('payout_status', 'WAITING_STUDENT_ACCOUNT')
                    ->update($payoutUpdates);
            }
        });

        $this->loadWalletAccounts();
        $this->setNotice('Rekening utama pencairan berhasil diperbarui.', 'success');
    }

    public function deletePayoutAccount(int $accountId): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);
        $account = DB::table('student_payout_accounts')
            ->where('id_payout_account', $accountId)
            ->where('id_student', (string) $student->id_student)
            ->first();
        abort_unless($account, 404);
        abort_unless(! $account->is_primary, 403, 'Pilih rekening lain sebagai rekening utama sebelum menghapus rekening ini.');
        if (Schema::hasTable('student_freelance_marketplace_payouts')) {
            $usedInPayoutHistory = DB::table('student_freelance_marketplace_payouts')
                ->where('payout_account_id', $accountId)
                ->exists();
            abort_unless(! $usedInPayoutHistory, 409, 'Rekening sudah tercatat pada riwayat pencairan dan tidak dapat dihapus.');
        }

        DB::table('student_payout_accounts')->where('id_payout_account', $accountId)->delete();
        if ($account->proof_path) Storage::disk('local')->delete($account->proof_path);
        $this->loadWalletAccounts();
        $this->setNotice('Data rekening berhasil dihapus.', 'success');
    }

    public function downloadPayoutProof(int $accountId): ?StreamedResponse
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);
        $account = DB::table('student_payout_accounts')
            ->where('id_payout_account', $accountId)
            ->where('id_student', (string) $student->id_student)
            ->first();
        abort_unless($account && $account->proof_path, 404);
        abort_unless(Storage::disk('local')->exists($account->proof_path), 404);

        return Storage::disk('local')->download($account->proof_path);
    }

    private function loadMarketplaceBalance(): void
    {
        $student = $this->currentStudent();
        if (! $student || ! Schema::hasTable('student_freelance_marketplace_payouts')) {
            $this->escrowBalanceLabel = 'Belum tersedia';
            return;
        }

        $amount = (float) DB::table('student_freelance_marketplace_payouts')
            ->where('seller_student_id', (string) $student->id_student)
            ->whereIn('payout_status', ['AWAITING_BUYER_COMPLETION', 'WAITING_STUDENT_ACCOUNT', 'READY_FOR_PAYOUT'])
            ->sum('net_amount');

        $this->escrowBalanceLabel = 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function loadWalletAccounts(): void
    {
        $student = $this->currentStudent();
        if (! $student || ! Schema::hasTable('student_payout_accounts')) {
            $this->walletAccounts = [];
            return;
        }

        $this->walletAccounts = DB::table('student_payout_accounts')
            ->where('id_student', (string) $student->id_student)
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get([
                'id_payout_account', 'account_type', 'provider_name', 'account_holder',
                'account_last4', 'proof_path', 'verification_status', 'is_primary', 'review_note', 'created_at',
            ])
            ->map(function ($row): array {
                $data = (array) $row;
                $data['masked_account'] = '•••• '.($row->account_last4 ?: '----');
                return $data;
            })
            ->all();
    }

    public function orderStatusLabel(string $status, bool $asBuyer = false): string
    {
        return match (strtoupper($status)) {
            'REQUESTED' => $asBuyer ? 'Menunggu Respons Penyedia Jasa' : 'Menunggu Respons Mahasiswa',
            'WAITING_PAYMENT', 'PENDING_PAYMENT' => 'Menunggu Pembayaran',
            'WAITING_CONFIRMATION' => 'Menunggu Konfirmasi',
            'IN_PROGRESS', 'ACTIVE', 'PROCESSING' => 'Proses Pengerjaan',
            'SUBMITTED_FOR_REVIEW' => 'Menunggu Persetujuan Pemesan',
            'REVISION', 'REVISION_REQUESTED' => 'Perlu Revisi',
            'COMPLETED', 'FINISHED' => 'Selesai',
            'CANCELLED', 'REJECTED', 'DECLINED' => 'Ditolak / Dibatalkan',
            default => str_replace('_', ' ', ucfirst(strtolower($status))),
        };
    }

    public function orderStatusPill(string $status): string
    {
        return match (strtoupper($status)) {
            'IN_PROGRESS', 'ACTIVE', 'PROCESSING', 'SUBMITTED_FOR_REVIEW', 'COMPLETED', 'FINISHED' => 'pill-teal',
            'REVISION', 'REVISION_REQUESTED', 'REQUESTED', 'WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT' => 'pill-orange',
            default => 'pill-blue',
        };
    }

    private function loadStudentOrders(): void
    {
        $student = $this->currentStudent();
        if (! $student) {
            $this->studentOrders = [];
            return;
        }

        $orders = collect();

        // Legacy client orders remain supported.
        if (Schema::hasTable('orders')) {
            $query = DB::table('orders as o')
                ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                ->leftJoin('clients as c', 'c.id_client', '=', 'o.id_client')
                ->where('o.id_student', (string) $student->id_student)
                ->orderByDesc('o.created_at');

            if (Schema::hasTable('order_project_progress')) {
                $query->leftJoin('order_project_progress as progress', 'progress.id_order', '=', 'o.id_order')
                    ->addSelect('progress.progress_percent', 'progress.current_stage', 'progress.total_stages', 'progress.progress_note');
            } else {
                $query->addSelect(DB::raw('0 AS progress_percent'), DB::raw('NULL AS current_stage'), DB::raw('NULL AS total_stages'), DB::raw('NULL AS progress_note'));
            }

            $latestPaymentStatus = Schema::hasTable('payments')
                ? DB::table('payments as p')->select('p.status')->whereColumn('p.id_order', 'o.id_order')->orderByDesc('p.id_payment')->limit(1)
                : null;
            $latestPaymentDate = Schema::hasTable('payments') && Schema::hasColumn('payments', 'paid_at')
                ? DB::table('payments as p')->select('p.paid_at')->whereColumn('p.id_order', 'o.id_order')->whereNotNull('p.paid_at')->orderByDesc('p.id_payment')->limit(1)
                : null;

            $selects = [
                'o.id_order', 'o.status', 'o.price', 'o.deadline', 'o.created_at', 'o.updated_at', 'c.client_name',
                DB::raw("COALESCE(offer.title, gig.title, CONCAT('Pesanan #', o.id_order)) AS title"),
            ];
            if ($latestPaymentStatus) $query->selectSub($latestPaymentStatus, 'payment_status');
            else $query->addSelect(DB::raw('NULL AS payment_status'));
            if ($latestPaymentDate) $query->selectSub($latestPaymentDate, 'paid_at');
            else $query->addSelect(DB::raw('NULL AS paid_at'));

            $legacyRows = $query->addSelect($selects)->get()->map(function ($row): array {
                return array_merge((array) $row, [
                    'is_marketplace' => false,
                    'marketplace_order_id' => null,
                    'order_code' => null,
                    'payout_status' => null,
                    'payout_reference' => null,
                    'payout_paid_at' => null,
                    'gateway_reference' => null,
                ]);
            });
            $orders = $orders->concat($legacyRows);
        }

        // Marketplace freelance orders are stored separately from legacy orders.
        if (Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasTable('student_freelance_marketplace_payments')
            && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            $query = DB::table('student_freelance_marketplace_orders as mo')
                ->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'mo.buyer_student_id')
                ->leftJoin('users as buyer_student_user', 'buyer_student_user.id_user', '=', 'buyer_student.id_user')
                ->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'mo.buyer_company_id')
                ->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'mo.buyer_client_id')
                ->leftJoin('students as seller_student', 'seller_student.id_student', '=', 'mo.seller_student_id')
                ->leftJoin('users as seller_user', 'seller_user.id_user', '=', 'seller_student.id_user')
                ->where(function ($where) use ($student): void {
                    $where->where('mo.seller_student_id', (string) $student->id_student)
                        ->orWhere(function ($buyerWhere) use ($student): void {
                            $buyerWhere->where('mo.buyer_type', 'STUDENT')
                                ->where('mo.buyer_student_id', (string) $student->id_student);
                        });
                });

            $latestPaymentStatus = DB::table('student_freelance_marketplace_payments as mp')
                ->select('mp.status')
                ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')
                ->orderByDesc('mp.id_marketplace_payment')->limit(1);
            $latestPaymentDate = DB::table('student_freelance_marketplace_payments as mp')
                ->select('mp.paid_at')
                ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')
                ->whereNotNull('mp.paid_at')
                ->orderByDesc('mp.id_marketplace_payment')->limit(1);
            $latestGatewayReference = Schema::hasTable('student_freelance_marketplace_gateway_transactions')
                ? DB::table('student_freelance_marketplace_gateway_transactions as g')
                    ->selectRaw('COALESCE(g.transaction_id, g.gateway_order_id)')
                    ->join('student_freelance_marketplace_payments as mp', 'mp.id_marketplace_payment', '=', 'g.marketplace_payment_id')
                    ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')
                    ->orderByDesc('g.id_marketplace_gateway')->limit(1)
                : null;
            $latestPayoutStatus = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.payout_status')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;
            $latestPayoutReference = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.provider_reference')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;
            $latestPayoutPaidAt = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.paid_at')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;

            $query->select([
                'mo.id_marketplace_order', 'mo.order_code', 'mo.buyer_type', 'mo.status', 'mo.amount',
                'mo.service_title', 'mo.deadline', 'mo.created_at', 'mo.updated_at', 'mo.paid_at',
                'mo.revision_message', 'mo.revision_count_used', 'mo.revision_limit', 'mo.seller_student_id',
                'mo.buyer_student_id', 'seller_student.name as seller_student_name',
                'seller_user.full_name as seller_full_name',
                'buyer_student.name as buyer_student_name', 'buyer_student_user.full_name as buyer_student_full_name',
                'buyer_company.company_name as buyer_company_name', 'buyer_client.client_name as buyer_client_name',
            ])->selectSub($latestPaymentStatus, 'payment_status')->selectSub($latestPaymentDate, 'paid_at_latest');

            if ($latestGatewayReference) $query->selectSub($latestGatewayReference, 'gateway_reference');
            else $query->addSelect(DB::raw('NULL AS gateway_reference'));
            if ($latestPayoutStatus) $query->selectSub($latestPayoutStatus, 'payout_status');
            else $query->addSelect(DB::raw('NULL AS payout_status'));
            if ($latestPayoutReference) $query->selectSub($latestPayoutReference, 'payout_reference');
            else $query->addSelect(DB::raw('NULL AS payout_reference'));
            if ($latestPayoutPaidAt) $query->selectSub($latestPayoutPaidAt, 'payout_paid_at');
            else $query->addSelect(DB::raw('NULL AS payout_paid_at'));

            $marketplaceRows = $query->orderByDesc('mo.updated_at')->limit(100)->get()->map(function ($row) use ($student): array {
                $isSeller = (string) $row->seller_student_id === (string) $student->id_student;
                $counterpartyName = $isSeller
                    ? match (strtoupper((string) $row->buyer_type)) {
                        'COMPANY' => (string) ($row->buyer_company_name ?: 'Perusahaan POLAR'),
                        'CLIENT' => (string) ($row->buyer_client_name ?: 'Klien POLAR'),
                        default => (string) ($row->buyer_student_name ?: $row->buyer_student_full_name ?: 'Mahasiswa POLAR'),
                    }
                    : (string) ($row->seller_student_name ?: $row->seller_full_name ?: 'Mahasiswa penyedia jasa');
                $rawOrderStatus = strtoupper((string) $row->status);
                $paymentStatus = strtoupper((string) ($row->payment_status ?? ''));
                // A verified PAID row is authoritative for the student workspace even
                // if an older webhook left the order row at WAITING_PAYMENT.
                $effectiveOrderStatus = in_array($rawOrderStatus, ['WAITING_PAYMENT', 'PENDING_PAYMENT'], true)
                    && in_array($paymentStatus, ['PAID', 'SUCCESS', 'SETTLEMENT'], true)
                    ? 'IN_PROGRESS'
                    : $rawOrderStatus;

                return [
                    'id_order' => null,
                    'status' => $effectiveOrderStatus,
                    'stored_status' => $rawOrderStatus,
                    'price' => (float) $row->amount,
                    'deadline' => $row->deadline,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                    'client_name' => $counterpartyName,
                    'counterparty_label' => $isSeller ? 'Pemesan' : 'Penyedia jasa',
                    'is_seller' => $isSeller,
                    'is_buyer' => ! $isSeller,
                    'title' => (string) $row->service_title,
                    'progress_percent' => null,
                    'current_stage' => null,
                    'total_stages' => null,
                    'progress_note' => null,
                    'payment_status' => $row->payment_status ?: 'NOT_CREATED',
                    'paid_at' => $row->paid_at_latest ?: $row->paid_at,
                    'is_marketplace' => true,
                    'marketplace_order_id' => (int) $row->id_marketplace_order,
                    'order_code' => (string) $row->order_code,
                    'buyer_type' => strtoupper((string) $row->buyer_type),
                    'revision_message' => $row->revision_message,
                    'revision_count_used' => (int) ($row->revision_count_used ?? 0),
                    'revision_limit' => (int) ($row->revision_limit ?? 0),
                    'payout_status' => $isSeller ? $row->payout_status : null,
                    'payout_reference' => $isSeller ? $row->payout_reference : null,
                    'payout_paid_at' => $isSeller ? $row->payout_paid_at : null,
                    'gateway_reference' => $row->gateway_reference,
                ];
            });
            $orders = $orders->concat($marketplaceRows);
        }

        $this->studentOrders = $orders
            ->sortByDesc(fn (array $order) => (string) ($order['updated_at'] ?? $order['created_at'] ?? ''))
            ->values()->all();
    }

    private function currentStudent(): ?object
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);
            $userId = $user->id_user ?? $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $demoEmail = config('polar.demo_student_email', 'demo.student@polar.test');
            $userId = DB::table('users')->where('email', $demoEmail)->value('id_user');
        }

        if (! $userId) return null;

        return DB::table('students')->where('id_user', $userId)->first();
    }

    private function loadProfile(): void
    {
        $student = $this->currentStudent();
        $this->profileReady = false;
        if (! $student) {
            $this->fullName = $this->campusEmail = $this->studentNumber = '';
            $this->programStudy = $this->institution = $this->academicStatus = '';
            $this->semesterLabel = $this->advisorName = '';
            $this->whatsappNumber = $this->industryEmail = $this->domicile = $this->bio = '';
            $this->cvAvailable = false;
            $this->cvFileName = '';
            $this->profilePhotoUrl = '';
            $this->cvStatus = 'Belum diunggah';
            return;
        }

        $user = DB::table('users')->where('id_user', $student->id_user)->first();
        $detail = Schema::hasTable('student_profile_details')
            ? DB::table('student_profile_details')->where('id_student', (string) $student->id_student)->first()
            : null;
        $studentData = (array) $student;

        $this->fullName = (string) (($user->full_name ?? null) ?: ($student->name ?? ''));
        $photoPath = trim((string) ($student->profile_photo ?? ''));
        $this->profilePhotoUrl = StudentProfilePhoto::url($photoPath, $student->id_student) ?? '';
        $this->campusEmail = (string) ($user->email ?? '');
        $this->studentNumber = (string) ($student->student_number ?? '');
        $this->programStudy = $this->firstValue($studentData, ['program_study', 'study_program', 'program_name', 'prodi', 'major']);
        $this->institution = $this->firstValue($studentData, ['institution', 'institution_name', 'university', 'campus_name']) ?: 'Politeknik Negeri Lampung';
        $this->academicStatus = $this->firstValue($studentData, ['academic_status', 'status_akademik', 'student_status']) ?: 'Data akademik tercatat';
        $semester = $this->firstValue($studentData, ['semester', 'current_semester', 'semester_number']);
        $this->semesterLabel = $semester !== '' ? 'Semester '.$semester : $this->firstValue($studentData, ['semester_label']);
        $this->advisorName = $this->firstValue($studentData, ['advisor_name', 'academic_advisor', 'dosen_pa', 'lecturer_name']);
        $this->whatsappNumber = (string) ($detail->whatsapp_number ?? '');
        $this->industryEmail = (string) ($detail->industry_email ?? '');
        $this->domicile = (string) ($detail->domicile ?? '');
        $this->bio = (string) ($detail->bio ?? '');
        $cvDocument = Schema::hasTable('student_documents')
            ? DB::table('student_documents')->where('id_student', (string) $student->id_student)->where('document_type', 'CV')->orderByDesc('updated_at')->first()
            : null;
        $cvPath = trim((string) (($student->cv_url ?? '') ?: ($cvDocument->file_url ?? '')));
        $this->cvAvailable = $cvPath !== '';
        $this->cvFileName = (string) ($cvDocument->file_name ?? ($cvPath !== '' ? basename((string) parse_url($cvPath, PHP_URL_PATH)) : ''));
        $this->cvStatus = match (strtoupper((string) ($cvDocument->verification_status ?? ''))) {
            'VERIFIED', 'APPROVED' => 'Terverifikasi',
            'REJECTED' => 'Perlu diperbarui',
            'PENDING' => 'Menunggu peninjauan',
            'DEMO' => 'Dokumen demo',
            default => $this->cvAvailable ? 'Siap digunakan untuk lamaran' : 'Belum diunggah',
        };
        $this->profileReady = true;
    }

    private function loadFreelanceReputation(): void
    {
        $student = $this->currentStudent();
        $this->freelanceReputation = ['score' => 60, 'completed' => 0, 'active' => 0, 'total' => 0, 'cancelled' => 0, 'rating' => 0, 'reviews' => 0];
        $this->freelanceRecentReviews = [];
        $this->freelanceRecentProjects = [];
        $this->publicFreelancerProfileUrl = '';
        if (! $student || ! Schema::hasTable('student_freelance_marketplace_orders')) return;

        $studentId = (string) $student->id_student;
        $this->publicFreelancerProfileUrl = route('freelancer.public', ['student' => $studentId]);
        $reputation = Schema::hasTable('student_freelance_reputations')
            ? DB::table('student_freelance_reputations')->where('id_student', $studentId)->first()
            : null;
        $this->freelanceReputation = [
            'score' => (float) ($reputation->reputation_score ?? 60),
            'completed' => (int) ($reputation->jobs_completed ?? DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->where('status', 'COMPLETED')->count()),
            'active' => (int) ($reputation->jobs_active ?? DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->whereIn('status', ['IN_PROGRESS','SUBMITTED_FOR_REVIEW','REVISION_REQUESTED','UNDER_REVIEW'])->count()),
            'total' => (int) ($reputation->jobs_total ?? DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->count()),
            'cancelled' => (int) ($reputation->jobs_cancelled ?? DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->where('status', 'CANCELLED')->count()),
            'rating' => (float) ($reputation->average_rating ?? 0),
            'reviews' => (int) ($reputation->review_count ?? 0),
        ];

        if (Schema::hasTable('student_freelance_marketplace_reviews')) {
            $this->freelanceRecentReviews = DB::table('student_freelance_marketplace_reviews as r')
                ->leftJoin('users as u', 'u.id_user', '=', 'r.reviewer_user_id')
                ->leftJoin('student_freelance_marketplace_orders as o', 'o.id_marketplace_order', '=', 'r.marketplace_order_id')
                ->where('r.seller_student_id', $studentId)->where('r.is_visible', 1)
                ->orderByDesc('r.created_at')->limit(5)
                ->get(['r.rating', 'r.comment', 'r.created_at', 'u.full_name', 'o.service_title'])
                ->map(fn ($row): array => (array) $row)->all();
        }
        $this->freelanceRecentProjects = DB::table('student_freelance_marketplace_orders')
            ->where('seller_student_id', $studentId)->where('status', 'COMPLETED')
            ->orderByDesc('completed_at')->limit(5)
            ->get(['order_code', 'service_title', 'amount', 'completed_at'])
            ->map(fn ($row): array => (array) $row)->all();
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') return trim((string) $row[$key]);
        }
        return '';
    }

    private function setNotice(string $message, string $type = 'info'): void
    {
        $this->notice = $message;
        $this->noticeType = $type;
    }

    public function render()
    {
        return view('livewire.student.account')
            ->layout('layouts.student', ['activeMenu' => 'account', 'pageTitle' => 'Menu & Akun']);
    }
}
