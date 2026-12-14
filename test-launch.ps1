# Just test launching the PHP dev server with bundled PHP
$phpExe = 'D:\Barbershop Locator\php\php.exe'
$extDir = 'D:\Barbershop Locator\php\ext'

# Build args exactly like start.ps1 does
$args = @('-d', "extension_dir=$extDir")
$required = @('pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'openssl')
foreach ($ext in $required) {
    if ($loadedModules -match "(?im)^\s*$ext\s*$") {
        continue
    }
    if (Test-Path (Join-Path $extDir "php_$ext.dll")) {
        $args += @('-d', "extension=$ext")
    }
}

# Check fail-fast
$availableModules = (& $phpExe @args -m 2>$null) -join "`n"
foreach ($critical in @('pdo_sqlite', 'mbstring', 'fileinfo')) {
    if ($availableModules -notmatch "(?im)^\s*$critical\s*$") {
        Write-Host "The '$critical' PHP extension is not available." -ForegroundColor Red
        exit 1
    }
}

Write-Host "All extensions available. Starting server..." -ForegroundColor Green

# Start server
$proc = Start-Process -FilePath $phpExe -ArgumentList ($args + @('-S', "127.0.0.1:8000", '-t', 'public', 'public/router.php')) -PassThru -WindowStyle Hidden
Write-Host "Started PHP server (PID $($proc.Id)) on 127.0.0.1:8000" -ForegroundColor Green

Start-Sleep -Seconds 3

# Test endpoints
$base = "http://127.0.0.1:8000"
Write-Host "Testing: $base" -ForegroundColor Cyan

try {
    $r = Invoke-WebRequest -Uri "$base/" -Method GET -TimeoutSec 5
    Write-Host "GET / : $($r.StatusCode) OK" -ForegroundColor Green
} catch {
    Write-Host "GET / : FAILED" -ForegroundColor Red
}

try {
    $r = Invoke-WebRequest -Uri "$base/shops" -Method GET -TimeoutSec 5
    Write-Host "GET /shops : $($r.StatusCode) OK" -ForegroundColor Green
    $body = $r.Content | Out-String
    Write-Host "Response length: $($body.Length) chars" -ForegroundColor Cyan
    if ($body -match 'class="shop') {
        $shopCount = ($body | Select-String 'class="shop').Count
        Write-Host "Shop elements found: $shopCount" -ForegroundColor Green
    }
} catch {
    Write-Host "GET /shops : FAILED - $_" -ForegroundColor Red
}

try {
    $r = Invoke-WebRequest -Uri "$base/map" -Method GET -TimeoutSec 5
    Write-Host "GET /map : $($r.StatusCode) OK" -ForegroundColor Green
} catch {
    Write-Host "GET /map : FAILED" -ForegroundColor Red
}

try {
    $r = Invoke-WebRequest -Uri "$base/about" -Method GET -TimeoutSec 5
    Write-Host "GET /about : $($r.StatusCode) OK" -ForegroundColor Green
} catch {
    Write-Host "GET /about : FAILED" -ForegroundColor Red
}

try {
    $r = Invoke-WebRequest -Uri "$base/api/shops" -Method GET -TimeoutSec 5 -Headers @{'Authorization' = 'Bearer mati_0123456789abcdef0123456789ab'}
    Write-Host "GET /api/shops (API) : $($r.StatusCode) OK" -ForegroundColor Green
    $body = $r.Content | Out-String
    if ($body -match '"id"') {
        $recCount = ($body | Select-String '"id"').Count
        Write-Host "API shop records: $recCount" -ForegroundColor Green
    }
} catch {
    Write-Host "GET /api/shops (API) : FAILED - $_" -ForegroundColor Red
}

# Stop server
Write-Host "Stopping server (PID $($proc.Id))..." -ForegroundColor Yellow
Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
Write-Host "Done." -ForegroundColor Cyan