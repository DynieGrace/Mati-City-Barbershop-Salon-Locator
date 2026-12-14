# Test script: start the server and check endpoints
$phpExe = 'D:\Barbershop Locator\php\php.exe'
$extDir = 'D:\Barbershop Locator\php\ext'

# Build args: extension_dir + required extensions
$args = @('-d', "extension_dir=$extDir")
$required = @('pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'openssl')
foreach ($ext in $required) {
    $dllPath = Join-Path $extDir ("php_$ext.dll")
    if (Test-Path $dllPath) {
        $args += @('-d', "extension=$ext")
    }
}

# Check if pdo_sqlite is loaded
$checkArgs = @('-d', "extension_dir=$extDir", "-d", "extension=pdo_sqlite", "-d", "extension=mbstring", "-d", "extension=fileinfo", "-d", "extension=openssl")
$modules = & $phpExe @checkArgs -m 2>$null

# Check each required extension is loaded
$allLoaded = $true
$checkExts = @('pdo_sqlite', 'mbstring', 'fileinfo')
foreach ($ext in $checkExts) {
    $pattern = [regex]::Escape(${ext})
    if ($modules -notmatch "(?i)^\s*$pattern\s*$") {
        $allLoaded = $false
        Write-Host "Missing extension: $ext" -ForegroundColor Red
    }
}
if ($modules -notmatch "(?i)openssl\s*$") {
    $allLoaded = $false
    Write-Host "Missing extension: openssl" -ForegroundColor Red
}

Write-Host "All required extensions loaded: $allLoaded" -ForegroundColor Cyan
if (-not $allLoaded) {
    Write-Host "Missing extensions. Available modules:`n$modules" -ForegroundColor Red
    exit 1
}

Write-Host "Starting PHP dev server on port 8000..." -ForegroundColor Yellow

# Start the PHP server in background
$proc = Start-Process -FilePath $phpExe -ArgumentList ($args + @('-S', "127.0.0.1:8000", '-t', 'public', 'public/router.php')) -PassThru -WindowStyle Hidden
Write-Host "PHP server started (PID $($proc.Id))" -ForegroundColor Green

Start-Sleep -Seconds 3

# Test endpoints
$base = "http://127.0.0.1:8000"
Write-Host "Testing endpoints..." -ForegroundColor Cyan

# Test root
try {
    $result = Invoke-WebRequest -Uri "$base/" -Method GET -TimeoutSec 5
    Write-Host "GET $base/ : $($result.StatusCode) $($result.StatusDescription)" -ForegroundColor Green
} catch {
    Write-Host "GET $base/ : FAILED - $_" -ForegroundColor Red
}

# Test shops
try {
    $result = Invoke-WebRequest -Uri "$base/shops" -Method GET -TimeoutSec 5
    Write-Host "GET $base/shops : $($result.StatusCode) $($result.StatusDescription)" -ForegroundColor Green
    $body = $result.Content | Out-String
    # Count shop cards or similar
    if ($body -match 'class="shop') {
        $count = ($body | Select-String 'class="shop').Count
        Write-Host "Found $count shop elements on page" -ForegroundColor Green
    }
} catch {
    Write-Host "GET $base/shops : FAILED - $_" -ForegroundColor Red
}

# Test map
try {
    $result = Invoke-WebRequest -Uri "$base/map" -Method GET -TimeoutSec 5
    Write-Host "GET $base/map : $($result.StatusCode) $($result.StatusDescription)" -ForegroundColor Green
} catch {
    Write-Host "GET $base/map : FAILED - $_" -ForegroundColor Red
}

# Test about
try {
    $result = Invoke-WebRequest -Uri "$base/about" -Method GET -TimeoutSec 5
    Write-Host "GET $base/about : $($result.StatusCode) $($result.StatusDescription)" -ForegroundColor Green
} catch {
    Write-Host "GET $base/about : FAILED - $_" -ForegroundColor Red
}

# Test API shops
try {
    $result = Invoke-WebRequest -Uri "$base/api/shops" -Method GET -TimeoutSec 5 -Headers @{'Authorization' = 'Bearer mati_0123456789abcdef0123456789ab'}
    Write-Host "GET $base/api/shops (API) : $($result.StatusCode) $($result.StatusDescription)" -ForegroundColor Green
    $body = $result.Content | Out-String
    if ($body -match '"id"') {
        $count = ($body | Select-String '"id"').Count
        Write-Host "API returned $count shop records" -ForegroundColor Green
    }
} catch {
    Write-Host "GET $base/api/shops (API) : FAILED - $_" -ForegroundColor Red
}

# Stop the server
Write-Host "Stopping PHP server (PID $($proc.Id))..." -ForegroundColor Yellow
Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
Write-Host "Done." -ForegroundColor Cyan