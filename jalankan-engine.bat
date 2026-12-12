@echo off
title Recommendation Engine - Toko Sinar Jaya
cd /d "%~dp0recommendation-engine"

set DB_HOST=127.0.0.1
set DB_PORT=3306
set DB_DATABASE=sinar_jaya
set DB_USERNAME=root
set DB_PASSWORD=

if not exist ".venv\Scripts\uvicorn.exe" (
    echo Venv belum ada. Jalankan langkah 6 pada PANDUAN-WINDOWS-LARAGON.md.
    pause
    exit /b 1
)

echo Engine berjalan di http://127.0.0.1:8002 (biarkan jendela ini terbuka).
".venv\Scripts\uvicorn.exe" main:app --host 127.0.0.1 --port 8002
pause