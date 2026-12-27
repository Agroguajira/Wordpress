#!/usr/bin/env python3
"""Copia la familia (créditos, actualizador y panel en pestañas) a los plugins.

Uso: python3 herramientas/familia/aplicar.py            (todos)
     python3 herramientas/familia/aplicar.py mp-chat    (uno)

Cada plugin recibe includes/familia.php (con su propio prefijo de clase, para que
varios plugins de la familia convivan en el mismo sitio aunque tengan versiones
distintas) y assets/familia/ (css, js y logos).
"""
import os, shutil, sys

AQUI = os.path.dirname(os.path.abspath(__file__))
RAIZ = os.path.dirname(os.path.dirname(AQUI))

# carpeta del plugin: prefijo de clase
PLUGINS = {
    'mp-tabla-de-precios': 'MPTP',
    'mi-servicios': 'MPCAT',
    'mp-chat': 'MPCHAT',
    'mi-equipo': 'MPEQ',
    'mp-imagen-descripcion': 'MPID',
    'mp-landing': 'MPLAND',
    'mp-landing-acuisuite': 'MPLAS',
}
# carpeta del plugin: nombre de su logo en marca/
LOGOS = {'mi-servicios': 'mp-categorias', 'mi-equipo': 'mp-equipo', 'mp-chat': 'acuiboot'}
ASSETS = ['familia.css', 'familia.js', 'logo-familia-256.png', 'logo-familia-80.png', 'ag-menu.svg', 'plugins-ag-wordpress-256.png']

elegidos = sys.argv[1:] or list(PLUGINS)
plantilla = open(os.path.join(AQUI, 'familia.php'), encoding='utf-8').read()
for carpeta in elegidos:
    pfx = PLUGINS[carpeta]
    base = os.path.join(RAIZ, carpeta)
    os.makedirs(os.path.join(base, 'includes'), exist_ok=True)
    os.makedirs(os.path.join(base, 'assets', 'familia'), exist_ok=True)
    php = plantilla.replace('AGF_PFX', pfx).replace('agf_pfx', pfx.lower())
    open(os.path.join(base, 'includes', 'familia.php'), 'w', encoding='utf-8').write(php)
    shutil.copyfile(os.path.join(AQUI, 'familia-menu.php'), os.path.join(base, 'includes', 'familia-menu.php'))
    for a in ASSETS:
        shutil.copyfile(os.path.join(AQUI, a), os.path.join(base, 'assets', 'familia', a))
    # Logo propio del plugin (marca/{logo}-logo-128.png y -256.png), si existe.
    for tam in (128, 256):
        origen = os.path.join(RAIZ, 'marca', f'{LOGOS.get(carpeta, carpeta)}-logo-{tam}.png')
        if os.path.exists(origen):
            shutil.copyfile(origen, os.path.join(base, 'assets', 'familia', f'logo-plugin-{tam}.png'))
    print(f'{carpeta}: familia aplicada ({pfx}_Familia)')
