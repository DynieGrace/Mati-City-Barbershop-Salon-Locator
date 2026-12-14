param(
    [switch]$Setup,
    [int]$Port = 8000
)

$ErrorActionPreference = 'Stop'

# Use the bundled PHP runtime from the app directory
$phpExe = Join-Path $PSScriptRoot 'php\php.exe'
$extDir = Join-Path $PSScriptRoot 'php\ext'

if (-not (Test-Path $phpExe)) {
    Write-Host "Bundled PHP executable not found at $phpExe. Run copy-php.ps1 first." -ForegroundColor Red
    exit 1
}

# These extensions are required - check if already loaded
$required = @('pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'openssl')
$loadedModules = (& $phpExe -m 2>$null) -join "`n"
$phpArgs = @('-d', "extension_dir=$extDir")
foreach ($ext in $required) {
    if ($loadedModules -match "(?im)^\s*$ext\s*$") {
        continue
    }
    if (Test-Path (Join-Path $extDir "php_$ext.dll")) {
        $phpArgs += @('-d', "extension=$ext")
    }
}

# Fail fast with a clear message when SQLite support is genuinely missing.
$availableModules = (& $phpExe @phpArgs -m 2>$null) -join "`n"
foreach ($critical in @('pdo_sqlite', 'mbstring', 'fileinfo')) {
    if ($availableModules -notmatch "(?im)^\s*$critical\s*$") {
        Write-Host "The '$critical' PHP extension is not available." -ForegroundColor Red
        Write-Host "Enable it in php.ini (e.g. extension=$critical) and run this script again." -ForegroundColor DarkGray
        Write-Host "PHP used: $phpExe" -ForegroundColor DarkGray
        exit 1
    }
}

Push-Location $PSScriptRoot
try {
    if ($Setup) {
        & $phpExe @phpArgs bin/setup.php --fresh
        exit $LASTEXITCODE
    }

    # If an old PHP dev server is still holding the port, stop it so a plain
    # `.\start.ps1` always works instead of silently failing with a 500 /
    # connection refused.
    $listener = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue |
        Select-Object -First 1
    if ($listener) {
        $owner = Get-Process -Id $listener.OwningProcess -ErrorAction SilentlyContinue
        if ($owner -and $owner.ProcessName -eq 'php') {
            Write-Host "  Stopping previous PHP server on port $Port (PID $($owner.Id))..." -ForegroundColor DarkYellow
            Stop-Process -Id $owner.Id -Force -ErrorAction SilentlyContinue
            Start-Sleep -Milliseconds 600
        } else {
            $name = if ($owner) { $owner.ProcessName } else { 'another program' }
            Write-Host "Port $Port is already in use by $name. Try: .\start.ps1 -Port 8001" -ForegroundColor Red
            exit 1
        }
    }

    Write-Host ""
    Write-Host "  Mati City Barbershop & Salon Locator" -ForegroundColor Yellow
    Write-Host "  http://127.0.0.1:$Port" -ForegroundColor Cyan
    Write-Host "  Press Ctrl+C to stop." -ForegroundColor DarkGray
    Write-Host ""

    # Open the browser shortly after the server starts (best effort).
    Start-Job -ScriptBlock {
        param($Url)
        Start-Sleep -Seconds 2
        Start-Process $Url
    } -ArgumentList "http://127.0.0.1:$Port" | Out-Null

    & $phpExe @phpArgs -S "127.0.0.1:$Port" -t public public/router.php
}
finally {
    Pop-Location
}