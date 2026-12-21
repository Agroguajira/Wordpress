# AcuiSuite · Informe de avances y pendientes

**Última actualización:** 21 de diciembre de 2026 · **Versión actual:** 1.5.114

> Regla del usuario: en cada entrega se crea un informe nuevo con fecha y versión en el nombre (`informes/AcuiSuite-avances-AAAA-MM-DD-vX.Y.Z.md`), copiando el anterior y actualizándolo en el mismo commit; los anteriores se conservan (qué se actualizó, qué falta y qué sigue), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos. Antes de empezar cualquier trabajo, lee este informe y las reglas de [`reglas-de-trabajo.md`](reglas-de-trabajo.md).

## 0. Qué se actualizó y qué falta (lee esto primero)

**Se actualizó en la 1.5.114** (el usuario vio la vista previa y dijo «Publica» el 21 de diciembre):

| Qué | Estado |
|---|---|
| Monitoreo › Seguimiento con **un solo estanque**: queda una gráfica, «Cómo va el agua», con las pestañas de parámetros, el valor escrito en cada punto, el estimado a 7 días (línea punteada y franja del 80 %) y la frase «Cerca de…» (`pintarSeg` en `acuiagua/app.html` usa `evolS` en `#sgLi`, alto 240). La gráfica repetida «…cómo ha cambiado y hacia dónde va» (`#sgEv`) ya no se pinta con un estanque; las fichas del detalle cambian la pestaña (`SG.K`). Con todos los estanques no cambia nada (arriba comparación `lineasS`, abajo detalle con pronóstico). El PDF no cambia | ✅ hecho |
| Manual (`a-informe`, `a-medidor`), AcuiBoot (`agu-una-grafica`) y novedades | ✅ hecho |

**Se actualizó en la 1.5.113** (el usuario dijo «Programa» y se publicó el 21 de diciembre):

| Qué | Estado |
|---|---|
| «+ Agregar» usa el número libre más bajo (`comun/estanques.js` `data-mas`) | ✅ hecho |
| Cambiar nombre: lápiz ✎ junto a «Configurando» (`data-ren`, `prompt`; no repite nombre; mueve `E`, `H`, `sel`). Los muestreos e informes viejos conservan el nombre anterior (no se migran) | ✅ hecho |
| Orden manual: ▲ ▼ en la lista (`data-up`/`data-dn`), «Ordenar por número» (`data-pornum`); se guarda como lista de nombres en `g.estanques` + bandera `g.ordM` (api `granjaEstanques` la recibe) | ✅ hecho |
| Tope de la cuenta: `topeCta(o)` (estándar 6 / premium 12 + extra; profesional/honoraria solo con `o.propia===true`, Panel pasa `mio(c)`), «N de tope» y aviso; servidor (`prueba.php granjaEstanques`, `push`): en Profesional/colaborador solo cuenta la granja propia (`granjaPropiaDe`), Asesoría técnica sin tope | ✅ hecho |
| Limpieza de los estanques sobrantes de José (7–13): no se hizo automática; se borran marcándolos y tocando «Borrar» | 👤 le toca a él |

**Se actualizó en la 1.5.112** (corrección pedida por el usuario el 21 de diciembre, «Publica»):

| Qué | Estado |
|---|---|
| Cuenta de colaborador (honoraria) igual que la Profesional: «Mis granjas» (1 propia) + «Asesoría técnica» (sin límite). Se deshizo lo de la 1.5.111 («solo Mi granja» era una lectura equivocada de Claude). Servidor: `$pro` incluye honoraria; espejo a la cuenta principal solo de su granja propia (`granjaPropiaDe` en `api/granjas.php`). Panel `vMiGranjaCta` sin rama `hon`; textos «Tu plan trae 1 granja propia» | ✅ hecho |
| Manual (`p-profesional`), AcuiBoot (`honoraria`, `profesional-granjas`) y novedades | ✅ hecho |

**Se actualizó en la 1.5.111** (el usuario dijo «programa» y «Publica» el 21 de diciembre):

| Qué | Estado |
|---|---|
| ~~Cuenta de colaborador: solo Mi granja~~ (corregido en la 1.5.112) (`vMiGranjaCta` rama `hon`; servidor `push` `$hon` rechaza una segunda granja activa, nope `propia`; `acuiMio.soloMias` incluye honoraria). Lectura de Claude de «Entonces debe ser Mi Granja» | ✅ hecho |
| Especies: activas Tilapia roja, Tilapia nilótica, Cachama blanca, Basa y Camarón (`ESPEC_ON` en `comun/estanques.js`, `ESPECIES_ON` en Visita); Cachama negra, Bocachico, Trucha y Policultivo apagadas con «Pronto» (`ESPEC_PRONTO`). Los estanques que ya tenían una la conservan | ✅ hecho |
| Botón rojo «Quitar siembra» en el cuadro Cultivo y abajo en «Finalizar siembra» (`quitaS`, sin pedir kilos; el estanque queda Disponible, no pasa al Historial, informes y muestreos se conservan) | ✅ hecho |
| Manual (`agua.js`, `panel.js` p-profesional), AcuiBoot (`quitar-siembra`, `especies`, `honoraria`) y novedades | ✅ hecho |

**Hecho en la 1.5.110:** granjas enlazadas (no salen dos veces), clientes y granjas se configuran en el Panel, Plan Profesional con 1 granja propia y Asesoría técnica sin límite, clave de Mercado Libre en el Panel y «Buscar foto» / «Pegar foto» en Presupuesto.

**Le toca al usuario:**
1. 👤 Cuando Mercado Libre apruebe la aplicación «Agroindustriales de la Guajira» (App ID 1383506535720406), pegar la **clave secreta** en Panel › Sistema › Mercado Libre y tocar «Guardar y probar».
2. 👤 Revisar la curva de camarón y mandar la tabla de alimentación de camarón (para Feed).
3. 👤 Crear la clave en Panel › AcuiSoft Fish y darla al desarrollador de Fish con el paquete. El repositorio `Agroguajira/Acuisoft-Fish` es para comunicar AcuiSuite con Fish (no está conectado a esta sesión).
4. 👤 Definir si con 6 meses de AcuiSoft Fish va AcuiSuite de obsequio (hoy solo con 1 año).
5. 👤 Cambiar la clave de la base de datos de AcuiSoft Fish.
6. 👤 Probar el Modo sin internet al 100 % en la tablet y actualizar la app a la 1.5.108.
7. 👤 Decidir si en Presupuesto los ítems de ejemplo sin cantidad ni precio bloquean la descarga (hoy sí).
8. 👤 Pegar el token de solo lectura de `Agroguajira/acuisuite` en Panel › Sistema › Actualizaciones.

**Falta (pendiente):**
- ⬜ Administradores de la cuenta principal que no son socios: siguen creando clientes en Visita (no tienen Mi granja en el Panel). Cuentas Estándar/Premium sin cambio. Confirmar con el usuario.
- ⬜ Restringir herramientas para cuentas Fish de 6 meses, si el usuario lo decide.
- 👤 Camarón en Feed (espera la tabla del usuario).
- Quitar `acuisuite/` del repositorio Wordpress cuando el sitio lea del repositorio nuevo.
- Íconos originales en los HTML de AcuiSoft Fish (o pasarlos a PHP con `Agroguajira/Acuisoft-Fish`).

**Hecho en la 1.5.109:** correo de bienvenida por tipo de cuenta, aviso de medidas azul con acento naranja, «+ Toma» en tablet, Visita con 1 parámetro por estanque, cuentas de colaborador, Departamento › Municipio (DANE), registro de actividades más claro.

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
