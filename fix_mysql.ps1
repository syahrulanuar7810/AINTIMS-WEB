# Fix MySQL Aria Log Corruption for XAMPP
# This script stops MySQL if running, backs up corrupted Aria logs, and clears them so MariaDB can start.

$mysqlDataDir = "C:\xampp\mysql\data"

Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "   XAMPP MySQL / MariaDB Recovery Script  " -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan

# 1. Stop MySQL process if running
$mysqlProcess = Get-Process mysqld -ErrorAction SilentlyContinue
if ($mysqlProcess) {
    Write-Host "Stopping running mysqld process..." -ForegroundColor Yellow
    Stop-Process -Name mysqld -Force
    Start-Sleep -Seconds 2
}

# 2. Locate Aria log files
$ariaLogs = Get-ChildItem -Path $mysqlDataDir -Filter "aria_log.*" -File
$ariaControl = Get-ChildItem -Path $mysqlDataDir -Filter "aria_log_control" -File

if ($ariaLogs -or $ariaControl) {
    # Create backup directory
    $timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
    $backupDir = Join-Path $mysqlDataDir "aria_backup\$timestamp"
    New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
    Write-Host "Created backup folder: $backupDir" -ForegroundColor Green

    # Move files to backup
    if ($ariaLogs) {
        foreach ($file in $ariaLogs) {
            Move-Item -Path $file.FullName -Destination $backupDir -Force
            Write-Host "Backed up and removed: $($file.Name)" -ForegroundColor Yellow
        }
    }
    if ($ariaControl) {
        Move-Item -Path $ariaControl.FullName -Destination $backupDir -Force
        Write-Host "Backed up and removed: $($ariaControl.Name)" -ForegroundColor Yellow
    }
} else {
    Write-Host "No corrupted Aria logs found in $mysqlDataDir." -ForegroundColor Green
}

# 3. Check for crashed tables using mysqlcheck (if mysql is started)
Write-Host "`nMySQL files have been cleaned up." -ForegroundColor Green
Write-Host "Please start MySQL from the XAMPP Control Panel." -ForegroundColor Cyan
Write-Host "After starting MySQL, run this command in terminal to verify and repair table crashes:" -ForegroundColor Cyan
Write-Host "  C:\xampp\mysql\bin\mysqlcheck.exe -u root --all-databases --repair" -ForegroundColor Yellow
Write-Host "==========================================" -ForegroundColor Cyan
