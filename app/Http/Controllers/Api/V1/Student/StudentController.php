<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    use ApiResponse;

    public function dashboard(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $idStudent = $student?->id_student;

        $portfolioCount = $idStudent ? DB::table('student_portfolios')->where('id_student', $idStudent)->count() : 0;
        $orderCount = $idStudent ? DB::table('student_freelance_marketplace_orders')->where('seller_student_id', (string) $idStudent)->count() : 0;
        $applicationCount = $idStudent ? DB::table('job_applications')->where('id_student', $idStudent)->count() : 0;

        return $this->success([
            'profile' => $student,
            'statistics' => [
                'portfolios' => $portfolioCount,
                'marketplace_orders' => $orderCount,
                'job_applications' => $applicationCount,
            ],
        ], 'Dashboard mahasiswa');
    }

    public function profile(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($student, 'Profil mahasiswa');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:3', 'max:180'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'major' => ['sometimes', 'nullable', 'string', 'max:120'],
            'study_program' => ['sometimes', 'nullable', 'string', 'max:120'],
            'semester' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:14'],
            'gpa' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:4'],
            'skills' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'github_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'linkedin_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'portfolio_url' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $cols = Schema::getColumnListing('students');
        $updates = array_intersect_key($validated, array_flip($cols));
        if ($updates !== []) {
            if (in_array('updated_at', $cols, true)) {
                $updates['updated_at'] = now();
            }
            DB::table('students')->where('id_student', $student->id_student)->update($updates);
        }

        $userUpdates = [];
        if (isset($validated['name'])) {
            $userUpdates['full_name'] = trim($validated['name']);
        }
        if (array_key_exists('phone', $validated)) {
            $userUpdates['phone'] = $validated['phone'];
        }
        if ($userUpdates !== []) {
            $userUpdates['updated_at'] = now();
            DB::table('users')->where('id_user', $request->user()->id_user)->update($userUpdates);
        }

        return $this->success($this->student($request), 'Profil mahasiswa diperbarui');
    }

    public function jobs(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = DB::table('jobs')->where('status', 'PUBLISHED')->orderByDesc('created_at');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')->orWhere('location', 'like', '%'.$search.'%');
            });
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        return $this->collection($paginator, 'Data lowongan');
    }

    public function orders(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $paginator = DB::table('student_freelance_marketplace_orders')
            ->where('seller_student_id', (string) $student->id_student)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return $this->collection($paginator, 'Pesanan mahasiswa');
    }

    public function uploadCv(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cv' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $path = $validated['cv']->store('student-cv', 'private');
        DB::table('students')->where('id_student', $student->id_student)->update([
            'cv_url' => $path,
            'updated_at' => now(),
        ]);

        return $this->success(['path' => $path], 'CV berhasil diunggah');
    }

    public function jobDetail(int $job): JsonResponse
    {
        $row = DB::table('jobs as j')
            ->join('companies as c', 'c.id_company', '=', 'j.id_company')
            ->where('j.id_job', $job)
            ->select('j.*', 'c.company_name', 'c.address as company_address')
            ->first();

        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Lowongan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail lowongan');
    }

    public function applyJob(Request $request, int $job): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $jobRow = DB::table('jobs')->where('id_job', $job)->where('status', 'PUBLISHED')->first();
        if (! $jobRow) {
            return response()->json(['success' => false, 'message' => 'Lowongan tidak ditemukan atau sudah ditutup.', 'errors' => (object) []], 404);
        }

        $exists = DB::table('job_applications')
            ->where('id_job', $job)
            ->where('id_student', $student->id_student)
            ->exists();
        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Anda sudah melamar pada lowongan ini.', 'errors' => (object) []], 400);
        }

        $validated = $request->validate([
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'portfolio_url' => ['nullable', 'string', 'max:255'],
        ]);

        $appId = (int) DB::table('job_applications')->insertGetId([
            'id_job' => $job,
            'id_student' => $student->id_student,
            'cv_url' => $student->cv_url ?? null,
            'portfolio_url' => $validated['portfolio_url'] ?? null,
            'cover_letter' => $validated['cover_letter'] ?? null,
            'status' => 'SUBMITTED',
            'applied_at' => now(),
        ], 'id_application');

        return $this->success(DB::table('job_applications')->where('id_application', $appId)->first(), 'Lamaran berhasil dikirim', 201);
    }

    public function applications(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $rows = DB::table('job_applications as a')
            ->join('jobs as j', 'j.id_job', '=', 'a.id_job')
            ->join('companies as c', 'c.id_company', '=', 'j.id_company')
            ->where('a.id_student', $student->id_student)
            ->select('a.*', 'j.title as job_title', 'j.location as job_location', 'c.company_name')
            ->orderByDesc('a.applied_at')
            ->get();

        return $this->success($rows, 'Riwayat lamaran mahasiswa');
    }

    public function portfolios(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $rows = DB::table('student_portfolios')
            ->where('id_student', $student->id_student)
            ->orderByDesc('created_at')
            ->get();

        return $this->success($rows, 'Portofolio mahasiswa');
    }

    public function showApplication(Request $request, int $application): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $row = DB::table('job_applications as ja')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->join('companies as c', 'c.id_company', '=', 'j.id_company')
            ->where('ja.id_application', $application)
            ->where('ja.id_student', $student->id_student)
            ->first(['ja.*', 'j.title as job_title', 'j.location', 'j.job_type', 'c.company_name']);

        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Lamaran tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail lamaran');
    }

    public function createPortfolio(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_portfolios')) {
            return response()->json(['success' => false, 'message' => 'Tabel portofolio belum tersedia.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:100'],
            'execution_type' => ['nullable', 'string', 'max:100'],
            'client_name' => ['nullable', 'string', 'max:180'],
            'period_label' => ['nullable', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'responsibilities' => ['nullable', 'string', 'max:3000'],
            'tech_stack' => ['nullable', 'string', 'max:500'],
            'project_url' => ['nullable', 'string', 'max:500'],
            'github_url' => ['nullable', 'string', 'max:255'],
            'figma_url' => ['nullable', 'string', 'max:255'],
            'demo_url' => ['nullable', 'string', 'max:255'],
            'publication_status' => ['nullable', 'string', 'max:32'],
        ]);

        $cols = Schema::getColumnListing('student_portfolios');
        $payload = array_intersect_key([
            'id_student' => $student->id_student,
            'title' => trim($validated['title']),
            'category' => $validated['category'] ?? 'Web & Mobile',
            'execution_type' => $validated['execution_type'] ?? 'Proyek Mandiri',
            'client_name' => $validated['client_name'] ?? null,
            'period_label' => $validated['period_label'] ?? null,
            'summary' => $validated['summary'] ?? '',
            'responsibilities' => $validated['responsibilities'] ?? '',
            'tech_stack' => $validated['tech_stack'] ?? '',
            'project_url' => $validated['project_url'] ?? ($validated['demo_url'] ?? null),
            'github_url' => $validated['github_url'] ?? null,
            'figma_url' => $validated['figma_url'] ?? null,
            'demo_url' => $validated['demo_url'] ?? ($validated['project_url'] ?? null),
            'publication_status' => strtoupper($validated['publication_status'] ?? 'PUBLISHED'),
            'created_at' => now(),
            'updated_at' => now(),
        ], array_flip($cols));

        $id = (int) DB::table('student_portfolios')->insertGetId($payload, 'id_portfolio');

        return $this->success(DB::table('student_portfolios')->where('id_portfolio', $id)->first(), 'Portofolio ditambahkan', 201);
    }

    public function showPortfolio(Request $request, int $portfolio): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_portfolios')) {
            return response()->json(['success' => false, 'message' => 'Portofolio tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $row = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolio)
            ->where('id_student', $student->id_student)
            ->first();

        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Portofolio tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail portofolio');
    }

    public function updatePortfolio(Request $request, int $portfolio): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_portfolios')) {
            return response()->json(['success' => false, 'message' => 'Portofolio tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $existing = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolio)
            ->where('id_student', $student->id_student)
            ->first();
        if (! $existing) {
            return response()->json(['success' => false, 'message' => 'Portofolio tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:180'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'execution_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'client_name' => ['sometimes', 'nullable', 'string', 'max:180'],
            'period_label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'summary' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'responsibilities' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'tech_stack' => ['sometimes', 'nullable', 'string', 'max:500'],
            'project_url' => ['sometimes', 'nullable', 'string', 'max:500'],
            'github_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'figma_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'demo_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'publication_status' => ['sometimes', 'nullable', 'string', 'max:32'],
        ]);

        $cols = Schema::getColumnListing('student_portfolios');
        $updates = array_intersect_key($validated, array_flip($cols));
        if ($updates !== []) {
            $updates['updated_at'] = now();
            DB::table('student_portfolios')->where('id_portfolio', $portfolio)->update($updates);
        }

        return $this->success(DB::table('student_portfolios')->where('id_portfolio', $portfolio)->first(), 'Portofolio diperbarui');
    }

    public function deletePortfolio(Request $request, int $portfolio): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_portfolios')) {
            return response()->json(['success' => false, 'message' => 'Portofolio tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $deleted = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolio)
            ->where('id_student', $student->id_student)
            ->delete();

        if (! $deleted) {
            return response()->json(['success' => false, 'message' => 'Portofolio tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success(null, 'Portofolio dihapus');
    }

    public function offers(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('company_job_offers')) {
            return $this->success([], 'Daftar penawaran kerja');
        }

        $items = DB::table('company_job_offers as o')
            ->join('companies as c', 'c.id_company', '=', 'o.id_company')
            ->where('o.id_student', $student->id_student)
            ->orderByDesc('o.created_at')
            ->get(['o.*', 'c.company_name', 'c.id_user as company_user_id']);

        return $this->success($items, 'Daftar penawaran kerja');
    }

    public function respondOffer(Request $request, int $offer): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('company_job_offers')) {
            return response()->json(['success' => false, 'message' => 'Penawaran tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['ACCEPTED', 'DECLINED', 'REJECTED'])],
        ]);
        $status = strtoupper($validated['status']) === 'REJECTED' ? 'DECLINED' : strtoupper($validated['status']);

        $updated = DB::table('company_job_offers')
            ->where('id_offer', $offer)
            ->where('id_student', $student->id_student)
            ->update(['status' => $status, 'updated_at' => now()]);

        if (! $updated) {
            return response()->json(['success' => false, 'message' => 'Penawaran tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success(['status' => $status], 'Respons penawaran disimpan');
    }

    public function showOrder(Request $request, int $order): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $row = DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $order)
            ->where('seller_student_id', (string) $student->id_student)
            ->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $deliveries = Schema::hasTable('student_freelance_marketplace_deliveries')
            ? DB::table('student_freelance_marketplace_deliveries')->where('marketplace_order_id', $order)->orderByDesc('version')->get()
            : [];
        $events = Schema::hasTable('student_freelance_marketplace_order_events')
            ? DB::table('student_freelance_marketplace_order_events')->where('marketplace_order_id', $order)->orderByDesc('created_at')->get()
            : [];
        $payment = Schema::hasTable('student_freelance_marketplace_payments')
            ? DB::table('student_freelance_marketplace_payments')->where('marketplace_order_id', $order)->orderByDesc('id_marketplace_payment')->first()
            : null;
        $payout = Schema::hasTable('student_freelance_marketplace_payouts')
            ? DB::table('student_freelance_marketplace_payouts')->where('marketplace_order_id', $order)->orderByDesc('id_marketplace_payout')->first()
            : null;

        return $this->success([
            'order' => $row,
            'deliveries' => $deliveries,
            'events' => $events,
            'payment' => $payment,
            'payout' => $payout,
        ], 'Detail pesanan mahasiswa');
    }

    public function acceptOrder(Request $request, int $order): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $row = DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $order)
            ->where('seller_student_id', (string) $student->id_student)
            ->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order)->update([
            'status' => 'IN_PROGRESS',
            'accepted_at' => now(),
            'updated_at' => now(),
        ]);
        if (Schema::hasTable('student_freelance_marketplace_order_events')) {
            DB::table('student_freelance_marketplace_order_events')->insert([
                'marketplace_order_id' => $order,
                'actor_role' => 'STUDENT',
                'actor_user_id' => (string) $request->user()->id_user,
                'event_type' => 'ORDER_ACCEPTED',
                'notes' => 'Mahasiswa menerima pesanan proyek',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $this->success(DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order)->first(), 'Pesanan diterima');
    }

    public function declineOrder(Request $request, int $order): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $row = DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $order)
            ->where('seller_student_id', (string) $student->id_student)
            ->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order)->update([
            'status' => 'DECLINED',
            'declined_at' => now(),
            'decline_reason' => $validated['reason'] ?? 'Ditolak oleh mahasiswa',
            'updated_at' => now(),
        ]);

        return $this->success(null, 'Pesanan ditolak');
    }

    public function deliverOrder(Request $request, int $order): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'submission_note' => ['required', 'string', 'min:3', 'max:5000'],
            'submission_url' => ['nullable', 'string', 'max:2048'],
            'submission_file_name' => ['nullable', 'string', 'max:255'],
        ]);

        $row = DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $order)
            ->where('seller_student_id', (string) $student->id_student)
            ->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $nextVersion = 1;
        if (Schema::hasTable('student_freelance_marketplace_deliveries')) {
            $maxVersion = (int) DB::table('student_freelance_marketplace_deliveries')
                ->where('marketplace_order_id', $order)
                ->max('version');
            $nextVersion = $maxVersion + 1;

            DB::table('student_freelance_marketplace_deliveries')->insert([
                'marketplace_order_id' => $order,
                'seller_student_id' => (string) $student->id_student,
                'version' => $nextVersion,
                'submission_note' => trim($validated['submission_note']),
                'submission_url' => $validated['submission_url'] ?? null,
                'submission_file_name' => $validated['submission_file_name'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order)->update([
            'status' => 'DELIVERED',
            'submitted_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->success(['version' => $nextVersion, 'status' => 'DELIVERED'], 'Hasil kerja berhasil dikirim', 201);
    }

    public function documents(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_documents')) {
            return $this->success([], 'Dokumen mahasiswa');
        }

        $rows = DB::table('student_documents')
            ->where('id_student', $student->id_student)
            ->orderByDesc('created_at')
            ->get();

        return $this->success($rows, 'Dokumen mahasiswa');
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_documents')) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'document_type' => ['nullable', 'string', 'max:40'],
            'file_name' => ['nullable', 'string', 'max:180'],
            'file_url' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'max:5120'],
        ]);

        $path = $validated['file_url'] ?? null;
        $name = $validated['file_name'] ?? 'Dokumen Mahasiswa';
        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $path = $uploaded->store('student-documents', 'private');
            $name = $uploaded->getClientOriginalName();
        }

        $id = (int) DB::table('student_documents')->insertGetId([
            'id_student' => $student->id_student,
            'document_type' => strtoupper($validated['document_type'] ?? 'CV'),
            'file_name' => $name,
            'file_url' => $path,
            'verification_status' => 'VERIFIED',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_student_document');

        return $this->success(DB::table('student_documents')->where('id_student_document', $id)->first(), 'Dokumen disimpan', 201);
    }

    public function payoutAccounts(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_payout_accounts')) {
            return $this->success([], 'Daftar rekening pencairan');
        }

        $rows = DB::table('student_payout_accounts')
            ->where('id_student', (string) $student->id_student)
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get(['id_payout_account', 'account_type', 'provider_name', 'account_holder', 'account_last4', 'verification_status', 'is_primary', 'created_at']);

        return $this->success($rows, 'Daftar rekening pencairan');
    }

    public function createPayoutAccount(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_payout_accounts')) {
            return response()->json(['success' => false, 'message' => 'Fitur rekening belum tersedia.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'account_type' => ['required', 'string', Rule::in(['BANK', 'EWALLET'])],
            'provider_name' => ['required', 'string', 'max:40'],
            'account_holder' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'min:4', 'max:40'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $cleanNumber = preg_replace('/\s+/', '', $validated['account_number']);
        $isPrimary = (bool) ($validated['is_primary'] ?? false);
        if ($isPrimary) {
            DB::table('student_payout_accounts')->where('id_student', (string) $student->id_student)->update(['is_primary' => false]);
        }

        $id = (int) DB::table('student_payout_accounts')->insertGetId([
            'id_student' => (string) $student->id_student,
            'account_type' => strtoupper($validated['account_type']),
            'provider_name' => trim($validated['provider_name']),
            'account_holder' => trim($validated['account_holder']),
            'account_number_encrypted' => Crypt::encryptString($cleanNumber),
            'account_last4' => substr($cleanNumber, -4),
            'verification_status' => 'VERIFIED',
            'is_primary' => $isPrimary,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_payout_account');

        $created = DB::table('student_payout_accounts')
            ->where('id_payout_account', $id)
            ->first(['id_payout_account', 'account_type', 'provider_name', 'account_holder', 'account_last4', 'verification_status', 'is_primary', 'created_at']);

        return $this->success($created, 'Metode pembayaran ditambahkan', 201);
    }

    public function deletePayoutAccount(Request $request, int $account): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_payout_accounts')) {
            return response()->json(['success' => false, 'message' => 'Rekening tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $deleted = DB::table('student_payout_accounts')
            ->where('id_payout_account', $account)
            ->where('id_student', (string) $student->id_student)
            ->delete();

        if (! $deleted) {
            return response()->json(['success' => false, 'message' => 'Rekening tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success(null, 'Metode pembayaran dihapus');
    }

    public function issueReports(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_issue_reports')) {
            return $this->success([], 'Daftar laporan bantuan');
        }

        $rows = DB::table('student_issue_reports')
            ->where('id_student', (string) $student->id_student)
            ->orderByDesc('submitted_at')
            ->get();

        return $this->success($rows, 'Daftar laporan bantuan');
    }

    public function createIssueReport(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student || ! Schema::hasTable('student_issue_reports')) {
            return response()->json(['success' => false, 'message' => 'Layanan laporan belum tersedia.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'subject' => ['required', 'string', 'max:180'],
            'chronology' => ['required', 'string', 'min:5', 'max:5000'],
            'id_order' => ['nullable', 'integer'],
        ]);

        $id = (int) DB::table('student_issue_reports')->insertGetId([
            'ticket_code' => 'HLP-'.strtoupper(Str::random(8)),
            'id_student' => (string) $student->id_student,
            'id_order' => $validated['id_order'] ?? null,
            'category' => trim($validated['category']),
            'subject' => trim($validated['subject']),
            'chronology' => trim($validated['chronology']),
            'status' => 'OPEN',
            'priority' => 'NORMAL',
            'submitted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_report');

        return $this->success(DB::table('student_issue_reports')->where('id_report', $id)->first(), 'Laporan bantuan dikirim', 201);
    }

    public function chatContacts(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $currentUserId = (int) $request->user()->id_user;

        $query = DB::table('users as u')
            ->leftJoin('companies as c', 'c.id_user', '=', 'u.id_user')
            ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
            ->where('u.id_user', '!=', $currentUserId)
            ->whereIn('u.role', ['COMPANY', 'CLIENT', 'ADMIN'])
            ->select(
                'u.id_user',
                'u.full_name',
                'u.role',
                'u.avatar_url',
                'c.company_name',
                'cl.client_name'
            )
            ->orderBy('u.full_name')
            ->limit(30);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('u.full_name', 'like', '%'.$search.'%')
                    ->orWhere('c.company_name', 'like', '%'.$search.'%')
                    ->orWhere('cl.client_name', 'like', '%'.$search.'%');
            });
        }

        return $this->success($query->get(), 'Daftar kontak chat');
    }

    private function student(Request $request): ?object
    {
        return DB::table('students')->where('id_user', $request->user()->id_user)->first();
    }
}
