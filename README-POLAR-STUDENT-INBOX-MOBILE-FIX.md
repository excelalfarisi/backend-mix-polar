# POLAR — Student Inbox Mobile Display Fix

Patch ini memperbaiki **layar daftar chat/inbox Mahasiswa saat pertama dibuka** pada ponsel dan tablet kecil. Ini berbeda dari patch `polar-student-chat-thread-fix`, yang hanya memperbaiki ruang chat setelah satu kontak dibuka.

## Gejala yang diperbaiki

- Input pencarian dapat mengambil ruang fleksibel dan membuat baris filter kategori tertekan.
- Chip `Semua`, `Perusahaan`, `Mitra Magang`, `Klien UMKM`, dan `Dosen` tampak terpotong/bertabrakan.
- Daftar kontak tidak mempunyai batas scroll yang konsisten.
- Teks nama, organisasi, dan preview dapat mendorong lebar baris kontak.

## Solusi

- Mengunci tinggi heading, search, dan strip kategori pada mobile.
- Menjaga semua chip dalam satu baris dengan horizontal scroll, tinggi tombol tetap 32px, dan teks terpusat.
- Daftar percakapan memakai sisa tinggi panel dan scroll vertikal.
- Avatar, nama, organisasi, preview, serta waktu dipastikan tidak saling mendorong.
- CSS hanya aktif di `body.student-body .messages-db-shell.polar-message-stage.is-inbox`; thread chat, portal lain, data, dan logika tidak disentuh.

## Instalasi

1. Ekstrak ZIP ke folder utama project Laravel, misalnya `C:\Users\ASUS\polar`.
2. Jalankan PowerShell:

   ```powershell
   cd C:\Users\ASUS\polar
   powershell -ExecutionPolicy Bypass -File .\install-polar-student-inbox-mobile-fix.ps1
   ```

3. Jalankan:

   ```powershell
   php artisan view:clear
   ```

4. Refresh browser dengan `Ctrl + F5`.

Installer membuat backup layout Mahasiswa dan CSS target. Installer aman dijalankan ulang; file CSS diambil dari `payload`, bukan disalin ke dirinya sendiri.

## Catatan

Patch ini tidak mengubah Controller, Livewire component, Blade view, route, database, maupun flow percakapan. Hanya menambahkan satu stylesheet override khusus inbox Mahasiswa.
