<?php
/**
 * Menú común «Plugins AG» en la barra lateral de WordPress.
 *
 * Todos los plugins de la familia Agroindustriales de la Guajira se agrupan bajo
 * un solo elemento del menú, cada uno como submenú. El primer plugin que carga
 * crea el menú; los demás solo se anotan, así que funciona con cualquier
 * combinación de plugins instalados. El elemento «Plugins AG» muestra el globo
 * con el total de actualizaciones y cada submenú el suyo.
 *
 * Uso en un plugin:
 *   add_submenu_page( AGROGUAJIRA_MENU, … );          (en admin_menu, prioridad 10)
 *   agroguajira_menu_anotar( array( 'id' => …, 'nombre' => …, 'version' => …,
 *       'url' => …, 'logo' => …, 'descripcion' => …, 'nueva' => bool ) );
 *
 * Plantilla: herramientas/familia/familia-menu.php (se copia a cada plugin con
 * herramientas/familia/aplicar.py). Mantén estas funciones compatibles: en un sitio
 * puede cargar la copia de cualquier plugin de la familia.
 *
 * © Agroindustriales de la Guajira · Todos los derechos reservados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'AGROGUAJIRA_MENU' ) ) :

define( 'AGROGUAJIRA_MENU', 'agroguajira' );

/**
 * Anota un plugin en la página «Inicio» del menú y en el total del globo.
 *
 * @param array $p id, nombre, version, url, logo, descripcion, nueva.
 */
function agroguajira_menu_anotar( array $p ) {
	if ( empty( $p['id'] ) ) {
		return;
	}
	$GLOBALS['agroguajira_menu_plugins'][ $p['id'] ] = wp_parse_args(
		$p,
		array( 'nombre' => $p['id'], 'version' => '', 'url' => '', 'logo' => '', 'descripcion' => '', 'nueva' => false )
	);
}

/** Ruta de un archivo de marca que el plugin lleva consigo (assets/familia/ o assets/images/). */
function agroguajira_menu_archivo( $nombre ) {
	foreach ( array( '/../assets/familia/', '/../assets/images/' ) as $rel ) {
		if ( is_readable( __DIR__ . $rel . $nombre ) ) {
			return __DIR__ . $rel . $nombre;
		}
	}
	return '';
}

/** Crea el elemento «Plugins AG» antes de que los plugins añadan sus submenús. */
function agroguajira_menu_crear() {
	global $admin_page_hooks;
	if ( ! empty( $admin_page_hooks[ AGROGUAJIRA_MENU ] ) ) {
		return;
	}
	$svg   = agroguajira_menu_archivo( 'ag-menu.svg' );
	$icono = $svg ? 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( $svg ) ) : 'dashicons-admin-plugins'; // phpcs:ignore
	add_menu_page( 'Plugins AG', 'Plugins AG', 'edit_posts', AGROGUAJIRA_MENU, 'agroguajira_menu_pagina', $icono, 58 );
	add_submenu_page( AGROGUAJIRA_MENU, 'Plugins AG', 'Inicio', 'edit_posts', AGROGUAJIRA_MENU, 'agroguajira_menu_pagina' );
}
add_action( 'admin_menu', 'agroguajira_menu_crear', 5 );

/** Ordena los submenús (Inicio primero) y pone el globo con el total. */
function agroguajira_menu_ordenar() {
	global $menu, $submenu;
	if ( ! empty( $submenu[ AGROGUAJIRA_MENU ] ) ) {
		$items = $submenu[ AGROGUAJIRA_MENU ];
		$primero = array();
		foreach ( $items as $k => $it ) {
			if ( isset( $it[2] ) && AGROGUAJIRA_MENU === $it[2] ) {
				$primero[] = $it;
				unset( $items[ $k ] );
			}
		}
		usort(
			$items,
			function ( $a, $b ) {
				return strcasecmp( wp_strip_all_tags( $a[0] ), wp_strip_all_tags( $b[0] ) );
			}
		);
		$submenu[ AGROGUAJIRA_MENU ] = array_merge( $primero, $items ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	}

	$total = 0;
	if ( current_user_can( 'update_plugins' ) ) {
		foreach ( (array) ( isset( $GLOBALS['agroguajira_menu_plugins'] ) ? $GLOBALS['agroguajira_menu_plugins'] : array() ) as $p ) {
			$total += empty( $p['nueva'] ) ? 0 : 1;
		}
	}
	if ( $total ) {
		foreach ( (array) $menu as $i => $it ) {
			if ( isset( $it[2] ) && AGROGUAJIRA_MENU === $it[2] && false === strpos( $it[0], 'update-plugins' ) ) {
				$menu[ $i ][0] .= sprintf( ' <span class="update-plugins count-%1$d"><span class="plugin-count">%1$d</span></span>', $total ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}
}
add_action( 'admin_menu', 'agroguajira_menu_ordenar', 1001 );

/** Página «Inicio»: los plugins de la familia instalados en este sitio. */
function agroguajira_menu_pagina() {
	$lista = isset( $GLOBALS['agroguajira_menu_plugins'] ) ? $GLOBALS['agroguajira_menu_plugins'] : array();
	uasort(
		$lista,
		function ( $a, $b ) {
			return strcasecmp( $a['nombre'], $b['nombre'] );
		}
	);
	$puede = current_user_can( 'update_plugins' );
	?>
	<?php
	$logo = agroguajira_menu_archivo( 'plugins-ag-wordpress-256.png' );
	$logo = $logo ? add_query_arg( 'v', filemtime( $logo ), plugins_url( basename( $logo ), $logo ) ) : '';
	?>
	<div class="wrap agm">
		<hr class="wp-header-end">
		<header class="agm-cab">
			<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="Plugins para WordPress" width="96" height="96" /><?php endif; ?>
			<div>
				<h1>Plugins AG</h1>
				<p>Los plugins de la familia Agroindustriales de la Guajira instalados en este sitio. Cada uno tiene su panel en este menú.</p>
			</div>
		</header>
		<div class="agm-lista">
			<?php foreach ( $lista as $p ) : ?>
				<div class="agm-c">
					<?php if ( $p['logo'] ) : ?><img src="<?php echo esc_url( $p['logo'] ); ?>" alt="" width="72" height="72" /><?php endif; ?>
					<div class="agm-t">
						<h2><?php echo esc_html( $p['nombre'] ); ?> <span>v<?php echo esc_html( $p['version'] ); ?></span></h2>
						<?php if ( $p['descripcion'] ) : ?><p><?php echo esc_html( $p['descripcion'] ); ?></p><?php endif; ?>
						<p>
							<a class="button button-primary" href="<?php echo esc_url( $p['url'] ); ?>">Abrir</a>
							<?php if ( $puede && ! empty( $p['nueva'] ) ) : ?>
								<a class="button agm-nueva" href="<?php echo esc_url( $p['url'] . '#actualizaciones' ); ?>">Hay una versión nueva <span class="agm-globo">1</span></a>
							<?php endif; ?>
						</p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="agm-pie">© <?php echo esc_html( gmdate( 'Y' ) ); ?> · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados</p>
	</div>
	<style>
	.agm .wp-header-end{visibility:hidden;margin:-2px 0 0;border:0}
	.agm-cab{display:flex;align-items:center;gap:18px;margin:16px 0 8px;padding:16px 22px;border-radius:12px;background:linear-gradient(120deg,#0f2133,#12406b);color:#e2e8f0}
	.agm-cab img{width:96px;height:96px;object-fit:contain}.agm-cab h1{margin:0 0 4px;padding:0;color:#fff;font-size:24px}.agm-cab p{margin:0;color:#cbd5e1;font-size:14px}
	.agm-lista{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:16px;margin-top:16px}
	.agm-c{display:flex;gap:14px;align-items:flex-start;padding:16px 18px;border:1px solid #dcdcde;border-radius:12px;background:#fff}
	.agm-c img{flex:0 0 72px;width:72px;height:72px;object-fit:contain}
	.agm-t h2{margin:2px 0 6px;font-size:16px}.agm-t h2 span{color:#646970;font-weight:400;font-size:13px}
	.agm-t p{margin:0 0 8px;color:#3c434a}
	.agm-nueva{border-color:#d63638!important;color:#d63638!important}
	.agm-globo{display:inline-block;min-width:18px;height:18px;margin-left:4px;padding:0 5px;border-radius:9px;background:#d63638;color:#fff;font-size:11px;line-height:18px;text-align:center;box-sizing:border-box}
	.agm-pie{margin-top:24px;color:#646970}
	</style>
	<?php
}

endif;
