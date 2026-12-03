<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StudentPublicDocumentController
{
    /** Stream the CV attached to a student's public POLAR profile. */
    public function cv(string $student): Response
    {
        abort_unless(Schema::hasTable('students') && Schema::hasTable('users'), 404);

        $record = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $student)
            ->where('u.role', 'STUDENT')
            ->first(['s.id_student', 's.cv_url']);

        abort_unless($record, 404, 'Profil mahasiswa tidak ditemukan.');

        $path = trim((string) ($record->cv_url ?? ''));
        $fileName = 'CV-mahasiswa-'.$student.'.pdf';

        if ($path === '' && Schema::hasTable('student_documents')) {
            $document = DB::table('student_documents')
                ->where('id_student', $student)
                ->where('document_type', 'CV')
                ->orderByDesc('updated_at')
                ->orderByDesc('id_student_document')
                ->first(['file_url', 'file_name']);
            $path = trim((string) ($document->file_url ?? ''));
            $fileName = trim((string) ($document->file_name ?? '')) ?: $fileName;
        }

        abort_unless($path !== '', 404, 'Mahasiswa belum mengunggah CV.');

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));
            abort_unless(in_array($scheme, ['http', 'https'], true), 404);
            return redirect()->away($path);
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $normalized = preg_replace('#^(?:storage/app/|storage/|private/|public/)#i', '', $normalized);
        abort_if($normalized === '' || in_array('..', explode('/', $normalized), true), 404);

        $pathExtension = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        $extension = strtolower(pathinfo($fileName ?: $normalized, PATHINFO_EXTENSION));
        if ($extension === '' || ($fileName === 'CV-mahasiswa-'.$student.'.pdf' && in_array($pathExtension, ['doc', 'docx'], true))) {
            $extension = $pathExtension;
            $fileName = 'CV-mahasiswa-'.$student.'.'.$extension;
        }
        abort_unless(in_array($extension, ['pdf', 'doc', 'docx'], true), 415, 'Format CV tidak didukung.');

        foreach (['local', 'public'] as $diskName) {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($normalized)) {
                continue;
            }

            $mime = (string) ($disk->mimeType($normalized) ?: 'application/octet-stream');
            $inline = $extension === 'pdf';
            $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($fileName)) ?: 'CV-mahasiswa.'.$extension;

            return $disk->response($normalized, $safeName, [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ], $inline ? 'inline' : 'attachment');
        }

        abort(404, 'Berkas CV tidak ditemukan pada penyimpanan POLAR.');
    }
}
