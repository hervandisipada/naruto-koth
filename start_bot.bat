@echo off
chcp 65001 >nul
title Naruto Storm KotH - TikTok Live Auto-Queue Bot
color 0A

echo ================================================================
echo     🍃 NARUTO STORM KOTH - TIKTOK LIVE AUTO-QUEUE BOT 🍃
echo ================================================================
echo   Host Default  : @herzg1209
echo   API Server    : http://localhost/naruto-koth/api/live-request.php
echo   Room Key      : hervandisipada
echo   Auto-Reply    : Aktif (Dimulai @username penonton)
echo ================================================================
echo.

set HOST_NAME=herzg1209
set /p USER_INPUT="Masukkan username TikTok host (Tekan ENTER untuk default @%HOST_NAME%): "
if not "%USER_INPUT%"=="" set HOST_NAME=%USER_INPUT%

echo.
echo [1/2] Memeriksa service database & server lokal...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if %ERRORLEVEL% NEQ 0 (
    echo [INFO] Menyalakan service MySQL XAMPP...
    start "" /B "c:\xampp\mysql\bin\mysqld.exe" --defaults-file=c:\xampp\mysql\bin\my.ini --standalone
    timeout /t 2 /nobreak >nul
) else (
    echo [OK] MySQL lokal sudah aktif.
)

tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if %ERRORLEVEL% NEQ 0 (
    echo [INFO] Menyalakan service Apache XAMPP...
    start "" /B "c:\xampp\apache\bin\httpd.exe"
    timeout /t 2 /nobreak >nul
) else (
    echo [OK] Apache server sudah aktif.
)

echo.
echo [2/2] Menghubungkan bot ke live @%HOST_NAME%...
echo Tekan Ctrl + C untuk menghentikan bot.
echo.

python bot\tiktok_live_bot.py --host %HOST_NAME%

if %ERRORLEVEL% NEQ 0 (
    echo.
    echo [ERROR] Terjadi kesalahan saat menjalankan bot.
    pause
)
