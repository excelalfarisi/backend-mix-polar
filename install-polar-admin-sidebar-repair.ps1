$ErrorActionPreference = 'Stop'
$ProjectRoot = $PSScriptRoot
$PayloadRoot = Join-Path $PSScriptRoot 'polar-admin-sidebar-repair\files'

if (-not (Test-Path -LiteralPath (Join-Path $ProjectRoot 'artisan') -PathType Leaf)) {
    throw 'Jalankan installer dari root project Laravel, misalnya C:\Users\ASUS\polar.'
}
if (-not (Test-Path -LiteralPath $PayloadRoot -PathType Container)) {
    throw "Folder patch tidak ditemukan: $PayloadRoot. Ekstrak seluruh ZIP ke root project."
}

$Files = @(
    'resources\views\components\admin-sidebar.blade.php',
    'resources\views\components\polar-logout-button.blade.php',
    'public\css\polar-sidebar-logout-style.css'
)
foreach ($RelativePath in $Files) {
    if (-not (Test-Path -LiteralPath (Join-Path $PayloadRoot $RelativePath) -PathType Leaf)) {
        throw "File patch tidak ditemukan: $RelativePath"
    }
}

$Stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$BackupRoot = Join-Path $ProjectRoot "storage\app\polar-backups\admin-sidebar-repair-$Stamp"
New-Item -ItemType Directory -Force -Path $BackupRoot | Out-Null

foreach ($RelativePath in $Files) {
    $Source = Join-Path $PayloadRoot $RelativePath
    $Destination = Join-Path $ProjectRoot $RelativePath
    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $Destination) | Out-Null
    if (Test-Path -LiteralPath $Destination -PathType Leaf) {
        $Backup = Join-Path $BackupRoot $RelativePath
        New-Item -ItemType Directory -Force -Path (Split-Path -Parent $Backup) | Out-Null
        Copy-Item -LiteralPath $Destination -Destination $Backup -Force
    }
    $SourceFull = [System.IO.Path]::GetFullPath($Source)
    $DestinationFull = [System.IO.Path]::GetFullPath($Destination)
    if ($SourceFull -ne $DestinationFull) {
        Copy-Item -LiteralPath $Source -Destination $Destination -Force
    }
    Write-Host "OK     $RelativePath" -ForegroundColor Green
}

# Add the logout stylesheet to the Admin layout once, without touching other layouts.
$LayoutPath = Join-Path $ProjectRoot 'resources\views\layouts\admin.blade.php'
if (Test-Path -LiteralPath $LayoutPath -PathType Leaf) {
    $Layout = [System.IO.File]::ReadAllText($LayoutPath)
    if ($Layout -notmatch 'polar-sidebar-logout-style\.css') {
        if ($Layout -notmatch '(?i)</head>') { throw 'Tag </head> tidak ditemukan pada layout Admin.' }
        $Backup = Join-Path $BackupRoot 'resources\views\layouts\admin.blade.php'
        New-Item -ItemType Directory -Force -Path (Split-Path -Parent $Backup) | Out-Null
        Copy-Item -LiteralPath $LayoutPath -Destination $Backup -Force
        $StyleTag = @'
<link rel="stylesheet" href="{{ asset('css/polar-sidebar-logout-style.css') }}?v=20261125-admin-sidebar-repair-1">
'@
        $Layout = [regex]::Replace($Layout, '(?i)</head>', ($StyleTag + '</head>'), 1)
        [System.IO.File]::WriteAllText($LayoutPath, $Layout, (New-Object System.Text.UTF8Encoding($false)))
        Write-Host 'OK     CSS tombol Keluar ditautkan pada layout Admin.' -ForegroundColor Green
    } else {
        Write-Host 'SKIP   CSS tombol Keluar sudah ditautkan.' -ForegroundColor DarkGray
    }
}

Write-Host ''
Write-Host 'Sidebar Admin berhasil diperbaiki.' -ForegroundColor Green
Write-Host 'Menu Customer Service dan Chat Pelapor tetap ada.' -ForegroundColor Cyan
Write-Host 'Tombol Keluar berada DI DALAM <aside class="admin-sidebar">.' -ForegroundColor Cyan
Write-Host "Backup: $BackupRoot" -ForegroundColor Yellow
Write-Host 'Jalankan: php artisan view:clear' -ForegroundColor Cyan
Write-Host 'Lalu refresh browser: Ctrl + F5' -ForegroundColor Cyan
