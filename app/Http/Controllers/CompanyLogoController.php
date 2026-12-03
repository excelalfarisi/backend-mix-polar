<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves the organization's logo directly from Laravel's public storage disk.
 * This deliberately does not depend on public/storage being a working symlink.
 */
class CompanyLogoController
{
    public function show(int $company): StreamedResponse
    {
        abort_unless($company > 0, 404);

        $storedPath = DB::table('companies')
            ->where('id_company', $company)
            ->value('logo');

        abort_if(! is_string($storedPath) || trim($storedPath) === '', 404, 'Logo perusahaan belum tersedia.');

        $path = $this->normalizePath($storedPath);
        $requiredPrefix = 'company-logos/'.$company.'/';

        // Only serve files uploaded through this company's logo feature.
        // This prevents the endpoint from becoming an arbitrary file reader.
        abort_unless(str_starts_with($path, $requiredPrefix), 404, 'Path logo tidak valid.');
        abort_if(str_contains($path, '..') || str_contains($path, "\0"), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404, 'File logo tidak ditemukan pada storage/app/public.');

        $mime = strtolower((string) ($disk->mimeType($path) ?: ''));
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        abort_unless(in_array($mime, $allowedMimes, true), 404, 'Format file logo tidak didukung.');

        $stream = $disk->readStream($path);
        abort_if(! is_resource($stream), 404, 'File logo tidak dapat dibaca.');

        $headers = [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, 200, $headers);
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = ltrim($path, '/');

        foreach (['storage/', 'public/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        return $path;
    }
}
