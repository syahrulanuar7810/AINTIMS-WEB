# PowerShell Script to Create a Clean Production Deployment Package for AINTIMSystem
# Excludes: *.md, VB6 code (AINHRMISCode), scratch/temp PHP files, logs, docs, and dev tools.

$projectRoot = "c:\Development\AINTIMSystem"
$zipOutput = "c:\Development\AINTIMSystem\AINTIMSystem_Production_Deploy.zip"
$tempDeployDir = "c:\Development\AINTIMSystem_clean_staging"

Write-Host "=== CREATING CLEAN PRODUCTION DEPLOYMENT PACKAGE ===" -ForegroundColor Cyan

# 1. Clean Staging Area if exists
if (Test-Path $tempDeployDir) {
    Remove-Item -Path $tempDeployDir -Recurse -Force
}
New-Item -ItemType Directory -Path $tempDeployDir | Out-Null

# 2. Copy Core Laravel Directories & Files
$coreFolders = @('app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'vendor')
foreach ($folder in $coreFolders) {
    $src = Join-Path $projectRoot $folder
    $dest = Join-Path $tempDeployDir $folder
    if (Test-Path $src) {
        Write-Host "Copying $folder..." -ForegroundColor Yellow
        Copy-Item -Path $src -Destination $dest -Recurse -Force
    }
}

# 3. Create Clean Storage Directory Structure
$storagePath = Join-Path $tempDeployDir "storage"
$storageSubDirs = @(
    "app/public",
    "framework/cache/data",
    "framework/sessions",
    "framework/testing",
    "framework/views",
    "logs"
)
foreach ($sub in $storageSubDirs) {
    $fullSubPath = Join-Path $storagePath $sub
    New-Item -ItemType Directory -Path $fullSubPath -Force | Out-Null
    # Add .gitkeep or index.html to preserve empty directory structure
    "" | Set-Content (Join-Path $fullSubPath ".gitkeep")
}

# 4. Copy Essential Files
$essentialFiles = @('artisan', 'composer.json', 'composer.lock', '.env.example', 'package.json')
foreach ($file in $essentialFiles) {
    $src = Join-Path $projectRoot $file
    $dest = Join-Path $tempDeployDir $file
    if (Test-Path $src) {
        Copy-Item -Path $src -Destination $dest -Force
    }
}

# 5. Remove any unwanted files from Staging (e.g. *.md inside resources or vendor if any)
Get-ChildItem -Path $tempDeployDir -Include *.md -Recurse | Remove-Item -Force -ErrorAction SilentlyContinue

# 6. Create Final ZIP Package
if (Test-Path $zipOutput) {
    Remove-Item $zipOutput -Force
}

Write-Host "Compressing clean deployment package to AINTIMSystem_Production_Deploy.zip..." -ForegroundColor Cyan
Compress-Archive -Path "$tempDeployDir\*" -DestinationPath $zipOutput -CompressionLevel Optimal

# 7. Cleanup Staging Directory
Remove-Item -Path $tempDeployDir -Recurse -Force

$zipSize = (Get-Item $zipOutput).Length / 1MB
Write-Host ("`nSUCCESS! Clean Production Zip Created: {0:N2} MB" -f $zipSize) -ForegroundColor Green
Write-Host "Location: $zipOutput" -ForegroundColor Green
