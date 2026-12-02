# 1-Click Direct Sync Deployment Script for Production Server
# Syncs modified app, resources, routes, config, and database files directly over network share!

$serverHost = "194.100.1.223"
$serverPath = "\\$serverHost\C$\inetpub\wwwroot\AINTIMSystem"
# Base URL used only for this script's own deploy health-check (internal LAN address).
$serverBaseUrl = "http://$serverHost/aintims"

Write-Host "============================================================" -ForegroundColor Cyan
Write-Host "   DIRECT PRODUCTION SYNC DEPLOYMENT TO $serverHost       " -ForegroundColor Cyan
Write-Host "============================================================" -ForegroundColor Cyan

if (!(Test-Path $serverPath)) {
    Write-Host "[ERROR] Target server path $serverPath is not accessible!" -ForegroundColor Red
    exit 1
}

Write-Host "[1/8] Syncing app directory..." -ForegroundColor Yellow
robocopy "c:\Development\AINTIMSystem\app" "$serverPath\app" /MIR /FFT /R:2 /W:1 /NDL /NFL /XF *.bak

Write-Host "[2/8] Syncing resources directory..." -ForegroundColor Yellow
robocopy "c:\Development\AINTIMSystem\resources" "$serverPath\resources" /MIR /FFT /R:2 /W:1 /NDL /NFL /XF *.bak

Write-Host "[3/8] Syncing routes directory..." -ForegroundColor Yellow
robocopy "c:\Development\AINTIMSystem\routes" "$serverPath\routes" /MIR /FFT /R:2 /W:1 /NDL /NFL /XF *.bak

Write-Host "[4/8] Syncing config directory..." -ForegroundColor Yellow
robocopy "c:\Development\AINTIMSystem\config" "$serverPath\config" /MIR /FFT /R:2 /W:1 /NDL /NFL /XF *.bak

Write-Host "[5/8] Syncing bootstrap files..." -ForegroundColor Yellow
Copy-Item "c:\Development\AINTIMSystem\bootstrap\app.php" "$serverPath\bootstrap\app.php" -Force

Write-Host "[6/8] Syncing lang directory..." -ForegroundColor Yellow
robocopy "c:\Development\AINTIMSystem\lang" "$serverPath\lang" /MIR /FFT /R:2 /W:1 /NDL /NFL /XF *.bak

Write-Host "[7/8] Syncing database migrations and seeders..." -ForegroundColor Yellow
robocopy "c:\Development\AINTIMSystem\database\migrations" "$serverPath\database\migrations" /MIR /FFT /R:2 /W:1 /NDL /NFL /XF *.bak
robocopy "c:\Development\AINTIMSystem\database\seeders" "$serverPath\database\seeders" /MIR /FFT /R:2 /W:1 /NDL /NFL /XF *.bak
Copy-Item "c:\Development\AINTIMSystem\artisan" "$serverPath\artisan" -Force

Write-Host "[8/8] Syncing public assets (excluding cached photos & bak files)..." -ForegroundColor Yellow
robocopy "c:\Development\AINTIMSystem\public" "$serverPath\public" /S /FFT /R:2 /W:1 /NDL /NFL /XD "c:\Development\AINTIMSystem\public\photos" /XF *.bak

Write-Host "`nPurging cached views and config on target server..." -ForegroundColor Yellow
Remove-Item "$serverPath\bootstrap\cache\*.php" -Force -ErrorAction SilentlyContinue
Remove-Item "$serverPath\storage\framework\views\*" -Recurse -Force -ErrorAction SilentlyContinue

Write-Host "`nExecuting remote migrations and cache clear via HTTP runner..." -ForegroundColor Yellow
try {
    $remoteLog = curl.exe -s "$serverBaseUrl/updateall.php"
    Write-Host $remoteLog
} catch {
    Write-Host "Warning: Could not trigger updateall.php automatically: $_" -ForegroundColor Yellow
}

Write-Host "`nVerifying application HTTP endpoint status..." -ForegroundColor Yellow
try {
    $res = curl.exe -s -o /dev/null -w "%{http_code}" "$serverBaseUrl/"
    if ($res -eq "200") {
        Write-Host "Endpoint $serverBaseUrl/ returned HTTP 200 OK!" -ForegroundColor Green
    } else {
        Write-Host "Endpoint $serverBaseUrl/ returned HTTP status: $res" -ForegroundColor Yellow
    }
} catch {
    Write-Host "Could not query endpoint: $_" -ForegroundColor Red
}

Write-Host "============================================================" -ForegroundColor Green
Write-Host "   DIRECT SYNC COMPLETED SUCCESSFULLY TO $serverHost!     " -ForegroundColor Green
Write-Host "============================================================" -ForegroundColor Green
