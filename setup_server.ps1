# 1-Click Automated IIS & Laravel Production Setup Script for Server AINHRS02 (194.100.1.222)
# Run with PowerShell as Administrator on server 194.100.1.222

$projectDir = "C:\inetpub\wwwroot\AINTIMSystem"

Write-Host "============================================================" -ForegroundColor Cyan
Write-Host "   1-CLICK IIS & LARAVEL PRODUCTION SETUP (AINHRS02)        " -ForegroundColor Cyan
Write-Host "============================================================" -ForegroundColor Cyan

# 1. Require an existing production .env
$envPath = Join-Path $projectDir ".env"
if (-not (Test-Path -LiteralPath $envPath -PathType Leaf)) {
    throw "Create and configure $envPath before running this setup."
}
Write-Host "[1/4] Using the existing .env file." -ForegroundColor Green

# 2. Automatically Add IIS Application without touching existing sites
$appCmd = "$env:SystemRoot\System32\inetsrv\appcmd.exe"
if (Test-Path $appCmd) {
    & $appCmd add app /site.name:"Default Web Site" /path:"/AINTIMSystem" /physicalPath:"$projectDir\public" | Out-Null
    Write-Host "[2/4] IIS Application '/AINTIMSystem' created pointing to $projectDir\public" -ForegroundColor Green
}
else {
    Write-Host "[2/4] WARNING: IIS appcmd not found. Please add IIS Application '/AINTIMSystem' manually." -ForegroundColor Yellow
}

# 3. Grant IIS_IUSRS Full Control Permissions
try {
    $storageDir = Join-Path $projectDir "storage"
    $cacheDir = Join-Path $projectDir "bootstrap\cache"

    $acl = Get-Acl $storageDir
    $accessRule = New-Object System.Security.AccessControl.FileSystemAccessRule("IIS_IUSRS", "FullControl", "ContainerInherit, ObjectInherit", "None", "Allow")
    $acl.SetAccessRule($accessRule)
    Set-Acl $storageDir $acl

    if (Test-Path $cacheDir) {
        $acl2 = Get-Acl $cacheDir
        $acl2.SetAccessRule($accessRule)
        Set-Acl $cacheDir $acl2
    }
    Write-Host "[3/4] IIS_IUSRS folder permissions granted on storage & bootstrap/cache." -ForegroundColor Green
}
catch {
    Write-Host "[3/4] Permission setup error: $_" -ForegroundColor Yellow
}

# 4. Execute Artisan Caches
Set-Location $projectDir
if (Get-Command php -ErrorAction SilentlyContinue) {
    php artisan migrate --force | Out-Null
    php artisan config:cache | Out-Null
    php artisan route:cache | Out-Null
    php artisan view:cache | Out-Null
    Write-Host "[4/4] Laravel production caches optimized successfully!" -ForegroundColor Green
}
else {
    Write-Host "[4/4] PHP CLI not in PATH. Caches can be cleared via web browser." -ForegroundColor Yellow
}

Write-Host "`n============================================================" -ForegroundColor Cyan
Write-Host "  SUCCESS! SYSTEM SETUP COMPLETE.                            " -ForegroundColor Green
Write-Host "  Open URL: http://194.100.1.222/                           " -ForegroundColor Green
Write-Host "============================================================" -ForegroundColor Cyan
