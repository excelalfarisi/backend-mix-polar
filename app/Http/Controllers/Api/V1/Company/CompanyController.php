<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    use ApiResponse;

    public function dashboard(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $companyId = $company?->id_company;

        return $this->success([
            'profile' => $company,
            'statistics' => [
                'jobs' => $companyId ? DB::table('jobs')->where('id_company', $companyId)->count() : 0,
                'saved_talents' => $companyId ? DB::table('company_saved_talents')->where('id_company', $companyId)->count() : 0,
                'offers' => $companyId ? DB::table('company_job_offers')->where('id_company', $companyId)->count() : 0,
            ],
        ], 'Dashboard perusahaan');
    }

    public function profile(Request $request): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($company, 'Profil perusahaan');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'company_name' => ['sometimes', 'string', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'website' => ['sometimes', 'nullable', 'url', 'max:255'],
        ]);
        $updates = array_intersect_key($validated, array_flip(['company_name', 'description', 'address', 'phone', 'website']));
        if ($updates !== []) {
            $updates['updated_at'] = now();
            DB::table('companies')->where('id_company', $company->id_company)->update($updates);
        }

        return $this->success($this->company($request), 'Profil perusahaan diperbarui');
    }

    public function jobs(Request $request): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $paginator = DB::table('jobs')->where('id_company', $company->id_company)->orderByDesc('created_at')->paginate($perPage);

        return $this->collection($paginator, 'Lowongan perusahaan');
    }

    public function jobDetail(Request $request, int $job): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $row = DB::table('jobs')->where('id_job', $job)->where('id_company', $company->id_company)->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Lowongan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail lowongan perusahaan');
    }

    public function createJob(Request $request): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:5'],
            'requirements' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:150'],
            'job_type' => ['nullable', 'string', 'max:30'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'min:0'],
            'deadline' => ['nullable', 'date'],
            'id_job_category' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'in:DRAFT,PUBLISHED,CLOSED,draft,published,closed'],
        ]);

        $categoryId = $validated['id_job_category']
            ?? DB::table('job_categories')->value('id_job_category')
            ?? 1;

        $jobId = (int) DB::table('jobs')->insertGetId([
            'id_company' => $company->id_company,
            'id_job_category' => $categoryId,
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'requirements' => $validated['requirements'] ?? null,
            'location' => $validated['location'] ?? $company->address,
            'job_type' => $validated['job_type'] ?? 'MAGANG',
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'status' => strtoupper((string) ($validated['status'] ?? 'PUBLISHED')),
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_job');

        $created = DB::table('jobs')->where('id_job', $jobId)->first();

        return $this->success($created, 'Lowongan berhasil dibuat', 201);
    }

    public function updateJob(Request $request, int $job): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $existing = DB::table('jobs')->where('id_job', $job)->where('id_company', $company->id_company)->first();
        if (! $existing) {
            return response()->json(['success' => false, 'message' => 'Lowongan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'min:3', 'max:150'],
            'description' => ['sometimes', 'string', 'min:5'],
            'requirements' => ['sometimes', 'nullable', 'string'],
            'location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'job_type' => ['sometimes', 'nullable', 'string', 'max:30'],
            'salary_min' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'salary_max' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'deadline' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'string', 'in:DRAFT,PUBLISHED,CLOSED,draft,published,closed'],
        ]);

        $updates = array_intersect_key($validated, array_flip([
            'title', 'description', 'requirements', 'location', 'job_type', 'salary_min', 'salary_max', 'deadline',
        ]));
        if (isset($validated['status'])) {
            $updates['status'] = strtoupper($validated['status']);
        }
        if ($updates !== []) {
            $updates['updated_at'] = now();
            DB::table('jobs')->where('id_job', $job)->update($updates);
        }

        return $this->success(DB::table('jobs')->where('id_job', $job)->first(), 'Lowongan berhasil diperbarui');
    }

    public function updateJobStatus(Request $request, int $job): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:DRAFT,PUBLISHED,CLOSED,draft,published,closed'],
        ]);

        $affected = DB::table('jobs')
            ->where('id_job', $job)
            ->where('id_company', $company->id_company)
            ->update(['status' => strtoupper($validated['status']), 'updated_at' => now()]);

        if ($affected === 0) {
            return response()->json(['success' => false, 'message' => 'Lowongan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success(DB::table('jobs')->where('id_job', $job)->first(), 'Status lowongan diperbarui');
    }

    public function jobApplications(Request $request, int $job): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $jobRow = DB::table('jobs')->where('id_job', $job)->where('id_company', $company->id_company)->first();
        if (! $jobRow) {
            return response()->json(['success' => false, 'message' => 'Lowongan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $rows = DB::table('job_applications as a')
            ->join('students as s', 's.id_student', '=', 'a.id_student')
            ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
            ->where('a.id_job', $job)
            ->select('a.*', 's.id_user as student_user_id', 's.name as student_name', 'u.full_name', 'u.email', 's.phone', 's.student_number', 's.major as study_program', 's.cv_url as student_cv_url')
            ->orderByDesc('a.applied_at')
            ->get();

        return $this->success($rows, 'Daftar pelamar lowongan');
    }

    public function updateApplicationStatus(Request $request, int $application): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:SUBMITTED,REVIEWING,ACCEPTED,REJECTED'],
        ]);

        $app = DB::table('job_applications as a')
            ->join('jobs as j', 'j.id_job', '=', 'a.id_job')
            ->where('a.id_application', $application)
            ->where('j.id_company', $company->id_company)
            ->select('a.*')
            ->first();

        if (! $app) {
            return response()->json(['success' => false, 'message' => 'Lamaran tidak ditemukan.', 'errors' => (object) []], 404);
        }

        DB::table('job_applications')
            ->where('id_application', $application)
            ->update(['status' => strtoupper($validated['status'])]);

        return $this->success(DB::table('job_applications')->where('id_application', $application)->first(), 'Status lamaran diperbarui');
    }

    public function talents(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->select('s.*', 'u.full_name', 'u.email')
            ->orderByDesc('s.id_student');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q->where('s.name', 'like', '%'.$search.'%')->orWhere('u.full_name', 'like', '%'.$search.'%'));
        }

        return $this->collection($query->paginate($perPage)->withQueryString(), 'Daftar talenta mahasiswa');
    }

    public function jobCategories(): JsonResponse
    {
        if (! Schema::hasTable('job_categories')) {
            return $this->success([], 'Kategori lowongan');
        }

        return $this->success(DB::table('job_categories')->orderBy('name')->get(['id_job_category', 'name']), 'Kategori lowongan');
    }

    public function deleteJob(Request $request, int $job): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $existing = DB::table('jobs')->where('id_job', $job)->where('id_company', $company->id_company)->first();
        if (! $existing) {
            return response()->json(['success' => false, 'message' => 'Lowongan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        if (Schema::hasTable('job_applications') && DB::table('job_applications')->where('id_job', $job)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Lowongan tidak dapat dihapus karena sudah memiliki riwayat lamaran. Nonaktifkan lowongan untuk menghentikan lamaran baru.',
                'errors' => (object) [],
            ], 409);
        }

        DB::table('jobs')->where('id_job', $job)->where('id_company', $company->id_company)->delete();

        return $this->success(null, 'Lowongan berhasil dihapus.');
    }

    public function showApplication(Request $request, int $application): JsonResponse
    {
        $company = $this->company($request);
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Profil perusahaan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $row = DB::table('job_applications as a')
            ->join('jobs as j', 'j.id_job', '=', 'a.id_job')
            ->join('students as s', 's.id_student', '=', 'a.id_student')
            ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
            ->where('a.id_application', $application)
            ->where('j.id_company', $company->id_company)
            ->select('a.*', 'j.title as job_title', 's.id_user as student_user_id', 's.name as student_name', 'u.full_name', 'u.email', 's.phone', 's.student_number', 's.major as study_program', 's.cv_url as student_cv_url')
            ->first();

        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Lamaran tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail pelamar');
    }

    public function showTalent(Request $request, string $student): JsonResponse
    {
        $row = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $student)
            ->first(['s.*', 'u.full_name', 'u.email']);

        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Talenta tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success($row, 'Detail talenta mahasiswa');
    }

    public function toggleSaveTalent(Request $request, string $student): JsonResponse
    {
        $company = $this->company($request);
        if (! $company || ! Schema::hasTable('company_saved_talents')) {
            return response()->json(['success' => false, 'message' => 'Fitur simpan talenta belum tersedia.', 'errors' => (object) []], 404);
        }

        $query = DB::table('company_saved_talents')->where('id_company', $company->id_company)->where('id_student', $student);
        if ($query->exists()) {
            $query->delete();
            return $this->success(['is_saved' => false], 'Kandidat dihapus dari daftar tersimpan.');
        }

        DB::table('company_saved_talents')->insert([
            'id_company' => $company->id_company,
            'id_student' => $student,
            'created_at' => now(),
        ]);

        return $this->success(['is_saved' => true], 'Kandidat berhasil disimpan.');
    }

    public function sendTalentOffer(Request $request, string $student): JsonResponse
    {
        $company = $this->company($request);
        if (! $company || ! Schema::hasTable('company_job_offers')) {
            return response()->json(['success' => false, 'message' => 'Tabel penawaran kerja belum tersedia.', 'errors' => (object) []], 404);
        }

        $studentRow = DB::table('students')->where('id_student', $student)->first();
        if (! $studentRow) {
            return response()->json(['success' => false, 'message' => 'Mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'id_job' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'employment_type' => ['nullable', 'string', Rule::in(['PERMANENT', 'CONTRACT'])],
            'work_model' => ['nullable', 'string', Rule::in(['HYBRID', 'ONSITE', 'REMOTE'])],
            'placement_address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $code = 'POLAR-OFR-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        $columns = Schema::getColumnListing('company_job_offers');
        $offerId = (int) DB::table('company_job_offers')->insertGetId(array_intersect_key([
            'offer_code' => $code,
            'id_company' => $company->id_company,
            'id_job' => $validated['id_job'] ?? null,
            'id_student' => $studentRow->id_student,
            'position_title' => trim($validated['title']),
            'employment_type' => $validated['employment_type'] ?? 'PERMANENT',
            'work_mode' => $validated['work_model'] ?? 'HYBRID',
            'work_model' => $validated['work_model'] ?? 'HYBRID',
            'work_location' => $validated['placement_address'] ?? $company->address ?? 'Bandar Lampung',
            'description' => $validated['description'] ?? '',
            'status' => 'SENT',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], array_flip($columns)));

        return $this->success(['id_offer' => $offerId, 'offer_code' => $code], 'Penawaran kerja berhasil dikirim', 201);
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $company = $this->company($request);
        if (! $company || ! Schema::hasTable('company_legal_documents')) {
            return response()->json(['success' => false, 'message' => 'Tabel dokumen legalitas belum tersedia.', 'errors' => (object) []], 404);
        }

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:120'],
            'document_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $companyId = (int) $company->id_company;
        $documentType = $validated['document_type'];
        $filename = Str::slug($documentType).'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.pdf';
        $newPath = $request->file('document_pdf')->storeAs('company-legal-documents/'.$companyId, $filename, 'local');

        $existing = DB::table('company_legal_documents')
            ->where('id_company', $companyId)
            ->where('document_type', $documentType)
            ->first(['id_company_document']);

        if ($existing) {
            DB::table('company_legal_documents')->where('id_company_document', $existing->id_company_document)->update([
                'verification_status' => 'PUBLISHED',
                'document_url' => $newPath,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('company_legal_documents')->insert([
                'id_company' => $companyId,
                'document_type' => $documentType,
                'verification_status' => 'PUBLISHED',
                'document_url' => $newPath,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $this->success(['document_type' => $documentType, 'document_url' => $newPath], 'Dokumen legalitas berhasil diunggah', 201);
    }

    private function company(Request $request): ?object
    {
        return DB::table('companies')->where('id_user', $request->user()->id_user)->first();
    }
}
