# POLAR — Logout Button Visual Fix

Patch ini merapikan tombol **Keluar** bersama pada sidebar Admin, Mahasiswa, Klien, dan Perusahaan.

## Yang diubah

- Tombol diberi warna merah lembut, border dan radius konsisten.
- Lebar tombol mengikuti sidebar/panel menu dan tinggi minimum 44px.
- Ikon dan label sejajar serta terpusat.
- Hover, active, dan focus-visible memiliki state yang jelas.
- Gaya desktop dan compact menu mobile disamakan.

## Yang tidak diubah

- Tidak mengubah controller, route, middleware, model, query, Livewire, atau database.
- Tidak mengganti komponen `polar-logout-button.blade.php` maupun endpoint `POST /logout`.
- Tidak mengubah menu navigasi, data akun, dan mekanisme sesi.

## Instalasi

1. Backup project terlebih dahulu.
2. Ekstrak isi ZIP ke root project Laravel (`C:\Users\ASUS\polar`).
3. Jalankan PowerShell dari root project:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\install-polar-logout-style.ps1
   ```

4. Bersihkan cache view:

   ```powershell
   php artisan view:clear
   ```

5. Refresh browser dengan `Ctrl + F5`.

Installer hanya menambahkan satu stylesheet ke empat layout. File layout yang disentuh dibuatkan backup otomatis. Aman dijalankan ulang.
