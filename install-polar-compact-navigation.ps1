$ErrorActionPreference = 'Stop'
$ProjectRoot = (Get-Location).Path

if (-not (Test-Path -LiteralPath (Join-Path $ProjectRoot 'artisan'))) {
    throw 'Jalankan installer dari root project Laravel, misalnya C:\Users\ASUS\polar.'
}

$RequiredFiles = @(
    'public\css\polar-compact-navigation.css',
    'public\js\polar-compact-navigation.js',
    'app\Http\Controllers\PortalLogoutController.php',
    'routes\portal-logout.php',
    'resources\views\components\polar-logout-button.blade.php'
)
foreach ($RelativePath in $RequiredFiles) {
    if (-not (Test-Path -LiteralPath (Join-Path $ProjectRoot $RelativePath))) {
        throw "File patch tidak ditemukan: $RelativePath. Ekstrak ZIP ke root project terlebih dahulu."
    }
}

$Stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

# Put the shared logout control in each stakeholder sidebar, only if absent.
$SidebarFiles = @(
    'resources\views\components\admin-sidebar.blade.php',
    'resources\views\components\student-sidebar.blade.php',
    'resources\views\components\client-sidebar.blade.php',
    'resources\views\components\company-sidebar.blade.php'
)
foreach ($RelativePath in $SidebarFiles) {
    $Path = Join-Path $ProjectRoot $RelativePath
    if (-not (Test-Path -LiteralPath $Path)) { throw "Sidebar tidak ditemukan: $RelativePath" }
    $Content = [System.IO.File]::ReadAllText($Path)
    if ($Content -notmatch '<x-polar-logout-button\s*/>') {
        $CloseAside = $Content.LastIndexOf('</aside>', [System.StringComparison]::OrdinalIgnoreCase)
        if ($CloseAside -lt 0) { throw "Penutup aside tidak ditemukan: $RelativePath" }
        $Backup = "$Path.bak-compact-nav-$Stamp"
        Copy-Item -LiteralPath $Path -Destination $Backup
        $Content = $Content.Insert($CloseAside, "`r`n    <x-polar-logout-button />`r`n")
        [System.IO.File]::WriteAllText($Path, $Content, $Utf8NoBom)
        Write-Host "Logout ditambahkan: $RelativePath (backup: $(Split-Path -Leaf $Backup))" -ForegroundColor Green
    } else {
        Write-Host "Logout sudah ada: $RelativePath" -ForegroundColor DarkGray
    }
}

# Register the single POST logout route if it has not been registered before.
$WebRoutesPath = Join-Path $ProjectRoot 'routes\web.php'
if (-not (Test-Path -LiteralPath $WebRoutesPath)) { throw 'routes\web.php tidak ditemukan.' }
$WebRoutes = [System.IO.File]::ReadAllText($WebRoutesPath)
if ($WebRoutes -notmatch "portal-logout\.php") {
    $Backup = "$WebRoutesPath.bak-compact-nav-$Stamp"
    Copy-Item -LiteralPath $WebRoutesPath -Destination $Backup
    $WebRoutes = $WebRoutes.TrimEnd() + "`r`n`r`nrequire __DIR__.'/portal-logout.php';`r`n"
    [System.IO.File]::WriteAllText($WebRoutesPath, $WebRoutes, $Utf8NoBom)
    Write-Host "Route logout didaftarkan (backup: $(Split-Path -Leaf $Backup))." -ForegroundColor Green
} else {
    Write-Host 'Route logout sudah terdaftar.' -ForegroundColor DarkGray
}

# Add the compact navigation stylesheet and script to the four layouts.
$Layouts = @(
    'resources\views\layouts\admin.blade.php',
    'resources\views\layouts\student.blade.php',
    'resources\views\layouts\client.blade.php',
    'resources\views\layouts\company.blade.php'
)
foreach ($RelativePath in $Layouts) {
    $Path = Join-Path $ProjectRoot $RelativePath
    if (-not (Test-Path -LiteralPath $Path)) { throw "Layout tidak ditemukan: $RelativePath" }
    $Content = [System.IO.File]::ReadAllText($Path)
    $Changed = $false
    if ($Content -notmatch 'polar-compact-navigation\.css') {
        $StyleTag = '<link rel="stylesheet" href="{{ asset(''css/polar-compact-navigation.css'') }}?v=20261125-compact-nav-1">'
        if ($Content -match '@livewireStyles') {
            $Content = [regex]::Replace($Content, '@livewireStyles', "$StyleTag`r`n    @livewireStyles", 1)
        } elseif ($Content -match '</head>') {
            $Content = [regex]::Replace($Content, '</head>', "$StyleTag`r`n</head>", 1)
        } else { throw "Head layout tidak ditemukan: $RelativePath" }
        $Changed = $true
    }
    if ($Content -notmatch 'polar-compact-navigation\.js') {
        $ScriptTag = '<script src="{{ asset(''js/polar-compact-navigation.js'') }}" defer></script>'
        if ($Content -match '</body>') {
            $Content = [regex]::Replace($Content, '</body>', "$ScriptTag`r`n</body>", 1)
        } else { throw "Penutup body layout tidak ditemukan: $RelativePath" }
        $Changed = $true
    }
    if ($Changed) {
        $Backup = "$Path.bak-compact-nav-$Stamp"
        Copy-Item -LiteralPath $Path -Destination $Backup
        [System.IO.File]::WriteAllText($Path, $Content, $Utf8NoBom)
        Write-Host "Navigasi compact dipasang: $RelativePath (backup: $(Split-Path -Leaf $Backup))" -ForegroundColor Green
    } else {
        Write-Host "Navigasi compact sudah terpasang: $RelativePath" -ForegroundColor DarkGray
    }
}

Write-Host ''
Write-Host 'POLAR Compact Navigation berhasil dipasang untuk Admin, Mahasiswa, Klien, dan Perusahaan.' -ForegroundColor Cyan
Write-Host 'Selanjutnya jalankan: php artisan view:clear' -ForegroundColor Cyan
Write-Host 'Lalu refresh browser dengan Ctrl + F5.' -ForegroundColor Cyan
