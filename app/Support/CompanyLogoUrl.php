<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Build one consistent display URL for the organization's logo (companies.logo).
 * HRD/PIC photos are intentionally not used here.
 */
class CompanyLogoUrl
{
    public static function make(?string $storedPath, int $companyId, mixed $updatedAt = null): ?string
    {
        $storedPath = trim((string) $storedPath);
        if ($storedPath === '' || $companyId < 1) {
            return null;
        }

        if (preg_match('#^https?://#i', $storedPath)) {
            return $storedPath;
        }

        $path = ltrim(str_replace('\\', '/', $storedPath), '/');
        foreach (['public/', 'storage/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return null;
        }

        $version = substr(sha1($path.'|'.(string) $updatedAt), 0, 16);
        $expectedPrefix = 'company-logos/'.$companyId.'/';

        // Preferred route: streams the logo directly from Storage and does not
        // depend on a potentially stale public/storage symbolic link.
        if (str_starts_with($path, $expectedPrefix) && Route::has('company.logo.show')) {
            return route('company.logo.show', ['company' => $companyId], false).'?v='.$version;
        }

        // Compatibility for logos uploaded before the dedicated endpoint existed.
        return asset('storage/'.$path).'?v='.$version;
    }
}
