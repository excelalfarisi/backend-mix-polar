<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        ]);
        $student = $this->student($request);
        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil mahasiswa tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $updates = array_intersect_key($validated, array_flip(['name', 'phone', 'bio']));
        if ($updates !== []) {
            $updates['updated_at'] = now();
            DB::table('students')->where('id_student', $student->id_student)->update($updates);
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
            'summary' => ['nullable', 'string', 'max:3000'],
            'tech_stack' => ['nullable', 'string', 'max:500'],
            'project_url' => ['nullable', 'string', 'max:500'],
        ]);

        $cols = Schema::getColumnListing('student_portfolios');
        $id = (int) DB::table('student_portfolios')->insertGetId(array_intersect_key([
            'id_student' => $student->id_student,
            'title' => trim($validated['title']),
            'category' => $validated['category'] ?? 'Web & Mobile',
            'summary' => $validated['summary'] ?? '',
            'tech_stack' => $validated['tech_stack'] ?? '',
            'project_url' => $validated['project_url'] ?? null,
            'publication_status' => 'PUBLISHED',
            'created_at' => now(),
            'updated_at' => now(),
        ], array_flip($cols)));

        return $this->success(DB::table('student_portfolios')->where('id_portfolio', $id)->first(), 'Portofolio ditambahkan', 201);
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

    private function student(Request $request): ?object
    {
        return DB::table('students')->where('id_user', $request->user()->id_user)->first();
    }
}
