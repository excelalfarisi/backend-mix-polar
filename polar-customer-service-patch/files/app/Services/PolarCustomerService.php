<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PolarCustomerService
{
    /**
     * Return the existing one-to-one Customer Service thread for a stakeholder,
     * or create it with the first configured Admin profile as the support contact.
     */
    public static function ensureConversationForUser(int $userId): int
    {
        foreach (['users', 'admins', 'conversations', 'conversation_participants', 'messages'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia. Chat Customer Service belum dapat digunakan.");
            }
        }

        if (! Schema::hasColumn('conversations', 'context_type')) {
            throw new RuntimeException('Kolom conversations.context_type belum tersedia. Pastikan database/polar_messages_support.sql sudah diimpor.');
        }

        return DB::transaction(function () use ($userId): int {
            // Lock the requesting account to avoid creating two CS threads on rapid double-clicks.
            $user = DB::table('users')->where('id_user', $userId)->lockForUpdate()->first();
            if (! $user || ! in_array(strtoupper((string) $user->role), ['STUDENT', 'CLIENT', 'COMPANY'], true)) {
                throw new RuntimeException('Hanya akun Mahasiswa, Klien, dan Perusahaan yang dapat menghubungi Customer Service.');
            }

            $existingId = DB::table('conversations as c')
                ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'c.id_conversation')
                ->where('c.context_type', 'CUSTOMER_SERVICE')
                ->where('cp.id_user', $userId)
                ->value('c.id_conversation');

            if ($existingId) {
                return (int) $existingId;
            }

            $admin = DB::table('admins as a')
                ->join('users as u', 'u.id_user', '=', 'a.id_user')
                ->where('u.role', 'ADMIN')
                ->orderBy('a.id_admin')
                ->first(['u.id_user', 'u.full_name']);

            if (! $admin) {
                throw new RuntimeException('Akun Admin POLAR belum memiliki profil administrator. Hubungi pengelola sistem.');
            }

            $role = strtoupper((string) $user->role);
            [$requesterName, $organization, $avatar] = self::requesterProfile($userId, $role, (string) ($user->full_name ?? 'Pengguna POLAR'));
            $now = now();

            $conversationData = self::onlyColumns('conversations', [
                'context_type' => 'CUSTOMER_SERVICE',
                'context_id' => null,
                'context_label' => 'CS POLAR — Customer Service Resmi',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $conversationId = (int) DB::table('conversations')->insertGetId($conversationData, 'id_conversation');

            $participantRows = [
                [
                    'id_conversation' => $conversationId,
                    'id_user' => $userId,
                    'participant_type' => $role,
                    'display_name' => $requesterName,
                    'organization_name' => $organization,
                    'avatar_label' => $avatar,
                    'is_primary_contact' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id_conversation' => $conversationId,
                    'id_user' => (int) $admin->id_user,
                    'participant_type' => 'SUPPORT',
                    'display_name' => 'CS POLAR',
                    'organization_name' => 'Customer Service Politeknik Negeri Lampung',
                    'avatar_label' => 'CS',
                    'is_primary_contact' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ];

            foreach ($participantRows as $participant) {
                DB::table('conversation_participants')->insert(self::onlyColumns('conversation_participants', $participant));
            }

            return $conversationId;
        });
    }

    private static function requesterProfile(int $userId, string $role, string $fallbackName): array
    {
        if ($role === 'STUDENT' && Schema::hasTable('students')) {
            $student = DB::table('students')->where('id_user', $userId)->first(['name', 'student_number']);
            $name = $student->name ?? $fallbackName;
            $organization = 'Mahasiswa POLAR'.(! empty($student?->student_number) ? ' • '.$student->student_number : '');
            return [$name, $organization, self::initials($name, 'ST')];
        }

        if ($role === 'CLIENT' && Schema::hasTable('clients')) {
            $client = DB::table('clients')->where('id_user', $userId)->first(['client_name']);
            $name = $client->client_name ?? $fallbackName;
            return [$name, $name, self::initials($name, 'CL')];
        }

        if ($role === 'COMPANY' && Schema::hasTable('companies')) {
            $company = DB::table('companies')->where('id_user', $userId)->first(['company_name']);
            $name = $company->company_name ?? $fallbackName;
            return [$fallbackName, $name, self::initials($name, 'CO')];
        }

        $default = match ($role) {
            'STUDENT' => 'Mahasiswa POLAR',
            'CLIENT' => 'Klien POLAR',
            'COMPANY' => 'Perusahaan POLAR',
            default => 'Pengguna POLAR',
        };

        return [$fallbackName, $default, self::initials($fallbackName, 'PL')];
    }

    private static function initials(string $name, string $fallback): string
    {
        $initials = collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : $fallback;
    }

    private static function onlyColumns(string $table, array $values): array
    {
        $columns = array_flip(Schema::getColumnListing($table));
        return array_intersect_key($values, $columns);
    }
}
