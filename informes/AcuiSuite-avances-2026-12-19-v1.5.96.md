# AcuiSuite · Informe de avances y pendientes

**Última actualización:** 19 de diciembre de 2026 · **Versión actual:** 1.5.96

> Regla del usuario: en cada entrega se crea un informe nuevo con fecha y versión en el nombre (`informes/AcuiSuite-avances-AAAA-MM-DD-vX.Y.Z.md`), copiando el anterior y actualizándolo en el mismo commit; los anteriores se conservan (qué se actualizó, qué falta y qué sigue), para que cualquier cuenta que trabaje en AcuiSuite sepa cómo vamos. Antes de empezar cualquier trabajo, lee este informe y las reglas de [`reglas-de-trabajo.md`](reglas-de-trabajo.md).

## 0. Qué se actualizó y qué falta (lee esto primero)

**Se actualizó en la 1.5.96** (el usuario dijo «Programa» para los pendientes 10 a 17):

| # | Qué | Estado |
|---|---|---|
| 10 | Logo de Agroguajira en los créditos (inicio, herramientas y Panel) | ✅ hecho |
| 11 | Monitoreo › Seguimiento: «Comparar por» toma, día, semana o mes (promedio por estanque y periodo) en pantalla, PDF y Excel | ✅ hecho |
| 12 | AcuiBoot: si preguntan algo que no es de los software, responde que solo atiende AcuiSoft Fish y AcuiSuite | ✅ hecho |
| 13 | AcuiBoot: AcuiSoft ahora se llama AcuiSoft Fish; definiciones separadas y responde solo por el que pregunten | ✅ hecho |
| 14 | Cuadro nuevo de cada parámetro con su ícono (diseño aprobado v5: borde azul, ícono a la izquierda, Óptimo › unidad › casilla a la derecha, barra roja-naranja-verde). Orden: OD, pH, Temp y los demás. En Monitoreo › Evaluar, en Seguimiento (ícono junto al nombre) y en Visita (cuando el informe es de un estanque; con varios estanques sigue la tabla) | ✅ hecho |
| 15 | Panel › Sistema › Actualizaciones › «Limpiar archivos sin uso»: lista lo que no está en la versión instalada, guarda un zip en `api/respaldos/` antes de borrar y tiene «Deshacer la última limpieza». Nunca toca config, fotos, firmas, respaldos ni el APK actual | ✅ hecho |
| 16 | Panel › «Volver a una versión o a una fecha»: lista de versiones publicadas (releases y `dist/`) con fecha, botón «Instalar esta» | ✅ hecho |
| 17 | Repositorio propio privado **`Agroguajira/acuisuite`** con código, `dist/`, informe y reglas. Cada push a `main` publica un *release* `v{versión}` con el zip | ✅ hecho (falta el token, ver abajo) |

**Le toca al usuario:**
1. Instalar la 1.5.96 desde Panel › Sistema › Actualizaciones (llega desde `wordpress`, que sigue de respaldo).
2. Crear un token de GitHub *fine-grained* de solo lectura (Repository access: solo `Agroguajira/acuisuite`; Permissions › Contents: Read-only) y pegarlo en Panel › Sistema › Actualizaciones › «Repositorio de AcuiSuite» › Guardar y probar. Desde ahí el sitio busca las versiones en el repositorio nuevo.
3. Confirmar en pantalla los cuadros de parámetros en Visita y Seguimiento.

**Falta (pendiente):**
- Cuando el sitio ya lea del repositorio nuevo (paso 2), quitar `acuisuite/` y sus zips del repositorio `wordpress` (que queda solo con los plugins).
- Íconos propios para Salinidad, Conductividad y Flóculos (hoy usan el dibujo de antes).
- Los puntos 2 a 7 de la sección 4 (por confirmar en el sitio).

## 1. Cómo se publica

- **Código fuente:** repositorio privado `Agroguajira/acuisuite`, carpeta `acuisuite/` (los archivos van en la raíz del sitio). Hasta que el usuario pegue el token, `Agroguajira/wordpress` tiene una copia igual de respaldo: publica en los dos.
- **Publicar una versión:** subir `AV_VERSION` en `acuisuite/api/index.php` y los `?v=` de los archivos (y `VERSION` de `sw.js`), agregar la entrada en `acuisuite/novedades.json`, actualizar el manual (`acuisuite/comun/manual/`), ejecutar `python3 herramientas/empaquetar-acuisuite.py`, dejar en `dist/` solo los 3 últimos zips, actualizar este informe y subir todo en un commit a `main`. La acción de GitHub crea el *release* con el zip.
- **Instalación en Hostinger:** Panel › Sistema › Actualizaciones (solo el dueño). Busca la versión nueva cada 15 minutos, revisa la huella de cada archivo (`acuisuite.json`), guarda copia, instala y vuelve sola a la anterior si algo falla. Nunca toca `api/config.php`, `api/respaldos/` ni `api/archivos/`. Con token lee `Agroguajira/acuisuite`; sin token, `Agroguajira/wordpress`.
- **App de Android:** repositorio `Agroguajira/acuisuite-android`. Última APK: **1.5.56, versionCode 24**.

## 2. Historial reciente

- **1.5.57–1.5.91:** mensajes, encabezado nuevo, clientes con fichas, Seguimiento rediseñado, informes por estanque, presupuesto con OCR y cronograma, siembras y cosechas, AcuiBoot con Telegram, planes con fecha.
- **1.5.92:** Agua pasa a llamarse **Monitoreo**. **1.5.93:** actualización automática desde el repositorio. **1.5.94:** logo de la familia AG. **1.5.95:** globo rojo de actualización.
- **1.5.96:** ver la sección 0.

## 3. Datos técnicos útiles

- Cuadros de parámetros: `acuisuite/comun/fichas.js` (`window.acuiFicha`: `icono`, `img`, `barra`, `orden`), íconos en `acuisuite/iconos/parametros/*.webp`.
- Seguimiento por periodo: `agruparSeg()` en `acuiagua/app.html`, preferencia en `localStorage['acuiagua:per']`.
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
