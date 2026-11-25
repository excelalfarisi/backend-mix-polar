param(
    [string]$ProjectPath = $PSScriptRoot
)

$ErrorActionPreference = 'Stop'
$ProjectPath = (Resolve-Path -LiteralPath $ProjectPath).Path
$PayloadPath = Join-Path $PSScriptRoot 'payload'
$CssRelative = 'public\css\polar-student-chat-thread-fix.css'
$LayoutRelative = 'resources\views\layouts\student.blade.php'
$CssSource = Join-Path $PayloadPath $CssRelative
$CssTarget = Join-Path $ProjectPath $CssRelative
$LayoutTarget = Join-Path $ProjectPath $LayoutRelative
$BackupRoot = Join-Path $ProjectPath ('storage\app\polar-patch-backups\student-chat-thread-fix-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

foreach ($required in @('artisan', $LayoutRelative, 'public\css\polar-message-inbox.css', 'public\css\polar-messages-db.css')) {
    if (-not (Test-Path -LiteralPath (Join-Path $ProjectPath $required))) {
        throw "Project atau patch chat belum lengkap. File wajib tidak ditemukan: $required"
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
Backup-Target $CssTarget $ProjectPath $BackupRoot
Copy-Item -LiteralPath $CssSource -Destination $CssTarget -Force
Write-Host "Installed: $CssRelative" -ForegroundColor Green

$layout = Get-Content -LiteralPath $LayoutTarget -Raw
if ($layout -match 'polar-student-chat-thread-fix\.css') {
    Write-Host 'Skipped: stylesheet sudah terhubung pada layout Mahasiswa.' -ForegroundColor DarkGray
} else {
    $link = '    <link rel="stylesheet" href="{{ asset(''css/polar-student-chat-thread-fix.css'') }}?v=20261125-student-thread-fix-1">'
    if ($layout -match '(?m)^\s*@livewireStyles\s*$') {
        Backup-Target $LayoutTarget $ProjectPath $BackupRoot
        $layout = [regex]::Replace($layout, '(?m)^(\s*)@livewireStyles\s*$', $link + "`r`n" + '$1@livewireStyles', 1)
    } elseif ($layout -match '</head>') {
        Backup-Target $LayoutTarget $ProjectPath $BackupRoot
        $layout = $layout.Replace('</head>', $link + "`r`n</head>")
    } else {
        throw 'Tidak menemukan @livewireStyles atau </head> pada layout Mahasiswa. Layout tidak diubah.'
    }
    [System.IO.File]::WriteAllText($LayoutTarget, $layout, $Utf8NoBom)
    Write-Host "Updated: $LayoutRelative (student-only stylesheet linked)" -ForegroundColor Green
}

Write-Host ''
Write-Host 'Perbaikan tampilan ruang chat Mahasiswa berhasil dipasang.' -ForegroundColor Cyan
Write-Host 'Perubahan hanya berlaku pada thread chat Mahasiswa di layar <= 760px.' -ForegroundColor Yellow
Write-Host "Backup: $BackupRoot" -ForegroundColor Yellow
Write-Host 'Selanjutnya jalankan: php artisan view:clear' -ForegroundColor Cyan
