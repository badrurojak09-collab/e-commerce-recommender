@echo off
title Latih Model - Toko Sinar Jaya
cd /d "%~dp0recommendation-engine"

set DB_HOST=127.0.0.1
set DB_PORT=3306
set DB_DATABASE=sinar_jaya
set DB_USERNAME=root
set DB_PASSWORD=

".venv\Scripts\python.exe" scripts\train.py
pause