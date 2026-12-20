/* Manual y ayuda · AcuiForm (embutido de chorizo de pescado) */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.form = { titulo: 'AcuiForm', cats: [
{ n: 'Primeros pasos', a: [
{ id: 'm-bienvenida', t: 'Bienvenida: qué hace AcuiForm', k: 'chorizo pescado embutido ingredientes', h: `
<p><b>AcuiForm</b> calcula los ingredientes del <b>chorizo de pescado</b> a partir del peso de la pasta de pescado.</p>
<ol><li>Escribe el peso de la <b>pasta de pescado</b>.</li><li>Elige <b>g</b> o <b>kg</b>.</li><li>Lee la cantidad de cada ingrediente y la <b>mezcla total</b>.</li></ol>` },
{ id: 'm-tabla', t: 'Cómo se calculan los ingredientes', k: 'porcentaje base pasta total', h: `<p>Cada ingrediente es un <b>porcentaje sobre el peso de la pasta de pescado</b> (la pasta es la base 100 %). Por ejemplo, con 1.000 g de pasta la mezcla total da 1.355 g. En el computador, la barra de color de cada fila muestra cuánto lleva ese ingrediente comparado con los demás.</p><p><b>Cómo queda la mezcla</b> muestra en un círculo cuánto pesa la pasta y cada ingrediente dentro de la mezcla total. <b>Cómo prepararla</b> da los pasos con las cantidades que escribiste.</p>` },
{ id: 'm-compartir', t: 'Copiar y compartir la receta', k: 'copiar compartir whatsapp', h: `<p><b>Copiar</b> pone la lista de ingredientes en el portapapeles. <b>Exportar</b> la envía por WhatsApp, correo u otra app.</p>` },
{ id: 'm-recom', t: 'Recomendaciones de preparación', k: 'higiene frio pesar', h: `<ul><li>Pesa cada ingrediente con báscula.</li><li>Mantén la pasta fría durante el proceso.</li><li>Trabaja con utensilios limpios y desinfectados.</li></ul>` }
]},
{ n: 'Botones, uno por uno', a: [
{ id: 'm-bt', t: 'Botones de Fórmula', k: 'botones gramos kilos copiar cantidad', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>g / kg</b></td><td>Elige si escribes el peso en gramos o en kilogramos.</td></tr>
<tr><td><b>Cantidades rápidas</b></td><td>Escriben un peso de pasta de pescado con un toque.</td></tr>
<tr><td><b>Copiar</b></td><td>Copia la lista de ingredientes para pegarla donde quieras.</td></tr>
<tr><td><b>Exportar</b></td><td>Envía la lista por WhatsApp, correo u otra app.</td></tr></table>` }
]}
]};
