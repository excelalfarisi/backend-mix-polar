$ErrorActionPreference = 'Stop'
$ProjectRoot = $PSScriptRoot
$SidebarPath = Join-Path $ProjectRoot 'resources\views\components\admin-sidebar.blade.php'

if (-not (Test-Path -LiteralPath $SidebarPath)) {
    throw "File sidebar Admin tidak ditemukan: $SidebarPath"
}

$Content = [System.IO.File]::ReadAllText($SidebarPath)
$Pattern = '(?m)^\s*<span class="admin-profile-status"><x-polar-icon name="log-out" size="18" /></span>\r?\n'
$Matches = [regex]::Matches($Content, $Pattern)

if ($Matches.Count -eq 0) {
    Write-Host 'Ikon logout kecil di profil Admin sudah tidak ada. Tidak ada perubahan.' -ForegroundColor DarkGray
    exit 0
}

if ($Matches.Count -ne 1) {
    throw "Ditemukan $($Matches.Count) ikon dengan markup yang sama. File tidak diubah agar aman."
}

$BackupPath = "$SidebarPath.bak-before-remove-admin-logout-icon-$(Get-Date -Format 'yyyyMMdd-HHmmss')"
Copy-Item -LiteralPath $SidebarPath -Destination $BackupPath
$Updated = [regex]::Replace($Content, $Pattern, '', 1)
[System.IO.File]::WriteAllText($SidebarPath, $Updated, [System.Text.UTF8Encoding]::new($false))

Write-Host 'Ikon logout kecil pada profil Admin berhasil dihapus.' -ForegroundColor Green
Write-Host 'Tombol Keluar utama di bagian paling bawah sidebar tetap dipertahankan.' -ForegroundColor Green
Write-Host "Backup: $BackupPath" -ForegroundColor Cyan
Write-Host 'Lanjutkan dengan: php artisan view:clear' -ForegroundColor Cyan
