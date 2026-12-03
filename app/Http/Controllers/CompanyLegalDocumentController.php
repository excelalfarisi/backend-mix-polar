<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CompanyLegalDocumentController extends Controller
{
    private const DOCUMENT_TYPES = [
        'MoU Polinela',
        'NIB OSS RBA',
        'NPWP',
        'SK Kemenkumham',
        'Perjanjian Kerja Sama (PKS)',
        'Addendum / Pembaruan SK',
    ];

    /**
     * Save the company's legal PDF independently from the Livewire profile form.
     * A successful upload is immediately published; no admin approval is needed.
     */
    public function store(Request $request): RedirectResponse
    {
        $companyId = $this->resolveCompanyIdForUpload();

        $validated = $request->validate([
            'document_type' => ['required', 'string', Rule::in(self::DOCUMENT_TYPES)],
            'document_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'document_type.required' => 'Pilih jenis dokumen legalitas terlebih dahulu.',
            'document_type.in' => 'Jenis dokumen legalitas tidak valid.',
            'document_pdf.required' => 'Pilih file PDF yang ingin diunggah.',
            'document_pdf.file' => 'File tidak dapat dibaca. Silakan pilih ulang.',
            'document_pdf.mimes' => 'Dokumen legalitas harus berupa file PDF.',
            'document_pdf.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        abort_unless(Schema::hasTable('company_legal_documents'), 503, 'Tabel dokumen legalitas belum tersedia.');

        $documentType = $validated['document_type'];
        $directory = 'company-legal-documents/'.$companyId;
        $filename = Str::slug($documentType).'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.pdf';
        $newPath = null;

        try {
            $newPath = $request->file('document_pdf')->storeAs($directory, $filename, 'local');

            if (! is_string($newPath) || $newPath === '' || ! Storage::disk('local')->exists($newPath)) {
                throw new \RuntimeException('File PDF tidak berhasil disimpan ke storage/app/private.');
            }

            $existing = DB::table('company_legal_documents')
                ->where('id_company', $companyId)
                ->where('document_type', $documentType)
                ->first(['id_company_document', 'document_url']);

            DB::transaction(function () use ($companyId, $documentType, $newPath, $existing): void {
                $values = [
                    'verification_status' => 'PUBLISHED',
                    'document_url' => $newPath,
                    'updated_at' => now(),
                ];

                if ($existing) {
                    // Keep document number and validity date already recorded by the company.
                    DB::table('company_legal_documents')
                        ->where('id_company_document', $existing->id_company_document)
                        ->update($values);
                } else {
                    $values += [
                        'id_company' => $companyId,
                        'document_type' => $documentType,
                        'document_number' => null,
                        'valid_until' => null,
                        'created_at' => now(),
                    ];
                    DB::table('company_legal_documents')->insert($values);
                }
            });

            // Delete an old copy only after the database points at the new PDF.
            $oldPath = trim((string) ($existing->document_url ?? ''));
            if ($oldPath !== '' && $oldPath !== $newPath) {
                Storage::disk('local')->delete($oldPath);
                Storage::disk('public')->delete($oldPath);
            }
        } catch (Throwable $exception) {
            if (is_string($newPath) && $newPath !== '') {
                Storage::disk('local')->delete($newPath);
            }
            report($exception);

            return back()->withErrors([
                'document_pdf' => 'Dokumen gagal diunggah. Periksa batas upload PHP dan izin tulis folder storage/app/private, lalu coba lagi.',
            ])->withInput();
        }

        return redirect()
            ->route('company.module', ['section' => 'profil'])
            ->with('legal_document_success', 'Dokumen '.$documentType.' berhasil diunggah dan langsung tersedia untuk seluruh pengguna POLAR.');
    }

    /**
     * Display a legal PDF inline for all POLAR stakeholder roles.
     * In local development, allow the app's built-in demo account mode too.
     */
    public function show(int $company, int $document): BinaryFileResponse
    {
        $user = Auth::guard('web')->user();
        if ($user) {
            abort_unless(in_array(strtoupper((string) $user->role), ['STUDENT', 'COMPANY', 'CLIENT', 'ADMIN'], true), 403);
        } else {
            abort_unless(app()->environment('local'), 403, 'Silakan masuk ke akun POLAR untuk melihat dokumen legalitas.');
        }

        $record = DB::table('company_legal_documents')
            ->where('id_company_document', $document)
            ->where('id_company', $company)
            ->first(['document_type', 'document_url']);

        abort_unless($record && filled($record->document_url), 404, 'Dokumen legalitas tidak ditemukan.');

        $rawPath = trim((string) $record->document_url);
        $parsedPath = parse_url($rawPath, PHP_URL_PATH);
        $path = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : $rawPath;
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#^/?storage/#i', '', $path) ?? $path;
        $path = ltrim($path, '/');
        $expectedPrefix = 'company-legal-documents/'.$company.'/';

        abort_unless(
            str_starts_with($path, $expectedPrefix)
            && ! str_contains($path, '../')
            && str_ends_with(strtolower($path), '.pdf'),
            404,
            'Lokasi file dokumen tidak valid.'
        );

        // Newly uploaded files are private. The public fallback supports older uploads.
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $disk = Storage::disk('public');
        }
        abort_unless($disk->exists($path), 404, 'File PDF tidak ditemukan di penyimpanan.');

        $filename = Str::slug((string) $record->document_type).'-perusahaan-'.$company.'.pdf';

        return response()->file($disk->path($path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function resolveCompanyIdForUpload(): int
    {
        $user = Auth::guard('web')->user();

        if ($user) {
            abort_unless(strtoupper((string) $user->role) === 'COMPANY', 403, 'Hanya akun perusahaan yang dapat mengunggah dokumen legalitas.');
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local')) {
            // Match the local demo fallback already used by the Company Livewire portal.
            $userId = (int) DB::table('users')
                ->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))
                ->where('role', 'COMPANY')
                ->value('id_user');
        } else {
            abort(401, 'Silakan masuk menggunakan akun perusahaan POLAR.');
        }

        abort_unless($userId > 0, 403, 'Akun perusahaan tidak ditemukan.');

        $companyId = (int) DB::table('companies')->where('id_user', $userId)->value('id_company');
        abort_unless($companyId > 0, 403, 'Profil perusahaan untuk akun ini belum terdaftar.');

        return $companyId;
    }
}
