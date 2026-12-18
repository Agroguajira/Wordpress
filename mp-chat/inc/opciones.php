<?php
/* Ajustes del plugin. No guarda claves ni datos personales. */
if (!defined('ABSPATH')) exit;

function mpchat_iniciales() {
    return array(
        'activo' => 1, 'src' => MPCHAT_SRC,
        // apariencia
        'forma' => 'figura', 'texto' => '¿Necesitas ayuda?', 'tam' => 100, 'pos' => 'der', 'lado' => 18, 'abajo' => 18, 'color' => '', 'acento' => '',
        // mensajes
        'titulo' => '', 'firma' => '', 'saludo' => '', 'globo_on' => 1, 'globo' => '¿Te ayudo?', 'globoseg' => 5, 'sonido' => 1,
        // programas
        'programas' => '', 'primero' => 'fish', 'guia' => 1,
        // dónde y cuándo
        'donde' => 'todo', 'paginas' => array(), 'movil' => 1, 'escritorio' => 1, 'registrados' => 1, 'aparece' => 0, 'baja' => 0, 'abre' => 0,
        'horario' => 0, 'dias' => array(1, 2, 3, 4, 5), 'desde' => '08:00', 'hasta' => '17:00', 'fuera' => 'aviso', 'fueratxt' => '',
        'borrar' => 0,
    );
}
function mpchat_opciones() {
    $g = (array) get_option('mpchat', array());
    // de la versión 1: «No mostrar en estas páginas» pasa a Dónde y cuándo
    if (!isset($g['donde']) && !empty($g['ocultar'])) { $g['donde'] = 'menos'; $g['paginas'] = array_filter(array_map('absint', explode(',', (string) $g['ocultar']))); }
    unset($g['ocultar']);
    return array_intersect_key(wp_parse_args($g, mpchat_iniciales()), mpchat_iniciales());
}
function mpchat_limpia($v) {
    $v = (array) $v; $d = mpchat_iniciales(); $o = array();
    $tx = function ($k, $n) use ($v, $d) { return mb_substr(sanitize_text_field((string) ($v[$k] ?? $d[$k])), 0, $n); };
    $nu = function ($k, $mi, $ma) use ($v, $d) { $x = $v[$k] ?? $d[$k]; return is_numeric($x) ? max($mi, min($ma, (int) $x)) : $d[$k]; };
    $de = function ($k, $L) use ($v, $d) { $x = (string) ($v[$k] ?? ''); return in_array($x, $L, true) ? $x : $d[$k]; };
    $hora = function ($k) use ($v, $d) { $x = (string) ($v[$k] ?? ''); return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $x) ? $x : $d[$k]; };
    foreach (array('activo', 'globo_on', 'sonido', 'guia', 'movil', 'escritorio', 'registrados', 'horario', 'borrar') as $k) $o[$k] = empty($v[$k]) ? 0 : 1;
    $src = esc_url_raw(trim((string) ($v['src'] ?? '')), array('https')); $o['src'] = preg_match('#/comun/chat\.js$#', $src) ? $src : MPCHAT_SRC;
    $o['forma'] = $de('forma', array('figura', 'circulo', 'barra')); $o['texto'] = $tx('texto', 40); $o['tam'] = $nu('tam', 60, 160); $o['pos'] = $de('pos', array('der', 'izq')); $o['lado'] = $nu('lado', 0, 200); $o['abajo'] = $nu('abajo', 0, 300);
    $o['color'] = (string) sanitize_hex_color((string) ($v['color'] ?? '')); $o['acento'] = (string) sanitize_hex_color((string) ($v['acento'] ?? ''));
    $o['titulo'] = $tx('titulo', 40); $o['firma'] = $tx('firma', 60); $o['saludo'] = mb_substr(trim(sanitize_textarea_field((string) ($v['saludo'] ?? ''))), 0, 300); $o['globo'] = $tx('globo', 60); $o['globoseg'] = $nu('globoseg', 0, 600);
    $o['programas'] = $de('programas', array('', 'fish', 'suite')); $o['primero'] = $de('primero', array('fish', 'suite'));
    $o['donde'] = $de('donde', array('todo', 'solo', 'menos')); $o['paginas'] = array_slice(array_values(array_unique(array_filter(array_map('absint', (array) ($v['paginas'] ?? array()))))), 0, 500);
    $o['aparece'] = $nu('aparece', 0, 600); $o['baja'] = $nu('baja', 0, 100); $o['abre'] = $nu('abre', 0, 3600);
    $o['dias'] = array_values(array_intersect(array(1, 2, 3, 4, 5, 6, 7), array_map('absint', (array) ($v['dias'] ?? array())))); $o['desde'] = $hora('desde'); $o['hasta'] = $hora('hasta'); $o['fuera'] = $de('fuera', array('aviso', 'ocultar')); $o['fueratxt'] = $tx('fueratxt', 200);
    return $o;
}
/* lo que recibe el chat: solo va lo que cambia frente a lo normal */
function mpchat_datos($o) {
    $d = array('pos' => $o['pos'], 'forma' => $o['forma'] === 'figura' ? '' : $o['forma'], 'texto' => $o['forma'] === 'barra' ? $o['texto'] : '', 'tam' => (int) $o['tam'] === 100 ? '' : $o['tam'], 'lado' => (int) $o['lado'] === 18 ? '' : $o['lado'], 'abajo' => (int) $o['abajo'] === 18 ? '' : $o['abajo'],
        'color' => $o['color'], 'acento' => $o['acento'], 'titulo' => $o['titulo'], 'firma' => $o['firma'], 'saludo' => $o['saludo'], 'globo' => $o['globo_on'] && $o['globo'] !== '' ? $o['globo'] : '-', 'globoseg' => (int) $o['globoseg'] === 5 ? '' : $o['globoseg'], 'sonido' => $o['sonido'] ? '' : '0',
        'programas' => $o['programas'], 'primero' => $o['primero'], 'guia' => $o['guia'] ? '' : '0', 'movil' => $o['movil'] ? '' : '0', 'escritorio' => $o['escritorio'] ? '' : '0', 'aparece' => $o['aparece'] ? $o['aparece'] : '', 'baja' => $o['baja'] ? $o['baja'] : '', 'abre' => $o['abre'] ? $o['abre'] : '');
    if ($o['horario'] && $o['dias']) $d += array('horario' => implode(',', $o['dias']) . '|' . $o['desde'] . '|' . $o['hasta'] . '|' . wp_timezone_string(), 'fuera' => $o['fuera'], 'fueratxt' => $o['fueratxt']);
    return array_filter($d, function ($x) { return (string) $x !== ''; });
}
/* vacía la caché de páginas para que los cambios salgan ya; cada línea solo actúa si ese plugin está instalado */
function mpchat_vacia_cache() {
    do_action('litespeed_purge_all'); do_action('wpfc_clear_all_cache'); do_action('breeze_clear_all_cache'); do_action('cache_enabler_clear_complete_cache'); do_action('wphb_clear_page_cache'); do_action('nitropack_execute_purge_all');
    foreach (array('rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'wpo_cache_flush', 'sg_cachepress_purge_cache', 'wpfc_clear_all_cache') as $f) if (function_exists($f)) { try { $f(); } catch (\Throwable $e) { continue; } }
    if (class_exists('autoptimizeCache') && method_exists('autoptimizeCache', 'clearall')) { try { \autoptimizeCache::clearall(); } catch (\Throwable $e) { unset($e); } }
    wp_cache_flush();
}
add_action('update_option_mpchat', 'mpchat_vacia_cache'); add_action('add_option_mpchat', 'mpchat_vacia_cache'); add_action('delete_option_mpchat', 'mpchat_vacia_cache');
/* al subir una versión nueva del plugin, una sola vez */
add_action('admin_init', function () { if (get_option('mpchat_ver') !== MPCHAT_VER) { update_option('mpchat_ver', MPCHAT_VER, false); mpchat_vacia_cache(); } });
function mpchat_src() { $o = mpchat_opciones(); return (string) apply_filters('mpchat_src', $o['src']); }
function mpchat_base() { return (string) preg_replace('#comun/chat\.js.*$#', '', mpchat_src()); }
/* ¿responde AcuiSuite y acepta este sitio? No envía mensajes ni crea conversaciones */
function mpchat_prueba() {
    $api = mpchat_base() . 'api/'; $p = wp_parse_url(home_url()); $host = $p['host'] ?? 'este sitio'; $yo = ($p['scheme'] ?? 'https') . '://' . $host . (isset($p['port']) ? ':' . $p['port'] : '');
    $pide = function ($a) use ($api, $yo) {
        $r = wp_remote_post($api, array('timeout' => 12, 'headers' => array('Content-Type' => 'text/plain;charset=utf-8', 'Origin' => $yo), 'body' => wp_json_encode(array('action' => $a))));
        if (is_wp_error($r)) return array('ok' => false, 'error' => $r->get_error_message());
        $j = json_decode((string) wp_remote_retrieve_body($r), true); return is_array($j) ? $j : array('ok' => false, 'error' => 'respuesta inesperada (código ' . wp_remote_retrieve_response_code($r) . ')');
    };
    $v = $pide('version'); if (empty($v['ok'])) return array('ok' => false, 'tx' => 'AcuiSuite no responde: ' . (string) ($v['error'] ?? ''), 'ver' => '');
    $c = $pide('chatConfig'); $ver = (string) ($v['version'] ?? '');
    if (empty($c['ok'])) return array('ok' => false, 'tx' => (string) ($c['error'] ?? 'El chat no responde') . '. Agrega ' . $host . ' en AcuiSuite › Panel › AcuiBoot › Ajustes › Páginas donde puede funcionar.', 'ver' => $ver);
    if (isset($c['activo']) && !$c['activo']) return array('ok' => false, 'tx' => 'La conexión funciona, pero el chat está apagado en AcuiSuite › Panel › AcuiBoot › Ajustes.', 'ver' => $ver);
    if (version_compare($ver, '1.5.89', '<')) return array('ok' => false, 'tx' => 'AcuiSuite está en la versión ' . $ver . '. Sube la 1.5.89 o una más nueva para que funcionen las opciones de este panel.', 'ver' => $ver);
    return array('ok' => true, 'tx' => $host . ' está autorizado y el chat funciona.', 'ver' => $ver);
}
