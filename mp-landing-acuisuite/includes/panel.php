<?php
/**
 * Pestaña «Inicio» del panel de mp Landing AcuiSuite.
 *
 * © mp Landing AcuiSuite · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

function mplas_panel_inicio() {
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
			<li>Abre con Elementor la página donde presentas AcuiSuite, o crea una nueva.</li>
			<li>Busca el widget <strong>«MP Landing AcuiSuite»</strong> en la categoría <strong>MP Widgets</strong> y arrástralo. La página aparece completa.</li>
			<li>Para cambiar un texto, haz clic sobre él y escribe. Imágenes, listas, botones y enlaces están en el panel izquierdo, en la pestaña <strong>Contenido</strong>.</li>
			<li>En <strong>Secciones visibles</strong> eliges qué partes se muestran, y en la pestaña <strong>Estilo</strong> ajustas colores, letra, anchos y espacios.</li>
		</ol>
	</div>
	<div class="agf-tarjeta">
		<h2>Que «Conocer AcuiSuite» lleve a esta página</h2>
		<ol class="agf-pasos">
			<li>Publica la página de AcuiSuite y copia su dirección.</li>
			<li>Abre con Elementor la página que tiene el widget <strong>MP Landing</strong>.</li>
			<li>En <strong>Contenido › Soluciones principales › AcuiSuite › Enlace del botón</strong>, pega la dirección y actualiza.</li>
		</ol>
		<p>Si pones este widget en la página a la que el botón ya lleva, no hay que cambiar nada.</p>
	</div>
	<div class="agf-tarjeta">
		<h2>Botones de prueba gratis</h2>
		<p>Con el enlace <code>#prueba-gratis</code>, el botón abre en la misma página el formulario de <strong>mp Tabla de Precios</strong>. Ese plugin debe estar activo, pero la tabla no tiene que estar en la página. Los textos y los correos que reciben las solicitudes se cambian en <strong>mp Tabla de Precios › Prueba gratis</strong>.</p>
	</div>
	<?php
}
