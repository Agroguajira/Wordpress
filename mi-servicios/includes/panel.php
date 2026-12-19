<?php
/**
 * Pestaña «Inicio» del panel de mp Categorías.
 *
 * © mp Categorías · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mpcat_panel_inicio() {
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
			<li>Busca el widget <strong>«MP Categorías»</strong> (categoría General) y arrástralo.</li>
			<li>Añade cada categoría con su imagen, la imagen que aparece al pasar el cursor, el título y la página o entrada a la que lleva «Ver más».</li>
			<li>En la pestaña Estilo del widget ajustas bordes, sombras, tipografías y colores.</li>
		</ol>
	</div>
	<?php
}
