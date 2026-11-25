param(
    [string]$ProjectPath = $PSScriptRoot
)

$ErrorActionPreference = 'Stop'
$ProjectPath = (Resolve-Path -LiteralPath $ProjectPath).Path
$PayloadPath = Join-Path $PSScriptRoot 'payload'
$CssRelative = 'public\css\polar-student-inbox-mobile-fix.css'
$LayoutRelative = 'resources\views\layouts\student.blade.php'
$CssSource = Join-Path $PayloadPath $CssRelative
$CssTarget = Join-Path $ProjectPath $CssRelative
$LayoutTarget = Join-Path $ProjectPath $LayoutRelative
$BackupRoot = Join-Path $ProjectPath ('storage\app\polar-patch-backups\student-inbox-mobile-fix-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

foreach ($required in @('artisan', $LayoutRelative, 'public\css\polar-messages-db.css')) {
    if (-not (Test-Path -LiteralPath (Join-Path $ProjectPath $required))) {
        throw "Project Laravel tidak lengkap. File wajib tidak ditemukan: $required"
    }
}
if (-not (Test-Path -LiteralPath $CssSource)) {
    throw "File CSS patch tidak ditemukan: $CssSource. Ekstrak ZIP lengkap terlebih dahulu."
}

function Backup-Target([string]$TargetPath, [string]$ProjectRoot, [string]$BackupDirectory) {
    if (Test-Path -LiteralPath $TargetPath) {
        $relative = $TargetPath.Substring($ProjectRoot.Length).TrimStart('\')
        $backupPath = Join-Path $BackupDirectory $relative
        $backupDir = Split-Path -Parent $backupPath
        New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
        Copy-Item -LiteralPath $TargetPath -Destination $backupPath -Force
    }
}

New-Item -ItemType Directory -Path $BackupRoot -Force | Out-Null
New-Item -ItemType Directory -Path (Split-Path -Parent $CssTarget) -Force | Out-Null

# Source sits in payload, target sits in public/css: never copy a file onto itself.
Backup-Target $CssTarget $ProjectPath $BackupRoot
Copy-Item -LiteralPath $CssSource -Destination $CssTarget -Force
Write-Host "Installed: $CssRelative" -ForegroundColor Green

$layout = Get-Content -LiteralPath $LayoutTarget -Raw
if ($layout -notmatch 'polar-student-inbox-mobile-fix\.css') {
    $link = '    <link rel="stylesheet" href="{{ asset(''css/polar-student-inbox-mobile-fix.css'') }}?v=20261125-student-inbox-mobile-fix-2">'

    # Place it after prior student chat overrides when present; otherwise before Livewire styles.
    if ($layout -match 'polar-student-chat-inbox-fix\.css') {
        $layout = [regex]::Replace(
            $layout,
            '(?m)(^.*polar-student-chat-inbox-fix\.css.*$)',
            '$1' + "`r`n" + $link,
            1
        )
    } elseif ($layout -match 'polar-message-inbox\.css') {
        $layout = [regex]::Replace(
            $layout,
            '(?m)(^.*polar-message-inbox\.css.*$)',
            '$1' + "`r`n" + $link,
            1
        )
    } elseif ($layout.Contains('@livewireStyles')) {
        $layout = $layout.Replace('@livewireStyles', $link + "`r`n    @livewireStyles")
    } elseif ($layout -match '</head>') {
        $layout = $layout.Replace('</head>', $link + "`r`n</head>")
    } else {
        throw 'Titik pemasangan stylesheet tidak ditemukan. Layout tidak diubah.'
    }

    Backup-Target $LayoutTarget $ProjectPath $BackupRoot
    [System.IO.File]::WriteAllText($LayoutTarget, $layout, $Utf8NoBom)
    Write-Host "Updated: $LayoutRelative (stylesheet khusus inbox Mahasiswa)" -ForegroundColor Green
} else {
    Write-Host 'Skipped: stylesheet sudah terpasang pada layout Mahasiswa.' -ForegroundColor DarkGray
}

Write-Host ''
Write-Host 'Perbaikan daftar chat Mahasiswa berhasil dipasang.' -ForegroundColor Cyan
Write-Host 'Baris pencarian, filter kategori, dan daftar kontak memiliki ukuran/scroll terpisah.' -ForegroundColor Yellow
Write-Host 'Tidak ada Controller, Livewire, route, query, atau database yang diubah.' -ForegroundColor Yellow
Write-Host "Backup: $BackupRoot" -ForegroundColor Yellow
Write-Host 'Selanjutnya jalankan: php artisan view:clear' -ForegroundColor Cyan
