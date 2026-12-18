# Plugins WordPress · Agroindustriales de la Guajira

Plugins para WordPress y Elementor desarrollados por **Agroindustriales de la Guajira**.

| Plugin | Versión | Carpeta | Instalable |
|---|---|---|---|
| mp Slider (slider para Elementor con múltiples efectos y panel de configuración) | 1.9.3 | [`mp-slider/`](mp-slider/) | [`dist/mp-slider-1.9.3.zip`](dist/mp-slider-1.9.3.zip) |
| AcuiSuite (suite de herramientas acuícolas con su propio servidor PHP + MySQL) | 1.5.95 | [`acuisuite/`](acuisuite/) | [`dist/acuisuite-1.5.95.zip`](dist/acuisuite-1.5.95.zip) |

## Instalar un plugin

1. Descarga el `.zip` de la carpeta `dist/`.
2. En WordPress: **Plugins › Añadir nuevo › Subir plugin**, elige el `.zip` y actívalo.

---

© 2026 · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados

## Identidad visual (logos)

Estándar para todos los plugins y aplicativos de este repositorio. Los archivos están en [`marca/`](marca/):

| Uso | Archivo | Dónde va |
|---|---|---|
| Logo de la familia (AG + WordPress) | [`logo-familia.png`](marca/logo-familia.png) (512 px), [`logo-familia-128.png`](marca/logo-familia-128.png), [`logo-familia-80.png`](marca/logo-familia-80.png) | Créditos de cada plugin («© [Plugin] 2026 · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados» + versión), mostrado a 40 px con el archivo de 80 px. Sin recorte redondo ni fondo blanco. |
| Silueta AG para la barra lateral | [`ag-menu.svg`](marca/ag-menu.svg) | Ícono del menú de WordPress: `add_menu_page( …, 'data:image/svg+xml;base64,' . base64_encode( file_get_contents( …/ag-menu.svg ) ), … )`. Es de una sola tinta (`fill="black"`) para que WordPress la coloree sola. No usar trazos (`stroke`). |
| AG a color | [`ag-color.svg`](marca/ag-color.svg) | Usos libres de marca. |
| Logo propio de cada plugin | `marca/{plugin}-logo.svg` + PNG de 128 y 256 px | Cabecera del panel del plugin (64 px) e ícono en la pantalla de actualizaciones (`icons` 1x, 2x y svg). Misma pieza de rompecabezas de plugin, con el color y el símbolo de cada plugin. |

Logos de plugin existentes: [mp Slider](marca/mp-slider-logo.svg) (azul, pantalla con flechas y puntos) y [AcuiSuite](marca/acuisuite-logo.svg) (azul marino, pez y agua). Cada plugin copia los archivos que usa a su propia carpeta (por ejemplo `assets/images/`), porque se instala por separado.

## Actualizaciones automáticas

Estándar para todos los plugins de este repositorio:

- Buscan versiones nuevas aquí solos, al abrir el escritorio, Plugins, Actualizaciones o su panel (como máximo cada 15 minutos). También tienen el botón «Buscar actualizaciones ahora».
- Se actualizan con un clic dentro de su panel, sin salir a otras pantallas.
- Tienen el interruptor «Actualizar automáticamente» (actualizaciones automáticas de WordPress).
- Su menú en el escritorio muestra el globo naranja de WordPress (como «Plugins 1») cuando hay una versión nueva.

Para publicar una versión nueva: sube el número en `Version:` de `mp-slider/mp-slider.php` (y en `MP_SLIDER_VERSION`), añade la entrada en el Changelog de `readme.txt` y sube `dist/mp-slider-{versión}.zip`, todo en el mismo commit en `main`. Conserva en `dist/` los paquetes de las 3 últimas versiones (no borres el anterior), para que un aviso de actualización antiguo siempre encuentre su archivo.

## AcuiSuite

AcuiSuite no es un plugin: es una aplicación web con su propio servidor (PHP + MySQL). Se actualiza igual que los plugins, desde su **Panel › Sistema › Actualizaciones** (solo el dueño de la plataforma):

- Busca sola la versión nueva cada 15 minutos (al abrir el panel y cuando cualquier navegador, computador o la app de Android pregunta la versión) y avisa con «Sistema (1)». También tiene «Buscar actualizaciones ahora».
- «Actualizar ahora» descarga `dist/acuisuite-{versión}.zip`, revisa la huella de cada archivo, guarda copia de lo que cambia, instala y comprueba que el servidor responde; si falla, vuelve solo a la versión anterior. Nunca toca `api/config.php`, `api/respaldos/` ni la carpeta de archivos.
- Interruptor «Actualizar automáticamente» y botón «Volver a la versión anterior».
- Globo rojo con «1» (como «Plugins 1» de WordPress) en el botón de perfil del dueño, en su menú «Actualizaciones» y en las pestañas Sistema y Actualizaciones del panel.
- Descarga por raw.githubusercontent.com y, si falla, por la API de GitHub; si la versión anunciada ya no está, vuelve a consultar y baja la última publicada.
- Los equipos abiertos notan la versión nueva del servidor en pocos minutos y cargan los archivos nuevos (la app de Android limpia su caché).

Para publicar una versión nueva: sube el número en `AV_VERSION` de `acuisuite/api/index.php` y en los `?v=` de los archivos, añade la entrada en `acuisuite/novedades.json`, ejecuta `python3 herramientas/empaquetar-acuisuite.py` y sube todo (incluido el `.zip` de `dist/`) en el mismo commit en `main`. Conserva en `dist/` los paquetes de las 3 últimas versiones (no borres el anterior).

Instalación manual: descomprime el `.zip` dentro de la carpeta de AcuiSuite del servidor (los archivos van en la raíz; `config.php` y los datos se conservan).
