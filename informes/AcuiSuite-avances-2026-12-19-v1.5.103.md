# AcuiSuite · Informe de avances y pendientes

**Última actualización:** 19 de diciembre de 2026 · **Versión actual:** 1.5.103

> Regla del usuario: en cada entrega se crea un informe nuevo con fecha y versión en el nombre (`informes/AcuiSuite-avances-AAAA-MM-DD-vX.Y.Z.md`), copiando el anterior y actualizándolo en el mismo commit; los anteriores se conservan (qué se actualizó, qué falta y qué sigue), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos. Antes de empezar cualquier trabajo, lee este informe y las reglas de [`reglas-de-trabajo.md`](reglas-de-trabajo.md).

## 0. Qué se actualizó y qué falta (lee esto primero)

**Se actualizó en la 1.5.103** (el usuario dijo «Programa», vio la vista previa y dijo «Publica»):

| Qué | Estado |
|---|---|
| Gráficas: con «Comparar por» Día, Semana o Mes, los estanques con un solo periodo muestran cada toma (`agruparSeg`, `SEG.unPer`) | ✅ hecho |
| Al pasar el cursor, cada punto dice fecha, hora y si vino de Visita (`cuandoTip`) | ✅ hecho |
| Lenguaje sencillo (regla del usuario): cuadro «¿Qué hicimos?», «Lo que pasó en el día» y aviso de tomas que faltan (`tomasRes`), en pantalla (`.qh3`) y PDF (`qBox`). No se quitó ninguna gráfica | ✅ hecho |
| PDF: Datos generales con Tomas y Meta, «· N tomas» en la línea del encabezado, tabla «Tomas del día» junto al detalle del estanque (`tDia`), fecha y hora en «Todos los muestreos», hojas sin medio vacío | ✅ hecho |
| Regla nueva en `reglas-de-trabajo.md`: informes fáciles de entender para productores con poca escolaridad | ✅ hecho |

**Le toca al usuario:**
1. Unir el PR de la 1.5.103 en `Agroguajira/wordpress`. El sitio la encuentra en 15 minutos (o «Buscar ahora» en Panel › Sistema › Actualizaciones); recomendado activar «Actualizar automáticamente».
2. Pegar el token de solo lectura de `Agroguajira/acuisuite` en Panel › Sistema › Actualizaciones › Repositorio de AcuiSuite (pasos en la 1.5.96).

**Falta (pendiente):**
- Opcional (ofrecido): tabla «Tomas del día en Monitoreo» en el PDF de Visita.
- Propuesta del usuario (sin vista previa todavía): un registro por estanque y día con pestañas Toma 1 · Toma 2 · Toma 3 · + Otra toma en Evaluar; «+ Toma» pasaría a «Abrir registro del día».
- El usuario guardó el 19 dic con el fallo una toma sobre el informe de Visita de La Poderosa, Estanque 1 (18/12). Si cambió valores, los anteriores están en la copia automática del sitio del 19 dic.
- Actualizaciones (decisión del usuario, 19 dic 19:37): se queda como está (revisión cada 15 minutos). Los productores no hacen nada: sus equipos se actualizan solos al abrir el inicio. Propuestas en espera, sin programar: «Actualizar automáticamente» activada por defecto y ventana para el dueño solo si la instalación falla.
- Camarón en las demás herramientas (Presupuesto y Proyección, Feed, Volumen…): para después, según el usuario.
- Los rangos propios del usuario («Mis rangos» de Visita) no se aplican a Camarón; si los quiere editar, hay que agregarlo.
- Monitoreo › Seguimiento: «Exportar / Vista previa» (pedido del 19 dic, 16:01); posiblemente resuelto con la barra de la 1.5.98, por confirmar.
- Quitar `acuisuite/` y sus zips del repositorio `wordpress` cuando el sitio lea del repositorio nuevo.
- Con los 9 parámetros de camarón en 4 columnas, Salinidad queda sola en la última fila (revisar con el usuario si se ajusta).
- Ícono propio para Flóculos (si se vuelve a usar).
- Los puntos de la sección 4.

**Hecho en la 1.5.102:** «+ Toma» en el día de la fila; Visita sigue la especie de la siembra y muestra el nombre científico.

**Hecho en la 1.5.101:** «+ Toma» abre vacío y guarda una toma nueva, sin cambiar la anterior ni el informe de Visita.

**Hecho en la 1.5.100:** Camarón automático en Monitoreo y Visita, estanques con camarones y postlarvas, fichas anchas en Visita, periodo en el PDF de seguimiento.

**Hecho en la 1.5.99:** Camarón en Monitoreo y Visita, parámetro H₂S, meta de 3 tomas al día.

**Hecho en la 1.5.98:** barra de Monitoreo (Guardar, Nuevo, Exportar), filtro de fechas, tomas por día, fichas nuevas en el reporte, CE y Salinidad opcionales con sus íconos.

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
- **1.5.98:** barra de Monitoreo, filtro de fechas, tomas por día, fichas nuevas en el reporte.
- **1.5.99:** Camarón, H₂S, «N de 3 tomas».
- **1.5.100:** camarón automático, estanques con camarones, periodo en el PDF.
- **1.5.101:** arreglo de «+ Toma».
- **1.5.102:** toma en el día de la fila, especie de la siembra en Visita, nombre científico.
- **1.5.103:** ver la sección 0.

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
