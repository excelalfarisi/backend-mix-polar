$ErrorActionPreference = 'Stop'

$targetFile = Join-Path (Get-Location) 'resources\views\livewire\company\talenta.blade.php'

if (-not (Test-Path -LiteralPath $targetFile -PathType Leaf)) {
    throw "File tidak ditemukan: $targetFile. Jalankan script dari folder utama project Laravel (folder yang berisi artisan)."
}

$content = [System.IO.File]::ReadAllText($targetFile)
$oldExpression = '$student[''saved'']'
$newExpression = '($student[''saved''] ?? false)'
$count = ([regex]::Matches($content, [regex]::Escape($oldExpression))).Count

if ($count -eq 0) {
    throw "Tidak ditemukan ekspresi $oldExpression pada talenta.blade.php. Tidak ada file yang diubah. Kirim file talenta.blade.php terbaru untuk diperiksa."
}

$backupFile = "$targetFile.bak-$(Get-Date -Format 'yyyyMMdd-HHmmss')"
Copy-Item -LiteralPath $targetFile -Destination $backupFile
$updated = $content.Replace($oldExpression, $newExpression)
$utf8NoBom = [System.Text.UTF8Encoding]::new($false)
[System.IO.File]::WriteAllText($targetFile, $updated, $utf8NoBom)

Write-Host "Berhasil memperbaiki $count pembacaan key 'saved'." -ForegroundColor Green
Write-Host "Backup dibuat: $backupFile" -ForegroundColor Cyan
Write-Host 'Selanjutnya jalankan: php artisan view:clear; php artisan optimize:clear' -ForegroundColor Yellow
