param(
    [switch]$Setup,
    [int]$Port = 8000
)

$ErrorActionPreference = 'Stop'

$phpCommand = Get-Command php -ErrorAction SilentlyContinue
if (-not $phpCommand) {
    Write-Host "PHP was not found on PATH. Install PHP 8.2+ and try again." -ForegroundColor Red
    exit 1
}

$phpExe = $phpCommand.Source
$extDir = Join-Path (Split-Path $phpExe) 'ext'

# These extensions ship with PHP but are often not enabled in a bare install.
$required = @('pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'openssl')
$phpArgs = @('-d', "extension_dir=$extDir")
foreach ($ext in $required) {
    if (Test-Path (Join-Path $extDir "php_$ext.dll")) {
        $phpArgs += @('-d', "extension=$ext")
    }
}

Push-Location $PSScriptRoot
try {
    if ($Setup) {
        & $phpExe @phpArgs bin/setup.php --fresh
        exit $LASTEXITCODE
    }

    Write-Host ""
    Write-Host "  Mati City Barbershop & Salon Locator" -ForegroundColor Yellow
    Write-Host "  http://127.0.0.1:$Port" -ForegroundColor Cyan
    Write-Host "  Press Ctrl+C to stop." -ForegroundColor DarkGray
    Write-Host ""
    & $phpExe @phpArgs -S "127.0.0.1:$Port" -t public public/router.php
}
finally {
    Pop-Location
}
