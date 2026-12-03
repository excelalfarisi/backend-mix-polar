# Perbaikan Portofolio POLAR — Publikasi Langsung

## Perubahan

1. Memperbaiki error Livewire pada `/mahasiswa/portofolio/{id}/hasil/{type}`. Sebelumnya parameter route `portfolio` bertabrakan dengan properti array bernama `$portfolio`. Properti data kini bernama `$portfolioData`. Perbaikan yang sama diterapkan pada halaman portofolio publik.
2. Submit portofolio baru langsung menyimpan `publication_status = PUBLISHED`. Portofolio langsung dapat dibuka melalui halaman publik tanpa persetujuan dosen/admin.
3. Edit portofolio yang sudah terbit langsung memperbarui baris portofolio publik; tidak lagi membuat versi `PENDING_REVIEW`.
4. Status lama `PENDING_REVIEW` diubah menjadi `PUBLISHED` oleh migration baru.
5. Menambahkan route unduhan laporan yang sudah dipakai pada halaman portofolio publik.
6. Tombol dan keterangan di halaman mahasiswa disesuaikan dengan alur publikasi langsung.

## Cara memasang

1. Backup folder project, database, dan `storage` terlebih dahulu.
2. Ekstrak ZIP ini dan gabungkan isi folder `polar` ke folder project Laravel yang aktif.
3. Pertahankan `.env` dan folder `storage` lama. Keduanya tidak disertakan dalam paket ini.
4. Dari folder project, jalankan:

   ```bash
   php artisan migrate
   php artisan optimize:clear
   ```

5. Restart Laravel dan buka ulang browser.

Migration baru bernama `2026_11_26_000002_publish_student_portfolios_without_review.php`. Migration tersebut mengubah portofolio lama yang berstatus `PENDING_REVIEW` menjadi `PUBLISHED`, agar data yang sebelumnya sudah terkirim langsung dapat dilihat publik.

## Verifikasi yang dilakukan pada paket

- Sintaks PHP untuk komponen Livewire, route, dan migration diperiksa dengan `php -l`.
- File Blade portofolio publik, hasil submit, dan akun mahasiswa berhasil dikompilasi melalui Blade compiler.
- Route `student.portfolio.result`, `student.portfolio.public`, `student.portfolio.thumbnail`, `student.portfolio.media`, dan `student.portfolio.report` terdaftar.
- Pengujian migrasi terhadap database MySQL pengguna belum dapat dijalankan dari lingkungan pengemasan; jalankan migration setelah backup pada project lokal.
