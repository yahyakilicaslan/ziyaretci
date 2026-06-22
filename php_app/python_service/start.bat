@echo off
REM ================================================================
REM  EVO SMART - Card Reader Service (start + auto-configure)
REM ================================================================
chcp 65001 >nul 2>&1
setlocal enabledelayedexpansion
title EVO SMART - Card Reader Service
color 0A
cd /d "%~dp0"

echo.
echo ================================================================
echo   EVO SMART - Seri Port Kart Okuyucu Servisi
echo ================================================================
echo.

REM ---- Python kontrolu ----
echo [1/4] Python kontrolu...
python --version >nul 2>&1
if errorlevel 1 (
    echo       Python bulunamadi! Lutfen once install.bat dosyasini calistirin.
    pause
    exit /b 1
)
echo       OK

REM ---- pyserial kontrolu ----
echo [2/4] pyserial kontrolu...
python -c "import serial" >nul 2>&1
if errorlevel 1 (
    echo       pyserial yuklu degil - yukleniyor...
    python -m pip install --quiet pyserial
    if errorlevel 1 (
        echo       HATA: pyserial yuklenemedi.
        pause
        exit /b 1
    )
)
echo       OK

REM ---- Mevcut COM portlarini listele ----
echo [3/4] Mevcut seri portlar:
echo.
python -c "from serial.tools import list_ports; ports = list(list_ports.comports()); [print(f'   [{i+1}] {p.device}  -  {p.description}') for i,p in enumerate(ports)] if ports else print('   (Port bulunamadi - kart okuyucu USB takili mi?)')"
echo.

REM ---- Config.ini var mi? Eksikse sor ----
if not exist "config.ini" goto :ask_config
goto :show_current

:show_current
REM Mevcut config'i goster
echo [4/4] Mevcut ayarlar (config.ini):
for /f "usebackq tokens=1,* delims==" %%a in ("config.ini") do (
    set "key=%%a"
    set "val=%%b"
    set "key=!key: =!"
    if "!key!"=="port" echo       Port : !val!
    if "!key!"=="baud" echo       Baud : !val!
    if "!key!"=="url" echo       URL  : !val!
)
echo.
choice /C YN /N /T 5 /D N /M "Ayarlari degistirmek istiyor musunuz? (Y/N) - 5 sn icinde N: "
if errorlevel 2 goto :start_service
goto :ask_config

:ask_config
echo.
echo  ===============================================================
echo   AYAR SIHIRBAZI - Sorulari cevaplayin (varsayilan icin Enter)
echo  ===============================================================
echo.
set "PORT_VAL=COM3"
set /p PORT_VAL="Seri Port (yukaridaki listeden secin, orn: COM1, COM3) [%PORT_VAL%]: "
set "BAUD_VAL=9600"
set /p BAUD_VAL="Baud rate [%BAUD_VAL%]: "
set "URL_VAL=http://localhost/gecis_kontrol"
set /p URL_VAL="PHP sunucu URL'i [%URL_VAL%]: "

REM ---- config.ini yaz (CRLF, BOM yok) ----
(
echo [server]
echo url = %URL_VAL%
echo.
echo [serial]
echo port = %PORT_VAL%
echo baud = %BAUD_VAL%
echo timeout = 1
echo.
echo [reader]
echo min_len = 4
echo max_len = 32
echo debounce_ms = 1500
) > config.ini

echo.
echo  [OK] config.ini yazildi: Port=%PORT_VAL%, Baud=%BAUD_VAL%
echo.

:start_service
echo  ===============================================================
echo   Servis baslatiliyor... (CTRL+C ile durdurun)
echo  ===============================================================
echo.
python serial_reader.py
echo.
echo Servis durdu.
pause
