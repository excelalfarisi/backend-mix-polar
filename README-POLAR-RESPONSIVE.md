# POLAR Responsive Layer

Patch tambahan CSS untuk membuat portal Admin, Mahasiswa, Klien, dan Perusahaan nyaman dipakai di ponsel, tablet, dan laptop.

## Prinsip perubahan

- Tidak mengganti route, controller, model, migration, query, komponen Livewire, atau isi halaman.
- Tidak mengganti seluruh layout Blade.
- Hanya menambahkan satu file CSS responsif dan satu tag `<link>` di empat layout utama.
- Script installer membuat backup sebelum menyentuh tiap layout.
- Di layar kecil, sidebar desktop menjadi brand header + navigasi horizontal yang bisa digeser. Label menu tetap tampak; tidak lagi menyisakan rel ikon 58–76 px yang mempersempit konten.
- Area konten menjadi lebar penuh, grid disusun ulang, form dan modal dibatasi sesuai lebar viewport, tabel dapat digeser horizontal, serta header/footer menyesuaikan layar.

## Cara pasang

1. Extract ZIP patch.
2. Buka PowerShell pada root project:

   ```powershell
   cd C:\Users\ASUS\polar
   ```

3. Jalankan installer dari folder hasil extract, misalnya:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\install-polar-responsive.ps1
   ```

   Jika folder ZIP diekstrak di dalam project, sesuaikan path script. Script wajib dijalankan dari root Laravel (folder yang berisi `artisan`).

4. Bersihkan cache Blade:

   ```powershell
   php artisan view:clear
   ```

5. Refresh dengan `Ctrl + F5`.

## File yang ditambahkan

- `public/css/polar-responsive.css`

## Layout yang menerima satu link CSS

- `resources/views/layouts/admin.blade.php`
- `resources/views/layouts/student.blade.php`
- `resources/views/layouts/client.blade.php`
- `resources/views/layouts/company.blade.php`

Installer membuat file backup `.bak-responsive-<timestamp>` sebelum mengubah masing-masing layout. Jika ingin membatalkan, restore backup tersebut dan hapus `public/css/polar-responsive.css`.

## Catatan pengujian

Patch ini ditujukan untuk empat portal utama di atas. Halaman autentikasi mandiri (login/daftar/pemulihan) yang tidak memakai layout tersebut tetap menggunakan stylesheet autentikasinya masing-masing. Pengujian akhir visual perlu dilakukan pada data dan halaman yang berjalan di browser project lokal.
