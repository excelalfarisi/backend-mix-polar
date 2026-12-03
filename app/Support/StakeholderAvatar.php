<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves profile-photo URLs and public profile destinations for POLAR users.
 * Keep this helper compatible with the Freelance Marketplace and chat components.
 */
final class StakeholderAvatar
{
    private static array $photoCache = [];
    private static array $profileCache = [];

    public static function urlForUser(string|int|null $userId, ?string $role): ?string
    {
        $userId = (int) $userId;
        $role = strtoupper(trim((string) $role));
        if ($userId <= 0) {
            return null;
        }

        $cacheKey = $role.':'.$userId;
        if (array_key_exists($cacheKey, self::$photoCache)) {
            return self::$photoCache[$cacheKey];
        }

        $url = null;

        if ($role === 'CLIENT' && Schema::hasTable('clients')) {
            $client = DB::table('clients')
                ->where('id_user', $userId)
                ->first(['id_client', 'profile_photo']);

            $url = $client
                ? ClientProfilePhoto::url($client->profile_photo, $client->id_client)
                : null;
        } elseif ($role === 'COMPANY' && Schema::hasTable('companies')) {
            $companyQuery = DB::table('companies as c')->where('c.id_user', $userId);

            if (Schema::hasTable('company_collaborators')) {
                $companyQuery->orWhereExists(function ($query) use ($userId): void {
                    $query->selectRaw('1')
                        ->from('company_collaborators as cc')
                        ->whereColumn('cc.id_company', 'c.id_company')
                        ->where('cc.id_user', $userId)
                        ->where('cc.is_active', 1);
                });
            }

            $company = $companyQuery
                ->select('c.id_company')
                ->orderByRaw('c.id_user = ? DESC', [$userId])
                ->first();

            if ($company && Schema::hasTable('company_account_profiles')) {
                $path = DB::table('company_account_profiles')
                    ->where('id_company', $company->id_company)
                    ->where('id_user', $userId)
                    ->value('profile_photo');

                $url = CompanyAccountPhoto::url($path, $company->id_company, $userId);
            }
        } elseif ($role === 'STUDENT' && Schema::hasTable('students')) {
            $student = DB::table('students')
                ->where('id_user', $userId)
                ->first(['id_student', 'profile_photo']);

            $url = $student
                ? StudentProfilePhoto::url($student->profile_photo, $student->id_student)
                : null;
        }

        self::$photoCache[$cacheKey] = $url;
        return $url;
    }

    /**
     * Returns a local public-profile URL for the given user and role.
     * This method is intentionally present because Marketplace.php and the
     * stakeholder chat components call it when building counterparty links.
     */
    public static function profileUrlForUser(string|int|null $userId, ?string $role): ?string
    {
        $userId = (int) $userId;
        $role = strtoupper(trim((string) $role));
        if ($userId <= 0) {
            return null;
        }

        $cacheKey = $role.':'.$userId;
        if (array_key_exists($cacheKey, self::$profileCache)) {
            return self::$profileCache[$cacheKey];
        }

        $url = null;

        if ($role === 'STUDENT' && Schema::hasTable('students')) {
            $studentId = DB::table('students')
                ->where('id_user', $userId)
                ->value('id_student');

            if ($studentId) {
                $url = Route::has('freelancer.public')
                    ? route('freelancer.public', ['student' => $studentId], false)
                    : url('/freelancer/'.rawurlencode((string) $studentId));
            }
        } elseif ($role === 'CLIENT' && Schema::hasTable('clients')) {
            $exists = DB::table('clients')->where('id_user', $userId)->exists();

            if ($exists) {
                $url = Route::has('stakeholder.public-profile')
                    ? route('stakeholder.public-profile', ['role' => 'client', 'user' => $userId], false)
                    : url('/profil/client/'.$userId);
            }
        } elseif ($role === 'COMPANY' && Schema::hasTable('companies')) {
            $companyQuery = DB::table('companies as c')->where('c.id_user', $userId);

            if (Schema::hasTable('company_collaborators')) {
                $companyQuery->orWhereExists(function ($query) use ($userId): void {
                    $query->selectRaw('1')
                        ->from('company_collaborators as cc')
                        ->whereColumn('cc.id_company', 'c.id_company')
                        ->where('cc.id_user', $userId)
                        ->where('cc.is_active', 1);
                });
            }

            if ($companyQuery->exists()) {
                $url = Route::has('stakeholder.public-profile')
                    ? route('stakeholder.public-profile', ['role' => 'company', 'user' => $userId], false)
                    : url('/profil/company/'.$userId);
            }
        }

        self::$profileCache[$cacheKey] = $url;
        return $url;
    }
}
