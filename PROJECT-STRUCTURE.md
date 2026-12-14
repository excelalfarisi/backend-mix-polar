# Struktur Project Polar

Catatan struktur proyek Laravel ini dibuat sebagai panduan treefile. Direktori dependency besar seperti `vendor/`, `node_modules/`, dan file output/cache tidak ditampilkan secara rinci.

## Ringkasan Stack

- Laravel 13
- PHP 8.5
- Livewire 4
- Tailwind CSS 4 + Vite 8
- Midtrans PHP SDK
- Database Mysql (pengembangan)
- PHPUnit 12

## Struktur Utama

```text
polar/
├── app/
│   ├── Http/
│   │   ├── Controllers/       # Controller HTTP per area aplikasi
│   │   └── Middleware/       # Middleware autentikasi dan akses
│   ├── Livewire/              # Komponen Livewire
│   ├── Models/                # Model Eloquent
│   ├── Providers/             # Service providers Laravel
│   ├── Services/              # Layanan bisnis
│   ├── Support/               # Helper dan utilitas pendukung
│   └── polar/                 # Modul/patch khusus ekosistem Polar
├── bootstrap/
│   ├── app.php
│   ├── providers.php
│   └── cache/
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── database.php
│   ├── midtrans.php
│   ├── polar.php
│   ├── services.php
│   └── ...
├── database/
│   ├── migrations/            # Migrasi skema database
│   ├── seeders/               # Seeder demo dan data awal
│   ├── factories/             # Factory model testing
│   ├── database.sqlite        # Database SQLite lokal
│   └── *.sql                  # SQL diagnosis/repair/support
├── public/
│   ├── css/                   # CSS khusus per halaman/fitur
│   ├── js/                    # JavaScript khusus fitur
│   ├── images/                # Gambar publik
│   ├── build/                 # Output asset Vite
│   ├── index.php
│   └── robots.txt
├── resources/
│   ├── css/                   # CSS sumber
│   ├── js/                    # JavaScript sumber
│   └── views/
│       ├── auth/              # Tampilan autentikasi
│       ├── components/        # Komponen Blade
│       ├── layouts/           # Layout Blade
│       ├── livewire/          # Tampilan komponen Livewire
│       └── welcome.blade.php
├── routes/
│   ├── web.php                # Rute web utama
│   ├── admin.php              # Rute administrator
│   ├── client.php             # Rute klien
│   ├── company.php            # Rute perusahaan
│   ├── student.php            # Rute mahasiswa
│   ├── console.php
│   ├── portal-login.php
│   └── portal-logout.php
├── storage/
│   ├── app/
│   ├── framework/
│   └── logs/
├── tests/
│   ├── Feature/               # Pengujian fitur HTTP/Livewire
│   └── Unit/                  # Pengujian unit
├── app, routes, dan module khusus/
├── .env                       # Konfigurasi lingkungan lokal
├── .env.example               # Template environment
├── AGENTS.md                  # Panduan untuk coding agent
├── CLAUDE.md                  # Panduan tambahan untuk Claude
├── boost.json                 # Konfigurasi Laravel Boost
├── .mcp.json                  # Konfigurasi MCP server
├── artisan                    # CLI Laravel
├── composer.json              # Dependency PHP
├── composer.lock              # Versi dependency PHP terkunci
├── package.json               # Dependency JavaScript
├── package-lock.json          # Versi dependency JavaScript terkunci
├── vite.config.js             # Konfigurasi Vite
└── phpunit.xml                # Konfigurasi pengujian PHPUnit
```

## Area Fitur Utama

### Portal dan Autentikasi

- Login/Logout portal.
- Autentikasi mahasiswa, klien, perusahaan, dan admin.
- Middleware serta tampilan auth di `app/Http/` dan `resources/views/auth/`.
- Patch dan script login tersedia dalam beberapa file `PASANG`, `PATCH`, dan `ROUTE-*.txt`.

### Mahasiswa

- Profil dan akun mahasiswa.
- Dokumen, CV, portofolio, dan data visual.
- Notifikasi serta fitur marketplace freelance.
- Tampilan khusus dan perbaikan mobile/inbox terdapat di `resources/views/`, `public/css/`, dan `public/js/`.

### Perusahaan dan Klien

- Profil perusahaan dan klien.
- Job, offer, talent, issue report, support ticket, serta password OTP.
- Rute terpisah di `routes/company.php` dan `routes/client.php`.

### Administrator

- Dashboard, modul akses peran, activity log, issue report, marketplace, dan moderation.
- Rute utama di `routes/admin.php`.
- Perbaikan UI, sidebar, logout, dan customer service didukung oleh script PowerShell serta file README changelog.

### Marketplace Freelance

- Project, order, negotiation, reputasi, dispute, offer, dan delivery.
- Implementasi migrasi dan seeder terpisah di `database/`.
- Sebagian integrasi UI tersedia di `public/css/polar-freelance-marketplace.css` dan `public/js/polar-marketplace-snap.js`.

### Pembayaran

- Integrasi Midtrans melalui `config/midtrans.php` dan dependency `midtrans/midtrans-php`.
- Transaksi pembayaran dimodelkan dan didukung migration/seeder serta dokumen sandbox.

## File Database Penting

```text
database/
├── migrations/
│   ├── 0001_*_create_users_table.php
│   ├── 2026_11_20_*_student_account_feature_tables.php
│   ├── 2026_11_24_*_payment_gateway_transactions.php
│   ├── 2026_11_24_*_freelance_marketplace_tables.php
│   ├── 2026_11_30_*_freelance_negotiation_reputation_and_disputes.php
│   └── 2026_12_07_*_remember_token_to_users.php
├── seeders/
│   ├── DatabaseSeeder.php
│   ├── PolarDemoSeeder.php
│   ├── PolarDetailDemoSeeder.php
│   ├── PolarFreelanceEcosystemSeeder.php
│   ├── PolarMessageDemoSeeder.php
│   ├── PolarPaymentGatewayDemoSeeder.php
│   ├── PolarProjectFigmaDemoSeeder.php
│   └── PolarProjectOrdersDemoSeeder.php
└── database.sqlite
```

## Dokumentasi dan Script Pemeliharaan

Dokumentasi perubahan khusus tersedia melalui file `README-POLAR-*`, `POLAR_*_CHANGELOG.md`, dan file repair SQL. Banyak pekerjaan pemeliharaan dilakukan dengan script PowerShell karena aplikasi pernah mendapat patch area/fitur secara terpisah:

- Sidebar/admin/customer service: `install-polar-admin-*` dan `install-polar-customer-service.ps1`.
- Login/logout: `Apply-Portal-Login-Update.ps1`, `install-polar-logout.ps1`, dan `remove-admin-duplicate-logout.ps1`.
- Responsif/inbox/chat: `install-polar-responsive.ps1`, `install-polar-student-*`, dan `install-polar-chat-inbox.ps1`.
- Patch route dan text route: `PATCH-ROUTE-*.txt`, `ROUTE-*.txt`, dan file `PASANG-*.txt`.

## Perintah Umum

```bash
# Jalankan aplikasi
php artisan serve
npm run dev

# Migrasi dan seeder
php artisan migrate
php artisan migrate:fresh
php artisan db:seed

# Build frontend
npm run build

# Pengujian
php artisan test
```

## Catatan Laravel Boost

Project sudah memiliki integrasi Laravel Boost:

- `AGENTS.md` berisi guidelines aplikasi.
- `boost.json` menyimpan konfigurasi Boost.
- `.mcp.json` menyimpan konfigurasi MCP server.
