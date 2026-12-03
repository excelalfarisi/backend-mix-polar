# POLAR — Fix Foto Profil Akun Klien

Patch ini memperbaiki alur upload foto klien dari pemilihan file hingga foto tersaji di pengaturan akun, header, sidebar, dan URL avatar publik.

## Penyebab yang ditangani

- Form foto sebelumnya memakai input file tersembunyi di dalam label; patch ini memakai label `for` yang eksplisit dan `wire:model.live` agar status file pilihan segera tersinkron ke Livewire.
- Aksi upload sebelumnya tidak memverifikasi bahwa baris klien yang tepat benar-benar sudah menunjuk ke path baru di database. Patch ini mengunci update dengan `id_client` dan `id_user`, lalu membaca ulang path setelah transaksi.
- Layout header/sidebar berada di luar root komponen Livewire sehingga tidak otomatis ikut di-render ulang setelah upload. Patch ini mengirim event browser untuk memperbarui avatar di layout saat foto berhasil disimpan.
- Endpoint foto klien sebelumnya mensyaratkan nilai `users.role = CLIENT`. Patch ini memakai relasi `clients.id_client` sebagai kunci foto sehingga foto tidak gagal hanya karena variasi role legacy pada data lama.
- Response foto memakai header no-cache dan URL berversi berdasarkan path UUID yang tersimpan.

## Struktur ZIP

ZIP dibuat dengan folder `app/`, `resources/`, `routes/`, dan `public/` langsung di tingkat teratas. Jangan menyalin folder pembungkus ZIP ke dalam proyek.

## Cara memasang

1. Tutup/biarkan terminal server tetap berjalan; buat backup file yang akan diganti.
2. Buka ZIP. Di tingkat teratas harus langsung terlihat folder `app`, `resources`, `routes`, dan `public`.
3. Salin/merge isi folder tersebut ke:
   `D:\laragon\laragon\www\polar`
4. Pilih Replace untuk file yang sama. Jangan mengganti `.env`, `vendor`, `storage`, atau file upload.
5. Jalankan:

   ```bash
   php artisan optimize:clear
   php artisan route:clear
   php artisan view:clear
   ```

6. Pastikan route foto tersedia:

   ```bash
   php artisan route:list --name=client.profile-photo
   ```

Tidak perlu migration atau seeder. Kolom `clients.profile_photo` sudah tersedia di database POLAR.

## Cara mengetes

1. Login dengan akun klien yang ingin diperbarui.
2. Buka Akun → Informasi Pribadi & Usaha.
3. Klik **Pilih Foto**. Tunggu sampai muncul teks "Foto baru siap disimpan" dan tombol Simpan aktif.
4. Klik **Simpan Foto Profil**. Harus muncul pesan "Foto profil klien berhasil diperbarui".
5. Foto preview, header, dan sidebar harus berubah tanpa harus logout.
6. Buka URL avatar yang dihasilkan dari `client.profile-photo` atau lihat chat dari akun mahasiswa/perusahaan.

## Diagnostik jika tetap belum berubah

Jalankan query berikut di phpMyAdmin, ganti email sesuai akun klien yang sedang login:

```sql
SELECT c.id_client, c.id_user, u.email, c.profile_photo
FROM clients AS c
JOIN users AS u ON u.id_user = c.id_user
WHERE u.email = 'demo.project.pahawang@polar.test';
```

- Jika `profile_photo` masih `NULL`, aksi upload belum menyimpan ke baris klien yang dipakai login. Periksa pesan validasi/alert di halaman Akun dan `storage/logs/laravel.log`.
- Jika `profile_photo` berisi `client-profiles/<id>/<uuid>.<ext>`, DB sudah menyimpan path. Pastikan file yang sama ada di `storage/app/public/client-profiles/<id>/` dan buka route avatar. Pesan 404 akan menjelaskan apakah path atau file tidak ditemukan.
- Jika file dan DB ada tetapi tampilan belum berubah, lakukan `Ctrl + F5` dan kirim hasil route serta query untuk pemeriksaan lanjutan.

## File yang diganti

- `app/Livewire/Client/Account.php`
- `app/Livewire/Client/Concerns/ResolvesClient.php`
- `app/Http/Controllers/StakeholderProfilePhotoController.php`
- `app/Support/ClientProfilePhoto.php`
- `app/Support/StakeholderAvatar.php`
- `resources/views/livewire/client/account.blade.php`
- `resources/views/layouts/client.blade.php`
- `resources/views/components/client-sidebar.blade.php`
- `routes/web.php`
- `public/css/polar-client.css`

## Dampak database

Tidak ada tabel baru, tidak ada migration, dan tidak menghapus data. Hanya kolom `clients.profile_photo` yang sudah ada dipakai untuk menyimpan path file.

## Pemeriksaan

Seluruh file PHP yang disertakan lolos `php -l`. Lingkungan pembuatan patch tidak terhubung ke MySQL/Laragon pengguna, jadi tes upload aktual harus dilakukan pada instalasi lokal.
