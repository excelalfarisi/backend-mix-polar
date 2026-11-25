# POLAR — Pulihkan Tombol Keluar Admin setelah pemasangan Customer Service

## Penyebab
Patch Customer Service mengganti `resources/views/components/admin-sidebar.blade.php` untuk menambahkan menu Customer Service, badge pesan baru, dan menu Chat Pelapor. Pada file sidebar yang dibawanya, kartu profil Admin masih memiliki ikon `log-out` dekoratif, tetapi komponen/form logout yang benar tidak disisipkan. Akibatnya tombol Keluar Admin yang sebelumnya tersedia hilang.

## Perbaikan
Installer ini:
- mempertahankan seluruh menu CS dan Chat Pelapor yang sudah dipasang;
- menghapus ikon logout kecil dekoratif dari kartu profil Admin;
- menambahkan `<x-polar-logout-button />` setelah kartu profil Admin;
- memulihkan komponen logout bersama (POST `/logout` dengan CSRF);
- memastikan CSS tombol logout dimuat oleh layout Admin;
- membuat backup file yang berubah di `storage/app/polar-backups/admin-logout-restore-<timestamp>`.

Tidak ada perubahan database, controller, route logout, inbox Customer Service, atau halaman stakeholder lain.

## Instalasi
1. Ekstrak ZIP ke root Laravel, misalnya `C:\Users\ASUS\polar` (merge/replace).
2. Buka PowerShell di root project.
3. Jalankan:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\install-polar-admin-cs-logout-restore.ps1
   ```

4. Bersihkan cache view:

   ```powershell
   php artisan view:clear
   ```

5. Refresh dashboard Admin dengan `Ctrl + F5`.

## Pemeriksaan
Pada `resources/views/components/admin-sidebar.blade.php` harus ada satu komponen:

```blade
<x-polar-logout-button />
```

Letaknya setelah `admin-sidebar-profile`, sebelum `</aside>`. Di kartu profil tidak perlu lagi ikon logout kecil.
