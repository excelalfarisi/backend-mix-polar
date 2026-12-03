<?php

namespace App\Support;

final class CompanyAccountPhoto
{
    public static function url(?string $storedPath, string|int|null $companyId, string|int|null $userId): ?string
    {
        $storedPath = trim((string) $storedPath);
        $companyId = trim((string) $companyId);
        $userId = trim((string) $userId);

        if ($storedPath === '' || $companyId === '' || $userId === '') {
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

        $version = substr(hash('sha256', $storedPath), 0, 12);
        return route('company.account-photo', [
            'company' => $companyId,
            'user' => $userId,
        ], false).'?v='.$version;
    }
}
