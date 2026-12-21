# AcuiSuite · Informe de avances y pendientes

**Última actualización:** 21 de diciembre de 2026 · **Versión actual:** 1.5.109

> Regla del usuario: en cada entrega se crea un informe nuevo con fecha y versión en el nombre (`informes/AcuiSuite-avances-AAAA-MM-DD-vX.Y.Z.md`), copiando el anterior y actualizándolo en el mismo commit; los anteriores se conservan (qué se actualizó, qué falta y qué sigue), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos. Antes de empezar cualquier trabajo, lee este informe y las reglas de [`reglas-de-trabajo.md`](reglas-de-trabajo.md).

## 0. Qué se actualizó y qué falta (lee esto primero)

**Se actualizó en la 1.5.109** (el usuario dijo «Programa», «Ese correo hay que corregirlo» y «Publica»):

| Qué | Estado |
|---|---|
| Correo de bienvenida: la línea del regalo de AcuiSoft Fish solo va a cuentas de Fish u obsequio; honoraria = «cortesía como colaborador», profesional con su línea (`mensajeBienvenida()` en api/index.php; correo + texto de WhatsApp) | ✅ hecho |
| Aviso «Configura las medidas de tus estanques»: chocaba con la clase `.acB` de la bandera del celular (`comun/paises.js`) → `.acFalta`; nuevo diseño azul con acento naranja (el usuario lo eligió) | ✅ hecho |
| Monitoreo › Historial › Muestreos guardados: en tablet y celular «+ Toma» sale junto a las tomas del día (`.tomaM2`, ≤1180 px o pantalla táctil), sin rodar la fila | ✅ hecho |
| Visita: para descargar/compartir basta **un parámetro medido por estanque**; propietario/finca, fecha y firma sí son obligatorios; el dueño de la plataforma no tiene restricción (`faltaVis`, `Sync.esDueno()`) | ✅ hecho |
| Panel › Clientes: botón **🤝 Cuenta de colaborador** (formulario con Honoraria ya elegida) y filtro **🤝 Colaboradores** (`esHonF`) | ✅ hecho |
| Departamento › Municipio en cadena con la división del DANE (33 departamentos, 1.104 municipios; `comun/lugares.js`, `window.acuiLugar`) en Panel (cliente, granja, mi granja) y Visita (cliente y granjas). Sin campo País: sale de la bandera del celular (decisión del usuario); con otro país se escriben a mano. Datos viejos («Maicao, La Guajira») se reconocen | ✅ hecho |
| Registro de actividades: «Sin cambios · solo consultó», entradas seguidas sin actividad juntas («entró N veces seguidas»), «Abrió Visita/Monitoreo…» (acción `abrio`, una vez cada 30 min), «Intentó · Sin permiso» cuando el rol no deja guardar; `verActividad` devuelve `id` | ✅ hecho |
| Manual, AcuiBoot (`? ubicacion`, `? visita-parametros`, `? honoraria`, `act-sesion`) y novedades | ✅ hecho |

**Le toca al usuario:**
1. ✅ Publicada el 21 de diciembre (el usuario escribió «Publica»).
2. 👤 Revisar la curva de camarón (peso por semana y % de alimento) y decir si la ajusto a sus datos.
3. 👤 Crear la clave en Panel › Gestión de usuarios › AcuiSoft Fish y dársela al desarrollador de AcuiSoft Fish con el paquete (`acuisuite_traslado.php` incluido).
4. 👤 Definir si con 6 meses de AcuiSoft Fish va AcuiSuite de obsequio (hoy solo con 1 año).
5. 👤 Cambiar la clave de la base de datos de AcuiSoft Fish (el zip la traía escrita).
6. 👤 Probar en la tablet que el Modo sin internet llegue al 100 % y actualizar la app a la 1.5.108.
7. 👤 Decidir si en Presupuesto los ítems de ejemplo sin cantidad ni precio deben bloquear la descarga (hoy sí).
8. 👤 Pegar el token de solo lectura de `Agroguajira/acuisuite` en Panel › Sistema › Actualizaciones.

**Falta (pendiente):**
- ⬜ Restringir herramientas de la suite para cuentas Fish de 6 meses, si el usuario lo decide.
- 👤 Camarón en Feed: el usuario está desarrollando la tabla de camarón; cuando la mande, se programa.
- Quitar `acuisuite/` y sus zips del repositorio `wordpress` cuando el sitio lea del repositorio nuevo.
- Íconos originales en los HTML de AcuiSoft Fish (o pasarlos a PHP si se conecta `Agroguajira/Acuisoft-Fish`).
- Los puntos de la sección 4.

**Hecho en la 1.5.108:** pestañas Clientes · Mis granjas · Asesoría técnica, registro del día con pestañas de tomas, Panel › Clientes solo clientes, Asesoría técnica con vistas, actividad por sesión, íconos de colores, camarón en Presupuesto y Proyección, rangos de camarón en Visita, app Android 1.5.108.

**Hecho en la 1.5.107:** Mi granja con «Mis granjas» y la ficha de asesoría, letra del dibujo en Volumen, avisos del plan por campana y correo, PDF de Visita con tomas de Monitoreo, PDF de Monitoreo sin hojas medio vacías.

**Hecho en la 1.5.106:** conexión con AcuiSoft Fish, plan de 1 mes quitado, plan vencido 48 h + 5 días con advertencias en la franja.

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
- **App de Android:** repositorio `Agroguajira/acuisuite-android`. Última APK: **1.5.108, versionCode 25**.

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
7. App de Android en 1.5.108: falta decidir la publicación en Play Store.

## 5. Qué hacer a continuación

1. Instalar la 1.5.96 y pegar el token (sección 0).
2. Quitar AcuiSuite del repositorio `wordpress` cuando el Panel diga que lee de `Agroguajira/acuisuite`.
3. Revisar los puntos de la sección 4 y decir cuáles siguen.
