@echo off
title EcoCity - tests
set "PHP=php"
cd /d "%~dp0ecocity"
"%PHP%" artisan test --testdox
echo.
pause
