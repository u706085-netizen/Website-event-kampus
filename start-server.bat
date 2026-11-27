@echo off
title CampusPass - PHP Development Server
color 0A
echo.
echo  ============================================
echo   CampusPass IBI Kosgoro 1957 - PHP Server
echo  ============================================
echo.
echo  Memulai server di http://localhost:8000 ...
echo  Tekan Ctrl+C untuk menghentikan server.
echo.
echo  Buka browser ke: http://localhost:8000
echo.

cd /d "%~dp0"
"C:\xampp\php\php.exe" -S localhost:8000 router.php

pause

