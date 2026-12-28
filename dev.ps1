param([int]$Port = 8000)

$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path

$php = $env:PHP_BIN
if (-not $php) {
    $xampp = "C:\xampp\php\php.exe"
    if (Test-Path $xampp) {
        $php = $xampp
    } else {
        $found = Get-Command php -ErrorAction SilentlyContinue
        if ($found) { $php = $found.Source }
    }
}
if (-not $php) {
    Write-Host "PHP was not found. Install XAMPP/Laragon, add php.exe to PATH, or set PHP_BIN." -ForegroundColor Red
    exit 1
}

Write-Host ""
Write-Host "Starting Caring Doc with $php" -ForegroundColor Green
Write-Host "  Website: http://127.0.0.1:$Port"
Write-Host "  Admin:   http://127.0.0.1:$Port/admin/"
Write-Host "  Health:  http://127.0.0.1:$Port/api/health"
Write-Host "Press Ctrl+C to stop."
Write-Host ""

& $php -S "127.0.0.1:$Port" -t $root (Join-Path $root "router.php")
