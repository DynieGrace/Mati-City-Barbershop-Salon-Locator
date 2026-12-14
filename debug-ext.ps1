$phpExe = 'D:\Barbershop Locator\php\php.exe'
$extDir = 'D:\Barbershop Locator\php\ext'

# Test 1: Check loaded modules without extension_dir
Write-Host "=== Test 1: Without extension_dir ===" -ForegroundColor Cyan
$loadedModules = & $phpExe -m 2>$null
Write-Host $loadedModules

# Test 2: Check with extension_dir
Write-Host "=== Test 2: With extension_dir ===" -ForegroundColor Cyan
$phpArgs = @('-d', "extension_dir=$extDir")
$loadedModules2 = & $phpExe @phpArgs -m 2>$null
Write-Host $loadedModules2

# Test 3: Check available modules with extension_dir
Write-Host "=== Test 3: Available modules with extension_dir ===" -ForegroundColor Cyan
$availableModules = & $phpExe @phpArgs -m 2>$null
Write-Host $availableModules

# Check each required extension
Write-Host "=== Test 4: Check required extensions ===" -ForegroundColor Cyan
$required = @('pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'openssl')
foreach ($ext in $required) {
    $pattern = [regex]::Escape($ext)
    $caseInsensitive = "(?i)"
    $fullPattern = "$caseInsensitive^\s*$pattern\s*$"
    if ($availableModules -match $fullPattern) {
        Write-Host "  $ext: LOADED"
    } else {
        $dllPath = Join-Path $extDir ("php_$ext.dll")
        if (Test-Path $dllPath) {
            Write-Host "  $ext: NOT loaded in modules, but DLL exists at $dllPath"
            # Try loading with -d
            $testArgs = @('-d', "extension_dir=$extDir", "-d", "extension=$ext")
            $testModules = & $phpExe @testArgs -m 2>$null
            Write-Host "  After -d extension=$ext: $testModules"
        } else {
            Write-Host "  $ext: NOT loaded and DLL not found"
        }
    }
}