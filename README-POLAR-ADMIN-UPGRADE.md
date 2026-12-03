# POLAR — Upgrade Portal Admin

## Ringkasan

Patch ini memperbaiki dan merapikan panel Admin POLAR sesuai kebutuhan:

1. Label menu **Mahasiswa dan Alumni** menjadi **Mahasiswa aja**. Route internal `mahasiswa-alumni` tetap dipertahankan agar tautan lama tidak rusak.
2. Persetujuan perusahaan dari Dashboard dan menu Mitra Perusahaan menggunakan satu helper transaksi yang sama. Perusahaan yang belum memiliki catatan verifikasi lama tetap dianggap `PENDING`; saat Admin menyetujui/menolak, sistem membuat catatan verifikasi jika memang belum ada, lalu memperbarui status terbaru. Notifikasi dan audit dibuat best-effort agar kegagalannya tidak membatalkan keputusan.
3. Antrean Verifikasi Lowongan memeriksa status `jobs.status` dan `job_details.baak_review_status` secara terpisah. Status pending di salah satu kolom tidak tertutup oleh nilai default `APPROVED` di kolom lainnya. Saat keputusan disimpan, kedua status diselaraskan.
4. Menu/route/komponen langsung **Chat Pelapor** dihapus dari panel Admin. Halaman Laporan & Komplain tetap menyediakan pembacaan laporan, kronologi, lampiran, tanggapan resmi, status, prioritas, dan audit tiket.
5. Roles & Hak Akses memiliki filter role melalui kartu role, pencarian nama/email/ID akun, filter status akun, pengaturan izin menu, dan tindakan Admin untuk mengaktifkan, menonaktifkan, memblokir, atau menghapus akses akun.
6. Menu **Keamanan & Backup** tidak ditampilkan. Script cleanup menghapus komponen Admin lama yang tidak lagi digunakan.
7. Layout Admin diperbarui dengan tema navy/teal, badge antrean, fokus keyboard, tombol tindakan, dan responsivitas yang lebih konsisten.

## Status akun dan penghapusan

Migration `2026_12_01_000001_add_account_moderation_fields_to_users.php` menambahkan kolom berikut pada `users` bila belum ada:

- `account_status` (`ACTIVE` sebagai default)
- `account_status_reason`
- `account_status_changed_at`
- `deleted_at`

Tindakan **Hapus** di menu Admin adalah *soft delete*: status menjadi `DELETED` dan `deleted_at` diisi. Akun tidak dapat login, tetapi riwayat transaksi, lamaran, chat, laporan, dan relasi audit dipertahankan. Ini disengaja agar penghapusan akun tidak merusak jejak transaksi. Admin tidak bisa memblokir atau menghapus akun ber-role ADMIN melalui halaman ini.

Middleware web memutus sesi pengguna yang berstatus selain `ACTIVE`. Login juga memeriksa status akun. Perusahaan tetap wajib memiliki catatan verifikasi terbaru `APPROVED` sebelum login.

## Tentang Chat Pelapor dan keamanan

Menghapus akses langsung **Chat Pelapor** dari Admin membatasi kanal percakapan langsung Admin-pelapor. Ini **bukan** implementasi enkripsi end-to-end atau enkripsi-at-rest. Pesan chat yang sudah ada tidak dihapus dan mekanisme chat stakeholder yang lain tetap berjalan. Laporan resmi tetap dapat dibaca/ditanggapi di Laporan & Komplain.

## Cara memasang

1. Backup database `polar_db` melalui phpMyAdmin (Export → SQL) dan simpan salinan folder proyek.
2. Ekstrak isi ZIP langsung ke `D:\laragon\laragon\www\polar` (root yang berisi `artisan`). Pilih Merge/Replace untuk file yang sama.
3. Jangan mengganti `.env`, `vendor`, `storage`, `public/storage`, atau folder upload.
4. Jalankan dari root proyek:

```powershell
php artisan optimize:clear
php artisan migrate
php artisan view:clear
php artisan route:clear
```

5. Jalankan cleanup file lama yang sudah tidak dipakai:

```powershell
powershell -ExecutionPolicy Bypass -File .\cleanup-legacy-admin-pages.ps1
```

Script hanya menghapus komponen halaman Admin lama untuk Chat Pelapor/Keamanan & Backup yang tidak lagi digunakan. Script **tidak** menghapus pesan database, file backup database, dokumen, atau lampiran.
6. Pastikan status migration:

```powershell
php artisan migrate:status
```

Migration baru seharusnya tercatat `Ran`:

`2026_12_01_000001_add_account_moderation_fields_to_users`

7. Periksa route:

```powershell
php artisan route:list --name=admin.roles-access
php artisan route:list --name=admin.job-verification
```

Jangan menjalankan `php artisan migrate:fresh` atau `db:seed` untuk patch ini.

## Pengujian manual yang disarankan

### A. Verifikasi perusahaan
- Daftarkan perusahaan baru (pendaftaran terbaru tidak memerlukan OTP email).
- Pastikan status verifikasi di `company_verifications` adalah `PENDING`.
- Login Admin → Dashboard → Mitra Perusahaan → Setujui.
- Pastikan status terbaru berubah ke `APPROVED` dan perusahaan dapat login.
- Ulangi dari halaman Manajemen → Mitra Perusahaan.

### B. Verifikasi lowongan
- Buat lowongan baru dari akun perusahaan.
- Pastikan `jobs.status = PENDING_VERIFICATION` dan `job_details.baak_review_status = PENDING`.
- Pastikan angka badge sidebar, antrean Dashboard, dan halaman Verifikasi Lowongan memuat lowongan tersebut.
- Setujui. Pastikan `jobs.status = PUBLISHED` dan `job_details.baak_review_status = APPROVED`.
- Pastikan lowongan baru tampil pada portal mahasiswa setelah disetujui.

### C. Manajemen akun
- Buka Admin → Manajemen Akun & Hak Akses.
- Pilih kartu role Mahasiswa/Perusahaan/Klien untuk memfilter pengguna.
- Coba pencarian nama, email, atau ID; gunakan filter Aktif/Nonaktif/Diblokir/Dihapus.
- Nonaktifkan atau blokir akun uji dengan alasan minimal 8 karakter; pastikan akun tersebut tidak dapat login.
- Pulihkan akun dengan tindakan Aktifkan.
- Gunakan Hapus hanya pada akun uji: ini soft delete, dan dapat dipulihkan melalui tombol Pulihkan.
- Pastikan role Administrator tidak menyediakan tombol moderasi akun.

## File yang diperbarui

- `app/Livewire/Admin/*` — Dashboard, Module, JobVerification, RolesAccess, IssueReports, dan helper persetujuan.
- `app/Livewire/Company/CreateJob.php` dan `JobManagement.php` — status awal antrean dan status pengajuan perusahaan.
- `app/Http/Controllers/CompanyAuthController.php` dan `PortalLoginController.php` — pendaftaran non-OTP berstatus pending dan pemeriksaan status saat login.
- `app/Http/Middleware/EnsureActivePolarAccount.php` — memutus sesi akun nonaktif/terblokir/dihapus.
- `bootstrap/app.php` — middleware dan alias akses role.
- `database/migrations/2026_12_01_000001_add_account_moderation_fields_to_users.php` — kolom moderasi akun.
- `routes/admin.php` dan Blade views Admin — route, menu, dan aksi.
- `public/css/polar-admin-refresh.css` dan `polar-roles-access.css` — tema dan perapian antarmuka.
- `cleanup-legacy-admin-pages.ps1` — cleanup aset halaman lama.

## Batas verifikasi

Syntax PHP pada 128 file source proyek (app, routes, bootstrap, migrations) diperiksa dengan `php -l` dan tidak ditemukan error. Lingkungan pembuatan patch tidak memiliki `vendor`/database Laragon milik pengguna, sehingga migrasi, query MySQL, Livewire runtime, dan tampilan akhir tetap perlu diuji secara lokal mengikuti langkah di atas.
