# Plugins WordPress · Agroindustriales de la Guajira

Plugins para WordPress y Elementor desarrollados por **Agroindustriales de la Guajira**.

| Plugin | Versión | Carpeta | Instalable |
|---|---|---|---|
| mp Slider (slider para Elementor con múltiples efectos y panel de configuración) | 1.9.4 | [`mp-slider/`](mp-slider/) | [`dist/mp-slider-1.9.4.zip`](dist/mp-slider-1.9.4.zip) |
| AcuiSuite (suite de herramientas acuícolas con su propio servidor PHP + MySQL) | 1.5.110 | [`acuisuite/`](acuisuite/) | [`dist/acuisuite-1.5.110.zip`](dist/acuisuite-1.5.110.zip) |
| mp Tabla de Precios (tablas de precios para Elementor con periodos mensual, semestral y anual) | 1.4.1 | [`mp-tabla-de-precios/`](mp-tabla-de-precios/) | [`dist/mp-tabla-de-precios-1.4.1.zip`](dist/mp-tabla-de-precios-1.4.1.zip) |
| mp Categorías (tarjetas de categorías para Elementor con imagen al pasar el cursor) | 1.1.1 | [`mi-servicios/`](mi-servicios/) | [`dist/mp-categorias-1.1.1.zip`](dist/mp-categorias-1.1.1.zip) |
| mp-Chat AcuiSoft (AcuiBoot, el chat de AcuiSoft Fish y AcuiSuite para WordPress) | 2.3.2 | [`mp-chat/`](mp-chat/) | [`dist/mp-chat-acuisoft-2.3.2.zip`](dist/mp-chat-acuisoft-2.3.2.zip) |
| mp Equipo (miembros del equipo con shortcode `[equipo]` y widget de Elementor) | 1.7.1 | [`mi-equipo/`](mi-equipo/) | [`dist/mp-equipo-1.7.1.zip`](dist/mp-equipo-1.7.1.zip) |
| mp Imagen Descripción (imágenes con título y descripción para Elementor: mosaico, cuadrícula, carrusel…) | 1.5.1 | [`mp-imagen-descripcion/`](mp-imagen-descripcion/) | [`dist/mp-imagen-descripcion-1.5.1.zip`](dist/mp-imagen-descripcion-1.5.1.zip) |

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

Logos de plugin existentes (PNG de 512, 256 y 128 px): [mp Slider](marca/mp-slider-logo.png), [mp Tabla de Precios](marca/mp-tabla-de-precios-logo.png), [mp Categorías](marca/mp-categorias-logo.png), [mp Equipo](marca/mp-equipo-logo.png), [mp Imagen Descripción](marca/mp-imagen-descripcion-logo.png) y [AcuiSuite](marca/acuisuite-logo.svg). mp-Chat AcuiSoft aún no tiene logo propio (usa el de la familia). Los plugins con el kit de `herramientas/familia/` toman su logo de `marca/` al ejecutar `aplicar.py`. Cada plugin copia los archivos que usa a su propia carpeta (por ejemplo `assets/images/`), porque se instala por separado.

## Actualizaciones automáticas

Estándar para todos los plugins de este repositorio:

- Buscan versiones nuevas aquí solos, al abrir el escritorio, Plugins, Actualizaciones o su panel (como máximo cada 15 minutos). También tienen el botón «Buscar actualizaciones ahora».
- Se actualizan con un clic dentro de su panel, sin salir a otras pantallas.
- Tienen el interruptor «Actualizar automáticamente» (actualizaciones automáticas de WordPress).
- Su menú en el escritorio muestra el globo naranja de WordPress (como «Plugins 1») cuando hay una versión nueva.

Para publicar una versión nueva: sube el número en `Version:` de `mp-slider/mp-slider.php` (y en `MP_SLIDER_VERSION`), añade la entrada en el Changelog de `readme.txt` y sube `dist/mp-slider-{versión}.zip`, todo en el mismo commit en `main`. Conserva en `dist/` los paquetes de las 3 últimas versiones (no borres el anterior), para que un aviso de actualización antiguo siempre encuentre su archivo.

### Kit común de la familia

Los plugins mp Tabla de Precios, mp Categorías, mp-Chat AcuiSoft, mp Equipo y mp Imagen Descripción comparten el kit de `herramientas/familia/` (créditos con el logo de la familia AG + WordPress, actualizador desde GitHub, panel en pestañas, globo en el menú). Cada plugin lleva su copia en `includes/familia.php` y `assets/familia/`, con su propio prefijo de clase para que convivan en el mismo sitio.

- Para cambiar el kit: edita `herramientas/familia/` y ejecuta `python3 herramientas/familia/aplicar.py`.
- Para publicar una versión: sube `Version:` y la constante de versión del archivo principal, añade la entrada en el Changelog/Cambios de `readme.txt` y ejecuta `python3 herramientas/empaquetar-plugin.py <carpeta> <nombre-del-zip>` (por ejemplo `mi-equipo mp-equipo`). El script crea `dist/<nombre>-<versión>.zip` y conserva solo los 3 últimos de ese plugin. Sube todo en el mismo commit en `main`.
- La carpeta del repositorio es la misma carpeta con la que está instalado el plugin en WordPress (`mi-servicios` y `mi-equipo` conservan su nombre original para que WordPress los reconozca como el mismo plugin).

## AcuiSuite

> **Mudanza (1.5.96):** AcuiSuite ahora vive en su propio repositorio privado **`Agroguajira/acuisuite`**. Esta carpeta queda de respaldo hasta que el sitio tenga el token de lectura (Panel › Sistema › Actualizaciones › Repositorio de AcuiSuite); después se quita de aquí y este repositorio queda solo con los plugins de WordPress. Mientras tanto, cada versión se publica en los dos.

AcuiSuite no es un plugin: es una aplicación web con su propio servidor (PHP + MySQL). Se actualiza igual que los plugins, desde su **Panel › Sistema › Actualizaciones** (solo el dueño de la plataforma):

- Busca sola la versión nueva cada 15 minutos (al abrir el panel y cuando cualquier navegador, computador o la app de Android pregunta la versión) y avisa con «Sistema (1)». También tiene «Buscar actualizaciones ahora».
- «Actualizar ahora» descarga `dist/acuisuite-{versión}.zip`, revisa la huella de cada archivo, guarda copia de lo que cambia, instala y comprueba que el servidor responde; si falla, vuelve solo a la versión anterior. Nunca toca `api/config.php`, `api/respaldos/` ni la carpeta de archivos.
- Interruptor «Actualizar automáticamente» y botón «Volver a la versión anterior».
- Globo rojo con «1» (como «Plugins 1» de WordPress) en el botón de perfil del dueño, en su menú «Actualizaciones» y en las pestañas Sistema y Actualizaciones del panel.
- Descarga por raw.githubusercontent.com y, si falla, por la API de GitHub; si la versión anunciada ya no está, vuelve a consultar y baja la última publicada.
- Los equipos abiertos notan la versión nueva del servidor en pocos minutos y cargan los archivos nuevos (la app de Android limpia su caché).

Para publicar una versión nueva: sube el número en `AV_VERSION` de `acuisuite/api/index.php` y en los `?v=` de los archivos, añade la entrada en `acuisuite/novedades.json`, ejecuta `python3 herramientas/empaquetar-acuisuite.py` y sube todo (incluido el `.zip` de `dist/`) en el mismo commit en `main`. Conserva en `dist/` los paquetes de las 3 últimas versiones (no borres el anterior).

**Informe de avances y pendientes:** [`informes/AcuiSuite-avances-2026-12-21-v1.5.113.md`](informes/AcuiSuite-avances-2026-12-21-v1.5.113.md) · **Reglas de trabajo y diseño:** [`informes/reglas-de-trabajo.md`](informes/reglas-de-trabajo.md). En cada versión nueva se crea uno con fecha y versión en el nombre (`informes/AcuiSuite-avances-AAAA-MM-DD-vX.Y.Z.md`), en el mismo commit (qué se hizo, qué falta y qué sigue), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos.

Instalación manual: descomprime el `.zip` dentro de la carpeta de AcuiSuite del servidor (los archivos van en la raíz; `config.php` y los datos se conservan).
