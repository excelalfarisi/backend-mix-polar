# POLAR Freelance Marketplace Repair (Laravel 13)

Patch ini memperbaiki integrasi marketplace mahasiswa, perusahaan, dan klien tanpa menghapus tabel atau data yang sudah ada.

## Perubahan utama

1. Katalog semua portal mengambil jasa aktif dari `student_freelance_services`. Portal Klien tidak lagi membaca katalog legacy `gigs` untuk halaman marketplace baru.
2. Kartu jasa/pesanan memakai aturan pemenggalan kata untuk judul/deskripsi panjang, termasuk teks tanpa spasi, agar tidak keluar dari card.
3. Pesanan marketplace dari mahasiswa/perusahaan/klien tetap tercatat pada `student_freelance_marketplace_orders` dan pembayaran pada tabel marketplace terkait.
4. Webhook Midtrans merekonsiliasi status pesanan meskipun record pembayaran sebelumnya sudah `PAID`, sehingga order yang tertinggal di `WAITING_PAYMENT` bisa dipromosikan ke `IN_PROGRESS` tanpa menggandakan riwayat.
5. Mahasiswa dapat memakai tombol `Periksa Status Pembayaran` pada halaman Proyek Saya. Aksi ini memanggil Midtrans Get Status API dan hanya menulis `PAID` setelah order ID, status provider, dan nominal cocok.
6. Pesanan Marketplace yang selesai dimunculkan di Riwayat Pengerjaan Mahasiswa.
7. ID mahasiswa dipertahankan sebagai string saat query proyek/marketplace agar cocok dengan kolom `VARCHAR(64)` yang dipakai tabel marketplace dan tabel dukungan student.

## Pemasangan

1. Backup source dan database.
2. Ekstrak ZIP patch ke root proyek, misalnya `C:\Users\ASUS\polar`, lalu pilih Merge/Replace.
3. Jangan menghapus atau mengganti `.env` lokal.
4. Jalankan:

```powershell
php artisan optimize:clear
php artisan migrate
```

5. Setelah itu jalankan Laravel dan ngrok seperti biasa.

## Diagnostik database

File `freelance_marketplace_diagnostics.sql` hanya berisi SELECT (read-only). Jalankan di phpMyAdmin dengan memilih database yang sama dengan `DB_DATABASE` di `.env`.

Catatan: arsip source yang diterima untuk pekerjaan ini tidak memuat dump MySQL operasional POLAR. Karena itu nilai baris aktual (jumlah jasa, order, dan pembayaran) belum bisa dibaca dari lingkungan kerja ini. SQL diagnostik disediakan agar hasil database nyata dapat diperiksa tanpa mengubah data.

## Status pembayaran

- Untuk pembayaran marketplace, `student_freelance_marketplace_payments.status` menyimpan status pembayaran dan `student_freelance_marketplace_orders.status` menyimpan status pekerjaan.
- `PAID` pada pembayaran terverifikasi akan mengubah order yang menunggu menjadi `IN_PROGRESS`.
- Status callback browser/parameter URL tidak dipakai sebagai bukti pembayaran.
- Notifikasi Midtrans diverifikasi di server dan status provider dikonfirmasi melalui Get Status API.
