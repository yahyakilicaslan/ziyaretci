#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""EVO SMART - Seri Port Kart Okuyucu Servisi"""

import sys
import time
import json
import configparser
import os
import re
from urllib import request as urlrequest
from urllib import error as urlerror

try:
    sys.stdout.reconfigure(encoding='utf-8', errors='replace')
except Exception:
    pass

try:
    import serial
    from serial.tools import list_ports
except ImportError:
    print("HATA: pyserial yuklu degil. Calistirin:  pip install pyserial")
    input("Devam etmek icin Enter'a basin...")
    sys.exit(1)

CFG_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "config.ini")

DEFAULT_CFG = (
    "[server]\r\n"
    "; PHP uygulamasinin URL'i (XAMPP adresiniz)\r\n"
    "url = http://localhost/gecis_kontrol\r\n"
    "\r\n"
    "[serial]\r\n"
    "; Windows: COM1, COM3 ... | Linux/Mac: /dev/ttyUSB0\r\n"
    "port = COM3\r\n"
    "baud = 9600\r\n"
    "timeout = 1\r\n"
    "\r\n"
    "[reader]\r\n"
    "; Kart UID icin min/max karakter sayisi\r\n"
    "min_len = 4\r\n"
    "max_len = 32\r\n"
    "; Ayni kart icin debounce (ms)\r\n"
    "debounce_ms = 1500\r\n"
)


def write_default_config():
    # binary mode, BOM yok, CRLF
    with open(CFG_PATH, 'wb') as f:
        f.write(DEFAULT_CFG.encode('utf-8'))


def load_or_create_cfg():
    if not os.path.exists(CFG_PATH):
        write_default_config()
        print(f"[*] {CFG_PATH} olusturuldu (varsayilan: COM3, 9600 baud).")
    cp = configparser.ConfigParser()
    try:
        # utf-8-sig BOM tolere eder
        cp.read(CFG_PATH, encoding='utf-8-sig')
        # sections yoksa = bozuk dosya
        if not cp.sections() or 'serial' not in cp.sections():
            raise configparser.Error('Bozuk config')
        return cp
    except (configparser.Error, UnicodeDecodeError, FileNotFoundError) as e:
        print(f"[!] config.ini bozuk veya eksik ({e}) - sifirlaniyor.")
        write_default_config()
        cp = configparser.ConfigParser()
        cp.read(CFG_PATH, encoding='utf-8-sig')
        return cp


def list_available_ports():
    print("\n[*] Mevcut seri portlar:")
    try:
        ports = list(list_ports.comports())
    except Exception as e:
        print(f"    (Port taranamadi: {e})")
        return []
    out = []
    if not ports:
        print("    (Port bulunamadi - kart okuyucu USB takili mi?)")
    for p in ports:
        try:
            print(f"    {p.device}  -  {p.description}")
            out.append(p.device)
        except Exception:
            try:
                print(f"    {p.device}")
                out.append(p.device)
            except Exception as e:
                print(f"    (port bilgisi alinamadi: {e})")
    print()
    return out


def push_card(server_url, card):
    url = server_url.rstrip('/') + '/api/serial_push.php'
    data = json.dumps({"card": card}).encode('utf-8')
    req = urlrequest.Request(url, data=data, method='POST',
                             headers={"Content-Type": "application/json"})
    try:
        with urlrequest.urlopen(req, timeout=4) as resp:
            body = resp.read().decode('utf-8', errors='replace')
            print(f"[OK] {card}  ->  {body}")
            return True
    except urlerror.URLError as e:
        print(f"[ERR] Sunucuya ulasilamadi: {e}")
        return False
    except Exception as e:
        print(f"[ERR] {e}")
        return False


def main():
    cfg = load_or_create_cfg()
    server_url = cfg.get('server', 'url', fallback='http://localhost/gecis_kontrol')
    port = cfg.get('serial', 'port', fallback='COM3').strip()
    baud = cfg.getint('serial', 'baud', fallback=9600)
    timeout = cfg.getfloat('serial', 'timeout', fallback=1.0)
    min_len = cfg.getint('reader', 'min_len', fallback=4)
    max_len = cfg.getint('reader', 'max_len', fallback=32)
    debounce_ms = cfg.getint('reader', 'debounce_ms', fallback=1500)

    print("=" * 60)
    print(" EVO SMART - Seri Port Kart Okuyucu Servisi")
    print("=" * 60)
    print(f"  Sunucu : {server_url}")
    print(f"  Port   : {port}")
    print(f"  Baud   : {baud}")
    available = list_available_ports()

    if available and port not in available:
        print(f"[!] UYARI: config.ini'deki port ({port}) sistemde bulunmuyor.")
        print(f"    Mevcut portlar: {', '.join(available)}")
        print(f"    Lutfen start.bat ile portu yeniden secin.\n")

    while True:
        ser = None
        try:
            ser = serial.Serial(port, baud, timeout=timeout)
            print(f"[*] {port} acildi. Kart bekleniyor... (CTRL+C ile cikis)")
            last_card = ""
            last_time = 0
            buf = b""
            while True:
                try:
                    chunk = ser.read(64)
                except Exception as e:
                    print(f"[ERR] Okuma hatasi: {e}")
                    break
                if chunk:
                    buf += chunk
                if b"\n" in buf or b"\r" in buf or (chunk == b"" and buf):
                    parts = re.split(rb"[\r\n\t ]+", buf)
                    buf = b""
                    for p in parts:
                        if not p:
                            continue
                        try:
                            txt = p.decode('ascii', errors='ignore')
                        except Exception:
                            continue
                        txt = re.sub(r'[^A-Za-z0-9]', '', txt).upper()
                        if min_len <= len(txt) <= max_len:
                            now_ms = int(time.time() * 1000)
                            if txt == last_card and (now_ms - last_time) < debounce_ms:
                                continue
                            last_card = txt
                            last_time = now_ms
                            print(f"\n[CARD] {txt}")
                            push_card(server_url, txt)
                time.sleep(0.02)
        except KeyboardInterrupt:
            print("\n[*] Cikiliyor.")
            break
        except serial.SerialException as e:
            print(f"[ERR] Seri port hatasi: {e}")
            print("[*] 3 saniye sonra tekrar deneniyor...")
            time.sleep(3)
        except Exception as e:
            print(f"[ERR] Beklenmeyen hata: {e}")
            time.sleep(3)
        finally:
            if ser:
                try:
                    ser.close()
                except Exception:
                    pass


if __name__ == "__main__":
    try:
        main()
    except Exception as e:
        print(f"\n[!] Servis durdu: {e}")
        input("Devam etmek icin Enter'a basin...")
