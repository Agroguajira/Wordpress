/* Manual y ayuda · AcuiVisita (informes de visita técnica) */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.visita = { titulo: 'AcuiVisita', cats: [
{ n: 'Primeros pasos', a: [
{ id: 'v-bienvenida', t: 'Bienvenida: qué hace AcuiVisita', k: 'visita tecnica informe monitoreo', h: `
<p><b>AcuiVisita</b> hace el informe de cada visita técnica a una unidad acuícola: datos de la finca, parámetros de agua por estanque, evaluación visual, recomendaciones, fotos y firma. El informe sale en PDF listo para compartir.</p>
<table><tr><th>Sección</th><th>Para qué</th></tr>
<tr><td><b>Formato</b></td><td>Llenar el informe de la visita.</td></tr>
<tr><td><b>Clientes</b></td><td>Clientes y sus granjas o fincas.</td></tr>
<tr><td><b>Informes</b></td><td>Los informes guardados: abrir, vista previa, compartir, duplicar o eliminar.</td></tr></table>
<p>Los clientes y granjas son los mismos de <b>AcuiMonitoreo</b>.</p>` },
{ id: 'v-pasos', t: 'Paso a paso: un informe de visita', k: 'tutorial como hacer informe', h: `
<ol><li>Toca <b>＋ Nuevo informe</b> (o <b>Empezar un informe nuevo</b>).</li><li>Elige el <b>cliente</b> y la <b>granja</b>. Si no existen, créalos.</li>
<li>Llena <b>Datos generales</b>: fecha, hora de medición, especie, etapa, densidad, volumen y número de estanques.</li>
<li>Toca <b>Tomar ubicación actual</b> para la georreferenciación.</li><li>Escribe los <b>parámetros de agua</b> de cada estanque (<b>＋ Agregar estanque</b> si falta).</li>
<li>Marca la <b>evaluación visual</b> de cada estanque.</li><li>Agrega las <b>recomendaciones</b> y las <b>fotos</b>.</li><li><b>Firma</b> y toca <b>Guardar</b>.</li>
<li>Toca <b>Exportar</b>: ahí están <b>Vista previa</b>, <b>Compartir</b> y <b>Descargar</b>. Para descargar o compartir, el informe debe tener el propietario y la finca, la fecha, la firma y <b>al menos un parámetro medido en cada estanque</b> (no hace falta medirlos todos). El dueño de la plataforma puede descargar siempre.</li></ol>` }
]},
{ n: 'Botones, uno por uno', a: [
{ id: 'v-bt-mon', t: 'Botones de Formato', k: 'botones formato monitoreo guardar nuevo limpiar vista previa compartir estanque recomendacion foto firma', h: `
<h3>Arriba y abajo del formato</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Limpiar</b></td><td>Deja en blanco el informe que estás llenando, con su mismo número.</td></tr>
<tr><td><b>Nuevo</b></td><td>Empieza otro informe: en blanco o con la misma finca.</td></tr>
<tr><td><b>Guardar</b></td><td>Guarda el informe en el perfil del cliente. Antes debes elegir el propietario y la finca.</td></tr>
<tr><td><b>Exportar</b></td><td>El informe en PDF. Puedes cambiarle el nombre, ver la <b>Vista previa</b>, <b>Compartir</b> por WhatsApp, correo o Drive, o <b>Descargar</b>.</td></tr></table><h3>Datos y ubicación</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Propietario</b></td><td>Elige el cliente. Al elegirlo salen sus granjas.</td></tr>
<tr><td><b>＋ junto a Propietario</b></td><td>Crea un cliente nuevo sin salir del informe.</td></tr>
<tr><td><b>Finca</b></td><td>Elige la granja. Al elegirla salen sus estanques para escoger uno.</td></tr>
<tr><td><b>＋ junto a Finca</b></td><td>Le agrega una granja a ese cliente.</td></tr>
<tr><td><b>Estanque</b></td><td>Abre la lista de estanques de la finca. Elige el de este informe.</td></tr>
<tr><td><b>Fotos del bloque Estanques</b></td><td>También eligen el estanque.</td></tr>
<tr><td><b>Otro estanque de esta finca</b></td><td>Sale al guardar. Empieza otro informe con la misma finca, fecha y hora.</td></tr>
<tr><td><b>Tomar ubicación GPS</b></td><td>Escribe la latitud, la longitud y la altura del lugar donde estás, y arma el código QR del mapa.</td></tr>
<tr><td><b>Volver a tomar GPS / Ver en el mapa</b></td><td>Actualiza la ubicación, o la abre en el mapa.</td></tr></table><h3>Estanques, recomendaciones, fotos y firma</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>＋ Agregar estanque</b></td><td>Solo sale en los informes de antes, que tenían varios estanques.</td></tr>
<tr><td><b>✕ de una fila</b></td><td>Quita ese estanque del informe.</td></tr>
<tr><td><b>Casillas de la evaluación visual</b></td><td>Cada toque cambia entre B (bueno), R (regular), M (malo) y vacío.</td></tr>
<tr><td><b>＋ Agregar recomendación</b></td><td>Agrega una recomendación para escribirla tú.</td></tr>
<tr><td><b>Pasar recomendaciones automáticas</b></td><td>Escribe recomendaciones según los valores que salieron fuera de rango. Las puedes corregir.</td></tr>
<tr><td><b>Firmar</b></td><td>Abre el recuadro para firmar con el dedo o el mouse. Adentro: <b>Borrar</b>, <b>Cargar imagen de firma</b> y <b>Usar firma</b>.</td></tr>
<tr><td><b>Usar mi firma guardada</b></td><td>Pone la firma de tu perfil.</td></tr>
<tr><td><b>Quitar firma</b></td><td>Quita la firma de este informe.</td></tr>
<tr><td><b>Duplicar como nuevo informe</b></td><td>Copia este informe en uno nuevo.</td></tr>
<tr><td><b>Eliminar informe</b></td><td>Lo borra, con aviso antes.</td></tr></table>` },
{ id: 'v-mias', t: 'Clientes, Mis granjas y Asesoría técnica', k: 'mis granjas mias propias clientes asesoria tecnica asesoro separar pestañas acuisoft fish', h: `
<p>AcuiSuite sirve al productor que maneja su granja y al profesional que asesora otras granjas. Por eso las granjas salen en tres pestañas que nunca se mezclan:</p>
<ul><li><b>Clientes:</b> los clientes de AcuiSuite, que tienen (o van a tener) su propia cuenta.</li><li><b>Mis granjas:</b> las tuyas.</li><li><b>Asesoría técnica:</b> las granjas de los productores que contratan tu asesoría.</li></ul>
<p>Las pestañas salen en <b>Visita › Clientes</b>, en <b>Visita › Informes</b> y en <b>Monitoreo › Historial</b>. Toca una pestaña para ver solo esas granjas; el número dice cuántas hay. Al escoger el cliente de un informe o de un muestreo, la lista también viene separada en esos tres grupos.</p>
<p>Al crear o editar un cliente, en <b>¿De quién son estas granjas?</b> escoge <b>Mías</b>, <b>Cliente de AcuiSuite</b> o <b>Asesoría técnica</b>. Los clientes que ya tenían su cuenta y «Cliente de prueba» pasaron solos a <b>Clientes</b>.</p>
<p>El PDF del informe trae la tabla <b>Tomas del día en Monitoreo</b> cuando ese día hubo tomas guardadas en Monitoreo para esos estanques. Las cuentas de una granja (Plan Estándar o Premium) solo ven <b>Mis granjas</b>; la cuenta principal, el Plan Profesional y el Plan Honorario ven las tres.</p>` },
{ id: 'v-bt-cli', t: 'Botones de Clientes', k: 'botones clientes nuevo editar llamar whatsapp granja eliminar plan estanques', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>＋ Nuevo cliente</b></td><td>Abre el formulario con los datos del cliente, sus estanques y sus granjas. Desde la 1.5.110, para el dueño y las cuentas con Plan Profesional, abre el <b>Panel</b>: allí se crean, editan y quitan clientes y granjas.</td></tr>
<tr><td><b>Tarjeta del cliente</b></td><td>Abre su ficha, con sus granjas y sus informes.</td></tr>
<tr><td><b>Editar</b></td><td>Cambia los datos del cliente, el plan o las granjas.</td></tr>
<tr><td><b>Llamar / WhatsApp</b></td><td>Llama al cliente o le abre un chat.</td></tr>
<tr><td><b>＋ Informe</b></td><td>Empieza un informe de esa granja.</td></tr>
<tr><td><b>Ver mapa</b></td><td>Abre la ubicación de la granja en el mapa.</td></tr>
<tr><td><b>＋ Agregar granja</b></td><td>Le suma otra granja o finca al cliente.</td></tr>
<tr><td><b>Eliminar cliente</b></td><td>En tu cuenta principal pasa a la Papelera del Panel y sus informes se conservan. En las cuentas de clientes borra el cliente con sus granjas e informes, con aviso antes.</td></tr></table><h3>Dentro del formulario</h3><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Estanques: plan o cantidad</b></td><td>Elige <b>Plan Estándar</b> (6), <b>Plan Premium</b> (12) o <b>Sin plan · escribir la cantidad</b>.</td></tr>
<tr><td><b>Estanques adicionales</b></td><td>Los que compró además del plan.</td></tr>
<tr><td><b>Tomar ubicación actual</b></td><td>Guarda las coordenadas de la granja con el GPS.</td></tr>
<tr><td><b>＋ Agregar otra granja</b></td><td>Agrega otra granja en el mismo formulario.</td></tr>
<tr><td><b>Papelera de la granja</b></td><td>Quita esa granja del cliente, con aviso si tiene informes.</td></tr></table>` },
{ id: 'v-bt-inf', t: 'Botones de Informes', k: 'botones informes filtros todos sin recomendaciones con criticos papelera', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Tarjeta del cliente</b></td><td>Abre los informes de ese cliente.</td></tr>
<tr><td><b>Borradores sin cliente</b></td><td>Los informes que empezaste sin elegir propietario ni finca.</td></tr>
<tr><td><b>Ver cliente</b></td><td>Abre la ficha del cliente.</td></tr>
<tr><td><b>Todas las granjas / nombre de la granja</b></td><td>Muestra los informes de todas o de una sola granja.</td></tr>
<tr><td><b>Todos · Sin recomendaciones · Con críticos</b></td><td>Filtra los informes.</td></tr>
<tr><td><b>Tarjeta del informe</b></td><td>Abre el informe para verlo o corregirlo.</td></tr>
<tr><td><b>Papelera roja</b></td><td>Elimina ese informe, con aviso antes.</td></tr>
<tr><td><b>＋ Nuevo informe</b></td><td>Empieza un informe.</td></tr></table>` },
{ id: 'v-bt-aj', t: 'Botones de Ajustes de Visita', k: 'botones ajustes firma pie rangos copia usuarios', h: `
<p>Se abren desde tu <b>perfil</b> › <b>Ajustes de Visita</b>.</p><table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Firmar / Cargar imagen de firma / Borrar firma</b></td><td>Guarda o quita tu firma para los informes nuevos.</td></tr>
<tr><td><b>Restaurar (rangos)</b></td><td>Vuelve a los rangos de referencia originales.</td></tr>
<tr><td><b>Guardar ahora</b></td><td>Sube ya tus datos a la nube.</td></tr>
<tr><td><b>Crear copia / Restaurar copia</b></td><td>Guarda o recupera un archivo con tus datos. Al restaurar eliges <b>Combinar</b> o <b>Reemplazar</b>.</td></tr>
<tr><td><b>Usuarios</b></td><td>Para el administrador: crear, corregir o quitar usuarios de la cuenta.</td></tr>
<tr><td><b>Cerrar sesión</b></td><td>Sale de tu usuario en este equipo.</td></tr></table>` }
]},
{ n: 'El informe', a: [
{ id: 'v-datos', t: 'Datos generales y ubicación', k: 'fecha hora especie etapa densidad volumen estanques gps latitud longitud msnm', h: `
<p><b>Datos generales</b>: fecha, hora de medición, especie, etapa, densidad, volumen (m³) y números de los estanques.</p>
<p><b>Estanque</b>: cada informe es de <b>un solo estanque</b>. Al elegir la finca salen los suyos, con foto, tipo, medidas y m³. Elige uno en <b>Estanque</b> o toca su foto, y el <b>volumen</b> entra solo. Si ya habías escrito valores y cambias de estanque, pasan al nuevo.</p>
<p>Los informes de antes, con varios estanques, se siguen viendo completos.</p>
<p>El tipo y las medidas se ponen una vez, en la pestaña <b>Clientes</b> (abre al cliente y toca el estanque) o en el Panel.</p>
<p><b>Fecha de siembra</b>: queda guardada en cada estanque y de ella sale la <b>etapa</b>, según los días que llevan a la fecha de la visita:</p>
<ul><li>Semanas 1 a 4 (hasta 28 días): <b>Inicio</b>.</li><li>Semanas 5 a 10 (de 29 a 70 días): <b>Levante</b>.</li><li>Semanas 11 a 15 (de 71 a 105 días): <b>Pre-engorde</b>.</li><li>Desde la semana 16 (más de 105 días): <b>Engorde</b>.</li></ul>
<p>Son las mismas semanas de la Tabla de Alimentación de la Proyección.</p>
<p>También puedes escribir la etapa a mano.</p>
<p><b>Especie y densidad</b>: entran solas si el estanque tiene especie y cantidad sembrada. La densidad es la cantidad dividida por los m³.</p>
<p>Al elegir la finca, la <b>latitud y longitud entran solas</b> si ya se guardaron (en la ficha del cliente, en la granja o las puso el cliente).</p>
<p><b>Ubicación / Georreferenciación</b>: <b>Tomar ubicación actual</b> usa el GPS del equipo y llena latitud, longitud y altura (msnm). En el PDF sale un código QR que abre el mapa. <b>Volver a tomar GPS</b> la actualiza. El equipo debe tener el GPS encendido y permiso de ubicación.</p>` },
{ id: 'v-param', t: 'Parámetros de calidad de agua por estanque', k: 'registro parametros estanque oxigeno ph temperatura agregar estanque', h: `
<p>Cada estanque es una fila con sus parámetros (temperatura, oxígeno, pH, amonio, nitrito, alcalinidad…). Cada valor se califica con color según los <b>rangos de referencia</b> de la especie.</p>
<p>Al elegir la finca salen todos sus estanques. Llena los que mediste: los del final que queden vacíos no salen en el PDF. <b>＋ Agregar estanque</b> suma otra fila. Estos valores también aparecen en el historial de AcuiMonitoreo.</p>` },
{ id: 'v-camaron', t: 'Informes de camarón', k: 'camaron vannamei salinidad sulfuro h2s nh3 sst', h: `
<p>Si en <b>Especie</b> escribes o escoges <b>Camarón</b>, el informe cambia a los parámetros del camarón: oxígeno, pH, temperatura, alcalinidad, <b>amonio no ionizado (NH₃)</b>, nitrito, <b>sulfuro de hidrógeno (H₂S)</b>, <b>sólidos suspendidos (SST)</b> y <b>salinidad</b> (siempre visible), con sus rangos. Disco Secchi se agrega con su botón. Lo que ya escribiste no se borra. Si el estanque escogido tiene una siembra, la <b>Especie</b> del informe sigue siempre a esa siembra (por ejemplo, camarón en el estanque de camarón) y el informe cambia solo a sus parámetros. Debajo del estanque salen la imagen, el nombre y el <i>nombre científico</i> de la especie. En camarón las tarjetas, la siembra y el PDF dicen camarones y postlarvas en lugar de peces y alevinos.</p>` },
{ id: 'v-cuadros', t: 'Los cuadros de los parámetros', k: 'cuadro ficha icono barra optimo aceptable critico un estanque flechas', h: `
<p>Cuando el informe es de <b>un solo estanque</b>, cada parámetro sale en su cuadro, igual que en Monitoreo: ícono, etiqueta (Sin dato, Óptimo, Aceptable o Crítico), unidad, la caja para escribir el valor con sus flechas ▲ ▼, y la barra de rojo a verde con los rangos.</p>
<p>El orden es <b>Oxígeno disuelto</b>, <b>pH</b>, <b>Temperatura</b> y después los demás. Si agregas otro estanque al mismo informe, los parámetros pasan a la tabla, con una fila por estanque.</p>
<p>Los parámetros son los mismos de Monitoreo: oxígeno disuelto, pH, temperatura, alcalinidad, amonio, nitrito, nitrato y TDS, en 4 columnas en el computador. <b>Disco Secchi</b> se agrega con <b>+ Agregar Disco Secchi</b> y se esconde con <b>✕ Quitar</b>.</p>` },
{ id: 'v-visual', t: 'Evaluación visual por estanque', k: 'evaluacion visual bueno regular malo B R M', h: `<p>Para cada estanque marcas <b>B</b> (bueno), <b>R</b> (regular) o <b>M</b> (malo) en aspectos como el color del agua, el comportamiento de los peces, la alimentación y el estado del estanque.</p>` },
{ id: 'v-recom', t: 'Recomendaciones técnicas', k: 'recomendaciones automaticas agregar', h: `<p>Empiezan vacías. <b>＋ Agregar recomendación</b> agrega una. <b>Pasar recomendaciones automáticas</b> escribe sugerencias según los parámetros fuera de rango; puedes editarlas.</p>` },
{ id: 'v-fotos', t: 'Registro fotográfico', k: 'fotos camara imagenes', h: `<p>Toma fotos con la cámara o elígelas de la galería. Salen en el PDF. Se guardan en la nube; si el servidor pierde una foto, el equipo la vuelve a subir sola.</p>` },
{ id: 'v-firma', t: 'Firma y responsable', k: 'firma firmar responsable del monitoreo mi firma guardada', h: `
<ul><li><b>Firmar</b> abre un recuadro para firmar con el dedo o el mouse.</li><li><b>Usar mi firma guardada</b> pone la firma de tu perfil.</li><li><b>Cargar imagen de firma</b> usa una foto de tu firma.</li>
<li><b>Quitar firma</b> o <b>Borrar firma</b> la elimina.</li></ul>
<p>El <b>Responsable del monitoreo</b> sale con su nombre y firma en el pie del informe.</p>` }
]},
{ n: 'Clientes e informes', a: [
{ id: 'v-clientes', t: 'Clientes y granjas', k: 'nuevo cliente editar eliminar granja finca plan estandar premium', h: `
<ul><li><b>＋ Nuevo cliente</b>: nombre, datos de contacto y cuántos estanques tiene: los del plan (<b>Estándar 6</b> o <b>Premium 12</b>, más los adicionales) o la cantidad que escribas. Esos estanques salen al elegir el cliente en Formato y en AcuiMonitoreo.</li>
<li><b>Estanques de cada granja</b>: al abrir el cliente, o en <b>Editar</b>, salen uno por uno. Toca el que quieras para ponerle especie, cantidad y fecha de siembra, tipo y medidas.</li><li><b>＋ Agregar granja</b>: cada cliente puede tener varias granjas o fincas.</li><li><b>Editar</b> o <b>Eliminar cliente</b> (con aviso).</li></ul>
<p>Si <b>eliminas una granja</b> que ya tiene informes, los informes se conservan.</p>
<p>Si entras con la cuenta de un cliente, tu granja ya sale elegida y no verás los botones para crear clientes ni granjas: eso lo hace el administrador.</p>` },
{ id: 'v-informes', t: 'Informes guardados', k: 'abrir vista previa compartir pdf duplicar eliminar', h: `
<p>Primero eliges el cliente en su tarjeta; después, cada informe sale en una ficha con su fecha, la granja y cómo salieron los valores.</p><ul><li>Toca un informe para abrirlo y seguir editando.</li><li><b>Exportar</b> reúne la <b>Vista previa</b> del PDF, <b>Compartir</b> por WhatsApp, correo o Drive, y <b>Descargar</b>. Si el informe no está completo (propietario y finca, fecha, parámetros de algún estanque o la firma), sale el aviso <b>Faltan: …</b> con <b>Completar ahora</b>: la vista previa se ve, pero Descargar y Compartir quedan en gris hasta completarlo.</li>
<li><b>Duplicar como nuevo informe</b> copia los datos para otra visita.</li><li><b>Eliminar informe</b> lo borra (con aviso).</li></ul>` },
{ id: 'v-sync', t: 'Guardar en la nube y copia de seguridad', k: 'sincronizar nube guardar ahora copia restaurar', h: `<p>El botón de la <b>nube</b> sincroniza tus informes, clientes y firmas con el servidor. <b>Guardar ahora</b> fuerza la subida. En <b>Copia de seguridad</b> puedes <b>Crear copia</b> o <b>Restaurar copia</b> de un archivo.</p>` },
{ id: 'v-ajustes', t: 'Mi perfil, usuarios y apariencia', k: 'perfil firma usuarios apariencia rangos de referencia camaron mis rangos', h: `<p>En tu <b>perfil</b> › <b>Ajustes de Visita</b>: <b>Mi perfil y firma</b> (tu nombre y firma guardada; el cargo, solo en el equipo de trabajo), <b>Usuarios</b> (si eres administrador), <b>Apariencia</b> (claro u oscuro) y <b>Rangos de referencia</b>: uno para <b>peces</b> y otro para <b>camarón</b> (desde la 1.5.108 también puedes poner tus propios rangos de camarón; <b>Restaurar</b> vuelve a los del documento).</p>` }
]},
{ n: 'Preguntas frecuentes', a: [
{ id: 'v-faq', t: 'Preguntas frecuentes de AcuiVisita', k: 'dudas gps no toma ubicacion', h: `
<h4>No toma la ubicación.</h4><p>Enciende el GPS, da permiso de ubicación al navegador o a la app y sal a cielo abierto.</p>
<h4>Hice el informe sin internet.</h4><p>Queda guardado en el equipo y se sube solo cuando vuelva la conexión.</p>
<h4>¿Dónde veo la evolución de los parámetros?</h4><p>En AcuiMonitoreo › Historial: allí aparecen también los valores de las visitas.</p>` }
]}
]};
