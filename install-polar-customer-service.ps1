$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$PayloadRoot = Join-Path $ProjectRoot 'polar-customer-service-patch\files'

if (-not (Test-Path -LiteralPath $PayloadRoot -PathType Container)) {
    throw "Folder patch tidak ditemukan: $PayloadRoot. Ekstrak seluruh ZIP ke root project (jangan hanya ekstrak isi folder files)."
}

$Files = @(
    'app\Services\PolarCustomerService.php',
    'app\Livewire\Admin\CustomerService.php',
    'app\Livewire\Admin\CustomerServiceBadge.php',
    'app\Livewire\Admin\Messages.php',
    'app\Livewire\Student\Messages.php',
    'app\Livewire\Client\Messages.php',
    'app\Livewire\Company\Messages.php',
    'routes\admin.php',
    'resources\views\livewire\admin\messages.blade.php',
    'resources\views\livewire\admin\customer-service.blade.php',
    'resources\views\livewire\admin\customer-service-badge.blade.php',
    'resources\views\livewire\student\messages.blade.php',
    'resources\views\livewire\client\messages.blade.php',
    'resources\views\livewire\company\messages.blade.php',
    'resources\views\components\admin-sidebar.blade.php'
)

$Missing = @()
foreach ($RelativePath in $Files) {
    $Source = Join-Path $PayloadRoot $RelativePath
    if (-not (Test-Path -LiteralPath $Source -PathType Leaf)) { $Missing += $RelativePath }
}
if ($Missing.Count -gt 0) {
    throw "Patch tidak lengkap. File hilang:`n$($Missing -join "`n")"
}

$Stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$BackupRoot = Join-Path $ProjectRoot "storage\app\polar-backups\customer-service-$Stamp"
New-Item -ItemType Directory -Force -Path $BackupRoot | Out-Null

Write-Host 'Memasang Customer Service Chat POLAR...' -ForegroundColor Cyan
Write-Host 'Inbox-first Mahasiswa, Klien, Perusahaan dan Admin tetap dipertahankan.' -ForegroundColor DarkCyan

foreach ($RelativePath in $Files) {
    $Source = Join-Path $PayloadRoot $RelativePath
    $Destination = Join-Path $ProjectRoot $RelativePath
    $DestinationDirectory = Split-Path -Parent $Destination
    New-Item -ItemType Directory -Force -Path $DestinationDirectory | Out-Null

    if (Test-Path -LiteralPath $Destination -PathType Leaf) {
        $BackupPath = Join-Path $BackupRoot $RelativePath
        New-Item -ItemType Directory -Force -Path (Split-Path -Parent $BackupPath) | Out-Null
        Copy-Item -LiteralPath $Destination -Destination $BackupPath -Force
        Write-Host "Backup: $RelativePath" -ForegroundColor DarkGray
    }

    Copy-Item -LiteralPath $Source -Destination $Destination -Force
    Write-Host "OK     $RelativePath" -ForegroundColor Green
}

Write-Host ''
Write-Host 'Customer Service Chat POLAR berhasil dipasang.' -ForegroundColor Green
Write-Host "Backup tersimpan di: $BackupRoot" -ForegroundColor Yellow
Write-Host 'Selanjutnya jalankan: php artisan optimize:clear' -ForegroundColor Cyan
Write-Host 'Periksa route: php artisan route:list --name=admin.customer-service' -ForegroundColor Cyan
Write-Host 'Halaman Admin: /admin/customer-service' -ForegroundColor Cyan
