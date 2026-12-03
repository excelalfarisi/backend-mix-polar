<?php

namespace App\Support;

/**
 * Builds a stable same-origin URL for a student's public profile photo.
 * Local files are served through StudentProfilePhotoController so the URL
 * does not depend on APP_URL, the public/storage symlink, or the current port.
 */
final class StudentProfilePhoto
{
    public static function url(?string $storedPath, string|int|null $studentId): ?string
    {
        $storedPath = trim((string) $storedPath);
        $studentId = trim((string) $studentId);

        if ($storedPath === '' || $studentId === '') {
            return null;
        }

        // The upload flow stores a new, unique file path for every replacement.
        // Including a deterministic version in the URL prevents browsers and
        // proxies from showing a cached previous photo after the database changes.
        $version = substr(hash('sha256', $storedPath), 0, 16);

        if (filter_var($storedPath, FILTER_VALIDATE_URL)) {
            $parts = parse_url($storedPath);
            $host = strtolower((string) ($parts['host'] ?? ''));
            $currentHost = strtolower((string) request()->getHost());
            $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1', $currentHost], true);

            // Keep remote photo URLs, but version them too so an updated remote
            // reference does not reuse the browser cache of the previous image.
            if (! $isLocalHost) {
                return self::appendVersion($storedPath, $version);
            }
        }

        $url = route('student.profile-photo', ['student' => $studentId], false);

        return self::appendVersion($url, $version);
    }

    private static function appendVersion(string $url, string $version): string
    {
        $fragment = '';
        $fragmentPosition = strpos($url, '#');
        if ($fragmentPosition !== false) {
            $fragment = substr($url, $fragmentPosition);
            $url = substr($url, 0, $fragmentPosition);
        }

        $separator = str_contains($url, '?') ? '&' : '?';

        return $url.$separator.'polar_photo='.$version.$fragment;
    }
}
