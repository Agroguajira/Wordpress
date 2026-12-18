<?php
/**
 * Créditos de Agroindustriales de la Guajira.
 *
 * Todos los plugins de Agroindustriales de la Guajira llevan este bloque.
 *
 * @package mp-slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MP_Slider_Credits {

	const PRODUCT   = 'mp Slider';
	const DEVELOPER = 'Agroindustriales de la Guajira';

	/**
	 * Línea principal de créditos.
	 *
	 * @return string
	 */
	public static function text() {
		return sprintf(
			/* translators: 1: nombre del plugin, 2: año, 3: desarrollador */
			__( '© %1$s %2$s · Desarrollado por %3$s · Todos los derechos reservados', 'mp-slider' ),
			self::PRODUCT,
			gmdate( 'Y' ),
			self::DEVELOPER
		);
	}

	/**
	 * Línea de versión.
	 *
	 * @return string
	 */
	public static function version_text() {
		/* translators: %s: versión */
		return sprintf( __( 'Versión %s', 'mp-slider' ), MP_SLIDER_VERSION );
	}

	/**
	 * HTML de la barra de créditos.
	 *
	 * @param string $context admin | frontend | editor.
	 * @return string
	 */
	public static function html( $context = 'admin' ) {
		// Logo de la familia de plugins de Agroindustriales de la Guajira (AG + WordPress).
		$logo = MP_SLIDER_URL . 'assets/images/logo-familia-80.png';

		return sprintf(
			'<div class="mp-credits mp-credits--%1$s"><img class="mp-credits__logo" src="%2$s" alt="%3$s" width="40" height="40" /><div class="mp-credits__text"><span class="mp-credits__line">%4$s</span><span class="mp-credits__version">%5$s</span></div></div>',
			esc_attr( $context ),
			esc_url( $logo ),
			esc_attr( self::DEVELOPER ),
			esc_html( self::text() ),
			esc_html( self::version_text() )
		);
	}
}
