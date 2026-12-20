# AcuiSuite · Informe de avances y pendientes

**Última actualización:** 20 de diciembre de 2026 · **Versión actual:** 1.5.106

> Regla del usuario: en cada entrega se crea un informe nuevo con fecha y versión en el nombre (`informes/AcuiSuite-avances-AAAA-MM-DD-vX.Y.Z.md`), copiando el anterior y actualizándolo en el mismo commit; los anteriores se conservan (qué se actualizó, qué falta y qué sigue), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos. Antes de empezar cualquier trabajo, lee este informe y las reglas de [`reglas-de-trabajo.md`](reglas-de-trabajo.md).

## 0. Qué se actualizó y qué falta (lee esto primero)

**Se actualizó en la 1.5.106** (el usuario dijo «Quítalo entonces», «La primera» y «programa con 6 meses también»):

| Qué | Estado |
|---|---|
| Se quitó el plan de 1 mes: Estándar, Premium y Profesional son de 6 meses o 1 año (`api/planes.php` DURACIONES, Panel, tarifas de AcuiBoot). Las cuentas de 1 mes conservan su fecha | ✅ hecho |
| Plan vencido: 48 h de uso completo → 5 días de solo ver (`OBS_DIAS`) → cuenta **cerrada** (no entra, mensaje `planCerradoTx`, datos guardados; al renovar vuelve). Igual para cuentas de AcuiSuite y de AcuiSoft Fish | ✅ hecho |
| Advertencias en la franja de arriba (`inicio.js` `planAviso`): 7 días antes, 48 horas, 5 días de solo ver con fecha y hora del cierre, último día (pedido «con advertencia») | ✅ hecho |
| Recibir suscripciones de AcuiSoft Fish (`api/fish.php`, acción `fishAviso` firmada con HMAC `X-AcuiSuite-Firma`, clave en meta `fishClave`): crea/actualiza la cuenta por `datos.fishId` o correo, plan Estándar/Premium + extras, 6 meses o 1 año, vence = `f_proximopago` 23:59 Bogotá, Prueba → Demo, usuarios con el mismo correo y hash bcrypt (sha256 viejo se pasa a bcrypt al entrar) | ✅ hecho y probado con MariaDB local |
| Avisos al dueño y socios: «Nueva suscripción de AcuiSoft Fish», «Renovó su suscripción…», «Llegaron N suscripciones…» (campana, notificación y correo) | ✅ hecho |
| Panel › Gestión de usuarios › **AcuiSoft Fish**: lista de cuentas, clave de conexión (se ve una vez), apagar la conexión. Las cuentas Fish no salen en Clientes | ✅ hecho |
| Cuentas Fish: cambiar u olvidar contraseña se hace en AcuiSoft Fish (`api/clave.php`). No son «Granjas que asesoro» (`acuiMio.fish` ya no marca nada en Visita/Monitoreo) | ✅ hecho |
| Paquete para el desarrollador de AcuiSoft Fish: `acuisuite_aviso.php`, `acuisuite_traslado.php` y `LEEME-desarrollador.md` (en archivos del proyecto `acuisuite/acuisoft-fish-conexion/`). Probado contra la base de prueba de Fish | ✅ hecho |
| Manual (Panel: «Cuentas que llegan de AcuiSoft Fish», planes; común: preguntas), AcuiBoot y novedades | ✅ hecho |

**Le toca al usuario:**
1. 👤 Unir el PR de la 1.5.106 en `Agroguajira/wordpress`.
2. 👤 Crear la clave en Panel › Gestión de usuarios › AcuiSoft Fish y dársela al desarrollador de AcuiSoft Fish con el paquete.
3. 👤 Definir si con 6 meses de AcuiSoft Fish va AcuiSuite de obsequio (hoy el obsequio es solo con 1 año; la cuenta de 6 meses entra igual con su plan).
4. 👤 Cambiar la clave de la base de datos de AcuiSoft Fish (el zip la traía escrita).
5. 👤 Probar en la tablet que el Modo sin internet llegue al 100 %.
6. 👤 Decidir si en Presupuesto los ítems de ejemplo sin cantidad ni precio deben bloquear la descarga (hoy sí).
7. 👤 Pegar el token de solo lectura de `Agroguajira/acuisuite` en Panel › Sistema › Actualizaciones.

**Falta (pendiente):**
- ⬜ Advertencias del plan también por campana y correo al cliente (vence en 7 días, venció, solo ver, se cierra mañana) y aviso al dueño cuando una cuenta se cierra.
- ⬜ Panel › Mi granja: fichas «Mis granjas» y «Granjas que asesoro» con ícono y descripción (incluye las que creó el socio, con «Creada por…»); «+ Agregar otra granja» pregunta de quién es.
- ⬜ Dibujo del estanque: tocar A, H1 o H2 abre un cuadrito para escribir la medida.
- ⬜ Restringir herramientas de la suite para cuentas Fish de 6 meses, si el usuario lo decide.
- ⬜ Separar Mis granjas / Granjas que asesoro también en el Panel, en los informes y en el selector de cliente de Monitoreo › Evaluar.
- Opcional (ofrecido): tabla «Tomas del día en Monitoreo» en el PDF de Visita.
- Propuesta del usuario (sin vista previa todavía): un registro por estanque y día con pestañas Toma 1 · Toma 2 · Toma 3 · + Otra toma en Evaluar.
- Camarón en las demás herramientas (Presupuesto y Proyección, Feed, Volumen…): para después.
- Los rangos propios del usuario («Mis rangos» de Visita) no se aplican a Camarón.
- Quitar `acuisuite/` y sus zips del repositorio `wordpress` cuando el sitio lea del repositorio nuevo.
- Con los 9 parámetros de camarón en 4 columnas, Salinidad queda sola en la última fila.
- App Android todavía en la 1.5.56.
- Los puntos de la sección 4.

**Hecho en la 1.5.105:** todas las tomas en «Lo que pasó en el día» y en el amonio, nube naranja con el %, «Lo que está bien», Mis granjas / Granjas que asesoro en Visita y Monitoreo.

**Hecho en la 1.5.104:** Historial «¿Qué quiere ver?», «Toma N de 3», PDF sin hojas medio vacías, exportar bloqueado si falta llenar, foto de perfil grande, Formula y configuración de estanques sin espacios vacíos.

**Hecho en la 1.5.103:** lenguaje sencillo («¿Qué hicimos?»), cada toma en las gráficas, tomas en el PDF.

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
- **1.5.103:** lenguaje sencillo y tomas en el PDF.
- **1.5.104:** Historial más fácil, Toma N de 3, exportar con formato incompleto.
- **1.5.105:** ver la sección 0.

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
