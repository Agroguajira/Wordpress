<?php
/**
 * Pestaña «Inicio» del panel de mp Landing.
 *
 * © mp Landing · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

function mpland_panel_inicio() {
	$elementor = did_action( 'elementor/loaded' );
	?>
	<div class="agf-tarjeta">
		<h2>Estado</h2>
		<p>
			<?php if ( $elementor ) : ?>
				<span class="dashicons dashicons-yes-alt agf-ok"></span> Elementor está activo<?php echo defined( 'ELEMENTOR_VERSION' ) ? esc_html( ' (versión ' . ELEMENTOR_VERSION . ')' ) : ''; ?>. El widget está listo para usarse.
			<?php else : ?>
				<span class="dashicons dashicons-warning agf-no"></span> Elementor no está activo. Instálalo y actívalo para usar el widget.
			<?php endif; ?>
		</p>
	</div>
	<div class="agf-tarjeta">
		<h2>Cómo usarlo</h2>
		<ol class="agf-pasos">
			<li>Abre una página con Elementor.</li>
			<li>Busca el widget <strong>«MP Landing»</strong> en la categoría <strong>MP Widgets</strong> y arrástralo. La página aparece completa, con los textos y las imágenes de AcuiSoft.</li>
			<li>En <strong>Secciones visibles</strong> eliges qué partes se muestran.</li>
			<li>Para cambiar un texto, haz clic sobre él en la página y escribe. También está todo en el panel izquierdo, en la pestaña <strong>Contenido</strong>: textos, imágenes, íconos, listas, botones y enlaces.</li>
			<li>La ventana de AcuiSuite del portátil se cambia en <strong>Contenido › Ventana de AcuiSuite</strong>. Si prefieres una captura, elige «Una imagen» en <strong>Soluciones principales › Pantalla del portátil</strong>.</li>
			<li>En la pestaña <strong>Estilo</strong> del widget ajustas colores, letra, anchos y espacios.</li>
		</ol>
	</div>
	<div class="agf-tarjeta">
		<h2>Espacio para el banner</h2>
		<p>Al inicio de la landing hay un espacio para tu banner. Ábrelo en <strong>Contenido › Banner</strong> y elige qué poner:</p>
		<ol class="agf-pasos">
			<li><strong>Imagen:</strong> con otra opcional para el celular y un enlace.</li>
			<li><strong>Plantilla de Elementor:</strong> para usar mp Slider. Crea una plantilla en <strong>Plantillas › Añadir nueva</strong> (tipo Contenedor o Sección), pon ahí el widget mp Slider, guárdala y elígela en la lista.</li>
			<li><strong>Shortcode:</strong> de cualquier otro plugin.</li>
		</ol>
		<p>Si está vacío, los visitantes no ven ningún hueco: el aviso solo aparece mientras editas.</p>
	</div>
	<div class="agf-tarjeta">
		<h2>Botón «Solicita una demostración»</h2>
		<p>Con el enlace <code>#prueba-gratis</code>, el botón abre en la misma página el formulario de prueba gratis de <strong>mp Tabla de Precios</strong>. Ese plugin debe estar activo, pero la tabla no tiene que estar en la página. También sirve en los demás botones de la landing.</p>
		<p>El enlace y el color del formulario se cambian en <strong>Contenido › Beneficios y demostración</strong>. Los textos y los correos que reciben las solicitudes, en <strong>mp Tabla de Precios › Prueba gratis</strong>.</p>
	</div>
	<?php
}
