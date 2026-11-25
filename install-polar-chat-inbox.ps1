param(
    [string]$ProjectPath = $PSScriptRoot
)

$ErrorActionPreference = 'Stop'
$ProjectPath = (Resolve-Path -LiteralPath $ProjectPath).Path
$PayloadPath = Join-Path $PSScriptRoot 'payload'
$BackupRoot = Join-Path $ProjectPath ('storage\app\polar-patch-backups\chat-inbox-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

if (-not (Test-Path -LiteralPath $PayloadPath)) {
    throw "Folder payload tidak ditemukan: $PayloadPath. Ekstrak ZIP lengkap, jangan hanya file installernya."
}

$files = @(
    'app\Livewire\Student\Messages.php',
    'app\Livewire\Client\Messages.php',
    'app\Livewire\Company\Messages.php',
    'app\Livewire\Admin\Messages.php',
    'resources\views\livewire\student\messages.blade.php',
    'resources\views\livewire\client\messages.blade.php',
    'resources\views\livewire\company\messages.blade.php',
    'resources\views\livewire\admin\messages.blade.php',
    'public\css\polar-message-inbox.css'
)

function Backup-Target([string]$TargetPath, [string]$ProjectRoot, [string]$BackupDirectory) {
    if (Test-Path -LiteralPath $TargetPath) {
        $relative = $TargetPath.Substring($ProjectRoot.Length).TrimStart('\')
        $backupPath = Join-Path $BackupDirectory $relative
        $backupDir = Split-Path -Parent $backupPath
        New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
        Copy-Item -LiteralPath $TargetPath -Destination $backupPath -Force
    }
}

# Make sure this is a Laravel project before touching any files.
foreach ($required in @('artisan', 'routes\admin.php', 'resources\views\layouts\admin.blade.php')) {
    if (-not (Test-Path -LiteralPath (Join-Path $ProjectPath $required))) {
        throw "Project Laravel tidak lengkap. File wajib tidak ditemukan: $required"
    }
}

New-Item -ItemType Directory -Path $BackupRoot -Force | Out-Null

foreach ($relative in $files) {
    $source = Join-Path $PayloadPath $relative
    if (-not (Test-Path -LiteralPath $source)) {
        throw "File patch tidak ditemukan: $source"
    }

    $target = Join-Path $ProjectPath $relative
    $targetDirectory = Split-Path -Parent $target
    New-Item -ItemType Directory -Path $targetDirectory -Force | Out-Null
    Backup-Target $target $ProjectPath $BackupRoot
    Copy-Item -LiteralPath $source -Destination $target -Force
    Write-Host "Updated: $relative" -ForegroundColor Green
}

# Add the dedicated Admin inbox route before the generic /{section} route.
$adminRoutesPath = Join-Path $ProjectPath 'routes\admin.php'
$adminRoutes = Get-Content -LiteralPath $adminRoutesPath -Raw
$adminRoutesOriginal = $adminRoutes

if ($adminRoutes -notmatch 'use App\\Livewire\\Admin\\Messages;') {
    if ($adminRoutes -match '(?m)^use App\\Livewire\\Admin\\Module;\s*$') {
        $adminRoutes = [regex]::Replace(
            $adminRoutes,
            '(?m)^(use App\\Livewire\\Admin\\Module;\s*)$',
            '$1' + "`r`n" + 'use App\Livewire\Admin\Messages;',
            1
        )
    } else {
        throw 'Import App\Livewire\Admin\Module tidak ditemukan pada routes/admin.php; route Admin tidak diubah.'
    }
}

if ($adminRoutes -notmatch "Route::get\('/chat-pelapor',\s*Messages::class\)") {
    $dashboardRoute = "Route::get('/', Dashboard::class)->name('dashboard');"
    if (-not $adminRoutes.Contains($dashboardRoute)) {
        throw 'Route dashboard Admin tidak ditemukan; route Chat Pelapor tidak disisipkan.'
    }
    $adminRoutes = $adminRoutes.Replace(
        $dashboardRoute,
        $dashboardRoute + "`r`n    Route::get('/chat-pelapor', Messages::class)->name('chat');"
    )
}

if ($adminRoutes -ne $adminRoutesOriginal) {
    Backup-Target $adminRoutesPath $ProjectPath $BackupRoot
    [System.IO.File]::WriteAllText($adminRoutesPath, $adminRoutes, $Utf8NoBom)
    Write-Host 'Updated: routes\admin.php (dedicated Admin chat route)' -ForegroundColor Green
} else {
    Write-Host 'Skipped: routes\admin.php (route already installed)' -ForegroundColor DarkGray
}

# Inject the shared stylesheet into the four existing layouts without replacing their markup.
$layouts = @(
    'resources\views\layouts\student.blade.php',
    'resources\views\layouts\client.blade.php',
    'resources\views\layouts\company.blade.php',
    'resources\views\layouts\admin.blade.php'
)

foreach ($relative in $layouts) {
    $target = Join-Path $ProjectPath $relative
    if (-not (Test-Path -LiteralPath $target)) {
        Write-Warning "Layout tidak ditemukan, dilewati: $relative"
        continue
    }

    $content = Get-Content -LiteralPath $target -Raw
    if ($content -match 'polar-message-inbox\.css') {
        Write-Host "Skipped: $relative (stylesheet sudah terpasang)" -ForegroundColor DarkGray
        continue
    }

    Backup-Target $target $ProjectPath $BackupRoot
    $link = '    <link rel="stylesheet" href="{{ asset(''css/polar-message-inbox.css'') }}?v=20261125-inbox-flow-1">'
    if ($content -match '(?m)^\s*@livewireStyles\s*$') {
        $content = [regex]::Replace($content, '(?m)^(\s*)@livewireStyles\s*$', $link + "`r`n" + '$1@livewireStyles', 1)
    } elseif ($content -match '</head>') {
        $content = $content.Replace('</head>', $link + "`r`n</head>")
    } else {
        throw "Tidak menemukan titik injeksi stylesheet pada $relative"
    }

    [System.IO.File]::WriteAllText($target, $content, $Utf8NoBom)
    Write-Host "Updated: $relative (stylesheet ditambahkan tanpa mengganti layout)" -ForegroundColor Green
}

Write-Host ''
Write-Host 'POLAR Chat Inbox patch berhasil dipasang.' -ForegroundColor Cyan
Write-Host "Backup file lama: $BackupRoot" -ForegroundColor Yellow
Write-Host 'Selanjutnya jalankan: php artisan route:clear; php artisan view:clear; php artisan route:list --path=admin/chat-pelapor'
