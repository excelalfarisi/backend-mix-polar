<?php

namespace App\Support;

final class ClientProfilePhoto
{
    public static function url(?string $storedPath, string|int|null $clientId): ?string
    {
        $storedPath = trim((string) $storedPath);
        $clientId = trim((string) $clientId);

        if ($storedPath === '' || $clientId === '') {
            return null;
        }

        if (filter_var($storedPath, FILTER_VALIDATE_URL)) {
            $parts = parse_url($storedPath);
            $host = strtolower((string) ($parts['host'] ?? ''));
            $localHosts = ['localhost', '127.0.0.1', '::1', strtolower((string) request()->getHost())];
            if (! in_array($host, $localHosts, true)) {
                return $storedPath;
            }
        }

        // The path is a UUID-named file. Changing the stored file changes this
        // token, so browser/Livewire cannot keep showing a previous avatar.
        $version = substr(hash('sha256', $storedPath), 0, 16);

        return route('client.profile-photo', ['client' => $clientId], false).'?v='.$version;
    }
}
