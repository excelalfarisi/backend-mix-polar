# POLAR API Testing

Dokumen ini menjelaskan cara menguji REST API POLAR secara manual maupun otomatis.

## Status Saat Ini

API dapat diuji setelah aplikasi dijalankan dan database berisi tabel/akun POLAR yang valid.

Pengujian otomatis saat ini mencakup:

- Login mahasiswa berhasil dan menghasilkan bearer token.
- Profile autentikasi dapat dibaca menggunakan token.
- Token tidak valid menghasilkan HTTP `401`.
- Mahasiswa tidak dapat membuka area administrator dan menghasilkan HTTP `403`.

Hasil pengujian terbaru:

```text
Tests: 3
Assertions: 10
Status: Passed
```

## Persiapan

1. Pastikan migration Sanctum telah dijalankan:

```bash
php artisan migrate
```

2. Jangan menjalankan `migrate:fresh` pada database yang berisi data POLAR.

3. Jalankan aplikasi:

```bash
php artisan serve
```

4. Gunakan base URL:

```text
http://127.0.0.1:8000/api/v1
```

Untuk Android emulator atau perangkat fisik, gunakan IP LAN komputer dan buka melalui HTTP/HTTPS yang dapat dijangkau perangkat.

## Pengujian dengan curl

### 1. Login

Gunakan akun aktif yang sesuai dengan role dan profil database.

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{
    "email": "mahasiswa@student.polinela.ac.id",
    "password": "Password1!",
    "device_name": "manual-test"
  }'
```

Hasil sukses adalah HTTP `200` dan harus memuat:

```json
{
  "success": true,
  "data": {
    "token": "1|...",
    "token_type": "Bearer",
    "profile": {}
  }
}
```

Simpan nilai `data.token` sebagai variabel:

```bash
TOKEN="ISI_TOKEN_DARI_RESPONSE_LOGIN"
```

### 2. Login gagal

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"email":"mahasiswa@student.polinela.ac.id","password":"password-salah"}'
```

Diharapkan HTTP `422` dengan respons error JSON.

### 3. Profile tanpa token

```bash
curl -i http://127.0.0.1:8000/api/v1/auth/me \
  -H 'Accept: application/json'
```

Diharapkan HTTP `401`.

### 4. Profile dengan token

```bash
curl http://127.0.0.1:8000/api/v1/auth/me \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

Diharapkan HTTP `200`.

### 5. Role isolation

Jika login sebagai mahasiswa, endpoint berikut harus ditolak dengan HTTP `403`:

```bash
curl -i http://127.0.0.1:8000/api/v1/admin/dashboard \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

### 6. Logout satu token

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/logout \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

Setelah logout, token tersebut harus menghasilkan HTTP `401`.

### 7. Logout semua token

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/logout-all \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

Seluruh token milik akun yang sedang login harus dicabut.

### 8. Daftar student jobs

```bash
curl "http://127.0.0.1:8000/api/v1/student/jobs?page=1&per_page=15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

### 9. Upload avatar

```bash
curl -X POST http://127.0.0.1:8000/api/v1/profile/avatar \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'avatar=@/absolute/path/avatar.jpg'
```

Format yang diterima: JPG, JPEG, PNG, atau WebP. Ukuran maksimum 2 MB.

### 10. Upload CV mahasiswa

```bash
curl -X POST http://127.0.0.1:8000/api/v1/student/cv \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'cv=@/absolute/path/cv.pdf'
```

Format yang diterima: PDF. Ukuran maksimum 5 MB.

### 11. Marketplace dan payment status

```bash
curl http://127.0.0.1:8000/api/v1/marketplace/services \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"

curl http://127.0.0.1:8000/api/v1/marketplace/orders/1/payment-status \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

Ganti `1` dengan ID pesanan milik akun yang diuji.

## Smoke test otomatis dari terminal

Jalankan server pada terminal terpisah:

```bash
php artisan serve
```

Kemudian jalankan script dari direktori project:

```bash
chmod +x scripts/test-polar-api.sh
./scripts/test-polar-api.sh
```

Untuk pengujian autentikasi dan endpoint berdasarkan role:

```bash
POLAR_TEST_EMAIL='mahasiswa@student.polinela.ac.id' \
POLAR_TEST_PASSWORD='Password1!' \
POLAR_TEST_ROLE='STUDENT' \
./scripts/test-polar-api.sh
```

Role yang tersedia: `STUDENT`, `CLIENT`, `COMPANY`, atau `ADMIN`.

Variabel opsional:

```bash
POLAR_API_BASE_URL='http://127.0.0.1:8000/api/v1'
POLAR_TEST_TIMEOUT='15'
```

Script menguji login, profile, notification, chat, marketplace, dan endpoint role yang dipilih. Script menggunakan token untuk request terlindungi dan mencabut token yang digunakan melalui logout pada akhir pengujian. Password tidak disimpan ke dalam file script.

Hasil terminal menampilkan `PASS`, `FAIL`, atau `SKIP` untuk setiap endpoint beserta HTTP status dan ringkasan akhir.

## Pengujian menggunakan Postman/Insomnia

1. Buat environment dengan variable:

```text
base_url = http://127.0.0.1:8000/api/v1
bearer_token = (kosong sebelum login)
```

2. Kirim request `POST {{base_url}}/auth/login`.

3. Simpan `response.data.token` ke variable `bearer_token`.

4. Tambahkan header pada request terlindungi:

```text
Authorization: Bearer {{bearer_token}}
Accept: application/json
```

5. Untuk upload, gunakan mode `form-data` dan field `avatar` atau `cv` bertipe file.

6. Untuk pagination, gunakan query:

```text
page=1
per_page=15
search=kata-kunci
```

## Pengujian otomatis PHPUnit

### Menjalankan test API autentikasi

```bash
php artisan test --compact tests/Feature/ApiAuthTest.php
```

atau:

```bash
php vendor/bin/phpunit tests/Feature/ApiAuthTest.php
```

### Menjalankan seluruh test

```bash
php artisan test
```

### Route dan cache

```bash
php artisan route:list --path=api
php artisan optimize:clear
```

### Formatting PHP

```bash
php vendor/bin/pint --dirty --format agent
```

## Checklist manual

| Area | Pengujian | Status HTTP diharapkan |
|---|---|---|
| Login | Email/password valid | `200` |
| Login | Email/password salah | `422` |
| Login | Batas percobaan berlebihan | `429` |
| Auth | Tanpa bearer token | `401` |
| Auth | Token tidak valid | `401` |
| Role | Student membuka area admin | `403` |
| Role | Client membuka endpoint company | `403` |
| Role | Company membuka endpoint student | `403` |
| Account | Akun diblokir atau tidak aktif | `403` atau `422` saat login |
| Profile | Profile milik sendiri | `200` |
| Ownership | Pesan atau pesanan milik user lain | `404` atau `403` |
| Validation | Field wajib kosong | `422` |
| Upload | Avatar/berkas tidak valid | `422` |
| Upload | Ukuran melewati batas | `422` |
| Marketplace | Checkout pesanan yang sudah dibayar | `409` |
| Pagination | Page/per-page valid | `200` |
| Not-found | Resource tidak ditemukan | `404` |

## Checklist pengujian otomatis yang masih diperlukan

- Company pending/rejected login behavior.
- Blocked, inactive dan deleted account behavior.
- Cross-role student/client/company/admin isolation.
- Cross-owner marketplace order access.
- Notification read ownership.
- Conversation participant membership.
- Chat send/read ownership dan attachment validation.
- Marketplace nominal Midtrans dari database.
- Marketplace status transition dan idempotent callback.
- CV, avatar, dokumen dan message upload MIME/size validation.
- Admin account status moderation.

## Larangan pengujian

- Jangan gunakan `php artisan migrate:fresh` pada database existing.
- Jangan menghapus data demo atau pengguna untuk membuat test.
- Jangan mengirim status pembayaran dari React Native sebagai sumber kebenaran.
- Jangan menguji API menggunakan mock data sebagai pengganti database production.
- Jangan membagikan bearer token, password atau kredensial Midtrans dalam dokumentasi atau log.
