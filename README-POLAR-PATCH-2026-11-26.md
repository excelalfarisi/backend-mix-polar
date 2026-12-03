# POLAR — Perbaikan portofolio, CV, validasi, dan chat pesanan

Patch ini dibuat berdasarkan ZIP project POLAR yang diunggah pada 26 November 2026.

## Perubahan

1. **Upload portofolio mahasiswa**
   - Insert memakai primary key khusus `id_portfolio` (bukan default `id`).
   - Penyimpanan database dibungkus transaction.
   - Berkas sementara dibersihkan bila transaksi gagal.
   - Ditambahkan migration perbaikan untuk tabel portofolio, media, revisi, dan kolom terkait CV yang belum ada.

2. **Curriculum Vitae mahasiswa**
   - Menu Akun > Profil memiliki area unggah/ganti CV.
   - Format yang diterima PDF, DOC, DOCX, maksimal 10 MB.
   - CV disimpan privat di disk `local`, dicatat pada `student_documents`, dan path-nya diselaraskan ke `students.cv_url`.
   - CV yang sudah tersimpan dapat dilihat/diunduh dan akan dilampirkan pada pengajuan lamaran.

3. **Validasi Bahasa Indonesia dan fokus otomatis**
   - Locale dan fallback Laravel diatur ke `id`.
   - Pesan validasi tersedia di `lang/id/validation.php`.
   - Script `public/js/polar-validation-focus.js` mengarahkan layar dan fokus ke field pertama yang memiliki kesalahan validasi.

4. **Chat dari pesanan freelance**
   - Tombol chat langsung tersedia dari daftar pesanan mahasiswa dan klien.
   - Mendukung pesanan marketplace dan pesanan freelance legacy.
   - Percakapan diberi konteks pesanan dan akses dibatasi hanya kepada mahasiswa penyedia dan pihak pemesan.

## Cara memasang

1. Backup folder project dan database terlebih dahulu.
2. Ekstrak ZIP ini, lalu salin/merge isi folder `polar` ke folder project Laravel yang aktif.
3. **Jangan mengganti `.env` milik project yang sedang digunakan.** File `.env` tidak disertakan dalam paket ini. `.env.example` sudah menggunakan locale Indonesia sebagai default.
4. **Pertahankan folder `storage` lama**, karena berisi CV, portofolio, avatar, lampiran, dan file pengguna.
5. Dari folder project, jalankan:

   ```bash
   php artisan migrate
   php artisan optimize:clear
   ```

6. Pastikan database yang dipakai pada `.env` adalah database POLAR yang benar. Jalankan `php artisan migrate:status` untuk memastikan migration perbaikan tercatat.
7. Jalankan ulang Laravel/ngrok dan uji:
   - Mahasiswa > Akun > Profil: unggah CV PDF/DOC/DOCX.
   - Mahasiswa > Lowongan: kirim lamaran dan pastikan CV terlampir.
   - Mahasiswa > Akun > Portofolio: terbitkan portofolio dan pastikan status langsung menjadi PUBLISHED.
   - Mahasiswa/Klien > Pesanan: klik tombol Chat pada pesanan yang sama.
   - Isi form dengan data tidak valid: layar seharusnya menuju error pertama dan pesan berbahasa Indonesia.

## Catatan kompatibilitas

- Paket ini tidak memuat `.env`, `.git`, isi `storage`, atau `database/database.sqlite` lokal agar rahasia konfigurasi dan data pengguna tidak tertimpa/terbagi. Gunakan database POLAR yang sudah dikonfigurasi pada `.env` milikmu.
- `vendor` disertakan. Jika environment PHP lokal berbeda dari mesin asal, jalankan `composer install` sesuai lock file.
- Migration bersifat aditif dan `down()` sengaja tidak menghapus data unggahan atau portofolio.
- Backup database sebelum menjalankan migration tetap wajib.


## Patch lanjutan — halaman koleksi & ringkasan portofolio
- Mendaftarkan route publik `student.portfolio.collection` pada `/mahasiswa/portofolio/mahasiswa/{student}`.
- Mengecualikan halaman koleksi publik dari pembatasan modul portofolio.
- Menyamakan kartu ringkasan portofolio pada tab Pesanan dan tab Profil/Akun: total karya, terbit publik, dan draft berasal dari nilai yang sama.
- Mengubah teks status agar tidak mengesankan adanya persetujuan admin/dosen; mahasiswa menerbitkan portofolionya secara langsung.

- Halaman koleksi publik dapat diakses melalui tombol "Lihat Semua Portofolio" pada halaman detail karya.
