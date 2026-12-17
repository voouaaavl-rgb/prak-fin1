@echo off
title EcoCity - control panel
:menu
cls
echo.
echo   ==========================================
echo                  E c o C i t y
echo   ==========================================
echo.
echo     [1]  Start site
echo     [2]  Stop
echo     [3]  Setup / reset demo database
echo     [4]  Run tests
echo     [5]  Open site in browser
echo     [0]  Exit
echo.
choice /c 123450 /n /m "  Press a key: "
set "k=%errorlevel%"
if "%k%"=="1" call "%~dp0start.bat"
if "%k%"=="2" call "%~dp0stop.bat"
if "%k%"=="3" call "%~dp0setup.bat"
if "%k%"=="4" call "%~dp0tests.bat"
if "%k%"=="5" start "" "http://127.0.0.1:8060"
if "%k%"=="6" exit /b 0
goto menu
