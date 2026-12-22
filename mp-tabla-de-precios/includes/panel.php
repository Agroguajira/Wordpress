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

/** Pestaña «Enlaces de pago»: un link de pago por plan y periodo. */
function mptp_panel_pagos() {
	?>
	<div class="agf-tarjeta">
		<h2>Cobrar con links de pago de Wompi</h2>
		<ol class="agf-pasos">
			<li>En tu panel de Wompi crea un link de pago por cada plan y periodo, con monto fijo y para varios pagos. Ejemplo: Estándar semestral, Estándar anual, Premium semestral y Premium anual.</li>
			<li>Abre la página con Elementor, haz clic en la tabla de precios y despliega cada plan en la sección <strong>Planes</strong>.</li>
			<li>Pega cada link en su campo: <strong>Enlace del botón (mensual)</strong>, <strong>(semestral)</strong> o <strong>(anual)</strong>.</li>
			<li>Revisa que <strong>Texto del botón</strong> no esté vacío y guarda la página.</li>
			<li>En la página publicada, cambia de periodo y comprueba el valor que muestra Wompi en cada botón.</li>
		</ol>
		<h3>Si dejas un periodo sin enlace</h3>
		<ul class="agf-pasos">
			<li>Si el enlace mensual es una página normal (contacto, WhatsApp…), se usa ese mismo.</li>
			<li>Si el enlace mensual es un link de pago y el periodo tiene otro precio, el botón sale como <strong>«No disponible»</strong>. Así nadie paga un valor distinto al que ve. En el editor de Elementor aparece un aviso con el periodo que falta.</li>
		</ul>
		<p>El plugin no puede leer el monto del link: el valor que se cobra es el que pusiste en Wompi.</p>
	</div>
	<?php
}
