<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            ->where('a.id_job', $job)
            ->select('a.*', 's.name as student_name', 's.student_number', 's.major as study_program', 's.cv_url as student_cv_url')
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
        $query = DB::table('students')->orderByDesc('id_student');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return $this->collection($query->paginate($perPage)->withQueryString(), 'Daftar talenta mahasiswa');
    }

    private function company(Request $request): ?object
    {
        return DB::table('companies')->where('id_user', $request->user()->id_user)->first();
    }
}
