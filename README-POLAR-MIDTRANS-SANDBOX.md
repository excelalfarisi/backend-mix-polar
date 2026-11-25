# POLAR — Perbaikan Penawaran Mahasiswa + Midtrans Snap Sandbox

Patch ini menyambungkan alur **Klien menawarkan jasa → Mahasiswa menerima/menolak → Klien membayar → POLAR menerima webhook dan memperbarui status pesanan**.

## Apa yang diperbaiki

1. **Penawaran Klien tidak lagi bergantung pada `conversation_participants`.** Data penawaran disimpan di `customer_offers` dalam transaksi database. Pembuatan peserta chat bersifat tambahan; jika skema tabel chat lama berbeda, penawaran tetap tersimpan.
2. **Inbox penawaran Mahasiswa diperbarui otomatis.** Bagian `Daftar Penawaran Masuk (Tawaran Klien)` pada Menu & Akun melakukan refresh setiap 15 detik saat bagian tersebut dibuka.
3. **Saat Mahasiswa menerima tawaran**, POLAR membuat/menautkan `orders` berstatus `WAITING_CONFIRMATION` dan menyiapkan baris `payments` berstatus `PENDING`.
4. **Klien mendapatkan tombol `Bayar Sekarang`** pada Pesanan & Transaksi setelah Mahasiswa menerima tawaran.
5. **Checkout menggunakan Midtrans Snap Redirect.** API request dilakukan dari server dengan Server Key; metode yang diminta di Snap adalah QRIS (`other_qris`) dan BNI Virtual Account (`bni_va`).
6. **Webhook memverifikasi notifikasi.** Signature diverifikasi dengan Signature Secret Key Midtrans, status diperiksa ulang melalui Get Status API, dan nominal wajib cocok dengan tagihan POLAR. Return URL/browser tidak dapat mengubah pembayaran menjadi `PAID`.
7. **Jika pembayaran berhasil diverifikasi**, `payments.status` menjadi `PAID`, `orders.status` berubah dari menunggu pembayaran menjadi `IN_PROGRESS`, riwayat status ditambah, dan Klien serta Mahasiswa mendapat notifikasi.

Patch ini menggunakan Laravel HTTP Client; **tidak perlu menjalankan `composer require midtrans/midtrans-php`** untuk kode yang disediakan.

## File dalam patch

- `app/Livewire/Client/Freelance.php`
- `app/Livewire/Client/Transactions.php`
- `app/Livewire/Student/Account.php`
- `app/Http/Controllers/ClientPaymentController.php`
- `app/Http/Controllers/MidtransWebhookController.php`
- `app/Services/MidtransSnapService.php`
- `resources/views/livewire/client/transactions.blade.php`
- `resources/views/livewire/student/account.blade.php`
- `config/midtrans.php`
- `database/migrations/2026_11_24_000001_create_payment_gateway_transactions_table.php`
- `app/Livewire/Client/Concerns/ResolvesClient.php` (helper konteks akun Klien)
- `PATCH-ROUTE-CLIENT-MIDTRANS.txt` (snippet route yang perlu digabung manual; tidak menimpa route project)

## A. Pasang patch di project Laravel

1. **Backup** folder project dan database `polar_db` terlebih dahulu.
2. Ekstrak ZIP ke root Laravel, misalnya `C:\Users\ASUS\polar`, dengan struktur folder tetap dipertahankan.
3. Replace file komponen/view yang tercantum di atas. Pastikan project sudah memasang Portal Klien sehingga trait `App\Livewire\Client\Concerns\ResolvesClient` dan layout klien tersedia.
4. **Gabungkan route, jangan menghapus route tambahan.** Pada `routes/client.php`, tambahkan import berikut satu kali:

   ```php
   use App\Http\Controllers\ClientPaymentController;
   use App\Http\Controllers\MidtransWebhookController;
   use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
   ```

   Di dalam group `Route::prefix('klien')->name('client.')->group(...)`, tambahkan route checkout:

   ```php
   Route::get('/pembayaran/{order}/checkout', [ClientPaymentController::class, 'checkout'])
       ->whereNumber('order')->name('payments.checkout');
   ```

   Di luar group klien (di bagian bawah file), tambahkan webhook:

   ```php
   Route::post('/midtrans/notification', [MidtransWebhookController::class, 'handle'])
       ->withoutMiddleware([ValidateCsrfToken::class])
       ->name('midtrans.notification');
   ```

   Rincian snippet juga tersedia pada `PATCH-ROUTE-CLIENT-MIDTRANS.txt`. Pastikan `routes/web.php` sudah memuat `require __DIR__.'/client.php';`. Jika belum, tambahkan satu kali. Jangan mengganti seluruh `routes/web.php` jika sudah memiliki route lain.

5. Jalankan migration baru. Migration ini hanya menambahkan `payment_gateway_transactions`; tidak menghapus `orders`, `payments`, atau data lama. Struktur inti POLAR termasuk tabel `payments` harus sudah ada.

   ```powershell
   php artisan migrate
   ```

6. Bersihkan cache dan periksa route:

   ```powershell
   php artisan optimize:clear
   php artisan view:clear
   php artisan route:list --name=client.payments.checkout
   php artisan route:list --name=midtrans.notification
   ```

## B. Siapkan akun dan kredensial Midtrans Sandbox

1. Daftar/login ke <https://dashboard.midtrans.com/>.
2. Gunakan **mode Sandbox**, bukan Production, untuk pengembangan. Sandbox menyediakan transaksi simulasi tanpa dana sungguhan.
3. Buka **Settings → Access Keys** pada Dashboard Midtrans, dalam mode Sandbox. Siapkan:
   - **Server Key** — dipakai server POLAR untuk membuat transaksi Snap dan meminta status transaksi.
   - **Client Key** — disimpan untuk kebutuhan integrasi frontend selanjutnya; implementasi Snap Redirect dalam patch ini tidak mengirim Client Key ke browser.
   - **Signature Secret Key** — dipakai khusus untuk memverifikasi signature webhook.
4. Buka file `.env` pada project (jangan mengganti semua isinya). Tambahkan nilai berikut menggunakan kredensial Sandbox milik akun kamu:

   ```dotenv
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_SERVER_KEY=YOUR_SANDBOX_SERVER_KEY
   MIDTRANS_CLIENT_KEY=YOUR_SANDBOX_CLIENT_KEY
   MIDTRANS_SIGNATURE_KEY=ISI_SIGNATURE_SECRET_KEY_SANDBOX
   MIDTRANS_PREVIOUS_SIGNATURE_KEY=
   ```

   **Jangan kirim Server Key atau Signature Secret Key ke chat, jangan commit `.env` ke Git, dan jangan menaruh Server Key di Blade/JavaScript.**

   Catatan versi: sejak perubahan Midtrans pada **28 Oktober 2026**, Signature Secret Key terpisah dari Server Key untuk memverifikasi HTTP Notification. Karena itu, isi `MIDTRANS_SIGNATURE_KEY` dengan Signature Secret Key dari Access Keys, bukan Server Key. `MIDTRANS_PREVIOUS_SIGNATURE_KEY` hanya dipakai sementara saat rotasi key.

5. Jalankan ulang konfigurasi:

   ```powershell
   php artisan config:clear
   php artisan optimize:clear
   ```

## C. Aktifkan kanal pembayaran

Pada Dashboard Midtrans mode Sandbox, periksa **Snap Preference / Payment Settings** agar kanal yang diperlukan tersedia:

- **Other QRIS** (`other_qris`)
- **BNI Virtual Account** (`bni_va`)

Midtrans mensyaratkan paling tidak salah satu acquirer QRIS seperti GoPay atau ShopeePay aktif agar kanal Other QRIS dapat digunakan. Jika QRIS tidak muncul, periksa status aktivasi kanal QRIS pada dashboard Sandbox.

## D. Pasang URL webhook agar status database otomatis berubah

Midtrans tidak dapat mengirim webhook ke `localhost`. Untuk pengujian lokal, expose Laravel ke internet melalui URL HTTPS sementara, misalnya ngrok.

1. Jalankan Laravel:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

2. Buka terminal lain, jalankan ngrok (setelah ngrok terpasang dan akun sudah dikonfigurasi):

   ```powershell
   ngrok http 8000
   ```

3. Salin alamat HTTPS yang diberikan ngrok, misalnya `https://contoh-subdomain.ngrok-free.app`.
4. Masuk Midtrans Dashboard → **Settings → Configuration**. Atur:

   - **Payment Notification URL**: `https://contoh-subdomain.ngrok-free.app/midtrans/notification`
   - **Finish Redirect URL**: `https://contoh-subdomain.ngrok-free.app/klien/pesanan-transaksi`
   - **Unfinished Redirect URL**: gunakan URL Pesanan & Transaksi yang sama.
   - **Error Redirect URL**: gunakan URL Pesanan & Transaksi yang sama.

5. Simpan perubahan. Bila alamat ngrok berubah setelah restart, perbarui URL pada Dashboard Midtrans.

## E. Uji alur dari dua akun

Gunakan dua sesi browser/profil browser agar akun Klien dan Mahasiswa tidak saling menimpa sesi login.

1. Login sebagai **Klien**.
2. Buka **Freelance**, pilih jasa yang diterbitkan Mahasiswa, isi ruang lingkup, nominal, dan tenggat, lalu kirim penawaran.
3. Login sebagai **Mahasiswa yang menerima penawaran** (pastikan `id_student`-nya benar).
4. Buka **Menu & Akun → Pesanan & Transaksi**. Bagian **Daftar Penawaran Masuk (Tawaran Klien)** akan refresh berkala saat halaman ini dibuka. Klik **Terima Tawaran** atau **Tolak**.
5. Bila diterima, masuk kembali ke akun Klien dan buka **Pesanan & Transaksi**. Pesanan harus muncul dengan pembayaran `PENDING` dan tombol **Bayar Sekarang**.
6. Klik **Bayar Sekarang**. POLAR membuat Snap transaction dari backend dan mengalihkan Klien ke halaman pembayaran Midtrans Sandbox.
7. Pilih QRIS atau BNI Virtual Account yang tersedia, lalu selesaikan transaksi melalui simulator/test flow Sandbox Midtrans. Jangan membayar nomor atau QR Sandbox menggunakan uang sungguhan.
8. Setelah Midtrans mengirim webhook dan POLAR memverifikasi signature, status pembayaran menjadi `PAID` dan pesanan menjadi `IN_PROGRESS`. Klien dan Mahasiswa menerima notifikasi.

## F. Verifikasi di phpMyAdmin

Ambil ID pesanan dari layar, lalu jalankan query berikut di database `polar_db` (ganti `123` dengan ID pesanan yang diuji):

```sql
SELECT
    o.id_order,
    o.status AS order_status,
    o.price,
    p.id_payment,
    p.status AS payment_status,
    p.payment_method,
    p.gateway_transaction_id,
    gt.gateway_order_id,
    gt.status AS gateway_status,
    gt.payment_type
FROM orders AS o
LEFT JOIN payments AS p ON p.id_order = o.id_order
LEFT JOIN payment_gateway_transactions AS gt ON gt.id_payment = p.id_payment
WHERE o.id_order = 123
ORDER BY p.id_payment, gt.id_gateway_transaction;
```

Untuk pembayaran Sandbox yang sukses, hasil akhir yang diharapkan adalah `payment_status = PAID`, `order_status = IN_PROGRESS`, dan `gateway_status = PAID`.

## G. Jika terjadi kendala

- **Penawaran tidak muncul di Mahasiswa:** pastikan penawaran benar-benar tercatat sebagai `PENDING` di `customer_offers`, nilai `id_student` sama dengan mahasiswa yang login, dan akun Mahasiswa memiliki relasi `students.id_user` yang benar. Buka Menu & Akun → Pesanan & Transaksi.
- **Pesanan muncul tetapi tombol Bayar tidak ada:** pastikan status `orders` masih `WAITING_CONFIRMATION` dan status pembayaran belum `PAID`. Muat ulang Pesanan & Transaksi.
- **Snap gagal dibuat / Unauthorized:** pastikan `MIDTRANS_SERVER_KEY` berasal dari mode Sandbox dan jangan tertukar dengan Client Key.
- **Signature webhook tidak valid:** periksa `MIDTRANS_SIGNATURE_KEY` (Signature Secret Key), bukan Server Key. Setelah mengganti `.env`, jalankan `php artisan config:clear`.
- **Status pembayaran tetap PENDING:** pastikan URL webhook dapat diakses dari internet, ngrok masih berjalan, dan cek Notification History pada Dashboard Midtrans serta `storage/logs/laravel.log`.
- **QRIS tidak tersedia:** pastikan kanal Other QRIS dan acquirer QRIS Sandbox yang diperlukan sudah aktif.

## Batasan yang perlu dipahami

- Ini adalah **integrasi Sandbox untuk pengujian**, bukan aktivasi pembayaran Production. Jangan ubah `MIDTRANS_IS_PRODUCTION=true` sampai akun merchant disetujui, Production keys sudah dipasang, URL webhook produksi HTTPS aktif, dan semua skenario diuji.
- Midtrans adalah payment gateway. Patch ini memverifikasi pembayaran dan menyinkronkan status order POLAR; patch ini **belum membuat rekening escrow terpisah, pemecahan dana (split settlement), atau payout otomatis ke rekening Mahasiswa**. Jangan tampilkan saldo escrow sebagai dana yang sudah ditahan/dicairkan hanya dari status `PAID`.
- Halaman Snap Sandbox dan webhook tidak bisa diuji sampai kamu mengisi kredensial akun Midtrans sendiri dan memasang URL webhook publik.
- Pemasangan patch ini tidak mengubah kredensial atau isi `.env` yang sudah ada.
