<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StakeholderProfilePhotoController extends Controller
{
    public function client(string $client): StreamedResponse
    {
        abort_unless(Schema::hasTable('clients') && Schema::hasTable('users'), 404);
        $storedPath = DB::table('clients as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_client', $client)
            ->where('u.role', 'CLIENT')
            ->value('c.profile_photo');

        return $this->streamStoredImage($storedPath);
    }

    public function company(string $company, string $user): StreamedResponse
    {
        abort_unless(Schema::hasTable('company_account_profiles') && Schema::hasTable('companies') && Schema::hasTable('users'), 404);
        $storedPath = DB::table('company_account_profiles as cap')
            ->join('companies as c', 'c.id_company', '=', 'cap.id_company')
            ->join('users as u', 'u.id_user', '=', 'cap.id_user')
            ->where('cap.id_company', $company)
            ->where('cap.id_user', $user)
            ->where('u.role', 'COMPANY')
            ->value('cap.profile_photo');

        return $this->streamStoredImage($storedPath);
    }

    private function streamStoredImage(mixed $storedPath): StreamedResponse
    {
        abort_if(! is_string($storedPath) || trim($storedPath) === '', 404);

        $path = $this->normalisePath($storedPath);
        abort_if($path === null, 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404, 'Foto profil tidak ditemukan pada penyimpanan publik.');

        $mime = (string) ($disk->mimeType($path) ?: '');
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);

        $stream = $disk->readStream($path);
        abort_unless(is_resource($stream), 404);

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($path)) ?: 'profile-photo';

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function normalisePath(string $storedPath): ?string
    {
        $path = trim(str_replace('\\', '/', $storedPath));

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $parts = parse_url($path);
            $host = strtolower((string) ($parts['host'] ?? ''));
            $localHosts = ['localhost', '127.0.0.1', '::1', strtolower((string) request()->getHost())];
            if (! in_array($host, $localHosts, true)) {
                return null;
            }
            $path = (string) ($parts['path'] ?? '');
        }

        $path = rawurldecode(ltrim($path, '/'));
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $stripped = preg_replace('#^(?:[A-Za-z]:)?/?(?:storage/app/public|app/public|storage|public)/+#i', '', $path);
            if (! is_string($stripped) || $stripped === $path) {
                break;
            }
            $path = $stripped;
        }

        if ($path === '' || str_contains($path, "\0")) {
            return null;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return $path;
    }
}
