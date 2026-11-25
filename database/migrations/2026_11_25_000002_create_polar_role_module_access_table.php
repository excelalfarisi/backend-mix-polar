<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('polar_role_module_access')) {
            Schema::create('polar_role_module_access', function (Blueprint $table): void {
                $table->string('role_key', 30);
                $table->string('module_key', 80);
                $table->string('module_label', 120);
                $table->string('module_group', 80);
                $table->boolean('is_enabled')->default(true);
                $table->unsignedBigInteger('updated_by_user_id')->nullable();
                $table->timestamps();
                $table->primary(['role_key', 'module_key'], 'polar_role_module_access_pk');
                $table->index(['role_key', 'is_enabled'], 'polar_role_module_access_role_enabled_idx');
            });
        }

        $now = now();
        $defaults = [
            'STUDENT' => [
                ['Aktivitas Utama', 'student.dashboard', 'Dashboard'],
                ['Aktivitas Utama', 'student.jobs', 'Lowongan & Penawaran'],
                ['Aktivitas Utama', 'student.freelance', 'Marketplace Freelance'],
                ['Aktivitas Utama', 'student.projects', 'Proyek & Riwayat'],
                ['Akun & Komunikasi', 'student.portfolio', 'Portofolio'],
                ['Akun & Komunikasi', 'student.messages', 'Pesan'],
                ['Akun & Komunikasi', 'student.notifications', 'Notifikasi'],
                ['Akun & Komunikasi', 'student.account', 'Pengaturan Akun'],
            ],
            'COMPANY' => [
                ['Operasional', 'company.dashboard', 'Dashboard'],
                ['Operasional', 'company.jobs', 'Manajemen Lowongan & Pelamar'],
                ['Operasional', 'company.freelance', 'Marketplace Freelance'],
                ['Operasional', 'company.talent', 'Pencarian Talenta'],
                ['Akun & Komunikasi', 'company.messages', 'Pesan'],
                ['Akun & Komunikasi', 'company.notifications', 'Notifikasi'],
                ['Akun & Komunikasi', 'company.profile', 'Profil Perusahaan'],
                ['Akun & Komunikasi', 'company.support', 'Bantuan'],
            ],
            'CLIENT' => [
                ['Aktivitas Utama', 'client.dashboard', 'Dashboard'],
                ['Aktivitas Utama', 'client.freelance', 'Marketplace Freelance'],
                ['Aktivitas Utama', 'client.orders', 'Pesanan & Transaksi'],
                ['Akun & Komunikasi', 'client.messages', 'Pesan'],
                ['Akun & Komunikasi', 'client.notifications', 'Notifikasi'],
                ['Akun & Komunikasi', 'client.account', 'Pengaturan Akun'],
                ['Akun & Komunikasi', 'client.support', 'Bantuan'],
            ],
        ];

        foreach ($defaults as $role => $modules) {
            foreach ($modules as [$group, $key, $label]) {
                DB::table('polar_role_module_access')->insertOrIgnore([
                    'role_key' => $role,
                    'module_key' => $key,
                    'module_label' => $label,
                    'module_group' => $group,
                    'is_enabled' => 1,
                    'updated_by_user_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('polar_role_module_access');
    }
};
