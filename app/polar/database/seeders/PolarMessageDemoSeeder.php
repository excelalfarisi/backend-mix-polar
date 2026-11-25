<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Data contoh percakapan POLAR untuk pengujian lokal.
 * Idempoten: tidak menghapus percakapan atau pesan yang sudah ada.
 */
class PolarMessageDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('conversation_participants')) {
            throw new RuntimeException('Tabel conversation_participants belum tersedia. Import database/polar_messages_support.sql melalui phpMyAdmin terlebih dahulu.');
        }

        DB::transaction(function (): void {
            $student = DB::table('users')
                ->where('email', 'demo.student@polar.test')
                ->where('role', 'STUDENT')
                ->first(['id_user', 'full_name']);

            if (! $student) {
                throw new RuntimeException('Akun demo.student@polar.test belum ditemukan. Jalankan PolarDemoSeeder terlebih dahulu.');
            }

            $now = now();
            $contacts = [
                [
                    'key' => 'telkom', 'email' => 'demo.company.telkom@polar.test', 'role' => 'COMPANY',
                    'full_name' => 'Bpk. Dimas Ardiansyah', 'display_name' => 'HRD Telkom Witel Lampung',
                    'organization' => 'PT Telkom Indonesia (Persero) Tbk', 'type' => 'MITRA_MAGANG', 'avatar' => 'TLK',
                    'company_name' => 'PT Telkom Indonesia (Persero) Tbk',
                    'context' => 'Frontend Web Developer Intern',
                    'messages' => [
                        ['partner', 'Halo, selamat siang. Terima kasih sudah mengajukan lamaran untuk posisi Frontend Web Developer Intern di PT Telkom Witel Lampung.', 95, false],
                        ['partner', 'Kami sudah meninjau berkas portofolio kamu di POLAR, terutama proyek Web Portal Alumni Polinela dan IoT Dashboard. Portofoliomu sesuai dengan kebutuhan tim kami.', 88, false],
                        ['student', 'Selamat siang Bapak Dimas. Terima kasih atas kesempatannya. Saya sangat antusias untuk mengikuti tahap selanjutnya.', 82, true],
                        ['partner', 'Berkas konfirmasi kamu sudah kami terima. Silakan persiapkan lingkungan coding lokal dan repositori GitHub yang relevan. Semangat!', 74, false],
                    ],
                ],
                [
                    'key' => 'agit', 'email' => 'demo.company.agit@polar.test', 'role' => 'COMPANY',
                    'full_name' => 'Ibu Rina Marlina', 'display_name' => 'Ibu Rina Marlina',
                    'organization' => 'Rekruter AGIT • Astra Graphia', 'type' => 'REKRUTER', 'avatar' => 'RN',
                    'company_name' => 'Astra Graphia Information Technology', 'context' => 'Undangan wawancara teknis magang',
                    'messages' => [
                        ['partner', 'Halo, kami ingin mengundang kamu mengikuti wawancara teknis magang. Silakan periksa tautan jadwal yang kami kirimkan.', 310, false],
                    ],
                ],
                [
                    'key' => 'fajar', 'email' => 'demo.client.fajar@polar.test', 'role' => 'CLIENT',
                    'full_name' => 'Bpk. Fajar Setiawan', 'display_name' => 'Bpk. Fajar Setiawan',
                    'organization' => 'Klien UMKM Kopi', 'type' => 'KLIEN_UMKM', 'avatar' => 'FS',
                    'client_name' => 'Klien UMKM Kopi', 'context' => 'Diskusi proyek freelance',
                    'messages' => [
                        ['partner', 'Baik mas, nanti tolong kirimkan rincian modul dan estimasi pengerjaannya ya.', 1500, false],
                    ],
                ],
                [
                    'key' => 'daffa', 'email' => 'demo.student.daffa@polar.test', 'role' => 'STUDENT',
                    'full_name' => 'Daffa Ramadhan', 'display_name' => 'Daffa Ramadhan',
                    'organization' => 'Rekan Tim Gemastik Polinela', 'type' => 'REKAN', 'avatar' => 'DR',
                    'student_number' => 'DEMO-STU-0002', 'context' => 'Kolaborasi tim Gemastik',
                    'messages' => [
                        ['partner', 'Rayhan, draft proposal Gemastik bagian frontend sudah aku perbarui. Tolong dicek ya.', 2800, true],
                    ],
                ],
                [
                    'key' => 'dosen', 'email' => 'demo.admin.dosen@polar.test', 'role' => 'ADMIN',
                    'full_name' => 'Dr. Eko Prasetyo, M.Kom.', 'display_name' => 'Dr. Eko Prasetyo, M.Kom.',
                    'organization' => 'Dosen Pembimbing PKL', 'type' => 'DOSEN', 'avatar' => 'EP',
                    'context' => 'Bimbingan Praktik Kerja Lapangan',
                    'messages' => [
                        ['partner', 'Laporan kemajuan magang bab 2 sudah saya tinjau. Ada beberapa catatan yang perlu kamu perbaiki.', 4500, true],
                    ],
                ],
                [
                    'key' => 'support', 'email' => 'demo.admin.support@polar.test', 'role' => 'ADMIN',
                    'full_name' => 'POLAR Care Support', 'display_name' => 'POLAR Care Support',
                    'organization' => 'Layanan Bantuan Resmi • Tiket #CS-8921', 'type' => 'SUPPORT', 'avatar' => 'CS',
                    'context' => 'Bantuan administrasi dan konversi SKS',
                    'messages' => [
                        ['partner', 'Pengajuan e-KRS Konversi 20 SKS kamu telah kami terima dan sedang diproses.', 6200, false],
                    ],
                ],
            ];

            foreach ($contacts as $contact) {
                $partnerUserId = $this->ensureUser($contact['email'], $contact['full_name'], $contact['role'], $now);
                $this->ensureRoleProfile($contact, $partnerUserId, $now);

                $conversationId = $this->findOrCreateConversation((int) $student->id_user, $partnerUserId, $now, $contact);

                DB::table('conversation_participants')->updateOrInsert(
                    ['id_conversation' => $conversationId, 'id_user' => (int) $student->id_user],
                    [
                        'participant_type' => 'STUDENT',
                        'display_name' => $student->full_name,
                        'organization_name' => 'Mahasiswa POLAR',
                        'avatar_label' => 'AF',
                        'is_primary_contact' => 0,
                        'updated_at' => $now,
                    ]
                );

                DB::table('conversation_participants')->updateOrInsert(
                    ['id_conversation' => $conversationId, 'id_user' => $partnerUserId],
                    [
                        'participant_type' => $contact['type'],
                        'display_name' => $contact['display_name'],
                        'organization_name' => $contact['organization'],
                        'avatar_label' => $contact['avatar'],
                        'is_primary_contact' => 1,
                        'updated_at' => $now,
                    ]
                );

                if (! DB::table('messages')->where('id_conversation', $conversationId)->exists()) {
                    foreach ($contact['messages'] as [$sender, $text, $minutesAgo, $isRead]) {
                        $sentAt = Carbon::now()->subMinutes($minutesAgo);
                        DB::table('messages')->insert([
                            'id_conversation' => $conversationId,
                            'id_user' => $sender === 'student' ? (int) $student->id_user : $partnerUserId,
                            'message' => $text,
                            'attachment_url' => null,
                            'sent_at' => $sentAt,
                            'read_at' => $isRead ? $sentAt->copy()->addMinute() : null,
                        ]);
                    }
                }

                DB::table('conversations')->where('id_conversation', $conversationId)->update([
                    'context_type' => in_array($contact['type'], ['MITRA_MAGANG', 'REKRUTER'], true) ? 'JOB' : null,
                    'context_label' => $contact['context'],
                    'updated_at' => now(),
                ]);
            }
        });
    }

    private function ensureUser(string $email, string $name, string $role, $now): int
    {
        $existing = DB::table('users')->where('email', $email)->first(['id_user']);
        $values = [
            'full_name' => $name,
            'password' => Hash::make('PolarDemo2026!'),
            'role' => $role,
            'updated_at' => $now,
        ];

        if ($existing) {
            DB::table('users')->where('id_user', $existing->id_user)->update($values);
            return (int) $existing->id_user;
        }

        return (int) DB::table('users')->insertGetId($values + [
            'email' => $email,
            'phone' => null,
            'created_at' => $now,
        ]);
    }

    private function ensureRoleProfile(array $contact, int $userId, $now): void
    {
        if ($contact['role'] === 'COMPANY') {
            DB::table('companies')->updateOrInsert(
                ['id_user' => $userId],
                [
                    'company_name' => $contact['company_name'],
                    'description' => 'Akun perusahaan demo untuk pengujian fitur Pesan & Diskusi POLAR.',
                    'address' => $contact['organization'],
                    'website' => null,
                    'updated_at' => $now,
                ]
            );
        } elseif ($contact['role'] === 'CLIENT') {
            DB::table('clients')->updateOrInsert(
                ['id_user' => $userId],
                ['client_name' => $contact['client_name'], 'updated_at' => $now]
            );
        } elseif ($contact['role'] === 'STUDENT') {
            DB::table('students')->updateOrInsert(
                ['id_user' => $userId],
                [
                    'student_number' => $contact['student_number'],
                    'name' => $contact['full_name'],
                    'bio' => 'Akun rekan mahasiswa demo untuk uji percakapan POLAR.',
                    'updated_at' => $now,
                ]
            );
        } elseif ($contact['role'] === 'ADMIN') {
            DB::table('admins')->updateOrInsert(
                ['id_user' => $userId],
                ['updated_at' => $now]
            );
        }
    }

    private function findOrCreateConversation(int $studentUserId, int $partnerUserId, $now, array $contact): int
    {
        $shared = DB::table('conversation_participants as student_participant')
            ->join('conversation_participants as partner_participant', 'partner_participant.id_conversation', '=', 'student_participant.id_conversation')
            ->where('student_participant.id_user', $studentUserId)
            ->where('partner_participant.id_user', $partnerUserId)
            ->value('student_participant.id_conversation');

        if ($shared) {
            return (int) $shared;
        }

        return (int) DB::table('conversations')->insertGetId([
            'created_at' => $now,
            'updated_at' => $now,
            'context_type' => null,
            'context_id' => null,
            'context_label' => $contact['context'],
        ]);
    }
}
