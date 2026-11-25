<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Data pengujian POLAR untuk halaman lowongan mahasiswa.
 *
 * Seeder ini hanya menambah/memperbarui akun demo dengan alamat @polar.test.
 * Tidak menghapus tabel atau data pengguna yang sudah ada.
 */
class PolarDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $today = Carbon::today();

            $categoryIds = [];
            foreach ([
                'TI & RPL' => 'Teknologi Informasi dan Rekayasa Perangkat Lunak.',
                'Desain' => 'Desain antarmuka, pengalaman pengguna, dan komunikasi visual.',
                'Administrasi' => 'Administrasi digital dan dukungan operasional.',
                'Pertanian' => 'Teknologi pertanian, IoT, dan smart farming.',
            ] as $name => $description) {
                $categoryIds[$name] = $this->upsertBy(
                    'job_categories',
                    ['name' => $name],
                    ['description' => $description],
                    'id_job_category'
                );
            }

            $skillNames = [
                'React.js', 'Tailwind CSS', 'REST API',
                'Figma', 'Design System', 'Wireframing', 'User Research',
                'MS Excel Lanjutan', 'Pengarsipan Digital', 'Ketelitian Data',
                'Test Case', 'Postman', 'Bug Reporting', 'Git',
                'Sensor IoT', 'Arduino/ESP32', 'Python Dasar', 'Pertanian Modern',
            ];

            $skillIds = [];
            foreach ($skillNames as $skillName) {
                $skillIds[$skillName] = $this->upsertBy(
                    'skills',
                    ['name' => $skillName],
                    [],
                    'id_skill'
                );
            }

            $companies = [
                'telkom' => [
                    'email' => 'demo.company.telkom@polar.test',
                    'full_name' => 'Akun Demo Telkom',
                    'company_name' => 'PT Telkom Indonesia (Persero) Tbk',
                    'description' => 'Akun perusahaan demo untuk pengujian portal lowongan POLAR.',
                    'address' => 'Witel Lampung',
                    'phone' => '0721000001',
                    'website' => 'https://telkom.example.test',
                ],
                'agro' => [
                    'email' => 'demo.company.agro@polar.test',
                    'full_name' => 'Akun Demo Agro Tech',
                    'company_name' => 'CV Agro Tech Nusantara',
                    'description' => 'Akun perusahaan demo bidang teknologi pertanian dan desain digital.',
                    'address' => 'Natar, Lampung Selatan',
                    'phone' => '0721000002',
                    'website' => 'https://agrotech.example.test',
                ],
                'bsi' => [
                    'email' => 'demo.company.bsi@polar.test',
                    'full_name' => 'Akun Demo BSI',
                    'company_name' => 'Bank Syariah Indonesia (BSI)',
                    'description' => 'Akun perusahaan demo untuk contoh lowongan administrasi digital.',
                    'address' => 'KC Lampung Diponegoro',
                    'phone' => '0721000003',
                    'website' => 'https://bsi.example.test',
                ],
                'labs' => [
                    'email' => 'demo.company.labs@polar.test',
                    'full_name' => 'Akun Demo Nusantara Labs',
                    'company_name' => 'Nusantara Labs Techindo',
                    'description' => 'Akun perusahaan demo bidang pengujian perangkat lunak.',
                    'address' => 'Indonesia (Remote)',
                    'phone' => '0721000004',
                    'website' => 'https://nusantaralabs.example.test',
                ],
                'sinergi' => [
                    'email' => 'demo.company.sinergi@polar.test',
                    'full_name' => 'Akun Demo Sinergi Agro',
                    'company_name' => 'PT Sinergi Agro Digital Lampung',
                    'description' => 'Akun perusahaan demo bidang IoT dan pertanian cerdas.',
                    'address' => 'Branti, Lampung Selatan',
                    'phone' => '0721000005',
                    'website' => 'https://sinergiagro.example.test',
                ],
            ];

            $companyIds = [];
            foreach ($companies as $key => $company) {
                $userId = $this->upsertBy(
                    'users',
                    ['email' => $company['email']],
                    [
                        'password' => Hash::make('PolarDemo2026!'),
                        'full_name' => $company['full_name'],
                        'phone' => $company['phone'],
                        'role' => 'COMPANY',
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                    'id_user'
                );

                $companyIds[$key] = $this->upsertBy(
                    'companies',
                    ['id_user' => $userId],
                    [
                        'company_name' => $company['company_name'],
                        'description' => $company['description'],
                        'address' => $company['address'],
                        'phone' => $company['phone'],
                        'website' => $company['website'],
                        'logo' => null,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                    'id_company'
                );

                $verification = DB::table('company_verifications')
                    ->where('id_company', $companyIds[$key])
                    ->orderBy('id_verification')
                    ->first(['id_verification']);

                if ($verification) {
                    DB::table('company_verifications')
                        ->where('id_verification', $verification->id_verification)
                        ->update([
                            'verification_status' => 'APPROVED',
                            'verified_at' => $now,
                            'rejection_reason' => null,
                        ]);
                } else {
                    DB::table('company_verifications')->insert([
                        'id_company' => $companyIds[$key],
                        'verification_status' => 'APPROVED',
                        'document_url' => null,
                        'verified_at' => $now,
                        'rejection_reason' => null,
                    ]);
                }
            }

            $jobDefinitions = [
                [
                    'key' => 'telkom',
                    'category' => 'TI & RPL',
                    'title' => 'Frontend Web Developer Intern',
                    'description' => 'Membantu pengembangan antarmuka web, integrasi REST API, dan penyempurnaan pengalaman pengguna bersama tim engineering Witel Lampung.',
                    'requirements' => "Memahami dasar JavaScript dan React.js\nMengenal HTML, CSS, dan Tailwind CSS\nMemahami REST API dan Git",
                    'location' => 'Bandar Lampung (Hybrid)',
                    'job_type' => 'MAGANG / FULL-TIME',
                    'salary_min' => 2500000,
                    'salary_max' => 3500000,
                    'deadline' => $today->copy()->addDays(30)->toDateString(),
                    'skills' => ['React.js', 'Tailwind CSS', 'REST API'],
                    'created_days_ago' => 2,
                ],
                [
                    'key' => 'agro',
                    'category' => 'Desain',
                    'title' => 'UI/UX Designer Junior',
                    'description' => 'Mendukung proses riset pengguna, penyusunan wireframe, dan pengembangan design system untuk produk digital perusahaan.',
                    'requirements' => "Mampu menggunakan Figma\nMemahami wireframe dan user flow\nMemiliki perhatian terhadap detail visual",
                    'location' => 'On-site (Workshop Natar)',
                    'job_type' => 'PART-TIME',
                    'salary_min' => 1800000,
                    'salary_max' => 2400000,
                    // Tenggat lampau sengaja dipakai untuk menguji kartu lowongan yang sudah ditutup.
                    'deadline' => $today->copy()->subDay()->toDateString(),
                    'skills' => ['Figma', 'Design System', 'Wireframing', 'User Research'],
                    'created_days_ago' => 3,
                ],
                [
                    'key' => 'bsi',
                    'category' => 'Administrasi',
                    'title' => 'Staff Administrasi Digital & Operasional',
                    'description' => 'Membantu proses administrasi digital, pengelolaan dokumen, dan dukungan operasional kantor cabang.',
                    'requirements' => "Mampu menggunakan Microsoft Excel\nTeliti dalam pengelolaan dokumen\nMampu bekerja secara terstruktur",
                    'location' => 'Bandar Lampung (On-site)',
                    'job_type' => 'KONTRAK 6 BULAN',
                    'salary_min' => null,
                    'salary_max' => null,
                    'deadline' => $today->copy()->addDays(21)->toDateString(),
                    'skills' => ['MS Excel Lanjutan', 'Pengarsipan Digital', 'Ketelitian Data'],
                    'created_days_ago' => 4,
                ],
                [
                    'key' => 'labs',
                    'category' => 'TI & RPL',
                    'title' => 'Junior QA Tester (Manual & Auto)',
                    'description' => 'Melakukan pengujian manual dan otomatis, menyusun test case, serta mendokumentasikan temuan bug pada aplikasi.',
                    'requirements' => "Memahami dasar software testing\nMengenal Postman dan API testing\nTeliti dalam membuat laporan bug",
                    'location' => 'Kerja Fleksibel dari Rumah / Kampus',
                    'job_type' => 'FULL REMOTE',
                    'salary_min' => 2200000,
                    'salary_max' => 3200000,
                    'deadline' => $today->copy()->addDays(35)->toDateString(),
                    'skills' => ['Test Case', 'Postman', 'Bug Reporting', 'Git'],
                    'created_days_ago' => 5,
                ],
                [
                    'key' => 'sinergi',
                    'category' => 'Pertanian',
                    'title' => 'IoT & Smart Farming Assistant',
                    'description' => 'Terlibat dalam proyek riset pertanian cerdas, pemantauan greenhouse, dan pengembangan perangkat Internet of Things.',
                    'requirements' => "Tertarik pada IoT dan sensor\nMengenal dasar Arduino atau ESP32\nBersedia belajar teknologi pertanian modern",
                    'location' => 'Greenhouse Lab & Remote Monitoring',
                    'job_type' => 'PROYEK RISET MAGANG',
                    'salary_min' => 2000000,
                    'salary_max' => 3000000,
                    'deadline' => $today->copy()->addDays(28)->toDateString(),
                    'skills' => ['Sensor IoT', 'Arduino/ESP32', 'Python Dasar', 'Pertanian Modern'],
                    'created_days_ago' => 6,
                ],
            ];

            $jobIds = [];
            foreach ($jobDefinitions as $definition) {
                $companyKey = $definition['key'];
                $jobIds[$companyKey] = $this->upsertBy(
                    'jobs',
                    [
                        'id_company' => $companyIds[$companyKey],
                        'title' => $definition['title'],
                    ],
                    [
                        'id_job_category' => $categoryIds[$definition['category']],
                        'description' => $definition['description'],
                        'requirements' => $definition['requirements'],
                        'location' => $definition['location'],
                        'job_type' => $definition['job_type'],
                        'salary_min' => $definition['salary_min'],
                        'salary_max' => $definition['salary_max'],
                        'deadline' => $definition['deadline'],
                        'status' => 'PUBLISHED',
                        'created_at' => $now->copy()->subDays($definition['created_days_ago']),
                        'updated_at' => $now,
                    ],
                    'id_job'
                );

                foreach ($definition['skills'] as $skillName) {
                    $exists = DB::table('job_skills')
                        ->where('id_job', $jobIds[$companyKey])
                        ->where('id_skill', $skillIds[$skillName])
                        ->exists();

                    if (! $exists) {
                        DB::table('job_skills')->insert([
                            'id_job' => $jobIds[$companyKey],
                            'id_skill' => $skillIds[$skillName],
                        ]);
                    }
                }
            }

            // Akun mahasiswa demo dipakai untuk menguji ringkasan lamaran sebelum UI login dibuat.
            $studentUserId = $this->upsertBy(
                'users',
                ['email' => 'demo.student@polar.test'],
                [
                    'password' => Hash::make('PolarDemo2026!'),
                    'full_name' => 'Mahasiswa Demo POLAR',
                    'phone' => '080000000000',
                    'role' => 'STUDENT',
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
                'id_user'
            );

            $studentId = $this->upsertBy(
                'students',
                ['id_user' => $studentUserId],
                [
                    'student_number' => 'DEMO-TRPL-0001',
                    'name' => 'Mahasiswa Demo POLAR',
                    'phone' => '080000000000',
                    'bio' => 'Akun pengujian lokal untuk halaman mahasiswa POLAR.',
                    'profile_photo' => null,
                    'cv_url' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                'id_student'
            );

            $demoApplications = [
                ['job' => 'telkom', 'status' => 'REVIEWING'],
                ['job' => 'bsi', 'status' => 'REVIEWING'],
                ['job' => 'labs', 'status' => 'SUBMITTED'],
                ['job' => 'sinergi', 'status' => 'SUBMITTED'],
            ];

            foreach ($demoApplications as $item) {
                $applicationId = $this->upsertBy(
                    'job_applications',
                    [
                        'id_job' => $jobIds[$item['job']],
                        'id_student' => $studentId,
                    ],
                    [
                        'cv_url' => null,
                        'cover_letter' => 'Data lamaran contoh untuk pengujian halaman mahasiswa POLAR.',
                        'status' => $item['status'],
                        'applied_at' => $now->copy()->subDays(2),
                    ],
                    'id_application'
                );

                $historyStatuses = $item['status'] === 'REVIEWING'
                    ? ['SUBMITTED', 'REVIEWING']
                    : ['SUBMITTED'];

                foreach ($historyStatuses as $historyIndex => $historyStatus) {
                    $historyExists = DB::table('application_status_histories')
                        ->where('id_application', $applicationId)
                        ->where('status', $historyStatus)
                        ->exists();

                    if (! $historyExists) {
                        DB::table('application_status_histories')->insert([
                            'id_application' => $applicationId,
                            'status' => $historyStatus,
                            'note' => $historyStatus === 'REVIEWING'
                                ? 'Perusahaan mulai meninjau lamaran demo.'
                                : 'Lamaran demo berhasil dikirim melalui portal POLAR.',
                            'changed_at' => $historyIndex === 0
                                ? $now->copy()->subDays(2)
                                : $now->copy()->subDay(),
                        ]);
                    }
                }
            }
        });

        $this->command?->info('Data demo POLAR berhasil disiapkan: 5 perusahaan terverifikasi, 5 lowongan, 1 mahasiswa demo, dan 4 lamaran demo.');
        $this->command?->warn('Akun dan password @polar.test hanya untuk pengembangan lokal. Jangan gunakan akun demo di production.');
    }

    /** Insert if missing; update only the matching reserved/demo row if it already exists. */
    private function upsertBy(string $table, array $where, array $values, string $primaryKey): int
    {
        $query = DB::table($table);
        foreach ($where as $column => $value) {
            $query->where($column, $value);
        }

        $existing = $query->first([$primaryKey]);

        if ($existing) {
            if ($values !== []) {
                DB::table($table)->where($primaryKey, $existing->{$primaryKey})->update($values);
            }

            return (int) $existing->{$primaryKey};
        }

        DB::table($table)->insert(array_merge($where, $values));
        $id = (int) DB::getPdo()->lastInsertId();

        if ($id <= 0) {
            throw new RuntimeException("Gagal mendapatkan ID baru dari tabel {$table}.");
        }

        return $id;
    }
}
