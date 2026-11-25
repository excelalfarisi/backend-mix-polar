$ErrorActionPreference = 'Stop'
$ProjectRoot = $PSScriptRoot
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

if (-not (Test-Path -LiteralPath (Join-Path $ProjectRoot 'artisan'))) {
    throw 'Jalankan installer dari root project Laravel, misalnya C:\Users\ASUS\polar.'
}

$CssPath = Join-Path $ProjectRoot 'public\css\polar-sidebar-logout-style.css'
if (-not (Test-Path -LiteralPath $CssPath)) {
    throw 'File public\css\polar-sidebar-logout-style.css tidak ditemukan. Ekstrak ZIP ke root project terlebih dahulu.'
}

$Layouts = @(
    'resources\views\layouts\admin.blade.php',
    'resources\views\layouts\student.blade.php',
    'resources\views\layouts\client.blade.php',
    'resources\views\layouts\company.blade.php'
)

$Stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
foreach ($RelativePath in $Layouts) {
    $Path = Join-Path $ProjectRoot $RelativePath
    if (-not (Test-Path -LiteralPath $Path)) {
        throw "Layout tidak ditemukan: $RelativePath"
    }

    $Content = [System.IO.File]::ReadAllText($Path)
    if ($Content -match 'polar-sidebar-logout-style\.css') {
        Write-Host "Style logout sudah terpasang: $RelativePath" -ForegroundColor DarkGray
        continue
    }

    if ($Content -notmatch '</head>') {
        throw "Tag </head> tidak ditemukan pada $RelativePath"
    }

    $Backup = "$Path.bak-logout-style-$Stamp"
    Copy-Item -LiteralPath $Path -Destination $Backup

    $StyleTag = '<link rel="stylesheet" href="{{ asset(''css/polar-sidebar-logout-style.css'') }}?v=20261125-logout-style-1">'
    $Updated = [regex]::Replace($Content, '</head>', "$StyleTag`r`n</head>", 1)
    [System.IO.File]::WriteAllText($Path, $Updated, $Utf8NoBom)

    Write-Host "Style logout dipasang: $RelativePath (backup: $(Split-Path -Leaf $Backup))" -ForegroundColor Green
}

Write-Host ''
Write-Host 'Tampilan tombol Keluar sudah diperbarui untuk Admin, Mahasiswa, Klien, dan Perusahaan.' -ForegroundColor Cyan
Write-Host 'Selanjutnya jalankan: php artisan view:clear' -ForegroundColor Cyan
Write-Host 'Lalu refresh browser dengan Ctrl + F5.' -ForegroundColor Cyan
