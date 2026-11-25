$ErrorActionPreference = 'Stop'
$ProjectRoot = $PSScriptRoot
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

if (-not (Test-Path -LiteralPath (Join-Path $ProjectRoot 'artisan') -PathType Leaf)) {
    throw 'Jalankan installer dari root project Laravel, misalnya C:\Users\ASUS\polar.'
}

$RelativeFiles = @(
    'resources\views\components\polar-logout-button.blade.php',
    'public\css\polar-sidebar-logout-style.css'
)
foreach ($relative in $RelativeFiles) {
    if (-not (Test-Path -LiteralPath (Join-Path $PSScriptRoot $relative) -PathType Leaf)) {
        throw "File patch tidak ditemukan: $relative. Ekstrak seluruh ZIP ke root project."
    }
}

$Stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$BackupRoot = Join-Path $ProjectRoot "storage\app\polar-backups\admin-logout-restore-$Stamp"
New-Item -ItemType Directory -Force -Path $BackupRoot | Out-Null

# Restore the shared logout component and its visual stylesheet.
foreach ($relative in $RelativeFiles) {
    $source = Join-Path $PSScriptRoot $relative
    $destination = Join-Path $ProjectRoot $relative
    $directory = Split-Path -Parent $destination
    New-Item -ItemType Directory -Force -Path $directory | Out-Null

    $sameFile = $false
    if (Test-Path -LiteralPath $destination -PathType Leaf) {
        try {
            $sourceHash = (Get-FileHash -LiteralPath $source -Algorithm SHA256).Hash
            $destinationHash = (Get-FileHash -LiteralPath $destination -Algorithm SHA256).Hash
            $sameFile = ($sourceHash -eq $destinationHash)
        } catch { $sameFile = $false }
    }

    if (-not $sameFile) {
        if (Test-Path -LiteralPath $destination -PathType Leaf) {
            $backup = Join-Path $BackupRoot $relative
            New-Item -ItemType Directory -Force -Path (Split-Path -Parent $backup) | Out-Null
            Copy-Item -LiteralPath $destination -Destination $backup -Force
        }
        # Avoid Copy-Item source-to-itself when ZIP was extracted into the project root.
        $sourceFull = [System.IO.Path]::GetFullPath($source)
        $destFull = [System.IO.Path]::GetFullPath($destination)
        if ($sourceFull -ne $destFull) {
            Copy-Item -LiteralPath $source -Destination $destination -Force
        }
        Write-Host "OK     $relative" -ForegroundColor Green
    } else {
        Write-Host "SKIP   $relative (sudah sama)" -ForegroundColor DarkGray
    }
}

# Restore only the Admin sidebar. Keep the CS navigation links and badges intact.
$SidebarRelative = 'resources\views\components\admin-sidebar.blade.php'
$SidebarPath = Join-Path $ProjectRoot $SidebarRelative
if (-not (Test-Path -LiteralPath $SidebarPath -PathType Leaf)) {
    throw "Sidebar Admin tidak ditemukan: $SidebarRelative"
}
$sidebar = [System.IO.File]::ReadAllText($SidebarPath)
$original = $sidebar

# Remove the decorative icon that used to look like a mini logout button beside the profile.
$sidebar = [regex]::Replace(
    $sidebar,
    '\s*<span class="admin-profile-status">\s*<x-polar-icon\s+name="log-out"\s+size="18"\s*/>\s*</span>',
    ''
)

# Add the real shared POST/CSRF logout action directly after the Admin identity card.
$componentPattern = '<x-polar-logout-button\s*/>'
if (-not [regex]::IsMatch($sidebar, $componentPattern)) {
    $logoutFormPattern = 'form[^>]+action\s*=\s*["''][^"'']*logout'
    $hasLogoutForm = [regex]::IsMatch($sidebar, $logoutFormPattern, [System.Text.RegularExpressions.RegexOptions]::IgnoreCase) -or
                     $sidebar.Contains('class="polar-sidebar-logout"')
    if (-not $hasLogoutForm) {
        $profileClose = [regex]::Match($sidebar, '</div>\s*</aside>\s*$', [System.Text.RegularExpressions.RegexOptions]::IgnoreCase)
        if ($profileClose.Success) {
            # The last </div> before </aside> closes admin-sidebar-profile.
            $insertAt = $profileClose.Index + $profileClose.Length - '</aside>'.Length
            $sidebar = $sidebar.Insert($insertAt, "    <x-polar-logout-button />`r`n")
        } else {
            $asideClose = $sidebar.LastIndexOf('</aside>', [System.StringComparison]::OrdinalIgnoreCase)
            if ($asideClose -lt 0) { throw 'Tag penutup </aside> tidak ditemukan pada sidebar Admin.' }
            $sidebar = $sidebar.Insert($asideClose, "    <x-polar-logout-button />`r`n")
        }
        Write-Host 'OK     Tombol Keluar Admin ditambahkan kembali.' -ForegroundColor Green
    } else {
        Write-Host 'SKIP   Form logout Admin sudah tersedia; tidak membuat duplikat.' -ForegroundColor DarkGray
    }
} else {
    Write-Host 'SKIP   Komponen logout Admin sudah tersedia.' -ForegroundColor DarkGray
}

if ($sidebar -ne $original) {
    $backup = Join-Path $BackupRoot $SidebarRelative
    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $backup) | Out-Null
    Copy-Item -LiteralPath $SidebarPath -Destination $backup -Force
    [System.IO.File]::WriteAllText($SidebarPath, $sidebar, $Utf8NoBom)
    Write-Host "Backup sidebar: $backup" -ForegroundColor DarkGray
}

# Ensure the Admin layout loads the logout stylesheet, appending it only once.
$LayoutRelative = 'resources\views\layouts\admin.blade.php'
$LayoutPath = Join-Path $ProjectRoot $LayoutRelative
if (Test-Path -LiteralPath $LayoutPath -PathType Leaf) {
    $layout = [System.IO.File]::ReadAllText($LayoutPath)
    if ($layout -notmatch 'polar-sidebar-logout-style\.css') {
        if ($layout -notmatch '</head>') { throw "Tag </head> tidak ditemukan pada $LayoutRelative" }
        $backup = Join-Path $BackupRoot $LayoutRelative
        New-Item -ItemType Directory -Force -Path (Split-Path -Parent $backup) | Out-Null
        Copy-Item -LiteralPath $LayoutPath -Destination $backup -Force
        $styleTag = '<link rel="stylesheet" href="{{ asset(''css/polar-sidebar-logout-style.css'') }}?v=20261125-logout-style-2">'
        $layout = [regex]::Replace($layout, '</head>', "$styleTag`r`n</head>", 1)
        [System.IO.File]::WriteAllText($LayoutPath, $layout, $Utf8NoBom)
        Write-Host 'OK     CSS logout dimuat pada layout Admin.' -ForegroundColor Green
    } else {
        Write-Host 'SKIP   CSS logout sudah dimuat pada layout Admin.' -ForegroundColor DarkGray
    }
} else {
    Write-Warning "Layout $LayoutRelative tidak ditemukan. Pastikan CSS polar-sidebar-logout-style.css sudah di-link pada layout Admin."
}

Write-Host ''
Write-Host 'Tombol Keluar Admin berhasil dipulihkan.' -ForegroundColor Green
Write-Host 'Menu Customer Service dan Chat Pelapor tidak diubah.' -ForegroundColor Cyan
Write-Host "Backup: $BackupRoot" -ForegroundColor Yellow
Write-Host 'Jalankan: php artisan view:clear' -ForegroundColor Cyan
Write-Host 'Refresh browser: Ctrl + F5' -ForegroundColor Cyan
