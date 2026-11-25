<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Extra demo content used by the student job-detail UI.
 * The content is explicitly demo material and must be replaced/confirmed before production.
 */
class PolarDetailDemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $jobDetails = [
            'Frontend Web Developer Intern' => [
                'internship_duration' => '6 Bulan',
                'internship_period' => 'Februari – Juli 2027',
                'quota_students' => 2,
                'placement_address' => 'Jl. Majapahit No. 1, Enggal, Kota Bandar Lampung, Lampung',
                'conversion_sks' => 20,
                'benefits' => [
                    'Fasilitas workstation dan laboratorium kerja (contoh fasilitas mitra)',
                    'Sertifikat industri dan dukungan konversi SKS sesuai persetujuan kampus',
                    'Bimbingan mentor selama program magang',
                ],
                'responsibilities' => [
                    'Mengembangkan antarmuka aplikasi web internal dan portal mitra yang responsif, cepat, dan intuitif.',
                    'Berkolaborasi dengan UI/UX Designer dan Backend Engineer menggunakan REST API.',
                    'Menerapkan clean code, komponen reusable, dan integrasi CSS modern.',
                    'Melakukan pengujian UI, perbaikan bug, serta dokumentasi berkala.',
                ],
                'recommended_majors' => [
                    'D4 Teknologi Rekayasa Perangkat Lunak (TRPL)',
                    'D3 Manajemen Informatika',
                    'D4 Teknik Informatika (semester 5 ke atas)',
                ],
                'required_competencies' => [
                    'React.js / Next.js',
                    'Tailwind CSS & Modern UI',
                    'REST API Integration',
                    'Git & GitHub Version Control',
                ],
                'preferred_competencies' => [
                    'State Management (Redux/Zustand)',
                    'TypeScript Dasar',
                    'Pemahaman Figma ke Kode',
                ],
            ],
            'UI/UX Designer Junior' => [
                'internship_duration' => 'Part-time',
                'internship_period' => 'Jadwal disepakati bersama mitra',
                'quota_students' => 1,
                'placement_address' => 'Workshop mitra, Natar, Lampung Selatan',
                'conversion_sks' => null,
                'benefits' => ['Pendampingan desain produk digital', 'Umpan balik portofolio dari tim produk'],
                'responsibilities' => ['Menyusun wireframe dan prototipe.', 'Melakukan riset pengguna sederhana.', 'Menjaga konsistensi design system.'],
                'recommended_majors' => ['Desain Komunikasi Visual', 'Manajemen Informatika', 'Teknologi Rekayasa Perangkat Lunak'],
                'required_competencies' => ['Figma', 'Design System', 'Wireframing', 'User Research'],
                'preferred_competencies' => ['Prototyping interaktif', 'Usability testing'],
            ],
            'Staff Administrasi Digital & Operasional' => [
                'internship_duration' => '6 Bulan',
                'internship_period' => 'Periode mengikuti kebutuhan unit kerja',
                'quota_students' => 3,
                'placement_address' => 'Kantor Cabang Lampung Diponegoro, Bandar Lampung',
                'conversion_sks' => 20,
                'benefits' => ['Pengalaman administrasi operasional', 'Pendampingan unit kerja'],
                'responsibilities' => ['Mengelola dokumen digital.', 'Membantu validasi data administrasi.', 'Mendukung proses operasional harian.'],
                'recommended_majors' => ['Manajemen Informatika', 'Administrasi Bisnis', 'Teknologi Rekayasa Perangkat Lunak'],
                'required_competencies' => ['MS Excel Lanjutan', 'Pengarsipan Digital', 'Ketelitian Data'],
                'preferred_competencies' => ['Pengolahan data', 'Komunikasi profesional'],
            ],
            'Junior QA Tester (Manual & Auto)' => [
                'internship_duration' => '3–6 Bulan',
                'internship_period' => 'Fleksibel dari rumah/kampus',
                'quota_students' => 2,
                'placement_address' => 'Remote – Lampung / Indonesia',
                'conversion_sks' => null,
                'benefits' => ['Jadwal fleksibel', 'Mentoring software testing'],
                'responsibilities' => ['Menyusun test case.', 'Melakukan pengujian manual dan API.', 'Mencatat dan melaporkan bug.'],
                'recommended_majors' => ['Teknologi Rekayasa Perangkat Lunak', 'Manajemen Informatika'],
                'required_competencies' => ['Test Case', 'Postman', 'Bug Reporting', 'Git'],
                'preferred_competencies' => ['Automation testing dasar', 'Pemahaman CI/CD'],
            ],
            'IoT & Smart Farming Assistant' => [
                'internship_duration' => 'Proyek riset 4 Bulan',
                'internship_period' => 'Fleksibel mengikuti kalender kuliah',
                'quota_students' => 2,
                'placement_address' => 'Greenhouse Lab, Branti, Lampung Selatan dan remote monitoring',
                'conversion_sks' => 20,
                'benefits' => ['Pengalaman proyek riset terapan', 'Pendampingan perangkat IoT'],
                'responsibilities' => ['Membantu integrasi sensor.', 'Memantau data greenhouse.', 'Mendokumentasikan hasil uji perangkat.'],
                'recommended_majors' => ['Teknologi Rekayasa Perangkat Lunak', 'Teknik Komputer', 'Teknologi Produksi Tanaman Pangan'],
                'required_competencies' => ['Sensor IoT', 'Arduino/ESP32', 'Python Dasar', 'Pertanian Modern'],
                'preferred_competencies' => ['MQTT', 'Dashboard monitoring'],
            ],
        ];

        foreach ($jobDetails as $title => $details) {
            $job = DB::table('jobs')->where('title', $title)->first(['id_job']);
            if (! $job) {
                continue;
            }
            foreach (['benefits', 'responsibilities', 'recommended_majors', 'required_competencies', 'preferred_competencies'] as $jsonColumn) {
                $details[$jsonColumn] = json_encode($details[$jsonColumn] ?? [], JSON_UNESCAPED_UNICODE);
            }
            DB::table('job_details')->updateOrInsert(
                ['id_job' => $job->id_job],
                array_merge($details, ['updated_at' => $now, 'created_at' => $now])
            );
        }

        $companyDetails = [
            'PT Telkom Indonesia (Persero) Tbk' => [
                'industry_sector' => 'Telekomunikasi & Teknologi Informasi',
                'ownership_type' => 'BUMN – data contoh tampilan',
                'founded_period' => 'Profil korporat – perlu konfirmasi mitra',
                'employee_scale' => 'Skala nasional – perlu konfirmasi mitra',
                'operational_area' => 'Witel Lampung (data contoh)',
                'vision' => 'Menjadi mitra transformasi digital yang mendukung konektivitas dan layanan digital.',
                'mission' => 'Menyediakan layanan digital, membangun kolaborasi industri, serta mendukung pengembangan talenta vokasi.',
                'work_culture' => [
                    ['title' => 'Amanah', 'description' => 'Menjaga kepercayaan dan integritas.'],
                    ['title' => 'Kompeten', 'description' => 'Terus belajar dan mengembangkan kapabilitas.'],
                    ['title' => 'Harmonis', 'description' => 'Saling peduli dan menghargai keberagaman.'],
                    ['title' => 'Loyal', 'description' => 'Berdedikasi pada tujuan bersama.'],
                    ['title' => 'Adaptif', 'description' => 'Terbuka terhadap inovasi dan perubahan.'],
                    ['title' => 'Kolaboratif', 'description' => 'Membangun kerja sama lintas tim dan kampus.'],
                ],
                'collaboration_focus' => [
                    'Digital Connectivity (Jaringan & FTTH)',
                    'Digital Platform (Web Apps, Cloud & REST API)',
                    'Digital Services (UI/UX & Regional Dashboard)',
                ],
                'official_hr_email' => 'rekrutmen-demo@polar.test',
                'official_hr_phone' => null,
            ],
            'CV Agro Tech Nusantara' => [
                'industry_sector' => 'Teknologi Pertanian & Produk Digital',
                'ownership_type' => 'Perusahaan swasta – data contoh',
                'founded_period' => 'Belum dicantumkan',
                'employee_scale' => 'Belum dicantumkan',
                'operational_area' => 'Natar, Lampung Selatan',
                'vision' => 'Mendorong pemanfaatan teknologi digital dalam kegiatan pertanian.',
                'mission' => 'Mengembangkan produk digital dan proses kerja yang mendukung mitra pertanian.',
                'work_culture' => [['title' => 'Kolaboratif', 'description' => 'Bekerja lintas keahlian.'], ['title' => 'Adaptif', 'description' => 'Belajar dan bereksperimen.']],
                'collaboration_focus' => ['Digital product design', 'Smart farming interface'],
                'official_hr_email' => 'hr-agro-demo@polar.test',
                'official_hr_phone' => null,
            ],
            'Bank Syariah Indonesia (BSI)' => [
                'industry_sector' => 'Perbankan & Layanan Keuangan',
                'ownership_type' => 'Perusahaan publik – data contoh',
                'founded_period' => 'Belum dicantumkan pada data demo',
                'employee_scale' => 'Belum dicantumkan pada data demo',
                'operational_area' => 'KC Lampung Diponegoro',
                'vision' => 'Memberikan layanan keuangan yang mudah diakses dan berorientasi pada kebutuhan nasabah.',
                'mission' => 'Mendukung layanan dan operasional digital melalui proses yang tertib dan aman.',
                'work_culture' => [['title' => 'Integritas', 'description' => 'Menjaga akurasi dan tanggung jawab.'], ['title' => 'Kolaborasi', 'description' => 'Bekerja sama lintas unit.']],
                'collaboration_focus' => ['Digital banking support', 'Digital records and operations'],
                'official_hr_email' => 'hr-bsi-demo@polar.test',
                'official_hr_phone' => null,
            ],
            'Nusantara Labs Techindo' => [
                'industry_sector' => 'Pengembangan Perangkat Lunak',
                'ownership_type' => 'Perusahaan swasta – data contoh',
                'founded_period' => 'Belum dicantumkan',
                'employee_scale' => 'Belum dicantumkan',
                'operational_area' => 'Remote – Indonesia',
                'vision' => 'Membangun produk perangkat lunak yang andal dan mudah digunakan.',
                'mission' => 'Menerapkan praktik pengujian dan pengembangan perangkat lunak yang terukur.',
                'work_culture' => [['title' => 'Teliti', 'description' => 'Mengutamakan kualitas produk.'], ['title' => 'Terbuka', 'description' => 'Berbagi temuan dan pengetahuan.']],
                'collaboration_focus' => ['Quality assurance', 'API testing', 'Automation testing'],
                'official_hr_email' => 'hr-labs-demo@polar.test',
                'official_hr_phone' => null,
            ],
            'PT Sinergi Agro Digital Lampung' => [
                'industry_sector' => 'AgriTech & Internet of Things',
                'ownership_type' => 'Perusahaan swasta – data contoh',
                'founded_period' => 'Belum dicantumkan',
                'employee_scale' => 'Belum dicantumkan',
                'operational_area' => 'Branti, Lampung Selatan',
                'vision' => 'Mengembangkan penerapan teknologi untuk mendukung pertanian modern.',
                'mission' => 'Menghubungkan sensor, data, dan pemantauan untuk proyek pertanian terapan.',
                'work_culture' => [['title' => 'Eksperimental', 'description' => 'Belajar dari pengujian lapangan.'], ['title' => 'Kolaboratif', 'description' => 'Bekerja lintas bidang.']],
                'collaboration_focus' => ['Sensor IoT', 'Greenhouse monitoring', 'Data dashboard'],
                'official_hr_email' => 'hr-sinergi-demo@polar.test',
                'official_hr_phone' => null,
            ],
        ];

        foreach ($companyDetails as $companyName => $details) {
            $company = DB::table('companies')->where('company_name', $companyName)->first(['id_company']);
            if (! $company) {
                continue;
            }
            $details['work_culture'] = json_encode($details['work_culture'] ?? [], JSON_UNESCAPED_UNICODE);
            $details['collaboration_focus'] = json_encode($details['collaboration_focus'] ?? [], JSON_UNESCAPED_UNICODE);
            DB::table('company_profile_details')->updateOrInsert(
                ['id_company' => $company->id_company],
                array_merge($details, ['updated_at' => $now, 'created_at' => $now])
            );
        }

        $telkom = DB::table('companies')->where('company_name', 'PT Telkom Indonesia (Persero) Tbk')->first(['id_company']);
        if ($telkom) {
            $documents = [
                ['document_type' => 'NIB', 'document_number' => 'DEMO-NIB-TELKOM-001'],
                ['document_type' => 'NPWP', 'document_number' => 'DEMO-NPWP-TELKOM-001'],
                ['document_type' => 'SK / Akta Pendirian', 'document_number' => 'DEMO-AKTA-TELKOM-001'],
                ['document_type' => 'MoU / PKS Kemitraan', 'document_number' => 'DEMO-PKS-POLINELA-001'],
            ];
            foreach ($documents as $document) {
                DB::table('company_legal_documents')->updateOrInsert(
                    ['id_company' => $telkom->id_company, 'document_type' => $document['document_type']],
                    array_merge($document, [
                        'verification_status' => 'DEMO',
                        'document_url' => null,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ])
                );
            }
        }

        $studentUser = DB::table('users')->where('email', 'demo.student@polar.test')->first(['id_user']);
        if ($studentUser) {
            DB::table('users')->where('id_user', $studentUser->id_user)->update(['full_name' => 'Ahmad Fauzi', 'updated_at' => $now]);
            $student = DB::table('students')->where('id_user', $studentUser->id_user)->first(['id_student']);
            if ($student) {
                DB::table('students')->where('id_student', $student->id_student)->update([
                    'name' => 'Ahmad Fauzi',
                    'student_number' => 'DEMO-TRPL-0001',
                    'updated_at' => $now,
                ]);
                foreach ([
                    ['document_type' => 'CV', 'file_name' => 'CV_AhmadFauzi_DEMO.pdf'],
                    ['document_type' => 'TRANSCRIPT', 'file_name' => 'Transkrip_TRPL_DEMO.pdf'],
                ] as $document) {
                    DB::table('student_documents')->updateOrInsert(
                        ['id_student' => $student->id_student, 'document_type' => $document['document_type']],
                        [
                            'file_name' => $document['file_name'],
                            'file_url' => null,
                            'verification_status' => 'DEMO',
                            'verification_note' => 'Data simulasi lokal untuk pratinjau UI. Bukan dokumen resmi atau hasil verifikasi kampus.',
                            'verified_at' => null,
                            'updated_at' => $now,
                            'created_at' => $now,
                        ]
                    );
                }
            }
        }

        // A second local-only student is reserved for testing an application submission.
        // The original demo student keeps the four seeded applications used by the dashboard.
        $applicantUserId = DB::table('users')->where('email', 'demo.applicant@polar.test')->value('id_user');
        if (! $applicantUserId) {
            DB::table('users')->insert([
                'email' => 'demo.applicant@polar.test',
                'password' => Hash::make('PolarDemo2026!'),
                'full_name' => 'Ahmad Fauzi (Pengujian Lamaran)',
                'phone' => '080000000002',
                'role' => 'STUDENT',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $applicantUserId = (int) DB::getPdo()->lastInsertId();
        }

        $applicantStudentId = DB::table('students')->where('id_user', $applicantUserId)->value('id_student');
        if (! $applicantStudentId) {
            DB::table('students')->insert([
                'id_user' => $applicantUserId,
                'student_number' => 'DEMO-TRPL-TEST',
                'name' => 'Ahmad Fauzi',
                'phone' => '080000000002',
                'bio' => 'Akun lokal khusus untuk menguji alur pengiriman lamaran POLAR.',
                'profile_photo' => null,
                'cv_url' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $applicantStudentId = (int) DB::getPdo()->lastInsertId();
        }

        foreach ([
            ['document_type' => 'CV', 'file_name' => 'CV_AhmadFauzi_TEST_DEMO.pdf'],
            ['document_type' => 'TRANSCRIPT', 'file_name' => 'Transkrip_TRPL_TEST_DEMO.pdf'],
        ] as $document) {
            DB::table('student_documents')->updateOrInsert(
                ['id_student' => $applicantStudentId, 'document_type' => $document['document_type']],
                [
                    'file_name' => $document['file_name'],
                    'file_url' => null,
                    'verification_status' => 'DEMO',
                    'verification_note' => 'Dokumen simulasi lokal untuk uji alur, bukan dokumen resmi atau hasil verifikasi kampus.',
                    'verified_at' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $this->command?->info('Data detail lowongan, profil perusahaan, legalitas, dan dokumen mahasiswa demo berhasil disiapkan.');
        $this->command?->warn('Konten dan akun DEMO hanya untuk localhost; ganti dengan data dan dokumen terverifikasi sebelum produksi.');
    }
}
