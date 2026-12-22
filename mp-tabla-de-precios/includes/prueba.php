<?php
/**
 * Formulario emergente «Prueba gratis»: ajustes, recepción, correos y pestaña del panel.
 *
 * Los correos que reciben las solicitudes se guardan en la base de datos del sitio
 * (opción mptp_prueba). Nunca se escriben en el código ni se envían al navegador del visitante.
 *
 * © mp Tabla de Precios · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

final class MPTP_Prueba {

	const OPCION     = 'mptp_prueba';
	const TIPO       = 'mptp_solicitud';
	const MAX_CORREO = 10;
	const MAX_LISTA  = 50;
	const LIMITE     = 8; // Solicitudes por visitante cada 10 minutos.

	public static function iniciar() {
		add_action( 'init', [ __CLASS__, 'registrar_tipo' ] );
		add_action( 'wp_ajax_mptp_prueba', [ __CLASS__, 'recibir' ] );
		add_action( 'wp_ajax_nopriv_mptp_prueba', [ __CLASS__, 'recibir' ] );
		add_action( 'admin_post_mptp_prueba_guardar', [ __CLASS__, 'guardar' ] );
		add_action( 'admin_post_mptp_prueba_probar', [ __CLASS__, 'probar' ] );
		add_action( 'admin_post_mptp_prueba_borrar', [ __CLASS__, 'borrar' ] );
	}

	/** Solicitudes recibidas: privadas, solo se ven en la pestaña del panel. */
	public static function registrar_tipo() {
		register_post_type( self::TIPO, [
			'label'        => 'Solicitudes de prueba',
			'public'       => false,
			'show_ui'      => false,
			'show_in_rest' => false,
			'can_export'   => false,
			'rewrite'      => false,
			'query_var'    => false,
			'supports'     => [ 'title' ],
		] );
	}

	/* ------------------------------------------------------------------
	 * Ajustes
	 * ------------------------------------------------------------------ */

	public static function predeterminados() {
		return [
			'correos'  => [],
			'titulo'   => 'Solicita tu prueba gratis',
			'texto'    => 'Déjanos tus datos y te contactamos para activar tu período de prueba.',
			'boton'    => 'Enviar solicitud',
			'exito'    => '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.',
			'permiso'  => 'Autorizo el tratamiento de mis datos para gestionar esta solicitud.',
			'politica' => '',
			'logo'     => '',
		];
	}

	public static function ajustes() {
		$g = get_option( self::OPCION, [] );
		$g = is_array( $g ) ? $g : [];
		$o = self::predeterminados();
		foreach ( $o as $k => $v ) {
			if ( ! empty( $g[ $k ] ) ) {
				$o[ $k ] = $g[ $k ];
			}
		}
		if ( 'Solicitar prueba' === $o['boton'] ) {
			$o['boton'] = 'Enviar solicitud'; // Texto de fábrica de la 1.6.0.
		}
		return $o;
	}

	/** Países del selector: código => [ nombre, indicativo ]. La bandera es assets/img/paises/{código}.png. */
	public static function paises() {
		return [
			'co' => [ 'Colombia', '57' ],
			'ar' => [ 'Argentina', '54' ],
			'bo' => [ 'Bolivia', '591' ],
			'br' => [ 'Brasil', '55' ],
			'cl' => [ 'Chile', '56' ],
			'cr' => [ 'Costa Rica', '506' ],
			'cu' => [ 'Cuba', '53' ],
			'ec' => [ 'Ecuador', '593' ],
			'sv' => [ 'El Salvador', '503' ],
			'es' => [ 'España', '34' ],
			'us' => [ 'Estados Unidos', '1' ],
			'gt' => [ 'Guatemala', '502' ],
			'hn' => [ 'Honduras', '504' ],
			'mx' => [ 'México', '52' ],
			'ni' => [ 'Nicaragua', '505' ],
			'pa' => [ 'Panamá', '507' ],
			'py' => [ 'Paraguay', '595' ],
			'pe' => [ 'Perú', '51' ],
			'pr' => [ 'Puerto Rico', '1' ],
			'do' => [ 'Rep. Dominicana', '1' ],
			'uy' => [ 'Uruguay', '598' ],
			've' => [ 'Venezuela', '58' ],
			'xx' => [ 'Otro país', '' ],
		];
	}

	/** Correos escritos uno por línea o separados por comas: [ válidos, cuántos se descartan ]. */
	public static function separar_correos( $texto ) {
		$ok    = [];
		$malos = 0;
		foreach ( preg_split( '/[\s,;]+/', (string) $texto, -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
			$k = strtolower( $c );
			if ( isset( $ok[ $k ] ) ) {
				continue;
			}
			if ( is_email( $c ) && count( $ok ) < self::MAX_CORREO ) {
				$ok[ $k ] = $c;
			} else {
				$malos++;
			}
		}
		return [ array_values( $ok ), $malos ];
	}

	/** Aviso en el editor de Elementor: a qué correos llegan las solicitudes si el plan no tiene los suyos. */
	public static function aviso_editor() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return 'Si dejas los correos vacíos, se usan los que puso el administrador en mp Tabla de Precios › Prueba gratis.';
		}
		return 'Si dejas los correos vacíos, las solicitudes llegan a: <strong>' . esc_html( implode( ', ', self::destinos() ) ) . '</strong>.<br><a href="' . esc_url( admin_url( 'admin.php?page=mp-tabla-de-precios#prueba' ) ) . '" target="_blank" rel="noopener"><strong>Cambiar esos correos y los textos del formulario</strong></a>';
	}

	/** Referencia pública del plan (documento:widget:plan). No lleva los correos: el servidor los busca con ella. */
	public static function referencia( $widget, $plan ) {
		$doc = \Elementor\Plugin::$instance->documents->get_current();
		return ( $doc ? $doc->get_main_id() : get_the_ID() ) . ':' . $widget . ':' . $plan;
	}

	/** Correos escritos en el plan de Elementor al que apunta la referencia, leídos de la base de datos. */
	private static function correos_del_plan( $ref ) {
		if ( ! preg_match( '/^(\d+):([a-z0-9]+):([a-z0-9]+)$/i', $ref, $m ) ) {
			return [];
		}
		$datos = get_post_meta( (int) $m[1], '_elementor_data', true );
		$datos = is_string( $datos ) ? json_decode( $datos, true ) : $datos;
		$pila  = is_array( $datos ) ? $datos : [];
		while ( $pila ) {
			$e = array_pop( $pila );
			if ( ! is_array( $e ) ) {
				continue;
			}
			if ( isset( $e['id'], $e['widgetType'] ) && $m[2] === (string) $e['id'] && 'mp_tabla_precios' === $e['widgetType'] ) {
				foreach ( isset( $e['settings']['plans'] ) ? (array) $e['settings']['plans'] : [] as $p ) {
					if ( isset( $p['_id'] ) && $m[3] === (string) $p['_id'] && self::aplica( $p ) ) {
						return self::separar_correos( isset( $p['form_correos'] ) ? $p['form_correos'] : '' )[0];
					}
				}
				return [];
			}
			foreach ( isset( $e['elements'] ) ? (array) $e['elements'] : [] as $h ) {
				$pila[] = $h;
			}
		}
		return [];
	}

	/** Correos configurados o, si no hay ninguno, el del administrador del sitio. */
	private static function destinos() {
		$c = (array) self::ajustes()['correos'];
		return $c ? $c : array_filter( [ get_option( 'admin_email' ) ] );
	}

	/**
	 * ¿El botón de este plan abre el formulario?
	 * Automático: sí, cuando no tiene ningún enlace y el plan o el botón dicen «gratis» o «prueba».
	 */
	public static function aplica( $p ) {
		$accion = isset( $p['button_action'] ) ? $p['button_action'] : 'auto';
		if ( 'form' === $accion ) {
			return true;
		}
		if ( 'link' === $accion ) {
			return false;
		}
		foreach ( [ 'button_link', 'button_link_s', 'button_link_a' ] as $k ) {
			if ( ! empty( $p[ $k ]['url'] ) ) {
				return false;
			}
		}
		$t = ( isset( $p['plan_name'] ) ? $p['plan_name'] : '' ) . ' ' . ( isset( $p['button_text'] ) ? $p['button_text'] : '' );
		return (bool) preg_match( '/\b(gratis|prueba)\b/iu', $t );
	}

	/* ------------------------------------------------------------------
	 * Ventana emergente
	 * ------------------------------------------------------------------ */

	private static function icono( $k ) {
		$linea = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
		$i     = [
			'persona'    => [ $linea, '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>' ],
			'correo'     => [ $linea, '<path d="m22 7-9 5.7a2 2 0 0 1-2 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/>' ],
			'finca'      => [ $linea, '<path d="M2 21h20M4 21V9l3-4 5-3 5 3 3 4v12"/><path d="M8 21v-8h8v8M8 13l8 8M16 13l-8 8"/><circle cx="12" cy="8" r="1.2"/>' ],
			'mensaje'    => [ $linea, '<path d="M3 16.3a2 2 0 0 1 .1 1.2l-1.1 3.3a1 1 0 0 0 1.2 1.2l3.4-1a2 2 0 0 1 1.1.1 10 10 0 1 0-4.7-4.8"/><path d="M8 12h.01M12 12h.01M16 12h.01"/>' ],
			'calendario' => [ $linea, '<path d="M8 2v3M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01M16 17h.01"/>' ],
			'enviar'     => [ 'viewBox="0 0 24 24" fill="currentColor"', '<path d="M23 1 1 10.5l6.2 2.6zM23 1 8.6 14.2V22l3.6-5.2 5.6 3z"/>' ],
			'whatsapp'   => [ 'viewBox="0 0 24 24" fill="currentColor"', '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>' ],
		];
		return '<svg ' . $i[ $k ][0] . ' aria-hidden="true" focusable="false">' . $i[ $k ][1] . '</svg>';
	}

	/** Título con las dos últimas palabras subrayadas, como en el diseño. */
	private static function titulo_html( $t ) {
		$p = preg_split( '/\s+/', trim( $t ) );
		if ( count( $p ) < 3 ) {
			return esc_html( $t );
		}
		$fin = array_splice( $p, -2 );
		return esc_html( implode( ' ', $p ) ) . ' <span class="mpt-m-subraya">' . esc_html( implode( ' ', $fin ) ) . '</span>';
	}

	public static function ventana( $id ) {
		$a    = self::ajustes();
		$id   = 'mptp-prueba-' . sanitize_html_class( $id );
		$logo = $a['logo'] ? $a['logo'] : MPTP_URL . 'assets/img/acuisoft-fish.png';
		$req  = ' <b class="mpt-m-req" aria-hidden="true">*</b>';
		// phpcs:disable WordPress.Security.EscapeOutput -- Íconos y marcas fijas de esta clase.
		ob_start();
		?>
		<dialog class="mpt-modal" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-t">
			<button type="button" class="mpt-m-x" data-mpt-cerrar aria-label="Cerrar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5 5 19"/></svg></button>
			<div class="mpt-m-caja">
				<div class="mpt-m-marca">
					<img class="mpt-m-logo" src="<?php echo esc_url( $logo ); ?>" alt="" />
					<span class="mpt-m-insignia"><?php echo self::icono( 'calendario' ); ?><span class="mpt-m-plan"></span></span>
				</div>
				<h3 class="mpt-m-titulo" tabindex="-1" autofocus id="<?php echo esc_attr( $id ); ?>-t"><?php echo self::titulo_html( $a['titulo'] ); ?></h3>
				<form class="mpt-m-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
					<p class="mpt-m-texto"><?php echo nl2br( esc_html( $a['texto'] ) ); ?></p>
					<input type="hidden" name="action" value="mptp_prueba" />
					<input type="hidden" name="plan" value="" />
					<input type="hidden" name="ref" value="" />
					<div class="mpt-m-fila">
						<span class="mpt-m-icono"><?php echo self::icono( 'persona' ); ?></span>
						<label class="mpt-m-campo"><span>Nombre completo<?php echo $req; ?></span><input type="text" name="nombre" required maxlength="100" autocomplete="name" placeholder="Ej. Juan Pérez" /></label>
					</div>
					<div class="mpt-m-fila">
						<span class="mpt-m-icono"><?php echo self::icono( 'correo' ); ?></span>
						<label class="mpt-m-campo"><span>Correo electrónico<?php echo $req; ?></span><input type="email" name="correo" required maxlength="150" autocomplete="email" placeholder="Ej. juan@correo.com" /></label>
					</div>
					<div class="mpt-m-fila">
						<span class="mpt-m-icono mpt-m-wa"><?php echo self::icono( 'whatsapp' ); ?></span>
						<label class="mpt-m-campo mpt-m-pais"><span>País<?php echo $req; ?></span>
							<span class="mpt-m-sel">
								<img src="<?php echo esc_url( MPTP_URL . 'assets/img/paises/co.png' ); ?>" data-base="<?php echo esc_url( MPTP_URL . 'assets/img/paises/' ); ?>" alt="" width="28" height="21" />
								<select name="pais" required autocomplete="off">
									<?php foreach ( self::paises() as $k => $p ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>"<?php echo 'co' === $k ? ' selected' : ''; ?>><?php echo esc_html( $p[0] . ( $p[1] ? ' (+' . $p[1] . ')' : '' ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</span>
						</label>
						<label class="mpt-m-campo"><span>Teléfono o WhatsApp<?php echo $req; ?></span><input type="tel" name="telefono" required maxlength="30" autocomplete="tel-national" placeholder="Ej. 300 123 4567" /></label>
					</div>
					<div class="mpt-m-fila">
						<span class="mpt-m-icono"><?php echo self::icono( 'finca' ); ?></span>
						<label class="mpt-m-campo"><span>Empresa o finca</span><input type="text" name="empresa" maxlength="120" autocomplete="organization" placeholder="Ej. Finca La Esperanza" /></label>
					</div>
					<div class="mpt-m-fila">
						<span class="mpt-m-icono"><?php echo self::icono( 'mensaje' ); ?></span>
						<label class="mpt-m-campo"><span>Mensaje</span><textarea name="mensaje" rows="3" maxlength="1000" placeholder="Cuéntanos brevemente tu necesidad…"></textarea></label>
					</div>
					<label class="mpt-m-trampa" aria-hidden="true">No llenar<input type="text" name="mptp_web" tabindex="-1" autocomplete="off" /></label>
					<div class="mpt-m-permiso">
						<label><input type="checkbox" name="permiso" value="1" required /> <span><?php echo esc_html( $a['permiso'] ) . $req; ?></span></label>
						<?php if ( $a['politica'] ) : ?>
							<a href="<?php echo esc_url( $a['politica'] ); ?>" target="_blank" rel="noopener">Ver política de datos</a>
						<?php endif; ?>
					</div>
					<p class="mpt-m-error" role="alert" hidden></p>
					<button type="submit" class="mpt-m-enviar"><?php echo self::icono( 'enviar' ); ?><span><?php echo esc_html( $a['boton'] ); ?></span></button>
				</form>
				<div class="mpt-m-listo" role="status" tabindex="-1" hidden>
					<p><?php echo nl2br( esc_html( $a['exito'] ) ); ?></p>
					<button type="button" class="mpt-m-enviar" data-mpt-cerrar><span>Cerrar</span></button>
				</div>
			</div>
		</dialog>
		<?php
		// phpcs:enable
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------
	 * Recepción
	 * ------------------------------------------------------------------ */

	/*
	 * Sin nonce a propósito: la página suele estar en caché y un nonce vencido haría perder
	 * solicitudes. Es un formulario público; lo protegen el campo trampa y el límite por visitante.
	 */
	public static function recibir() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$campo = function ( $k, $max, $area = false ) {
			$v = isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$v = $area ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
			return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
		};
		if ( ! empty( $_POST['mptp_web'] ) ) {
			wp_send_json_success(); // Robot: se le responde bien y no se guarda nada.
		}
		$permiso = ! empty( $_POST['permiso'] );
		// phpcs:enable

		$d = [
			'nombre'   => $campo( 'nombre', 100 ),
			'correo'   => sanitize_email( $campo( 'correo', 150 ) ),
			'telefono' => $campo( 'telefono', 30 ),
			'empresa'  => $campo( 'empresa', 120 ),
			'mensaje'  => $campo( 'mensaje', 1000, true ),
			'plan'     => $campo( 'plan', 100 ),
			'pais'     => '',
		];
		// La página en caché de la 1.6.0 no envía el país: el teléfono se guarda como venga.
		$paises = self::paises();
		$pais   = $campo( 'pais', 2 );
		if ( isset( $paises[ $pais ] ) ) {
			$d['pais'] = $paises[ $pais ][0];
		}

		if ( '' === $d['nombre'] ) {
			wp_send_json_error( [ 'mensaje' => 'Escribe tu nombre.' ], 400 );
		}
		if ( ! is_email( $d['correo'] ) ) {
			wp_send_json_error( [ 'mensaje' => 'Revisa tu correo electrónico: no parece válido.' ], 400 );
		}
		if ( strlen( preg_replace( '/\D/', '', $d['telefono'] ) ) < 7 ) {
			wp_send_json_error( [ 'mensaje' => 'Revisa tu teléfono: debe tener al menos 7 números.' ], 400 );
		}
		if ( '' !== $d['pais'] && '' !== $paises[ $pais ][1] && 0 !== strpos( $d['telefono'], '+' ) ) {
			$d['telefono'] = '+' . $paises[ $pais ][1] . ' ' . $d['telefono'];
		}
		if ( ! $permiso ) {
			wp_send_json_error( [ 'mensaje' => 'Para continuar debes autorizar el tratamiento de tus datos.' ], 400 );
		}

		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$llave = 'mptp_lim_' . substr( wp_hash( $ip ), 0, 20 );
		$van   = (int) get_transient( $llave );
		if ( $van >= self::LIMITE ) {
			wp_send_json_error( [ 'mensaje' => 'Recibimos varias solicitudes seguidas. Espera unos minutos e inténtalo de nuevo.' ], 429 );
		}
		set_transient( $llave, $van + 1, 10 * MINUTE_IN_SECONDS );

		// Primero se guarda, para no perder la solicitud si el correo falla.
		$id = wp_insert_post( [
			'post_type'   => self::TIPO,
			'post_status' => 'private',
			'post_title'  => wp_slash( $d['nombre'] ),
		] );
		if ( $id ) {
			update_post_meta( $id, '_mptp_datos', wp_slash( $d ) );
		}

		$destinos = self::correos_del_plan( $campo( 'ref', 80 ) );
		$destinos = $destinos ? $destinos : self::destinos();
		$n        = self::enviar( $destinos, $d );
		if ( $id ) {
			update_post_meta( $id, '_mptp_envio', $n . '/' . count( $destinos ) );
		}
		if ( ! $id && ! $n ) {
			wp_send_json_error( [ 'mensaje' => 'No pudimos registrar tu solicitud. Inténtalo de nuevo en unos minutos.' ], 500 );
		}
		wp_send_json_success();
	}

	/** Un correo por destinatario: si una dirección falla, las demás lo reciben. Devuelve cuántos aceptó el servidor. */
	private static function enviar( $destinos, $d ) {
		$asunto = 'Solicitud de prueba gratis: ' . $d['nombre'];
		$lineas = [
			'Nueva solicitud de período de prueba desde ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '.',
			'',
			'Plan: ' . ( '' !== $d['plan'] ? $d['plan'] : '(sin nombre)' ),
			'Nombre: ' . $d['nombre'],
			'Correo: ' . $d['correo'],
			'País: ' . ( '' !== $d['pais'] ? $d['pais'] : '-' ),
			'Teléfono: ' . $d['telefono'],
			'Empresa o finca: ' . ( '' !== $d['empresa'] ? $d['empresa'] : '-' ),
			'Mensaje: ' . ( '' !== $d['mensaje'] ? $d['mensaje'] : '-' ),
			'',
			'Fecha: ' . wp_date( 'd/m/Y H:i' ),
			'Autorizó el tratamiento de sus datos: sí',
			'',
			'Al responder este correo le escribes directamente a la persona.',
		];
		$cab = [ 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $d['correo'] ];
		$n   = 0;
		foreach ( $destinos as $c ) {
			if ( wp_mail( $c, $asunto, implode( "\n", $lineas ), $cab ) ) {
				$n++;
			}
		}
		return $n;
	}

	/* ------------------------------------------------------------------
	 * Acciones del panel
	 * ------------------------------------------------------------------ */

	private static function permiso( $nonce ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No tienes permiso para hacer esto.', '', [ 'response' => 403 ] );
		}
		check_admin_referer( $nonce );
	}

	private static function volver( $args ) {
		wp_safe_redirect( MPTP_Familia::yo()->url_panel( 'prueba', $args ) );
		exit;
	}

	public static function guardar() {
		self::permiso( 'mptp_prueba_guardar' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
		$in      = isset( $_POST['mptp'] ) && is_array( $_POST['mptp'] ) ? wp_unslash( $_POST['mptp'] ) : [];
		// phpcs:enable
		$txt     = function ( $k ) use ( $in ) {
			return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? $in[ $k ] : '';
		};
		list( $correos, $malos ) = self::separar_correos( $txt( 'correos' ) );
		update_option( self::OPCION, [
			'correos'  => $correos,
			'titulo'   => sanitize_text_field( $txt( 'titulo' ) ),
			'texto'    => sanitize_textarea_field( $txt( 'texto' ) ),
			'boton'    => sanitize_text_field( $txt( 'boton' ) ),
			'exito'    => sanitize_textarea_field( $txt( 'exito' ) ),
			'permiso'  => sanitize_text_field( $txt( 'permiso' ) ),
			'politica' => esc_url_raw( trim( $txt( 'politica' ) ) ),
			'logo'     => esc_url_raw( trim( $txt( 'logo' ) ) ),
		], false );
		self::volver( [ 'mptp-guardado' => 1, 'mptp-malos' => $malos ] );
	}

	public static function probar() {
		self::permiso( 'mptp_prueba_probar' );
		$destinos = self::destinos();
		$n        = self::enviar( $destinos, [
			'nombre'   => 'Correo de prueba',
			'correo'   => (string) get_option( 'admin_email' ),
			'telefono' => '000 000 0000',
			'empresa'  => '',
			'mensaje'  => 'Este es un envío de prueba desde el panel de mp Tabla de Precios.',
			'plan'     => 'Prueba',
			'pais'     => '',
		] );
		self::volver( [ 'mptp-enviados' => $n, 'mptp-total' => count( $destinos ) ] );
	}

	public static function borrar() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		self::permiso( 'mptp_prueba_borrar_' . $id );
		if ( self::TIPO === get_post_type( $id ) ) {
			wp_delete_post( $id, true );
		}
		self::volver( [ 'mptp-borrada' => 1 ] );
	}

	/* ------------------------------------------------------------------
	 * Pestaña «Prueba gratis»
	 * ------------------------------------------------------------------ */

	public static function pestana() {
		$a     = self::ajustes();
		$post  = admin_url( 'admin-post.php' );
		$aviso = function ( $tipo, $t ) {
			echo '<div class="notice notice-' . esc_attr( $tipo ) . ' inline"><p>' . esc_html( $t ) . '</p></div>';
		};
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$malos = isset( $_GET['mptp-malos'] ) ? absint( $_GET['mptp-malos'] ) : 0;
		?>
		<div class="agf-tarjeta">
			<h2>Correos que reciben las solicitudes</h2>
			<?php
			if ( isset( $_GET['mptp-guardado'] ) ) {
				$aviso( 'success', 'Ajustes guardados.' );
				if ( $malos ) {
					$aviso( 'error', 'Correos no guardados: ' . $malos . '. No son válidos o pasan del máximo de ' . self::MAX_CORREO . '.' );
				}
			}
			if ( isset( $_GET['mptp-enviados'], $_GET['mptp-total'] ) ) {
				$n = absint( $_GET['mptp-enviados'] );
				$t = absint( $_GET['mptp-total'] );
				$aviso( $n === $t ? 'success' : 'error', 'El servidor aceptó ' . $n . ' de ' . $t . ' correos de prueba.' . ( $n === $t ? ' Revisa la bandeja de entrada y la carpeta de spam.' : ' Si falla con direcciones correctas, tu hosting no está enviando: configura un plugin de SMTP.' ) );
			}
			if ( ! $a['correos'] ) {
				$aviso( 'warning', 'Aún no has puesto correos. Mientras tanto, las solicitudes llegan al correo del administrador del sitio: ' . get_option( 'admin_email' ) );
			}
			// phpcs:enable
			?>
			<form method="post" action="<?php echo esc_url( $post ); ?>">
				<input type="hidden" name="action" value="mptp_prueba_guardar" />
				<?php wp_nonce_field( 'mptp_prueba_guardar' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="mptp-correos">Correos</label></th>
						<td>
							<textarea id="mptp-correos" name="mptp[correos]" rows="5" class="large-text" placeholder="ventas@tusitio.com"><?php echo esc_textarea( implode( "\n", (array) $a['correos'] ) ); ?></textarea>
							<p class="description">Uno por línea o separados por comas, hasta <?php echo (int) self::MAX_CORREO; ?>. Cada solicitud llega a todos. Los visitantes no ven estos correos. Si en Elementor escribes correos dentro del plan, se usan esos.</p>
							<p><button type="submit" class="button button-primary" id="mptp-guardar-correos">Guardar correos</button></p>
						</td>
					</tr>
					<?php
					$campos = [
						'titulo'   => [ 'Título del formulario', 'text', '' ],
						'texto'    => [ 'Texto de introducción', 'area', '' ],
						'boton'    => [ 'Texto del botón de enviar', 'text', '' ],
						'exito'    => [ 'Mensaje al terminar', 'area', '' ],
						'permiso'  => [ 'Autorización de datos', 'text', 'La persona debe marcar esta casilla para enviar.' ],
						'politica' => [ 'Enlace a la política de datos (opcional)', 'url', 'Si lo llenas, aparece «Ver política de datos» junto a la casilla.' ],
						'logo'     => [ 'Logo del formulario (opcional)', 'url', 'Pega la dirección de una imagen de Medios. Vacío: se usa el logo de AcuiSoft Fish.' ],
					];
					foreach ( $campos as $k => $c ) :
						?>
						<tr>
							<th scope="row"><label for="mptp-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $c[0] ); ?></label></th>
							<td>
								<?php if ( 'area' === $c[1] ) : ?>
									<textarea id="mptp-<?php echo esc_attr( $k ); ?>" name="mptp[<?php echo esc_attr( $k ); ?>]" rows="2" class="large-text"><?php echo esc_textarea( $a[ $k ] ); ?></textarea>
								<?php else : ?>
									<input type="<?php echo esc_attr( $c[1] ); ?>" id="mptp-<?php echo esc_attr( $k ); ?>" name="mptp[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $a[ $k ] ); ?>" class="large-text" />
								<?php endif; ?>
								<?php if ( $c[2] ) : ?><p class="description"><?php echo esc_html( $c[2] ); ?></p><?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button( 'Guardar todo' ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( $post ); ?>">
				<input type="hidden" name="action" value="mptp_prueba_probar" />
				<?php wp_nonce_field( 'mptp_prueba_probar' ); ?>
				<p><button type="submit" class="button">Enviar correo de prueba</button> <span class="description">Guarda primero: se envía a los correos guardados.</span></p>
			</form>
		</div>

		<div class="agf-tarjeta">
			<h2>Qué botón abre el formulario</h2>
			<p>El plan que no tiene ningún enlace y dice «gratis» o «prueba» en su nombre o en su botón lo abre solo. Para elegirlo tú, abre la tabla en Elementor, despliega el plan y usa <strong>Al pulsar el botón</strong>.</p>
		</div>

		<div class="agf-tarjeta">
			<?php
			$q = new WP_Query( [
				'post_type'      => self::TIPO,
				'post_status'    => 'private',
				'posts_per_page' => self::MAX_LISTA,
			] );
			?>
			<h2>Solicitudes recibidas (<?php echo (int) $q->found_posts; ?>)</h2>
			<?php
			if ( isset( $_GET['mptp-borrada'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$aviso( 'success', 'Solicitud borrada.' );
			}
			if ( ! $q->posts ) :
				?>
				<p>Todavía no hay solicitudes. Aquí queda una copia de cada una, aunque el correo falle.</p>
			<?php else : ?>
				<?php if ( $q->found_posts > self::MAX_LISTA ) : ?><p>Se muestran las <?php echo (int) self::MAX_LISTA; ?> más recientes.</p><?php endif; ?>
				<div style="overflow-x:auto">
				<table class="widefat striped">
					<thead><tr><th>Fecha</th><th>Persona</th><th>Contacto</th><th>Plan</th><th>Mensaje</th><th>Correos</th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $q->posts as $s ) :
						$d = wp_parse_args( (array) get_post_meta( $s->ID, '_mptp_datos', true ), [ 'nombre' => '', 'correo' => '', 'telefono' => '', 'empresa' => '', 'mensaje' => '', 'plan' => '', 'pais' => '' ] );
						$e = explode( '/', (string) get_post_meta( $s->ID, '_mptp_envio', true ) . '/' );
						?>
						<tr>
							<td><?php echo esc_html( get_the_date( 'd/m/Y H:i', $s ) ); ?></td>
							<td><strong><?php echo esc_html( $d['nombre'] ); ?></strong><br><?php echo esc_html( $d['empresa'] ); ?></td>
							<td><a href="<?php echo esc_url( 'mailto:' . $d['correo'] ); ?>"><?php echo esc_html( $d['correo'] ); ?></a><br><?php echo esc_html( $d['telefono'] ); ?><?php echo $d['pais'] ? '<br>' . esc_html( $d['pais'] ) : ''; ?></td>
							<td><?php echo esc_html( $d['plan'] ); ?></td>
							<td><?php echo nl2br( esc_html( $d['mensaje'] ) ); ?></td>
							<td><span class="<?php echo '' !== $e[0] && $e[0] === $e[1] ? 'agf-ok' : 'agf-no'; ?>"><?php echo esc_html( (int) $e[0] . ' de ' . (int) $e[1] ); ?></span></td>
							<td><a class="agf-no" href="<?php echo esc_url( wp_nonce_url( $post . '?action=mptp_prueba_borrar&id=' . $s->ID, 'mptp_prueba_borrar_' . $s->ID ) ); ?>" onclick="return confirm('¿Borrar esta solicitud? No se puede deshacer.');">Borrar</a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
				<p class="description">«Correos» indica cuántos aceptó el servidor de tu sitio, no si llegaron a la bandeja de entrada.</p>
			<?php endif; ?>
		</div>
		<?php
	}
}

MPTP_Prueba::iniciar();
