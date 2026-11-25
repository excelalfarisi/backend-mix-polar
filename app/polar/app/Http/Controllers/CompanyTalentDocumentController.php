<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CompanyTalentDocumentController
{
    public function show(string $student, int $document): Response
    {
        $this->authorizeCompany();
        abort_unless(Schema::hasTable('student_documents'), 404);
        $record = DB::table('student_documents')
            ->where('id_student', $student)
            ->where('id_student_document', $document)
            ->first();
        abort_unless($record, 404);
        abort_unless(in_array(strtoupper((string) $record->verification_status), ['VERIFIED', 'APPROVED', 'DEMO'], true), 403, 'Dokumen hanya dapat dibuka setelah diverifikasi.');
        return $this->fileResponse((string) $record->file_url, (string) ($record->file_name ?: 'dokumen-mahasiswa'));
    }

    public function cv(string $student): Response
    {
        $this->authorizeCompany();
        $record = DB::table('students')->where('id_student', $student)->first(['id_student', 'cv_url']);
        abort_unless($record, 404);
        $path = (string) ($record->cv_url ?? '');
        $name = 'CV-mahasiswa-'.$student;
        if ($path === '' && Schema::hasTable('student_documents')) {
            $document = DB::table('student_documents')->where('id_student', $student)->where('document_type', 'CV')
                ->whereIn('verification_status', ['VERIFIED', 'APPROVED', 'DEMO'])->first(['file_url', 'file_name']);
            $path = (string) ($document->file_url ?? '');
            $name = (string) ($document->file_name ?? $name);
        }
        abort_unless($path !== '', 404, 'Mahasiswa belum memiliki CV yang tersedia untuk ditinjau.');
        return $this->fileResponse($path, $name);
    }

    private function authorizeCompany(): void
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403);
            $userId = $user->id_user ?? $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))->where('role', 'COMPANY')->value('id_user');
        }
        abort_unless($userId && DB::table('companies')->where('id_user', $userId)->exists(), 403);
    }

    private function fileResponse(string $path, string $downloadName): Response
    {
        abort_unless(trim($path) !== '', 404, 'Lokasi file tidak tersedia.');
        if (filter_var($path, FILTER_VALIDATE_URL)) return redirect()->away($path);
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $normalized = preg_replace('#^(storage/app/|storage/)#', '', $normalized);
        $candidates = [$normalized];
        if (str_starts_with($normalized, 'public/')) $candidates[] = substr($normalized, 7);
        foreach (['local', 'public'] as $disk) {
            foreach (array_unique($candidates) as $candidate) {
                if (Storage::disk($disk)->exists($candidate)) {
                    return Storage::disk($disk)->response($candidate, basename($downloadName), [
                        'X-Content-Type-Options' => 'nosniff',
                        'Cache-Control' => 'private, max-age=120',
                    ], 'inline');
                }
            }
        }
        abort(404, 'File tidak ditemukan pada storage POLAR.');
    }
}
