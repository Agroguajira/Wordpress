<?php
/**
 * Pago con QR Bre-B: el botón de cada plan abre un formulario con el plan y su valor ya puestos.
 *
 * Los precios los da AcuiSuite (Panel › Pagos en línea › Precios de planes) y el servidor los vuelve a revisar al recibir.
 * El formulario se envía directo a AcuiSuite: este sitio no guarda los datos ni el comprobante.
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
		$n = strtolower( remove_accents( isset( $p['plan_name'] ) ? (string) $p['plan_name'] : '' ) );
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

	private static function icono( $k ) {
		$i = [
			'billetera' => '<path d="M4 8.5V19a2 2 0 0 0 2 2h7M4 8.5A2.5 2.5 0 0 1 5.7 6L16 2.5V7M4 8.5A1.5 1.5 0 0 0 5.5 10H20v3"/><path d="M15.5 15.500h2v2h-2zM20 15.500h1.500v2M15.5 20h2v1.500M20 20h1.500v1.5"/>',
			'persona'   => '<circle cx="12" cy="8" r="4.5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
			'correo'    => '<path d="m22 7-9 5.7a2 2 0 0 1-2 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/>',
			'celular'   => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18.500h2"/>',
			'granja'    => '<path d="M3 21V9l9-6 9 6v12zM8 21v-8h8v8M8 17h8"/>',
			'plan'      => '<path d="m12 3 9 5-9 5-9-5zM3 12.500l9 5 9-5M3 16.500l9 5 9-5"/>',
			'reloj'     => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9.500h18M8 2v4M16 2v4"/>',
			'imagen'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 18 5-5 4 4 3-3 4 4"/>',
			'camara'    => '<path d="M4 7h3l2-3h6l2 3h3a1.5 1.5 0 0 1 1.5 1.500V18A1.5 1.5 0 0 1 20 19.500H4A1.5 1.5 0 0 1 2.5 18V8.500A1.5 1.5 0 0 1 4 7z"/><circle cx="12" cy="13" r="3.5"/>',
			'subir'     => '<path d="M12 16V4M7 8.5 12 4l5 4.500M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>',
			'pegar'     => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4a1.5 1.5 0 0 1 1.5-1.500h3A1.5 1.5 0 0 1 15 4v2H9z"/>',
			'llave'     => '<circle cx="8" cy="16" r="5"/><path d="m11.5 12.5 9-9M16 8l3 3"/>',
			'copiar'    => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
			'bien'      => '<circle cx="12" cy="12" r="9.5"/><path d="m7.5 12.5 3 3 6-7"/>',
			'cerrar'    => '<path d="M5 5l14 14M19 5 5 19"/>',
		];
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $i[ $k ] . '</svg>';
	}

	public static function ventana( $id ) {
		$a      = self::ajustes();
		$b      = MPTP_Prueba::ajustes();
		$id     = 'mptp-qr-' . sanitize_html_class( $id );
		$ver    = $a['imagen'] ? $a['imagen'] : MPTP_URL . 'assets/img/qr-bre-b.webp?v=1';
		$baja   = $a['imagen'] ? $a['imagen'] : MPTP_URL . 'assets/img/qr-bre-b.png?v=1';
		$rot    = function ( $ic, $t ) {
			return '<span class="mpq-rot">' . self::icono( $ic ) . esc_html( $t ) . ' <b aria-hidden="true">*</b></span>';
		};
		$llave  = '<div class="mpq-copia"><code>' . esc_html( $a['llave'] ) . '</code><button type="button" class="mpq-btn mpq-az" data-mpq-copiar="' . esc_attr( $a['llave'] ) . '">' . self::icono( 'copiar' ) . '<span>Copiar llave</span></button></div>';
		// phpcs:disable WordPress.Security.EscapeOutput -- Íconos y marcas fijas de esta clase; los datos ya van escapados.
		ob_start();
		?>
		<dialog class="mpq" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-t" data-suite="<?php echo esc_url( $a['suite'] ); ?>" data-qr="<?php echo esc_url( MPTP_URL . 'assets/js/qrcode.js?v=' . MPTP_VERSION ); ?>">
			<div class="mpq-cab">
				<?php echo self::icono( 'billetera' ); ?>
				<div><h3 id="<?php echo esc_attr( $id ); ?>-t" tabindex="-1" autofocus>Formulario de pago</h3><p>Paga con QR o con tu llave Bre-B y adjunta la captura.</p></div>
				<button type="button" class="mpq-x" data-mpq-cerrar aria-label="Cerrar"><?php echo self::icono( 'cerrar' ); ?></button>
			</div>
			<div class="mpq-caja">
				<form class="mpq-form" novalidate>
					<div class="mpq-plan mpq-tarj">
						<fieldset><legend><?php echo $rot( 'plan', 'Plan' ); ?></legend><div class="mpq-ops" data-mpq-planes></div></fieldset>
						<fieldset><legend><?php echo $rot( 'reloj', 'Duración' ); ?></legend><div class="mpq-ops" data-mpq-meses></div></fieldset>
						<div class="mpq-valor"><span>Valor a pagar</span><output data-mpq-valor aria-live="polite"></output><button type="button" class="mpq-btn" data-mpq-copiar="" data-mpq-num><?php echo self::icono( 'copiar' ); ?><span>Copiar valor</span></button></div>
						<p class="mpq-nota">El QR no trae el valor: escríbelo igual en la app de tu banco.</p>
					</div>
					<div class="mpq-pago">
						<div class="mpq-tarj mpq-llave"><span class="mpq-rot"><?php echo self::icono( 'llave' ); ?>Llave de pago</span><?php echo $llave; ?></div>
						<div class="mpq-tarj mpq-pasos"><ol><li>Copia la llave o escanea el QR en la app de tu banco.</li><li>Paga el valor exacto a <b><?php echo esc_html( $a['llave'] ); ?></b>.</li><li>Adjunta la captura y toca <b>He realizado el pago</b>.</li></ol></div>
						<button type="button" class="mpq-btn mpq-ver" data-mpq-ver aria-expanded="false">Ver el código QR</button>
						<div class="mpq-qr"><img src="<?php echo esc_url( $ver ); ?>" width="1196" height="2131" loading="lazy" decoding="async" alt="<?php echo esc_attr( 'Código QR Bre-B de Bancolombia. Llave: ' . $a['llave'] ); ?>" /><a class="mpq-btn" href="<?php echo esc_url( $baja ); ?>" download="QR-Agroguajira.png">Guardar la imagen del QR</a></div>
					</div>
					<div class="mpq-datos">
						<label class="mpq-campo"><?php echo $rot( 'persona', 'Nombres' ); ?><input type="text" name="nombre" required maxlength="80" autocomplete="name" placeholder="Tus nombres completos" /></label>
						<label class="mpq-campo"><?php echo $rot( 'correo', 'Correo electrónico' ); ?><input type="email" name="correo" required maxlength="150" autocomplete="email" placeholder="ejemplo@correo.com" /></label>
						<div class="mpq-campo"><?php echo $rot( 'celular', 'Número de celular' ); ?>
							<div class="mpq-tel"><select name="pais" aria-label="País"><?php foreach ( MPTP_Prueba::paises() as $p ) : ?><option value="<?php echo esc_attr( $p[1] ); ?>"><?php echo esc_html( ( $p[1] ? '+' . $p[1] . ' ' : '' ) . $p[0] ); ?></option><?php endforeach; ?></select><input type="tel" name="tel" required maxlength="20" autocomplete="tel-national" placeholder="300 123 4567" aria-label="Número de celular" /></div>
						</div>
						<label class="mpq-campo"><?php echo $rot( 'granja', 'Granja o empresa' ); ?><input type="text" name="granja" required maxlength="100" autocomplete="organization" placeholder="Nombre de tu granja o empresa" /></label>
						<label class="mpq-trampa" aria-hidden="true">No llenar<input type="text" name="sitio" tabindex="-1" autocomplete="off" /></label>
					</div>
					<div class="mpq-tarj mpq-comp">
						<?php echo $rot( 'imagen', 'Captura del pago' ); ?>
						<div class="mpq-suelta" data-mpq-suelta tabindex="-1">
							<div class="mpq-vacio"><b>Arrastra o pega aquí la captura del pago</b><small>JPG, PNG o PDF. Máximo 5 MB.</small></div>
							<div class="mpq-lleno" hidden><img alt="Vista de la captura" /><span></span><button type="button" class="mpq-btn" data-mpq-quitar>Quitar</button></div>
						</div>
						<button type="button" class="mpq-btn mpq-cel" data-mpq-cel><?php echo self::icono( 'celular' ); ?><span>Subir desde el celular</span></button>
						<div class="mpq-bots">
							<button type="button" class="mpq-btn mpq-az" data-mpq-arch="a"><?php echo self::icono( 'subir' ); ?><span>Seleccionar archivo</span></button>
							<button type="button" class="mpq-btn mpq-toca" data-mpq-arch="f"><?php echo self::icono( 'camara' ); ?><span>Tomar foto</span></button>
							<button type="button" class="mpq-btn" data-mpq-pegar><?php echo self::icono( 'pegar' ); ?><span>Pegar</span></button>
						</div>
						<input type="file" data-mpq-a accept="image/jpeg,image/png,image/webp,application/pdf" hidden />
						<input type="file" data-mpq-f accept="image/*" capture="environment" hidden />
					</div>
					<div class="mpq-fin">
						<label class="mpq-permiso"><input type="checkbox" name="permiso" value="1" /> <span><?php echo esc_html( $b['permiso'] ); ?> <b aria-hidden="true">*</b><?php if ( $b['politica'] ) : ?> <a href="<?php echo esc_url( $b['politica'] ); ?>" target="_blank" rel="noopener">Ver política de datos</a><?php endif; ?></span></label>
						<p class="mpq-error" role="alert" hidden></p>
						<button type="submit" class="mpq-btn mpq-az mpq-enviar"><?php echo self::icono( 'bien' ); ?><span>He realizado el pago</span></button>
						<p class="mpq-otra" data-mpq-otra hidden>¿Prefieres tarjeta, PSE o Nequi? <a href="#" data-mpq-wompi>Pagar con Wompi</a></p>
					</div>
				</form>
				<div class="mpq-listo" role="status" tabindex="-1" hidden>
					<?php echo self::icono( 'bien' ); ?>
					<h4>Recibimos la captura del pago</h4>
					<p>Vamos a verificar el pago. Te escribiremos a <b data-mpq-correo></b>.</p>
					<p>Número de solicitud: <b data-mpq-ref></b></p>
					<button type="button" class="mpq-btn mpq-az" data-mpq-cerrar>Cerrar</button>
				</div>
				<div class="mpq-falla" role="alert" hidden><p>El pago con QR no está disponible en este momento. Inténtalo en unos minutos o escríbenos por el chat.</p><button type="button" class="mpq-btn mpq-az" data-mpq-cerrar>Cerrar</button></div>
			</div>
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
			<p>Al tocar el botón de Estándar, Premium o Profesional se abre el formulario con el plan y su valor ya puestos. El pago llega a AcuiSuite, en <strong>Panel › Pagos en línea</strong>, como <strong>Por verificar</strong>. Apruébalo cuando veas el dinero en el banco.</p>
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
					<tr><th scope="row"><label for="mptp-qr-imagen">Imagen del QR (opcional)</label></th><td><input type="url" id="mptp-qr-imagen" name="mptp[imagen]" value="<?php echo esc_attr( $a['imagen'] ); ?>" class="large-text" /><p class="description">Vacío: se usa el QR oficial de Bancolombia que trae el plugin. Si cambias de cuenta, pega la dirección de la imagen nueva y cambia también la llave.</p></td></tr>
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
