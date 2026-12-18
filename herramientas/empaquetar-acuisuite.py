#!/usr/bin/env python3
"""Crea dist/acuisuite-{versión}.zip desde la carpeta acuisuite/.

El zip lleva los archivos en la raíz (se descomprime dentro de la carpeta de AcuiSuite
del servidor) y un acuisuite.json con la huella sha256 de cada archivo, que el
actualizador del Panel revisa antes de instalar.
Uso: python3 herramientas/empaquetar-acuisuite.py
"""
import hashlib, json, os, re, sys, zipfile

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
APP = os.path.join(RAIZ, 'acuisuite')
NO = re.compile(r'^(api/config\.php|api/respaldos/|api/archivos/|acuisuite\.json$)|(^|/)\.git|(^|/)\.DS_Store$')

ver = re.search(r"const AV_VERSION = '(\d+\.\d+\.\d+)'", open(os.path.join(APP, 'api/index.php'), encoding='utf-8').read()).group(1)
archivos = {}
for d, ds, fs in os.walk(APP):
    ds.sort()
    for f in sorted(fs):
        ruta = os.path.relpath(os.path.join(d, f), APP).replace(os.sep, '/')
        if NO.search(ruta):
            continue
        archivos[ruta] = hashlib.sha256(open(os.path.join(APP, ruta), 'rb').read()).hexdigest()

os.makedirs(os.path.join(RAIZ, 'dist'), exist_ok=True)
destino = os.path.join(RAIZ, 'dist', f'acuisuite-{ver}.zip')
with zipfile.ZipFile(destino, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    z.writestr('acuisuite.json', json.dumps({'app': 'AcuiSuite', 'version': ver, 'archivos': archivos}, indent=0))
    for ruta in archivos:
        z.write(os.path.join(APP, ruta), ruta)
print(f'{destino}: {len(archivos)} archivos, {os.path.getsize(destino) / 1048576:.1f} MB')
