=== mp Tabla de Precios ===
Contributors: Agroindustriales de la Guajira
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 1.14.1
License: GPLv2 or later

Requiere: Elementor 3.5+ | PHP 7.4+

Widget de Elementor para crear tablas de precios: planes ilimitados, colores por plan,
periodos mensual / semestral / anual (activables por separado), insignias, plan destacado,
efectos y estilos.

Uso: Elementor > categoría "MP Widgets" > "MP tabla de precios".
Características: una por línea; empieza con "-" para marcarla como no incluida.

Novedades 1.2.0: borde por plan y general, tipo de relleno (degradado / sólido / sin relleno); si se quitan los colores de un plan ya no se aplican colores predefinidos.
Novedades 1.2.1: colores del botón independientes por plan (fondo, texto y hover).

Panel: menú lateral "mp Tabla de Precios" (pestañas Inicio, Enlaces de pago, Pago con QR, Prueba gratis y Actualizaciones).

Actualizar: las versiones nuevas se detectan solas desde GitHub (Agroguajira/wordpress). En el panel, pestaña Actualizaciones, pulsa "Actualizar a la versión X" o activa "Actualizar automáticamente". También puedes subir el zip mp-tabla-de-precios-versión.zip en Plugins > Actualizar plugins MP o en Plugins > Añadir nuevo > Subir plugin.

== Changelog ==

= 1.14.1 =
* Las ventanas de pago y de demo usan el mismo código de color del plan, sin oscurecerlo.
* Nueva opción en Elementor: Estilo > Ventana de pago y de demo > Oscurecer, de 0 a 40 %. Viene en 0.

= 1.14.0 =
* Las ventanas de pago y de demo salen con el color del plan que toca el cliente: encabezado, botones, bordes y enlaces.
* Nueva opción en Elementor: Estilo > Ventana de pago y de demo > Color de la ventana, con Color del plan, Azul original y Otro color.
* Los colores claros, como el naranja y el verde, se oscurecen lo necesario para que se lea la letra blanca. El QR oficial no cambia.

= 1.13.0 =
* La demo de 7 días es de AcuiSuite: la ventana trae su logo y dice qué incluye, una granja de demostración con 6 estanques, 4 especies y alertas reales.
* Al enviarla, le dice al cliente que recibirá por correo la dirección, el usuario y la contraseña.
* Los textos que ya habías cambiado en la pestaña Prueba gratis se conservan. Solo se cambian los de fábrica.
* Va con AcuiSuite 1.5.130, donde se activa con un solo toque.

= 1.12.0 =
* Corregido: al tocar "He realizado el pago" salía "No se pudo enviar" y se borraban los datos, aunque el pago sí había llegado a AcuiSuite. Ahora el aviso dice si falló la conexión o si el servidor no lo aceptó.
* Prueba gratis: el botón abre una ventana sencilla, como la del pago, con nombre, correo, celular y granja obligatorios.
* La solicitud llega a AcuiSuite, en Panel > Pagos en línea, como "Por activar". Los correos configurados reciben una copia. Si AcuiSuite no responde, la solicitud queda en WordPress y en el correo, con un aviso.
* El plan que dice "gratis", "prueba" o "demo" abre el formulario aunque tenga un enlace. Otro botón de la misma página lo abre con el enlace #prueba-gratis.
* El correo y el celular se revisan al salir del campo y al enviar: avisa si falta la @, si el celular no tiene los números de su país y si el correo parece mal escrito, como gmial.com.
* Captura del pago desde el celular: el botón pide solo imágenes, para que Android muestre la galería. El PDF tiene su propio botón.

= 1.11.0 =
* Formulario de pago más sencillo: cabe en la pantalla del computador, la tablet y el celular, con botones y cuadros del mismo tamaño.
* El plan sale del botón que toca el cliente, con sus estanques, el regalo y el valor. En el formulario no se puede cambiar.
* El Plan Profesional dice "Desde 6 meses" en el periodo mensual y no abre el pago.
* La llave y el valor van en un solo cuadro, cada uno con su botón Copiar. En el celular se paga con la llave y el botón de enviar queda siempre a la vista.
* Wompi queda escondido. Se muestra desde AcuiSuite, en Panel > Pagos en línea > Configuración de Wompi. Si AcuiSuite no responde, el botón abre el enlace de pago de siempre.
* Créditos al pie. Va con AcuiSuite 1.5.128; con la 1.5.127 también recibe pagos.

= 1.10.0 =
* Pago con QR Bre-B en Estándar, Premium y Profesional: el botón abre un formulario con el plan y su valor ya puestos. El cliente no puede cambiar el valor.
* Trae el QR oficial de Bancolombia, la llave para copiar, el valor para copiar y el comprobante (captura, foto o PDF, hasta 5 MB).
* El pago llega a AcuiSuite, en Panel > Pagos en línea, como "Por verificar". Necesita AcuiSuite 1.5.127 o más nueva; mientras no esté instalada, los botones abren el enlace de pago de siempre.
* Subir la captura desde el celular: un segundo código, aparte del de pago, abre una página sencilla en el celular y la captura aparece sola en el formulario del computador. Sirve una vez y vence a los 30 minutos.
* Sin captura o con datos faltantes el formulario no sigue y señala todo lo que falta.
* Incluye QR Code Generator for JavaScript, de Kazuhiko Arase (licencia MIT).
* Wompi sigue como otra opción dentro del formulario.
* Nueva pestaña "Pago con QR": encender o apagar, llave, imagen del QR y prueba de conexión.

= 1.9.0 =
* Título y etiqueta de cada plan: color y tamaño del título, y color del texto y del fondo de la etiqueta de arriba, plan por plan.
* Tienen prioridad sobre los colores generales de la pestaña Estilo. Si se dejan vacíos, la tabla queda igual que antes.

= 1.8.0 =
* Colores de las filas de características, en cada plan: un fondo para las filas 1, 3, 5… y otro para las filas 2, 4, 6…
* Interruptor "Escoger el color fila por fila": fondo y texto propios para cada una de las primeras 10 filas. El color del texto también cambia el icono de esa fila.
* Si no se escoge ningún color, la tabla queda igual que antes. Los planes, enlaces y ajustes se conservan.

= 1.7.4 =
* Los logos del panel llevan la versión en su dirección, así el navegador muestra siempre el logo nuevo y no una copia guardada de antes.

= 1.7.3 =
* Menú agrupado: el plugin aparece dentro del elemento «Plugins AG» de la barra lateral, junto a los demás plugins de Agroindustriales de la Guajira. «Plugins AG» muestra el globo con el total de actualizaciones y una página Inicio con todos los plugins instalados.
* Ícono de la barra lateral nuevo: el logo AG completo, en blanco y sin borde.
* La dirección del panel no cambia (admin.php?page=mp-tabla-de-precios).

= 1.7.2 =
* Ícono nuevo del plugin en la cabecera del panel y en la pantalla de actualizaciones de WordPress.

= 1.7.1 =
* "Buscar actualizaciones ahora" encuentra al instante la versión recién publicada: consulta primero la API de GitHub (antes leía una copia que GitHub guarda hasta 5 minutos).

= 1.7.0 =
* Nuevo diseño del formulario de prueba gratis: logo, insignia del plan, íconos, ondas azules y ejemplos en cada campo.
* Selector de país con bandera e indicativo; el teléfono llega con el indicativo (+57 …) y el país aparece en el correo y en el panel.
* El logo del formulario se puede cambiar en la pestaña "Prueba gratis".
* Los correos que reciben las solicitudes ahora también se pueden escribir dentro del plan, en Elementor. Si se dejan vacíos, se usan los de la pestaña "Prueba gratis".
* Botón "Guardar correos" justo debajo de los correos en la pestaña "Prueba gratis".
* Los correos, los textos y las solicitudes guardadas se conservan.

= 1.6.0 =
* Formulario emergente para solicitar el período de prueba: nombre, correo, teléfono, empresa o finca, mensaje y autorización de datos.
* El plan sin enlaces que dice "gratis" o "prueba" lo abre solo; en Elementor se puede elegir con "Al pulsar el botón".
* Nueva pestaña "Prueba gratis" en el panel: correos que reciben las solicitudes (hasta 10), textos del formulario y botón para enviar un correo de prueba.
* Cada solicitud queda guardada en el panel, aunque el correo falle.
* Los enlaces de pago por periodo no cambian.

= 1.5.0 =
* Enlace del botón distinto por periodo en cada plan (mensual, semestral y anual): sirve para pegar un link de pago de Wompi por periodo. El botón cambia con el selector.
* Los enlaces ya configurados se conservan como enlace mensual.
* Protección: si un periodo tiene otro precio y no tiene enlace propio, no se usa el link de pago mensual; el botón sale como "No disponible" y el editor de Elementor avisa.
* Nueva pestaña "Enlaces de pago" en el panel con los pasos.

= 1.4.1 =
* Logo propio del plugin en la cabecera del panel y en la pantalla de actualizaciones de WordPress.

= 1.4.0 =
* Se une a la familia de plugins de Agroindustriales de la Guajira: créditos con el logo de la familia y la versión.
* Panel propio en el menú lateral, organizado en pestañas: Inicio y Actualizaciones.
* Actualizaciones desde GitHub: se detectan solas (cada 15 minutos al abrir el escritorio, Plugins o el panel) y con el botón "Buscar actualizaciones ahora".
* Instalación dentro del panel con barra de progreso, sin salir a otras pantallas.
* Interruptor "Actualizar automáticamente".
* Globo con el número de actualizaciones en el menú lateral cuando hay una versión nueva.
* Descarga con respaldo: si una dirección falla prueba otra y, si el aviso era antiguo, baja la última versión publicada.

= 1.3.0 =
* Texto bajo el precio, características e insignia propios para semestral y anual. Vacíos usan los del mensual.
* Panel para instalar las actualizaciones desde WordPress: Plugins > Actualizar plugins MP. Guarda copia y vuelve atrás si algo falla.

== Créditos ==
© mp Tabla de Precios · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
