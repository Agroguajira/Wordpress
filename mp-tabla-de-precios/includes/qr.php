<?php
/**
 * Pago con QR Bre-B: el botón de cada plan abre un formulario con el plan y su valor ya puestos.
 *
 * Los precios los da AcuiSuite (Panel › Pagos en línea › Precios de planes) y el servidor los vuelve a revisar al recibir.
 * El formulario se envía directo a AcuiSuite: este sitio no guarda los datos ni el comprobante.
 * El plan sale del botón que se tocó y aquí no se puede cambiar. Wompi solo se ofrece si AcuiSuite lo muestra.
 * Si AcuiSuite no responde, el botón abre el enlace de pago que ya tenía el plan.
 *
 * © mp Tabla de Precios · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

final class MPTP_QR {

	const OPCION = 'mptp_qr';
	const PLANES = [ 'estandar' => 'Estándar', 'premium' => 'Premium', 'profesional' => 'Profesional' ];

	public static function iniciar() {
		add_action( 'admin_post_mptp_qr_guardar', [ __CLASS__, 'guardar' ] );
	}

	public static function ajustes() {
		$g = get_option( self::OPCION, [] );
		$g = is_array( $g ) ? $g : [];
		$o = [
			'activo' => ! isset( $g['activo'] ) || $g['activo'],
			'suite'  => 'https://acuisuite.agroguajira.com/',
			'llave'  => '@agroguajira',
			'imagen' => '',
		];
		foreach ( [ 'suite', 'llave', 'imagen' ] as $k ) {
			if ( ! empty( $g[ $k ] ) ) {
				$o[ $k ] = $g[ $k ];
			}
		}
		$o['suite'] = trailingslashit( $o['suite'] );
		return $o;
	}

	/** Qué plan de AcuiSuite es esta columna ('' = su botón no abre el pago con QR). */
	public static function plan( $p ) {
		$e = isset( $p['qr_plan'] ) ? $p['qr_plan'] : 'auto';
		if ( 'no' === $e || ! self::ajustes()['activo'] ) {
			return '';
		}
		if ( isset( self::PLANES[ $e ] ) ) {
			return $e;
		}
		return self::de_pago( isset( $p['plan_name'] ) ? $p['plan_name'] : '' );
	}

	/** El plan de pago que dice ese nombre, o ''. */
	public static function de_pago( $nombre ) {
		$n = strtolower( remove_accents( (string) $nombre ) );
		foreach ( self::PLANES as $k => $v ) {
			if ( preg_match( '/\b' . $k . '\b/', $n ) ) {
				return $k;
			}
		}
		return '';
	}

	/** Duración en meses: la que dicen el texto del periodo o el nombre del plan y, si no dicen nada, la del selector. */
	public static function meses( $k, $periodo, $nombre ) {
		foreach ( [ $periodo, $nombre ] as $t ) {
			$t = strtolower( remove_accents( (string) $t ) );
			if ( preg_match( '/\b(anual|ano|12 meses)\b/', $t ) ) {
				return 12;
			}
			if ( preg_match( '/\b(semestral|semestre|6 meses|seis meses)\b/', $t ) ) {
				return 6;
			}
			if ( preg_match( '/\b(mensual|mes|1 mes)\b/', $t ) ) {
				return 1;
			}
		}
		$m = [ 'm' => 1, 's' => 6, 'a' => 12 ];
		return $m[ $k ];
	}

	/* ------------------------------------------------------------------
	 * Ventana
	 * ------------------------------------------------------------------ */

	public static function icono( $k ) {
		$i = [
			'celular'   => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18.500h2"/>',
			'subir'     => '<path d="M12 16V4M7 8.5 12 4l5 4.500M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>',
			'copiar'    => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
			'bien'      => '<circle cx="12" cy="12" r="9.5"/><path d="m7.5 12.5 3 3 6-7"/>',
			'baja'      => '<path d="m6 9 6 6 6-6"/>',
			'cerrar'    => '<path d="M5 5l14 14M19 5 5 19"/>',
		];
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $i[ $k ] . '</svg>';
	}

	private static function rotulo( $t ) {
		return '<span class="mpq-rot">' . esc_html( $t ) . '</span>';
	}

	/** Los datos del cliente: los mismos en el pago y en la prueba gratis. */
	public static function datos() {
		ob_start();
		?>
		<div class="mpq-datos">
			<label class="mpq-campo"><?php echo self::rotulo( 'Nombres' ); ?><input type="text" name="nombre" required maxlength="80" autocomplete="name" placeholder="Nombre y apellido" /></label>
			<label class="mpq-campo"><?php echo self::rotulo( 'Correo electrónico' ); ?><input type="email" name="correo" required maxlength="150" autocomplete="email" placeholder="tu@correo.com" /></label>
			<div class="mpq-campo"><?php echo self::rotulo( 'Celular' ); ?>
				<div class="mpq-tel"><span class="mpq-pais"><i aria-hidden="true">+57</i><?php echo self::icono( 'baja' ); ?><select name="pais" aria-label="País"><?php foreach ( MPTP_Prueba::paises() as $p ) : ?><option value="<?php echo esc_attr( $p[1] ); ?>"><?php echo esc_html( ( $p[1] ? '+' . $p[1] . ' ' : '' ) . $p[0] ); ?></option><?php endforeach; ?></select></span><input type="tel" name="tel" required maxlength="20" autocomplete="tel-national" placeholder="300 123 4567" aria-label="Número de celular" /></div>
			</div>
			<label class="mpq-campo"><?php echo self::rotulo( 'Granja o empresa' ); ?><input type="text" name="granja" required maxlength="100" autocomplete="organization" placeholder="Nombre" /></label>
			<label class="mpq-trampa" aria-hidden="true">No llenar<input type="text" name="sitio" tabindex="-1" autocomplete="off" /></label>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function permiso( $a ) {
		ob_start();
		?>
		<label class="mpq-permiso"><input type="checkbox" name="permiso" value="1" /> <span><?php echo esc_html( $a['permiso'] ); ?><?php if ( $a['politica'] ) : ?> <a href="<?php echo esc_url( $a['politica'] ); ?>" target="_blank" rel="noopener">Ver política de datos</a><?php endif; ?></span></label>
		<?php
		return ob_get_clean();
	}

	public static function ventana( $id ) {
		$a   = self::ajustes();
		$b   = MPTP_Prueba::ajustes();
		$id  = 'mptp-qr-' . sanitize_html_class( $id );
		$copia = function ( $t, $v, $extra ) {
			return '<div><span>' . esc_html( $t ) . '<strong' . $extra . '>' . esc_html( $v ) . '</strong></span><button type="button" class="mpq-btn" data-mpq-copiar="' . esc_attr( $v ) . '" aria-label="' . esc_attr( 'Copiar ' . strtolower( $t ) ) . '">' . self::icono( 'copiar' ) . '<span>Copiar</span></button></div>';
		};
		$alt = 'Código QR Bre-B de Bancolombia. Llave: ' . $a['llave'];
		// phpcs:disable WordPress.Security.EscapeOutput -- Íconos y marcas fijas de esta clase; los datos ya van escapados.
		ob_start();
		?>
		<dialog class="mpq" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-t" data-suite="<?php echo esc_url( $a['suite'] ); ?>" data-qr="<?php echo esc_url( MPTP_URL . 'assets/js/qrcode.js?v=' . MPTP_VERSION ); ?>">
			<div class="mpq-cab"><h3 id="<?php echo esc_attr( $id ); ?>-t" tabindex="-1" autofocus>Pagar mi plan</h3><button type="button" class="mpq-x" data-mpq-cerrar aria-label="Cerrar"><?php echo self::icono( 'cerrar' ); ?></button></div>
			<form class="mpq-form" novalidate>
				<div class="mpq-plan"><b data-mpq-plan></b><span><i data-mpq-est></i><em data-mpq-regalo></em></span><output data-mpq-valor></output></div>
				<div class="mpq-caja">
					<?php echo self::datos(); ?>
					<div class="mpq-pago">
						<p class="mpq-pc">Escanea el código y escribe el valor.</p><p class="mpq-mo">Paga con esta llave en la app de tu banco:</p>
						<?php if ( $a['imagen'] ) : ?>
							<img class="mpq-qr" src="<?php echo esc_url( $a['imagen'] ); ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr( $alt ); ?>" />
						<?php else : ?>
							<div class="mpq-qr mpq-of" role="img" aria-label="<?php echo esc_attr( $alt ); ?>"></div>
						<?php endif; ?>
						<div class="mpq-dato"><?php echo $copia( 'Llave', $a['llave'], '' ) . $copia( 'Valor', '', ' data-mpq-num' ); ?></div>
					</div>
					<div class="mpq-resto">
						<div class="mpq-comp">
							<span class="mpq-rot mpq-pc">Captura del pago</span>
							<div class="mpq-suelta" data-mpq-suelta>
								<button type="button" class="mpq-vacio" data-mpq-arch><?php echo self::icono( 'subir' ); ?><span><b class="mpq-pc">Arrastra, pega o selecciona</b><b class="mpq-mo">Adjuntar la captura del pago</b><small class="mpq-pc">JPG, PNG o PDF. Máximo 5 MB.</small><small class="mpq-mo">Desde tu galería de fotos</small></span></button>
								<div class="mpq-lleno" hidden><img alt="Vista de la captura" /><span></span><button type="button" class="mpq-btn" data-mpq-quitar>Quitar</button></div>
							</div>
							<button type="button" class="mpq-btn mpq-cel" data-mpq-cel><?php echo self::icono( 'celular' ); ?><span>Subir desde el celular</span></button>
							<button type="button" class="mpq-pdf" data-mpq-pdf>¿Es un PDF? Tócalo aquí</button>
							<input type="file" accept="image/*,application/pdf" data-mpq-ft hidden /><input type="file" accept="image/*" data-mpq-fi hidden /><input type="file" accept="application/pdf" data-mpq-fp hidden />
						</div>
						<?php echo self::permiso( $b ); ?>
					</div>
				</div>
				<div class="mpq-fin">
					<p class="mpq-error" role="alert" hidden></p>
					<button type="submit" class="mpq-btn mpq-az mpq-enviar"><span>He realizado el pago</span></button>
					<p class="mpq-otra" data-mpq-otra hidden>¿Prefieres tarjeta, PSE o Nequi? <a href="#">Pagar con Wompi</a></p>
				</div>
			</form>
			<div class="mpq-listo" role="status" tabindex="-1" hidden>
				<?php echo self::icono( 'bien' ); ?>
				<h4>Recibimos la captura del pago</h4>
				<p>Vamos a verificar el pago. Te enviaremos los datos para entrar a <b data-mpq-correo></b>.</p>
				<p>Número de solicitud: <b data-mpq-ref></b></p>
				<button type="button" class="mpq-btn mpq-az" data-mpq-cerrar>Cerrar</button>
			</div>
			<div class="mpq-falla" role="alert" hidden><p>El pago con QR no está disponible en este momento. Inténtalo en unos minutos o escríbenos por el chat.</p><button type="button" class="mpq-btn mpq-az" data-mpq-cerrar>Cerrar</button></div>
			<div class="mpq-cred">Desarrollado por <b>Agroindustriales de la Guajira</b><span class="mpq-pc"> · Todos los derechos reservados</span></div>
			<dialog class="mpq-dos" aria-labelledby="<?php echo esc_attr( $id ); ?>-c">
				<button type="button" class="mpq-x" data-mpq-celx aria-label="Cerrar"><?php echo self::icono( 'cerrar' ); ?></button>
				<h4 id="<?php echo esc_attr( $id ); ?>-c" tabindex="-1" autofocus>Sube la captura desde tu celular</h4>
				<p class="mpq-ojo">Este código no es para pagar.</p>
				<div data-mpq-celq>
					<div class="mpq-cod" data-mpq-cod></div>
					<ol><li>Escanéalo con la cámara de tu celular.</li><li>Elige la captura del pago y envíala.</li><li>Aparecerá sola en este formulario.</li></ol>
					<p class="mpq-esp" role="status"><i aria-hidden="true"></i>Esperando la captura…</p>
					<p>¿No puedes escanearlo? Envíate el enlace:</p>
					<div class="mpq-bots"><a class="mpq-btn" data-mpq-wa target="_blank" rel="noopener">WhatsApp</a><a class="mpq-btn" data-mpq-ma>Correo</a><button type="button" class="mpq-btn" data-mpq-copiar="" data-mpq-en><span>Copiar enlace</span></button></div>
				</div>
				<div data-mpq-celf hidden><p role="alert"></p><button type="button" class="mpq-btn mpq-az" data-mpq-otro>Crear otro código</button></div>
			</dialog>
		</dialog>
		<?php
		// phpcs:enable
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------
	 * Panel: pestaña «Pago con QR»
	 * ------------------------------------------------------------------ */

	public static function guardar() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No tienes permiso para hacer esto.', '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'mptp_qr_guardar' );
		$in  = isset( $_POST['mptp'] ) && is_array( $_POST['mptp'] ) ? wp_unslash( $_POST['mptp'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$txt = function ( $k ) use ( $in ) {
			return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? trim( $in[ $k ] ) : '';
		};
		update_option( self::OPCION, [
			'activo' => empty( $in['activo'] ) ? 0 : 1,
			'suite'  => esc_url_raw( $txt( 'suite' ), [ 'https' ] ),
			'llave'  => sanitize_text_field( $txt( 'llave' ) ),
			'imagen' => esc_url_raw( $txt( 'imagen' ) ),
		], false );
		wp_safe_redirect( MPTP_Familia::yo()->url_panel( 'qr', [ 'mptp-qr' => 1 ] ) );
		exit;
	}

	/** Precios que da AcuiSuite, o el motivo por el que no responde. */
	private static function precios() {
		$r = wp_remote_post( self::ajustes()['suite'] . 'api/', [ 'timeout' => 10, 'headers' => [ 'Content-Type' => 'text/plain' ], 'body' => '{"action":"qrPlanes"}' ] );
		if ( is_wp_error( $r ) ) {
			return 'No se pudo conectar con AcuiSuite: ' . $r->get_error_message();
		}
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( empty( $j['ok'] ) || ! isset( $j['planes'] ) || ! is_array( $j['planes'] ) ) {
			return 'AcuiSuite todavía no recibe pagos con QR. Instala allá la versión 1.5.127 o una más nueva. Mientras tanto, los botones abren el enlace de pago de siempre.';
		}
		return $j['planes'] ? $j['planes'] : 'AcuiSuite no tiene precios. Escríbelos en Panel › Pagos en línea › Precios de planes.';
	}

	public static function pestana() {
		$a = self::ajustes();
		$p = isset( $_GET['mptp-qr'] ) ? self::precios() : null; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="agf-tarjeta">
			<h2>Pago con QR Bre-B</h2>
			<p>Al tocar el botón de Estándar, Premium o Profesional se abre el formulario con el plan y su valor ya puestos. El pago llega a AcuiSuite, en <strong>Panel › Pagos en línea</strong>, como <strong>Por verificar</strong>. Cuando veas el dinero en el banco, toca <strong>Verificar y activar</strong>: se crea la cuenta y salen los datos al cliente.</p><p>El Plan Profesional se vende desde 6 meses: en el periodo mensual su botón dice «Desde 6 meses» y no abre el pago. Wompi está escondido; se muestra en AcuiSuite, en Panel › Pagos en línea › Configuración de Wompi.</p>
			<?php if ( is_array( $p ) ) : ?>
				<div class="notice notice-success inline"><p>Guardado. AcuiSuite responde con estos precios:</p></div>
				<ul class="agf-pasos">
					<?php foreach ( $p as $x ) : ?>
						<li><?php echo esc_html( $x['nombre'] . ' · ' . $x['tiempo'] . ': $ ' . number_format( (int) $x['valor'], 0, ',', '.' ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( null !== $p ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $p ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mptp_qr_guardar" />
				<?php wp_nonce_field( 'mptp_qr_guardar' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Pago con QR</th><td><label><input type="checkbox" name="mptp[activo]" value="1" <?php checked( $a['activo'] ); ?> /> Encendido</label><p class="description">Apagado, cada botón abre su enlace de pago, como antes.</p></td></tr>
					<tr><th scope="row"><label for="mptp-qr-llave">Llave Bre-B</label></th><td><input type="text" id="mptp-qr-llave" name="mptp[llave]" value="<?php echo esc_attr( $a['llave'] ); ?>" class="regular-text" /></td></tr>
					<tr><th scope="row"><label for="mptp-qr-imagen">Imagen del QR (opcional)</label></th><td><input type="url" id="mptp-qr-imagen" name="mptp[imagen]" value="<?php echo esc_attr( $a['imagen'] ); ?>" class="large-text" /><p class="description">Vacío: se usa el QR oficial de Bancolombia que trae el plugin. Si cambias de cuenta, pega la dirección de una imagen cuadrada con el QR nuevo y cambia también la llave.</p></td></tr>
					<tr><th scope="row"><label for="mptp-qr-suite">Dirección de AcuiSuite</label></th><td><input type="url" id="mptp-qr-suite" name="mptp[suite]" value="<?php echo esc_attr( $a['suite'] ); ?>" class="large-text" /></td></tr>
				</table>
				<?php submit_button( 'Guardar y probar' ); ?>
			</form>
			<p class="description">Los precios se cambian en AcuiSuite, en Panel › Pagos en línea › Precios de planes. Cambia también el que se ve en la tabla.</p>
		</div>
		<?php
	}
}

MPTP_QR::iniciar();
