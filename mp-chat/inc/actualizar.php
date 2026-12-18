<?php
/* Actualizar AcuiBoot desde su propio panel. Solo recibe el zip de mp-Chat AcuiSoft. */
if (!defined('ABSPATH')) exit;

const MPCHAT_NOMBRE = 'mp-Chat AcuiSoft';
function mpchat_puede() { return current_user_can('manage_options') && current_user_can('update_plugins'); }
function mpchat_no($t) { wp_send_json(array('ok' => false, 'tx' => $t)); }
function mpchat_guardado() { $g = get_transient('mpchat_zip_' . get_current_user_id()); return is_array($g) && !empty($g['f']) && is_file($g['f']) ? $g : null; }
function mpchat_suelta() { $g = mpchat_guardado(); if ($g) wp_delete_file($g['f']); delete_transient('mpchat_zip_' . get_current_user_id()); }

/* mira el zip por dentro sin instalar nada: devuelve la versión y sus novedades, o el motivo del rechazo */
function mpchat_revisa($f) {
    $no = array('error' => 'Este archivo no es una actualización de AcuiBoot. Sube el zip que se llama mp-chat-acuisoft y la versión.');
    if (!class_exists('ZipArchive')) return array('error' => 'A tu hosting le falta la extensión Zip de PHP. Sube esta actualización por Plugins › Añadir plugin › Subir plugin.');
    $z = new ZipArchive(); if ($z->open($f) !== true) return $no;
    $n = $z->numFiles; $total = 0; $hay = array(); $mal = $n < 5 || $n > 300;
    for ($i = 0; $i < $n && !$mal; $i++) {
        $s = $z->statIndex($i); $a = (string) ($s['name'] ?? ''); $total += (int) ($s['size'] ?? 0);
        if (strpos($a, 'mp-chat/') !== 0 || strpos($a, '..') !== false || strpos($a, '\\') !== false || strpos($a, "\0") !== false || $total > 20971520) $mal = true;
        elseif (substr($a, -1) !== '/' && !preg_match('/\.(php|js|css|png|jpg|webp|svg|txt|json)$/i', $a)) $mal = true;
        $hay[$a] = 1;
    }
    foreach (array('mp-chat.php', 'readme.txt', 'inc/opciones.php', 'inc/sitio.php', 'inc/panel.php', 'admin/panel.js') as $x) if (!isset($hay['mp-chat/' . $x])) $mal = true;
    $php = $mal ? '' : (string) $z->getFromName('mp-chat/mp-chat.php'); $txt = $mal ? '' : (string) $z->getFromName('mp-chat/readme.txt'); $z->close();
    $c = function ($k) use ($php) { return preg_match('/^[ \t\/*]*' . preg_quote($k, '/') . ':\s*(.+)$/mi', $php, $m) ? trim($m[1]) : ''; };
    $v = $c('Version');
    if ($mal || $c('Plugin Name') !== MPCHAT_NOMBRE || $c('Text Domain') !== 'mp-chat' || !preg_match('/^\d+\.\d+\.\d+$/', $v) || strpos($php, "define('MPCHAT_VER', '" . $v . "')") === false) return $no;
    if (version_compare($v, MPCHAT_VER, '<')) return array('error' => 'Ese archivo es la versión ' . $v . ', más vieja que la tuya (' . MPCHAT_VER . '). No se instaló.');
    if ($v === MPCHAT_VER) return array('error' => 'Ya tienes la versión ' . $v . '. No hay nada que actualizar.');
    $rp = $c('Requires PHP'); $rw = $c('Requires at least');
    if ($rp !== '' && version_compare(PHP_VERSION, $rp, '<')) return array('error' => 'La versión ' . $v . ' necesita PHP ' . $rp . ' y tu hosting tiene ' . PHP_VERSION . '.');
    if ($rw !== '' && version_compare(get_bloginfo('version'), $rw, '<')) return array('error' => 'La versión ' . $v . ' necesita WordPress ' . $rw . ' o más nuevo.');
    $no = preg_match('/^= ' . preg_quote($v, '/') . ' =\s*\n(.*?)(?=^= |^== |\z)/ms', str_replace("\r", '', $txt), $m) ? array_values(array_filter(array_map('trim', explode("\n", $m[1])))) : array();
    return array('ver' => $v, 'notas' => array_map('sanitize_text_field', array_slice($no, 0, 12)));
}

/* paso 1: recibir y revisar */
add_action('wp_ajax_mpchat_subir', function () {
    check_ajax_referer('mpchat_ajax'); if (!mpchat_puede()) mpchat_no('Tu usuario no tiene permiso para actualizar plugins.');
    mpchat_suelta(); $f = $_FILES['zip'] ?? null;   // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    if (!$f || !empty($f['error']) || !is_uploaded_file($f['tmp_name'])) mpchat_no($f && in_array((int) $f['error'], array(1, 2), true) ? 'El archivo pesa más de lo que permite tu hosting.' : 'El archivo no llegó completo. Inténtalo otra vez.');
    if ($f['size'] > 10485760) mpchat_no('Este archivo no es una actualización de AcuiBoot: pesa demasiado.');
    $r = mpchat_revisa($f['tmp_name']); if (isset($r['error'])) mpchat_no($r['error']);
    require_once ABSPATH . 'wp-admin/includes/file.php'; $d = wp_tempnam('mp-chat.zip');
    if (!$d || !move_uploaded_file($f['tmp_name'], $d)) mpchat_no('No se pudo guardar el archivo en tu hosting. Revisa el espacio disponible.');
    set_transient('mpchat_zip_' . get_current_user_id(), array('f' => $d, 'h' => hash_file('sha256', $d)), 30 * MINUTE_IN_SECONDS);
    wp_send_json(array('ok' => true, 'ver' => $r['ver'], 'tienes' => MPCHAT_VER, 'notas' => $r['notas']));
});
add_action('wp_ajax_mpchat_soltar', function () { check_ajax_referer('mpchat_ajax'); if (mpchat_puede()) mpchat_suelta(); wp_send_json(array('ok' => true)); });

/* paso 2: instalar, con copia de la versión actual por si algo falla */
add_action('wp_ajax_mpchat_instalar', function () {
    check_ajax_referer('mpchat_ajax'); if (!mpchat_puede()) mpchat_no('Tu usuario no tiene permiso para actualizar plugins.');
    $g = mpchat_guardado(); if (!$g || !hash_equals((string) $g['h'], (string) hash_file('sha256', $g['f']))) mpchat_no('Pasó mucho tiempo. Sube otra vez el archivo.');
    $r = mpchat_revisa($g['f']); if (isset($r['error'])) { mpchat_suelta(); mpchat_no($r['error']); }
    require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php'; require_once ABSPATH . 'wp-admin/includes/misc.php';
    $mia = untrailingslashit(plugin_dir_path(MPCHAT_FILE)); $otra = 'WordPress no puede escribir en la carpeta de plugins de tu hosting. Sube esta actualización por Plugins › Añadir plugin › Subir plugin.';
    if (basename($mia) !== 'mp-chat') { mpchat_suelta(); mpchat_no('La carpeta del plugin tiene otro nombre (' . basename($mia) . '). Sube esta actualización por Plugins › Añadir plugin › Subir plugin.'); }
    if (get_filesystem_method(array(), WP_PLUGIN_DIR) !== 'direct' || !WP_Filesystem()) { mpchat_suelta(); mpchat_no($otra); }
    global $wp_filesystem; ignore_user_abort(true); if (function_exists('set_time_limit')) @set_time_limit(180);   // phpcs:ignore
    $cop = WP_CONTENT_DIR . '/mp-chat-copia-' . strtolower(wp_generate_password(10, false));   // fuera de /upgrade: WordPress vacía esa carpeta al instalar
    if (!$wp_filesystem->mkdir($cop) || is_wp_error(copy_dir($mia, $cop)) || !is_file($cop . '/mp-chat.php')) { $wp_filesystem->delete($cop, true); mpchat_suelta(); mpchat_no('No se pudo hacer la copia de seguridad, así que no se cambió nada. Revisa el espacio de tu hosting.'); }
    $up = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin()); $ok = $up->install($g['f'], array('overwrite_package' => true, 'clear_update_cache' => true)); mpchat_suelta();
    $bien = $ok === true && is_file($mia . '/mp-chat.php') && strpos((string) file_get_contents($mia . '/mp-chat.php'), "define('MPCHAT_VER', '" . $r['ver'] . "')") !== false;
    // la versión nueva tiene que responder; si el hosting no deja hacer esta prueba, vale la instalación
    if ($bien) { $p = wp_remote_get(add_query_arg(array('action' => 'mpchat_ajustes', 't' => time()), admin_url('admin-ajax.php')), array('timeout' => 15, 'sslverify' => false)); if (!is_wp_error($p) && wp_remote_retrieve_response_code($p) >= 500) $bien = false; }
    if (!$bien) {
        if (!is_file($cop . '/mp-chat.php')) mpchat_no('La actualización falló y no quedó copia para volver atrás. Sube el zip por Plugins › Añadir plugin › Subir plugin. Tus ajustes están guardados.');
        $wp_filesystem->delete($mia, true); $wp_filesystem->mkdir($mia); $vuelve = copy_dir($cop, $mia); if (function_exists('wp_opcache_invalidate_directory')) wp_opcache_invalidate_directory($mia);
        if (is_wp_error($vuelve)) mpchat_no('La actualización falló y no se pudo volver a la versión anterior. Sube el zip por Plugins › Añadir plugin › Subir plugin. Tus ajustes están guardados.');
        $wp_filesystem->delete($cop, true); mpchat_no('La actualización falló y AcuiBoot volvió a la versión ' . MPCHAT_VER . '. No perdiste nada.');
    }
    $wp_filesystem->delete($cop, true); wp_send_json(array('ok' => true, 'ver' => $r['ver'], 'url' => admin_url('admin.php?page=mp-chat&aviso=actualizado&de=' . MPCHAT_VER) . '#actualizaciones'));
});

/* la tarjeta de Herramientas */
function mpchat_tarjeta() {
    mpchat_caja('Instalar un zip a mano', 'Si prefieres, sube aquí el zip de la versión nueva. Solo recibe el de mp-Chat AcuiSoft. Guarda copia y vuelve atrás si algo falla. Tus ajustes se conservan.');
    if (!mpchat_puede()) { echo '<p class="mp-d">Tu usuario no tiene permiso para actualizar plugins en este sitio.</p></section>'; return; } ?>
      <div id="mp-act"><label class="mp-sue" id="mp-sue"><input type="file" id="mp-zip" accept=".zip,application/zip"><span class="dashicons dashicons-upload"></span><b>Escoge el archivo o suéltalo aquí</b><small>mp-chat-acuisoft-<i>versión</i>.zip · Tienes la <?php echo esc_html(MPCHAT_VER); ?></small></label>
      <div class="mp-nue" id="mp-nue" hidden><div class="mp-vv"><span><small>Tienes</small><b id="mp-va"></b></span><i aria-hidden="true">→</i><span class="n"><small>Nueva</small><b id="mp-vn"></b></span></div><ul id="mp-not"></ul><div class="mp-bts"><button type="button" class="button button-primary" id="mp-ins">Actualizar ahora</button><button type="button" class="button" id="mp-can">Cancelar</button></div></div>
      <p id="mp-msa" class="mp-msa" role="status" hidden></p></div></section><?php
}
