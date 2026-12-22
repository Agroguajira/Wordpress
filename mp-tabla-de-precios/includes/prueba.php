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
			'boton'    => 'Solicitar prueba',
			'exito'    => '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.',
			'permiso'  => 'Autorizo el tratamiento de mis datos para gestionar esta solicitud.',
			'politica' => '',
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
		return $o;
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

	public static function ventana( $id ) {
		$a  = self::ajustes();
		$id = 'mptp-prueba-' . sanitize_html_class( $id );
		ob_start();
		?>
		<dialog class="mpt-modal" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-t">
			<div class="mpt-m-caja">
				<button type="button" class="mpt-m-x" data-mpt-cerrar aria-label="Cerrar">&times;</button>
				<p class="mpt-m-plan"></p>
				<h3 class="mpt-m-titulo" tabindex="-1" autofocus id="<?php echo esc_attr( $id ); ?>-t"><?php echo esc_html( $a['titulo'] ); ?></h3>
				<form class="mpt-m-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
					<p class="mpt-m-texto"><?php echo nl2br( esc_html( $a['texto'] ) ); ?></p>
					<input type="hidden" name="action" value="mptp_prueba" />
					<input type="hidden" name="plan" value="" />
					<label class="mpt-m-campo"><span>Nombre completo *</span><input type="text" name="nombre" required maxlength="100" autocomplete="name" /></label>
					<label class="mpt-m-campo"><span>Correo electrónico *</span><input type="email" name="correo" required maxlength="150" autocomplete="email" /></label>
					<label class="mpt-m-campo"><span>Teléfono o WhatsApp *</span><input type="tel" name="telefono" required maxlength="30" autocomplete="tel" /></label>
					<label class="mpt-m-campo"><span>Empresa o finca</span><input type="text" name="empresa" maxlength="120" autocomplete="organization" /></label>
					<label class="mpt-m-campo"><span>Mensaje</span><textarea name="mensaje" rows="3" maxlength="1000"></textarea></label>
					<label class="mpt-m-trampa" aria-hidden="true">No llenar<input type="text" name="mptp_web" tabindex="-1" autocomplete="off" /></label>
					<div class="mpt-m-permiso">
						<label><input type="checkbox" name="permiso" value="1" required /> <span><?php echo esc_html( $a['permiso'] ); ?> *</span></label>
						<?php if ( $a['politica'] ) : ?>
							<a href="<?php echo esc_url( $a['politica'] ); ?>" target="_blank" rel="noopener">Ver política de datos</a>
						<?php endif; ?>
					</div>
					<p class="mpt-m-error" role="alert" hidden></p>
					<button type="submit" class="mpt-m-enviar"><?php echo esc_html( $a['boton'] ); ?></button>
				</form>
				<div class="mpt-m-listo" role="status" tabindex="-1" hidden>
					<p><?php echo nl2br( esc_html( $a['exito'] ) ); ?></p>
					<button type="button" class="mpt-m-enviar" data-mpt-cerrar>Cerrar</button>
				</div>
			</div>
		</dialog>
		<?php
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
		];

		if ( '' === $d['nombre'] ) {
			wp_send_json_error( [ 'mensaje' => 'Escribe tu nombre.' ], 400 );
		}
		if ( ! is_email( $d['correo'] ) ) {
			wp_send_json_error( [ 'mensaje' => 'Revisa tu correo electrónico: no parece válido.' ], 400 );
		}
		if ( strlen( preg_replace( '/\D/', '', $d['telefono'] ) ) < 7 ) {
			wp_send_json_error( [ 'mensaje' => 'Revisa tu teléfono: debe tener al menos 7 números.' ], 400 );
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

		$destinos = self::destinos();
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
		$correos = [];
		$malos   = 0;
		foreach ( preg_split( '/[\s,;]+/', $txt( 'correos' ), -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
			if ( is_email( $c ) && count( $correos ) < self::MAX_CORREO ) {
				$correos[ strtolower( $c ) ] = $c;
			} elseif ( ! isset( $correos[ strtolower( $c ) ] ) ) {
				$malos++;
			}
		}
		update_option( self::OPCION, [
			'correos'  => array_values( $correos ),
			'titulo'   => sanitize_text_field( $txt( 'titulo' ) ),
			'texto'    => sanitize_textarea_field( $txt( 'texto' ) ),
			'boton'    => sanitize_text_field( $txt( 'boton' ) ),
			'exito'    => sanitize_textarea_field( $txt( 'exito' ) ),
			'permiso'  => sanitize_text_field( $txt( 'permiso' ) ),
			'politica' => esc_url_raw( trim( $txt( 'politica' ) ) ),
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
							<p class="description">Uno por línea o separados por comas, hasta <?php echo (int) self::MAX_CORREO; ?>. Cada solicitud llega a todos. Los visitantes no ven estos correos.</p>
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
				<?php submit_button( 'Guardar' ); ?>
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
						$d = wp_parse_args( (array) get_post_meta( $s->ID, '_mptp_datos', true ), [ 'nombre' => '', 'correo' => '', 'telefono' => '', 'empresa' => '', 'mensaje' => '', 'plan' => '' ] );
						$e = explode( '/', (string) get_post_meta( $s->ID, '_mptp_envio', true ) . '/' );
						?>
						<tr>
							<td><?php echo esc_html( get_the_date( 'd/m/Y H:i', $s ) ); ?></td>
							<td><strong><?php echo esc_html( $d['nombre'] ); ?></strong><br><?php echo esc_html( $d['empresa'] ); ?></td>
							<td><a href="<?php echo esc_url( 'mailto:' . $d['correo'] ); ?>"><?php echo esc_html( $d['correo'] ); ?></a><br><?php echo esc_html( $d['telefono'] ); ?></td>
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
