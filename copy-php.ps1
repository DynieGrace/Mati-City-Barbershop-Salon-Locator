param(
    [string]$Source = 'C:\Users\Dynie Grace Epili\Documents\Default Project\Default Project\php-full',
    [string]$Dest = 'D:\Barbershop Locator\php'
)

$ErrorActionPreference = 'Stop'

if (Test-Path $Dest) {
    Write-Host "Destination already exists: $Dest"
    exit 1
}

New-Item -ItemType Directory -Path $Dest -Force | Out-Null

$items = Get-ChildItem -Path $Source -Force
foreach ($item in $items) {
    $target = Join-Path $Dest ($item.Name)
    if ($item.PSIsContainer) {
        Copy-Item -Path $item.FullName -Destination $target -Recurse -Force
    } else {
        Copy-Item -Path $item.FullName -Destination $target -Force
    }
}

Write-Host "Copied PHP runtime from '$Source' to '$Dest'"
