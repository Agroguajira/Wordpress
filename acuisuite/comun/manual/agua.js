/* Manual y ayuda · AcuiMonitoreo (calidad de agua) */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.agua = { titulo: 'AcuiMonitoreo', cats: [
{ n: 'Primeros pasos', a: [
{ id: 'a-bienvenida', t: 'Bienvenida: qué hace AcuiMonitoreo', k: 'calidad agua parametros', h: `
<p><b>Monitoreo</b> (antes Agua) califica los parámetros físico-químicos del agua de tus estanques según la especie y el sistema de cultivo, guarda cada muestreo y te muestra cómo va cada estanque en el tiempo.</p>
<table><tr><th>Pestaña</th><th>Para qué</th></tr>
<tr><td><b>Evaluar</b></td><td>Escribir los valores medidos, ver el diagnóstico y guardar el registro.</td></tr>
<tr><td><b>Historial</b></td><td>Ver por cliente, granja y estanque cómo han cambiado los parámetros, con lo que hay que hacer, la proyección y el informe PDF.</td></tr>
<tr><td><b>Mis rangos</b></td><td>Ver y, si quieres, cambiar los rangos con los que se califica.</td></tr></table>
<p>Los clientes y granjas son los <b>mismos de AcuiVisita</b>: lo que creas en una herramienta aparece en la otra.</p>` },
{ id: 'a-colores', t: 'Qué significan los colores', k: 'verde amarillo rojo optimo aceptable critico bien cuidado mal', h: `
<table><tr><th>Color</th><th>Palabra</th><th>Significado</th></tr>
<tr><td style="color:#1e9a4a"><b>Verde</b></td><td>Bien / Óptimo</td><td>Dentro del rango ideal para la especie.</td></tr>
<tr><td style="color:#c98a00"><b>Amarillo</b></td><td>Cuidado / Aceptable</td><td>Aceptable, pero fuera de lo ideal. Vigila y corrige.</td></tr>
<tr><td style="color:#d23a2f"><b>Rojo</b></td><td>Mal / Crítico</td><td>Fuera del rango aceptable. Requiere acción inmediata.</td></tr></table>
<p>En la barra de cada parámetro la franja verde es lo ideal, la amarilla lo aceptable y el fondo rojo la zona crítica. El círculo marca tu medición.</p>` }
]},
{ n: 'Botones, uno por uno', a: [
{ id: 'a-bt-ev', t: 'Botones de Evaluar', k: 'botones evaluar especie convencional biofloc cliente granja estanque guardar limpiar nuevo compartir imprimir', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Tilapia roja, Tilapia nilótica, Cachama, Basa</b></td><td>Elige la especie. Cambia los rangos con los que se califica.</td></tr>
<tr><td><b>Convencional / Biofloc (BFT)</b></td><td>Elige el sistema de cultivo.</td></tr>
<tr><td><b>Cliente</b></td><td>Elige el cliente. Es la misma lista de Visita.</td></tr>
<tr><td><b>＋ Nuevo cliente</b></td><td>Crea el cliente, su granja y sus estanques.</td></tr>
<tr><td><b>Granja</b></td><td>Elige la granja del cliente.</td></tr>
<tr><td><b>＋ Nueva granja</b></td><td>Le agrega otra granja al cliente elegido.</td></tr>
<tr><td><b>Estanque</b></td><td>Muestra los estanques de esa granja. También puedes escribir otro nombre.</td></tr>
<tr><td><b>Etapa del cultivo</b></td><td>Inicio, Levante, Pre-engorde o Engorde.</td></tr>
<tr><td><b>▲ ▼ de cada parámetro</b></td><td>Sube o baja el valor. También lo puedes escribir.</td></tr>
<tr><td><b>Guardar registro</b></td><td>Guarda el muestreo en el equipo y en la nube.</td></tr>
<tr><td><b>Nuevo registro</b></td><td>Empieza otro muestreo en blanco.</td></tr>
<tr><td><b>Limpiar valores</b></td><td>Borra lo que escribiste, sin tocar lo guardado.</td></tr>
<tr><td><b>Ver historial</b></td><td>Abre la pestaña Historial.</td></tr>
<tr><td><b>Configurar parámetros</b></td><td>Abre Mis rangos.</td></tr>
<tr><td><b>Exportar</b></td><td>Envía el resultado como texto (WhatsApp, correo, copiar), o lo imprime y lo guarda en PDF.</td></tr></table><h3>Cuando abres un muestreo guardado</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Guardar</b></td><td>Actualiza ese mismo muestreo.</td></tr>
<tr><td><b>Guardar como nuevo</b></td><td>Crea otro muestreo con esos valores.</td></tr>
<tr><td><b>Terminar edición</b></td><td>Deja de corregirlo y vuelve a empezar en blanco.</td></tr></table>` },
{ id: 'a-bt-seg', t: 'Botones de Historial', k: 'botones seguimiento volver estanque vista previa nuevo muestreo asignar etapa borrar todo compartir', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Fila de una granja</b></td><td>Abre el seguimiento de esa granja.</td></tr>
<tr><td><b>＋ Crear la primera granja</b></td><td>Sale si el cliente no tiene granjas.</td></tr>
<tr><td><b>← Volver a todos los clientes</b></td><td>Regresa a las tarjetas.</td></tr>
<tr><td><b>Granja</b> (junto al nombre)</td><td>Cambia a otra granja del mismo cliente.</td></tr>
<tr><td><b>1 Estanque: Todos / Estanque 1, 2, 3…</b></td><td>Muestra todos los estanques o uno solo.</td></tr>
<tr><td><b>2 Fechas</b> y <b>3 Cómo mostrar las tomas</b></td><td>Escogen las fechas y si se ve cada toma o el promedio por día, semana o mes.</td></tr>
<tr><td><b>Ver tomas guardadas</b></td><td>Baja a la lista de tomas guardadas.</td></tr>
<tr><td><b>Tarjeta de un estanque</b></td><td>Muestra su detalle más abajo.</td></tr>
<tr><td><b>Números 1, 2, 3… del detalle</b></td><td>Cambian de estanque sin salir del detalle.</td></tr>
<tr><td><b>Temperatura, Oxígeno, pH…</b></td><td>Cambian el parámetro de la gráfica.</td></tr>
<tr><td><b>Casillas de Qué hacer</b></td><td>Marcan lo que ya hiciste.</td></tr>
<tr><td><b>Prueba otro pH</b></td><td>Mueve la barra para ver cuánto amonio sería tóxico con otro pH.</td></tr>
<tr><td><b>Exportar informe</b></td><td>Está arriba y al final del informe. Escoges <b>PDF</b> (carta o tabloide, vertical u horizontal) o <b>Excel</b>. Los dos se comparten o se descargan.</td></tr>
<tr><td><b>＋ Nuevo muestreo</b></td><td>Abre Evaluar con la granja y el estanque ya elegidos.</td></tr>
<tr><td><b>Ponerles la etapa</b></td><td>Le pone la etapa del cultivo a todos los muestreos que no la tienen. También se elige en cada fila.</td></tr>
<tr><td><b>Lápiz de una fila</b></td><td>Abre la toma para corregirla. Si vino de Visita sale un <b>ojo</b>: solo se ve.</td></tr>
<tr><td><b>Estanque de una fila</b></td><td>Asigna a una granja un muestreo viejo que no la tiene.</td></tr>
<tr><td><b>Papelera de una fila</b></td><td>Elimina ese muestreo, con aviso antes.</td></tr>
<tr><td><b>Asignar todos a una granja</b></td><td>Pasa de una vez los registros sin granja.</td></tr>
<tr><td><b>Exportar</b></td><td>En la lista de clientes: todos los muestreos como texto.</td></tr>
<tr><td><b>Borrar todo</b></td><td>Borra los muestreos que estás viendo. Pide escribir BORRAR.</td></tr></table>` },
{ id: 'a-bt-ran', t: 'Botones de Mis rangos', k: 'botones rangos editar guardar cancelar exportar volver defecto', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>✎ Editar rangos</b></td><td>Desbloquea las casillas para cambiarlas.</td></tr>
<tr><td><b>Guardar mis rangos</b></td><td>Guarda los cambios para toda la cuenta.</td></tr>
<tr><td><b>Cancelar</b></td><td>Deja los rangos como estaban.</td></tr>
<tr><td><b>↺ Volver a los valores por defecto</b></td><td>Quita tus rangos y deja los originales, con aviso antes.</td></tr>
<tr><td><b>Exportar mis rangos</b></td><td>Los saca en PDF: verlos antes, compartirlos o descargarlos.</td></tr></table>` }
]},
{ n: 'Evaluar', a: [
{ id: 'a-especie', t: 'Elegir especie y sistema', k: 'convencional biofloc bft ras jaulas acuaponia tilapia cachama basa', h: `
<p>Elige la especie (Tilapia roja, Tilapia nilótica, Cachama o Basa) y el sistema:</p>
<ul><li><b>Convencional</b>: estanques, RAS, jaulas, acuaponía.</li><li><b>Biofloc (BFT)</b>: sistemas con flóculos. Agrega el volumen de flóculos.</li></ul>
<p>Los rangos cambian según la combinación de especie y sistema.</p>` },
{ id: 'a-cliente', t: 'Cliente, granja, estanque, etapa, fecha y hora', k: 'nuevo cliente nueva granja plan estandar premium estanques etapa del cultivo inicio levante pre-engorde engorde', h: `
<ol><li>Elige el <b>Cliente</b> o toca <b>＋ Nuevo cliente</b>.</li><li>Elige la <b>Granja</b> o toca <b>＋ Nueva granja</b>.</li><li>Elige el <b>Estanque</b>, la <b>Fecha</b> y la <b>Hora</b> del muestreo.</li><li>Elige la <b>Etapa del cultivo</b> en que está ese estanque: <b>Inicio, Levante, Pre-engorde o Engorde</b>.</li></ol>
<p>Al elegir el estanque sale su foto, tipo, medidas y m³. Si tiene <b>fecha de siembra</b>, la etapa se pone sola; si no la tiene, escríbela ahí mismo. También puedes cambiar de estanque tocando su foto.</p>
<h3>Para qué sirve la etapa</h3>
<p>Cada muestreo queda guardado con su etapa. En <b>Historial</b> y en el <b>informe PDF</b> la etapa sale en la tabla de muestreos, así se ve en qué momento del cultivo estaba el estanque cuando se tomó el agua (por ejemplo, el oxígeno baja más en engorde, cuando hay más peces y más alimento).</p>
<h3>Planes del cliente</h3>
<p>Al crear un cliente eliges su plan: <b>Plan Estándar = 6 estanques</b> o <b>Plan Premium = 12 estanques</b>. Si no tiene plan, toca <b>Sin plan</b> y escribe cuántos estanques tiene. En los dos planes puede comprar <b>estanques adicionales</b>. La primera granja se crea con los estanques del plan más los adicionales.</p>` },
{ id: 'a-valores', t: 'Escribir los valores y guardar el registro', k: 'parametros medidos guardar registro limpiar nuevo', h: `
<p>Cada tarjeta es un parámetro con su dibujo y su rango. Escribe el valor medido: se califica al instante.</p>
<ul><li><b>Guardar registro</b>: guarda el muestreo del estanque (en el equipo y en la nube).</li><li><b>Limpiar valores</b>: borra lo escrito sin guardar.</li><li><b>Nuevo registro</b>: empieza otro muestreo.</li>
<li><b>Ver seguimiento</b>: salta al seguimiento de esa granja.</li><li><b>Configurar parámetros</b>: abre Mis rangos.</li></ul>
<p>Abajo de la pantalla hay una barra fija, igual a la de Visita, con <b>Guardar</b>, <b>Nuevo</b> y <b>Exportar</b>, para no tener que bajar hasta el final.</p>
<p>Si abres un registro guardado y lo cambias, <b>Guardar</b> lo actualiza; <b>Guardar como nuevo</b> crea otro registro.</p>
<div class="nota">AcuiMonitoreo siempre abre en blanco. Tus registros están en Historial.</div>` },
{ id: 'a-parametros', t: 'Los parámetros que se miden', k: 'oxigeno temperatura ph amonio nitrito nitrato alcalinidad dureza secchi transparencia flocs tds conductividad salinidad', h: `
<table><tr><th>Parámetro</th><th>Qué indica</th></tr>
<tr><td>Temperatura (°C)</td><td>Controla el apetito y el crecimiento.</td></tr>
<tr><td>Oxígeno disuelto (mg/L)</td><td>El más importante. Bajo oxígeno = peces boqueando, menos alimento, mortalidad.</td></tr>
<tr><td>pH</td><td>Acidez del agua. Sube en la tarde por la fotosíntesis.</td></tr>
<tr><td>Alcalinidad (mg/L CaCO₃)</td><td>Capacidad del agua de amortiguar los cambios de pH.</td></tr>
<tr><td>Amonio y nitrito (mg/L)</td><td>Tóxicos que vienen de las heces y el alimento sobrante.</td></tr>
<tr><td>Nitrato (mg/L)</td><td>Menos tóxico; se acumula en sistemas con poco recambio.</td></tr>
<tr><td>Transparencia (disco Secchi, cm)</td><td>Cantidad de plancton en el agua.</td></tr>
<tr><td>Flóculos (cono Imhoff, mL/L)</td><td>Solo en biofloc.</td></tr>
<tr><td>Sulfuro de hidrógeno, H₂S (mg/L)</td><td>Gas tóxico que se forma en fondos sin oxígeno con mucha materia orgánica. Lo ideal es que no se detecte.</td></tr></table>` },
{ id: 'a-camaron', t: 'Camarón: parámetros y rangos', k: 'camaron vannamei litopenaeus salinidad sulfuro h2s nh3 amonio no ionizado sst marino salobre', h: `
<p>Escoge <b>Camarón</b> (Litopenaeus vannamei) en Especie y sistema. Los rangos son los de la guía técnica de camarón para engorde en aguas marinas y salobres. Biofloc usa los mismos rangos.</p>
<table><tr><th>Parámetro</th><th>Óptimo</th><th>Aceptable</th></tr>
<tr><td>Oxígeno disuelto (mg/L)</td><td>5 – 8</td><td>desde 3,5</td></tr>
<tr><td>Temperatura (°C)</td><td>26 – 30</td><td>22 – 32</td></tr>
<tr><td>pH</td><td>7,8 – 8,3</td><td>7,3 – 8,6</td></tr>
<tr><td>Salinidad (ppt)</td><td>15 – 30</td><td>5 – 38</td></tr>
<tr><td>Alcalinidad (mg/L CaCO₃)</td><td>100 – 150</td><td>80 – 200</td></tr>
<tr><td>Amonio no ionizado, NH₃ (mg/L)</td><td>hasta 0,05</td><td>hasta 0,10</td></tr>
<tr><td>Nitrito (mg/L)</td><td>hasta 0,10</td><td>hasta 0,50</td></tr>
<tr><td>Sulfuro de hidrógeno, H₂S (mg/L)</td><td>0 (no detectable)</td><td>menos de 0,01</td></tr>
<tr><td>Disco Secchi (cm)</td><td>30 – 45</td><td>25 – 60</td></tr>
<tr><td>Sólidos suspendidos, SST (mg/L)</td><td>hasta 50</td><td>hasta 100</td></tr></table>
<p>Si el estanque tiene una siembra de camarón, Monitoreo escoge <b>Camarón</b> solo al elegir el estanque, también con los registros que llegan de Visita.</p>
<p>En camarón la <b>Salinidad</b> sale siempre. El cuadro de amonio se llama <b>Amonio no ionizado (NH₃)</b> y el de sólidos <b>Sólidos suspendidos (SST)</b>.</p>
<div class="nota">Medición recomendada: oxígeno, temperatura y pH antes del amanecer y en la tarde, y Secchi al mediodía. AcuiSuite usa como meta <b>3 tomas al día</b> y deja agregar todas las que el productor quiera.</div>` },
{ id: 'a-cuadro', t: 'El cuadro de cada parámetro', k: 'cuadro ficha icono barra optimo aceptable critico sin dato orden oxigeno ph temperatura flechas', h: `
<p>Cada parámetro tiene su cuadro. Van primero <b>Oxígeno disuelto</b>, <b>pH</b> y <b>Temperatura</b>, y después los demás.</p>
<table><tr><th>Parte</th><th>Qué muestra</th></tr>
<tr><td>Franja de arriba</td><td>El nombre del parámetro.</td></tr>
<tr><td>Ícono</td><td>El equipo o la sustancia que se mide.</td></tr>
<tr><td>Etiqueta</td><td><b>Sin dato</b> mientras no escribas el valor; luego <b>Óptimo</b> (verde), <b>Aceptable</b> (amarillo) o <b>Crítico</b> (rojo).</td></tr>
<tr><td>Unidad y caja</td><td>Escribe el valor o usa las flechas ▲ ▼ para subirlo o bajarlo.</td></tr>
<tr><td>Barra</td><td>Rojo en los extremos, naranja en lo aceptable y verde en lo óptimo. El punto blanco marca tu valor.</td></tr>
<tr><td>Abajo</td><td>Los rangos <b>Óptimo</b> y <b>Aceptable</b> de la especie y el sistema que escogiste.</td></tr></table>
<p>Los cuadros guardan su tamaño aunque escribas valores largos, y se acomodan en 4 columnas en el computador, 3 en ventanas medianas, 2 en la tableta y 1 en el celular.</p>
<p><b>Disco Secchi</b>, <b>Conductividad eléctrica</b> y <b>Salinidad</b> no salen en la fila. Si los necesitas, toca <b>+ Agregar …</b> debajo de los cuadros; para esconderlo otra vez, toca <b>✕ Quitar</b> en su franja. El equipo recuerda lo que escogiste, y si un registro ya tiene un valor de Secchi, el cuadro sale solo.</p>` },
{ id: 'a-diag', t: 'Diagnóstico y exportar', k: 'diagnostico sugerencias manejo compartir imprimir', h: `<p>El <b>Diagnóstico</b> resume los parámetros fuera de rango y da sugerencias de manejo. <b>Exportar</b> saca la evaluación en <b>PDF</b> (con <b>Vista previa</b>), como texto (WhatsApp, correo) o la imprime. Si el formato no está completo (falta el estanque o algún parámetro), sale el aviso <b>Faltan: …</b> con el botón <b>Completar ahora</b>: la vista previa se puede ver, pero Descargar, Compartir, Imprimir, Copiar y WhatsApp quedan en gris hasta llenar todo. El cuadro <b>Comparativo de rangos óptimos entre especies</b> muestra los rangos de las cuatro especies juntas.</p>` },
{ id: 'a-muestreo', t: 'Recomendaciones de muestreo', k: 'amanecer hora muestra secchi imhoff', h: `
<ul><li><b>Oxígeno disuelto</b>: al amanecer (5–6 a. m.), cuando es más bajo, y en la tarde.</li><li><b>Temperatura y pH</b>: en la mañana y en la tarde.</li>
<li><b>Amonio, nitrito y nitrato</b>: al menos una vez por semana, y siempre que haya mortalidad o los peces dejen de comer.</li>
<li><b>Disco Secchi</b>: a mediodía, con sol, sin gafas oscuras y por el lado de la sombra.</li><li><b>Cono Imhoff</b>: deja sedimentar 1 litro entre 15 y 20 minutos.</li></ul>
<p>Toma las muestras siempre a la misma hora y en el mismo punto del estanque para poder comparar.</p>` }
]},
{ n: 'Historial', a: [
{ id: 'a-seg', t: 'Navegar: clientes, granjas y estanques', k: 'seguimiento tarjetas volver clientes granja estanque sin granja asignada', h: `
<ol><li>En <b>Historial</b> ves las tarjetas de los clientes con sus granjas.</li><li>Toca una granja para ver su informe. Arriba están los botones de cada estanque y <b>Todos</b>.</li>
<li><b>← Volver a todos los clientes</b> (o la ruta Clientes › Cliente › Granja) te devuelve a las tarjetas.</li></ol>
<p>Los registros viejos sin granja quedan en <b>Sin granja asignada</b>; con <b>Asignar</b> los pasas a una granja.</p>
<p>Dentro de una granja, la lista de arriba permite pasar a otra granja sin volver.</p>` },
{ id: 'a-estanques', t: 'Tipo de estanque y metros cúbicos', k: 'tipo material circular rectangular artesanal jaguey geomembrana concreto tierra medidas m3 volumen agregar quitar estanque', h: `
<p>Monitoreo reconoce los estanques que ya están configurados: su foto, tipo, medidas, m³ y etapa. Se configuran una sola vez, en la ficha del cliente:</p>
<ul><li><b>Administrador</b>: Panel › Clientes, abre al cliente y toca el estanque.</li><li><b>Cliente</b>: Visita › Clientes, abre su granja y toca el estanque.</li></ul>
<p>En la ventana <b>Configuración de estanques</b>, debajo de la lista, sale la imagen de la especie del estanque que estás configurando con su nombre científico (por ejemplo Camarón · <i>Litopenaeus vannamei</i>). Si el estanque no tiene siembra dice <b>Sin siembra</b>.</p>
<p>Ahí pones la especie y la cantidad sembrada, la fecha de siembra, el tipo y las medidas. Con la cantidad y los m³ sale la densidad. Lo que guardes sale en Visita, en Monitoreo y en los PDF.</p>
<ol><li>Toca un estanque y, al lado de su nombre, abre la lista del <b>tipo</b>: salen las imágenes para escogerlo.</li><li>Escribe las <b>medidas</b> que pide ese tipo. Los m³, los litros y el espejo de agua salen solos.</li><li>Toca <b>Sembrar</b> y escribe la especie, la cantidad y la fecha: salen la densidad y la etapa.</li><li>En <b>Resumen</b> revisas todos los estanques juntos. Toca <b>Guardar</b>.</li></ol>
<p>Para poner lo mismo en varios, márcalos con su casilla. Con <b>Borrar</b> quitas el que tengas marcado, no solo el último: los demás <b>conservan su número</b>, y sus informes y muestreos no se borran.</p>
<p>Cada cuadro dice <b>Activo</b> (tiene siembra), <b>Disponible</b> (sin siembra) o <b>Sin medidas</b> (encabezado gris, falta configurarlo).</p>` },
{ id: 'a-siembras', t: 'Sembrar, cosechar y finalizar una siembra', k: 'sembrar finalizar siembra cosecha parcial corregir resetear historial ciclo traslado mortalidad supervivencia conversion fca kg', h: `
<p>Los botones están en el cuadro de cada estanque y en la ventana de configuración. Los usa el administrador.</p>
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Sembrar</b></td><td>Empieza un ciclo: especie, peces y fecha. El peso inicial y el proveedor son opcionales.</td></tr>
<tr><td><b>⋮ Tres puntos</b></td><td>En cada estanque abren todo lo que puedes hacer con él: cosecha o venta parcial, mortalidad, pasar los peces a otro estanque, finalizar o corregir la siembra, cambiar las medidas, registrar la calidad del agua y ver el historial.</td></tr>
<tr><td><b>Cosecha parcial</b> (o venta parcial)</td><td>Escribe primero los kilos y después los peces que salieron. El estanque sigue activo y la densidad se calcula con los que quedan.</td></tr>
<tr><td><b>Registrar mortalidad</b></td><td>Escribe los peces muertos. Se descuentan de los que quedan, no cuentan como cosecha y bajan la supervivencia.</td></tr>
<tr><td><b>¿Anotaste mal una salida?</b></td><td>En los tres puntos toca <b>Corregir siembra</b>. Abajo salen las cosechas y la mortalidad: toca <b>Quitar</b> y guarda.</td></tr>
<tr><td><b>Finalizar siembra</b></td><td>Cierra el ciclo por cosecha total, mortalidad, traslado u otro motivo. El estanque queda <b>Disponible</b>.</td></tr>
<tr><td><b>Corregir siembra</b> (en los tres puntos)</td><td>Arregla un dato de la siembra. Adentro está <b>Quitar esta siembra</b>, si se anotó por error.</td></tr>
<tr><td><b>🗑 Quitar siembra</b> (cuadro Cultivo)</td><td>Para una siembra que se anotó por error o de prueba. No pide kilos: el estanque queda <b>Disponible</b> y la siembra no pasa al Historial. Los informes y muestreos no se borran. También sale abajo en <b>Finalizar siembra</b>.</td></tr>
<tr><td><b>Nombre y orden</b></td><td>El lápiz ✎ junto a «Configurando» cambia el nombre del estanque (no deja repetir nombre; conserva siembra, medidas e historial). Las flechas ▲ ▼ de la lista lo suben o bajan; «Ordenar por número» vuelve al orden de siempre. «+ Agregar» usa el número libre más bajo. Si la cuenta trae un número de estanques, la lista dice «6 de 6» y no deja pasar de ahí (en Asesoría técnica no hay tope).</td></tr>
<tr><td><b>Especies</b></td><td>Se siembran <b>Tilapia roja, Tilapia nilótica, Cachama blanca, Basa y Camarón</b>. Las demás salen apagadas con la etiqueta <b>Pronto</b>. Un estanque que ya tenía otra especie la conserva.</td></tr>
<tr><td><b>Historial</b> (en los tres puntos)</td><td>Todos los ciclos del estanque, con sus resultados. Señala el que más kilos dio por m³.</td></tr></table>
<ul><li>Al finalizar salen los <b>días de cultivo</b>, la <b>supervivencia</b>, el <b>peso promedio</b>, los <b>kg/m³</b>, el <b>crecimiento</b> y la <b>conversión (FCA)</b>, si escribes el alimento usado.</li>
<li><b>Calcular por muestra</b>: si no contaste todos los peces, cuenta y pesa una canasta. Con 20 peces en 8 kg, cada uno pesa 400 g, y 162 kg son unos 405 peces. En el Historial esa cantidad sale con el signo <b>≈</b>.</li>
<li>No deja sacar más peces de los que hay. Si de verdad salieron más, la siembra quedó mal anotada: usa <b>Corregir siembra</b>.</li>
<li><b>Traslado</b>: escoges un estanque disponible y los peces siguen con su misma edad de cultivo.</li>
<li>Si finalizaste por error, en <b>Historial</b> toca <b>Volver a abrir</b>.</li>
<li>Para varios estanques a la vez, márcalos en la ventana de configuración.</li>
<li>Los informes y muestreos no se borran: cada uno queda con el ciclo de su fecha.</li></ul>
<div class="nota"><b>FCA</b> = kilos de alimento ÷ kilos que ganaron los peces. Mientras más bajo, mejor se aprovechó el alimento.</div>` },
{ id: 'a-informe', t: 'Entender el seguimiento de una granja', k: 'resumen nota estanques plan que hacer orden mapa agua ideal detalle proyeccion tendencia amonio verificar', h: `
<ol><li><b>Arriba</b>: qué pasa, en una frase, y por cuál estanque empezar. El que tiene muy poco oxígeno va primero.</li>
<li><b>Qué hacer hoy</b>: las alertas de la última toma, de la más urgente a la menos urgente, y la gráfica <b>Cómo va el agua</b>. Arriba escoges el parámetro. Con un solo estanque, la gráfica muestra el valor de cada toma y hacia dónde va.</li>
<li><b>Tarjeta de cada estanque</b>: la nota de 0 a 100, la especie, 5 parámetros con su zona de color, y abajo la foto del tipo de estanque, los m³ y la etapa. Toca una para ver su detalle.</li>
<li><b>Qué hacer y en qué orden</b>: <b>Hoy mismo</b>, <b>En 24 a 48 horas</b> y <b>Cada semana</b>. Marca lo que vayas haciendo: queda marcado en ese equipo hasta el próximo muestreo.</li>
<li><b>Recomendaciones y observaciones</b>: las de la última visita técnica a esa granja.</li>
<li><b>Qué tan lejos está del agua ideal</b>: oxígeno y pH juntos. Mientras más cerca del recuadro verde, mejor.</li>
<li><b>Estanque en detalle</b>: un medidor por parámetro y cómo ha cambiado.</li>
<li><b>Amonio tóxico</b>: qué parte del amonio hace daño según el pH y la temperatura. Mueve la barra para probar otro pH. Si mediste amonio, calcula los mg/L tóxicos.</li>
<li><b>Por verificar antes de decidir</b>: lecturas repetidas, estanques sin medir o tomas viejas.</li></ol>
<p><b>Todos los muestreos</b> y <b>Muestreos guardados</b> salen por páginas: elige 10, 20 o 50 por página y pasa con los números de abajo. El PDF y el Excel siempre llevan todos.</p>
<p>Si nunca ingresas un parámetro, la suite entiende que no tienes el equipo: no sale en el informe ni te pide medirlo.</p>
<div class="nota"><b>Nota:</b> 100 puntos por valor ideal, 60 por aceptable y 0 por crítico; se saca el promedio. Un estanque con un solo valor crítico sale en rojo aunque la nota sea alta.</div>` },
{ id: 'a-tomas', t: 'Varias tomas en el día', k: 'tomas dia hora mañana tarde agregar toma promedio minimo maximo varias veces pestañas registro del dia otra toma', h: `
<p><b>Registro del día (pestañas de tomas).</b> En <b>Evaluar</b>, al escoger la granja y el estanque, arriba de los cuadros sale <b>Registro del día · Estanque 1 · fecha</b> con una pestaña por toma: <b>Toma 1 · mañana</b>, <b>Toma 2 · mediodía</b>, <b>Toma 3 · tarde</b>… La pestaña azul es la que está en pantalla. Las guardadas dicen ✓ y su hora (las de Visita dicen «Visita»). Toca una para abrirla y corregirla; <b>＋ Otra toma</b> abre una toma nueva vacía del mismo día. Cada cuadro dice el valor de la <b>toma anterior</b> (por ejemplo «Toma 2: 5,8») para comparar. Arriba dice cuántas van de la meta de 3.</p>
<p>Cada toma se guarda como un registro con su hora. La meta es de <b>3 tomas al día</b>: mientras falten, la fila dice, por ejemplo, «2 de 3 tomas». Se pueden agregar más. En <b>Muestreos guardados</b> las tomas se juntan en una fila por <b>día y estanque</b>, por ejemplo «19/12 · Estanque 1 · 3 tomas · 6 a. m., 12 m., 6 p. m.». No hay límite de tomas.</p>
<ul><li>Toca <b>N tomas</b> para abrir el día: sale una tabla con una columna por hora y las columnas <b>Promedio</b>, <b>Mín.</b> y <b>Máx.</b>. Cada columna dice <b>Toma 1, Toma 2, Toma 3…</b> con su hora, y tiene sus botones: el <b>lápiz</b> abre la toma para corregirla (las que vienen de Visita tienen un <b>ojo</b>: solo se ven), asignar a una granja o eliminar.</li>
<li>Al pasar el cursor por un punto de las gráficas sale qué toma es, por ejemplo «Toma 2 de 3 · 18 de dic · 12:14 p. m.».</li>
<li>El botón <b>Ver tomas guardadas</b>, arriba del seguimiento, lleva directo a la lista de tomas.</li>
<li><b>Lo que pasó en el día</b> cuenta cada toma en orden (en la mañana, al mediodía, en la tarde, o las que haya) y dice si el valor subió, bajó o quedó igual. Por ejemplo: «El amonio: en la mañana 0,3; al mediodía 0,3 y en la tarde 0,55. Fue subiendo y quedó alto.»</li>
<li>En <b>Cuánto amonio sería tóxico</b>, las tomas anteriores salen como <b>puntos blancos</b> unidos por una línea, y la frase dice el % tóxico de cada toma.</li>
<li>En <b>Qué hacer primero</b>, debajo de las alertas, sale <b>Lo que está bien en la última toma</b>.</li>
<li><b>+ Toma</b> o <b>+ Agregar toma de este día</b> abre una toma nueva <b>con los parámetros vacíos</b>, en <b>el día de esa fila</b> con la hora actual (la fecha y la hora se pueden cambiar) y el mismo cliente, granja, estanque y etapa. Solo escribe los valores y guarda: queda como otra toma del día. Las tomas anteriores, también las que vienen de Visita, no cambian. En la tablet y el celular, el botón <b>+ Toma</b> sale al lado de las tomas del día, sin tener que rodar la fila.</li></ul>` },
{ id: 'a-fechas', t: 'Escoger el día o el rango de fechas', k: 'fecha rango desde hasta hoy 7 dias 30 dias filtro dia', h: `
<p>Arriba del seguimiento está el recuadro <b>¿Qué quiere ver?</b>, en 3 pasos: <b>1 Estanque</b>, <b>2 Fechas</b> y <b>3 Cómo mostrar las tomas</b>. Abajo dice lo que estás viendo, por ejemplo «Viendo: Estanque 1 · el 19/12/2026 · 3 tomas». En Fechas escoge <b>Todo</b>, <b>Hoy</b>, <b>Últimos 7 días</b>, <b>Últimos 30 días</b> o <b>Elegir fechas</b> (abre Desde y Hasta; para un solo día pon la misma fecha en los dos). El filtro se aplica a la pantalla, al PDF y al Excel. Si escoges un solo día, las gráficas muestran las horas de cada toma, para comparar la mañana con la tarde.</p>
<p>Si un estanque tiene tomas de un solo día (o de una sola semana o mes), las gráficas muestran cada toma aunque estés en <b>Día</b>, <b>Semana</b> o <b>Mes</b>. Al pasar el cursor (o tocar) un punto sale la fecha, la hora y si vino de una <b>Visita</b>.</p>
<p>Arriba del informe, el cuadro <b>¿Qué hicimos?</b> explica con palabras sencillas cuántas veces se midió el agua y a qué horas, <b>lo que pasó en el día</b> (por ejemplo «En la mañana el oxígeno estaba bajo; en la tarde subió») y si faltó alguna de las 3 tomas.</p>
<p>En el PDF, <b>Datos generales</b> dice las <b>Tomas</b> (por ejemplo «2 de 3 · 6 a. m., 5:40 p. m. (Visita)») y la meta de 3 al día. Si el informe es de un solo día sale la tabla <b>Tomas del día</b> (una columna por hora, con promedio, mínimo y máximo), y <b>Todos los muestreos</b> muestra fecha, hora, número de toma («Toma 1 de 3») y si vino de Visita, con la columna Estanque, ordenado por estanque y hora. Cada hoja dice arriba de qué fechas es el informe y cuántas tomas tiene, por ejemplo «Informe del 19/12/2026 · 3 tomas». Con un solo estanque, la tabla de tomas sale al lado de su tarjeta; el mapa explica cada toma en palabras sencillas.</p>
<p>El PDF dice arriba el periodo escogido y cómo se compara, por ejemplo «Del 13/12/2026 al 19/12/2026 · Por día». Las fechas también van en el nombre del archivo.</p>` },
{ id: 'a-comparar', t: 'Comparar por toma, día, semana o mes', k: 'comparar periodo dia semana mes promedio evolucion comparativo agrupar', h: `
<p>En el paso <b>3 Cómo mostrar las tomas</b> del recuadro <b>¿Qué quiere ver?</b>:</p>
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Cada toma</b></td><td>Cada muestreo es un punto, como siempre.</td></tr>
<tr><td><b>Promedio por día</b></td><td>Junta las tomas del mismo día de cada estanque en una sola (el promedio de cada parámetro).</td></tr>
<tr><td><b>Promedio por semana</b></td><td>Junta las tomas de lunes a domingo.</td></tr>
<tr><td><b>Promedio por mes</b></td><td>Junta las tomas de cada mes.</td></tr></table>
<p>El periodo que escojas cambia las gráficas, los medidores (Antes y Ahora), la tabla de muestreos, el PDF y el Excel. Tus muestreos guardados <b>no cambian</b>: siguen uno por uno en <b>Muestreos guardados</b>. AcuiSuite recuerda el periodo que escogiste.</p>` },
{ id: 'a-medidor', t: 'Leer los medidores y la proyección', k: 'medidor velocimetro aguja grafica proyeccion tendencia pronostico 7 dias', h: `
<ul><li>El arco <b>verde</b> es lo ideal, el <b>amarillo</b> es cuidado y el <b>rojo</b> es mal. La <b>aguja</b> marca la última toma.</li>
<li>Debajo dice si <b>Mejoró</b>, <b>Empeoró</b> o <b>Sigue igual</b> frente a la toma anterior.</li></ul>
<h3>Hacia dónde va</h3>
<p>Toca un medidor: queda con borde azul y sale cómo ha cambiado ese parámetro en el mismo estanque. Si ves un solo estanque, se muestra arriba, en <b>Cómo va el agua</b> (no hay una segunda gráfica igual). Si ves todos los estanques, sale abajo, en el detalle del estanque. Si cambias de estanque, sigues viendo el mismo parámetro. Con <b>5 tomas o más en días distintos</b> sale el estimado a 7 días: la línea punteada es el valor más probable y la franja azul, entre dónde podría quedar (80 %).</p>
<ul><li><b>Sin tendencia</b>: sube y baja sin dirección clara; no conviene confiar en un pronóstico.</li><li><b>Cerca de…</b>: hay una tendencia clara si no se hace nada.</li></ul>
<div class="ojo">Es una estimación para estar alerta, no una medición.</div>` },
{ id: 'a-pdf', t: 'Vista previa y PDF del informe de seguimiento', k: 'pdf vista previa informe de seguimiento compartir qr encabezado', h: `
<p>Toca <b>Exportar informe</b>, escoge el tamaño de la hoja y luego <b>Vista previa</b>. El informe entra completo en cualquier tamaño. Se genera el PDF «Informe de seguimiento» con el encabezado del formato de Visita: logos, Datos generales y Georreferenciación con código QR. Las coordenadas salen de la última Visita de esa granja.</p>
<p>Trae lo mismo que ves en pantalla. Con <b>Todos</b>, el detalle sale de los estanques con dos tomas o más; para el informe completo de uno solo, elígelo arriba antes de abrir la vista previa.</p>
<p>El archivo se llama <b>Estanque N-AAAA-MM-DD-HHhMM.pdf</b> (o «Todos los estanques»). Puedes descargarlo o compartirlo.</p>
<h3>En Excel</h3>
<p>El archivo trae dos hojas: <b>Estado actual</b>, con la última toma de cada estanque, y <b>Muestreos</b>, con todas las tomas. Los valores fuera de lo ideal salen en amarillo o rojo.</p>` },
{ id: 'a-prueba', t: 'Datos de prueba', k: 'prueba escenarios ejemplo inventados simular demostracion', h: `
<p>En <b>Historial</b>, al lado del buscador, el administrador y los socios ven <b>Datos de prueba</b>. También está en <b>Panel › Clientes</b>. Crea, para cada cliente:</p>
<ul><li>Informes de <b>Visita</b> de 6 meses hacia atrás: cada mes, uno por estanque.</li><li>Muestreos de <b>Monitoreo</b> entre visita y visita.</li><li>Las cuatro etapas: Inicio, Levante, Pre-engorde y Engorde, con un problema distinto en cada cliente.</li><li>Un <b>Cliente de prueba</b> con 2 estanques.</li></ul>
<p>Si el cliente ya tiene datos reales, los de prueba quedan con fecha anterior y los reales no se tocan. Salen marcados como <b>Prueba</b>, también en los PDF. <b>Borrar datos de prueba</b> quita solo los inventados; el tipo y las medidas de los estanques se conservan.</p>
<div class="ojo">No uses los datos de prueba para decidir el manejo de un estanque.</div>` },
{ id: 'a-borrar', t: 'Exportar y borrar registros', k: 'borrar todo compartir exportar', h: `<p><b>Exportar informe</b>, dentro de la granja, saca el PDF o el Excel. <b>Exportar</b>, en la lista de clientes, saca el resumen como texto. En la cuenta de un cliente solo borra el administrador. <b>Borrar todo</b> borra los registros que estás viendo y pide escribir <b>BORRAR</b>. Para borrar un solo muestreo usa la papelera de su fila (con aviso).</p>` }
]},
{ n: 'Mis rangos', a: [
{ id: 'a-rangos', t: 'Ver y editar mis rangos', k: 'rangos editar bloqueados guardar valores por defecto exportar pdf', h: `
<p>La tabla muestra, por parámetro, el <b>aceptable</b> mínimo y máximo y el <b>óptimo</b> mínimo y máximo de la especie y el sistema elegidos.</p>
<ol><li>Los rangos están <b>bloqueados</b> para evitar cambios por un clic accidental.</li><li>Toca <b>✎ Editar rangos</b>, cambia los números y toca <b>Guardar mis rangos</b>. <b>Cancelar</b> deja todo como estaba.</li>
<li>Deja una casilla vacía si ese lado no tiene límite.</li></ol>
<p>Tus rangos se guardan para toda la cuenta y se marcan como «propio». <b>↺ Volver a los valores por defecto</b> quita tus rangos (con aviso). <b>Exportar mis rangos</b> los saca en PDF.</p>` },
{ id: 'a-fuente', t: 'De dónde salen los rangos', k: 'fuente documento referencia', h: `<p>Del documento «Parámetros de calidad de agua» (parámetros unificados) para cachama, tilapia nilótica, tilapia roja y basa, en sistemas convencionales y biofloc. Las sugerencias son orientativas; ante mortalidades, consulta a un profesional.</p>` }
]},
{ n: 'Preguntas frecuentes', a: [
{ id: 'a-faq', t: 'Preguntas frecuentes de AcuiMonitoreo', k: 'dudas', h: `
<h4>No veo mis clientes de Visita.</h4><p>Revisa que estés en la misma cuenta y toca Refrescar. Los clientes se sincronizan con la nube.</p>
<h4>¿Puedo cambiar un valor de una Visita desde Monitoreo?</h4><p>Sí: al guardar se actualiza el mismo informe de Visita. Solo el autor o el administrador pueden hacerlo.</p>
<h4>¿Por qué un parámetro no tiene medidor?</h4><p>Porque no tiene ningún valor medido en esa granja o estanque.</p>` }
]}
]};
