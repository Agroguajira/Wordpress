<?php
/**
 * Pestaña «Inicio» del panel de mp Tabla de Precios.
 *
 * © mp Tabla de Precios · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

function mptp_panel_inicio() {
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
			<li>Busca el widget <strong>«MP tabla de precios»</strong> en la categoría <strong>MP Widgets</strong> y arrástralo.</li>
			<li>Añade los planes que quieras. En cada uno escribe el precio mensual y, si los activas, el semestral y el anual.</li>
			<li>Características: una por línea. Empieza la línea con «-» para mostrarla como no incluida.</li>
			<li>En la pestaña Estilo del widget eliges colores por plan, bordes, rellenos, insignias, plan destacado y efectos.</li>
		</ol>
		<h3>Instalar una versión a mano</h3>
		<p>Además de la pestaña <a href="#actualizaciones">Actualizaciones</a>, puedes subir el .zip de una versión en <a href="<?php echo esc_url( admin_url( 'plugins.php?page=mp-actualizar#mp-tabla-de-precios' ) ); ?>">Plugins › Actualizar plugins MP</a>. Guarda copia y vuelve atrás si algo falla.</p>
	</div>
	<?php
}
