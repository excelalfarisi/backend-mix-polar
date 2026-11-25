$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$project = (Get-Location).Path
$cssSource = Join-Path $root 'public\css\polar-responsive.css'
$cssTarget = Join-Path $project 'public\css\polar-responsive.css'

if (-not (Test-Path (Join-Path $project 'artisan'))) {
    throw 'Folder saat ini bukan root project Laravel. Jalankan script dari C:\Users\ASUS\polar.'
}
if (-not (Test-Path $cssSource)) { throw "File CSS patch tidak ditemukan: $cssSource" }

New-Item -ItemType Directory -Force -Path (Split-Path -Parent $cssTarget) | Out-Null

# ZIP is normally extracted directly into the Laravel root. In that case the
# patch CSS is already at its final destination; do not Copy-Item a file onto itself.
$sourceFullPath = [System.IO.Path]::GetFullPath($cssSource)
$targetFullPath = [System.IO.Path]::GetFullPath($cssTarget)
if ([string]::Equals($sourceFullPath, $targetFullPath, [System.StringComparison]::OrdinalIgnoreCase)) {
    Write-Host "CSS sudah berada di lokasi tujuan: $cssTarget" -ForegroundColor Green
} else {
    if (Test-Path $cssTarget) {
        $cssBackup = "$cssTarget.bak-responsive-$((Get-Date).ToString('yyyyMMdd-HHmmss'))"
        Copy-Item -LiteralPath $cssTarget -Destination $cssBackup -Force
        Write-Host "Backup CSS lama: $cssBackup" -ForegroundColor Yellow
    }
    Copy-Item -LiteralPath $cssSource -Destination $cssTarget -Force
    Write-Host "CSS dipasang: $cssTarget" -ForegroundColor Green
}

$layouts = @(
    'resources\views\layouts\admin.blade.php',
    'resources\views\layouts\student.blade.php',
    'resources\views\layouts\client.blade.php',
    'resources\views\layouts\company.blade.php'
)
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
foreach ($relative in $layouts) {
    $path = Join-Path $project $relative
    if (-not (Test-Path $path)) {
        Write-Warning "Layout tidak ditemukan, dilewati: $relative"
        continue
    }

    $content = Get-Content -LiteralPath $path -Raw
    if ($content -match 'polar-responsive\.css') {
        Write-Host "Sudah terpasang: $relative" -ForegroundColor Yellow
        continue
    }

    $backup = "$path.bak-responsive-$stamp"
    Copy-Item -LiteralPath $path -Destination $backup
    $link = '<link rel="stylesheet" href="{{ asset(''css/polar-responsive.css'') }}?v=20261125-responsive-1">'

    if ($content -match '@livewireStyles') {
        $content = [regex]::Replace($content, '@livewireStyles', "$link`r`n    @livewireStyles", 1)
    } elseif ($content -match '</head>') {
        $content = [regex]::Replace($content, '</head>', "$link`r`n</head>", 1)
    } else {
        throw "Tidak menemukan titik aman untuk memasang CSS di $relative. Backup: $backup"
    }

    $utf8NoBom = New-Object System.Text.UTF8Encoding($false)
    [System.IO.File]::WriteAllText($path, $content, $utf8NoBom)
    Write-Host "Terpasang: $relative (backup: $(Split-Path -Leaf $backup))" -ForegroundColor Green
}

Write-Host "`nPOLAR Responsive Layer berhasil dipasang." -ForegroundColor Cyan
Write-Host 'Berikutnya jalankan: php artisan view:clear'
Write-Host 'Lalu refresh browser dengan Ctrl + F5.'
