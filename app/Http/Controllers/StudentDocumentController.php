<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StudentDocumentController
{
    public function downloadCv(): Response
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')
                ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('role', 'STUDENT')
                ->value('id_user');
        }

        abort_unless($userId, 403, 'Silakan masuk menggunakan akun mahasiswa.');
        $student = DB::table('students')->where('id_user', $userId)->first(['id_student', 'cv_url']);
        abort_unless($student, 404, 'Profil mahasiswa tidak ditemukan.');

        $path = trim((string) ($student->cv_url ?? ''));
        $fileName = 'CV-mahasiswa-'.$student->id_student;
        if ($path === '' && Schema::hasTable('student_documents')) {
            $document = DB::table('student_documents')
                ->where('id_student', $student->id_student)
                ->where('document_type', 'CV')
                ->orderByDesc('updated_at')
                ->first(['file_url', 'file_name']);
            $path = trim((string) ($document->file_url ?? ''));
            $fileName = (string) ($document->file_name ?: $fileName);
        }

        abort_unless($path !== '', 404, 'CV belum diunggah.');
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));
            abort_unless(in_array($scheme, ['http', 'https'], true), 404);
            return redirect()->away($path);
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $normalized = preg_replace('#^(storage/app/|storage/|private/|public/)#', '', $normalized);
        abort_if($normalized === '' || in_array('..', explode('/', $normalized), true), 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($normalized)) {
                return Storage::disk($disk)->download($normalized, basename($fileName), [
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, no-store',
                ]);
            }
        }

        abort(404, 'Berkas CV tidak ditemukan pada penyimpanan POLAR.');
    }
}
