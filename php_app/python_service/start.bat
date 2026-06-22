@echo off
REM ================================================================
REM  EVO SMART - Start Serial Card Reader Service
REM ================================================================
chcp 65001 >nul 2>&1
title EVO SMART - Card Reader Service
color 0A
cd /d "%~dp0"

python --version >nul 2>&1
if %errorlevel% NEQ 0 (
    echo Python not found. Please run install.bat first.
    pause
    exit /b 1
)

if not exist "config.ini" (
    echo config.ini not found. Running first-time setup...
    python serial_reader.py
    echo.
    echo Please edit config.ini and run start.bat again.
    pause
    exit /b 0
)

echo Starting EVO SMART Card Reader Service...
echo Press CTRL+C to stop.
echo.
python serial_reader.py

pause
