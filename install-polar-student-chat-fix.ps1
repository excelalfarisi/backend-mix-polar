param(
    [string]$ProjectPath = $PSScriptRoot
)

$ErrorActionPreference = 'Stop'
$ProjectPath = (Resolve-Path -LiteralPath $ProjectPath).Path
$PayloadPath = Join-Path $PSScriptRoot 'payload'
$CssRelative = 'public\css\polar-student-chat-inbox-fix.css'
$LayoutRelative = 'resources\views\layouts\student.blade.php'
$CssSource = Join-Path $PayloadPath $CssRelative
$CssTarget = Join-Path $ProjectPath $CssRelative
$LayoutTarget = Join-Path $ProjectPath $LayoutRelative
$BackupRoot = Join-Path $ProjectPath ('storage\app\polar-patch-backups\student-chat-fix-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

foreach ($required in @('artisan', $LayoutRelative, 'public\css\polar-message-inbox.css')) {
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

# CSS is a new, student-only override file. Source and destination are separate
# paths so the installer can safely be run even when the ZIP is extracted in the project root.
New-Item -ItemType Directory -Path (Split-Path -Parent $CssTarget) -Force | Out-Null
Backup-Target $CssTarget $ProjectPath $BackupRoot
Copy-Item -LiteralPath $CssSource -Destination $CssTarget -Force
Write-Host "Installed: $CssRelative" -ForegroundColor Green

# Inject the override after existing stylesheets and before Livewire styles.
$layout = Get-Content -LiteralPath $LayoutTarget -Raw
if ($layout -notmatch 'polar-student-chat-inbox-fix\.css') {
    $link = '    <link rel="stylesheet" href="{{ asset(''css/polar-student-chat-inbox-fix.css'') }}?v=20261125-student-chat-fix-1">'
    if ($layout.Contains('@livewireStyles')) {
        Backup-Target $LayoutTarget $ProjectPath $BackupRoot
        $layout = $layout.Replace('@livewireStyles', $link + "`r`n    @livewireStyles")
    } elseif ($layout -match '</head>') {
        Backup-Target $LayoutTarget $ProjectPath $BackupRoot
        $layout = $layout.Replace('</head>', $link + "`r`n</head>")
    } else {
        throw 'Tidak menemukan @livewireStyles atau </head> pada layout Mahasiswa. Layout tidak diubah.'
    }
    [System.IO.File]::WriteAllText($LayoutTarget, $layout, $Utf8NoBom)
    Write-Host "Updated: $LayoutRelative (student-only stylesheet linked)" -ForegroundColor Green
} else {
    Write-Host 'Skipped: stylesheet sudah terhubung pada layout Mahasiswa.' -ForegroundColor DarkGray
}

Write-Host ''
Write-Host 'Perbaikan tampilan chat Mahasiswa berhasil dipasang.' -ForegroundColor Cyan
Write-Host 'Perubahan hanya berlaku pada inbox chat Mahasiswa untuk layar <= 760px.' -ForegroundColor Yellow
Write-Host "Backup: $BackupRoot" -ForegroundColor Yellow
Write-Host 'Selanjutnya jalankan: php artisan view:clear' -ForegroundColor Cyan
