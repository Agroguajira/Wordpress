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
			'titulo'   => 'Demo de AcuiSuite, 7 días gratis',
			'texto'    => 'Acceso completo, con una granja de demostración lista para usar: 6 estanques, 4 especies y alertas reales.',
			'boton'    => 'Enviar solicitud',
			'exito'    => 'Al activar tu cuenta te enviamos por correo la dirección, el usuario y la contraseña.',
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
		// Textos de fábrica de versiones anteriores que quedaron guardados: se cambian por los de ahora.
		$viejos = [
			'boton'  => [ 'Solicitar prueba' ],
			'titulo' => [ 'Solicita tu prueba gratis', 'Prueba gratis de 7 días' ],
			'texto'  => [ 'Déjanos tus datos y te contactamos para activar tu período de prueba.', 'Acceso completo y hasta 6 estanques. Los 7 días empiezan cuando activemos tu cuenta.' ],
			'exito'  => [ '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.', 'Te avisaremos por correo cuando tu cuenta esté activa.' ],
		];
		foreach ( $viejos as $k => $v ) {
			if ( in_array( $o[ $k ], $v, true ) ) {
				$o[ $k ] = self::predeterminados()[ $k ];
			}
		}
		return $o;
	}

	/** Países del selector: código => [ nombre, indicativo ]. */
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
	 * Automático: sí, cuando el plan o el botón dicen «gratis», «prueba» o «demo». Si es un plan de pago
	 * (Estándar, Premium o Profesional) que ya tiene enlace, no: su botón es para pagar.
	 */
	public static function aplica( $p ) {
		$accion = isset( $p['button_action'] ) ? $p['button_action'] : 'auto';
		if ( 'form' === $accion ) {
			return true;
		}
		if ( 'link' === $accion ) {
			return false;
		}
		$nombre = isset( $p['plan_name'] ) ? (string) $p['plan_name'] : '';
		if ( ! empty( $p['button_link']['url'] ) && false !== strpos( $p['button_link']['url'], '/pago/prueba.html' ) ) {
			return true; // La página de la prueba en AcuiSuite: aquí se abre como ventana.
		}
		if ( MPTP_QR::de_pago( $nombre ) ) {
			foreach ( [ 'button_link', 'button_link_s', 'button_link_a' ] as $k ) {
				if ( ! empty( $p[ $k ]['url'] ) ) {
					return false;
				}
			}
		}
		return (bool) preg_match( '/\b(gratis|prueba|demo)\b/iu', $nombre . ' ' . ( isset( $p['button_text'] ) ? $p['button_text'] : '' ) );
	}

	/* ------------------------------------------------------------------
	 * Ventana emergente
	 * ------------------------------------------------------------------ */

	/** Va con el mismo diseño del pago con QR. La abre y la envía assets/js/mp-pago-qr.js. */
	public static function ventana( $id ) {
		$a    = self::ajustes();
		$id   = 'mptp-prueba-' . sanitize_html_class( $id );
		$logo = $a['logo'] ? $a['logo'] : MPTP_URL . 'assets/img/acuisuite.png';
		// phpcs:disable WordPress.Security.EscapeOutput -- Íconos y marcas fijas; los datos ya van escapados.
		ob_start();
		?>
		<dialog class="mpq mpq-demo" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-t" data-suite="<?php echo esc_url( MPTP_QR::ajustes()['suite'] ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<div class="mpq-cab"><h3 id="<?php echo esc_attr( $id ); ?>-t" tabindex="-1" autofocus><?php echo esc_html( $a['titulo'] ); ?></h3><button type="button" class="mpq-x" data-mpq-cerrar aria-label="Cerrar"><?php echo MPTP_QR::icono( 'cerrar' ); ?></button></div>
			<form class="mpq-form" novalidate>
				<div class="mpq-plan"><img src="<?php echo esc_url( $logo ); ?>" alt="" /><p><?php echo nl2br( esc_html( $a['texto'] ) ); ?></p></div>
				<div class="mpq-caja">
					<?php echo MPTP_QR::datos(); ?>
					<div class="mpq-resto"><?php echo MPTP_QR::permiso( $a ); ?></div>
				</div>
				<div class="mpq-fin">
					<p class="mpq-error" role="alert" hidden></p>
					<button type="submit" class="mpq-btn mpq-az mpq-enviar"><span><?php echo esc_html( $a['boton'] ); ?></span></button>
				</div>
			</form>
			<div class="mpq-listo" role="status" tabindex="-1" hidden>
				<?php echo MPTP_QR::icono( 'bien' ); ?>
				<h4>Recibimos tu solicitud</h4>
				<p><?php echo nl2br( esc_html( $a['exito'] ) ); ?></p>
				<p><b data-mpq-correo></b></p>
				<button type="button" class="mpq-btn mpq-az" data-mpq-cerrar>Cerrar</button>
			</div>
			<div class="mpq-cred">Desarrollado por <b>Agroindustriales de la Guajira</b><span class="mpq-pc"> · Todos los derechos reservados</span></div>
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
			'panel'    => $campo( 'panel', 2 ), // «si»: ya está en el Panel de AcuiSuite. «no»: AcuiSuite no respondió.
			'mensaje'  => $campo( 'mensaje', 1000, true ),
			'plan'     => $campo( 'plan', 100 ),
			'pais'     => '',
		];
		// El formulario ya manda el teléfono con su indicativo; una página en caché lo manda aparte, con el país.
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
		$asunto = 'Solicitud de la demo de AcuiSuite: ' . $d['nombre'];
		$lineas = [
			'Nueva solicitud de la demo de 7 días desde ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '.',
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
		];
		$panel = isset( $d['panel'] ) ? $d['panel'] : '';
		if ( 'si' === $panel ) {
			array_push( $lineas, 'Actívala en AcuiSuite: Panel › Pagos en línea.', '' );
		} elseif ( 'no' === $panel ) {
			array_push( $lineas, 'OJO: AcuiSuite no respondió, así que esta solicitud NO está en el Panel. Solo quedó en este correo y en WordPress › mp Tabla de Precios › Prueba gratis.', '' );
		}
		$lineas = array_merge( $lineas, [
			'Al responder este correo le escribes directamente a la persona.',
		] );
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
			<p>Cada solicitud llega a AcuiSuite, en <strong>Panel › Pagos en línea</strong>, como <strong>Por activar</strong>. A estos correos les llega además una copia.</p>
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
						'texto'    => [ 'Texto de arriba', 'area', '' ],
						'boton'    => [ 'Texto del botón de enviar', 'text', '' ],
						'exito'    => [ 'Mensaje al terminar', 'area', '' ],
						'permiso'  => [ 'Autorización de datos', 'text', 'La persona debe marcar esta casilla para enviar.' ],
						'politica' => [ 'Enlace a la política de datos (opcional)', 'url', 'Si lo llenas, aparece «Ver política de datos» junto a la casilla.' ],
						'logo'     => [ 'Logo del formulario (opcional)', 'url', 'Pega la dirección de una imagen de Medios. Vacío: se usa el logo de AcuiSuite.' ],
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
			<p>El plan que dice «gratis», «prueba» o «demo» en su nombre o en su botón lo abre solo, aunque tenga un enlace. Para elegirlo tú, abre la tabla en Elementor, despliega el plan y usa <strong>Al pulsar el botón</strong>.</p>
			<p>¿Otro botón de la misma página? Ponle el enlace <code>#prueba-gratis</code> y abre este formulario.</p>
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
					<thead><tr><th>Fecha</th><th>Persona</th><th>Contacto</th><th>Plan</th><th>En el Panel de AcuiSuite</th><th>Correos</th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $q->posts as $s ) :
						$d = wp_parse_args( (array) get_post_meta( $s->ID, '_mptp_datos', true ), [ 'nombre' => '', 'correo' => '', 'telefono' => '', 'empresa' => '', 'mensaje' => '', 'plan' => '', 'pais' => '', 'panel' => '' ] );
						$e = explode( '/', (string) get_post_meta( $s->ID, '_mptp_envio', true ) . '/' );
						?>
						<tr>
							<td><?php echo esc_html( get_the_date( 'd/m/Y H:i', $s ) ); ?></td>
							<td><strong><?php echo esc_html( $d['nombre'] ); ?></strong><br><?php echo esc_html( $d['empresa'] ); ?></td>
							<td><a href="<?php echo esc_url( 'mailto:' . $d['correo'] ); ?>"><?php echo esc_html( $d['correo'] ); ?></a><br><?php echo esc_html( $d['telefono'] ); ?><?php echo $d['pais'] ? '<br>' . esc_html( $d['pais'] ) : ''; ?></td>
							<td><?php echo esc_html( $d['plan'] ); ?></td>
							<td><?php echo 'si' === $d['panel'] ? '<span class="agf-ok">Sí</span>' : ( 'no' === $d['panel'] ? '<span class="agf-no">No llegó: créala a mano</span>' : '-' ); ?><?php echo $d['mensaje'] ? '<br>' . nl2br( esc_html( $d['mensaje'] ) ) : ''; ?></td>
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
