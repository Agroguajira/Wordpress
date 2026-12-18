/* Manual y ayuda · AcuiFeed (formulación por Cuadrado de Pearson) */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.feed = { titulo: 'AcuiFeed', cats: [
{ n: 'Primeros pasos', a: [
{ id: 'f-bienvenida', t: 'Bienvenida: qué hace AcuiFeed', k: 'formulacion alimento balanceado pearson', h: `
<p><b>AcuiFeed</b> formula alimento balanceado para peces con el método del <b>Cuadrado de Pearson</b>: dices cuánta proteína quieres y con qué materias primas, y te dice cuántos kilos poner de cada una.</p>
<table><tr><th>Pestaña</th><th>Para qué</th></tr>
<tr><td><b>Formular</b></td><td>Meta de proteína, cantidad a preparar, fuentes proteicas y energéticas, y resultado.</td></tr>
<tr><td><b>Inventario</b></td><td>Cuánto alimento alcanzas a preparar con lo que tienes en bodega.</td></tr>
<tr><td><b>Nutrición</b></td><td>Composición nutricional estimada de la mezcla.</td></tr>
<tr><td><b>Materias</b></td><td>Catálogo de materias primas de referencia y las tuyas.</td></tr></table>` }
]},
{ n: 'Botones, uno por uno', a: [
{ id: 'f-bt', t: 'Botones de Feed', k: 'botones formular inventario nutricion materias agregar compartir imprimir limpiar ordenar', h: `
<h3>Formular</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Valores de proteína (24 %, 32 %, 45 %…)</b></td><td>Escriben la proteína deseada. Cada uno dice para qué etapa es.</td></tr>
<tr><td><b>＋ Agregar materia prima</b></td><td>Abre la lista para marcar una o varias. Termina con <b>Aplicar</b>.</td></tr>
<tr><td><b>Crear nueva</b></td><td>Agrega una materia prima tuya con su proteína.</td></tr>
<tr><td><b>✕ de una materia</b></td><td>La saca de la fórmula.</td></tr>
<tr><td><b>Llevar a inventario</b></td><td>Pasa los kilos de la fórmula a Inventario.</td></tr>
<tr><td><b>Exportar</b></td><td>Envía la fórmula como texto (WhatsApp, correo, copiar), o la imprime y la guarda en PDF.</td></tr></table><h3>Inventario</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Exportar</b></td><td>Envía el resultado del inventario como texto.</td></tr>
<tr><td><b>Limpiar datos</b></td><td>Borra los kilos que escribiste.</td></tr></table><h3>Nutrición y Materias</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Formulación / Inventario</b></td><td>Elige de cuál mezcla quieres ver los nutrientes.</td></tr>
<tr><td><b>A – Z, Z – A, Proteína</b></td><td>Ordena la lista.</td></tr>
<tr><td><b>Listado / Cuadrícula</b></td><td>Cambia cómo se ven las materias primas.</td></tr>
<tr><td><b>Todas · Proteicas · Energéticas</b></td><td>Filtra por tipo.</td></tr>
<tr><td><b>Todas · AG · AUNAP · Propias</b></td><td>Filtra por el origen de los datos.</td></tr>
<tr><td><b>Lápiz</b></td><td>Cambia una materia prima tuya.</td></tr>
<tr><td><b>Papelera</b></td><td>Borra una materia prima tuya.</td></tr>
<tr><td><b>Expandir todo / Contraer todo</b></td><td>Abre o cierra todas las fichas.</td></tr></table>` }
]},
{ n: 'Formular', a: [
{ id: 'f-pasos', t: 'Paso a paso para formular', k: 'proteina deseada kilos fuentes proteicas energeticas resultado', h: `
<ol><li>Escribe la <b>proteína cruda deseada</b> (%) o toca un valor de referencia, y los <b>kilos a preparar</b>.</li>
<li>Elige una o varias <b>fuentes proteicas</b>. Si eliges varias, se usa su promedio y se reparten en partes iguales.</li>
<li>Elige una o varias <b>fuentes energéticas</b>, con el mismo criterio.</li>
<li>Lee el <b>resultado</b>: el porcentaje de inclusión y los kilos de cada ingrediente.</li></ol>
<div class="ojo">La proteína deseada debe quedar entre la de la fuente energética y la de la fuente proteica; si no, no se puede formular.</div>` },
{ id: 'f-pearson', t: '¿Qué es el Cuadrado de Pearson?', k: 'metodo formula partes', h: `
<p>Es un método para mezclar dos ingredientes y llegar a una proteína meta:</p>
<ul><li>Partes de fuente proteica = Meta − PC energética</li><li>Partes de fuente energética = PC proteica − Meta</li><li>% de cada grupo = partes del grupo ÷ partes totales × 100</li></ul>
<p><b>Ejemplo:</b> meta 32 %, torta de soya 45 % y maíz 8 %. Soya: 32 − 8 = 24 partes. Maíz: 45 − 32 = 13 partes. Total 37: soya 64,9 % y maíz 35,1 %.</p>` },
{ id: 'f-proteina', t: '¿Qué proteína usar?', k: 'tabla proteina etapa tilapia trucha alevinos levante engorde', h: `
<table><tr><th>Proteína</th><th>Etapa</th></tr>
<tr><td>50 %</td><td>Trucha · iniciación</td></tr><tr><td>48 %</td><td>Tilapia · reversión sexual (larvas)</td></tr>
<tr><td>45 %</td><td>Tilapia · alevinos de 5 a 15 g · Trucha · levante</td></tr><tr><td>40 %</td><td>Trucha · finalización</td></tr>
<tr><td>38 %</td><td>Tilapia · pre-levante, de 15 a 80 g</td></tr><tr><td>34 %</td><td>Tilapia · levante, de 80 a 150 g</td></tr>
<tr><td>32 %</td><td>Tilapia · engorde, de 120 a 250 g</td></tr><tr><td>30 %</td><td>Tilapia · engorde, de 150 g a cosecha</td></tr>
<tr><td>24 %</td><td>Tilapia · finalización, de 250 g a cosecha</td></tr></table>
<p>Son los niveles de los alimentos comerciales para peces que se venden en Colombia.</p>` }
]},
{ n: 'Inventario, nutrición y materias', a: [
{ id: 'f-inv', t: 'Inventario: cuánto alcanzo a preparar', k: 'inventario bodega disponible kilos mayor cantidad', h: `<p>Registra los kilos que tienes de cada materia prima. Con la proteína deseada de Formular, calcula la <b>mayor cantidad de alimento</b> que puedes preparar y cuál ingrediente se acaba primero.</p>` },
{ id: 'f-nut', t: 'Nutrición estimada', k: 'nutrientes energia fibra grasa', h: `<p>Muestra los nutrientes estimados de la mezcla (proteína, energía, grasa, fibra…). El método solo balancea la proteína: revisa energía, fibra, minerales y vitaminas según la especie y la etapa.</p>` },
{ id: 'f-mat', t: 'Materias primas: catálogo y agregar las tuyas', k: 'agregar materia prima catalogo aunap ordenar crear nueva', h: `
<p>El catálogo incluye la tabla de Agroindustriales de la Guajira y las materias primas del manual de la AUNAP (2020). Puedes ordenar de A a Z o por proteína.</p>
<p><b>Agregar materia prima</b>: nombre, proteína cruda (%) y tipo (proteica o energética). Queda guardada en este equipo y aparece en Formular, Inventario y Nutrición.</p>
<div class="nota">Los valores son de referencia. Si tienes el análisis de laboratorio de tu materia prima, úsalo.</div>` },
{ id: 'f-recom', t: 'Recomendaciones para preparar', k: 'pesar mezclar bascula', h: `<ul><li>Pesa con báscula.</li><li>Mezcla de forma homogénea.</li><li>Verifica energía, fibra, minerales y vitaminas.</li></ul>` }
]}
]};
