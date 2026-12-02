@echo off
title AINTIMS - AINEdu Sync Worker (.223 Server)
cd /d "%~dp0"

echo ======================================================================
echo  AINTIMS - AINEdu Attendance, Quiz and OJT Background Worker
echo  Running on Server .223 (Direct LAN Connection to SQLSRV .222)
echo ======================================================================
echo.

:loop
echo [%date% %time%] Starting AINEdu sync worker daemon...
php artisan ainedu:sync-attendance --daemon --sleep=5
echo [%date% %time%] Worker stopped or interrupted. Restarting in 10 seconds...
timeout /t 10 /nobreak >nul
goto loop
