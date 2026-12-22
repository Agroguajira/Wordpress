<?php
/**
 * Pestaña «Inicio» del panel de mp Equipo (Plugins AG › mp Equipo).
 *
 * © mp Equipo · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mpeq_panel_inicio() {
	$cuenta = wp_count_posts( 'miembro_equipo' );
	$public = isset( $cuenta->publish ) ? (int) $cuenta->publish : 0;
	$deptos = wp_count_terms( array( 'taxonomy' => 'departamento_equipo', 'hide_empty' => false ) );
	$deptos = is_wp_error( $deptos ) ? 0 : (int) $deptos;
	?>
	<div class="agf-tarjeta">
		<h2>Tu equipo</h2>
		<p>
			<?php echo esc_html( sprintf( '%1$d miembros publicados · %2$d departamentos.', $public, $deptos ) ); ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=miembro_equipo' ) ); ?>">Añadir miembro</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=miembro_equipo' ) ); ?>">Ver todos</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=departamento_equipo&post_type=miembro_equipo' ) ); ?>">Departamentos</a>
		</p>
	</div>
	<div class="agf-tarjeta">
		<h2>Cómo mostrarlo</h2>
		<ol class="agf-pasos">
			<li><strong>Con Elementor:</strong> busca el widget <strong>«MP Equipo»</strong> y escribe los perfiles directamente en el panel de Contenido.</li>
			<li><strong>Con el shortcode:</strong> pega <code>[equipo]</code> en cualquier página. Muestra los miembros que creaste en Plugins AG › mp Equipo.</li>
		</ol>
		<h3>Opciones del shortcode</h3>
		<p><code>[equipo columnas="3" departamento="ventas" limite="-1" biografia="si" contacto="si" color="#6366f1" color2="#ec4899" tema="claro" animacion="si"]</code></p>
		<ul class="agf-pasos" style="list-style:disc">
			<li><code>columnas</code>: cuántas tarjetas por fila.</li>
			<li><code>departamento</code>: slug del departamento (varios separados por comas).</li>
			<li><code>limite</code>: cuántos miembros mostrar (-1 = todos).</li>
			<li><code>biografia</code> y <code>contacto</code>: si o no.</li>
			<li><code>color</code> y <code>color2</code>: colores del degradado.</li>
			<li><code>tema</code>: claro u oscuro. <code>animacion</code>: si o no.</li>
		</ul>
	</div>
	<?php
}
