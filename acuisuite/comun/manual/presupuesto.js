/* Manual y ayuda · Presupuesto y Proyección */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.presupuesto = { titulo: 'Presupuesto y Proyección', cats: [
{ n: 'Primeros pasos', a: [
{ id: 'p-bienvenida', t: 'Bienvenida: qué hace esta herramienta', k: 'inicio introduccion', h: `
<p><b>Presupuesto y Proyección</b> arma el presupuesto completo de un proyecto acuícola y calcula, con tus datos, cuántos alevinos y cuánto alimento necesitas, cuánto cuestan, cuándo comprarlos y cuándo se cosecha.</p>
<p>Tiene cinco pestañas que se usan en orden, de izquierda a derecha:</p>
<table><tr><th>Pestaña</th><th>Qué haces ahí</th></tr>
<tr><td><b>Proyección</b></td><td>Escribes la especie, la cantidad total de peces, el peso de cosecha, la mortalidad y el precio. Calcula semana a semana el crecimiento y el alimento.</td></tr>
<tr><td><b>Presupuesto</b></td><td>Lista de bienes y servicios por categoría, con unidad, cantidad y precio. Aquí defines el plan de estanques y ciclos.</td></tr>
<tr><td><b>Costos de insumos</b></td><td>Costo del alimento y los alevinos por año, por etapa y por estanque, y los bultos a comprar cada mes.</td></tr>
<tr><td><b>Ciclos de Cosecha</b></td><td>Calendario con una fila por estanque: cuándo se siembra y cuándo se cosecha.</td></tr>
<tr><td><b>Guardados</b></td><td>Tus presupuestos guardados: abrir, duplicar o borrar.</td></tr></table>
<div class="nota">Cada vez que abres la herramienta empieza <b>en blanco</b>. Tus presupuestos están en <b>Guardados</b>.</div>` },
{ id: 'p-pasos', t: 'Paso a paso: tu primer presupuesto', k: 'tutorial como empezar', h: `
<ol><li>En <b>Presupuesto</b>, llena los datos del proyecto: nombre, tipo de proyecto, ubicación, responsable y fecha.</li>
<li>En el <b>plan</b> pon el número de estanques, de cuántos en cuántos se siembra, cada cuánto hay una siembra, el mes y año de la primera siembra y los ciclos del presupuesto.</li>
<li>Ve a <b>Proyección</b>: elige la especie y escribe la <b>cantidad total de peces</b> para todos los ciclos, el peso de cosecha, la mortalidad y el precio de venta.</li>
<li>Si cultivas otra especie en algunos estanques, toca <b>＋ Agregar especie</b> y llena su Proyección.</li>
<li>Toca <b>Pasar al presupuesto</b>: se llenan los bultos de alimento de cada etapa.</li>
<li>Vuelve a <b>Presupuesto</b> y escribe los precios y las demás compras (estanques, equipos, mano de obra…).</li>
<li>Revisa <b>Costos de insumos</b> y <b>Ciclos de Cosecha</b>.</li>
<li>Toca <b>Guardar</b>. Para entregarlo toca <b>Exportar</b> y escoge PDF o Excel.</li></ol>` }
]},
{ n: 'Botones, uno por uno', a: [
{ id: 'p-bt-proy', t: 'Botones de Proyección', k: 'botones proyeccion agregar especie ocultar tablas pasar al presupuesto tabla alimentacion', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Tarjeta de una especie</b></td><td>Abre la proyección de esa especie. En el cuadro <b>estanques</b> escribes cuántos tiene: queda igual en Costos de insumos, Ciclos de Cosecha y Presupuesto.</td></tr>
<tr><td><b>＋ Agregar especie</b></td><td>Suma otra especie al proyecto.</td></tr>
<tr><td><b>× de la tarjeta</b></td><td>Quita esa especie. Sus estanques pasan a la principal.</td></tr>
<tr><td><b>Ocultar tablas / Mostrar tablas</b></td><td>Esconde o muestra los cuadros de arriba.</td></tr>
<tr><td><b>Ciclos</b></td><td>Cambia cuántos ciclos de cultivo tiene el presupuesto.</td></tr>
<tr><td><b>Pasar al presupuesto</b></td><td>Escribe los bultos de cada etapa en las líneas de alimento, con sus precios y el del alevino.</td></tr>
<tr><td><b>Tabla de Alimentación</b></td><td>Abre la tabla semana por semana. Se cierra con <b>✕ Cerrar</b>.</td></tr></table>` },
{ id: 'p-bt-pre', t: 'Botones de Presupuesto', k: 'botones presupuesto categoria item enlace subir bajar unidad jornal llenar traer guardar exportar', h: `
<h3>Arriba</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Nuevo presupuesto</b></td><td>Empieza otro. Si hay cambios sin guardar, te pregunta.</td></tr>
<tr><td><b>Guardar</b></td><td>Guarda el presupuesto en el equipo y en la nube. Después de la primera vez, cada cambio se guarda solo.</td></tr>
<tr><td><b>Historial</b></td><td>Muestra quién cambió qué y permite deshacerlo.</td></tr>
<tr><td><b>Guardar como nuevo</b></td><td>Guarda una copia; el original no cambia.</td></tr>
<tr><td><b>Traer de Excel o imagen</b></td><td>Pega filas copiadas, un pantallazo de la tabla, o abre el archivo.</td></tr>
<tr><td><b>Exportar</b></td><td>Escoges <b>PDF</b> o <b>Excel</b>. El PDF tiene vista previa y tamaño de hoja. Los dos se descargan o se comparten.</td></tr></table><h3>En la tabla</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>▲ ▼ de la categoría</b></td><td>Sube o baja la categoría completa.</td></tr>
<tr><td><b>Lápiz</b></td><td>Le cambia el nombre a la categoría.</td></tr>
<tr><td><b>Papelera de la categoría</b></td><td>La quita con sus ítems, con aviso antes.</td></tr>
<tr><td><b>＋ Agregar ítem</b></td><td>Agrega una línea a esa categoría.</td></tr>
<tr><td><b>＋ Agregar categoría</b></td><td>Crea una categoría nueva al final.</td></tr>
<tr><td><b>Mes</b></td><td>El mes en que se compra. Alimenta el Cronograma de inversión.</td></tr>
<tr><td><b>Unidad</b></td><td>Und, Jornal, Día, Hora, Mes, Viaje, Global, Bulto, Rollo y, al final, m, m², m³, kg, L y gal.</td></tr>
<tr><td><b>Cadena o enlace del ítem</b></td><td>Guarda la página del producto. Si ya tiene, muestra la foto y el precio, y lleva a la tienda.</td></tr>
<tr><td><b>▲ ▼ del ítem</b></td><td>Cambia el ítem de lugar.</td></tr>
<tr><td><b>✕ del ítem</b></td><td>Lo quita.</td></tr>
<tr><td><b>Llenar alimento con lo que pide la Proyección</b></td><td>Escribe los bultos según la Proyección. Si ya tenías cantidades, te pregunta antes de cambiarlas.</td></tr>
<tr><td><b>Buscar links guardados</b></td><td>Pone el link de compra a los productos que ya lo tenían en otro de tus presupuestos.</td></tr>
<tr><td><b>Unir con la…</b></td><td>Sale cuando una categoría está repetida. Deja una sola, con sus precios y links.</td></tr></table>` },
{ id: 'p-bt-ins', t: 'Botones de Costos de insumos y Ciclos de Cosecha', k: 'botones insumos ciclos traer proyeccion alternar año gantt', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Traer de Proyección</b></td><td>Copia los peces, la mortalidad y los precios. Si un precio es distinto al que escribiste, te pregunta.</td></tr>
<tr><td><b>Todos igual</b></td><td>Pone la misma especie en todos los estanques.</td></tr>
<tr><td><b>Alternar especies</b></td><td>Reparte los estanques una especie y una especie.</td></tr>
<tr><td><b>Especie de un estanque</b></td><td>Cambia la especie de ese estanque.</td></tr>
<tr><td><b>Sembrar de</b></td><td>Cuántos estanques se siembran al tiempo.</td></tr>
<tr><td><b>Una siembra cada</b></td><td>Cuántos meses pasan entre una siembra y la siguiente.</td></tr>
<tr><td><b>Botones de los años</b></td><td>Muestran el calendario de ese año.</td></tr></table>` },
{ id: 'p-bt-gua', t: 'Botones de Guardados', k: 'botones guardados todos borradores papelera abrir', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Todos · Guardados · Borradores</b></td><td>Filtra la lista.</td></tr>
<tr><td><b>Ordenar por</b></td><td>Más recientes (así empieza), más antiguos, últimos cambios, nombre, mayor o menor valor.</td></tr>
<tr><td><b>Cuadrícula · Lista · Tabla</b></td><td>Forma de ver los presupuestos. En la tabla, toca un título para ordenar por esa columna.</td></tr>
<tr><td><b>Tarjeta</b></td><td>Abre ese presupuesto. Abajo, en verde, está su gran total.</td></tr>
<tr><td><b>Papelera roja</b></td><td>Lo elimina. Pide escribir BORRAR. Solo le sale al súper usuario o al administrador de la cuenta.</td></tr>
<tr><td><b>● está adentro</b></td><td>Esa persona tiene abierto ese presupuesto en este momento.</td></tr>
<tr><td><b>Nuevo presupuesto</b></td><td>Empieza otro.</td></tr></table>` }
]},
{ n: 'Proyección', a: [
{ id: 'p-proy', t: 'Llenar la Proyección del cultivo', k: 'especie peces peso cosecha mortalidad precio venta otros costos', h: `
<table><tr><th>Campo</th><th>Qué escribir</th></tr>
<tr><td><b>Especie a cultivar</b></td><td>Tilapia roja, Tilapia nilótica, Cachama o Basa. Cada especie tiene su propia tabla de crecimiento y alimento.</td></tr>
<tr><td><b>Cantidad de peces a cultivar</b></td><td>El <b>total de peces de esa especie para todos los ciclos del presupuesto</b>. Ejemplo: 30.000 peces en 6 ciclos son 5.000 por siembra.</td></tr>
<tr><td><b>Peso de cosecha</b></td><td>El peso al que vas a vender cada pez, en gramos.</td></tr>
<tr><td><b>Mortalidad esperada</b></td><td>Porcentaje de peces que esperas perder en el ciclo. Reduce los kilos cosechados y el alimento.</td></tr>
<tr><td><b>Precios: Alevino</b></td><td>Lo que vale <b>cada alevino</b> de esa especie. Se multiplica por la cantidad de peces y suma al costo total.</td></tr>
<tr><td><b>Precios del alimento</b></td><td>Lo que vale el bulto de 40 kg en cada etapa: Inicio, Levante, Pre-engorde y Engorde.</td></tr>
<tr><td><b>Precio de venta ($/kg)</b></td><td>Lo que te pagan por kilo. Sirve para la proyección económica.</td></tr>
<tr><td><b>Otros costos</b></td><td>Costos que no son alimento ni alevinos, para estimar la utilidad.</td></tr></table>
<p>La Proyección empieza <b>vacía</b>: sin peces, mortalidad ni precios. Al escribir la cantidad de peces se calcula todo. Solo el peso de cosecha viene puesto, según la especie.</p>
<p>La tabla muestra semana a semana el peso promedio, la biomasa, el alimento diario y la etapa (inicio, levante, pre-engorde y engorde). Abajo, <b>Consumo de alimento por etapa</b> da los kilos y bultos de cada etapa para la cantidad de peces que escribiste.</p>
<p><b>Los precios pasan solos al Presupuesto.</b> El del alevino va a la línea de alevinos de su especie y los del alimento a la línea de cada etapa. Si en el Presupuesto ya escribiste otro precio a mano, te pregunta antes de cambiarlo.</p>
<div class="ojo">No sumes los alevinos en <b>Otros costos</b>: ya tienen su propio campo y quedarían dos veces.</div>
<div class="nota">La cantidad de la Proyección y la línea de <b>Alevinos</b> del presupuesto son el mismo número: si cambias una, cambia la otra.</div>` },
{ id: 'p-camaron', t: 'Camarón en la Proyección y el Presupuesto', k: 'camaron vannamei litopenaeus postlarva postlarvas especie', h: `
<p>En <b>Especie a cultivar</b> y en <b>＋ Agregar especie</b> está <b>Camarón</b> (Litopenaeus vannamei). Con camarón los textos dicen <b>postlarvas</b> y <b>camarones</b> en vez de alevinos y peces.</p>
<p>El peso por semana parte de la postlarva y llega a unos 23 g en 24 semanas; el alimento va de 12 % a 1,9 % de la biomasa. Es una curva de referencia de cultivo semi-intensivo: ajusta el <b>peso de cosecha</b> y la <b>mortalidad</b> a tu granja.</p>` },
{ id: 'p-especies', t: 'Varias especies en el mismo proyecto', k: 'agregar especie quitar especie estanques alternar', h: `
<ol><li>En Proyección toca <b>＋ Agregar especie</b> y elige la especie.</li><li>Escribe cuántos estanques tiene cada una en su tarjeta. Al comienzo se reparten alternados.</li><li>En <b>Especie de cada estanque</b>, debajo de las tarjetas, escoges qué siembras en cada uno. <b>Alternar</b> las intercala y <b>Seguidos</b> pone juntos los de la misma especie, con las mismas cantidades. Si después cambias una cantidad, se respeta lo que escogiste y solo cambian los estanques que hagan falta.</li>
<li>Toca la tarjeta de cada especie para llenar <b>su propia Proyección</b>: cada una guarda sus datos. Los <b>precios del alimento</b> que ya escribiste en una especie se copian a las demás; si los cambias en una, no se cambian los que ya tenga otra.</li>
<li>Con la <b>×</b> de la tarjeta quitas una especie; sus estanques pasan a la especie principal.</li></ol>
<p>La tabla comparativa muestra, por especie: peso de cosecha, peces por estanque, mortalidad, alimento y cosecha por estanque, conversión (FCA) y precio.</p>` },
{ id: 'p-alimento', t: 'Cuadro «Alimento por etapa» y Pasar al presupuesto', k: 'bultos comprar total etapas pasar presupuesto comprobacion ciclos', h: `
<p>Debajo de las especies está el cuadro <b>Alimento por etapa</b>. Muestra el alimento de <b>todos los ciclos del presupuesto</b>, por especie y por etapa, en kilos y bultos de 40 kg.</p>
<ul><li>En cada especie dice el total de peces y en cuántas siembras se reparte (por ejemplo «30.000 peces en total · 6 siembras de 5.000»).</li>
<li><b>Ciclos</b>: puedes cambiar ahí mismo cuántos ciclos tiene el presupuesto.</li>
<li><b>Total general</b>: la suma de todas las especies.</li><li><b>Bultos a comprar</b>: los bultos redondeados hacia arriba por etapa.</li>
<li>La línea verde <b>Cuadra con las Proyecciones</b> confirma que el total es la suma de las Proyecciones de cada especie. Si falta escribir la cantidad de peces o algo no cuadra, en su lugar sale un aviso amarillo que dice qué pasa. Si dejas la mortalidad vacía, se toma como 0 %.</li></ul>
<p><b>Pasar al presupuesto</b> escribe esos bultos en las líneas de alimento del Presupuesto (inicio, levante, pre-engorde y engorde). Si ya tenían cantidades, te pregunta antes de cambiarlas.</p>
<div class="nota">Ejemplo: Tilapia roja 30.000 peces = 306,4 bultos y Tilapia nilótica 30.000 = 412,3 bultos. El total es 718,7 bultos y se compran 721.</div>` }
]},
{ n: 'Presupuesto', a: [
{ id: 'p-datos', t: 'Datos del proyecto', k: 'nombre tipo proyecto ubicacion responsable fecha', h: `
<p>Arriba de la tabla llenas: <b>Nombre del proyecto</b>, <b>Tipo de proyecto</b> (Piscícola, Acuapónico, Camaronícola, Ganadero, Avícola, Porcícola, Agrícola u Otro), <b>Ubicación</b>, <b>Responsable</b> y <b>Fecha</b>. Salen en el encabezado del PDF y del Excel.</p>` },
{ id: 'p-plan', t: 'El plan: estanques, siembras y ciclos', k: 'numero estanques sembrar de una siembra cada primera siembra año inicio ciclos años proyectar aumento precios', h: `
<table><tr><th>Campo</th><th>Significado</th></tr>
<tr><td><b>N.º de estanques</b></td><td>Cuántos estanques tiene el proyecto (máximo 60). Se escriben en la <b>Proyección</b>, en la tarjeta de cada especie, y pasan solos a Costos de insumos, Ciclos de Cosecha y Presupuesto.</td></tr>
<tr><td><b>Sembrar de</b></td><td>Cuántos estanques se siembran juntos (un grupo). Ej.: de 2 en 2.</td></tr>
<tr><td><b>Una siembra cada</b></td><td>Meses entre una siembra y la siguiente. En automático se reparte para que haya cosecha seguida.</td></tr>
<tr><td><b>Primera siembra</b> y <b>Año de inicio</b></td><td>Cuándo arranca el proyecto.</td></tr>
<tr><td><b>Ciclos de cultivo en el presupuesto</b></td><td>Cuántas siembras incluye el presupuesto. <b>1 ciclo = 1 siembra de 6 meses</b>. Los ciclos siguen el orden de los grupos: grupo 1, grupo 2… y al terminar la ronda vuelve a empezar.</td></tr>
<tr><td><b>Años a proyectar</b></td><td>Años que muestran los costos y el calendario (1 a 15).</td></tr>
<tr><td><b>Aumento de precios por año</b></td><td>Inflación estimada para los años siguientes.</td></tr></table>
<div class="nota">Ejemplo: 12 estanques, sembrar de 2 en 2, una siembra cada mes y 6 ciclos = siembras de enero a junio y la última cosecha en diciembre.</div>` },
{ id: 'p-tabla', t: 'La tabla del presupuesto', k: 'items descripcion unidad cantidad precio unitario total categorias flechas enter', h: `
<p>El presupuesto se organiza por <b>categorías</b> (Infraestructura, Maquinaria y equipos, Materia prima e insumos…). Cada fila es un bien o servicio con <b>Descripción</b>, <b>Unidad</b>, <b>Cantidad</b> y <b>Precio unitario</b>. El total se calcula solo.</p>
<ul><li><b>＋ Agregar ítem</b> en cada categoría y <b>＋ Agregar categoría</b> al final.</li>
<li><b>Mes</b>, la columna a la izquierda de Unidad: Mes 1, Mes 2, Mes 3… Mes 1 es el de la primera compra. Con ese mes se arma solo el <b>Cronograma de inversión</b>. Con la categoría cerrada se ve de qué mes a qué mes va. También sale en el PDF y en el Excel. Con borde punteado es automático; escoge otro si lo necesitas.</li>
<li>Las <b>flechas</b> suben o bajan una fila o una categoría. Ese orden es el mismo del PDF y del Excel.</li>
<li><b>Enter</b> pasa al mismo campo de la fila de abajo; <b>Shift+Enter</b>, a la de arriba.</li>
<li>Unidades: Und, m, m², m³, kg, L, gal, bulto, rollo, global, mes, día, hora, viaje.</li>
<li>El lápiz cambia el nombre de una categoría; la papelera borra (con aviso).</li></ul>` },
{ id: 'p-excel', t: 'Traer filas de Excel o de una imagen', k: 'excel copiar pegar importar xlsx csv imagen foto pantallazo tabla ctrl v columnas', h: `
<h3>Tres formas</h3><ul><li><b>Copiar y pegar filas</b>: cópialas en Excel y, en la pestaña Presupuesto, presiona <b>Ctrl + V</b>. Si copias también los títulos, reconoce mejor las columnas.</li>
<li><b>Pegar una imagen</b>: copia un pantallazo de la tabla y pégalo igual. También sirve una foto.</li>
<li><b>Elegir el archivo</b>: toca <b>Traer de Excel o imagen</b> y escoge el .xlsx, el .csv o la foto. Si el libro tiene varias hojas, eliges cuál.</li></ul>
<h3>Antes de agregar</h3><ul><li>Ves cada fila con su descripción, unidad, cantidad, precio y total. Puedes corregirla, o quitarle el chulo para no traerla.</li>
<li><b>Va en</b>: la categoría donde queda. Si el Excel tiene una que no existe, se crea.</li><li><b>Lo que ya hay</b>: se deja, o se reemplaza.</li>
<li>El total se compara con el de tu tabla y avisa si no es igual.</li><li>Si una columna quedó mal, la cambias en <b>¿Una columna quedó mal?</b></li></ul>
<p>Los títulos, las filas vacías y los subtotales no entran como ítems. El mes de compra pasa al <b>Cronograma de inversión</b>. Si te equivocas, toca <b>Deshacer</b>.</p>
<div class="ojo">De una imagen puede salir mal alguna letra o número. Compárala con la imagen que aparece arriba. Para que lea mejor: solo la tabla, de frente y con buena luz. Las palabras conocidas (para, peces, proteína, Kg…) se corrigen solas, y debajo ves qué decía la imagen. Lo dudoso sale como <b>Revisa</b>.</div>
<h3>Si una categoría quedó repetida</h3><p>Toca <b>Unir con la…</b>, junto a su nombre. Si un ítem está en las dos con cantidades distintas, escoges cuál queda. Los precios y los links se conservan, y puedes tocar <b>Deshacer</b>.</p>
<div class="nota">La imagen se lee en tu equipo; no se envía a ninguna parte. La primera vez necesita internet para cargar el lector.</div>` },
{ id: 'p-gan', t: 'Cronograma de inversión', k: 'gantt cronograma barras meses inversion mes arranque duracion actividades flujo', h: `
<p>Muestra en qué mes empieza cada ítem del presupuesto, cuánto dura y cuánto se invierte cada mes. Se arma solo con los ítems que tienen cantidad o precio.</p>
<h3>Cómo escoge el mes</h3><ul><li>Si el ítem vino de Excel con <b>mes de compra</b>, usa ese.</li><li>Los <b>alevinos</b> y el <b>alimento</b> siguen las siembras de Ciclos de Cosecha.</li><li>Los demás, según su categoría: la infraestructura al comienzo, los equipos antes de la siembra.</li></ul>
<h3>Cómo cambiarlo</h3><ul><li>Toca una barra, escoge el mes, el <b>día de compra</b> si lo sabes, y cuántos meses dura. El día sale en la barra, en el PDF y en el Excel.</li><li>En el computador puedes arrastrarla, o estirarla del borde derecho.</li><li><b>Las compras arrancan en</b> mueve el mes 1. El cronograma arranca en el mes de la primera compra, sin meses vacíos antes.</li><li>También puedes escoger el mes en la columna <b>Mes de compra</b> de la tabla del Presupuesto: es el mismo dato.</li><li><b>Ordenar automático</b> quita los meses que pusiste a mano.</li></ul>
<p>Cada etapa del alimento tiene su color: inicio azul, levante amarillo, pre-engorde naranja y engorde verde. Los alevinos van en morado.</p>
<p>Abajo salen la <b>inversión del mes</b> y el <b>acumulado</b>. El valor de un ítem se reparte por igual entre sus meses; el del alimento, según los bultos de cada mes. Sale también en el PDF y como hoja del Excel.</p>` },
{ id: 'p-enlazadas', t: 'Líneas de alevinos y alimento', k: 'alevinos alimento inicio levante preengorde engorde enlazadas compra', h: `
<p>Las líneas de <b>Alevinos</b> y de <b>Alimento</b> (inicio, levante, pre-engorde, engorde) están enlazadas con los cálculos: son la compra de <b>todos los estanques en todos los ciclos</b> del presupuesto. Con ellas se calculan Costos de insumos y Ciclos de Cosecha.</p>
<ul><li>La cantidad de alevinos es el total de la especie; se reparte por siembra.</li><li>Los bultos se reparten en partes iguales entre los estanques y, dentro del ciclo, según las semanas de la Proyección.</li>
<li>Con varias especies hay una línea de alevinos por especie. Al agregar una, solo se suman sus alevinos: el alimento no se repite.</li>
<li>El alimento también se reconoce por su proteína: <b>45 % inicio, 34 % levante, 30 % pre-engorde y 24 % engorde</b>.</li>
<li>Las cantidades que trajiste de Excel o de una imagen no cambian sin preguntarte.</li></ul>
<div class="ojo">Si Costos de insumos o Ciclos de Cosecha salen vacíos, falta poner una cantidad en la línea de alevinos o de alimento.</div>` },
{ id: 'p-enlace', t: 'Enlace al producto en la tienda', k: 'link url mercado libre tienda foto producto', h: `
<p>En cada ítem, el ícono de <b>enlace</b> (en Acciones) guarda el link de la tienda del producto. Queda verde cuando tiene enlace.</p>
<ul><li>En el computador, al pasar el cursor se ve la foto, el nombre y el precio del producto; al hacer clic se abre la tienda.</li><li>Algunas tiendas no dejan ver su producto desde otra página. En ese caso sale el nombre y el precio que pusiste en el presupuesto, y salen dos botones: <b>Buscar foto</b> abre la búsqueda de imágenes con el nombre del producto; copias una igual (clic derecho › Copiar imagen) y tocas <b>Pegar foto</b> (o Ctrl + V). También puedes usar <b>Poner foto</b> con una del equipo. La foto queda guardada <b>para ese enlace</b>: les sale a todos los que usen el mismo enlace.</li><li>Para Mercado Libre, el dueño pega la clave de su aplicación en el Panel › Sistema › Mercado Libre.</li><li>Si el producto ya tenía link en otro de tus <b>presupuestos guardados</b>, se lo pone solo al escribirlo o al traerlo de Excel. Para uno que ya tienes hecho, toca <b>Buscar links guardados</b>.</li><li>Tiene que ser el mismo producto y con los mismos números: 2 hp no toma el link de 1 hp. Si está en varios, usa el del presupuesto más reciente. El precio no se copia.</li><li>En el celular, al tocarlo aparece la tarjeta con <b>Ir al producto</b>, <b>Cambiar enlace</b> o <b>Quitar</b>.</li></ul>` },
{ id: 'p-nuevo', t: 'Nuevo presupuesto, Guardar y Guardar como nuevo', k: 'guardar borrador nuevo', h: `
<ul><li><b>Guardar</b>: guarda en este equipo y en la nube.</li><li><b>Guardar como nuevo</b>: crea una copia con otro número, sin cambiar el original.</li>
<li>La primera vez tocas <b>Guardar</b>. Desde ahí <b>cada cambio se guarda solo</b>: arriba dice <b>✓ Guardado</b>.</li>
<li><b>Nuevo presupuesto</b>: empieza en blanco. Si el que tienes nunca se ha guardado, te pregunta.</li>
<li>Si sales sin guardar uno nuevo, queda como <b>Borrador</b> en Guardados.</li></ul>` },
{ id: 'p-tope', t: 'Estanques por especie y granja del proyecto', k: 'tope limite estanques asignados especies suma mi granja formular para proyecto nuevo', h: `
<p>En <b>Proyección</b>, la suma de los estanques de todas las especies no pasa de los que tienes. Si tienes 6, con 3 de Tilapia Roja y 3 de Nilótica, y subes Roja a 4, Nilótica baja sola a 2. Con más especies baja la que más estanques tenga.</p><p><b>Proyecto nuevo:</b> escribe el total en <b>Estanques del proyecto</b> y reparte cuántos tiene cada especie. El total pasa solo a la cantidad del geotanque o estanque en el <b>Presupuesto</b>. También al revés: si allá pones 12, la Proyección no deja pasar de 12. Si hay varios tipos de estanque en el Presupuesto, se suman.</p>
<ul><li><b>Cuenta de un cliente</b>: el tope son los estanques que tiene asignados.</li><li><b>Equipo de trabajo</b>: en <b>Formular para</b> escoges <b>Proyecto nuevo</b>, tu granja o la de un cliente.</li><li>En un presupuesto ya guardado sale <b>Editando</b> y su nombre.</li><li>Si un presupuesto de antes se pasa, sale un aviso amarillo para corregirlo. Sus datos no cambian solos.</li></ul>` },
{ id: 'p-juntos', t: 'Varias personas en el mismo presupuesto', k: 'juntos equipo linea al mismo tiempo socio avisos conflicto quien esta historial deshacer recuperar sin internet', h: `
<p>Tú, tu socio y los demás pueden abrir el <b>mismo presupuesto a la vez</b>. Se guarda dato por dato, así nadie borra lo del otro.</p>
<ul><li><b>Quién está</b>: junto al nombre del presupuesto salen las personas que están adentro. En la tabla se marca la fila que cada una está cambiando.</li>
<li><b>Los cambios de los demás</b> aparecen solos en unos segundos, sin recargar y sin quitarte el campo donde escribes.</li>
<li><b>Avisos</b>: «Juan actualizó 3 precios en Infraestructura», «Marlon agregó Malla gallinera». Con <b>Ver</b> vas a lo que cambió y con <b>Recuperar</b> vuelve lo que borraron.</li>
<li><b>Los dos cambiaron el mismo dato</b>: queda el último y sale un aviso con los dos valores. Toca <b>Volver a lo mío</b> o <b>Dejar así</b>.</li>
<li><b>Historial</b>: quién cambió qué, con fecha y hora. <b>Deshacer</b> devuelve ese cambio sin tocar los demás.</li>
<li><b>Sin internet</b> sigues trabajando. Al volver la señal, tus cambios se unen con los de los demás.</li>
<li>Al volver a entrar ves lo que cambió <b>desde la última vez</b>.</li></ul>
<div class="nota"><b>Permisos:</b> edita todo el que tenga acceso a Presupuesto. Borrar un presupuesto guardado solo lo hace el súper usuario o, en la cuenta de un cliente, su administrador.</div>` }
]},
{ n: 'Costos de insumos', a: [
{ id: 'p-insumos', t: 'Qué muestra Costos de insumos', k: 'costo por año etapa estanque compras por ciclo', h: `
<p>Toma las compras de alevinos y alimento del presupuesto y las reparte en el tiempo:</p>
<ul><li><b>Costo por año</b>: alevinos, kilos de alimento, bultos y valor de cada año (con el aumento de precios).</li>
<li><b>Etapas</b>: kilos y valor de cada etapa del alimento.</li><li><b>Por estanque</b>: lo que le toca a cada estanque.</li>
<li><b>Compras por ciclo</b>: qué se compra en cada siembra.</li></ul>
<p><b>Traer de Proyección</b> copia los peces, la mortalidad y los precios desde la Proyección.</p>` },
{ id: 'p-bultosmes', t: 'Bultos a comprar por mes', k: 'mes bultos compras calendario millones valor', h: `
<p>La tabla <b>Bultos a comprar por mes</b> tiene las etapas en filas y los meses en columnas, con el total del año. Usa los botones de año para cambiar de año.</p>
<ul><li>Los meses sin estanques en esa etapa salen con «—».</li><li>Al comprar, <b>redondea hacia arriba</b>.</li>
<li>El valor está en millones de pesos (M). Pasa el cursor por un valor para ver la cifra exacta.</li></ul>` },
{ id: 'p-asig', t: 'Especie de cada estanque', k: 'asignar especie estanque todos igual alternar', h: `<p>Con varias especies, aquí eliges la especie de cada estanque. <b>Todos igual</b> pone la misma en todos y <b>Alternar especies</b> las intercala.</p>` }
]},
{ n: 'Ciclos de Cosecha', a: [
{ id: 'p-gantt', t: 'Leer el calendario de siembras y cosechas', k: 'gantt calendario siembra cosecha filas estanque', h: `
<p>Hay <b>una fila por estanque</b> y una columna por mes. Las filas del mismo grupo de siembra tienen el mismo sombreado.</p>
<ul><li>La etiqueta <b>Siembra</b> marca el inicio de cada ciclo; al pasar el cursor ves la foto de la especie y los alevinos.</li><li>Las celdas oscuras <b>Cosecha</b> marcan la cosecha.</li>
<li>Si en el mismo mes se cosecha y se vuelve a sembrar, salen las dos etiquetas.</li><li>La columna <b>Cosechas</b> cuenta los estanques cosechados.</li></ul>` }
]},
{ n: 'Guardados', a: [
{ id: 'p-categorias', t: 'Presupuestos guardados por tipo de proyecto', k: 'categoria tipo proyecto clasificar organizar piscicola acuaponico ganadero filtrar color', h: `
<p>En <b>Guardados</b> los presupuestos se organizan solos por su <b>Tipo de proyecto</b>: Piscícola, Acuapónico, Camaronícola, Ganadero, Avícola, Porcícola, Agrícola u Otro. Cada tipo tiene su color.</p>
<ul><li><b>Filtrar</b>: toca el tipo. El número dice cuántos tiene, y solo salen los tipos que tienen presupuestos. Se combina con el buscador y con Guardados o Borradores.</li><li><b>Cambiarlo</b>: abre el presupuesto y escoge otro en el cuadro <b>Tipo de proyecto</b>. En Guardados cambia solo.</li></ul>` },
{ id: 'p-guardados', t: 'Abrir, duplicar y borrar presupuestos', k: 'guardados lista abrir duplicar borrar BORRAR', h: `
<p>Cada presupuesto tiene un número (N.º 0001…), nombre, fecha y total.</p>
<ul><li><b>Abrir</b> lo carga para seguir trabajando.</li><li><b>Duplicar</b> crea una copia.</li>
<li><b>Borrar</b> pide escribir <b>BORRAR</b>, porque se borra con su proyección, costos y ciclos en este equipo y en la nube.</li></ul>` }
]},
{ n: 'Informes', a: [
{ id: 'p-pdf', t: 'Exportar: PDF, Excel y vista previa', k: 'pdf excel exportar vista previa compartir carta tabloide', h: `
<p>Toca <b>Exportar</b> y escoge el formato.</p><ul><li><b>PDF</b>: sale la pestaña en la que estás. Eliges carta o tabloide, horizontal o vertical, y con <b>Vista previa</b> lo ves antes. El documento entra completo en cualquier tamaño: si se pasa por poco, se ajusta a una hoja; si es largo, sigue en más hojas. El encabezado lleva el logo de Agroindustriales de la Guajira.</li>
<li><b>Excel</b>: hojas PRESUPUESTO, Costos Insumos, Proyección Cosecha y Cronograma de inversión, con los colores de la plantilla y fórmulas.</li>
<li><b>Descargar</b> o <b>Compartir</b> (WhatsApp, correo, Drive).</li></ul>
<div class="ojo">Costos de insumos y Ciclos no se exportan mientras estén vacíos. Si hay ítems sin cantidad o sin precio, sale el aviso <b>Faltan: …</b> con <b>Completar ahora</b>: la vista previa se ve, pero Descargar y Compartir quedan en gris hasta completarlos.</div>` }
]},
{ n: 'Preguntas frecuentes', a: [
{ id: 'p-faq', t: 'Preguntas frecuentes del presupuesto', k: 'dudas bultos no cuadra', h: `
<h4>El total de bultos no me cuadra con la Proyección.</h4><p>Revisa que en la Proyección hayas escrito el <b>total</b> de peces de la especie para todos los ciclos, y el número de ciclos en el cuadro Alimento por etapa. La línea verde «Cuadra con las Proyecciones» confirma la suma.</p>
<h4>¿Por qué el presupuesto sale en blanco al abrir?</h4><p>Es a propósito: cada vez empieza en blanco. Tus presupuestos están en Guardados.</p>
<h4>¿Qué es un ciclo?</h4><p>Una siembra de 6 meses. N ciclos van desde la primera siembra hasta la cosecha de la siembra N.</p>
<h4>¿Por qué cambió la cantidad de alevinos?</h4><p>Porque cambiaste la cantidad de peces en la Proyección: los dos números siempre son iguales.</p>` }
]}
]};
