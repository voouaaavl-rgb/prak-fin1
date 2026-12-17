@echo off
title EcoCity - stop
echo Stopping EcoCity...
taskkill /FI "WINDOWTITLE eq EcoCity-server*" /T /F >nul 2>nul
taskkill /FI "WINDOWTITLE eq EcoCity-scheduler*" /T /F >nul 2>nul
taskkill /FI "WINDOWTITLE eq EcoCity-queue*" /T /F >nul 2>nul
echo Done. Server, scheduler and queue are stopped.
timeout /t 3 >nul
