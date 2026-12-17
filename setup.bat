@echo off
title EcoCity - setup
rem If PHP or Composer are not in PATH, write full paths here:
set "PHP=php"
set "COMPOSER=composer"
cd /d "%~dp0ecocity"

"%PHP%" -v >nul 2>nul
if errorlevel 1 (
    echo [ERROR] PHP not found. Set the full path in the line set "PHP=..." at the top of setup.bat
    pause
    exit /b 1
)

echo [1/4] Installing dependencies...
call "%COMPOSER%" install --no-interaction
if errorlevel 1 (
    echo [ERROR] composer install failed. Is Composer installed and in PATH?
    pause
    exit /b 1
)

echo [2/4] Checking .env...
if not exist ".env" (
    copy ".env.example" ".env" >nul
    "%PHP%" artisan key:generate
    echo .env created. Check DB_HOST, DB_USERNAME, DB_PASSWORD in ecocity\.env
)

echo [3/4] Database "ecocity" must already exist in MySQL.
echo       WARNING: migrate:fresh DELETES ALL DATA in the ecocity database.
choice /c YN /m "Recreate the database with demo data"
if errorlevel 2 (
    echo Database step skipped.
) else (
    "%PHP%" artisan migrate:fresh --seed --force
    if errorlevel 1 (
        echo [ERROR] Migration failed. Check that MySQL is running and .env is correct.
        pause
        exit /b 1
    )
)

echo [4/4] Linking storage...
"%PHP%" artisan storage:link >nul 2>nul

echo.
echo Setup finished. Now run start.bat
pause
