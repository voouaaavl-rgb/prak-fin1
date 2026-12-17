@echo off
title EcoCity - start
rem If PHP is not in PATH, write the full path here, for example:
rem set "PHP=C:\OSPanel\modules\PHP-8.4\php.exe"
set "PHP=php"
cd /d "%~dp0ecocity"

"%PHP%" -v >nul 2>nul
if errorlevel 1 (
    echo [ERROR] PHP not found. Open start.bat and set the full path to php.exe in the line set "PHP=..."
    pause
    exit /b 1
)
if not exist ".env" (
    echo [ERROR] No .env file. Run setup.bat first.
    pause
    exit /b 1
)
if not exist "vendor\autoload.php" (
    echo [ERROR] Dependencies are not installed. Run setup.bat first.
    pause
    exit /b 1
)

echo Starting EcoCity...
start "EcoCity-server" cmd /k ""%PHP%" artisan serve --host=127.0.0.1 --port=8060"
start "EcoCity-scheduler" /min cmd /k ""%PHP%" artisan schedule:work"
start "EcoCity-queue" /min cmd /k ""%PHP%" artisan queue:work"

timeout /t 4 /nobreak >nul
start "" "http://127.0.0.1:8060"
echo.
echo Done. Site: http://127.0.0.1:8060
echo To stop everything run stop.bat
timeout /t 5 >nul
