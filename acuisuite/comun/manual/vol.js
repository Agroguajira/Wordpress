/* Manual y ayuda · AcuiVol (volumen de estanques) */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.vol = { titulo: 'AcuiVol', cats: [
{ n: 'Primeros pasos', a: [
{ id: 'o-bienvenida', t: 'Bienvenida: qué hace AcuiVol', k: 'volumen estanque litros metros cubicos', h: `
<p><b>AcuiVol</b> calcula el volumen de agua de un estanque en m³ y litros, el área y el perímetro, y lo muestra en un modelo 3D con su nivel de agua.</p>
<ol><li>Elige la <b>forma</b> del estanque.</li><li>Elige la <b>unidad</b>: metros o centímetros.</li><li>Escribe las medidas.</li><li>Lee el <b>volumen de agua</b>, el área y el perímetro.</li></ol>` }
]},
{ n: 'Botones, uno por uno', a: [
{ id: 'o-bt', t: 'Botones de Volumen', k: 'botones forma metros centimetros pausar giro borrar', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Rectangular · Circular · Artesanal</b></td><td>Elige la forma del estanque. Cambian las medidas que debes escribir.</td></tr>
<tr><td><b>Metros / Centímetros</b></td><td>Elige en qué unidad vas a escribir las medidas.</td></tr>
<tr><td><b>Letras del dibujo (A, B, H1, H2…)</b></td><td>Toca una letra y se abre un cuadrito para escribir esa medida. Toca <b>Listo</b> o Enter: el campo de abajo se llena solo.</td></tr>
<tr><td><b>Pausar giro</b></td><td>Detiene o reanuda el giro del dibujo en 3D. También lo puedes girar con el dedo o el mouse.</td></tr>
<tr><td><b>Exportar</b></td><td>Envía las medidas y los resultados como texto por WhatsApp, correo, o para copiar.</td></tr>
<tr><td><b>Agregar a una granja</b></td><td>Pasa la forma y las medidas a los estanques de un cliente. Eliges el cliente, la granja y qué estanques son así.</td></tr>
<tr><td><b>Borrar datos</b></td><td>Deja las medidas en blanco.</td></tr></table>` }
]},
{ n: 'Formas de estanque', a: [
{ id: 'o-rect', t: 'Rectangular', k: 'rectangular largo ancho altura paredes rectas', h: `<p>Paredes rectas. Mide el <b>largo</b>, el <b>ancho</b>, la <b>altura total</b> y la <b>altura de agua</b>.</p>` },
{ id: 'o-circ', t: 'Circular (tanque o geotanque)', k: 'circular diametro cilindrico geotanque', h: `<p>Estanque cilíndrico. Mide el <b>diámetro</b> y las alturas (total y de agua).</p>` },
{ id: 'o-tierra', t: 'Artesanal / Jagüey (tronco de pirámide)', k: 'artesanal jaguey tierra taludes inferior superior', h: `
<p>Estanque en tierra con paredes inclinadas. Mide <b>largo y ancho superiores</b> (A, B), <b>largo y ancho inferiores</b> (C, D) y las alturas.</p>
<div class="ojo">Las medidas inferiores deben ser menores o iguales que las superiores.</div>` },
]},
{ n: 'Resultados y dudas', a: [
{ id: 'o-res', t: 'Leer los resultados', k: 'volumen litros area perimetro superficie 3d girar', h: `
<ul><li><b>Volumen de agua</b> en m³ y litros (1 m³ = 1.000 litros).</li><li><b>Área del agua</b> (superficie o espejo de agua).</li><li><b>Área total</b>, marcada «Para geomembrana»: fondo más paredes, es decir, lo que hay que forrar. Agrega un margen para el anclaje en la corona.</li><li><b>Perímetro</b>.</li></ul>
<p>El modelo 3D se puede girar arrastrando; <b>Pausar giro</b> lo detiene. <b>Borrar datos</b> limpia las medidas.</p>` },
{ id: 'o-faq', t: 'Preguntas frecuentes de AcuiVol', k: 'error altura agua supera', h: `
<h4>Dice «La altura de agua no puede superar la altura total».</h4><p>Revisa las dos alturas: el agua siempre es menor o igual que la altura del estanque.</p>
<h4>¿Para qué sirve el volumen?</h4><p>Para calcular la densidad de siembra, los tratamientos (cal, sal, medicamentos) y los recambios de agua.</p>` }
]}
]};
