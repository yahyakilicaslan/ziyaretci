@echo off
REM ================================================================
REM  EVO SMART - Serial Card Reader Service Installer (Windows)
REM  No Turkish characters - safe for any CMD code page
REM ================================================================
chcp 65001 >nul 2>&1
title EVO SMART - Setup
color 0B

echo.
echo ================================================================
echo   EVO SMART - Python Serial Service Setup
echo ================================================================
echo.

REM --- Step 1: Check Python -----------------------------------------
echo [1/3] Checking Python installation...
python --version >nul 2>&1
if %errorlevel% EQU 0 (
    for /f "tokens=2 delims= " %%v in ('python --version 2^>^&1') do set PYVER=%%v
    echo       OK - Python !PYVER! found.
    goto :python_ok
)

py --version >nul 2>&1
if %errorlevel% EQU 0 (
    echo       OK - Python launcher ^(py^) found.
    goto :python_ok
)

echo       NOT FOUND.
echo.
echo       Python is required ^(version 3.8 or newer^).
echo       Downloading Python 3.11 installer ^(64-bit^)...
echo.

set "PY_URL=https://www.python.org/ftp/python/3.11.9/python-3.11.9-amd64.exe"
set "PY_FILE=%TEMP%\python-installer.exe"

powershell -NoProfile -Command "try { [Net.ServicePointManager]::SecurityProtocol = 'Tls12'; Invoke-WebRequest -Uri '%PY_URL%' -OutFile '%PY_FILE%' -UseBasicParsing } catch { exit 1 }"
if not exist "%PY_FILE%" (
    echo.
    echo       ERROR: Could not download Python installer.
    echo       Please install Python manually from https://www.python.org/downloads/
    echo       Make sure to check "Add Python to PATH" during installation.
    echo.
    pause
    exit /b 1
)

echo       Installing Python ^(this may take 1-2 minutes^)...
"%PY_FILE%" /quiet InstallAllUsers=0 PrependPath=1 Include_test=0
if %errorlevel% NEQ 0 (
    echo       ERROR: Python installation failed.
    pause
    exit /b 1
)
del /q "%PY_FILE%" 2>nul

REM Refresh PATH
set "PATH=%PATH%;%LOCALAPPDATA%\Programs\Python\Python311;%LOCALAPPDATA%\Programs\Python\Python311\Scripts"

python --version >nul 2>&1
if %errorlevel% NEQ 0 (
    echo       ERROR: Python installed but not on PATH.
    echo       Please restart this script in a new CMD window.
    pause
    exit /b 1
)
echo       OK - Python installed.

:python_ok

REM --- Step 2: Install pyserial -------------------------------------
echo.
echo [2/3] Installing required Python packages...
python -m pip install --upgrade pip >nul 2>&1
python -m pip install -r "%~dp0requirements.txt"
if %errorlevel% NEQ 0 (
    echo       ERROR: Could not install pyserial. Check your internet connection.
    pause
    exit /b 1
)
echo       OK - pyserial installed.

REM --- Step 3: Initial config ---------------------------------------
echo.
echo [3/3] Preparing configuration...
if not exist "%~dp0config.ini" (
    python "%~dp0serial_reader.py"
    echo       OK - Default config.ini created. Please edit it to set COM port.
) else (
    echo       OK - config.ini already exists.
)

echo.
echo ================================================================
echo   SETUP COMPLETE
echo ================================================================
echo.
echo   Next steps:
echo   1. Edit "%~dp0config.ini" - set your COM port and server URL.
echo   2. Run "start.bat" to launch the card reader service.
echo.
pause
exit /b 0
