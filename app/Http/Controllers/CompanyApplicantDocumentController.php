<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyApplicantDocumentController
{
    public function show(int $application, string $type, ?int $document = null): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        abort_unless(in_array($type, ['cv', 'document'], true), 404);
        $companyId = $this->currentCompanyId();

        $record = DB::table('job_applications as ja')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->join('students as s', 's.id_student', '=', 'ja.id_student')
            ->where('ja.id_application', $application)
            ->where('j.id_company', $companyId)
            ->first([
                'ja.id_application', 'ja.id_student', 'ja.cv_url',
                's.cv_url as student_cv_url',
            ]);
        abort_unless($record, 404, 'Dokumen lamaran tidak ditemukan.');

        if ($type === 'cv') {
            $path = $record->cv_url ?: $record->student_cv_url;
            if (! $path && Schema::hasTable('student_documents')) {
                $path = DB::table('student_documents')
                    ->where('id_student', $record->id_student)
                    ->where('document_type', 'CV')
                    ->orderByRaw("CASE WHEN verification_status IN ('VERIFIED','APPROVED','DEMO') THEN 0 ELSE 1 END")
                    ->value('file_url');
            }
        } else {
            abort_unless($document && Schema::hasTable('student_documents'), 404);
            $path = DB::table('student_documents')
                ->where('id_student', $record->id_student)
                ->where('id_student_document', $document)
                ->value('file_url');
        }

        abort_unless(is_string($path) && trim($path) !== '', 404, 'File belum diunggah oleh kandidat.');
        $path = trim($path);

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return redirect()->away($path);
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $normalized = preg_replace('#^(storage/app/|storage/)#', '', $normalized);
        $candidatePaths = [$normalized];
        if (str_starts_with($normalized, 'public/')) {
            $candidatePaths[] = substr($normalized, 7);
        }
        if (str_starts_with($normalized, 'private/')) {
            $candidatePaths[] = substr($normalized, 8);
        }

        foreach (['local', 'public'] as $disk) {
            foreach (array_unique($candidatePaths) as $candidatePath) {
                if (Storage::disk($disk)->exists($candidatePath)) {
                    return Storage::disk($disk)->response($candidatePath, basename($candidatePath), [], 'inline');
                }
            }
        }

        abort(404, 'File tidak ditemukan pada penyimpanan POLAR.');
    }

    private function currentCompanyId(): int
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403);
            $userId = $user->id_user ?? $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')
                ->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))
                ->where('role', 'COMPANY')
                ->value('id_user');
        }

        abort_unless($userId, 403, 'Silakan masuk menggunakan akun perusahaan.');
        $companyId = DB::table('companies')->where('id_user', $userId)->value('id_company');
        abort_unless($companyId, 403, 'Profil perusahaan belum tersedia.');

        return (int) $companyId;
    }
}
