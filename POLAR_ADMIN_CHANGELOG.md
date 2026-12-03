# Changelog — POLAR Admin Management Upgrade

## Navigasi dan desain
- Mengubah label `Mahasiswa dan Alumni` menjadi `Mahasiswa aja` tanpa mengubah slug route agar kompatibilitas terjaga.
- Menghilangkan menu Chat Pelapor dan Keamanan & Backup dari sidebar dan route aktif.
- Menata ulang navigasi Admin dan memperjelas status antrean melalui badge.
- Memperbarui tema navy/teal, gaya kartu, tabel, status, tombol, fokus keyboard, dan tampilan responsif.

## Mitra Perusahaan
- Menyatukan aksi persetujuan/penolakan perusahaan di Dashboard dan halaman Mitra Perusahaan melalui `ResolvesAdmin::reviewCompanyVerification()`.
- Perusahaan yang belum punya catatan verifikasi dianggap PENDING; helper membuat catatan saat keputusan Admin jika diperlukan.
- Keputusan verifikasi disimpan dalam transaksi; notifikasi dan audit dicoba setelah commit dan tidak membatalkan approval jika gagal.
- Login perusahaan tetap mensyaratkan catatan verifikasi terbaru berstatus APPROVED.

## Verifikasi Lowongan
- Menggunakan status dari `jobs.status` dan `job_details.baak_review_status` secara independen.
- Memperbaiki kasus nilai default `APPROVED` di detail yang sebelumnya menutupi `PENDING_VERIFICATION` di tabel jobs.
- Dashboard, badge sidebar, dan halaman verifikasi menggunakan logika antrean yang konsisten.
- Pembuatan lowongan perusahaan menyetel kedua status awal ke PENDING/PENDING_VERIFICATION.
- Approval menyelaraskan status menjadi PUBLISHED/APPROVED; penolakan menyimpan REJECTED dan alasan.

## Roles, hak akses, dan moderasi akun
- Kartu role berfungsi sebagai filter peran untuk ADMIN, STUDENT, COMPANY, dan CLIENT.
- Pencarian mencakup nama, email, dan ID pengguna; filter status mencakup Aktif, Nonaktif, Diblokir, dan Dihapus.
- Admin dapat menonaktifkan, memblokir, mengaktifkan kembali, dan melakukan soft delete pada akun non-Admin.
- Setiap tindakan mensyaratkan alasan, memperbarui status di `users`, serta mencoba mencatat audit dan notifikasi.
- Akun ADMIN dilindungi dari tindakan moderasi melalui halaman ini.
- Middleware memutus sesi akun yang tidak ACTIVE.

## Laporan dan chat
- Menghapus jalur Chat Pelapor dari Admin.
- Laporan & Komplain tetap dapat dibaca, diberi tanggapan resmi, dan diubah status/prioritasnya.
- Tidak ada pesan, laporan, dokumen, atau lampiran yang dihapus oleh patch ini.
- Penghapusan menu Chat Pelapor tidak sama dengan enkripsi end-to-end.

## Database
- Menambahkan migration `2026_12_01_000001_add_account_moderation_fields_to_users.php`.
- Kolom baru: `account_status`, `account_status_reason`, `account_status_changed_at`, `deleted_at` (hanya ditambahkan bila belum tersedia).
- Tidak ada tabel baru dan tidak ada data bisnis yang dihapus.
