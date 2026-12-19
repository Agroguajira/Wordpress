#!/usr/bin/env python3
"""Crea dist/{zip}-{versión}.zip de un plugin y conserva solo los 3 últimos de ese plugin.

Uso: python3 herramientas/empaquetar-plugin.py <carpeta> <nombre-del-zip>
Ej.: python3 herramientas/empaquetar-plugin.py mi-equipo mp-equipo

La versión se lee de la cabecera «Version:» del archivo principal ({carpeta}/{carpeta}.php).
El zip lleva la carpeta del plugin en la raíz, como lo espera WordPress.
"""
import os, re, sys, zipfile

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
NO = re.compile(r'(^|/)(\.git|\.DS_Store|__MACOSX|node_modules)(/|$)|\.(zip|py|md)$')

carpeta, nombre = sys.argv[1], sys.argv[2]
base = os.path.join(RAIZ, carpeta)
principal = open(os.path.join(base, carpeta + '.php'), encoding='utf-8').read()
ver = re.search(r'^[\s*]*Version:\s*(\d+\.\d+\.\d+)', principal, re.M).group(1)

dist = os.path.join(RAIZ, 'dist')
os.makedirs(dist, exist_ok=True)
destino = os.path.join(dist, f'{nombre}-{ver}.zip')
n = 0
with zipfile.ZipFile(destino, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    for d, ds, fs in os.walk(base):
        ds.sort()
        for f in sorted(fs):
            rel = os.path.relpath(os.path.join(d, f), base).replace(os.sep, '/')
            if NO.search(rel):
                continue
            z.write(os.path.join(d, f), f'{carpeta}/{rel}')
            n += 1
print(f'{destino}: {n} archivos, {os.path.getsize(destino) / 1024:.1f} KB')

# Conserva los paquetes de las 3 últimas versiones de este plugin.
pat = re.compile(re.escape(nombre) + r'-(\d+(?:\.\d+)*)\.zip$')
versiones = sorted(
    ((tuple(int(x) for x in m.group(1).split('.')), f) for f in os.listdir(dist) if (m := pat.match(f))),
    reverse=True,
)
for _, f in versiones[3:]:
    os.remove(os.path.join(dist, f))
    print(f'borrado {f} (se conservan los 3 últimos)')
