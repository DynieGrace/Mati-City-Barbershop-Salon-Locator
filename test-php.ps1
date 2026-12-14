$phpExe = 'D:\Barbershop Locator\php\php.exe'
$extDir = 'D:\Barbershop Locator\php\ext'

Write-Host "=== Checking PHP extensions with bundled runtime ===" -ForegroundColor Cyan

# Check without any -d flags
Write-Host "--- Without extension flags ---" -ForegroundColor Yellow
$m1 = & $phpExe -m 2>$null
Write-Host $m1

# Check with extension_dir only
Write-Host "--- With extension_dir only ---" -ForegroundColor Yellow
$args1 = @('-d', "extension_dir=$extDir")
$m2 = & $phpExe @args1 -m 2>$null
Write-Host $m2

# Check with all required extensions
Write-Host "--- With all required extensions ---" -ForegroundColor Yellow
$args2 = @('-d', "extension_dir=$extDir", "-d", "extension=pdo_sqlite", "-d", "extension=mbstring", "-d", "extension=fileinfo", "-d", "extension=openssl")
$m3 = & $phpExe @args2 -m 2>$null
Write-Host $m3

# Check each required extension is loaded
Write-Host "--- Extension check ---" -ForegroundColor Yellow
$required = @('pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'openssl')
foreach ($ext in $required) {
    $pattern = [regex]::Escape(${ext})
    $fullPattern = "(?i)^\s*$pattern\s*$"
    if ($m3 -match $fullPattern) {
        Write-Host "  ${ext}: LOADED"
    } else {
        $dllPath = Join-Path $extDir ("php_${ext}.dll")
        Write-Host "  ${ext}: NOT loaded" -ForegroundColor Red
        if (Test-Path $dllPath) {
            Write-Host "    DLL exists at $dllPath"
        } else {
            Write-Host "    DLL NOT found"
        }
    }
}