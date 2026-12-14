@echo off
setlocal
title Update Toko Sinar Jaya
cd /d "%~dp0"

set "REPO_URL=https://github.com/badrurojak09-collab/e-commerce-recommender.git"
set "BRANCH=main"

rem Cari Git dan PHP bawaan Laragon bila tidak ada di PATH.
if exist "C:\laragon\bin\git\bin\git.exe" set "PATH=C:\laragon\bin\git\bin;%PATH%"
set "PHP=php"

echo ============================================
echo  Update Toko Sinar Jaya ke versi terbaru
echo ============================================
echo.

where git >nul 2>&1
if errorlevel 1 goto no_git

if exist ".git" goto have_git
echo [1/5] Menyiapkan folder Git...
git init >nul
git remote add origin "%REPO_URL%"

:have_git
echo [2/5] Menyimpan salinan .env...
if not exist ".env" goto skip_backup
copy /y ".env" "..\.env.backup" >nul

:skip_backup
echo [3/5] Mengambil versi terbaru dari GitHub...
git fetch origin %BRANCH%
if errorlevel 1 goto no_internet
git reset --hard origin/%BRANCH%
if errorlevel 1 goto failed

rem .env tidak disimpan di GitHub, jadi tetap ada. Kembalikan bila hilang.
if exist ".env" goto skip_restore
if not exist "..\.env.backup" goto skip_restore
copy /y "..\.env.backup" ".env" >nul

:skip_restore
if exist "storage\framework\sessions" goto skip_mkdir
mkdir "storage\framework\sessions" 2>nul
mkdir "storage\framework\views" 2>nul
mkdir "storage\framework\cache\data" 2>nul
mkdir "storage\logs" 2>nul
mkdir "bootstrap\cache" 2>nul

:skip_mkdir
if exist "vendor\autoload.php" goto skip_composer
where composer >nul 2>&1
if errorlevel 1 goto skip_composer
echo     Memasang dependensi PHP (butuh internet)...
call composer install --no-interaction --prefer-dist --no-progress

:skip_composer
where php >nul 2>&1
if errorlevel 1 goto find_laragon_php
goto update_db

:find_laragon_php
for /d %%D in ("C:\laragon\bin\php\php-8.3*") do set "PHP=%%D\php.exe"
if exist "%PHP%" goto update_db
for /d %%D in ("C:\laragon\bin\php\php-8.2*") do set "PHP=%%D\php.exe"
if exist "%PHP%" goto update_db
for /d %%D in ("C:\laragon\bin\php\php-8.1*") do set "PHP=%%D\php.exe"
if exist "%PHP%" goto update_db
for /d %%D in ("C:\laragon\bin\php\php-*") do set "PHP=%%D\php.exe"
if exist "%PHP%" goto update_db
goto no_php

:update_db
echo [4/5] Memperbarui database...
"%PHP%" artisan migrate --force
if errorlevel 1 goto migrate_failed

echo [5/5] Membersihkan cache lama...
if not exist "public\storage" "%PHP%" artisan storage:link >nul 2>&1
if not exist "public\storage" mklink /J "public\storage" "storage\app\public" >nul 2>&1
"%PHP%" artisan optimize:clear >nul 2>&1

echo.
echo ============================================
echo  Selesai. Aplikasi sudah versi terbaru.
echo ============================================
echo.
echo Langkah memakai aplikasi:
echo   1. Buka Laragon, klik Start All.
echo   2. Klik dua kali jalankan-engine.bat.
echo   3. Buka http://sinar-jaya.test dan tekan Ctrl+F5.
echo.
pause
exit /b 0

:no_git
echo GAGAL: Git belum terpasang di komputer ini.
echo Pasang "Git for Windows" dari https://git-scm.com/download/win
echo lalu klik dua kali file ini lagi.
echo.
pause
exit /b 1

:no_internet
echo GAGAL: tidak bisa menghubungi GitHub.
echo Periksa koneksi internet, lalu klik dua kali file ini lagi.
echo.
pause
exit /b 1

:failed
echo GAGAL: kode terbaru tidak bisa dipasang.
echo Kirim tangkapan layar jendela ini ke penjual.
echo.
pause
exit /b 1

:migrate_failed
echo GAGAL: database tidak bisa diperbarui.
echo Pastikan Laragon sudah Start All dan MySQL menyala.
echo.
pause
exit /b 1

:no_php
echo GAGAL: PHP tidak ditemukan.
echo Buka Laragon -^> Terminal, lalu jalankan:
echo   php artisan migrate --force
echo   php artisan storage:link
echo   php artisan optimize:clear
echo.
pause
exit /b 1
