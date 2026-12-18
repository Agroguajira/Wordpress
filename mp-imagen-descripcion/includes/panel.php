<?php
/**
 * Pestaña «Inicio» del panel de mp Imagen Descripción.
 *
 * © mp Imagen Descripción · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

function mpid_panel_inicio() {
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
			<li>Busca el widget <strong>«MP imagen_descripción»</strong> en la categoría <strong>MP Widgets</strong> y arrástralo.</li>
			<li>Añade tus imágenes con su título y descripción, y elige dónde va el texto: arriba, centro, abajo, izquierda o derecha.</li>
			<li>Escoge la vista: mosaico (1 grande + 2 pequeñas), destacado, cuadrícula, masonry o carrusel.</li>
			<li>En la pestaña Estilo del widget ajustas efectos, colores, tipografías y espacios.</li>
		</ol>
	</div>
	<?php
}
