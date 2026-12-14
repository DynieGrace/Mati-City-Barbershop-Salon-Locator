# Detached launcher: starts the PHP dev server in the background
# (no console window) so it survives this script's exit.
$ErrorActionPreference = 'Stop'

# Use the bundled PHP runtime from the app directory
$phpExe = Join-Path $PSScriptRoot 'php\php.exe'
$extDir = Join-Path $PSScriptRoot 'php\ext'

if (-not (Test-Path $phpExe)) {
    Write-Host "Bundled PHP executable not found at $phpExe. Run copy-php.ps1 first." -ForegroundColor Red
    exit 1
}

$Port = 8000

$required = @('pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'openssl')
$loadedModules = (& $phpExe -m 2>$null) -join "`n"
$phpArgs = @('-d', "extension_dir=$extDir")
foreach ($ext in $required) {
  if ($loadedModules -match "(?im)^\s*$ext\s*$") { continue }
  if (Test-Path (Join-Path $extDir "php_$ext.dll")) { $phpArgs += @('-d', "extension=$ext") }
}
$availableModules = (& $phpExe @phpArgs -m 2>$null)
foreach ($critical in @('pdo_sqlite', 'mbstring', 'fileinfo')) {
  if ($availableModules -notmatch "(?im)^\s*$critical\s*$") { Write-Host "Missing $critical"; exit 1 }
}

Push-Location $PSScriptRoot
try {
  $proc = Start-Process -FilePath $phpExe -ArgumentList ($phpArgs + @('-S', "127.0.0.1:$Port", '-t', 'public', 'public/router.php')) -PassThru -WindowStyle Hidden
  Write-Host "Started PHP server (PID $($proc.Id)) on 127.0.0.1:$Port"
  Start-Sleep -Seconds 2
} finally { Pop-Location }