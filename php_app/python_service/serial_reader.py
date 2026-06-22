#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
EVO SMART - Seri Port Kart Okuyucu Servisi
"""

import sys
import time
import json
import configparser
import os
import re
from urllib import request as urlrequest
from urllib import error as urlerror

# Windows CMD UTF-8 cikti
try:
    sys.stdout.reconfigure(encoding='utf-8', errors='replace')
except Exception:
    pass

try:
    import serial
    from serial.tools import list_ports
except ImportError:
    print("HATA: pyserial yüklü değil. Çalıştırın:  pip install pyserial requests")
    sys.exit(1)

CFG_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "config.ini")

DEFAULT_CFG = """[server]
; PHP uygulamasının URL'i (XAMPP'inizin adresi)
url = http://localhost/gecis_kontrol

[serial]
; Windows: COM3, COM4 ... | Linux/Mac: /dev/ttyUSB0
port = COM3
baud = 9600
timeout = 1

[reader]
; Kart UID için minimum/maksimum karakter sayısı
min_len = 4
max_len = 32
; Aynı kart için en az kaç ms ara olmalı (debounce)
debounce_ms = 1500
"""

def load_or_create_cfg():
    if not os.path.exists(CFG_PATH):
        # BOM'suz utf-8 olarak yaz
        with open(CFG_PATH, 'w', encoding='utf-8', newline='') as f:
            f.write(DEFAULT_CFG)
        print(f"[*] {CFG_PATH} olusturuldu. Lutfen duzenleyip tekrar calistirin.")
        list_available_ports()
        sys.exit(0)
    cp = configparser.ConfigParser()
    # utf-8-sig: BOM varsa otomatik atar
    try:
        cp.read(CFG_PATH, encoding='utf-8-sig')
    except configparser.MissingSectionHeaderError:
        # Bazen BOM disinda baska gorunmez karakterler de olabilir; dosyayi temizle
        with open(CFG_PATH, 'rb') as f:
            raw = f.read()
        # BOM ve baska gorunmez karakterleri sil
        cleaned = raw.lstrip(b'\xef\xbb\xbf').lstrip(b'\xff\xfe').lstrip(b'\xfe\xff')
        with open(CFG_PATH, 'wb') as f:
            f.write(cleaned)
        cp = configparser.ConfigParser()
        cp.read(CFG_PATH, encoding='utf-8')
    return cp

def list_available_ports():
    print("\n[*] Mevcut seri portlar:")
    ports = list(list_ports.comports())
    if not ports:
        print("    (port bulunamadi)")
    for p in ports:
        print(f"    {p.device}  -  {p.description}")
    print()

def push_card(server_url: str, card: str) -> bool:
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
    port = cfg.get('serial', 'port', fallback='COM3')
    baud = cfg.getint('serial', 'baud', fallback=9600)
    timeout = cfg.getfloat('serial', 'timeout', fallback=1.0)
    min_len = cfg.getint('reader', 'min_len', fallback=4)
    max_len = cfg.getint('reader', 'max_len', fallback=32)
    debounce_ms = cfg.getint('reader', 'debounce_ms', fallback=1500)

    print("=" * 60)
    print(" EVO SMART - Seri Port Kart Okuyucu Servisi")
    print("=" * 60)
    print(f"  Sunucu : {server_url}")
    print(f"  Port   : {port} @ {baud} baud")
    list_available_ports()

    while True:
        ser = None
        try:
            ser = serial.Serial(port, baud, timeout=timeout)
            print(f"[*] {port} acildi. Kart bekleniyor... (CTRL+C ile cikis)")
            last_card = ""
            last_time = 0
            buf = b""
            while True:
                chunk = ser.read(64)
                if chunk:
                    buf += chunk
                if b"\n" in buf or b"\r" in buf or (chunk == b"" and buf):
                    parts = re.split(rb"[\r\n\t ]+", buf)
                    buf = b""
                    for p in parts:
                        if not p: continue
                        try:
                            txt = p.decode('ascii', errors='ignore')
                        except: continue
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
        finally:
            if ser:
                try: ser.close()
                except: pass

if __name__ == "__main__":
    main()
