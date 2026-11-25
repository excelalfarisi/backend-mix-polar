<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AdminStudentDocumentController
{
    public function show(string $student, int $document): Response|RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless(Schema::hasTable('student_documents'), 404);
        $record = DB::table('student_documents')->where('id_student', $student)->where('id_student_document', $document)->first();
        abort_unless($record, 404, 'Dokumen mahasiswa tidak ditemukan.');
        return $this->respondWithFile((string) ($record->file_url ?? ''), (string) ($record->file_name ?? 'dokumen-mahasiswa'));
    }

    public function cv(string $student): Response|RedirectResponse
    {
        $this->authorizeAdmin();
        $record = DB::table('students')->where('id_student', $student)->first(['id_student', 'cv_url']);
        abort_unless($record, 404);
        $path = (string) ($record->cv_url ?? '');
        if ($path === '' && Schema::hasTable('student_documents')) {
            $document = DB::table('student_documents')->where('id_student', $student)->where('document_type', 'CV')->first(['file_url', 'file_name']);
            $path = (string) ($document->file_url ?? '');
        }
        return $this->respondWithFile($path, 'CV-mahasiswa-'.$student);
    }

    public function portfolioReport(string $student, int $portfolio): Response|RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless(Schema::hasTable('student_portfolios'), 404);
        $record = DB::table('student_portfolios')->where('id_student', $student)->where('id_portfolio', $portfolio)->first(['id_portfolio', 'report_path', 'title']);
        abort_unless($record, 404);
        return $this->respondWithFile((string) ($record->report_path ?? ''), (string) (($record->title ?? 'Laporan-portofolio').'.pdf'));
    }

    private function authorizeAdmin(): void
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'ADMIN', 403);
            $id = (int) ($user->id_user ?? $user->getAuthIdentifier());
            abort_unless(Schema::hasTable('admins') && DB::table('admins')->where('id_user', $id)->exists(), 403);
            return;
        }

        $host = strtolower((string) request()->getHost());
        abort_unless(app()->environment('local') && in_array($host, ['localhost', '127.0.0.1', '::1'], true), 403);
        $email = config('polar.demo_admin_email', 'demo.admin.dosen@polar.test');
        $user = DB::table('users')->where('email', $email)->where('role', 'ADMIN')->first(['id_user']);
        abort_unless($user && Schema::hasTable('admins') && DB::table('admins')->where('id_user', $user->id_user)->exists(), 403);
    }

    private function respondWithFile(string $path, string $name): Response|RedirectResponse
    {
        $path = trim($path);
        abort_unless($path !== '', 404, 'Lokasi berkas tidak tersedia pada database.');

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));
            abort_unless(in_array($scheme, ['http', 'https'], true), 404);
            return redirect()->away($path);
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $normalized = preg_replace('#^(storage/app/|storage/)#', '', $normalized);
        $normalized = preg_replace('#^public/#', '', $normalized);
        $normalized = preg_replace('#^private/#', '', $normalized);
        abort_if($normalized === '' || in_array('..', explode('/', $normalized), true), 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($normalized)) {
                $filename = basename($name !== '' ? $name : $normalized);
                $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=120'];
                if (request()->boolean('download')) return Storage::disk($disk)->download($normalized, $filename, $headers);
                return Storage::disk($disk)->response($normalized, $filename, $headers, 'inline');
            }
        }
        abort(404, 'Berkas tidak ditemukan pada penyimpanan POLAR.');
    }
}
