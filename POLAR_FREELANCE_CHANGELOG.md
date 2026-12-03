# POLAR — Catatan Revisi Freelance

Tanggal pengerjaan: 30 November 2026  
Basis: source ZIP POLAR yang dikirim pengguna, dump `polar_db`, dan screenshot halaman Marketplace mahasiswa.

## Ringkasan

Revisi membangun lapisan negosiasi, persetujuan kesepakatan, reputasi mahasiswa, ulasan, profil freelancer publik, dan moderasi sengketa di atas modul Freelance Marketplace yang sudah ada. Integrasi Midtrans Snap yang ada dipertahankan. Perubahan dilakukan pada salinan source proyek; tidak ada database pengguna yang dijalankan atau dimutasi selama pembuatan paket ini.

## Alur marketplace yang ditambahkan

1. Pemesan memilih jasa dan mengirim brief, ruang lingkup, deliverables, anggaran awal, dan tenggat yang diusulkan.
2. Pesanan dimulai pada status `NEGOTIATING`. Kedua pihak dapat mengirim penawaran balasan. Setiap perubahan penawaran disimpan sebagai versi baru.
3. Masing-masing pihak mengunci versi penawaran yang sama. Setiap versi kesepakatan disimpan sebagai snapshot dan SHA-256 hash. Perubahan penawaran baru membatalkan kunci versi sebelumnya.
4. Setelah kedua pihak mengunci versi yang sama, status menjadi `AGREEMENT_LOCKED`. Mahasiswa kemudian dapat menerima atau menolak pengajuan.
5. Jika mahasiswa menerima, status menjadi `WAITING_PAYMENT` dan alur checkout Midtrans Snap yang sudah ada digunakan. Pekerjaan baru dapat dimulai setelah pembayaran dikonfirmasi oleh status pembayaran/webhook yang valid.
6. Mahasiswa mengirim hasil pekerjaan. Revisi tidak lagi dibatasi oleh penghitung revisi lama; proyek diselesaikan setelah pemesan menyetujui hasil.
7. Setelah proyek selesai dan pembayaran terverifikasi, pemesan dapat memberi satu ulasan per pesanan. Rating dan komentar terverifikasi masuk ke profil mahasiswa.

### Status penting

`NEGOTIATING` → `AGREEMENT_LOCKED` → `WAITING_PAYMENT` → `IN_PROGRESS` → `SUBMITTED_FOR_REVIEW` ↔ `REVISION_REQUESTED` → `COMPLETED`.

Sengketa mengalihkan pesanan ke `UNDER_REVIEW`; keputusan admin dapat mengembalikan ke tahap pengerjaan, menyelesaikan untuk mahasiswa jika pembayaran terverifikasi, atau menandai pembatalan dengan refund yang masih menunggu tindakan pada penyedia pembayaran.

## Reputasi dan profil mahasiswa

- Profil akun mahasiswa sekarang menyediakan upload foto profil (JPG/JPEG/PNG/WEBP, maksimum 4 MB), ringkasan reputasi, jumlah proyek selesai/berjalan, rating, jumlah ulasan, proyek terbaru, dan tautan profil publik.
- Profil publik menggunakan route `/freelancer/{student}` dan dapat dibuka oleh stakeholder POLAR. Yang ditampilkan adalah informasi profil dan portofolio dengan status `PUBLISHED`, serta ulasan/riwayat marketplace yang memenuhi syarat.
- Bukti sengketa disimpan pada disk privat dan hanya tersedia untuk admin melalui endpoint yang melakukan pemeriksaan role.
- Reputasi 0–100 dihitung dengan rumus transparan: `60 + min(20, proyek_selesai × 2) + ((rata_rata_rating − 3) × 10 jika ada ulasan) − 10 per sengketa yang diputus merugikan mahasiswa`, lalu dibatasi pada rentang 0–100.
- Status “sedang dikerjakan” hanya menghitung `IN_PROGRESS`, `SUBMITTED_FOR_REVIEW`, `REVISION_REQUESTED`, dan `UNDER_REVIEW`; status negosiasi, kunci kesepakatan, dan menunggu pembayaran tidak dihitung sebagai pekerjaan aktif.
- Rating tidak dibuat-buat dari transaksi lama. Data awal yang tidak memiliki ulasan tetap memiliki `review_count = 0`.

## Pembatalan, banding, dan penahanan internal

- Mahasiswa atau pemesan dapat membuka sengketa pada proyek yang telah dibayar dan sedang dikerjakan/ditinjau.
- Tenggat pemeriksaan disimpan sebagai waktu pengajuan + 48 jam. Kedua pihak dapat menyampaikan bukti, dan pihak lawan dapat mengajukan banding.
- Ketika sengketa dibuka, status pencatatan payout internal POLAR ditahan.
- Admin mempunyai halaman **Moderasi Freelance** untuk memeriksa kronologi/bukti dan memutuskan: lanjutkan proyek, lepaskan hasil ke mahasiswa (hanya jika pembayaran sudah terverifikasi), atau setujui refund setelah masa pemeriksaan 48 jam.
- Keputusan admin dicatat ke `admin_activity_logs` dan notifikasi para pihak.

**Batas integrasi dana yang perlu diketahui:** kode lama POLAR menggunakan ledger payout internal dan pencairan manual. Ini bukan escrow sungguhan dari Midtrans. Implementasi ini menahan status payout internal, bukan uang di rekening Midtrans. Keputusan refund hanya mengubah status menjadi `PENDING_PROVIDER_REFUND`; pemanggilan refund resmi Midtrans belum dijalankan oleh kode ini. Sebelum penggunaan produksi, perlu integrasi dan pengujian refund provider serta prosedur rekonsiliasi transaksi.

## Pemisahan menu

- Label sidebar mahasiswa berubah menjadi **Freelance**.
- Tab di menu Freelance: **Jelajahi Jasa**, **Jasa Saya**, **Proyek Perusahaan**, dan **Pesanan**.
- Penawaran kerja langsung dari perusahaan ditampilkan pada halaman **Lowongan**; URL `/mahasiswa/penawaran` dipertahankan sebagai redirect agar tautan lama tidak putus.
- Penawaran proyek freelance langsung dari perusahaan ditampilkan pada tab **Proyek Perusahaan**.
- Item notifikasi sidebar dihapus pada sidebar mahasiswa, klien, perusahaan, dan admin. Ikon lonceng/header dan halaman notifikasi tetap dipakai.
- Admin mendapat halaman `/admin/moderasi-freelance`.

**Batas jalur perusahaan:** `company_freelance_offers` tetap memakai proses penawaran/kontrak langsung perusahaan yang sudah ada. Tab Proyek Perusahaan menampilkannya dan mendukung terima/tolak, tetapi jalur kontrak langsung perusahaan tersebut belum disatukan sepenuhnya dengan negosiasi + checkout Midtrans Marketplace. Pesanan jasa marketplace dari mahasiswa/klien/perusahaan memakai alur negosiasi baru.

## Database

Migration baru: `database/migrations/2026_11_30_000001_create_freelance_negotiation_reputation_and_disputes.php`.

Tabel baru:

| Tabel | Kegunaan |
|---|---|
| `student_freelance_marketplace_negotiations` | Ruang negosiasi per pesanan dan versi aktif |
| `student_freelance_marketplace_offers` | Riwayat penawaran harga, ruang lingkup, deliverables, dan tenggat per versi |
| `student_freelance_marketplace_agreements` | Snapshot/hash kesepakatan dan waktu kunci masing-masing pihak |
| `student_freelance_marketplace_reviews` | Rating/komentar terverifikasi, satu review per pesanan |
| `student_freelance_reputations` | Snapshot skor, rata-rata rating, dan statistik pekerjaan |
| `student_freelance_reputation_events` | Jejak perubahan skor reputasi |
| `student_freelance_marketplace_disputes` | Sengketa, tenggat 48 jam, banding, dan keputusan admin |
| `student_freelance_marketplace_dispute_evidence` | Bukti teks, file privat, atau URL terkait sengketa |

Kolom baru pada `student_freelance_marketplace_orders`: `agreement_locked_at` dan `under_review_at`.

Migration juga membuat penawaran awal dari pesanan lama berstatus `REQUESTED`/`NEGOTIATING` yang belum punya negosiasi, bila identitas pemesan dapat ditemukan. Pesanan `REQUESTED` tersebut dipindahkan ke `NEGOTIATING` agar para pihak dapat meninjau dan mengonfirmasi ulang ruang lingkup. Riwayat `delivery_days` dan `revision_limit` lama **tidak dihapus** dari database supaya data historis tidak rusak; form dan tampilan jasa baru tidak lagi meminta atau menampilkan hari pengerjaan/batas revisi.

### Ketidaksesuaian migration yang ditemukan

Source ZIP memuat 32 migration sebelum revisi (33 setelah migration baru), sedangkan tabel `migrations` di SQL dump yang diberikan hanya mencatat 25 migration. Tujuh migration source yang tidak tercatat di dump:

- `2026_11_25_000001_create_admin_issue_report_events_table`
- `2026_11_25_000002_create_polar_role_module_access_table`
- `2026_11_25_000003_create_client_password_otps_table`
- `2026_11_25_000004_create_student_password_otps_table`
- `2026_11_25_000005_create_company_auth_otps_table`
- `2026_11_26_000001_repair_student_cv_and_portfolio_tables`
- `2026_11_26_000002_publish_student_portfolios_without_review`

Jangan menjalankan `migrate:fresh` pada database berisi data. Backup database dulu, cek `php artisan migrate:status`, dan periksa migration yang pending/struktur tabel yang sudah ada sebelum menjalankan `php artisan migrate`.

## Akun dan data demo

Seeder: `database/seeders/PolarFreelanceEcosystemSeeder.php`. Seeder hanya boleh dijalankan pada environment `local`/`testing` dan tidak membuat pembayaran `PAID`, refund, atau payout palsu.

Password demo lokal untuk seluruh akun di bawah: `PolarDemo2026!`.

| Peran | Email |
|---|---|
| Mahasiswa | `demo.student@polar.test` |
| Mahasiswa | `demo.student.daffa@polar.test` |
| Klien | `demo.project.pahawang@polar.test` |
| Klien | `demo.project.agritech@polar.test` |
| Perusahaan | `demo.company.telkom@polar.test` |
| Perusahaan | `demo.company.agro@polar.test` |
| Admin | `demo.admin.dosen@polar.test` |

Data demo membuat dua jasa, dua portofolio terpublikasi, satu negosiasi terbuka dari klien ke mahasiswa, dan satu kesepakatan terkunci dari perusahaan ke mahasiswa lain. Akun perusahaan demo dibuat sebagai verified agar skenario marketplace bisa diuji.

Jalankan hanya di database lokal/testing setelah migration:

```bash
php artisan db:seed --class="Database\\Seeders\\PolarFreelanceEcosystemSeeder"
```

Seeder akan mengatur ulang password akun demo yang cocok dengan email di atas. Jangan jalankan pada environment produksi.

## Catatan UI untuk tim desain

Pertahankan bahasa visual screenshot saat ini:

- Navy utama: `#102B45`
- Teal aksen: `#0AA99D`
- Latar halaman: `#F5F7FF`
- Border: `#DCE5F3`
- Card: putih

Komponen/layar yang perlu disesuaikan:

1. Sidebar mahasiswa: label **Freelance**, hilangkan item Notifikasi dan Penawaran Kerja & Proyek; ikon lonceng di header tetap ada.
2. Kartu jasa: tampilkan foto/avatar, skor reputasi, jumlah proyek selesai, proyek aktif, rating/jumlah ulasan, jumlah portofolio, harga awal negosiasi, dan tautan profil. Hilangkan hari pengerjaan dan limit revisi.
3. Form terbitkan jasa: nama, kategori, deskripsi, portofolio/hasil relevan, dan harga awal untuk negosiasi; jangan tampilkan hari pengerjaan/batas revisi.
4. Detail pemesanan: brief, ruang lingkup, deliverables, anggaran awal, tenggat, dan histori versi penawaran.
5. Ruang negosiasi: riwayat penawaran, harga/tenggat/scope/deliverables per versi, tombol kunci kesepakatan dari kedua pihak, serta status menunggu pihak lain.
6. Tahap sesudah negosiasi: persetujuan mahasiswa, checkout Midtrans, status pengerjaan, kirim hasil, revisi berulang, dan persetujuan akhir pemesan.
7. Profil freelancer publik: foto, ringkasan reputasi, riwayat proyek, rating/komentar, serta portofolio publik.
8. Sengketa: form alasan/bukti, masa pemeriksaan 48 jam, banding, dan status keputusan admin.
9. Admin: halaman antrean moderasi, detail pesanan, bukti, deadline pemeriksaan, aksi keputusan, dan catatan audit.
10. Halaman Lowongan menampilkan penawaran kerja perusahaan. Tab **Proyek Perusahaan** menampilkan tawaran proyek freelance perusahaan.

## File kode utama yang berubah/ditambahkan

- `app/Livewire/Freelance/Marketplace.php`
- `app/Livewire/Student/Account.php`
- `app/Livewire/Student/Jobs.php`
- `app/Livewire/Student/ProjectHistory.php`
- `app/Livewire/Student/Notifications.php`
- `app/Livewire/Student/FreelancerPublicProfile.php` (baru)
- `app/Livewire/Admin/FreelanceDisputes.php` (baru)
- `app/Http/Controllers/FreelanceDisputeEvidenceController.php` (baru)
- `database/migrations/2026_11_30_000001_create_freelance_negotiation_reputation_and_disputes.php` (baru)
- `database/seeders/PolarFreelanceEcosystemSeeder.php` (baru)
- `database/seeders/DatabaseSeeder.php`
- `routes/web.php`, `routes/student.php`, `routes/admin.php`
- `resources/views/livewire/freelance/marketplace.blade.php`
- `resources/views/livewire/student/account.blade.php`
- `resources/views/livewire/student/jobs.blade.php`
- `resources/views/livewire/student/project-history.blade.php`
- `resources/views/livewire/student/projects.blade.php`
- `resources/views/livewire/student/freelancer-public-profile.blade.php` (baru)
- `resources/views/livewire/admin/freelance-disputes.blade.php` (baru)
- `resources/views/layouts/public.blade.php` (baru)
- `resources/views/components/student-sidebar.blade.php`
- `resources/views/components/client-sidebar.blade.php`
- `resources/views/components/company-sidebar.blade.php`
- `resources/views/components/admin-sidebar.blade.php`

## Verifikasi yang berhasil dan batas pengujian

- Pemeriksaan syntax PHP (`php -l`) untuk seluruh 135 file PHP pada source utama di `app`, `routes`, dan `database` (tidak menghitung salinan proyek bersarang yang tidak disertakan): **lulus, 0 error**.
- Migration baru: syntax PHP lulus.
- `composer` dan folder `vendor/` tidak tersedia pada lingkungan kerja saat paket dibuat. Karena itu `php artisan`, pemeriksaan route Laravel, render/compile Blade, migrasi database nyata, koneksi Midtrans, browser test, dan pengujian lintas akun belum dapat dijalankan di sini.
- CSS/Blade telah disesuaikan dengan tema dari screenshot, tetapi tim tetap perlu melakukan visual QA di browser setelah dependency terpasang.

## Langkah pemasangan di komputer lokal

1. Ekstrak ZIP revisi ke folder kerja baru. Simpan backup folder proyek lama dan export database sebelum mulai.
2. Pertahankan `.env` milik instalasi lokal kamu sendiri. ZIP ini tidak membawa file `.env` atau data runtime/storage.
3. Jalankan `composer install`. Jika project memakai asset Vite, jalankan `npm install` lalu `npm run build`.
4. Pastikan `.env` menunjuk ke salinan database yang sudah dibackup; jangan langsung memakai database utama untuk percobaan pertama.
5. Jalankan `php artisan migrate:status`. Tinjau delapan migration yang belum tercatat (tujuh dari source lama dan satu migration baru), lalu jalankan `php artisan migrate` setelah memastikan struktur belum dibuat manual.
6. Jalankan `php artisan storage:link` bila belum ada symlink storage publik.
7. Set `APP_ENV=local` dan jalankan seeder demo di atas.
8. Login dengan akun demo dan uji: buat/ubah penawaran → kedua pihak kunci → mahasiswa menerima → pembayaran sandbox Midtrans → pengiriman hasil → revisi → approval → ulasan. Uji sengketa 48 jam menggunakan data uji/clock yang sesuai; jangan membuat transaksi uang sungguhan.
9. Konfigurasikan callback/webhook Midtrans di environment sandbox dan verifikasi status pembayaran dari server, bukan hanya dari redirect browser.

**Jangan menyalin seluruh folder `storage` dari ZIP kosong ke proyek yang sudah dipakai.** File upload, foto, portofolio, dan bukti yang telah ada tetap berada di folder `storage` instalasi lama. Jika memasang pada folder kerja yang sama, backup dan pertahankan data tersebut secara terpisah.
