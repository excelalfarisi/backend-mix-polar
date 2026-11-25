<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Adds UI-only metadata to matching pre-existing demo orders.
 * This seeder never creates a payment, wallet movement, or marks a real order paid.
 */
class PolarProjectFigmaDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Seeder metadata Proyek Figma hanya boleh dijalankan pada APP_ENV=local.');
        }

        foreach (['order_project_metadata', 'order_revision_requests', 'order_revision_checklist', 'order_deliverable_submissions', 'order_deliverable_files', 'order_completion_rubrics', 'order_completion_documents'] as $table) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia. Import database/polar_project_detail_support.sql melalui phpMyAdmin terlebih dahulu.");
            }
        }

        $email = config('polar.demo_student_email', 'demo.student@polar.test');
        $studentId = DB::table('students')->join('users', 'users.id_user', '=', 'students.id_user')
            ->where('users.email', $email)->where('users.role', 'STUDENT')->value('students.id_student');
        if (! $studentId) {
            throw new RuntimeException("Mahasiswa demo {$email} tidak ditemukan. Jalankan seeder mahasiswa demo sebelumnya atau pastikan akun lokal sudah ada.");
        }

        DB::transaction(function () use ($studentId): void {
            $now = now();

            $revisionOrder = DB::table('orders as o')
                ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                ->where('o.id_student', $studentId)
                ->where('o.status', 'REVISION')
                ->where(function ($q) {
                    $q->where('offer.title', 'like', '%REST API Sistem Presensi%')
                        ->orWhere('gig.title', 'like', '%REST API Sistem Presensi%');
                })
                ->select('o.*')->first();

            if ($revisionOrder) {
                $client = DB::table('clients')->where('id_client', $revisionOrder->id_client)->first(['client_name']);
                DB::table('order_project_metadata')->updateOrInsert(
                    ['id_order' => $revisionOrder->id_order],
                    [
                        'project_code' => 'PRJ-8819',
                        'project_channel' => 'INDUSTRY',
                        'client_pic_name' => 'Bpk. Wisnu Wardhana',
                        'client_pic_position' => 'Lead Backend',
                        'client_organization' => $client?->client_name ?: 'Klien proyek',
                        'escrow_provider' => 'POLAR Escrow (Demo)',
                        'escrow_bank_name' => 'BNI Rekening Bersama (Demo)',
                        'escrow_status' => 'DEMO_LOCKED',
                        'escrow_amount' => $revisionOrder->price,
                        'escrow_percent' => 100,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );

                $revisionId = DB::table('order_revision_requests')->where('id_order', $revisionOrder->id_order)
                    ->orderByDesc('revision_number')->value('id_revision');
                $revisionValues = [
                    'revision_number' => 1,
                    'revision_limit' => 3,
                    'review_phase' => 'TAHAP REVIEW TEKNIS (DEMO)',
                    'request_title' => 'Catatan Resmi Permintaan Revisi (DEMO)',
                    'requested_by_name' => 'Bpk. Wisnu Wardhana (Demo)',
                    'requested_by_role' => 'Lead Backend • Startup AgriTech Solusindo (Demo)',
                    'feedback_text' => 'DATA DEMO LOKAL — Halo Ahmad Fauzi, terima kasih atas pengajuan deliverable tahap 2. Setelah review teknis bersama tim engineering, diperlukan revisi pada modul otentikasi: (1) Penyesuaian endpoint otentikasi JWT dengan refresh token rotasi ganda agar sesuai SOP BAAK, dan (2) Payload respons QR Code dinamis perlu menyertakan timestamp geofencing radius 50 meter. Mohon sesuaikan sebelum tenggat revisi.',
                    'compliance_label' => 'Kepatuhan Standar Industri & BAAK (Demo)',
                    'requested_at' => $now->copy()->subHours(3),
                    'deadline_at' => $now->copy()->addDays(2),
                    'status' => 'OPEN',
                    'updated_at' => $now,
                ];
                if ($revisionId) {
                    DB::table('order_revision_requests')->where('id_revision', $revisionId)->update($revisionValues);
                } else {
                    $revisionId = (int) DB::table('order_revision_requests')->insertGetId($revisionValues + [
                        'id_order' => $revisionOrder->id_order,
                        'created_at' => $now,
                    ]);
                }

                $checklistItems = [
                    [
                        'item_title' => 'Integrasi Refresh Token Rotasi Ganda pada Endpoint /auth/refresh',
                        'description' => 'Contoh revisi demo: terapkan rotasi refresh token serta invalidasi token lama pada endpoint autentikasi.',
                        'endpoint_label' => 'POST /api/v1/auth/refresh',
                        'module_label' => 'Security & Auth',
                        'priority' => 'Prioritas Tinggi',
                        'status' => 'OPEN',
                        'sort_order' => 1,
                    ],
                    [
                        'item_title' => 'Penambahan Payload Timestamp & Geofence Coordinates pada Generator QR Code',
                        'description' => 'Contoh revisi demo: payload QR memuat timestamp dan koordinat geofence dengan radius sesuai spesifikasi proyek.',
                        'endpoint_label' => 'POST /attendance/generate-qr',
                        'module_label' => 'Presensi Dinamis',
                        'priority' => 'Prioritas Tinggi',
                        'status' => 'OPEN',
                        'sort_order' => 2,
                    ],
                    [
                        'item_title' => 'Validasi Schema Database untuk User Mahasiswa & Dosen',
                        'description' => 'Contoh item yang sudah diselesaikan pada dataset simulasi lokal.',
                        'endpoint_label' => null,
                        'module_label' => 'Database',
                        'priority' => 'Telah Diselesaikan',
                        'status' => 'DONE',
                        'resolved_note' => 'Selesai pada data simulasi lokal.',
                        'verified_by' => 'PIC AgriTech (Demo)',
                        'verified_at' => $now->copy()->subHours(2),
                        'sort_order' => 3,
                    ],
                ];

                foreach ($checklistItems as $item) {
                    DB::table('order_revision_checklist')->updateOrInsert(
                        ['id_revision' => $revisionId, 'sort_order' => $item['sort_order']],
                        $item + ['created_at' => $now, 'updated_at' => $now]
                    );
                }

                $submissionId = DB::table('order_deliverable_submissions')->where('id_order', $revisionOrder->id_order)
                    ->where('version_number', 1)->value('id_submission');
                if (! $submissionId) {
                    $submissionId = DB::table('order_deliverable_submissions')->insertGetId([
                        'id_order' => $revisionOrder->id_order,
                        'version_number' => 1,
                        'submission_title' => 'Deliverable Tahap 2: Pengajuan Awal v1.0 & Log Pengujian',
                        'submission_status' => 'REVISION_REQUESTED',
                        'repository_url' => null,
                        'repository_branch' => 'fix/jwt-auth-qrcode',
                        'postman_url' => null,
                        'student_note' => 'Pengajuan awal deliverable tahap 2 untuk ditinjau klien dan dosen pembimbing.',
                        'submitted_at' => $now->copy()->subDays(2),
                        'reviewed_at' => $now->copy()->subHours(3),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                if (! DB::table('order_deliverable_files')->where('id_submission', $submissionId)->exists()) {
                    $archiveFiles = [
                        ['file_label' => 'Tautan Repository GitHub & Snapshot Commit', 'file_name' => 'GitHub_Snapshot_v1.0.txt', 'mime_type' => 'text/plain'],
                        ['file_label' => 'Dokumentasi API & Postman Collection v1.0', 'file_name' => 'Postman_Collection_v1.0.json', 'mime_type' => 'application/json'],
                        ['file_label' => 'Jest_Test_Execution_Report_v1.0.pdf', 'file_name' => 'Jest_Test_Execution_Report_v1.0.pdf', 'mime_type' => 'application/pdf', 'file_size_bytes' => 1153433],
                        ['file_label' => 'Loom Demo Presensi Auth Test', 'file_name' => 'Loom_Demo_Presensi_Auth_Test.mp4', 'mime_type' => 'video/mp4', 'file_size_bytes' => 19293798],
                    ];
                    foreach ($archiveFiles as $file) {
                        DB::table('order_deliverable_files')->insert($file + [
                            'id_submission' => $submissionId,
                            'verification_status' => 'ARSIP DEMO',
                            'uploaded_at' => $now->copy()->subDays(2),
                            'created_at' => $now,
                        ]);
                    }
                }
            }

            $completedOrder = DB::table('orders as o')
                ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                ->where('o.id_student', $studentId)->where('o.status', 'COMPLETED')
                ->where(function ($q) {
                    $q->where('offer.title', 'like', '%Sistem Informasi Inventaris Lab Hardware%')
                        ->orWhere('gig.title', 'like', '%Sistem Informasi Inventaris Lab Hardware%');
                })->select('o.*')->first();

            if ($completedOrder) {
                DB::table('order_project_metadata')->updateOrInsert(
                    ['id_order' => $completedOrder->id_order],
                    [
                        'project_code' => 'PRJ-8740',
                        'project_channel' => 'MBKM',
                        'client_pic_name' => 'Bpk. Fajar Setiawan, MT',
                        'client_pic_position' => 'Kepala Lab Hardware TRPL Polinela',
                        'project_summary' => 'Pengembangan Sistem Informasi Inventaris Lab Hardware TRPL berhasil menyelesaikan digitalisasi pencatatan, peminjaman, serta pelacakan real-time perangkat laboratorium.',
                        'escrow_provider' => 'POLAR Escrow',
                        'escrow_bank_name' => 'BNI',
                        'escrow_status' => 'DEMO_RELEASED',
                        'escrow_amount' => $completedOrder->price,
                        'escrow_percent' => 100,
                        'bap_number' => 'BAP/TRPL-PLN/2024/X/084 (DEMO)',
                        'bap_status' => 'DEMO - belum dokumen resmi',
                        'platform_fee_label' => 'Biaya Platform Layanan POLAR',
                        'platform_fee_amount' => 0,
                        'subsidy_amount' => 0,
                        'tax_label' => 'Pajak Penghasilan (PPh 21)',
                        'tax_amount' => 0,
                        'net_amount' => $completedOrder->price,
                        'conversion_course_code' => 'TRPL3204',
                        'conversion_course_title' => 'Proyek Mandiri / Praktikum Pemrograman Perangkat Keras',
                        'conversion_credits' => 4,
                        'conversion_semester' => 'Semester Ganjil 2024/2025',
                        'conversion_grade' => 'A (4.00)',
                        'academic_status' => 'DEMO - perlu sinkronisasi SIAKAD',
                        'supervisor_name' => 'Dr. Eko Prasetyo, M.Kom.',
                        'supervisor_note' => 'Data contoh untuk pratinjau desain. Nilai dan catatan akademik harus diverifikasi oleh pihak kampus.',
                        'payout_bank_name' => 'BNI (Demo)',
                        'payout_account_masked' => '0382-****-492',
                        'payout_account_name' => 'Ahmad Fauzi (Demo)',
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );

                if (! DB::table('order_completion_rubrics')->where('id_order', $completedOrder->id_order)->exists()) {
                    DB::table('order_completion_rubrics')->insert([
                        ['id_order' => $completedOrder->id_order, 'criterion_name' => 'Ketepatan Waktu & Milestone', 'score_percent' => 100, 'grade_label' => 'Sempurna', 'sort_order' => 1],
                        ['id_order' => $completedOrder->id_order, 'criterion_name' => 'Kualitas Kode & Dokumentasi', 'score_percent' => 98, 'grade_label' => 'A+', 'sort_order' => 2],
                        ['id_order' => $completedOrder->id_order, 'criterion_name' => 'Kehandalan Perangkat Keras', 'score_percent' => 95, 'grade_label' => 'Sangat Baik', 'sort_order' => 3],
                        ['id_order' => $completedOrder->id_order, 'criterion_name' => 'Komunikasi & Etika Profesional', 'score_percent' => 100, 'grade_label' => 'Sempurna', 'sort_order' => 4],
                    ]);
                }
                if (! DB::table('order_completion_documents')->where('id_order', $completedOrder->id_order)->where('document_type', 'BAP')->exists()) {
                    DB::table('order_completion_documents')->insert([
                        'id_order' => $completedOrder->id_order,
                        'document_type' => 'BAP',
                        'document_name' => 'BAP Serah Terima Inventaris TRPL (DEMO).pdf',
                        'document_number' => 'BAP/TRPL-PLN/2024/X/084 (DEMO)',
                        'verification_status' => 'DEMO - bukan dokumen resmi',
                        'signed_by_one' => 'Dr. Eko Prasetyo, M.Kom. (Demo)',
                        'signed_by_two' => 'Bpk. Fajar Setiawan, MT (Demo)',
                        'issued_at' => $now,
                        'created_at' => $now,
                    ]);
                }
            }
        });

        $this->command?->info('Metadata halaman Proyek Figma POLAR berhasil disiapkan untuk pesanan demo yang ditemukan.');
        $this->command?->warn('Semua konten berlabel DEMO hanya data simulasi lokal; seeder tidak membuat/mengubah pembayaran, saldo wallet, atau bukti transfer.');
    }
}
