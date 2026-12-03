$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$relativeFiles = @(
    'app/Livewire/Admin/ReporterChat.php',
    'app/Livewire/Admin/Messages.php',
    'resources/views/livewire/admin/reporter-chat.blade.php',
    'resources/views/livewire/admin/messages.blade.php',
    'resources/views/livewire/admin/security-backup.blade.php',
    'public/css/polar-reporter-chat.css',
    'public/css/polar-security-backup.css'
)

foreach ($relativePath in $relativeFiles) {
    $path = Join-Path $projectRoot ($relativePath -replace '/', [IO.Path]::DirectorySeparatorChar)
    if (Test-Path -LiteralPath $path -PathType Leaf) {
        Remove-Item -LiteralPath $path -Force
        Write-Host "Removed unused Admin page asset: $relativePath" -ForegroundColor Yellow
    }
}

Write-Host 'Admin cleanup completed. Chat messages, report records, and database backups were not deleted.' -ForegroundColor Green
