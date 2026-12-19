# AcuiSuite · Informe de avances y pendientes

**Última actualización:** 19 de diciembre de 2026 · **Versión revisada:** 1.5.95 (zip entregado por el usuario)

> Este archivo vive en `informes/AcuiSuite-avances.md` del repositorio `Agroguajira/wordpress` (fuera de `acuisuite/`, para que no se publique en el sitio).
>
> Regla: en cada entrega de una versión nueva se actualiza este informe (qué se hizo, qué está pendiente, qué hacer a continuación), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos.

## 1. Cómo se publica hoy

- **Código fuente:** repositorio `Agroguajira/wordpress`, carpeta `acuisuite/` (los archivos van en la raíz del sitio, sin carpeta `acui/`).
- **Paquete:** `dist/acuisuite-{versión}.zip` (se generan con `python3 herramientas/empaquetar-acuisuite.py`; se conservan los 3 últimos).
- **Publicar una versión:** subir `AV_VERSION` en `acuisuite/api/index.php` y los `?v=` de los archivos, agregar la entrada en `acuisuite/novedades.json`, empaquetar y subir todo en el mismo commit a `main`.
- **Instalación en Hostinger:** ya no hace falta subir el zip a mano. Desde **Panel › Sistema › Actualizaciones** (solo el dueño) el sitio busca la versión nueva en `main` cada 15 minutos, la instala con un clic (o sola, con «Actualizar automáticamente»), revisa la huella de cada archivo (`acuisuite.json`) y vuelve sola a la versión anterior si algo falla. Nunca toca `api/config.php`, `api/respaldos/` ni `api/archivos/`.
- **App de Android:** repositorio `Agroguajira/acuisuite-android` (GitHub Actions publica el APK). Última APK: **1.5.56, versionCode 24** (`descargas/app.json`). Desde la 1.5.61 la suite muestra un solo número de versión.

## 2. Estado del repositorio (19 dic)

| Qué | Estado |
|---|---|
| `main` | AcuiSuite **1.5.94** (logo de la familia AG) + 5 plugins de la familia AG (PR 3 y PR 4) |
| **PR 2 · AcuiSuite 1.5.95** (globo rojo de actualización, descargas con respaldo por la API de GitHub) | Choque del `README.md` resuelto el 19 dic (se unió `main` al PR, sin cambios en `acuisuite/`, así que el zip 1.5.95 sigue válido). **Falta unirlo a `main`**; hasta entonces el Panel de Hostinger ofrece la 1.5.94. |
| Zip 1.5.95 entregado | Igual al PR 2 (el zip trae además `acuisuite.json`, que genera el empaquetador). |

## 3. Avances desde la 1.5.56 (resumen de novedades.json)

- **1.5.57–1.5.58:** Mensajes dentro de la suite (campana) y Panel › Mensajes; encabezado nuevo (Herramientas, Nube, Refrescar, Mensajes, Sugerencias, Tema y Perfil al final, con Manual y Ajustes dentro del perfil); Panel › Clientes con fichas por granja/estanques/informes; nueva cuenta en una sola ficha; unidad Jornal.
- **1.5.59–1.5.62:** degradados solo en tarjetas de clientes/equipo; notificaciones push; mensajes leídos se borran a los 7 días; coordenadas de la finca (GPS) que pasan a Visita; Proyección empieza vacía; un solo número de versión; permiso «Acceso total (socio)»; standby y Papelera de clientes.
- **1.5.63–1.5.68:** Seguimiento de Agua rediseñado; recuperar usuario/contraseña por correo; tipo, material, m³ y foto de cada estanque en todas las herramientas; un informe de Visita por estanque; etapa del cultivo automática por fecha de siembra; especie y cantidad sembrada por estanque; el cliente se abre dentro del Panel.
- **1.5.69–1.5.74:** pegar filas de Excel o una foto/pantallazo (OCR) para crear ítems del presupuesto; **Cronograma de inversión** (antes Gantt) en pantalla, PDF y Excel; botón único Exportar; niveles Administrador/Operador/Técnico/Empleado; presupuestos guardados por Tipo de proyecto con color y filtro; varias personas editando el mismo presupuesto a la vez, con historial.
- **1.5.75–1.5.80:** sembrar, cosechar y finalizar siembras con historial por estanque; «Mi granja» para el dueño; vistas cuadrícula/lista/tabla; no cosechar más peces de los que hay; Agua exporta PDF/Excel con gráfica por medidor; valor del alevino en Proyección que pasa al Presupuesto; nueva imagen de entrada.
- **1.5.81–1.5.91:** **AcuiBoot** (chat de la página de inicio): 168 respuestas, hablar con un asesor, registro de interesados, mapa, respuestas desde **Telegram**, asesor de ventas; planes con fecha (48 h para renovar sin borrar datos); tres puntos por estanque y registro de mortalidad; un solo total de estanques para Proyección y Presupuesto.
- **1.5.92:** la herramienta **Agua ahora se llama Monitoreo**.
- **1.5.93:** actualización automática desde el repositorio (Panel › Sistema › Actualizaciones).
- **1.5.94:** logo de la familia de aplicativos de Agroindustriales de la Guajira en los créditos.
- **1.5.95:** globo rojo de actualización en el menú y descargas más seguras (PR 2, aún sin unir).

## 4. Pendientes

**Para publicar ya**
1. Unir el PR 2 a `main` (el conflicto ya está resuelto), para que el Panel ofrezca la 1.5.95.

**De la lista del usuario (14 dic), estado por confirmar en el sitio**
2. (A) Convertir los clientes de Visita en cuentas propias: hoy existe «Crearle su cuenta» en el Panel. Falta confirmar si se lleva sus informes, fotos, firmas y registros de Monitoreo (la propuesta 1.5.57 era Copiar o Mover, con «Enviarle lo nuevo») y si detecta clientes duplicados por documento, correo o teléfono para unirlos en vez de crear otra cuenta.
3. (B) Quitar la imagen de tilapia roja del encabezado del inicio (no la encontré en el código de la 1.5.95; confirmar en pantalla).
4. (D/17) App de computador (Brave) sin los íconos del navegador: el manifiesto ya usa `window-controls-overlay`; el usuario debe activarlo una vez con la flecha de la barra de título. Confirmar si ya se ve bien.
5. (E/G) Un cliente de Visita que no salía en el Panel y la lista que solo se refrescaba con F5: confirmar que quedó resuelto.
6. (H) Registro de actividades con Vista previa en PDF para enviarlo al cliente: no confirmado.
7. App de Android: sigue en 1.5.56 (versionCode 24). Decidir si se saca una APK nueva (por ejemplo, para que la app muestre el globo de actualización o el nombre Monitoreo) y la publicación en Play Store.

**Recomendaciones**
8. El repositorio `Agroguajira/wordpress` es **público**: cualquiera puede ver el código del servidor de AcuiSuite (no tiene `config.php` ni claves, revisado). El actualizador del Panel descarga de `raw.githubusercontent.com` sin clave, así que si se vuelve privado hay que darle al Panel un token de solo lectura de GitHub en `config.php`.
9. Guardar en `dist/` solo los 3 últimos zips (ya lo hace el empaquetador).

## 5. Qué hacer a continuación

1. Unir el PR 2 (1.5.95) y actualizar desde Panel › Sistema › Actualizaciones.
2. Revisar en el sitio los puntos 2 a 6 y decir cuáles siguen pendientes.
3. En cada versión nueva: actualizar este informe en el mismo commit.
