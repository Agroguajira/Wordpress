<?php
/**
 * Configuración global de mp Slider.
 *
 * @package mp-slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MP_Slider_Settings {

	/**
	 * Efectos de transición disponibles.
	 *
	 * @return array
	 */
	public static function effects() {
		return array(
			'fade'           => __( 'Desvanecer (Fade)', 'mp-slider' ),
			'slide'          => __( 'Deslizar horizontal', 'mp-slider' ),
			'slide-vertical' => __( 'Deslizar vertical', 'mp-slider' ),
			'parallax'       => __( 'Parallax', 'mp-slider' ),
			'zoom-in'        => __( 'Zoom de entrada', 'mp-slider' ),
			'zoom-out'       => __( 'Zoom de salida', 'mp-slider' ),
			'flip'           => __( 'Voltear (Flip 3D)', 'mp-slider' ),
			'cube'           => __( 'Cubo 3D', 'mp-slider' ),
			'curtain'        => __( 'Cortina', 'mp-slider' ),
			'circle'         => __( 'Círculo revelador', 'mp-slider' ),
			'blur'           => __( 'Desenfoque', 'mp-slider' ),
			'kenburns'       => __( 'Ken Burns', 'mp-slider' ),
			'random'         => __( 'Aleatorio', 'mp-slider' ),
		);
	}

	/**
	 * Animaciones del texto de cada diapositiva.
	 *
	 * @return array
	 */
	public static function text_animations() {
		return array(
			'none'       => __( 'Ninguna', 'mp-slider' ),
			'fade-up'    => __( 'Aparecer hacia arriba', 'mp-slider' ),
			'fade-down'  => __( 'Aparecer hacia abajo', 'mp-slider' ),
			'fade-left'  => __( 'Aparecer desde la derecha', 'mp-slider' ),
			'fade-right' => __( 'Aparecer desde la izquierda', 'mp-slider' ),
			'zoom'       => __( 'Zoom', 'mp-slider' ),
		);
	}

	/**
	 * Valores por defecto.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'effect'         => 'fade',
			'text_animation' => 'fade-up',
			'speed'          => 800,
			'autoplay'       => 1,
			'delay'          => 5000,
			'pause_on_hover' => 1,
			'loop'           => 1,
			'arrows'         => 1,
			'dots'           => 1,
			'progress'       => 0,
			'keyboard'       => 1,
			'swipe'          => 1,
			'height'         => 500,
			'accent_color'   => '#e11d2e',
			'overlay'        => 1,
			'overlay_color'  => 'rgba(0,0,0,0.35)',
			'show_credits'   => 0,
		);
	}

	/**
	 * Configuración actual, combinada con los valores por defecto.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( MP_SLIDER_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Limpia los valores enviados desde el panel.
	 *
	 * @param array $input Valores sin limpiar.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$out      = array();

		$out['effect']         = isset( $input['effect'], self::effects()[ $input['effect'] ] ) ? $input['effect'] : $defaults['effect'];
		$out['text_animation'] = isset( $input['text_animation'], self::text_animations()[ $input['text_animation'] ] ) ? $input['text_animation'] : $defaults['text_animation'];

		$out['speed']  = isset( $input['speed'] ) ? min( 5000, max( 100, absint( $input['speed'] ) ) ) : $defaults['speed'];
		$out['delay']  = isset( $input['delay'] ) ? min( 60000, max( 1000, absint( $input['delay'] ) ) ) : $defaults['delay'];
		$out['height'] = isset( $input['height'] ) ? min( 2000, max( 100, absint( $input['height'] ) ) ) : $defaults['height'];

		foreach ( array( 'autoplay', 'pause_on_hover', 'loop', 'arrows', 'dots', 'progress', 'keyboard', 'swipe', 'overlay', 'show_credits' ) as $key ) {
			$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		$accent              = isset( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : '';
		$out['accent_color'] = $accent ? $accent : $defaults['accent_color'];

		$overlay              = isset( $input['overlay_color'] ) ? trim( sanitize_text_field( $input['overlay_color'] ) ) : '';
		$out['overlay_color'] = preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([\d\s.,%]+\)|transparent)$/', $overlay ) ? $overlay : $defaults['overlay_color'];

		return $out;
	}
}
