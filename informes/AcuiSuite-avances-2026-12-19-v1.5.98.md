# AcuiSuite · Informe de avances y pendientes

**Última actualización:** 19 de diciembre de 2026 · **Versión actual:** 1.5.98

> Regla del usuario: en cada entrega se crea un informe nuevo con fecha y versión en el nombre (`informes/AcuiSuite-avances-AAAA-MM-DD-vX.Y.Z.md`), copiando el anterior y actualizándolo en el mismo commit; los anteriores se conservan (qué se actualizó, qué falta y qué sigue), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos. Antes de empezar cualquier trabajo, lee este informe y las reglas de [`reglas-de-trabajo.md`](reglas-de-trabajo.md).

## 0. Qué se actualizó y qué falta (lee esto primero)

**Se actualizó en la 1.5.98** (el usuario aprobó la vista previa y dijo «Publica»):

| Qué | Estado |
|---|---|
| Monitoreo: barra fija abajo con **Guardar, Nuevo y Exportar**, igual a la de Visita (se quitaron los botones viejos de Nuevo/Guardar/Exportar) | ✅ hecho |
| Seguimiento: **filtro de fechas** Todo / Hoy / 7 días / 30 días / Desde–Hasta, aplicado a pantalla, PDF y Excel; con un solo día las gráficas muestran horas | ✅ hecho |
| **Tomas por día**: cada toma es su propio registro con hora; «Muestreos guardados» agrupa por día y estanque sin límite de tomas; al abrir el día, tabla por hora con Promedio, Mín. y Máx.; «+ Toma» / «+ Agregar toma de este día» copia cliente, granja, estanque y etapa | ✅ hecho |
| Íconos de acción de la tabla de muestreos alineados | ✅ hecho |
| Reporte «en detalle» con las **fichas nuevas** (5 por fila en pantalla y PDF horizontal, 3 en vertical), observación y «Toma del…» en negrita | ✅ hecho |
| **CE y Salinidad** con los íconos del usuario y **opcionales** en Monitoreo («+ Agregar», como Secchi; decisión del usuario en la tarjeta). Lo guardado no se borra | ✅ hecho |

**Le toca al usuario:**
1. Unir el PR de la 1.5.98 en `Agroguajira/wordpress` e instalarla desde Panel › Sistema › Actualizaciones.
2. Pegar el token de solo lectura de `Agroguajira/acuisuite` en Panel › Sistema › Actualizaciones › Repositorio de AcuiSuite (pasos en la 1.5.96).

**Falta (pendiente):**
- **Nueva especie Camarón** (pedido del 19 dic, 19:23): ícono `icono-camaron.webp`, rangos del PDF «parametros_calidad_agua_camaron.pdf» y parámetro nuevo **Sulfuro (H2S)** con su ícono. Primero vista previa; programar solo con «Programa». Archivos en los archivos del proyecto `acuisuite/camaron/` e `acuisuite/iconos-usuario/sulfuro.webp`.
- Monitoreo › Seguimiento: «Exportar / Vista previa» (pedido del 19 dic, 16:01); posiblemente resuelto con la barra nueva, por confirmar.
- Quitar `acuisuite/` y sus zips del repositorio `wordpress` cuando el sitio lea del repositorio nuevo.
- Ícono propio para Flóculos (si se vuelve a usar).
- Los puntos de la sección 4.

**Hecho en la 1.5.97:** fichas en 4 columnas (3 en tableta horizontal), íconos centrados, Visita con los parámetros del usuario, Secchi opcional, secciones plegables en Actualizaciones.

**Hecho en la 1.5.96:** créditos con logo de Agroguajira, Seguimiento por toma/día/semana/mes, AcuiBoot solo de los software, AcuiSoft Fish vs AcuiSuite, fichas con íconos, limpiar archivos sin uso, volver a una versión, repositorio propio `Agroguajira/acuisuite`.

## 1. Cómo se publica

- **Código fuente:** repositorio privado `Agroguajira/acuisuite`, carpeta `acuisuite/` (los archivos van en la raíz del sitio). Hasta que el usuario pegue el token, `Agroguajira/wordpress` tiene una copia igual de respaldo: publica en los dos.
- **Publicar una versión:** subir `AV_VERSION` en `acuisuite/api/index.php` y los `?v=` de los archivos (y `VERSION` de `sw.js`), agregar la entrada en `acuisuite/novedades.json`, actualizar el manual (`acuisuite/comun/manual/`), ejecutar `python3 herramientas/empaquetar-acuisuite.py`, dejar en `dist/` solo los 3 últimos zips, actualizar este informe y subir todo en un commit a `main`. La acción de GitHub crea el *release* con el zip.
- **Instalación en Hostinger:** Panel › Sistema › Actualizaciones (solo el dueño). Busca la versión nueva cada 15 minutos, revisa la huella de cada archivo (`acuisuite.json`), guarda copia, instala y vuelve sola a la anterior si algo falla. Nunca toca `api/config.php`, `api/respaldos/` ni `api/archivos/`. Con token lee `Agroguajira/acuisuite`; sin token, `Agroguajira/wordpress`.
- **App de Android:** repositorio `Agroguajira/acuisuite-android`. Última APK: **1.5.56, versionCode 24**.

## 2. Historial reciente

- **1.5.57–1.5.91:** mensajes, encabezado nuevo, clientes con fichas, Seguimiento rediseñado, informes por estanque, presupuesto con OCR y cronograma, siembras y cosechas, AcuiBoot con Telegram, planes con fecha.
- **1.5.92:** Agua pasa a llamarse **Monitoreo**. **1.5.93:** actualización automática desde el repositorio. **1.5.94:** logo de la familia AG. **1.5.95:** globo rojo de actualización.
- **1.5.96:** fichas con íconos, Seguimiento por periodo, AcuiBoot, limpieza y versiones en el Panel, repositorio propio.
- **1.5.97:** fichas en 4 columnas, Visita con los íconos del usuario, Secchi opcional.
- **1.5.98:** ver la sección 0.

## 3. Datos técnicos útiles

- Cuadros de parámetros: `acuisuite/comun/fichas.js` (`window.acuiFicha`: `icono`, `img`, `barra`, `orden`, `ver`, `quitar`, `agregar`; opcionales en `EXTRA`, preferencia `localStorage['acuisuite:fichaExtra:<k>']`, evento `acuiFichaExtra`), íconos en `acuisuite/iconos/parametros/*.webp`.
- Seguimiento por periodo: `agruparSeg()` en `acuiagua/app.html`, preferencia en `localStorage['acuiagua:per']`. Filtro de fechas: `SEG.desde/hasta`, `rangoSeg()`. Tomas por día: `diasSeg()`, `filaDia()` (fila abierta = clase `diaAb`; no usar la clase `ab`, `inicio.js` la usa para los botones del encabezado). Fichas del reporte: `fichaSVG()`.
- AcuiBoot: `api/bot.php` (`botDelTema`, `BOT_FUERA`) y respuestas en `api/preguntas.txt`.
- Actualizador: `api/actualizar.php` (`actRepo`, `actToken`, `actVersiones`, `actPurgaLista`, `actPurga`, `actPurgaDeshace`). El token se guarda en `meta.actToken` o en `$CFG['actualizar_token']` y nunca se envía al navegador.

## 4. Pendientes anteriores (por confirmar en el sitio)

2. (A) Convertir los clientes de Visita en cuentas propias con sus informes, fotos y firmas (Copiar o Mover) y detectar duplicados.
3. (B) Quitar la imagen de tilapia roja del encabezado del inicio (no está en el código; confirmar en pantalla).
4. (D) App de computador sin los íconos del navegador (activar una vez la flecha de la barra de título).
5. (E/G) Cliente de Visita que no salía en el Panel y lista que solo se refrescaba con F5.
6. (H) Registro de actividades con Vista previa en PDF.
7. App de Android sigue en 1.5.56: decidir APK nueva y Play Store.

## 5. Qué hacer a continuación

1. Instalar la 1.5.96 y pegar el token (sección 0).
2. Quitar AcuiSuite del repositorio `wordpress` cuando el Panel diga que lee de `Agroguajira/acuisuite`.
3. Revisar los puntos de la sección 4 y decir cuáles siguen.
