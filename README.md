# Plugins WordPress · Agroindustriales de la Guajira

Plugins para WordPress y Elementor desarrollados por **Agroindustriales de la Guajira**.

| Plugin | Versión | Carpeta | Instalable |
|---|---|---|---|
| mp Slider (slider para Elementor con múltiples efectos y panel de configuración) | 1.9.7 | [`mp-slider/`](mp-slider/) | [`dist/mp-slider-1.9.7.zip`](dist/mp-slider-1.9.7.zip) |
| mp Tabla de Precios (tablas de precios para Elementor con periodos mensual, semestral y anual, formulario de prueba gratis y pago con QR Bre-B) | 1.12.0 | [`mp-tabla-de-precios/`](mp-tabla-de-precios/) | [`dist/mp-tabla-de-precios-1.12.0.zip`](dist/mp-tabla-de-precios-1.12.0.zip) |
| mp Categorías (tarjetas de categorías para Elementor con imagen al pasar el cursor) | 1.1.5 | [`mi-servicios/`](mi-servicios/) | [`dist/mp-categorias-1.1.5.zip`](dist/mp-categorias-1.1.5.zip) |
| mp-Chat AcuiSoft (AcuiBoot, el chat de AcuiSoft Fish y AcuiSuite para WordPress) | 2.3.5 | [`mp-chat/`](mp-chat/) | [`dist/mp-chat-acuisoft-2.3.5.zip`](dist/mp-chat-acuisoft-2.3.5.zip) |
| mp Equipo (miembros del equipo con shortcode `[equipo]` y widget de Elementor) | 1.7.5 | [`mi-equipo/`](mi-equipo/) | [`dist/mp-equipo-1.7.5.zip`](dist/mp-equipo-1.7.5.zip) |
| mp Imagen Descripción (imágenes con título y descripción para Elementor: mosaico, cuadrícula, carrusel…) | 1.5.5 | [`mp-imagen-descripcion/`](mp-imagen-descripcion/) | [`dist/mp-imagen-descripcion-1.5.5.zip`](dist/mp-imagen-descripcion-1.5.5.zip) |
| mp Landing (página de presentación para Elementor: espacio para banner, soluciones, tabla de diferencias, ecosistema y beneficios) | 1.2.0 | [`mp-landing/`](mp-landing/) | [`dist/mp-landing-1.2.0.zip`](dist/mp-landing-1.2.0.zip) |
| mp Landing AcuiSuite (página de presentación de AcuiSuite para Elementor: portada, herramientas, para quién es, cómo empezar y prueba gratis) | 1.0.0 | [`mp-landing-acuisuite/`](mp-landing-acuisuite/) | [`dist/mp-landing-acuisuite-1.0.0.zip`](dist/mp-landing-acuisuite-1.0.0.zip) |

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

Logos de plugin existentes (PNG de 512, 256 y 128 px): [mp Slider](marca/mp-slider-logo.png), [mp Tabla de Precios](marca/mp-tabla-de-precios-logo.png), [mp Categorías](marca/mp-categorias-logo.png), [mp Equipo](marca/mp-equipo-logo.png), [mp Imagen Descripción](marca/mp-imagen-descripcion-logo.png), [mp Landing](marca/mp-landing-logo.png), [mp Landing AcuiSuite](marca/mp-landing-acuisuite-logo.png) y [AcuiSuite](marca/acuisuite-logo.svg). mp-Chat AcuiSoft aún no tiene logo propio (usa el de la familia). Logo general de la familia de plugins (con el texto «Plugins para WordPress»): [`plugins-ag-wordpress.png`](marca/plugins-ag-wordpress.png) (512, 256 y 128 px). En la barra lateral se usa solo la silueta AG (`ag-menu.svg`), porque a 20 px el texto no se lee. Los plugins con el kit de `herramientas/familia/` toman su logo de `marca/` al ejecutar `aplicar.py`. Cada plugin copia los archivos que usa a su propia carpeta (por ejemplo `assets/images/`), porque se instala por separado.

## Actualizaciones automáticas

Estándar para todos los plugins de este repositorio:

- Buscan versiones nuevas aquí solos, al abrir el escritorio, Plugins, Actualizaciones o su panel (como máximo cada 15 minutos). También tienen el botón «Buscar actualizaciones ahora».
- Se actualizan con un clic dentro de su panel, sin salir a otras pantallas.
- Tienen el interruptor «Actualizar automáticamente» (actualizaciones automáticas de WordPress).
- Todos se agrupan en un solo elemento de la barra lateral, **Plugins AG** (ícono: logo AG completo en blanco), con cada plugin como submenú y una página Inicio que los lista. Cada submenú muestra el globo naranja de WordPress (como «Plugins 1») cuando hay una versión nueva, y «Plugins AG» muestra el total. El menú común está en `herramientas/familia/familia-menu.php` (lo crea el primer plugin de la familia que carga; las direcciones `admin.php?page=…` de cada panel no cambian).

Para publicar una versión nueva: sube el número en `Version:` de `mp-slider/mp-slider.php` (y en `MP_SLIDER_VERSION`), añade la entrada en el Changelog de `readme.txt` y sube `dist/mp-slider-{versión}.zip`, todo en el mismo commit en `main`. Conserva en `dist/` los paquetes de las 3 últimas versiones (no borres el anterior), para que un aviso de actualización antiguo siempre encuentre su archivo.

### Kit común de la familia

Los plugins mp Tabla de Precios, mp Categorías, mp-Chat AcuiSoft, mp Equipo, mp Imagen Descripción, mp Landing y mp Landing AcuiSuite comparten el kit de `herramientas/familia/` (créditos con el logo de la familia AG + WordPress, actualizador desde GitHub, panel en pestañas, globo en el menú). Cada plugin lleva su copia en `includes/familia.php` y `assets/familia/`, con su propio prefijo de clase para que convivan en el mismo sitio.

- Para cambiar el kit: edita `herramientas/familia/` y ejecuta `python3 herramientas/familia/aplicar.py`.
- Para publicar una versión: sube `Version:` y la constante de versión del archivo principal, añade la entrada en el Changelog/Cambios de `readme.txt` y ejecuta `python3 herramientas/empaquetar-plugin.py <carpeta> <nombre-del-zip>` (por ejemplo `mi-equipo mp-equipo`). El script crea `dist/<nombre>-<versión>.zip` y conserva solo los 3 últimos de ese plugin. Sube todo en el mismo commit en `main`.
- La carpeta del repositorio es la misma carpeta con la que está instalado el plugin en WordPress (`mi-servicios` y `mi-equipo` conservan su nombre original para que WordPress los reconozca como el mismo plugin).

## AcuiSuite

AcuiSuite no es un plugin de la web: su código, sus versiones y sus informes están en el repositorio privado **`Agroguajira/acuisuite`**. Este repositorio guarda solo los plugins de la web.
