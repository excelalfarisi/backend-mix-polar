$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

$projectRoot = (Get-Location).Path
$routesPath = Join-Path $projectRoot 'routes\web.php'
$loginRoutesPath = Join-Path $projectRoot 'routes\portal-login.php'
$artisanPath = Join-Path $projectRoot 'artisan'

if (-not (Test-Path $artisanPath)) {
    throw 'File artisan tidak ditemukan. Jalankan PowerShell dari root project Laravel, contoh C:\Users\ASUS\polar.'
}
if (-not (Test-Path $routesPath)) {
    throw 'routes\web.php tidak ditemukan.'
}
if (-not (Test-Path $loginRoutesPath)) {
    throw 'routes\portal-login.php tidak ditemukan. Ekstrak file login patch ke root project terlebih dahulu.'
}

$content = [System.IO.File]::ReadAllText($routesPath)
$includePattern = '(?im)^\s*require\s+__DIR__\s*\.\s*[''"]\/portal-login\.php[''"]\s*;'

if ([regex]::IsMatch($content, $includePattern)) {
    Write-Host 'routes/portal-login.php sudah di-include. Tidak ada perubahan file.' -ForegroundColor Yellow
} else {
    $backupPath = $routesPath + '.before-login-route-fix-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.bak'
    [System.IO.File]::Copy($routesPath, $backupPath, $false)

    # Register shared login endpoints LAST. Laravel's route collection replaces
    # older routes that use the same HTTP method + URI, without deleting other routes.
    $content = $content.TrimEnd() + "`r`n`r`n// Shared stakeholder login + separate administrator login.`r`nrequire __DIR__.'/portal-login.php';`r`n"
    $utf8NoBom = [System.Text.UTF8Encoding]::new($false)
    [System.IO.File]::WriteAllText($routesPath, $content, $utf8NoBom)

    $phpLint = & php -l $routesPath 2>&1
    if ($LASTEXITCODE -ne 0) {
        [System.IO.File]::Copy($backupPath, $routesPath, $true)
        throw "PHP lint routes/web.php gagal. File dipulihkan dari backup.`n$phpLint"
    }

    Write-Host 'Berhasil menambahkan include route login bersama di akhir routes/web.php.' -ForegroundColor Green
    Write-Host "Backup: $backupPath" -ForegroundColor Cyan
}

Write-Host ''
Write-Host 'Berikutnya jalankan:' -ForegroundColor Cyan
Write-Host 'php artisan optimize:clear'
Write-Host 'php artisan route:list --path=login'
Write-Host 'php artisan route:list --name=admin.login'
