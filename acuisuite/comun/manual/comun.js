/* Manual y ayuda · artículos comunes a toda la suite (barra, nube, sin internet, copias, app…) */
window.ACUI_MAN = window.ACUI_MAN || {};
ACUI_MAN.comun = { cats: [
{ n: 'Funciones de toda la suite', a: [
{ id: 'c-barra', t: 'Botones del encabezado', k: 'encabezado barra superior iconos botones herramientas nube refrescar mensajes sugerencias tema perfil', h: `
<p>Todas las herramientas tienen la misma barra azul arriba. De izquierda a derecha:</p>
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Logo y nombre</b></td><td>Te lleva al inicio de AcuiSuite.</td></tr>
<tr><td><b>Herramientas (cuatro cuadros)</b></td><td>Vuelve a la pantalla de inicio para cambiar de herramienta.</td></tr>
<tr><td><b>Nube</b></td><td>Muestra si estás conectado y si todo quedó guardado. Verde: conectado y listo sin internet. Naranja con %: falta guardar herramientas para usarlas sin internet. Gris: sin internet. Rojo: sin conexión con el servidor. En Visita, además sube tus datos en ese momento.</td></tr>
<tr><td><b>Refrescar (flecha circular)</b></td><td>Trae la versión más nueva. No borra tus datos. Necesita internet.</td></tr>
<tr><td><b>Mensajes (campana)</b></td><td>Los mensajes que te envían. El número rojo dice cuántos no has leído. Los leídos se borran solos a los 7 días, o antes si tocas <b>Borrar</b>.</td></tr>
<tr><td><b>Sugerencias (bombillo)</b></td><td>Envía una mejora o reporta un error.</td></tr>
<tr><td><b>Modo claro / oscuro (sol o luna)</b></td><td>Cambia los colores de la pantalla.</td></tr>
<tr><td><b>Perfil (tu nombre o tu foto)</b></td><td>Abre el menú con todo lo tuyo.</td></tr></table>
<h3>Dentro del perfil</h3>
<table><tr><th>Botón</th><th>Qué hace</th></tr>
<tr><td><b>Mi perfil</b></td><td>Tu foto, nombre, correo y WhatsApp. Toca la foto para verla en grande, con los botones Cambiar foto y Quitar foto. El dueño también pone ahí su <b>Usuario para entrar</b>, en vez de admin.</td></tr>
<tr><td><b>Cambiar contraseña</b></td><td>Pide la actual y dos veces la nueva.</td></tr>
<tr><td><b>Actualizaciones</b></td><td>Los cambios de cada versión. Lo ven los super usuarios del equipo.</td></tr>
<tr><td><b>Manual y ayuda</b></td><td>Este manual, con índice y buscador.</td></tr>
<tr><td><b>Ajustes de Visita</b></td><td>Solo en Visita: tu firma, el pie del informe y los rangos.</td></tr>
<tr><td><b>Panel de administración</b></td><td>Solo para super usuarios y administradores.</td></tr>
<tr><td><b>Copia de seguridad</b></td><td>Guarda o recupera un archivo con tus datos.</td></tr>
<tr><td><b>Copias automáticas</b></td><td>Recupera una copia de las que se hacen solas cada día.</td></tr>
<tr><td><b>Cerrar sesión</b></td><td>Sale de tu usuario en este equipo.</td></tr></table>` },
{ id: 'c-sesion', t: 'Iniciar sesión y guardar en la nube', k: 'login usuario contraseña sincronizar servidor', h: `
<p>Entras con el <b>correo</b> (tu usuario) y la <b>contraseña</b> que te dio el administrador. Al iniciar sesión, lo que haces se guarda en este equipo y también en la nube de tu cuenta, para verlo desde otro computador, tablet o celular.</p>
<h3>Cómo saber si se guardó en la nube</h3>
<ol><li>Toca la <b>nube</b> de la barra superior.</li><li>Debe decir <b>Conectado al servidor</b> en verde.</li><li>Si dice que no hay conexión, sigue trabajando: todo queda en el equipo y se sube solo cuando vuelva el internet.</li></ol>
<h3>Varias personas en la misma cuenta</h3>
<p>Cada cuenta (finca, granja o empresa) tiene sus propios usuarios. Todos ven los mismos clientes, granjas e informes de la cuenta. Lo que crea un usuario lo ven los demás cuando sus equipos se sincronizan.</p>
<div class="ojo">Si cierras sesión en un equipo compartido, los datos quedan guardados en la nube y vuelven a aparecer cuando entres de nuevo.</div>` },
{ id: 'c-clave', t: 'Cambiar o recuperar la contraseña', k: 'olvide contraseña usuario recuperar cambiar clave correo enlace no puedo entrar', h: `
<h3>Cambiarla</h3><ol><li>Toca tu nombre, arriba a la derecha.</li><li>Toca <b>Cambiar contraseña</b>.</li><li>Escribe la actual y dos veces la nueva: mínimo 8 caracteres, con letras y números.</li></ol><p>Se cierra tu sesión en los demás equipos.</p>
<h3>No recuerdo el usuario o la contraseña</h3><ol><li>En la pantalla de entrada toca <b>¿Olvidaste tu usuario o contraseña?</b></li><li>Escribe tu usuario o tu correo.</li><li>Abre el correo que te llega: trae tu usuario y un botón para crear una contraseña nueva.</li></ol><p>El enlace sirve una vez y vence en 1 hora. Si no llega, mira en <b>Correo no deseado</b>.</p>
<div class="nota">Revisa que tu correo esté bien en <b>Mi perfil</b>: a ese correo llega el enlace. La contraseña del usuario <b>admin</b> se cambia en el archivo api/config.php del servidor.</div>` },
{ id: 'c-offline', t: 'Trabajar sin internet', k: 'offline sin conexion modo sin internet porcentaje anillo verde', h: `
<p>AcuiSuite funciona sin internet si antes preparaste el equipo. Así se prepara:</p>
<ol><li>Con internet, toca la <b>nube</b> de la barra superior.</li><li>Activa <b>Modo sin internet</b>. El anillo muestra el avance en %.</li><li>Espera a que llegue al <b>100 %</b> y se ponga verde.</li></ol>
<p>Mientras no llegue al 100 %, la <b>nube</b> tiene un <b>punto naranja con el porcentaje</b> (por ejemplo «14 %»; en rojo si no hay internet) y en el inicio sale una franja: «Todavía no puedes trabajar sin internet: 14 %». Deja AcuiSuite abierto con internet. Cuando termina dice <b>Listo: ya puedes trabajar sin internet</b>. Si no se pudo, toca <b>Reintentar</b>. El punto verde solo sale cuando hay conexión <b>y</b> todo está guardado.</p>
<p>Para trabajar sin conexión deben estar <b>los dos indicadores en verde</b>: <b>Conectado al servidor</b> (la última vez que hubo internet) y <b>Modo sin internet al 100 %</b>.</p>
<h3>¿Qué pasa con lo que hago sin internet?</h3>
<p>Se guarda en el equipo. Cuando vuelva la conexión, se sincroniza solo con la nube. No cierres sesión mientras tengas registros sin subir.</p>
<div class="nota">Si una herramienta dice «Esta herramienta aún no está lista sin internet», vuelve a tener conexión, abre la nube y espera a que el Modo sin internet llegue al 100 %.</div>` },
{ id: 'c-actualizar', t: 'Actualizaciones de AcuiSuite', k: 'version nueva novedades refrescar actualizar', h: `
<p>Cuando hay una versión nueva, el inicio de AcuiSuite se actualiza solo (verás una pantalla azul que dice «Actualizando… tus datos no se borran»). Las herramientas nunca se recargan solas mientras trabajas: se actualizan cuando vuelves al inicio.</p>
<p>Después de actualizar aparece una ventana con las <b>novedades</b>: un resumen de lo que cambió.</p>
<h3>Si no ves un cambio</h3>
<ol><li>Toca <b>Refrescar</b> en la barra superior, o el botón azul <b>Actualizar AcuiSuite</b> si sale abajo.</li><li>Espera a que termine. No borra tus datos.</li></ol>
<div class="nota"><b>Tus datos nunca se borran con una actualización.</b> Cada versión conserva y migra todo lo guardado.</div>` },
{ id: 'c-android', t: 'App de Android', k: 'apk instalar celular tablet actualizar app naranja', h: `
<p>La app de Android abre siempre la versión más nueva de AcuiSuite, la que dice abajo en el inicio. Muy de vez en cuando hay que actualizar también la app. En ese caso verás:</p>
<ul><li>Una ventana «Nueva versión de la app».</li><li>Un botón naranja <b>Actualizar app</b> abajo y un «!» en la nube, hasta que la instales.</li></ul>
<h3>Cómo actualizar</h3>
<ol><li>Toca <b>Actualizar app</b>. Se descarga el archivo APK.</li><li>Android abre el instalador: toca <b>Actualizar</b> o <b>Instalar</b>.</li><li>No hace falta desinstalar la app anterior. Tus datos se conservan.</li></ol>
<p>La app borra sola los APK viejos descargados para que no se acumulen.</p>
<div class="ojo">Si Android pide permiso para «instalar apps desconocidas», actívalo solo para AcuiSuite.</div>` },
{ id: 'c-avisos', t: 'Avisos en el celular y el computador', k: 'notificaciones avisos campana push activar android iphone windows brave permiso mensajes', h: `
<p>Con los avisos activados, los mensajes de AcuiSuite llegan como notificación <b>aunque esté cerrada</b>. Se activan una vez en cada equipo.</p>
<table><tr><th>Equipo</th><th>Cómo se activan</th></tr>
<tr><td><b>Computador, o Android en el navegador</b></td><td>Toca <b>Activar</b> en el cuadro que sale en el inicio, o la <b>campana</b> y luego <b>Activar avisos</b>. Cuando el navegador pregunte, toca <b>Permitir</b>.</td></tr>
<tr><td><b>App de Android</b></td><td>Los mensajes salen en la campana al abrirla. Para recibirlos como notificación, abre AcuiSuite en Chrome o Brave de ese mismo equipo y activa los avisos ahí.</td></tr>
<tr><td><b>iPhone o iPad</b></td><td>En Safari toca <b>Compartir › Agregar a inicio</b>, abre AcuiSuite desde ese ícono, toca la campana y <b>Activar avisos</b>.</td></tr></table>
<p>Con <b>Probar</b>, en la campana, te envías un aviso de prueba.</p>
<h3>Si no llegan</h3>
<ul><li><b>Brave</b>: abre <b>brave://settings/privacy</b>, activa <b>Usar los servicios de Google para la mensajería push</b> y reinicia Brave.</li>
<li>Revisa que las notificaciones del navegador estén permitidas en los ajustes de Windows o de Android, y que no esté en modo «No molestar».</li>
<li>En el computador, el navegador debe estar abierto en segundo plano. Si estaba cerrado, el aviso llega al abrirlo.</li></ul>` },
{ id: 'c-pc', t: 'Instalar AcuiSuite en el computador', k: 'pc windows chrome brave edge instalar escritorio icono', h: `
<p>Puedes instalar AcuiSuite como una aplicación del computador, con su propio ícono y ventana:</p>
<ul><li><b>Chrome:</b> menú <span class="bt">⋮</span> › Transmitir, guardar y compartir › Instalar página como app, o el ícono de instalar en la barra de direcciones.</li>
<li><b>Brave:</b> menú <span class="bt">≡</span> › Instalar AcuiSuite (o brave://apps).</li>
<li><b>Edge:</b> menú <span class="bt">···</span> › Aplicaciones › Instalar este sitio como aplicación.</li></ul>
<p>La franja azul de arriba sirve para mover la ventana. Los íconos pequeños que salen junto a minimizar (menú, extensiones, llave) son del navegador; la página no los puede quitar.</p>` },
{ id: 'c-copia', t: 'Copia de seguridad de tus datos', k: 'respaldo backup drive restaurar archivo', h: `
<p>Además de la nube, puedes guardar una copia en un archivo:</p>
<ol><li>Toca tu <b>perfil</b> (arriba a la derecha) › <b>Copia de seguridad</b>.</li><li>Toca <b>Crear copia</b>. Se descarga un archivo con todos tus datos de este equipo (y de la nube si eres administrador).</li><li>Con <b>Enviar a mi Drive</b> la compartes a Google Drive, correo o WhatsApp.</li></ol>
<h3>Restaurar</h3>
<p>En la misma ventana, <b>Restaurar copia</b> y eliges el archivo. La restauración <b>une</b> la copia con lo que tienes: gana lo más reciente y no se borra nada. Solo si marcas <b>Reemplazar</b> se cambia todo por la copia.</p>
<p>El servidor también guarda copias automáticas y cada equipo sube una copia diaria; el administrador las ve en el Panel.</p>` },
{ id: 'c-sug', t: 'Enviar sugerencias o reportar errores', k: 'buzon idea mejora error reporte', h: `
<ol><li>Toca el <b>bombillo</b> de la barra superior.</li><li>Elige <b>Sugerir una mejora</b> o <b>Reportar un error</b>.</li><li>Escribe qué pasó o qué te gustaría, con el mayor detalle posible, y envía.</li></ol>
<p>Cada sugerencia la revisa el equipo de Agroindustriales de la Guajira. Cuando cambie de estado (en revisión, aprobada, hecha…) te llega un aviso en la suite y, si tienes correo, un mensaje.</p>` },
{ id: 'c-tema', t: 'Modo claro y modo oscuro', k: 'tema oscuro claro noche colores', h: `<p>El botón del <b>sol / luna</b> cambia los colores. El modo oscuro descansa la vista de noche. La elección se guarda para todas las herramientas de este equipo.</p>` },
{ id: 'c-borrar', t: 'Avisos antes de borrar', k: 'eliminar borrar confirmar BORRAR', h: `
<p>Antes de borrar cualquier cosa aparece un aviso rojo que dice qué se va a borrar. Para borrar varias cosas a la vez, o algo importante como un presupuesto o un usuario, hay que <b>escribir la palabra BORRAR</b>. Así se evita borrar algo por un toque accidental.</p>` },
{ id: 'c-faq', t: 'Preguntas frecuentes', k: 'dudas faq problemas', h: `
<h4>¿Se pierden mis datos al actualizar?</h4><p>No. Cada actualización conserva todo lo guardado.</p>
<h4>Hice un cambio en un equipo y no lo veo en el otro.</h4><p>Revisa que los dos estén con sesión iniciada en la misma cuenta y que la nube diga <b>Conectado al servidor</b>. Luego toca <b>Refrescar</b>.</p>
<h4>La pantalla se ve rara o no aparece algo nuevo.</h4><p>Toca <b>Refrescar</b>. Si sigue igual, cierra y abre la app.</p>
<h4>Mi demostración terminó.</h4><p>Verás una pantalla azul con el botón para escribirnos por el chat. Tus datos se conservan si compras un plan.</p>
<h4>Dice que estoy como observador.</h4><p>Tu plan se venció hace más de 48 horas. Durante <b>5 días</b> puedes ver y exportar todo, pero no hacer cambios. Toca <b>Escríbenos para renovar</b>: al renovar sigues donde ibas.</p>
<h4>Dice que mi plan venció y no me deja entrar.</h4><p>Pasaron las 48 horas y los 5 días para solo ver. Renueva tu plan y vuelves a entrar: <b>todos tus datos están guardados</b>.</p>
<h4>Mi cuenta viene de AcuiSoft Fish.</h4><p>Entras con el mismo correo y la misma contraseña de AcuiSoft Fish. Para cambiar la contraseña, hazlo en AcuiSoft Fish y aquí se cambia sola.</p>
<h4>Olvidé mi contraseña.</h4><p>En la pantalla de entrada toca <b>¿Olvidaste tu usuario o contraseña?</b> y escribe tu usuario o tu correo. También te la puede cambiar el administrador de tu cuenta desde el Panel.</p>` }
]}
]};
