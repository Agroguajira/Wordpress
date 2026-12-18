<?php
/* Lo que ve el visitante: el chat, los códigos cortos, el bloque y el widget de Elementor. */
if (!defined('ABSPATH')) exit;

/* la etiqueta del chat; solo se pone una vez por página */
function mpchat_etiqueta($datos) {
    static $ya = false; if ($ya) return ''; $ya = true;
    $h = '<script async src="' . esc_url(add_query_arg(array('v' => MPCHAT_VER, 'd' => gmdate('YmdH')), mpchat_src())) . '"';   // la dirección cambia cada hora: las mejoras de AcuiSuite llegan solas
    foreach ($datos as $k => $v) if ((string) $v !== '') $h .= ' data-' . sanitize_key($k) . '="' . esc_attr($v) . '"';
    return $h . ' data-no-optimize="1" data-no-defer="1" data-cfasync="false"></script>' . "\n";
}
function mpchat_en_editor() {
    if (is_admin() || is_customize_preview() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['elementor-preview'])) return true;   // phpcs:ignore WordPress.Security.NonceVerification
    return class_exists('\Elementor\Plugin') && isset(\Elementor\Plugin::$instance->editor) && \Elementor\Plugin::$instance->editor->is_edit_mode();
}
function mpchat_toca_aqui($o) {
    if (!$o['activo'] || (!$o['registrados'] && is_user_logged_in())) return false;
    if ($o['donde'] === 'todo') return true;
    $id = is_singular() || is_home() || is_front_page() ? (int) get_queried_object_id() : 0; if (!$id && is_front_page()) $id = (int) get_option('page_on_front');
    $esta = in_array($id, array_map('intval', $o['paginas']), true); return $o['donde'] === 'solo' ? $esta : !$esta;
}
add_action('wp_footer', function () {
    if (is_feed() || mpchat_en_editor()) return; $o = mpchat_opciones();
    $vi = array('vivo' => admin_url('admin-ajax.php?action=mpchat_ajustes', 'relative'));
    if (mpchat_toca_aqui($o)) echo mpchat_etiqueta($vi + mpchat_datos($o));   // phpcs:ignore WordPress.Security.EscapeOutput
    elseif (!empty($GLOBALS['mpchat_boton'])) echo mpchat_etiqueta($vi + array('oculto' => '1') + mpchat_datos($o));   // phpcs:ignore WordPress.Security.EscapeOutput
}, 99);
/* los ajustes en vivo: son los mismos datos públicos que van en la etiqueta del chat */
function mpchat_ajustes_vivos() { nocache_headers(); $o = mpchat_opciones(); wp_send_json(array('activo' => (int) $o['activo'], 'd' => (object) mpchat_datos($o))); }
add_action('wp_ajax_mpchat_ajustes', 'mpchat_ajustes_vivos'); add_action('wp_ajax_nopriv_mpchat_ajustes', 'mpchat_ajustes_vivos');

function mpchat_muestra($t) { return '<div style="border:2px dashed #9cc3ea;border-radius:16px;padding:22px;text-align:center;font-weight:700;color:#0a2a5e;background:#f3f8fd"><img src="' . esc_url(plugins_url('img/acuiboot.png', MPCHAT_FILE)) . '" alt="" width="84" height="84" style="display:block;margin:0 auto 8px;object-fit:contain">' . esc_html($t) . '</div>'; }
/* [mp_chat alto="560" programa="fish|suite" modo="caja|flotante|boton"] */
function mpchat_incrustado($a) {
    $a = wp_parse_args((array) $a, array('modo' => 'caja', 'alto' => 560, 'color' => '', 'pos' => '', 'globo' => '', 'programa' => '', 'texto' => '')); if ($a['modo'] === 'boton') return mpchat_boton($a);
    if (mpchat_en_editor()) return mpchat_muestra($a['modo'] === 'flotante' ? 'AcuiBoot sale flotando en la esquina de la página publicada' : 'El chat de AcuiBoot sale aquí en la página publicada');
    $o = mpchat_opciones(); $c = (string) sanitize_hex_color((string) $a['color']); if ($c !== '') $o['color'] = $c; if (in_array($a['programa'], array('fish', 'suite'), true)) $o['programas'] = $a['programa'];
    if ($a['modo'] === 'flotante') { if (in_array($a['pos'], array('der', 'izq'), true)) $o['pos'] = $a['pos']; $g = mb_substr(sanitize_text_field((string) $a['globo']), 0, 60); if ($g !== '') { $o['globo'] = $g; $o['globo_on'] = 1; } return mpchat_etiqueta(mpchat_datos($o)); }
    $d = mpchat_datos($o); foreach (array('pos', 'forma', 'texto', 'tam', 'lado', 'abajo', 'globo', 'globoseg', 'movil', 'escritorio', 'aparece', 'baja', 'abre') as $k) unset($d[$k]);
    $t = mpchat_etiqueta(array('en' => '#mpchat-caja') + $d); if ($t === '') return ''; $al = max(380, min(900, absint($a['alto'])));
    return '<div id="mpchat-caja" style="min-height:' . $al . 'px;--alto:' . $al . 'px"></div>' . $t;
}
/* letra blanca u oscura según el fondo */
function mpchat_tinta($c) { $c = ltrim((string) $c, '#'); if (strlen($c) === 3) $c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2]; if (strlen($c) !== 6) return '#fff'; $l = array(); foreach (str_split($c, 2) as $h) { $v = hexdec($h) / 255; $l[] = $v <= .03928 ? $v / 12.92 : pow(($v + .055) / 1.055, 2.4); } return .2126 * $l[0] + .7152 * $l[1] + .0722 * $l[2] > .42 ? '#14284a' : '#fff'; }
/* [acuiboot_boton texto="Chatea con nosotros" programa="fish|suite"] */
function mpchat_boton($a) {
    $a = wp_parse_args((array) $a, array('texto' => '', 'programa' => '', 'clase' => '')); $o = mpchat_opciones(); $GLOBALS['mpchat_boton'] = 1; $pr = in_array($a['programa'], array('fish', 'suite'), true) ? $a['programa'] : '';
    $tx = mb_substr(sanitize_text_field((string) $a['texto']), 0, 60); $cl = implode(' ', array_map('sanitize_html_class', explode(' ', (string) $a['clase'])));
    return '<a href="#acuiboot' . ($pr !== '' ? '-' . $pr : '') . '" class="acuiboot-boton ' . esc_attr($cl) . '" style="display:inline-flex;align-items:center;gap:10px;background:' . esc_attr($o['acento'] !== '' ? $o['acento'] : '#0d58b0') . ';color:' . mpchat_tinta($o['acento']) . ';text-decoration:none;font-weight:700;padding:9px 22px 9px 10px;border-radius:99px;line-height:1.2"><img src="' . esc_url(plugins_url('img/cara.png', MPCHAT_FILE)) . '" alt="" width="36" height="36" style="width:36px;height:36px;background:#fff;border-radius:50%;padding:2px;box-sizing:border-box;margin:0">' . esc_html($tx !== '' ? $tx : 'Chatea con nosotros') . '</a>';
}
add_shortcode('mp_chat', 'mpchat_incrustado'); add_shortcode('acuiboot', 'mpchat_incrustado'); add_shortcode('acuiboot_boton', 'mpchat_boton');

/* bloque del editor de WordPress */
add_action('init', function () {
    if (!function_exists('register_block_type')) return;
    wp_register_script('mpchat-bloque', plugins_url('admin/bloque.js', MPCHAT_FILE), array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components'), MPCHAT_VER, true);
    wp_add_inline_script('mpchat-bloque', 'window.mpchatB=' . wp_json_encode(array('img' => plugins_url('img/acuiboot.png', MPCHAT_FILE), 'cara' => plugins_url('img/cara.png', MPCHAT_FILE))) . ';', 'before');
    register_block_type('mp-chat/acuiboot', array('editor_script' => 'mpchat-bloque', 'render_callback' => 'mpchat_incrustado', 'attributes' => array('modo' => array('type' => 'string', 'default' => 'caja'), 'alto' => array('type' => 'number', 'default' => 560), 'programa' => array('type' => 'string', 'default' => ''), 'texto' => array('type' => 'string', 'default' => ''))));
});
add_action('elementor/widgets/register', function ($w) { require_once dirname(MPCHAT_FILE) . '/widget.php'; $w->register(new MPChat_Widget()); });
/* texto sugerido para la política de privacidad del sitio */
add_action('admin_init', function () { if (function_exists('wp_add_privacy_policy_content')) wp_add_privacy_policy_content('mp-Chat AcuiSoft', '<p>Este sitio usa el chat AcuiBoot. Lo que escribes en él, y el nombre, el correo y la ciudad si los das, se envían a AcuiSuite, de Agroindustriales de la Guajira, para responderte. También se registra tu dirección IP, que se borra a los 90 días, y el lugar aproximado desde donde escribes, que se consulta en GeoJS (geojs.io). Solo recibes recordatorios por correo si lo aceptas, y puedes retirarte con un toque. El navegador guarda una llave para que puedas retomar la conversación.</p>'); });
