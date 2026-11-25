# POLAR — Customer Service Chat untuk Mahasiswa, Klien, Perusahaan, dan Admin

Patch ini menambahkan kanal **CS POLAR** pada bagian teratas inbox Pesan Mahasiswa, Klien, dan Perusahaan. Admin mendapatkan inbox Customer Service khusus dengan badge pesan belum dibaca dan fitur balas pesan.

Patch ini juga membawa kembali file inbox-first yang sebelumnya dipasang agar perubahan CS tidak mengembalikan perilaku lama yang otomatis membuka percakapan pertama.

## Alur pengguna

1. Mahasiswa, Klien, atau Perusahaan membuka menu **Pesan**.
2. Kartu **CS POLAR — Customer Service Resmi** berada di atas daftar percakapan.
3. Ketika kartu ditekan, sistem mencari percakapan CS milik akun tersebut. Jika belum ada, dibuat satu thread permanen untuk akun itu.
4. Pengguna mengirim pesan melalui composer chat yang sudah ada. Lampiran mengikuti aturan file chat POLAR.
5. Pesan masuk ke **Admin → Moderasi & Laporan → Customer Service**. Badge di sidebar Admin menunjukkan jumlah pesan pengguna yang belum dibaca.
6. Admin memilih thread, membaca pesan, lalu mengirim balasan. Balasan tersimpan pada percakapan yang sama dan notifikasi dikirim ke akun pengguna jika tabel `notifications` tersedia.
7. Balasan muncul di ruang chat pengguna melalui polling Livewire.

Setiap akun pengguna memiliki satu thread CS sendiri. Thread yang sama tidak dibuat berulang kali saat tombol CS ditekan lagi. Seluruh Admin yang memiliki role `ADMIN` dan profil di tabel `admins` dapat melihat serta membalas antrean CS. Admin pertama yang memiliki profil `admins` menjadi kontak routing awal pada data peserta; semua Admin tetap dapat mengakses inbox CS terpusat.

## Alur Admin

- Menu **Customer Service** membuka `/admin/customer-service` dan memiliki badge unread yang diperbarui berkala.
- Menu **Chat Pelapor** tetap tersedia di `/admin/chat-pelapor` untuk percakapan umum/pelaporan.
- Thread `CUSTOMER_SERVICE` dikeluarkan dari daftar Chat Pelapor umum agar tidak tampil ganda.

## Realtime

Inbox dan ruang chat menggunakan **Livewire polling setiap 2 detik**. Pesan baru biasanya terlihat dalam sekitar dua detik tanpa reload halaman. Ini adalah *near-real-time polling*, bukan WebSocket push. Untuk real-time push tanpa polling, project perlu mengaktifkan Laravel Reverb/Pusher dan broadcasting pada environment yang digunakan.

## Database

Tidak ada migration baru dan tidak ada tabel baru yang dibuat oleh patch ini. Fitur menggunakan tabel yang sudah dipakai sistem chat POLAR:

- `conversations`
- `conversation_participants`
- `messages`
- `users`
- `admins`
- `notifications` (opsional untuk notifikasi badge/aktivitas; unread utama dihitung dari tabel `messages`)

Tabel `conversations` perlu memiliki kolom `context_type`, `context_id`, dan `context_label`. Customer Service memakai `context_type = CUSTOMER_SERVICE` dan label `CS POLAR — Customer Service Resmi`.

Project POLAR yang menggunakan chat terbaru biasanya sudah memiliki kolom ini. Jika belum, backup database terlebih dahulu, lalu periksa dan jalankan SQL pendukung yang sudah ada pada project: `database/polar_messages_support.sql`. Jangan jalankan berulang jika kolom/tabel sudah tersedia.

## File yang dipasang

- `app/Services/PolarCustomerService.php` — membuat atau mengambil thread CS per akun.
- `app/Livewire/Admin/CustomerService.php` — inbox dan balasan Admin.
- `app/Livewire/Admin/CustomerServiceBadge.php` — badge unread di sidebar Admin.
- `app/Livewire/Admin/Messages.php` — inbox umum Admin versi inbox-first; mengecualikan thread CS agar tidak ganda.
- `app/Livewire/Student/Messages.php`, `Client/Messages.php`, `Company/Messages.php` — integrasi tombol CS dan unread count dengan inbox-first.
- `routes/admin.php` — route khusus Chat Pelapor dan Customer Service.
- Tiga view pesan stakeholder, dua view CS Admin, satu view Chat Pelapor Admin, dan sidebar Admin.

Installer tidak mengganti layout utama, controller login, model, database, atau file CSS global inbox-first yang sudah terpasang.

## Instalasi

1. Backup project dan database `polar_db`.
2. Ekstrak seluruh ZIP ke folder utama Laravel, misalnya `C:\Users\ASUS\polar`. Jangan ekstrak hanya isi folder `files`.
3. Buka PowerShell pada root project:

   ```powershell
   cd C:\Users\ASUS\polar
   powershell -ExecutionPolicy Bypass -File .\install-polar-customer-service.ps1
   ```

4. Bersihkan cache Laravel:

   ```powershell
   php artisan optimize:clear
   ```

5. Periksa route Admin:

   ```powershell
   php artisan route:list --name=admin.customer-service
   php artisan route:list --name=admin.chat
   ```

6. Buka portal:
   - Mahasiswa: `/mahasiswa/pesan`
   - Klien: `/klien/pesan`
   - Perusahaan: `/perusahaan/pesan`
   - Admin CS: `/admin/customer-service`
   - Admin Chat Pelapor umum: `/admin/chat-pelapor`

Installer membuat backup setiap file yang akan diganti ke `storage/app/polar-backups/customer-service-<timestamp>/`. Installer bisa dijalankan ulang.

## Pengujian manual

1. Login sebagai Mahasiswa, buka Pesan, tekan kartu CS POLAR, lalu kirim `Tes CS dari Mahasiswa`.
2. Login sebagai Admin dan buka Customer Service. Pastikan thread Mahasiswa terlihat dan badge unread bertambah.
3. Buka thread tersebut dan balas `Pesan diterima, kami bantu ya.`.
4. Kembali ke akun Mahasiswa. Balasan seharusnya tampil otomatis dalam sekitar dua detik selama halaman chat terbuka.
5. Ulangi dari Klien dan Perusahaan.
6. Pastikan percakapan reguler tetap berada di daftar inbox biasa dan menu Chat Pelapor Admin tidak menampilkan thread CS.

## Keamanan

- Hanya akun dengan role `STUDENT`, `CLIENT`, atau `COMPANY` yang dapat membuat/menggunakan thread CS dari portal pengguna.
- Admin memakai `ResolvesAdmin`, yang mewajibkan role `ADMIN` dan profil valid pada tabel `admins`.
- Halaman Admin CS hanya mengambil thread dengan `context_type = CUSTOMER_SERVICE`.
- Akses thread pengguna diverifikasi melalui `conversation_participants`.
- Tidak mengubah password, status akun, transaksi, atau data profil stakeholder.

## Status pengujian paket

Paket diperiksa dengan PHP lint, kompilasi Blade, pendaftaran route pada project Laravel terisolasi, dan pengecekan integritas ZIP. Pengujian transaksi MySQL end-to-end harus dilakukan pada database lokal `polar_db` milik project karena environment pemeriksaan ini tidak memiliki driver PDO MySQL.
