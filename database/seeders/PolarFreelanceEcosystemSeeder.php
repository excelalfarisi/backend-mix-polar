<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Connected local-only accounts and safe marketplace scenarios.
 * This seeder never creates a fake PAID payment, refund, or wallet payout.
 */
class PolarFreelanceEcosystemSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'PolarDemo2026!';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('PolarFreelanceEcosystemSeeder hanya boleh dijalankan pada local/testing.');
        }
        foreach (['users', 'students', 'clients', 'companies', 'admins', 'student_freelance_services'] as $table) {
            if (! Schema::hasTable($table)) throw new RuntimeException("Tabel {$table} belum tersedia. Jalankan migration lebih dahulu.");
        }

        DB::transaction(function (): void {
            $now = now();
            $studentOneUser = $this->ensureUser('demo.student@polar.test', 'Mahasiswa Demo POLAR Dhani', 'STUDENT', '080000000000');
            $studentTwoUser = $this->ensureUser('demo.student.daffa@polar.test', 'Daffa Ramadhan', 'STUDENT', '080000000002');
            $clientUser = $this->ensureUser('demo.project.pahawang@polar.test', 'Kontak Demo Dinas Pariwisata', 'CLIENT', '080000001501');
            $clientTwoUser = $this->ensureUser('demo.project.agritech@polar.test', 'Kontak Demo Startup AgriTech', 'CLIENT', '080000001502');
            $companyUser = $this->ensureUser('demo.company.telkom@polar.test', 'Bpk. Dimas Ardiansyah', 'COMPANY', '0721000001');
            $companyTwoUser = $this->ensureUser('demo.company.agro@polar.test', 'Akun Demo Agro Tech', 'COMPANY', '0721000002');
            $adminUser = $this->ensureUser('demo.admin.dosen@polar.test', 'Dr. Eko Prasetyo, M.Kom.', 'ADMIN', null);

            $studentOne = $this->ensureStudent($studentOneUser, 'DEMO-TRPL-0001', 'Mahasiswa Demo POLAR Dhani', 'Mahasiswa TRPL yang berfokus pada pengembangan aplikasi web dan integrasi sistem.');
            $studentTwo = $this->ensureStudent($studentTwoUser, 'DEMO-STU-0002', 'Daffa Ramadhan', 'Mahasiswa POLAR yang berfokus pada desain antarmuka dan implementasi frontend.');
            $clientOne = $this->ensureClient($clientUser, 'Dinas Pariwisata Kab. Pesawaran', '080000001501');
            $clientTwo = $this->ensureClient($clientTwoUser, 'Startup AgriTech Solusindo', '080000001502');
            $companyOne = $this->ensureCompany($companyUser, 'PT Telkom Indonesia (Persero) Tbk', 'Witel Lampung', '0721000001');
            $companyTwo = $this->ensureCompany($companyTwoUser, 'CV Agro Tech Nusantara', 'Natar, Lampung Selatan', '0721000002');
            $this->ensureAdmin($adminUser);

            $this->ensureProfileDetail($studentOne, 'Mahasiswa TRPL yang tertarik pada pengembangan website, Laravel, REST API, dan keamanan aplikasi.', 'Bandar Lampung');
            $this->ensureProfileDetail($studentTwo, 'Mahasiswa POLAR yang tertarik pada UI/UX, desain sistem, dan pengembangan frontend.', 'Lampung Selatan');

            $serviceOne = $this->ensureService($studentOne, 'Pengembangan Website Laravel', 'Website & Web App', 'Pembuatan website responsif menggunakan Laravel, MySQL, autentikasi, dashboard, dan integrasi REST API. Ruang lingkup dan harga final disepakati melalui negosiasi.', 1500000);
            $serviceTwo = $this->ensureService($studentTwo, 'Desain UI/UX Aplikasi', 'UI/UX & Riset Desain', 'Perancangan alur pengguna, wireframe, design system, dan prototype aplikasi menggunakan Figma. Hasil dan harga final ditetapkan bersama melalui negosiasi.', 900000);

            $this->ensurePortfolio($studentOne, 'Dashboard Monitoring Laravel', 'Website & Web App', 'Contoh portofolio demo untuk dashboard monitoring dengan komponen ringkasan, tabel data, filter, dan autentikasi.', 'Laravel, MySQL, Tailwind CSS');
            $this->ensurePortfolio($studentTwo, 'Prototype Aplikasi Layanan Publik', 'UI/UX & Riset Desain', 'Contoh portofolio demo yang berisi user flow, wireframe, dan prototype aplikasi layanan publik.', 'Figma, User Research, Design System');

            if (Schema::hasTable('student_freelance_reputations')) {
                foreach ([$studentOne, $studentTwo] as $studentId) {
                    DB::table('student_freelance_reputations')->updateOrInsert(['id_student' => $studentId], [
                        'reputation_score' => 60, 'average_rating' => 0, 'review_count' => 0,
                        'jobs_total' => 0, 'jobs_completed' => 0, 'jobs_active' => 0, 'jobs_cancelled' => 0,
                        'calculated_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            // Client -> student: open negotiation (no payment is created).
            $this->ensureNegotiationScenario(
                'DEMO-FREELANCE-NEGOTIATE-01', $serviceOne, 'CLIENT', $clientOne, null,
                $studentOne, $studentOneUser, $clientUser, 'NEGOTIATING', 1250000,
                'Website informasi destinasi wisata Pesawaran',
                'Membuat halaman publik responsif untuk informasi destinasi, fasilitas, galeri, dan formulir pertanyaan pengunjung.',
                ['Halaman beranda dan daftar destinasi', 'Halaman detail destinasi', 'Panel admin sederhana'], false
            );

            // Company -> second student: both parties have locked the same offer; student can accept or reject.
            $this->ensureNegotiationScenario(
                'DEMO-FREELANCE-LOCKED-02', $serviceTwo, 'COMPANY', null, $companyOne,
                $studentTwo, $studentTwoUser, $companyUser, 'AGREEMENT_LOCKED', 1750000,
                'Prototype dashboard layanan pelanggan',
                'Menyusun desain responsif dashboard layanan pelanggan, termasuk halaman ringkasan, daftar tiket, dan detail tiket.',
                ['User flow', 'Wireframe desktop dan mobile', 'Prototype interaktif Figma'], true
            );
        });

        $this->command?->info('Ekosistem demo Freelance POLAR siap: 2 mahasiswa, 2 klien, 2 perusahaan, 1 admin, 2 jasa, 2 portofolio, serta 2 skenario negosiasi terhubung.');
        $this->command?->warn('Password demo: '.self::DEMO_PASSWORD.' — hanya untuk local/testing. Seeder tidak membuat pembayaran PAID atau mengarang transaksi escrow.');
    }

    private function ensureUser(string $email, string $name, string $role, ?string $phone): int
    {
        $existing = DB::table('users')->where('email', $email)->first(['id_user']);
        $values = ['full_name' => $name, 'password' => Hash::make(self::DEMO_PASSWORD), 'phone' => $phone, 'role' => $role, 'updated_at' => now()];
        if ($existing) {
            DB::table('users')->where('id_user', $existing->id_user)->update($values);
            return (int) $existing->id_user;
        }
        return (int) DB::table('users')->insertGetId($values + ['email' => $email, 'created_at' => now()]);
    }

    private function ensureStudent(int $userId, string $number, string $name, string $bio): string
    {
        $existing = DB::table('students')->where('id_user', $userId)->first(['id_student']);
        $values = ['student_number' => $number, 'name' => $name, 'phone' => null, 'bio' => $bio, 'updated_at' => now()];
        if ($existing) {
            DB::table('students')->where('id_student', $existing->id_student)->update($values);
            return (string) $existing->id_student;
        }
        $id = DB::table('students')->insertGetId($values + ['id_user' => $userId, 'profile_photo' => null, 'cv_url' => null, 'created_at' => now()]);
        return (string) $id;
    }

    private function ensureClient(int $userId, string $name, string $phone): int
    {
        $existing = DB::table('clients')->where('id_user', $userId)->first(['id_client']);
        $values = ['client_name' => $name, 'phone' => $phone, 'updated_at' => now()];
        if ($existing) {
            DB::table('clients')->where('id_client', $existing->id_client)->update($values);
            return (int) $existing->id_client;
        }
        return (int) DB::table('clients')->insertGetId($values + ['id_user' => $userId, 'profile_photo' => null, 'created_at' => now()]);
    }

    private function ensureCompany(int $userId, string $name, string $address, string $phone): int
    {
        $existing = DB::table('companies')->where('id_user', $userId)->first(['id_company']);
        $values = ['company_name' => $name, 'description' => 'Akun perusahaan demo untuk pengujian ekosistem Freelance POLAR.', 'address' => $address, 'phone' => $phone, 'updated_at' => now()];
        if ($existing) {
            DB::table('companies')->where('id_company', $existing->id_company)->update($values);
            $id = (int) $existing->id_company;
        } else {
            $id = (int) DB::table('companies')->insertGetId($values + ['id_user' => $userId, 'website' => null, 'logo' => null, 'cover_image' => null, 'created_at' => now()]);
        }
        if (Schema::hasTable('company_verifications')) {
            $verification = DB::table('company_verifications')->where('id_company', $id)->orderByDesc('id_verification')->first();
            if ($verification) DB::table('company_verifications')->where('id_verification', $verification->id_verification)->update(['verification_status' => 'APPROVED', 'verified_at' => now(), 'rejection_reason' => null]);
            else DB::table('company_verifications')->insert(['id_company' => $id, 'verification_status' => 'APPROVED', 'verified_at' => now(), 'rejection_reason' => null]);
        }
        return $id;
    }

    private function ensureAdmin(int $userId): void
    {
        if (! DB::table('admins')->where('id_user', $userId)->exists()) {
            DB::table('admins')->insert(['id_user' => $userId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function ensureProfileDetail(string $studentId, string $bio, string $domicile): void
    {
        if (! Schema::hasTable('student_profile_details')) return;
        DB::table('student_profile_details')->updateOrInsert(['id_student' => $studentId], [
            'bio' => $bio, 'domicile' => $domicile, 'whatsapp_number' => '08000000000',
            'industry_email' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function ensureService(string $studentId, string $title, string $category, string $description, int $price): int
    {
        $existing = DB::table('student_freelance_services')->where('id_student', $studentId)->where('title', $title)->first(['id_service']);
        $values = ['title' => $title, 'category' => $category, 'description' => $description, 'price' => $price, 'status' => 'ACTIVE', 'updated_at' => now()];
        if ($existing) {
            DB::table('student_freelance_services')->where('id_service', $existing->id_service)->update($values);
            return (int) $existing->id_service;
        }
        return (int) DB::table('student_freelance_services')->insertGetId($values + [
            'id_student' => $studentId, 'delivery_days' => 7, 'revision_count' => 255, 'created_at' => now(),
        ]);
    }

    private function ensurePortfolio(string $studentId, string $title, string $category, string $summary, string $stack): void
    {
        if (! Schema::hasTable('student_portfolios')) return;
        $exists = DB::table('student_portfolios')->where('id_student', $studentId)->where('title', $title)->exists();
        if ($exists) return;
        DB::table('student_portfolios')->insert([
            'id_student' => $studentId, 'title' => $title, 'category' => $category,
            'execution_type' => 'Proyek Demo POLAR', 'client_name' => 'Data Demo Lokal',
            'period_label' => 'November 2026', 'summary' => '[DEMO LOKAL] '.$summary,
            'responsibilities' => 'Contoh data untuk menguji tampilan portofolio publik POLAR.',
            'tech_stack' => $stack, 'publication_status' => 'PUBLISHED', 'review_score' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function ensureNegotiationScenario(string $code, int $serviceId, string $buyerType, ?int $clientId, ?int $companyId, string $sellerId, int $sellerUserId, int $buyerUserId, string $status, int $amount, string $title, string $scope, array $deliverables, bool $locked): void
    {
        $order = DB::table('student_freelance_marketplace_orders')->where('order_code', $code)->first();
        if (! $order) {
            $orderValues = [
                'order_code' => $code, 'service_id' => $serviceId, 'buyer_type' => $buyerType,
                'buyer_student_id' => null, 'buyer_company_id' => $companyId, 'seller_student_id' => $sellerId,
                'service_title' => $title, 'brief' => '[DEMO LOKAL] Pengajuan untuk menguji alur negosiasi, persetujuan, dan pembayaran.',
                'amount' => $amount, 'deadline' => now()->addDays(18)->toDateString(), 'status' => $status,
                'revision_limit' => 255, 'revision_count_used' => 0, 'created_at' => now(), 'updated_at' => now(),
            ];
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) $orderValues['buyer_client_id'] = $clientId;
            $orderId = (int) DB::table('student_freelance_marketplace_orders')->insertGetId($orderValues);
            $negotiationId = (int) DB::table('student_freelance_marketplace_negotiations')->insertGetId([
                'marketplace_order_id' => $orderId, 'current_version' => 1, 'status' => $locked ? 'LOCKED' : 'OPEN',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $offerId = (int) DB::table('student_freelance_marketplace_offers')->insertGetId([
                'negotiation_id' => $negotiationId, 'version' => 1, 'sender_role' => $buyerType,
                'sender_user_id' => $buyerUserId, 'proposed_amount' => $amount,
                'proposed_deadline' => now()->addDays(18)->toDateString(), 'scope_of_work' => $scope,
                'deliverables' => json_encode($deliverables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'offer_note' => '[DEMO LOKAL] Penawaran awal untuk pengujian.', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($locked) {
                $snapshot = json_encode([
                    'order_code' => $code, 'service_title' => $title, 'brief' => $orderValues['brief'],
                    'price' => $amount, 'deadline' => $orderValues['deadline'], 'scope_of_work' => $scope,
                    'deliverables' => $deliverables, 'offer_version' => 1,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $sellerUserIdFromStudent = (int) DB::table('students')->where('id_student', $sellerId)->value('id_user');
                DB::table('student_freelance_marketplace_agreements')->insert([
                    'negotiation_id' => $negotiationId, 'offer_id' => $offerId, 'offer_version' => 1,
                    'buyer_user_id' => $buyerUserId, 'seller_user_id' => $sellerUserIdFromStudent,
                    'buyer_locked_at' => now(), 'seller_locked_at' => now(), 'locked_at' => now(),
                    'agreement_hash' => hash('sha256', $snapshot), 'agreement_snapshot' => $snapshot,
                    'status' => 'LOCKED', 'created_at' => now(), 'updated_at' => now(),
                ]);
                if (Schema::hasColumn('student_freelance_marketplace_orders', 'agreement_locked_at')) {
                    DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->update(['agreement_locked_at' => now()]);
                }
            }
            if (Schema::hasTable('student_freelance_marketplace_order_events')) {
                DB::table('student_freelance_marketplace_order_events')->insert([
                    'marketplace_order_id' => $orderId, 'actor_role' => $buyerType, 'actor_user_id' => (string) $buyerUserId,
                    'event_type' => $locked ? 'DEMO_AGREEMENT_LOCKED' : 'DEMO_NEGOTIATION_STARTED',
                    'notes' => '[DEMO LOKAL] Skenario untuk uji antar akun.', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }
}
