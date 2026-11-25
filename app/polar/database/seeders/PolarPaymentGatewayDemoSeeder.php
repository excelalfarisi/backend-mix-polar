<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Creates one local-only freelance order and a PENDING payment row for testing
 * the client payment/escrow UI. It never calls Midtrans and never marks money
 * as paid, held, released, or credited to a wallet.
 *
 * Idempotent: re-running this seeder reuses the dedicated demo gig, package,
 * order and pending payment. Existing PAID payment records are never reset.
 */
class PolarPaymentGatewayDemoSeeder extends Seeder
{
    private const CATEGORY_NAME = 'Integrasi Sistem & Payment Gateway';
    private const GIG_TITLE = '[DEMO PAYMENT] Integrasi QRIS Dinamis & Webhook';
    private const PACKAGE_NAME = 'Paket Uji Payment Gateway';
    private const ORDER_AMOUNT = 950000;
    private const DEMO_REFERENCE = 'PAY-DEMO-0001';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Seeder Payment Gateway hanya boleh dijalankan pada APP_ENV=local.');
        }

        foreach (['users', 'students', 'clients', 'gig_categories', 'gigs', 'gig_packages', 'orders', 'payments'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia. Pastikan struktur database POLAR sudah diimpor.");
            }
        }

        $student = $this->findDemoStudent();
        $client = $this->findDemoClient();
        $now = now();

        $result = DB::transaction(function () use ($student, $client, $now): array {
            $categoryId = $this->ensureCategory($now);
            $gigId = $this->ensureGig((int) $student->id_student, $categoryId, $now);
            $packageId = $this->ensurePackage($gigId);
            $orderId = $this->ensureOrder(
                $gigId,
                $packageId,
                (int) $client->id_client,
                (int) $student->id_student,
                $now
            );
            $payment = $this->ensurePendingPayment($orderId);
            $this->ensureOrderHistory($orderId, $now);
            $this->ensureNotifications(
                (int) $client->id_user,
                (int) $student->id_user,
                $orderId,
                $now
            );

            return [
                'order_id' => $orderId,
                'payment_id' => $payment['id'],
                'payment_status' => $payment['status'],
                'payment_reused' => $payment['reused'],
                'student_name' => (string) $student->student_name,
                'client_name' => (string) $client->client_name,
            ];
        });

        $this->command?->newLine();
        $this->command?->info('Data demo Payment Gateway POLAR berhasil disiapkan.');
        $this->command?->line('Referensi       : '.self::DEMO_REFERENCE);
        $this->command?->line('Pesanan         : #'.$result['order_id']);
        $this->command?->line('Pembayaran      : #'.$result['payment_id']);
        $this->command?->line('Klien           : '.$result['client_name']);
        $this->command?->line('Mahasiswa       : '.$result['student_name']);
        $this->command?->line('Nilai jasa      : Rp '.number_format(self::ORDER_AMOUNT, 0, ',', '.'));
        $this->command?->line('Status payment  : '.$result['payment_status']);
        if ($result['payment_reused']) {
            $this->command?->warn('Payment sebelumnya dipakai kembali. Status transaksi yang sudah ada tidak di-reset.');
        }
        $this->command?->warn('SIMULASI LOKAL: belum ada request ke Midtrans, QRIS/VA aktif, dana escrow, atau mutasi wallet.');
    }

    private function findDemoStudent(): object
    {
        $email = (string) config('polar.demo_student_email', env('POLAR_DEMO_STUDENT_EMAIL', 'demo.student@polar.test'));

        $student = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('u.email', $email)
            ->where('u.role', 'STUDENT')
            ->first([
                's.id_student',
                's.name as student_name',
                's.id_user',
                'u.email',
            ]);

        if (! $student) {
            throw new RuntimeException(
                "Mahasiswa demo {$email} tidak ditemukan. Pastikan akun demo mahasiswa sudah tersedia atau atur POLAR_DEMO_STUDENT_EMAIL pada .env."
            );
        }

        return $student;
    }

    private function findDemoClient(): object
    {
        $email = (string) config(
            'polar.demo_client_email',
            env('POLAR_DEMO_CLIENT_EMAIL', 'demo.project.pahawang@polar.test')
        );

        $client = DB::table('clients as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('u.email', $email)
            ->where('u.role', 'CLIENT')
            ->first([
                'c.id_client',
                'c.client_name',
                'c.id_user',
                'u.email',
            ]);

        if (! $client) {
            throw new RuntimeException(
                "Klien demo {$email} tidak ditemukan. Jalankan PolarProjectOrdersDemoSeeder terlebih dahulu atau atur POLAR_DEMO_CLIENT_EMAIL pada .env."
            );
        }

        return $client;
    }

    private function ensureCategory($now): int
    {
        $categoryId = DB::table('gig_categories')
            ->where('name', self::CATEGORY_NAME)
            ->value('id_gig_category');

        if ($categoryId) {
            return (int) $categoryId;
        }

        return (int) DB::table('gig_categories')->insertGetId([
            'name' => self::CATEGORY_NAME,
            'description' => 'Kategori jasa demo untuk pengujian alur pembayaran freelance POLAR.',
        ]);
    }

    private function ensureGig(int $studentId, int $categoryId, $now): int
    {
        $existing = DB::table('gigs')
            ->where('id_student', $studentId)
            ->where('title', self::GIG_TITLE)
            ->first(['id_gig']);

        $values = [
            'id_gig_category' => $categoryId,
            'description' => '[DATA DEMO LOKAL] Implementasi integrasi checkout payment gateway sandbox: pembuatan transaksi, simulasi QRIS/Virtual Account, penerimaan callback, validasi signature, dan pembaruan status tagihan. Tidak memproses uang sungguhan.',
            'price' => self::ORDER_AMOUNT,
            'status' => 'ACTIVE',
            'updated_at' => $now,
        ];

        if ($existing) {
            DB::table('gigs')->where('id_gig', $existing->id_gig)->update($values);
            return (int) $existing->id_gig;
        }

        return (int) DB::table('gigs')->insertGetId($values + [
            'id_student' => $studentId,
            'title' => self::GIG_TITLE,
            'created_at' => $now,
        ]);
    }

    private function ensurePackage(int $gigId): int
    {
        $existing = DB::table('gig_packages')
            ->where('id_gig', $gigId)
            ->where('name', self::PACKAGE_NAME)
            ->first(['id_package']);

        $values = [
            'description' => 'Paket khusus data uji lokal, tidak mewakili layanan berbayar sungguhan.',
            'price' => self::ORDER_AMOUNT,
            'delivery_days' => 5,
            'revision_count' => 2,
        ];

        if ($existing) {
            DB::table('gig_packages')->where('id_package', $existing->id_package)->update($values);
            return (int) $existing->id_package;
        }

        return (int) DB::table('gig_packages')->insertGetId($values + [
            'id_gig' => $gigId,
            'name' => self::PACKAGE_NAME,
        ]);
    }

    private function ensureOrder(int $gigId, int $packageId, int $clientId, int $studentId, $now): int
    {
        $existing = DB::table('orders')
            ->where('id_gig', $gigId)
            ->where('id_package', $packageId)
            ->where('id_client', $clientId)
            ->where('id_student', $studentId)
            ->orderByDesc('id_order')
            ->first(['id_order', 'status']);

        if ($existing) {
            if ($existing->status === 'CANCELLED') {
                throw new RuntimeException(
                    'Pesanan demo sebelumnya berstatus CANCELLED. Seeder tidak mengaktifkan ulang pesanan yang sudah dibatalkan; buat order demo baru setelah meninjau data tersebut.'
                );
            }

            return (int) $existing->id_order;
        }

        $orderId = (int) DB::table('orders')->insertGetId([
            'id_gig' => $gigId,
            'id_package' => $packageId,
            'id_client' => $clientId,
            'id_student' => $studentId,
            'id_offer' => null,
            'price' => self::ORDER_AMOUNT,
            'deadline' => $now->copy()->addDays(5)->toDateString(),
            'status' => 'WAITING_CONFIRMATION',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $orderId;
    }

    /**
     * If a pending attempt already exists, reuse it. If a previous attempt
     * failed, create another PENDING attempt. Never reset PAID to PENDING.
     */
    private function ensurePendingPayment(int $orderId): array
    {
        $latest = DB::table('payments')
            ->where('id_order', $orderId)
            ->orderByDesc('id_payment')
            ->first(['id_payment', 'status', 'payment_method']);

        if ($latest && $latest->status === 'PAID') {
            return [
                'id' => (int) $latest->id_payment,
                'status' => 'PAID',
                'reused' => true,
            ];
        }

        if ($latest && $latest->status === 'PENDING') {
            if ($latest->payment_method !== 'MIDTRANS_SANDBOX') {
                DB::table('payments')->where('id_payment', $latest->id_payment)->update([
                    'payment_method' => 'MIDTRANS_SANDBOX',
                ]);
            }

            return [
                'id' => (int) $latest->id_payment,
                'status' => 'PENDING',
                'reused' => true,
            ];
        }

        $paymentId = (int) DB::table('payments')->insertGetId([
            'id_order' => $orderId,
            'amount' => self::ORDER_AMOUNT,
            'payment_method' => 'MIDTRANS_SANDBOX',
            'gateway_transaction_id' => null,
            'status' => 'PENDING',
            'paid_at' => null,
        ]);

        return [
            'id' => $paymentId,
            'status' => 'PENDING',
            'reused' => false,
        ];
    }

    private function ensureOrderHistory(int $orderId, $now): void
    {
        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        $note = 'DATA DEMO LOKAL — pesanan jasa menunggu pembayaran gateway sandbox. Belum ada pembayaran berhasil atau dana escrow masuk.';
        $exists = DB::table('order_status_histories')
            ->where('id_order', $orderId)
            ->where('status', 'WAITING_CONFIRMATION')
            ->where('notes', $note)
            ->exists();

        if (! $exists) {
            DB::table('order_status_histories')->insert([
                'id_order' => $orderId,
                'status' => 'WAITING_CONFIRMATION',
                'notes' => $note,
                'changed_at' => $now,
            ]);
        }
    }

    private function ensureNotifications(int $clientUserId, int $studentUserId, int $orderId, $now): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $notifications = [
            [
                'id_user' => $clientUserId,
                'title' => 'Tagihan jasa freelance menunggu pembayaran',
                'message' => 'DATA DEMO LOKAL — Pesanan #'.$orderId.' senilai Rp '.number_format(self::ORDER_AMOUNT, 0, ',', '.').' menunggu checkout payment gateway sandbox.',
                'type' => 'PAYMENT',
            ],
            [
                'id_user' => $studentUserId,
                'title' => 'Pesanan jasa baru menunggu pembayaran klien',
                'message' => 'DATA DEMO LOKAL — Pesanan #'.$orderId.' sudah dibuat klien dan menunggu pembayaran. Pengerjaan belum dimulai.',
                'type' => 'ORDER',
            ],
        ];

        foreach ($notifications as $notification) {
            $exists = DB::table('notifications')
                ->where('id_user', $notification['id_user'])
                ->where('title', $notification['title'])
                ->where('message', $notification['message'])
                ->exists();

            if (! $exists) {
                DB::table('notifications')->insert($notification + [
                    'is_read' => false,
                    'created_at' => $now,
                ]);
            }
        }
    }
}
