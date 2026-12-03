<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentProfilePhotoController extends Controller
{
    /** Serve a student's explicitly public profile photo from the public disk. */
    public function show(string $student): StreamedResponse
    {
        $storedPath = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $student)
            ->where('u.role', 'STUDENT')
            ->value('s.profile_photo');

        abort_if(! is_string($storedPath) || trim($storedPath) === '', 404);

        $path = $this->normalisePath($storedPath);
        abort_if($path === null, 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404, 'Foto profil tidak ditemukan pada penyimpanan publik.');

        $mime = (string) ($disk->mimeType($path) ?: '');
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);

        $stream = $disk->readStream($path);
        abort_unless(is_resource($stream), 404);

        $filename = basename($path);
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'profile-photo';
        $lastModified = $disk->lastModified($path);
        $fileSize = $disk->size($path);
        $etag = '"'.hash('sha256', $path.'|'.$fileSize.'|'.$lastModified).'"';

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
            // Every replacement gets a new versioned URL from StudentProfilePhoto.
            'Cache-Control' => 'public, max-age=86400, immutable',
            'ETag' => $etag,
            'Last-Modified' => gmdate(DATE_RFC7231, $lastModified),
            'Content-Length' => (string) $fileSize,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function normalisePath(string $storedPath): ?string
    {
        $path = trim(str_replace('\\', '/', $storedPath));

        // Convert old absolute local URLs to their storage-relative path.
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $parts = parse_url($path);
            $host = strtolower((string) ($parts['host'] ?? ''));
            if (! in_array($host, ['localhost', '127.0.0.1', '::1', strtolower((string) request()->getHost())], true)) {
                return null;
            }
            $path = (string) ($parts['path'] ?? '');
        }

        $path = rawurldecode($path);
        $path = ltrim($path, '/');
        // Handle legacy prefixes such as public/storage/foo and storage/foo.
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

        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return $path;
    }
}
