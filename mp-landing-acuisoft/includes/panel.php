<?php
/**
 * Pestaña «Inicio» del panel de mp Landing AcuiSoft.
 *
 * © mp Landing AcuiSoft · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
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
			<li>Crea dos páginas en WordPress: una para AcuiSuite y otra para AcuiSoft Fish. Ábrelas con Elementor.</li>
			<li>En la categoría <strong>MP Widgets</strong> están <strong>«MP Landing AcuiSuite»</strong> y <strong>«MP Landing AcuiSoft Fish»</strong>. Arrastra cada uno a su página: aparece completo.</li>
			<li>Para cambiar un texto, haz clic sobre él y escribe. Imágenes, listas, botones y enlaces están en el panel izquierdo, en la pestaña <strong>Contenido</strong>.</li>
			<li>En <strong>Secciones visibles</strong> eliges qué partes se muestran, y en la pestaña <strong>Estilo</strong> ajustas colores, letra, anchos y espacios.</li>
		</ol>
	</div>
	<div class="agf-tarjeta">
		<h2>Que cada botón lleve a su página</h2>
		<ol class="agf-pasos">
			<li>Publica las dos páginas y copia sus direcciones.</li>
			<li>Abre con Elementor la página que tiene el widget <strong>MP Landing</strong>.</li>
			<li>En <strong>Contenido › Soluciones principales</strong>, abre <strong>AcuiSuite</strong> y luego <strong>AcuiSoft Fish</strong>. En <strong>Enlace del botón</strong> pega la dirección de cada página y actualiza.</li>
		</ol>
	</div>
	<div class="agf-tarjeta">
		<h2>Botones de prueba gratis y de planes</h2>
		<p>Con el enlace <code>#prueba-gratis</code>, el botón abre en la misma página el formulario de <strong>mp Tabla de Precios</strong>. Ese plugin debe estar activo, pero la tabla no tiene que estar en la página. Los textos y los correos que reciben las solicitudes se cambian en <strong>mp Tabla de Precios › Prueba gratis</strong>.</p>
		<p>En AcuiSoft Fish, los botones «Ver planes y precios» llevan a <code>/#planes</code>. Esa sección debe existir en la página de inicio, con el ID <code>planes</code>. Si tus precios están en otra parte, cambia el enlace en <strong>Portada</strong> y en <strong>Franja de demostración</strong>.</p>
	</div>
	<?php
}
