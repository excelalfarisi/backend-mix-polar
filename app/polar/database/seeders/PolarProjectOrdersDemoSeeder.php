<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Creates three local-only sample POLAR service orders for the configured demo student.
 * Idempotent: rerunning updates only records keyed by the reserved demo client emails/titles.
 * It never marks payments as PAID and never creates escrow or wallet disbursement records.
 */
class PolarProjectOrdersDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Seeder proyek demo hanya boleh dijalankan pada APP_ENV=local.');
        }

        foreach (['users', 'students', 'clients', 'conversations', 'customer_offers', 'orders', 'order_status_histories', 'payments'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} tidak ditemukan di database POLAR.");
            }
        }

        $student = $this->findDemoStudent();
        $studentId = (int) $student->id_student;
        $now = now();
        $today = Carbon::today();

        $projects = [
            [
                'key' => 'pahawang',
                'client_email' => 'demo.project.pahawang@polar.test',
                'client_user_name' => 'Kontak Demo Dinas Pariwisata',
                'client_name' => 'Dinas Pariwisata Kab. Pesawaran (Bpk. Hendra)',
                'phone' => '080000001501',
                'title' => 'Redesain UI/UX Landing Page Wisata Pahawang',
                'description' => '[DATA DEMO LOKAL] Redesain landing page promosi wisata Pahawang, termasuk struktur informasi, desain responsif, dan komponen UI.',
                'price' => 1500000,
                'deadline' => $today->copy()->addDays(10)->toDateString(),
                'offer_status' => 'ACCEPTED',
                'order_status' => 'IN_PROGRESS',
                'code' => 'PRJ-8821',
                'progress' => 75,
                'stage' => 2,
                'stages' => 3,
                'progress_note' => 'Data progres simulasi untuk pengujian tampilan lokal.',
                'history' => [
                    ['WAITING_CONFIRMATION', 'Pesanan demo dibuat dan dikonfirmasi untuk pengujian lokal.'],
                    ['IN_PROGRESS', 'Status pengerjaan demo diaktifkan untuk menguji kartu proyek.'],
                ],
            ],
            [
                'key' => 'agritech',
                'client_email' => 'demo.project.agritech@polar.test',
                'client_user_name' => 'Kontak Demo Startup AgriTech',
                'client_name' => 'Startup AgriTech Solusindo',
                'phone' => '080000001502',
                'title' => 'Pembuatan Modul REST API Sistem Presensi Mahasiswa',
                'description' => '[DATA DEMO LOKAL] Pengembangan REST API untuk sistem presensi mahasiswa, autentikasi JWT, dan generator QR Code dinamis.',
                'price' => 2200000,
                'deadline' => $today->copy()->addDays(12)->toDateString(),
                'offer_status' => 'ACCEPTED',
                'order_status' => 'REVISION',
                'code' => 'PRJ-8819',
                'progress' => 33,
                'stage' => 2,
                'stages' => 3,
                'progress_note' => 'Satu dari tiga checklist revisi ditandai selesai pada data demo.',
                'history' => [
                    ['WAITING_CONFIRMATION', 'Pesanan demo dibuat dan dikonfirmasi untuk pengujian lokal.'],
                    ['IN_PROGRESS', 'Pengerjaan modul REST API demo dimulai.'],
                    ['REVISION', 'Permintaan revisi teknis demo dibuat untuk menguji halaman feedback.'],
                ],
            ],
            [
                'key' => 'agrotech',
                'client_email' => 'demo.project.agrotech@polar.test',
                'client_user_name' => 'Kontak Demo PT Digital Agrotech',
                'client_name' => 'PT Digital Agrotech',
                'phone' => '080000001503',
                'title' => 'Pembuatan Dashboard Monitoring Pupuk',
                'description' => '[DATA DEMO LOKAL] Pembuatan dashboard monitoring stok dan distribusi pupuk untuk menguji tab menunggu pembayaran.',
                'price' => 2500000,
                'deadline' => $today->copy()->addDays(15)->toDateString(),
                'offer_status' => 'PENDING',
                'order_status' => 'WAITING_CONFIRMATION',
                'code' => 'PRJ-8804',
                'progress' => 0,
                'stage' => 0,
                'stages' => 3,
                'progress_note' => 'Belum dimulai; menunggu konfirmasi dan pembayaran pada skenario demo.',
                'history' => [
                    ['WAITING_CONFIRMATION', 'Pesanan demo menunggu konfirmasi dan pembayaran klien.'],
                ],
            ],
        ];

        DB::transaction(function () use ($projects, $studentId, $now): void {
            foreach ($projects as $project) {
                $clientId = $this->ensureDemoClient($project, $now);
                $offer = $this->ensureOffer($project, $clientId, $studentId, $now);
                $orderId = $this->ensureOrder($project, $offer->id_offer, $clientId, $studentId, $now);

                $this->seedOrderHistory($project, $orderId, $now);
                $this->seedPendingPayment($project, $orderId);
                $this->seedProgress($project, $orderId, $now);
                $this->seedMetadata($project, $orderId, $now);
                $this->seedRevisionFeedback($project, $orderId, $now);

                $this->command?->line(sprintf(
                    'Siap: %s | %s | %s',
                    $project['code'],
                    $project['order_status'],
                    $project['title']
                ));
            }
        });

        $this->command?->info('Tiga pesanan demo berhasil disiapkan untuk mahasiswa ID '.$studentId.'.');
        $this->command?->warn('Semua pesanan diberi deskripsi DATA DEMO LOKAL. Tidak ada pembayaran PAID, escrow terkunci, atau pencairan wallet yang dibuat.');
    }

    private function findDemoStudent(): object
    {
        $email = config('polar.demo_student_email', 'demo.student@polar.test');
        $student = DB::table('students')
            ->join('users', 'users.id_user', '=', 'students.id_user')
            ->where('users.email', $email)
            ->where('users.role', 'STUDENT')
            ->select('students.id_student', 'students.name', 'users.email')
            ->first();

        if ($student) {
            return $student;
        }

        $fallbacks = DB::table('students')
            ->join('users', 'users.id_user', '=', 'students.id_user')
            ->where('users.role', 'STUDENT')
            ->where(function ($query) {
                $query->where('users.full_name', 'like', '%Ahmad Fauzi%')
                    ->orWhere('students.name', 'like', '%Ahmad Fauzi%');
            })
            ->select('students.id_student', 'students.name', 'users.email')
            ->limit(2)
            ->get();

        if ($fallbacks->count() === 1) {
            return $fallbacks->first();
        }

        if ($fallbacks->count() > 1) {
            throw new RuntimeException('Ditemukan lebih dari satu mahasiswa bernama Ahmad Fauzi. Atur POLAR_DEMO_STUDENT_EMAIL di .env agar tepat satu akun yang dipakai.');
        }

        throw new RuntimeException("Mahasiswa demo tidak ditemukan. Pastikan akun {$email} tersedia atau atur POLAR_DEMO_STUDENT_EMAIL di .env.");
    }

    private function ensureDemoClient(array $project, $now): int
    {
        $user = DB::table('users')->where('email', $project['client_email'])->first(['id_user']);
        $userValues = [
            'full_name' => $project['client_user_name'],
            'password' => Hash::make('PolarDemo2026!'),
            'phone' => $project['phone'],
            'role' => 'CLIENT',
            'updated_at' => $now,
        ];

        if ($user) {
            $userId = (int) $user->id_user;
            DB::table('users')->where('id_user', $userId)->update($userValues);
        } else {
            $userId = (int) DB::table('users')->insertGetId($userValues + [
                'email' => $project['client_email'],
                'created_at' => $now,
            ]);
        }

        $client = DB::table('clients')->where('id_user', $userId)->first(['id_client']);
        $clientValues = [
            'client_name' => $project['client_name'],
            'phone' => $project['phone'],
            'updated_at' => $now,
        ];

        if ($client) {
            $clientId = (int) $client->id_client;
            DB::table('clients')->where('id_client', $clientId)->update($clientValues);
            return $clientId;
        }

        return (int) DB::table('clients')->insertGetId($clientValues + [
            'id_user' => $userId,
            'profile_photo' => null,
            'created_at' => $now,
        ]);
    }

    private function ensureOffer(array $project, int $clientId, int $studentId, $now): object
    {
        $offer = DB::table('customer_offers')
            ->where('id_client', $clientId)
            ->where('id_student', $studentId)
            ->where('title', $project['title'])
            ->first(['id_offer', 'id_conversation']);

        if ($offer) {
            DB::table('customer_offers')->where('id_offer', $offer->id_offer)->update([
                'description' => $project['description'],
                'price' => $project['price'],
                'deadline' => $project['deadline'],
                'status' => $project['offer_status'],
            ]);
            return $offer;
        }

        $conversationId = (int) DB::table('conversations')->insertGetId([
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $offerId = (int) DB::table('customer_offers')->insertGetId([
            'id_conversation' => $conversationId,
            'id_client' => $clientId,
            'id_student' => $studentId,
            'title' => $project['title'],
            'description' => $project['description'],
            'price' => $project['price'],
            'deadline' => $project['deadline'],
            'status' => $project['offer_status'],
            'created_at' => $now,
        ]);

        return (object) ['id_offer' => $offerId, 'id_conversation' => $conversationId];
    }

    private function ensureOrder(array $project, int $offerId, int $clientId, int $studentId, $now): int
    {
        $existing = DB::table('orders')->where('id_offer', $offerId)->first(['id_order']);
        $values = [
            'id_gig' => null,
            'id_package' => null,
            'id_client' => $clientId,
            'id_student' => $studentId,
            'price' => $project['price'],
            'deadline' => $project['deadline'],
            'status' => $project['order_status'],
            'updated_at' => $now,
        ];

        if ($existing) {
            DB::table('orders')->where('id_order', $existing->id_order)->update($values);
            return (int) $existing->id_order;
        }

        return (int) DB::table('orders')->insertGetId($values + [
            'id_offer' => $offerId,
            'created_at' => $now,
        ]);
    }

    private function seedOrderHistory(array $project, int $orderId, $now): void
    {
        foreach ($project['history'] as $index => [$status, $notes]) {
            $exists = DB::table('order_status_histories')
                ->where('id_order', $orderId)
                ->where('status', $status)
                ->where('notes', $notes)
                ->exists();

            if (! $exists) {
                DB::table('order_status_histories')->insert([
                    'id_order' => $orderId,
                    'status' => $status,
                    'notes' => $notes,
                    'changed_at' => Carbon::parse($now)->subDays(count($project['history']) - $index),
                ]);
            }
        }
    }

    private function seedPendingPayment(array $project, int $orderId): void
    {
        if ($project['order_status'] !== 'WAITING_CONFIRMATION') {
            return;
        }

        $exists = DB::table('payments')->where('id_order', $orderId)->exists();
        if (! $exists) {
            DB::table('payments')->insert([
                'id_order' => $orderId,
                'amount' => $project['price'],
                'payment_method' => 'DEMO - belum dibayar',
                'gateway_transaction_id' => null,
                'status' => 'PENDING',
                'paid_at' => null,
            ]);
        }
    }

    private function seedProgress(array $project, int $orderId, $now): void
    {
        if (! Schema::hasTable('order_project_progress')) {
            return;
        }

        DB::table('order_project_progress')->updateOrInsert(
            ['id_order' => $orderId],
            [
                'progress_percent' => $project['progress'],
                'current_stage' => $project['stage'],
                'total_stages' => $project['stages'],
                'progress_note' => $project['progress_note'],
                'updated_by_user_id' => null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
    }

    private function seedMetadata(array $project, int $orderId, $now): void
    {
        if (! Schema::hasTable('order_project_metadata')) {
            return;
        }

        $values = [
            'project_code' => $project['code'],
            'project_channel' => 'FREELANCE',
            'client_organization' => $project['client_name'],
            'project_summary' => $project['description'],
            'updated_at' => $now,
            'created_at' => $now,
        ];

        if ($project['key'] === 'agritech') {
            $values['client_pic_name'] = 'Bpk. Wisnu Wardhana (Demo)';
            $values['client_pic_position'] = 'Lead Backend (Demo)';
        }

        DB::table('order_project_metadata')->updateOrInsert(['id_order' => $orderId], $values);
    }

    private function seedRevisionFeedback(array $project, int $orderId, $now): void
    {
        if ($project['order_status'] !== 'REVISION' || ! Schema::hasTable('order_revision_requests')) {
            return;
        }

        $exists = DB::table('order_revision_requests')
            ->where('id_order', $orderId)
            ->where('revision_number', 1)
            ->first(['id_revision']);

        if ($exists) {
            return;
        }

        $feedback = 'DATA DEMO LOKAL: Mohon sesuaikan endpoint autentikasi JWT dengan refresh-token rotation dan tambahkan timestamp serta koordinat geofence pada payload QR Code. Ini hanya data uji untuk tampilan revisi, bukan instruksi dari klien nyata.';
        $revisionId = (int) DB::table('order_revision_requests')->insertGetId([
            'id_order' => $orderId,
            'revision_number' => 1,
            'revision_limit' => 3,
            'review_phase' => 'TAHAP REVIEW TEKNIS (DEMO)',
            'request_title' => 'Catatan Permintaan Revisi (Data Demo)',
            'requested_by_name' => 'Bpk. Wisnu Wardhana (Demo)',
            'requested_by_role' => 'Lead Backend • Data Demo',
            'feedback_text' => $feedback,
            'compliance_label' => 'Contoh checklist teknis — bukan verifikasi BAAK',
            'requested_at' => $now,
            'deadline_at' => Carbon::parse($now)->addDays(3),
            'status' => 'OPEN',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (Schema::hasTable('order_revision_checklist')) {
            // Insert each checklist row separately. The completed item has extra
            // resolved/verification fields, so a multi-row insert would produce
            // mismatched column counts in MySQL/MariaDB.
            $checklistItems = [
                [
                    'id_revision' => $revisionId,
                    'item_title' => 'Penyesuaian endpoint refresh token JWT',
                    'description' => 'Contoh item revisi demo untuk menguji checklist detail proyek.',
                    'endpoint_label' => 'POST /api/v1/auth/refresh',
                    'module_label' => 'Security & Auth',
                    'priority' => 'Prioritas Tinggi',
                    'status' => 'OPEN',
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id_revision' => $revisionId,
                    'item_title' => 'Penambahan timestamp dan geofence pada payload QR',
                    'description' => 'Contoh item revisi demo untuk pengujian checklist detail proyek.',
                    'endpoint_label' => 'POST /attendance/generate-qr',
                    'module_label' => 'Presensi Dinamis',
                    'priority' => 'Prioritas Tinggi',
                    'status' => 'OPEN',
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id_revision' => $revisionId,
                    'item_title' => 'Pemeriksaan integrasi skema basis data',
                    'description' => 'Contoh item yang diselesaikan pada data demo.',
                    'endpoint_label' => null,
                    'module_label' => 'Database',
                    'priority' => 'Selesai (Demo)',
                    'status' => 'DONE',
                    'resolved_note' => 'Selesai pada data simulasi lokal.',
                    'verified_by' => 'PIC Demo',
                    'verified_at' => $now,
                    'sort_order' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ];

            foreach ($checklistItems as $item) {
                DB::table('order_revision_checklist')->insert($item);
            }
        }
    }
}
