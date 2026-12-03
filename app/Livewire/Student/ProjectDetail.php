<?php

namespace App\Livewire\Student;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProjectDetail extends Component
{
    use WithFileUploads;

    public int $orderId;
    public string $activeTab = 'summary';
    public string $repositoryUrl = '';
    public string $repositoryBranch = '';
    public string $postmanUrl = '';
    public string $studentNote = '';
    public $supportingFile = null;
    public $projectCoverImage = null;
    public string $projectCoverCaption = '';
    public bool $projectCoverAvailable = false;
    public ?string $successMessage = null;

    private function studentId(): ?int
    {
        if (Auth::check()) {
            abort_unless((Auth::user()->role ?? null) === 'STUDENT', 403);
            $id = DB::table('students')->where('id_user', Auth::id())->value('id_student');
            return $id ? (int) $id : null;
        }

        if (app()->environment('local')) {
            $id = DB::table('students')
                ->join('users', 'users.id_user', '=', 'students.id_user')
                ->where('users.email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('users.role', 'STUDENT')
                ->value('students.id_student');
            return $id ? (int) $id : null;
        }

        return null;
    }

    private function orderQuery(int $studentId)
    {
        $latestPayment = DB::table('payments as p')
            ->select('p.status')->whereColumn('p.id_order', 'o.id_order')
            ->orderByDesc('p.id_payment')->limit(1);
        $latestPaymentAmount = DB::table('payments as p')
            ->select('p.amount')->whereColumn('p.id_order', 'o.id_order')
            ->orderByDesc('p.id_payment')->limit(1);
        $latestPaidAt = DB::table('payments as p')
            ->select('p.paid_at')->whereColumn('p.id_order', 'o.id_order')
            ->orderByDesc('p.id_payment')->limit(1);

        return DB::table('orders as o')
            ->join('clients as c', 'c.id_client', '=', 'o.id_client')
            ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
            ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
            ->leftJoin('order_project_metadata as meta', 'meta.id_order', '=', 'o.id_order')
            ->where('o.id_order', $this->orderId)
            ->where('o.id_student', $studentId)
            ->select([
                'o.id_order', 'o.id_client', 'o.id_student', 'o.price', 'o.deadline', 'o.status', 'o.created_at', 'o.updated_at',
                'c.client_name', 'c.id_user as client_user_id', 'c.profile_photo as client_profile_photo', 'meta.project_code', 'meta.project_channel', 'meta.client_pic_name', 'meta.client_pic_position',
                'meta.client_organization', 'meta.project_summary', 'meta.escrow_provider', 'meta.escrow_bank_name',
                'meta.escrow_status', 'meta.escrow_amount', 'meta.escrow_percent', 'meta.escrow_locked_at',
                'meta.escrow_released_at', 'meta.payout_bank_name', 'meta.payout_account_masked', 'meta.payout_account_name',
                'meta.bap_number', 'meta.bap_status', 'meta.bap_issued_at', 'meta.platform_fee_amount', 'meta.platform_fee_label',
                'meta.subsidy_amount', 'meta.tax_amount', 'meta.tax_label', 'meta.net_amount', 'meta.conversion_course_code',
                'meta.conversion_course_title', 'meta.conversion_credits', 'meta.conversion_semester', 'meta.conversion_grade',
                'meta.academic_status', 'meta.supervisor_name', 'meta.supervisor_note',
            ])
            ->selectRaw("COALESCE(offer.title, gig.title, 'Proyek freelance') AS project_title")
            ->selectSub($latestPayment, 'payment_status')
            ->selectSub($latestPaymentAmount, 'payment_amount')
            ->selectSub($latestPaidAt, 'paid_at');
    }

    public function mount(int $order): void
    {
        $this->orderId = $order;
        $studentId = $this->studentId();
        abort_unless($studentId, 403, 'Akun mahasiswa tidak ditemukan.');
        $project = $this->orderQuery($studentId)->first();
        abort_unless($project, 404);
        $cover = Schema::hasTable('order_project_cover_media')
            ? DB::table('order_project_cover_media')->where('id_order', $this->orderId)->where('id_student', (string) $studentId)->first()
            : null;
        $this->projectCoverCaption = (string) ($cover->caption ?? '');
        $this->projectCoverAvailable = $cover && $cover->image_path && Storage::disk('local')->exists($cover->image_path);

        $revision = $this->latestRevision();
        $latestSubmission = $this->latestSubmission();
        if ($project->status === 'COMPLETED') {
            $this->activeTab = 'summary';
        } elseif ($project->status === 'REVISION') {
            $this->activeTab = in_array($latestSubmission->submission_status ?? '', ['SUBMITTED', 'REVIEWING'], true)
                ? 'tracking' : 'summary';
        } else {
            $this->activeTab = 'summary';
        }

        if ($latestSubmission) {
            $this->repositoryUrl = (string) ($latestSubmission->repository_url ?? '');
            $this->repositoryBranch = (string) ($latestSubmission->repository_branch ?? '');
            $this->postmanUrl = (string) ($latestSubmission->postman_url ?? '');
        }
        $this->studentNote = '';
    }

    private function latestRevision()
    {
        return DB::table('order_revision_requests')->where('id_order', $this->orderId)
            ->orderByDesc('revision_number')->orderByDesc('id_revision')->first();
    }

    private function latestSubmission()
    {
        return DB::table('order_deliverable_submissions')->where('id_order', $this->orderId)
            ->orderByDesc('version_number')->first();
    }

    public function setTab(string $tab): void
    {
        $allowed = ['summary', 'previous', 'tracking', 'payment'];
        if (! in_array($tab, $allowed, true)) return;

        $studentId = $this->studentId();
        abort_unless($studentId && $this->orderQuery($studentId)->exists(), 404);
        $order = $this->orderQuery($studentId)->first();

        if ($order->status === 'REVISION' && in_array($tab, ['summary', 'previous', 'tracking'], true)) {
            if ($tab === 'tracking' && ! $this->latestSubmission()) return;
            $this->activeTab = $tab;
        } elseif ($order->status === 'COMPLETED' && in_array($tab, ['summary', 'payment'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function updatedProjectCoverImage(): void
    {
        $this->validate([
            'projectCoverImage' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'projectCoverImage.max' => 'Gambar cover proyek maksimal 5 MB.',
            'projectCoverImage.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
        ]);
    }

    public function saveProjectCover(): void
    {
        $studentId = $this->studentId();
        abort_unless($studentId && $this->orderQuery($studentId)->exists(), 403);

        if (! Schema::hasTable('order_project_cover_media')) {
            $this->addError('projectCoverImage', 'Tabel gambar cover proyek belum tersedia. Jalankan SQL tambahan gambar proyek.');
            return;
        }

        $this->validate([
            'projectCoverImage' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'projectCoverCaption' => ['nullable', 'string', 'max:180'],
        ], [
            'projectCoverImage.required' => 'Pilih gambar cover terlebih dahulu.',
            'projectCoverImage.max' => 'Gambar cover proyek maksimal 5 MB.',
            'projectCoverImage.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
        ]);

        $existing = DB::table('order_project_cover_media')
            ->where('id_order', $this->orderId)->where('id_student', (string) $studentId)->first();
        $newPath = $this->projectCoverImage->store('student-project-covers/'.$studentId.'/'.$this->orderId, 'local');

        try {
            DB::table('order_project_cover_media')->updateOrInsert(
                ['id_order' => $this->orderId, 'id_student' => (string) $studentId],
                [
                    'image_path' => $newPath,
                    'caption' => filled($this->projectCoverCaption) ? trim($this->projectCoverCaption) : null,
                    'updated_at' => now(),
                    'created_at' => $existing->created_at ?? now(),
                ]
            );
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            report($exception);
            $this->addError('projectCoverImage', 'Gambar gagal disimpan. Silakan periksa log Laravel.');
            return;
        }

        if ($existing?->image_path && $existing->image_path !== $newPath) {
            Storage::disk('local')->delete($existing->image_path);
        }
        $this->projectCoverImage = null;
        $this->projectCoverAvailable = true;
        $this->successMessage = 'Gambar cover proyek berhasil diperbarui.';
        $this->resetValidation('projectCoverImage');
    }

    public function removeProjectCover(): void
    {
        $studentId = $this->studentId();
        abort_unless($studentId && $this->orderQuery($studentId)->exists(), 403);
        abort_unless(Schema::hasTable('order_project_cover_media'), 404);

        $cover = DB::table('order_project_cover_media')
            ->where('id_order', $this->orderId)->where('id_student', (string) $studentId)->first();
        if (! $cover) return;

        DB::table('order_project_cover_media')->where('id_order', $this->orderId)->where('id_student', (string) $studentId)->delete();
        if ($cover->image_path && str_starts_with($cover->image_path, 'student-project-covers/'.$studentId.'/'.$this->orderId.'/')) {
            Storage::disk('local')->delete($cover->image_path);
        }
        $this->projectCoverAvailable = false;
        $this->projectCoverCaption = '';
        $this->successMessage = 'Gambar cover proyek dihapus.';
    }

    public function toggleChecklistItem(int $itemId): void
    {
        $studentId = $this->studentId();
        abort_unless($studentId && $this->orderQuery($studentId)->where('o.status', 'REVISION')->exists(), 403);
        $revision = $this->latestRevision();
        abort_unless($revision && DB::table('order_revision_checklist')->where('id_revision_item', $itemId)->where('id_revision', $revision->id_revision)->exists(), 404);
        $item = DB::table('order_revision_checklist')->where('id_revision_item', $itemId)->first();
        if ($item->status === 'DONE') return; // verified by client/PIC; student cannot undo verification
        DB::table('order_revision_checklist')->where('id_revision_item', $itemId)->update([
            'status' => $item->status === 'FIXED' ? 'OPEN' : 'FIXED',
            'updated_at' => now(),
        ]);
    }

    public function updatedSupportingFile(): void
    {
        $this->validate([
            'supportingFile' => ['nullable', 'file', 'max:15360', 'mimes:pdf,zip,json,log,txt'],
        ], [
            'supportingFile.max' => 'Ukuran berkas maksimal 15 MB.',
            'supportingFile.mimes' => 'Format berkas harus PDF, ZIP, JSON, LOG, atau TXT.',
        ]);
    }

    public function submitRevision(): void
    {
        $studentId = $this->studentId();
        abort_unless($studentId, 403);
        $order = $this->orderQuery($studentId)->first();
        abort_unless($order && $order->status === 'REVISION', 403, 'Pengajuan revisi hanya tersedia untuk proyek berstatus revisi.');

        $this->validate([
            'repositoryUrl' => ['required', 'url', 'max:255'],
            'repositoryBranch' => ['required', 'string', 'max:160'],
            'postmanUrl' => ['required', 'url', 'max:255'],
            'studentNote' => ['required', 'string', 'min:30', 'max:5000'],
            'supportingFile' => ['nullable', 'file', 'max:15360', 'mimes:pdf,zip,json,log,txt'],
        ], [
            'repositoryUrl.required' => 'Link repository wajib diisi.',
            'postmanUrl.required' => 'Link dokumentasi API/Postman wajib diisi.',
            'studentNote.required' => 'Catatan penjelasan perbaikan wajib diisi.',
            'studentNote.min' => 'Catatan perbaikan minimal 30 karakter.',
        ]);

        $revision = $this->latestRevision();
        if (! $revision) {
            $this->addError('revision', 'Catatan permintaan revisi belum tersedia di database. Hubungi admin atau klien untuk memperbarui permintaan revisi.');
            return;
        }
        if (in_array($revision->status, ['SUBMITTED', 'REVIEWING', 'APPROVED'], true)) {
            $this->addError('revision', 'Versi perbaikan sudah dikirim dan sedang diproses. Tunggu tanggapan klien.');
            return;
        }

        $filePath = null;
        $fileName = null;
        $mimeType = null;
        $fileSize = null;
        if ($this->supportingFile) {
            $filePath = $this->supportingFile->storePublicly('polar/project-revisions/'.$this->orderId, 'public');
            $fileName = $this->supportingFile->getClientOriginalName();
            $mimeType = $this->supportingFile->getMimeType();
            $fileSize = $this->supportingFile->getSize();
        }

        DB::transaction(function () use ($revision, $order, $filePath, $fileName, $mimeType, $fileSize) {
            $now = now();
            $latest = $this->latestSubmission();
            $version = ((int) ($latest->version_number ?? 0)) + 1;
            $submissionId = DB::table('order_deliverable_submissions')->insertGetId([
                'id_order' => $this->orderId,
                'version_number' => $version,
                'submission_title' => 'Pengajuan perbaikan deliverable v'.$version,
                'submission_status' => 'SUBMITTED',
                'repository_url' => trim($this->repositoryUrl),
                'repository_branch' => trim($this->repositoryBranch),
                'postman_url' => trim($this->postmanUrl),
                'student_note' => trim($this->studentNote),
                'submitted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($filePath && $fileName) {
                DB::table('order_deliverable_files')->insert([
                    'id_submission' => $submissionId,
                    'file_label' => 'Laporan unit test / test log',
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'mime_type' => $mimeType,
                    'file_size_bytes' => $fileSize,
                    'verification_status' => 'UPLOADED',
                    'uploaded_at' => $now,
                    'created_at' => $now,
                ]);
            }

            DB::table('order_revision_requests')->where('id_revision', $revision->id_revision)->update([
                'status' => 'SUBMITTED',
                'submitted_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('order_status_histories')->insert([
                'id_order' => $this->orderId,
                'status' => 'REVISION_RESUBMITTED',
                'notes' => 'Mahasiswa mengirim deliverable perbaikan versi v'.$version.' untuk ditinjau kembali oleh klien.',
                'changed_at' => $now,
            ]);

            $clientUserId = DB::table('clients')->where('id_client', $order->id_client)->value('id_user');
            if ($clientUserId) {
                DB::table('notifications')->insert([
                    'id_user' => $clientUserId,
                    'title' => 'Perbaikan deliverable diterima',
                    'message' => 'Mahasiswa mengirim versi perbaikan v'.$version.' untuk proyek '.$order->project_title.'.',
                    'type' => 'PROJECT_REVISION_SUBMITTED',
                    'is_read' => 0,
                    'created_at' => $now,
                ]);
            }
        });

        $this->supportingFile = null;
        $this->successMessage = 'Perbaikan berhasil dikirim dan menunggu peninjauan klien.';
        $this->activeTab = 'tracking';
        $this->resetValidation();
    }

    private function money($amount): string
    {
        return $amount === null ? 'Belum dicatat' : 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    public function render()
    {
        $studentId = $this->studentId();
        abort_unless($studentId, 403);
        $order = $this->orderQuery($studentId)->firstOrFail();
        $meta = DB::table('order_project_metadata')->where('id_order', $this->orderId)->first();
        $projectCover = Schema::hasTable('order_project_cover_media')
            ? DB::table('order_project_cover_media')->where('id_order', $this->orderId)->where('id_student', (string) $studentId)->first()
            : null;
        $projectCoverAvailable = $projectCover && $projectCover->image_path && Storage::disk('local')->exists($projectCover->image_path);
        $savedProjectCoverCaption = (string) ($projectCover->caption ?? '');
        $revision = $this->latestRevision();
        $latestSubmission = $this->latestSubmission();
        $previousSubmissions = DB::table('order_deliverable_submissions')->where('id_order', $this->orderId)
            ->orderByDesc('version_number')->get();
        $submissionFiles = $latestSubmission
            ? DB::table('order_deliverable_files')->where('id_submission', $latestSubmission->id_submission)->orderBy('id_deliverable_file')->get()
            : collect();
        $previousFiles = $previousSubmissions->flatMap(function ($submission) {
            $files = DB::table('order_deliverable_files')->where('id_submission', $submission->id_submission)->get();
            foreach ($files as $file) $file->version_number = $submission->version_number;
            return $files;
        })->values();
        $revisionItems = $revision
            ? DB::table('order_revision_checklist')->where('id_revision', $revision->id_revision)->orderBy('sort_order')->orderBy('id_revision_item')->get()
            : collect();
        $revisionDone = $revisionItems->whereIn('status', ['FIXED', 'DONE'])->count();
        $revisionPercent = $revisionItems->count() ? (int) round(($revisionDone / $revisionItems->count()) * 100) : 0;
        $history = DB::table('order_status_histories')->where('id_order', $this->orderId)->orderBy('changed_at')->orderBy('id_order_history')->get();
        $progress = null;
        if (Schema::hasTable('order_project_progress')) {
            $progress = DB::table('order_project_progress')->where('id_order', $this->orderId)->first([
                'progress_percent', 'current_stage', 'total_stages', 'progress_note',
            ]);
        }
        $progressPercent = max(0, min(100, (int) ($progress->progress_percent ?? 0)));
        $reviews = DB::table('reviews as r')->join('users as u', 'u.id_user', '=', 'r.id_user')
            ->where('r.id_order', $this->orderId)->first(['r.rating', 'r.review', 'r.created_at', 'u.full_name as reviewer_name']);
        $rubrics = DB::table('order_completion_rubrics')->where('id_order', $this->orderId)->orderBy('sort_order')->get();
        $completionDocs = DB::table('order_completion_documents')->where('id_order', $this->orderId)->orderBy('id_completion_document')->get();
        $walletTransactions = DB::table('wallet_transactions as wt')
            ->join('wallets as w', 'w.id_wallet', '=', 'wt.id_wallet')
            ->where('wt.id_order', $this->orderId)->orderBy('wt.created_at')->get([
                'wt.type', 'wt.amount', 'wt.balance_before', 'wt.balance_after', 'wt.description', 'wt.created_at',
            ]);
        $paymentRows = DB::table('payments')->where('id_order', $this->orderId)->orderBy('id_payment')->get();
        $revisionHistory = $revision ? DB::table('order_status_histories')->where('id_order', $this->orderId)
            ->whereIn('status', ['REVISION', 'REVISION_RESUBMITTED', 'IN_PROGRESS', 'COMPLETED'])
            ->orderBy('changed_at')->get() : collect();

        $projectCode = $order->project_code ?: 'PRJ-'.str_pad((string) $order->id_order, 4, '0', STR_PAD_LEFT);
        $amount = $this->money($order->price);
        $escrowStatusLabel = match ($order->escrow_status ?? null) {
            'LOCKED' => 'Terkunci', 'RELEASED' => 'Dana dicairkan', 'DISPUTED' => 'Dalam sengketa',
            'DEMO_LOCKED' => 'Simulasi dana terkunci', 'DEMO_RELEASED' => 'Simulasi dana dicairkan', default => $order->payment_status === 'PAID' ? 'Pembayaran tercatat' : 'Belum ada catatan escrow',
        };
        $escrowAmount = $this->money($order->escrow_amount ?? ($order->escrow_status === 'DEMO_LOCKED' ? null : null));
        $submissionTimeline = $latestSubmission ? collect([
            (object) ['title' => 'Revisi Berhasil Diajukan', 'description' => 'Versi perbaikan telah dikirim melalui POLAR.', 'time' => $latestSubmission->submitted_at, 'done' => true],
            (object) ['title' => 'Peninjauan Teknis & Uji Kode', 'description' => 'Klien meninjau deliverable dan hasil pengujian.', 'time' => $revision?->reviewed_at, 'done' => in_array($latestSubmission->submission_status, ['APPROVED', 'REJECTED'], true)],
            (object) ['title' => 'Persetujuan & Pencairan Escrow', 'description' => 'Tahap berikutnya setelah deliverable disetujui dan diverifikasi.', 'time' => $order->escrow_released_at, 'done' => $order->escrow_status === 'RELEASED'],
        ]) : collect();

        $clientProfileUrl = \App\Support\StakeholderAvatar::profileUrlForUser($order->client_user_id ?? null, 'CLIENT');
        $clientPhotoUrl = \App\Support\ClientProfilePhoto::url($order->client_profile_photo ?? null, $order->id_client);

        return view('livewire.student.project-detail', compact(
            'clientProfileUrl', 'clientPhotoUrl', 'order', 'meta', 'revision', 'latestSubmission', 'previousSubmissions', 'submissionFiles', 'previousFiles',
            'revisionItems', 'revisionDone', 'revisionPercent', 'history', 'reviews', 'rubrics', 'completionDocs',
            'walletTransactions', 'paymentRows', 'revisionHistory', 'progress', 'progressPercent', 'projectCode', 'amount', 'escrowStatusLabel',
            'escrowAmount', 'submissionTimeline', 'projectCover', 'projectCoverAvailable', 'savedProjectCoverCaption'
        ))->layout('layouts.student', ['activeMenu' => 'projects', 'pageTitle' => $order->project_title]);
    }
}
