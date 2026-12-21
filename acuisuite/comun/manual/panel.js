/* Manual y ayuda · Panel de administración */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.panel = { titulo: 'Panel de administración', cats: [
{ n: 'Primeros pasos', a: [
{ id: 'p-bienvenida', t: 'Qué es el Panel y quién lo ve', k: 'panel administracion dueño super usuario administrador permisos', h: `
<p>El <b>Panel de administración</b> es donde se manejan las cuentas, los usuarios, las copias de seguridad y los mensajes de AcuiSuite. Se abre desde la pantalla de inicio con el enlace <b>Panel de administración</b>.</p>
<table><tr><th>Quién entra</th><th>Qué ve</th></tr>
<tr><td><b>Dueño de la plataforma</b> (usuario admin) y <b>socios con acceso total</b></td><td>Todo: Clientes, Equipo de trabajo, Mensajes, Copias de seguridad del sitio, Buzón de sugerencias, Registro de actividades y Correo de bienvenida.</td></tr>
<tr><td><b>Administrador</b> de la cuenta de un cliente, o <b>Super usuario</b> de tu equipo</td><td>Gestión de usuarios de su cuenta (en tu cuenta principal se llama <b>Equipo de trabajo</b>), Mensajes, Registro de actividades, Copias de seguridad de su cuenta y Roles y permisos.</td></tr>
<tr><td><b>Administrador</b> de tu equipo</td><td>Lo mismo que el super usuario, pero solo crea y edita operadores.</td></tr>
<tr><td><b>Operador</b>, <b>Técnico</b> y <b>Empleado</b></td><td>No entran al Panel.</td></tr></table>
<p>Cada <b>cuenta</b> es un cliente (una finca, granja, asociación o empresa) con sus propios usuarios y sus propios datos. Nadie de una cuenta ve los datos de otra.</p>` },
{ id: 'p-pestanas', t: 'Las pestañas del Panel', k: 'pestañas tarjetas secciones', h: `
<p>Arriba hay pocos botones. Los que tienen varias partes las muestran en la fila de abajo.</p><ul><li><b>Gestión de usuarios</b>: Clientes, Equipo de trabajo y AcuiSoft Fish.</li><li><b>AcuiBoot</b>: los chats.</li><li><b>Mi granja</b>: tus estanques.</li><li><b>Mensajes</b>: Mensajes, Buzón de sugerencias y Correo de bienvenida.</li><li><b>Sistema</b>: Copias de seguridad, Registro de actividades y Actualizaciones.</li></ul><p>El administrador de una cuenta ve Gestión de usuarios (Usuarios y Roles y permisos), Mensajes y Sistema.</p>
<table><tr><th>Pestaña</th><th>Para qué sirve</th></tr>
<tr><td><b>Clientes</b></td><td>Tus clientes con sus granjas. Crear cuentas y accesos de demostración.</td></tr>
<tr><td><b>AcuiBoot</b></td><td>Los chats de quienes escriben desde la página de inicio o desde tus sitios web. Ahí se contesta.</td></tr>
<tr><td><b>AcuiSoft Fish</b></td><td>Las cuentas que llegan solas cuando compran o renuevan AcuiSoft Fish, y la clave para conectar las dos plataformas.</td></tr>
<tr><td><b>Equipo de trabajo</b></td><td>Las personas de tu propia cuenta: crearlas, editarlas, quitarles el acceso y enviarles mensajes.</td></tr>
<tr><td><b>Mensajes</b></td><td>Escribirles a los usuarios dentro de la aplicación y ver quién leyó cada mensaje.</td></tr>
<tr><td><b>Copias de seguridad</b></td><td>Descargar y restaurar copias de todo el sitio o de una cuenta. Recordatorio semanal.</td></tr>
<tr><td><b>Buzón de sugerencias</b></td><td>Las mejoras y errores que envían los usuarios con el botón 💡.</td></tr>
<tr><td><b>Registro de actividades</b></td><td>Quién creó, cambió, borró o entró, y cuándo.</td></tr>
<tr><td><b>Correo de bienvenida</b></td><td>Desde qué correo salen los datos de acceso y qué dice el mensaje. La línea del regalo de AcuiSoft Fish (🎁) solo les llega a quienes tienen ese beneficio; las cuentas honorarias reciben «cuenta de cortesía como colaborador».</td></tr></table>` },
{ id: 'p-roles', t: 'Roles y permisos', k: 'super usuario administrador operador tecnico empleado nivel rol trabajador', h: `
<h3>En la cuenta de un cliente</h3>
<table><tr><th>Nivel</th><th>Puede</th></tr>
<tr><td><b>Administrador</b></td><td>Acceso total a su cuenta: crea la granja y los estanques, crea a los trabajadores, edita y borra. Con plan, la suma de estanques de sus granjas no pasa de los del plan.</td></tr>
<tr><td><b>Operador</b></td><td>Abre todas las herramientas. Crea informes, muestreos y presupuestos, y edita los suyos.</td></tr>
<tr><td><b>Técnico</b></td><td>Visita, Monitoreo, Feed, Fórmula y Volumen. No ve los presupuestos. Edita lo suyo.</td></tr>
<tr><td><b>Empleado</b></td><td>Solo Monitoreo: anota muestreos y ve los suyos.</td></tr></table>
<p>Ninguno de los tres borra ni cambia la granja o los estanques. En el inicio solo les salen sus herramientas.</p>
<h3>En tu equipo de trabajo</h3>
<table><tr><th>Rol</th><th>Puede</th></tr>
<tr><td><b>Acceso total (socio)</b></td><td>Super usuario de tu equipo que ve y hace lo mismo que el usuario admin. Solo <b>admin</b> lo da o lo quita: en Equipo de trabajo abre a la persona, pon el nivel Super usuario y marca <b>Acceso total (socio)</b>.</td></tr>
<tr><td><b>Super usuario</b></td><td>Maneja todos los usuarios de su cuenta (también otros administradores) y el nombre de la cuenta. Ve y borra todos los datos.</td></tr>
<tr><td><b>Administrador</b></td><td>Crea y edita operadores. Ve todos los datos y puede borrar clientes y granjas.</td></tr>
<tr><td><b>Operador</b></td><td>Usa todas las herramientas. Crea y edita clientes, granjas e informes, pero no borra clientes ni granjas.</td></tr></table>` }
]},
{ n: 'Botones, uno por uno', a: [
{ id: 'p-bt-cl', t: 'Botones de Clientes y cuentas', k: 'botones clientes nueva cuenta acceso demo crearle su cuenta agregar visita generar extender', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>＋ Nueva cuenta</b></td><td>Abre la ficha para crear un cliente con su acceso.</td></tr>
<tr><td><b>Acceso demo</b></td><td>Lo mismo, pero con fecha de vencimiento.</td></tr>
<tr><td><b>Parte de arriba de la tarjeta, o su granja</b></td><td>Abre al cliente dentro del Panel: sus datos, sus granjas con los estanques, sus informes de Visita y sus muestreos de Monitoreo. Con <b>‹ Todos los clientes</b> regresas.</td></tr>
<tr><td><b>⋮</b></td><td>Abre las opciones del cliente: abrir, agregar granja, standby o borrar.</td></tr>
<tr><td><b>Configurar estanques</b></td><td>Dentro del cliente. Toca un estanque para poner la especie y la cantidad sembrada, la fecha de siembra, el tipo, el material y las medidas, agrega estanques o borra el que tengas marcado.</td></tr>
<tr><td><b>Mi granja</b></td><td>Para el dueño y los súper usuarios. Dos fichas que nunca se mezclan: <b>Mis granjas</b> (las tuyas, sin plan ni límite) y <b>Asesoría técnica</b> (las granjas de los productores que asesoras, con «Creada por…» para saber si la creaste tú o tu socio, y con Cuadrícula · Lista · Tabla y «Ordenar por»). Los clientes con cuenta en AcuiSuite van en <b>Gestión de usuarios › Clientes</b>. <b>＋ Agregar granja</b> pregunta primero de quién es.</td></tr>
<tr><td><b>Ordenar por · Cuadrícula · Lista · Tabla</b></td><td>Cómo se ordenan y se ven los clientes, los usuarios y los estanques. En la tabla, toca un título para ordenar.</td></tr>
<tr><td><b>Mis estanques</b></td><td>En el panel del cliente: cuántos estanques tiene, sus tipos y m³, y el cuadro de cada uno. El administrador de la cuenta puede tocarlos para poner sus medidas y su siembra.</td></tr>
<tr><td><b>Fotos 1, 2, 3… de la tarjeta</b></td><td>Son los estanques de la granja. Al tocar uno se abre el cliente con ese estanque señalado; ahí se configura. Con <b>?</b> es que falta configurarlo. Si no caben todos, pasa con <b>‹ ›</b>.</td></tr>
<tr><td><b>Cuadrícula / Listado</b></td><td>Los dos íconos a la derecha de los filtros. Cambian entre fichas y una línea por cliente. Queda la última que uses en ese equipo.</td></tr>
<tr><td><b>Datos de prueba</b></td><td>Crea informes de Visita y muestreos de Monitoreo inventados en todos los clientes, o los borra. Los datos reales no se tocan.</td></tr>
<tr><td><b>Activar usuario</b></td><td>Sale si el usuario del cliente está desactivado. Lo deja entrar otra vez.</td></tr>
<tr><td><b>＋ Agregar granja</b></td><td>Le crea otra granja al cliente con sus estanques. Queda en su cuenta y en tu Visita y Monitoreo.</td></tr>
<tr><td><b>＋ Nuevo trabajador</b></td><td>Dentro de la cuenta del cliente: le crea un usuario a un trabajador de esa granja.</td></tr>
<tr><td><b>Activos · En standby · Papelera</b></td><td>Muestran los clientes según su estado.</td></tr>
<tr><td><b>Crearle su cuenta</b></td><td>Abre la ficha con los datos que ya tenías de ese cliente.</td></tr>
<tr><td><b>Agregar a mi Visita y Monitoreo</b></td><td>Pone al cliente en tus listas de Visita y Monitoreo, con su granja y sus estanques, para hacerle informes.</td></tr>
<tr><td><b>Información de la cuenta</b></td><td>Cambia los datos, los estanques, o activa y desactiva el acceso.</td></tr>
<tr><td><b>＋1, ＋3, ＋7 días</b></td><td>Alargan una demostración.</td></tr>
<tr><td><b>Compró un plan: 1 año, 6 meses</b></td><td>En una demo: la pasa al plan escogido arriba, con todo lo que el cliente ya hizo.</td></tr>
<tr><td><b>Renovar por: 1 año, 6 meses</b></td><td>Suma el tiempo al plan. Si todavía no vence, cuenta desde la fecha que tenía.</td></tr>
<tr><td><b>Quitar la fecha</b> o <b>Cuenta normal, sin fecha</b></td><td>La cuenta deja de vencerse.</td></tr>
<tr><td><b>Guardar contacto</b></td><td>Guarda a dónde te escriben quienes tienen la demo vencida.</td></tr></table>` },
{ id: 'p-bt-eq', t: 'Botones de Equipo y Mensajes', k: 'botones equipo usuario mensaje correo whatsapp aplicacion enviar borrar', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>＋ Nuevo usuario</b></td><td>Crea a una persona y le envía sus datos.</td></tr>
<tr><td><b>Tarjeta de la persona</b></td><td>Abre sus datos para corregirlos, cambiarle la contraseña o eliminarla.</td></tr>
<tr><td><b>Generar</b></td><td>Escribe una contraseña segura.</td></tr>
<tr><td><b>Guardar texto</b></td><td>Guarda el mensaje para usarlo después.</td></tr>
<tr><td><b>Enviar por la aplicación</b></td><td>Le sale a cada persona en la campana.</td></tr>
<tr><td><b>Enviar por correo</b></td><td>Le llega a quienes tienen correo.</td></tr>
<tr><td><b>Botones verdes</b></td><td>Abren WhatsApp con el mensaje listo, persona por persona.</td></tr>
<tr><td><b>Todos los usuarios · Titulares de las cuentas · Mi equipo · Quitar todos</b></td><td>En Mensajes, marcan a quién va.</td></tr>
<tr><td><b>Enviar mensaje</b></td><td>Lo envía a las personas marcadas.</td></tr>
<tr><td><b>Leído por…</b></td><td>Muestra quién lo leyó y cuándo.</td></tr>
<tr><td><b>Borrar</b></td><td>Quita el mensaje, también para quienes lo recibieron.</td></tr></table>` },
{ id: 'p-bt-otros', t: 'Botones de Copias, Buzón, Registro y Correo', k: 'botones copias descargar restaurar plazo sugerencias actividades correo prueba', h: `
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Descargar respaldo completo ahora</b></td><td>Baja un archivo con todo el sitio.</td></tr>
<tr><td><b>Restaurar respaldo del sitio / de una cuenta</b></td><td>Recupera datos de un archivo, sin borrar lo actual.</td></tr>
<tr><td><b>Hacer la copia de hoy</b></td><td>Crea la copia del día en ese momento.</td></tr>
<tr><td><b>Guardarlas durante</b></td><td>Elige de 7 a 365 días.</td></tr>
<tr><td><b>Descargar / Descargar todo</b></td><td>Baja la copia de una cuenta o la del día completo.</td></tr>
<tr><td><b>Guardar (sugerencia)</b></td><td>Guarda el estado y la respuesta, y le avisa a la persona.</td></tr>
<tr><td><b>Borrar (sugerencia)</b></td><td>La quita del buzón.</td></tr>
<tr><td><b>‹ 1 2 3 ›</b></td><td>Cambian de página.</td></tr>
<tr><td><b>Descargar (Excel CSV)</b></td><td>Baja el registro de actividades con los filtros que pusiste.</td></tr>
<tr><td><b>Enviar prueba</b></td><td>Manda un correo de ejemplo para ver cómo llega.</td></tr></table>` }
]},
{ n: 'Clientes', a: [
{ id: 'p-cuentas', t: 'Ver mis clientes', k: 'tarjetas clientes cuentas buscar acceso granjas informes', h: `
<p>Cada cliente sale en <b>una sola tarjeta</b> con sus granjas: los que tienen su propia cuenta y los que registraste en Visita o en Monitoreo. Tu cuenta principal no sale aquí.</p>
<ul><li>Arriba: el nombre, cuántas granjas, estanques e informes tiene, y la fecha de la última visita.</li><li>Una fila por granja, con sus estanques, informes y muestreos de agua.</li>
<li>Abajo: su estado y su plan. <b>Con acceso</b>: entra con su cuenta. <b>Usuario desactivado</b>: tiene cuenta, pero nadie puede entrar. <b>Sin cuenta</b>: solo está en tus listas. <b>Demo</b> y <b>Demo vencida</b>: acceso de prueba. <b>En standby</b>: en pausa.</li></ul>
<p>El buscador encuentra por cliente, granja, correo, documento o municipio.</p>
<div class="nota">Una cuenta <b>desactivada</b> sale en gris: nadie puede entrar, pero sus datos se conservan.</div>` },
{ id: 'p-nueva', t: 'Crear una cuenta nueva', k: 'nueva cuenta cliente ficha documento telefono pais indicativo zona estanques plan acceso demo contraseña', h: `
<p>Toca <b>＋ Nueva cuenta</b> y llena la ficha:</p>
<table><tr><th>Campo</th><th>Qué escribir</th></tr>
<tr><td><b>Nombre, Correo y Entidad</b></td><td>La persona responsable, su correo y el nombre de la finca, granja, asociación o empresa.</td></tr>
<tr><td><b>Número de documento</b></td><td>Cédula, NIT o el documento que tenga.</td></tr>
<tr><td><b>Celular (WhatsApp)</b></td><td>Toca la <b>bandera</b> para elegir el país (puedes buscarlo por nombre o indicativo) y escribe el número al lado. Sale Colombia de primera.</td></tr>
<tr><td><b>Departamento y Municipio</b></td><td>Listas en cadena: el país sale de la bandera del celular. Con Colombia salen sus 33 departamentos y, al elegir uno, solo sus municipios (división del DANE). Con otro país escribes el estado o la provincia y la ciudad.</td></tr>
<tr><td><b>Zona o dirección rural</b></td><td>Vereda, corregimiento, kilómetro o la indicación para llegar.</td></tr>
<tr><td><b>Latitud y Longitud</b></td><td>Las coordenadas de la finca (opcional). Escríbelas, pégalas juntas en Latitud (11.5444, -72.9072) o toca <b>Tomar ubicación GPS</b> si estás en la finca. Salen solas en Visita cuando eliges esa finca.</td></tr>
<tr><td><b>Estanques</b></td><td>Plan Estándar (6), Plan Premium (12), <b>Plan Profesional</b> (solo AcuiSuite, para asesores, técnicos y formuladores: clientes y granjas sin límite), <b>Sin plan</b> (escribes cuántos tiene), Honoraria (colaborador sin costo) o sin estanques. En los planes puedes sumar estanques adicionales.</td></tr><tr><td><b>🤝 Cuenta de colaborador</b></td><td>Botón junto a <b>＋ Nueva cuenta</b>: abre el mismo formulario con el plan <b>Honoraria (colaborador)</b> ya elegido. Es una cuenta de cortesía, sin costo. En la lista, el filtro <b>🤝 Colaboradores</b> las muestra juntas.</td></tr>
<tr><td><b>Tipo de acceso</b></td><td>Cuenta normal, o demostración de 1, 3 o 7 días.</td></tr>
<tr><td><b>Duración del plan</b></td><td>6 meses o 1 año (también el Profesional). Con <b>Sin fecha</b> no se vence.</td></tr>
<tr><td><b>Correo del usuario y Contraseña</b></td><td>Con ese correo entra el cliente. Se copia del correo de arriba, y lo puedes cambiar.</td></tr></table>
<p>Al crear la cuenta, la bienvenida y los datos de acceso le llegan <b>por correo</b>. La casilla <b>WhatsApp</b> viene apagada: si la marcas, el mensaje sale desde tu teléfono y el cliente ve tu número.</p>
<p>Con la casilla <b>Mi Visita</b>, el cliente queda en tus listas con su granja y sus estanques, para hacerle informes y muestreos.</p>` },
{ id: 'p-whatsapp', t: 'Enviar los datos de acceso por correo y WhatsApp', k: 'whatsapp correo enviar datos acceso compartir copiar mensaje', h: `
<p>Al terminar sale un resumen con los datos de acceso y el mensaje listo para compartir:</p>
<ul><li><b>Correo</b>: si marcaste la casilla, AcuiSuite le envía el correo de bienvenida con su usuario, su contraseña y el enlace (y la fecha de vencimiento si es una demo).</li>
<li><b>WhatsApp</b>: se abre WhatsApp con el mensaje ya escrito para el número del cliente. Solo tienes que tocar <b>Enviar</b> en WhatsApp.</li>
<li><b>Copiar mensaje</b> o <b>Compartir…</b> para enviarlo por otro medio.</li></ul>
<div class="nota">El número se escribe como el cliente lo usa (ej. 300 123 4567). Si es un celular de Colombia de 10 dígitos, AcuiSuite le pone el 57 solo.</div>` },
{ id: 'p-demo', t: 'Accesos de demostración (Demo)', k: 'demo prueba 1 3 7 dias vence extender convertir suscripcion', h: `
<p>Toca <b>⏱ Acceso Demo</b> (o elige Demo en el tipo de acceso) para dar una prueba de <b>1, 3 o 7 días</b>. El mensaje de bienvenida por correo y por WhatsApp dice hasta cuándo puede entrar.</p>
<p>Cuando la demo vence, la persona ve una pantalla con el mensaje de <b>Cuando una demo vence</b> y el chat para escribirte. Tu número no se muestra. <b>Sus datos se conservan.</b></p>
<p>En la información de la cuenta puedes <b>Extender</b> la demo (+1, +3 o +7 días) o pasarla a un plan cuando compre: escoge el plan arriba y toca <b>1 año</b> o <b>6 meses</b>. Sigue con todo lo que hizo.</p>` },
{ id: 'p-planes', t: 'Planes con fecha: vencer, renovar y obsequio', k: 'plan vence vencido renovar observador 48 horas obsequio estandar premium profesional duracion', h: `
<table><tr><th>Plan</th><th>Duración</th><th>Qué incluye</th></tr>
<tr><td><b>Estándar</b></td><td>6 meses o 1 año</td><td>Plan de AcuiSoft Fish para 6 estanques. Se pueden sumar más.</td></tr>
<tr><td><b>Premium</b></td><td>6 meses o 1 año</td><td>Plan de AcuiSoft Fish para 12 estanques. Se pueden sumar más.</td></tr>
<tr><td><b>Profesional</b></td><td>6 meses o 1 año</td><td>Solo AcuiSuite, para asesores, técnicos y formuladores. Un usuario, y clientes sin límite.</td></tr></table>
<p>Con <b>1 año</b> de Estándar o Premium, AcuiSuite va de <b>obsequio de bienvenida</b>: sale 🎁 en la tarjeta.</p>
<h3>Cuando el plan se vence</h3>
<ol><li>Las primeras <b>48 horas</b> el cliente sigue usando todo. Arriba le sale un aviso para renovar.</li>
<li>Después tiene <b>5 días para solo ver</b> su granja: ve y exporta todo, pero no hace cambios.</li>
<li>Pasados esos 5 días la cuenta se <b>cierra</b>: ya no puede entrar y le sale el mensaje «Tu plan venció… Renuévalo para volver a entrar». <b>Su información no se borra.</b></li>
<li>Al renovar, vuelve a entrar y sigue donde iba.</li></ol>
<p>El cliente ve una franja de advertencia arriba: <b>7 días antes</b> («Tu plan vence el…»), en las <b>48 horas</b> (cuántas horas le quedan), en los <b>5 días de solo ver</b> (fecha y hora en que se cierra y cuántos días quedan) y el <b>último día</b>, con el botón <b>Escríbenos para renovar</b>.</p>
<p>Cada paso le llega también al cliente por la <b>campana</b>, el <b>celular</b> y el <b>correo</b>: 7 días antes, cuando vence, cuando pasa a solo ver, el último día y cuando se cierra. Cuando una cuenta se cierra, te llega un aviso a ti y a tu socio.</p>
<p>La regla es la misma para las cuentas de AcuiSuite y las que llegan de AcuiSoft Fish.</p>
<p>En Clientes, la tarjeta dice <b>Vence en…</b> (cuando faltan 30 días), <b>Vencido: en las 48 horas</b>, <b>Solo ver (5 días)</b> o <b>Cerrada: debe renovar</b>. Las demos son distintas: se cierran al vencer.</p>
<p>El plan de <b>1 mes</b> ya no existe: los planes son de <b>6 meses</b> o <b>1 año</b>. Las cuentas que tenían 1 mes conservan su fecha hasta que renueven.</p>` },
{ id: 'p-fish', t: 'Cuentas que llegan de AcuiSoft Fish', k: 'acuisoft fish suscripcion conexion clave llave nueva renovo traslado granja independiente estandar premium prueba', h: `
<p>Cuando alguien compra o renueva un plan en <b>AcuiSoft Fish</b>, su granja llega sola a AcuiSuite. Se ven en <b>Gestión de usuarios › AcuiSoft Fish</b>.</p>
<h3>Cómo llegan</h3>
<ul><li>Son <b>cuentas propias e independientes</b>: no son granjas que asesoras ni salen en «Asesoría técnica».</li>
<li>Entran con el <b>mismo correo y la misma contraseña</b> de AcuiSoft Fish. Si cambian la contraseña en AcuiSoft Fish, aquí se cambia sola. En AcuiSuite no se puede cambiar: el sistema les dice que lo hagan en AcuiSoft Fish.</li>
<li>Traen el plan (<b>Estándar</b> o <b>Premium</b>), los estanques con los extras que compraron y la misma fecha de vencimiento. La duración es igual: <b>6 meses</b> o <b>1 año</b>.</li>
<li>Una <b>Prueba</b> de AcuiSoft Fish entra como <b>Demo</b> con los días que le quedan.</li>
<li>Desde AcuiSuite <b>no se crean</b> cuentas para AcuiSoft Fish: solo se reciben. El plan <b>Profesional</b> y el <b>Honorario</b> se crean solo aquí.</li></ul>
<h3>Avisos</h3>
<p>Te llega un mensaje <b>«Nueva suscripción de AcuiSoft Fish»</b> o <b>«Renovó su suscripción de AcuiSoft Fish»</b> en la campana, como notificación y por correo. Cuando se pasan las granjas que ya existían, llega uno solo: <b>«Llegaron N suscripciones de AcuiSoft Fish»</b>.</p>
<h3>Conectar las dos plataformas</h3>
<ol><li>En la pestaña <b>AcuiSoft Fish</b> toca <b>Crear clave de conexión</b>. La clave se muestra <b>una sola vez</b>: cópiala.</li>
<li>Pásale la dirección y la clave al desarrollador de AcuiSoft Fish, con el paquete de conexión.</li>
<li>Él pasa una vez las granjas que ya existen y desde ahí cada compra, renovación o cambio llega solo.</li>
<li>Si la clave se pierde o alguien la conoce, crea otra: la anterior deja de servir. <b>Apagar la conexión</b> detiene todo; las cuentas que ya llegaron se quedan.</li></ol>` },
{ id: 'p-acuiboot', t: 'AcuiBoot: contestar los chats', k: 'acuiboot chat prospectos interesados contestar responder respuestas listas notificacion aviso socio atender', h: `
<p>Quien visita la página de inicio puede escribirle a <b>AcuiBoot</b>. Los clientes también. Los chats te llegan a ti y a tu socio. <b>Nadie ve tu nombre ni tu número</b>: las respuestas salen firmadas por el equipo.</p>
<h3>Dónde se contesta</h3><ul><li>En la <b>página de inicio</b>: toca a AcuiBoot, abajo a la derecha. El número rojo dice cuántos chats tienes sin leer.</li><li>En el <b>Panel</b>, en la pestaña <b>AcuiBoot</b>.</li><li>Desde la <b>notificación</b> del celular: tócala y se abre esa conversación. Si estás en otra herramienta, el chat sale encima, sin perder lo que estés haciendo.</li><li>En el <b>programa de PC</b>: avisa también minimizado o junto al reloj.</li></ul>
<h3>La ventana</h3><p>Arriba escoges el tamaño: <b>normal</b>, <b>mitad de la pantalla</b> o <b>completa</b>. Al abrir un chat, los clientes quedan a la izquierda, primero los que están conectados. En la lista, cada chat tiene el botón <b>Atender</b>.</p><h3>Primero contesta AcuiBoot</h3><p>Lo primero que pregunta es <b>¿Qué te interesa?</b>: AcuiSoft Fish, AcuiSuite o <b>Ayúdame a escoger</b>, que recomienda un plan según la granja. En acuisoft.com sale primero AcuiSoft Fish, y en la suite, AcuiSuite. Con <b>Regresar al menú</b>, siempre a la vista, vuelve al comienzo.</p><p>Después escoge un <b>tema</b> y una <b>pregunta</b>, y AcuiBoot responde de una vez. Hay respuestas de todas las herramientas, los planes y los precios. También puede escribir: AcuiBoot busca la respuesta. <b>Nada de eso te llega como aviso</b>: queda en el <b>Registro</b>.</p><p>Si la persona quiere <b>comprar un plan</b>, AcuiBoot le pregunta cuál y por cuánto tiempo, y te llega el aviso <b>💰 ¡Quiere comprar!</b> con el plan escogido. Ahí entras tú o tu socio.</p><p>Antes de avisarte, AcuiBoot le pide el <b>nombre</b> (el correo y la ciudad son opcionales). El aviso dice quién es, cuál programa le interesa y desde cuál página escribe.</p>
<p>Te avisa solo cuando deciden comprar, tocan <b>Hablar con un asesor</b> o lo piden por escrito. El aviso trae lo último que consultó.</p>
<h3>Responder con un toque</h3><p>Al tocar un chat se abre en una ventana grande. A la derecha están las <b>respuestas listas</b>; las que sirven para lo que escribió salen de primeras, en verde con ✓. Tócala y se envía. Con <b>✎</b> la cambias antes. En el celular están debajo: deslízalas o toca <b>Ver todas</b>.</p>
<h3>Cuando escriben varios</h3><p>Cada persona tiene su conversación. Los que están esperando salen de primeros, en rojo, con el tiempo que llevan.</p>
<h3>Entre tú y tu socio</h3><ul><li>El primero que responde, o toca <b>Atender</b>, se queda con el cliente.</li><li>Al otro le sale <b>Lo atiende…</b> con el nombre. Puede leer, y si hace falta toca <b>Atenderlo yo</b>.</li><li>Los mensajes siguientes le suenan solo a quien lo atiende. Si pasan 3 minutos sin respuesta, les suena a los dos.</li></ul>
<h3>Si nadie contesta</h3><p>La notificación suena al llegar, cada 15 segundos en el primer minuto, y a los 90 y 120 segundos. Con AcuiSuite abierta suena además un <b>timbre fuerte</b> hasta que toques <b>Atender</b> o lo silencies. Si la persona cerró la página y dejó su correo, tu respuesta le llega al correo.</p>
<h3>Que suene más fuerte</h3><p>El tono de la notificación lo pone el celular. En Android: <b>Ajustes › Aplicaciones › AcuiSuite</b> (o Chrome) <b>› Notificaciones ›</b> la de AcuiSuite <b>› Sonido</b>, y escoge uno largo, como de llamada. Activa <b>Anular No molestar</b> y sube el volumen de notificaciones. Con <b>Ajustes › Probar el timbre</b> oyes el de la suite.</p>
<h3>Terminar un chat</h3><p>El cliente puede tocar <b>Terminar chat</b> o <b>Regresar al menú</b> cuando quiera. Al terminar dice cómo lo atendieron, y eso queda en la conversación. El chat pasa a <b>Cerrados</b> y a ti te llega un aviso sin sonido.</p><p>Si la persona pasa a otra página del mismo sitio, el chat sigue abierto donde iba. En el celular no se abre solo, para no taparle la página: sale el aviso <b>Tu chat sigue aquí</b>.</p><h3>Cierre por inactividad</h3><p>Si la persona deja de escribir durante 30 minutos, AcuiBoot le pregunta si sigue ahí. Si no contesta en 2 minutos, cierra el chat. Nunca cierra mientras ella espera respuesta de un asesor. El tiempo se cambia en <b>Ajustes › Mensajes › Tiempo sin actividad</b>: 15, 30 o 60 minutos, o no cerrar.</p><h3>Registro</h3><p>Todo lo que los clientes consultan: cuántas conversaciones y preguntas, lo más preguntado, lo que AcuiBoot no supo contestar, las respuestas que no sirvieron cuántos preguntan por cada programa y desde cuál página, y cada conversación completa. Escoges 7, 30 o 90 días, buscas por nombre o palabra y lo descargas para Excel. Con <b>Escribirle</b> le respondes. Si el chat tuvo errores, arriba sale un aviso con la causa.</p>
<h3>Preguntas y respuestas</h3><p>En <b>Ajustes › Preguntas y respuestas</b> corriges una respuesta, la ocultas o agregas una nueva. En el Registro, toca una pregunta <b>Sin respuesta</b> y se la pones ahí mismo.</p>
<h3>Ajustes</h3><p>Con <b>Ajustes</b> cambias el saludo, los <b>precios de los planes</b> (se actualizan en todas las respuestas), las respuestas cortas y los sitios web donde funciona. En <b>⋮</b> puedes cerrar, bloquear o borrar una conversación.</p>
<div class="nota">Para que suene con el celular bloqueado: abre AcuiSuite en Chrome, entra a AcuiBoot y toca <b>Activar avisos</b>. Cada uno lo hace en su celular.</div>` },
{ id: 'p-telegram', t: 'Contestar los chats desde Telegram', k: 'telegram bot botfather token responder celular asesor socio', h: `
<p>A ti y a tu socio les llega cada mensaje a Telegram, y lo que respondan ahí sale en el chat. <b>No se pide ni se guarda ningún número</b>, y el cliente no ve quién contesta.</p>
<h3>Conectar el bot (una sola vez)</h3><ol><li>En Telegram busca <b>@BotFather</b>, toca <b>Iniciar</b> y escribe <b>/newbot</b>.</li><li>Ponle un nombre y un usuario que termine en <b>bot</b>.</li><li>Copia el <b>token</b> y pégalo en <b>Panel › AcuiBoot › Ajustes › Telegram</b>, con tu contraseña. Es secreto: no lo envíes a nadie.</li></ol>
<h3>Conectar a cada asesor</h3><p>Cada uno entra con <b>su propia cuenta</b> a esa misma pestaña, toca <b>Conectar mi Telegram</b> y en Telegram toca <b>Iniciar</b>.</p>
<h3>Contestar</h3><ul><li>Toca <b>Atender</b> y escribe, o desliza el mensaje del cliente para responderlo.</li><li><b>Respuestas listas</b>: un toque y se envía.</li><li><b>/chats</b> muestra los chats abiertos. Si hay varios clientes y no queda claro a cuál le escribes, el bot te pregunta.</li></ul>
<h3>Ver el registro desde Telegram</h3><ul><li><b>/resumen</b>: conversaciones, quién pidió asesor, correos, programas y ciudades, de hoy, 7 o 30 días.</li><li><b>/interesados</b>: los últimos que escribieron. Toca uno para ver su ficha y su conversación.</li><li><b>/buscar</b>: por nombre, correo, ciudad o palabra.</li><li><b>/sinrespuesta</b>: lo que AcuiBoot no supo contestar.</li><li><b>/informe</b>: enciende o apaga el informe del día, que sale después de las 6 p. m. con el primer movimiento del chat.</li></ul>` },
{ id: 'p-rapidas', t: 'Respuestas rápidas y bienvenida del asesor', k: 'respuesta rapida lista sugerencia bienvenida saludo asesor atender mis respuestas guardar toque', h: `
<p>AcuiBoot reconoce lo último que preguntó el cliente y propone la respuesta. Tú escoges: nada de esto se envía solo.</p>
<h3>Contestar sin abrir el chat</h3><p>En <b>AcuiBoot</b>, la tarjeta de cada cliente muestra su pregunta y la mejor respuesta en verde. Tócala y le llega. El chat queda a tu nombre.</p>
<h3>Dentro del chat</h3><p>En el computador, encima de la casilla de escribir salen hasta tres respuestas para lo que preguntó. En el celular salen de primeras, con ✓. Un toque la envía; con ✎ la cambias antes.</p>
<h3>Bienvenida</h3><p>Al tocar <b>Atender</b>, el cliente recibe un saludo según la hora: «Buenas tardes, Carlos. Te saluda el Equipo AcuiSoft. ¿En qué te ayudo?». Si ya preguntó algo, le dice que estás revisando su pregunta. Se cambia o se apaga en <b>Ajustes › Mensajes</b>.</p>
<p>La bienvenida no cuenta como respuesta: el cliente sigue en espera hasta que le contestes.</p>
<h3>Mis respuestas</h3><p>El botón <b>Mis respuestas</b> abre lo que es solo tuyo: tu bienvenida y tus respuestas rápidas, que salen con ⭐. En <b>palabras del cliente</b> escribe las que usaría al preguntar, separadas por comas.</p>
<h3>Guardar lo que escribes</h3><p>Cuando escribes una respuesta a mano, abajo sale <b>Guardar como rápida</b>. Ponle un título. Un super usuario también puede compartirla con todo el equipo.</p>
<h3>En Telegram</h3><ul><li><b>💡</b>: la respuesta sugerida. La lees completa y tocas <b>Enviar</b>.</li><li><b>⚡ Respuestas listas</b>: todas, con las tuyas marcadas ⭐.</li><li><b>💾 Guardar como respuesta rápida</b>: sale después de escribir una respuesta a mano.</li><li>Si el chat se atiende o se termina en el computador, el mensaje de Telegram cambia solo: dice quién lo atiende o que terminó.</li><li>Cuando se instala una versión nueva de AcuiSuite, el bot les avisa a los super usuarios con las novedades. Al asesor de ventas no le llega.</li></ul>` },
{ id: 'p-ventas', t: 'Asesor de ventas: preguntar al equipo y pasar un chat', k: 'asesor asesora ventas vendedor consulta preguntar equipo transferir pasar chat nivel', h: `
<h3>Crear su usuario</h3><p>En <b>Gestión de usuarios › Equipo de trabajo › Nuevo usuario</b> escoge el nivel <b>Asesor de ventas</b>. Entra a AcuiSuite y solo ve los chats. No ve clientes, granjas, presupuestos, registro ni ajustes.</p>
<h3>Qué ve</h3><p>Los chats que nadie ha tomado y los suyos. Conecta su Telegram con el botón <b>Mi Telegram</b>.</p>
<h3>Si no sabe algo</h3><ol><li>Busca en <b>Buscar en todas las respuestas</b>.</li><li>Si no está, toca <b>❓ Preguntar</b>. El cliente no lo ve; solo le decimos que lo está confirmando.</li><li>A los super usuarios les llega a AcuiSuite y a Telegram. Cuando uno responde, el asesor toca <b>Enviar al cliente</b>.</li></ol>
<h3>Pasar el chat</h3><p>En <b>⋮ › Pasar el chat</b> escoge a quién y escribe el motivo. Al cliente le decimos que lo va a atender otra persona del equipo.</p>
<h3>Para los super usuarios</h3><p>Las preguntas salen primero, en amarillo. En Telegram desliza el mensaje para responder: le llega al asesor, no al cliente. En AcuiSuite, después de responder, <b>Guardar respuesta</b> la agrega a Preguntas y respuestas.</p>` },
{ id: 'p-recordar', t: 'Recordatorios y mapa de interesados', k: 'recordatorio correo interesado datos cliente mapa pais ciudad ip ubicacion seguimiento', h: `
<p>Al empezar, AcuiBoot pregunta <b>nombre, correo y ciudad</b>. En <b>Ajustes › Mensajes › Datos del cliente</b> escoges si se puede saltar, si es obligatorio o si solo se pide con un asesor.</p>
<h3>Recordatorios</h3><p>En <b>Ajustes › Recordatorios</b> los activas y cambias los textos. Van por correo a quien preguntó y no siguió: a los 3 días y, si no vuelve, a los 10. Solo les llegan a quienes marcaron que los quieren recibir, y traen un enlace para no recibir más. También puedes enviar uno desde la conversación, con <b>⋮ › Enviar recordatorio</b>.</p>
<h3>Mapa</h3><p>En <b>AcuiBoot › Registro</b> está el mapa con las ciudades y los países. El lugar sale de la ciudad que escribieron o de su conexión, y es aproximado: con datos móviles suele salir Bogotá. La dirección IP se borra a los 90 días.</p>` },
{ id: 'p-ajchat', t: 'Ajustes de AcuiBoot y actualizar solo el chat', k: 'ajustes chat apariencia color tamaño horario programas vista previa actualizar zip acuiboot', h: `
<p>En <b>Panel › AcuiBoot › Ajustes</b> cambias cómo se ve el chat en AcuiSuite, los mensajes, los precios, los programas, cuándo sale y el horario de los asesores. A la derecha ves cómo queda antes de guardar. En WordPress, la apariencia se cambia en el plugin de cada sitio.</p>
<h3>Actualizar solo el chat</h3><ol><li>Entra a la pestaña <b>Actualizar</b> y sube el archivo <b>acuiboot</b>.</li><li>Revisa la versión y escribe tu contraseña.</li><li>Toca <b>Actualizar ahora</b>.</li></ol><p>Solo recibe archivos del chat. Guarda la versión anterior y, si algo falla, vuelve a ella. Los sitios de WordPress reciben el cambio solos.</p>` },
{ id: 'p-mpchat', t: 'AcuiBoot en tus sitios de WordPress (mp-Chat)', k: 'wordpress elementor plugin mp-chat agroguajira acuisoft pagina web horario color apariencia bloque', h: `
<ol><li>En WordPress: <b>Plugins › Añadir nuevo › Subir plugin</b>. Escoge el archivo <b>mp-chat-acuisoft</b>, instala y activa. Para actualizarlo después, entra a <b>AcuiBoot › Herramientas › Actualizar AcuiBoot</b> y sube ahí el archivo nuevo: solo recibe el de AcuiBoot y tus ajustes se conservan.</li>
<li>En el menú de la izquierda entra a <b>AcuiBoot</b>. Arriba debe decir <b>Conectado</b>.</li></ol>
<table><tr><th>Pestaña</th><th>Qué cambias</th></tr>
<tr><td><b>Apariencia</b></td><td>Forma del botón, tamaño, lugar y colores.</td></tr>
<tr><td><b>Mensajes</b></td><td>Nombre, firma, saludo, globito y sonido.</td></tr>
<tr><td><b>Programas</b></td><td>Los dos, solo AcuiSoft Fish o solo AcuiSuite, y cuál sale primero.</td></tr>
<tr><td><b>Dónde y cuándo</b></td><td>Páginas, celular o computador, cuándo aparece y el horario de los asesores.</td></tr>
<tr><td><b>Insertar</b></td><td>Códigos para poner el chat o un botón en una página, en un menú, con Elementor o con bloques.</td></tr>
<tr><td><b>Herramientas</b></td><td>Pasar los ajustes a otro sitio, volver a los iniciales y datos para soporte.</td></tr></table>
<p>A la derecha ves cómo queda antes de guardar. La versión del plugin es la misma del chat.</p>
<p>Funciona en agroguajira.com y acuisoft.com. Para otro sitio, agrégalo en <b>AcuiBoot › Ajustes › Páginas donde puede funcionar</b>.</p>` },
{ id: 'p-editar', t: 'Editar la información de una cuenta', k: 'editar cuenta desactivar plan estanques', h: `
<p>Toca la tarjeta de la cuenta y luego <b>Información de la cuenta</b>. Puedes cambiar sus datos, los estanques, las coordenadas de la finca y la nota, o <b>desactivar</b> la cuenta.</p>
<p>El cliente también puede poner las <b>coordenadas</b> de su finca: en su Panel, con <b>Información de la cuenta</b>, o en Visita al editar la granja. Pasan solas a tu Visita, sin cambiar las que tú hayas corregido.</p>` },
{ id: 'p-standby', t: 'Poner en standby o borrar un cliente', k: 'standby pausa desactivar borrar eliminar cliente papelera recuperar reactivar', h: `
<p>En la tarjeta del cliente toca <b>⋮</b>:</p>
<ul><li><b>Poner en standby</b>: no puede entrar a AcuiSuite, y no se borra nada. Lo reactivas con <b>Reactivar</b>. Si no tiene cuenta, deja de salir en las listas de Visita y Monitoreo.</li>
<li><b>Borrar cliente</b>: pide escribir <b>BORRAR</b> y lo pasa a la <b>Papelera</b>. Si tiene cuenta, pierde el acceso de inmediato y la cuenta queda 30 días para recuperarla; después se borra del todo.</li></ul>
<div class="nota"><b>Tus informes, visitas y muestreos nunca se borran</b> al borrar un cliente: quedan en Visita › Informes y en Monitoreo › Historial.</div>
<p>Arriba de la lista están los filtros <b>Activos</b>, <b>En standby</b> y <b>Papelera</b>. Lo pueden hacer el usuario admin y los socios con acceso total.</p>` },
{ id: 'p-cta-cliente', t: 'Qué puede hacer un cliente en su cuenta', k: 'cliente trabajadores granja permisos crear operador finca', h: `
<ul><li>Tiene <b>su granja</b>, que se crea sola con los estanques del plan, y la encuentra ya elegida en Visita y Monitoreo.</li><li>Agrega <b>los trabajadores</b> que necesite en <b>Panel</b>.</li><li>Hace sus visitas, muestreos, presupuestos y fórmulas.</li><li><b>No</b> puede crear clientes ni granjas, ni cambiar los estanques del plan. Eso lo haces tú desde el Panel.</li></ul>` },
{ id: 'p-versiones', t: 'Actualizaciones: qué cambió en cada versión', k: 'actualizaciones historial versiones cambios novedades buscar', h: `
<p>En la pestaña <b>Actualizaciones</b> los super usuarios del equipo ven las últimas 10 versiones con cada cambio. <b>Ver anteriores</b> muestra más y el buscador encuentra un cambio por palabra. También se abre desde tu perfil.</p>` },
{ id: 'p-volver', t: 'Volver a una versión o a una fecha', k: 'volver version anterior fecha error instalar otra rollback deshacer', h: `
<p>Las secciones de abajo (<b>Volver a una versión</b>, <b>Limpiar archivos sin uso</b> y <b>Repositorio</b>) empiezan cerradas: toca su título para abrirlas o cerrarlas. El Panel recuerda cuál dejaste abierta.</p>
<p>Si la última versión trae un error, en <b>Sistema › Actualizaciones</b> tienes dos caminos:</p>
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Volver a la X</b></td><td>Pone otra vez la versión que tenías justo antes, con un clic.</td></tr>
<tr><td><b>Ver las versiones publicadas</b></td><td>Lista todas las versiones con su fecha y lo que trae cada una. Toca <b>Instalar esta</b> en la que quieras, más nueva o más vieja.</td></tr></table>
<p>Antes de cambiar se guarda copia de la versión que tienes. Tus datos, fotos, firmas, copias de seguridad y config.php no se tocan. Si escoges una versión más vieja, la actualización automática no vuelve a subirla sola hasta que salga otra versión o toques <b>Buscar actualizaciones ahora</b>.</p>` },
{ id: 'p-limpiar', t: 'Limpiar archivos sin uso del servidor', k: 'limpiar purga archivos sin uso imagenes viejas espacio servidor borrar deshacer', h: `
<p>Con el tiempo quedan en el servidor imágenes y archivos de versiones viejas que AcuiSuite ya no usa. En <b>Sistema › Actualizaciones</b> toca <b>Buscar archivos sin uso</b>:</p>
<ol><li>Sale la lista con el tamaño y la fecha de cada archivo. Desmarca los que quieras dejar.</li>
<li>Toca <b>Limpiar los marcados</b> y confirma.</li>
<li>Antes de borrar se guarda una copia en las copias de seguridad del servidor. Si algo falta, toca <b>Deshacer la última limpieza</b>.</li></ol>
<p>Nunca se tocan tus datos, las fotos, firmas y PDF de los informes, las copias de seguridad, config.php ni la app de Android que se ofrece hoy.</p>` },
{ id: 'p-repo', t: 'Repositorio privado de AcuiSuite y token de GitHub', k: 'repositorio github token privado acuisuite actualizaciones conectar', h: `
<p>AcuiSuite tiene su propio repositorio privado, <b>Agroguajira/acuisuite</b>. Para que tu sitio lea de ahí las actualizaciones necesita un token de GitHub de solo lectura:</p>
<ol><li>En GitHub entra a <b>Settings › Developer settings › Personal access tokens › Fine-grained tokens</b> y toca <b>Generate new token</b>.</li>
<li>En <b>Repository access</b> escoge <b>Only select repositories</b> y marca <b>Agroguajira/acuisuite</b>.</li>
<li>En <b>Repository permissions</b> pon <b>Contents: Read-only</b>. Ponle vencimiento de un año.</li>
<li>En <b>Sistema › Actualizaciones › Repositorio de AcuiSuite</b> pega el token y toca <b>Guardar y probar</b>.</li></ol>
<p>Mientras no pongas el token, las actualizaciones siguen llegando del repositorio de antes. Cuando el token venza, crea otro y pégalo igual.</p>` },
{ id: 'p-configurar', t: 'Clientes y granjas se configuran aquí, en el Panel', k: 'editar borrar quitar granja cliente configurar nombre cambiar duplicada dos veces repetida panel', h: `
<p>Desde la versión 1.5.110 los clientes y las granjas se <b>crean, editan y quitan en el Panel</b>. Visita y Monitoreo solo los usan. Allí, los botones <b>Nuevo cliente</b>, <b>Editar</b> y <b>Agregar granja</b> lo traen aquí (necesita internet).</p>
<ul><li><b>Editar datos</b> (en la ficha del cliente): nombre, cédula, teléfono, correo, departamento, municipio, notas y de quién son sus granjas.</li>
<li><b>Editar granja</b>: nombre, departamento, municipio, zona y GPS.</li>
<li><b>Quitar</b>: la granja deja de salir en las listas. Sus informes y muestreos <b>no se borran</b>.</li>
<li>Los estanques y la siembra se cambian en <b>Configurar estanques</b>, aquí o en Visita y Monitoreo.</li></ul>
<p>Cuando el cliente tiene cuenta, su granja está en dos lugares: en su cuenta y en tu Visita. Las dos copias quedan <b>enlazadas</b>: si le cambias el nombre a una, la otra cambia igual, y la granja nunca sale dos veces.</p>` },
{ id: 'p-profesional', t: 'Plan Profesional: Mis granjas y Asesoría técnica', k: 'profesional plan asesoria tecnica mi granja una sola propia limite colaborador', h: `
<p>Las cuentas con <b>Plan Profesional</b> y las <b>de colaborador (honoraria)</b> tienen en su Panel la pestaña <b>Mi granja</b> con dos fichas:</p>
<ul><li><b>Mis granjas</b>: su propia producción. El plan trae <b>1 granja propia</b>.</li><li><b>Asesoría técnica</b>: las granjas de los productores que contratan su asesoría, <b>sin límite</b>.</li></ul>
<p><b>＋ Agregar granja</b> pregunta de quién es. Si ya tiene su granja propia, «Es mía» sale apagado. El servidor tampoco deja guardar una segunda granja propia (queda en el Registro como «Intentó guardar sin permiso»). Si una cuenta ya tenía más de una, no se borra nada: sale un aviso para pasar las otras a Asesoría técnica.</p>
<p><b>Cuenta de colaborador (honoraria)</b>: funciona igual que la Profesional: <b>1 granja propia</b> y <b>Asesoría técnica sin límite</b>. Sus granjas de Asesoría técnica no salen en su ficha de la cuenta principal; solo su granja propia.</p>` },
{ id: 'p-ml', t: 'Mercado Libre: clave de la aplicación', k: 'mercado libre app id clave secreta foto presupuesto producto devcenter', h: `
<p>Mercado Libre ya no deja ver sus productos sin la clave de una aplicación. En <b>Sistema › Mercado Libre</b> pegas el <b>App ID</b> y la <b>Clave secreta</b> de tu aplicación (developers.mercadolibre.com.co › DevCenter) y tocas <b>Guardar y probar</b>. Con «✓ Conectada», Presupuesto vuelve a mostrar la foto, el nombre y el precio de los enlaces de Mercado Libre de <b>todos los productores</b>.</p>
<p>La clave queda en tu servidor, nunca en el código. Si Mercado Libre no la acepta, dice el motivo (por ejemplo, si la aplicación sigue en revisión).</p>` },
{ id: 'p-clientes', t: 'Clientes de Visita y Monitoreo, y los que tienen cuenta', k: 'clientes visita agua crear cuenta para el cliente agregar', h: `
<ul><li><b>Crearle su cuenta</b>: para un cliente que registraste en Visita o en Monitoreo y que ahora va a entrar por su lado. Se abre la ficha con sus datos.</li>
<li><b>Agregar a mi Visita y Monitoreo</b>: para un cliente que tiene cuenta pero no está en tus listas. Si ya estaba, no le cambia los estanques ni el plan.</li></ul>
<p>Lo que el cliente hace en su cuenta y lo que tú haces en la tuya se guarda por separado. La tarjeta suma los informes de los dos lados.</p>` }
]},
{ n: 'Equipo de trabajo', a: [
{ id: 'p-equipo', t: 'Crear y editar usuarios', k: 'nuevo usuario equipo cargo profesion whatsapp contraseña activo', h: `
<p>En <b>Equipo de trabajo</b> (o al abrir una cuenta) toca <b>＋ Nuevo usuario</b>. Escribe su nombre, correo, <b>celular</b> (elige el país tocando la bandera), el usuario para entrar, el nivel y la contraseña (o toca <b>Generar</b>).</p>
<p>Marca si quieres enviarle sus datos por <b>correo</b> y por <b>WhatsApp</b>. </p>
<p>El <b>cargo</b> y la <b>profesión</b> son solo para el <b>Equipo de trabajo</b> (tu cuenta principal) y salen en su tarjeta. En los usuarios de las cuentas de clientes no se piden ni se muestran.</p>
<p>Para quitarle el acceso sin borrarlo, desmarca <b>Activo</b>. Para eliminarlo toca <b>Eliminar</b> y escribe <b>BORRAR</b> para confirmar. Sus informes y registros se conservan.</p>` },
{ id: 'p-mensaje', t: 'Mensaje para el equipo', k: 'mensaje equipo aviso correo whatsapp reunion', h: `
<p>Debajo de las tarjetas del equipo está el cuadro <b>Mensaje para el equipo</b>. Escribe el asunto y el mensaje, elige a quién va (o <b>Todos</b>) y:</p>
<ul><li><b>🔔 Enviar por la aplicación</b>: le sale a cada persona en la campana de arriba, dentro de AcuiSuite.</li>
<li><b>📧 Enviar por correo</b>: le llega a cada persona elegida que tenga correo.</li>
<li><b>WhatsApp</b>: hay un botón verde por persona que abre WhatsApp con el mensaje listo (WhatsApp no deja enviar a varios a la vez desde una página).</li></ul>
<p>El texto queda guardado para la próxima vez con <b>Guardar texto</b>.</p>` },
{ id: 'p-mensajes', t: 'Mensajes por la aplicación', k: 'mensajes aplicacion campana usuarios clientes enviar leido todos aviso', h: `
<p>En la pestaña <b>Mensajes</b> les escribes a los usuarios dentro de AcuiSuite.</p>
<ol><li>Escribe el asunto y el mensaje.</li>
<li>Elige a quién va: <b>Todos los usuarios</b>, <b>Titulares de las cuentas</b> (los administradores de las cuentas de tus clientes), <b>Mi equipo</b>, o marca cuentas y personas en la lista. El buscador encuentra por nombre o por cuenta.</li>
<li>Toca <b>Enviar mensaje</b>.</li></ol>
<p>A cada persona le sale el número en la <b>campana</b> de arriba, en cualquier herramienta. Si entra con mensajes sin leer, se abren solos una vez. En <b>Mensajes enviados</b> ves quién lo leyó y cuándo, y puedes <b>Borrar</b> un mensaje: se quita también de la campana de quienes lo recibieron.</p>
<p>Quien recibe un mensaje también lo puede <b>Borrar</b> de su campana. No se le quita a los demás, y tú lo sigues viendo en Mensajes enviados. Los mensajes <b>se borran solos</b>: de la campana, 7 días después de leerlos, y de Mensajes enviados a los 90 días. Los que no se han leído se quedan hasta los 90 días.</p>
<p>También les llega como <b>notificación</b> al celular, la tablet o el computador, aunque AcuiSuite esté cerrada, si esa persona activó los avisos en ese equipo. En la lista, la campanita 🔔 junto al nombre indica quién los tiene activados. Mira cómo se activan en <b>Avisos en el celular y el computador</b>.</p>
<div class="nota">Quien no tenga los avisos activados ve el mensaje al abrir AcuiSuite. Para algo urgente usa también WhatsApp o correo.</div>
<p>El super usuario y el administrador de una cuenta solo les pueden escribir a los usuarios de su propia cuenta.</p>` },
{ id: 'p-perfil', t: 'Mi perfil y foto', k: 'perfil foto avatar nombre cargo profesion whatsapp correo', h: `
<p>Cada persona pone su propia foto en <b>Mi perfil</b> (en el menú de su nombre, arriba a la derecha). Toca <b>📷 Cambiar foto</b>, elige una imagen y toca <b>Guardar</b>. La foto se recorta en cuadrado y se reduce para que pese poco.</p>
<p>La foto sale en su tarjeta del Panel, en el saludo de inicio y en el botón con su nombre arriba de cada herramienta. Ahí también cambia su nombre, correo y WhatsApp, y en el equipo de trabajo también su cargo y profesión.</p>` }
]},
{ n: 'Copias de seguridad', a: [
{ id: 'p-copias', t: 'Copias automáticas y respaldo del sitio', k: 'copia seguridad respaldo automatica descargar restaurar plazo dias', h: `
<p>El servidor hace <b>solo una copia completa cada día</b> (todas las cuentas con sus usuarios, clientes, granjas, informes, presupuestos, muestreos y el buzón). Se hace la primera vez que alguien usa AcuiSuite en el día.</p>
<ul><li>En <b>Guardarlas durante</b> eliges cuántos días se guardan (7 a 365). Las más viejas se borran solas.</li>
<li>Toca un día para ver la copia de <b>cada cuenta</b> con su botón <b>Descargar</b>, o <b>Descargar todo</b> para el día completo.</li>
<li><b>Hacer la copia de hoy</b> la crea en ese momento.</li>
<li>Si una copia falla, sale un aviso rojo con la causa y se vuelve a intentar sola cada 10 minutos.</li></ul>
<p><b>Descargar respaldo completo ahora</b> baja un archivo con todo el sitio al momento. <b>Restaurar</b> no borra nada: solo agrega lo que falta y actualiza lo que en la copia es más nuevo.</p>` },
{ id: 'p-semanal', t: 'Recordatorio semanal de la copia', k: 'recordatorio semanal copia descargada', h: `
<p>Cada semana AcuiSuite te recuerda descargar una copia del sitio y guardarla fuera del servidor (en tu computador o en Drive). El aviso sale en la pantalla de inicio y en Copias de seguridad.</p>
<p>Cuando descargas una copia del sitio, el aviso cambia a <b>✓ Copia semanal descargada</b> con la fecha, y vuelve a salir a los 7 días.</p>` }
]},
{ n: 'Buzón y registro', a: [
{ id: 'p-buzon', t: 'Buzón de sugerencias', k: 'sugerencias mejoras errores estado respuesta paginas', h: `
<p>Aquí llegan las mejoras y los errores que envían los usuarios. Filtra por estado (Nueva, En evaluación, Aprobada, Ya está en la suite, Descartada). Se muestran <b>10 por página</b>; usa los números de abajo para pasar de página.</p>
<p>Al cambiar el estado, escribir una respuesta y tocar <b>Guardar</b>, el usuario ve el aviso al entrar a AcuiSuite (y le llega por correo si tiene).</p>` },
{ id: 'p-actividad', t: 'Registro de actividades', k: 'registro actividades quien borro creo cambio entro sesion csv excel paginas', h: `
<p>Muestra todo lo que los usuarios <b>crean, cambian o borran</b> en la nube y cuándo <b>entran</b>, con la fecha, la hora y la conexión. Filtra por cuenta, acción, usuario y fechas. Se muestran <b>10 filas por página</b>.</p>
<p><b>Por sesión:</b> cada fila «Entró · Sesión» guarda adentro lo que esa persona hizo hasta que volvió a entrar, y dice cuántas actividades son. Tócala para verlas (▸ Ver lo que hizo) y otra vez para ocultarlas. Lo que no tiene sesión, como las actualizaciones automáticas, sale suelto.</p><p>Cada sesión dice cuántos <b>cambios</b> hubo y qué herramientas <b>abrió</b> (Visita, Monitoreo…). Si no cambió nada dice <b>«Sin cambios · solo consultó»</b>. Dos entradas seguidas sin nada entre ellas se juntan en una («entró 2 veces seguidas»). Si alguien quiso guardar algo que su rol no permite, sale <b>«Intentó · Sin permiso»</b>: no se guardó.</p>
<p><b>Descargar (Excel CSV)</b> baja todas las filas del filtro. Se guarda 2 años.</p>` },
{ id: 'p-correo', t: 'Correo de bienvenida', k: 'correo remitente smtp hostinger asunto mensaje prueba', h: `
<p>Escribe el correo desde el que salen los mensajes (por ejemplo <b>acuisuite@agroguajira.com</b>), su contraseña, el nombre que verán, el asunto y el mensaje. Los datos de acceso y el enlace se agregan solos. Con <b>Enviar prueba</b> ves cómo llega.</p>` }
]},
{ n: 'Preguntas frecuentes', a: [
{ id: 'p-faq', t: 'Preguntas frecuentes del Panel', k: 'dudas preguntas', h: `
<h3>¿Qué necesita la recuperación de contraseña?</h3><p>Que en <b>Correo de bienvenida</b> esté configurado el correo que envía. Si la persona no tiene correo registrado, llega un aviso a la campana de su administrador para que le ponga una contraseña nueva.</p>
<h3>¿Cuál es el usuario con el que entra el cliente?</h3><p>El <b>correo del usuario</b> que escribiste junto a la contraseña. El otro correo es solo de contacto.</p>
<h3>¿Por qué no se abrió WhatsApp?</h3><p>Revisa que el número esté escrito. En el computador se abre WhatsApp Web o la app de escritorio; si el navegador bloquea ventanas, toca el botón verde otra vez.</p>
<h3>¿Puedo borrar una cuenta?</h3><p>Se <b>desactiva</b> para que nadie entre; los datos se conservan por seguridad.</p>
<h3>¿Las copias guardan las fotos?</h3><p>Guardan las firmas y todos los datos. Las fotos de los informes siguen en el servidor.</p>` }
]}
]};
