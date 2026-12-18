# Plugins WordPress · Agroindustriales de la Guajira

Plugins para WordPress y Elementor desarrollados por **Agroindustriales de la Guajira**.

| Plugin | Versión | Carpeta | Instalable |
|---|---|---|---|
| mp Slider (slider para Elementor con múltiples efectos y panel de configuración) | 1.6.0 | [`mp-slider/`](mp-slider/) | [`dist/mp-slider-1.6.0.zip`](dist/mp-slider-1.6.0.zip) |

## Instalar un plugin

1. Descarga el `.zip` de la carpeta `dist/`.
2. En WordPress: **Plugins › Añadir nuevo › Subir plugin**, elige el `.zip` y actívalo.

---

© 2026 · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados

## Actualizaciones automáticas

Estándar para todos los plugins de este repositorio:

- Buscan versiones nuevas aquí solos, al abrir el escritorio, Plugins, Actualizaciones o su panel (como máximo cada 15 minutos). También tienen el botón «Buscar actualizaciones ahora».
- Se actualizan con un clic dentro de su panel, sin salir a otras pantallas.
- Tienen el interruptor «Actualizar automáticamente» (actualizaciones automáticas de WordPress).

Para publicar una versión nueva: sube el número en `Version:` de `mp-slider/mp-slider.php` (y en `MP_SLIDER_VERSION`), añade la entrada en el Changelog de `readme.txt` y sube `dist/mp-slider-{versión}.zip`, todo en el mismo commit en `main`.
