$ErrorActionPreference = 'Stop'
$ProjectRoot = $PSScriptRoot

$SidebarFiles = @(
    'resources\views\components\admin-sidebar.blade.php',
    'resources\views\components\student-sidebar.blade.php',
    'resources\views\components\client-sidebar.blade.php',
    'resources\views\components\company-sidebar.blade.php'
)

foreach ($RelativePath in $SidebarFiles) {
    $FullPath = Join-Path $ProjectRoot $RelativePath
    if (-not (Test-Path -LiteralPath $FullPath)) {
        throw "File sidebar tidak ditemukan: $RelativePath"
    }

    $Content = [System.IO.File]::ReadAllText($FullPath)
    if ($Content.Contains('<x-polar-logout-button />')) {
        Write-Host "Sudah terpasang: $RelativePath" -ForegroundColor DarkGray
        continue
    }

    $ClosingAside = $Content.LastIndexOf('</aside>', [System.StringComparison]::OrdinalIgnoreCase)
    if ($ClosingAside -lt 0) {
        throw "Tag </aside> tidak ditemukan pada: $RelativePath"
    }

    $Insertion = "    <x-polar-logout-button />`r`n"
    $Updated = $Content.Insert($ClosingAside, $Insertion)
    [System.IO.File]::WriteAllText($FullPath, $Updated, [System.Text.UTF8Encoding]::new($false))
    Write-Host "Tombol logout ditambahkan: $RelativePath" -ForegroundColor Green
}

$WebRoutesPath = Join-Path $ProjectRoot 'routes\web.php'
if (-not (Test-Path -LiteralPath $WebRoutesPath)) {
    throw 'routes\web.php tidak ditemukan.'
}

$WebRoutes = [System.IO.File]::ReadAllText($WebRoutesPath)
if ($WebRoutes -notmatch "portal-logout\.php") {
    $WebRoutes = $WebRoutes.TrimEnd() + "`r`n`r`nrequire __DIR__.'/portal-logout.php';`r`n"
    [System.IO.File]::WriteAllText($WebRoutesPath, $WebRoutes, [System.Text.UTF8Encoding]::new($false))
    Write-Host 'Route portal-logout.php didaftarkan di routes\web.php.' -ForegroundColor Green
} else {
    Write-Host 'Route portal-logout.php sudah terdaftar.' -ForegroundColor DarkGray
}

Write-Host ''
Write-Host 'Pemasangan tombol logout POLAR selesai.' -ForegroundColor Cyan
Write-Host 'Lanjutkan dengan: php artisan optimize:clear' -ForegroundColor Cyan
Write-Host 'Periksa route: php artisan route:list --name=logout' -ForegroundColor Cyan
