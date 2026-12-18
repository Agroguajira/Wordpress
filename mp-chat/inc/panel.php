<?php
/* Panel del plugin: menú «AcuiBoot» del escritorio de WordPress. */
if (!defined('ABSPATH')) exit;

function mpchat_url($t = '') { return admin_url('admin.php?page=mp-chat' . ($t !== '' ? '#' . $t : '')); }
add_action('admin_menu', function () {
    add_menu_page('AcuiBoot', 'AcuiBoot', 'manage_options', 'mp-chat', 'mpchat_pagina', plugins_url('img/menu.png', MPCHAT_FILE), 58);
});
add_action('admin_head', function () { echo '<style>#toplevel_page_mp-chat .wp-menu-image img{width:22px;height:22px;padding:6px 0 0;opacity:1!important;box-sizing:content-box}</style>'; });
/* la versión junto al nombre en la lista de plugins */
add_filter('all_plugins', function ($L) { global $pagenow; $k = plugin_basename(MPCHAT_FILE); if ($pagenow === 'plugins.php' && isset($L[$k])) $L[$k]['Name'] .= ' ' . MPCHAT_VER; return $L; });
add_filter('plugin_action_links_' . plugin_basename(MPCHAT_FILE), function ($l) { array_unshift($l, '<a href="' . esc_url(mpchat_url()) . '">Ajustes</a>', '<a href="' . esc_url(mpchat_url('actualizaciones')) . '">Actualizaciones</a>'); return $l; });
add_filter('plugin_row_meta', function ($l, $f) { if ($f === plugin_basename(MPCHAT_FILE)) { $l[] = '<a href="' . esc_url(mpchat_url('insertar')) . '">Cómo insertarlo</a>'; $l[] = '<a href="' . esc_url(mpchat_url('ayuda')) . '">Ayuda</a>'; } return $l; }, 10, 2);
// la dirección de la versión 1 (Ajustes › mp-Chat) sigue sirviendo
add_action('admin_init', function () { global $pagenow; if ($pagenow === 'options-general.php' && ($_GET['page'] ?? '') === 'mp-chat') { wp_safe_redirect(mpchat_url()); exit; } }, 1);   // phpcs:ignore WordPress.Security.NonceVerification
add_action('admin_enqueue_scripts', function ($h) {
    if ($h !== 'toplevel_page_mp-chat') return;
    wp_enqueue_style('wp-color-picker'); wp_enqueue_style('mpchat-panel', plugins_url('admin/panel.css', MPCHAT_FILE), array(), MPCHAT_VER);
    wp_enqueue_script('mpchat-panel', plugins_url('admin/panel.js', MPCHAT_FILE), array('jquery', 'wp-color-picker'), MPCHAT_VER, true);
    wp_localize_script('mpchat-panel', 'mpchatP', array('ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('mpchat_ajax'), 'vista' => mpchat_mi_vista()));
});

/* ---------- guardar, copiar y restaurar ---------- */
function mpchat_permiso($n) { if (!current_user_can('manage_options')) wp_die('No tienes permiso para cambiar estos ajustes.', 403); check_admin_referer($n); }
function mpchat_vuelve($m, $t = '') { wp_safe_redirect(add_query_arg('aviso', $m, admin_url('admin.php?page=mp-chat')) . ($t !== '' ? '#' . sanitize_key($t) : '')); exit; }
add_action('admin_post_mpchat_guardar', function () { mpchat_permiso('mpchat_guardar'); update_option('mpchat', mpchat_limpia(wp_unslash($_POST['mpchat'] ?? array()))); mpchat_vuelve('guardado', (string) wp_unslash($_POST['pestana'] ?? '')); });   // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
add_action('admin_post_mpchat_restaurar', function () { mpchat_permiso('mpchat_restaurar'); delete_option('mpchat'); mpchat_vuelve('restaurado', 'herramientas'); });
add_action('admin_post_mpchat_exportar', function () { mpchat_permiso('mpchat_exportar'); nocache_headers(); header('Content-Type: application/json; charset=utf-8'); header('Content-Disposition: attachment; filename="mp-chat-ajustes-' . gmdate('Y-m-d') . '.json"'); echo wp_json_encode(array('plugin' => 'mp-chat', 'version' => MPCHAT_VER, 'ajustes' => mpchat_opciones()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); exit; });
add_action('admin_post_mpchat_importar', function () {
    mpchat_permiso('mpchat_importar'); $f = $_FILES['archivo'] ?? null;   // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    $j = $f && empty($f['error']) && $f['size'] < 65536 && is_uploaded_file($f['tmp_name']) ? json_decode((string) file_get_contents($f['tmp_name']), true) : null;
    if (!is_array($j) || ($j['plugin'] ?? '') !== 'mp-chat' || !is_array($j['ajustes'] ?? null)) mpchat_vuelve('malarchivo', 'herramientas');
    update_option('mpchat', mpchat_limpia($j['ajustes'] + mpchat_iniciales())); mpchat_vuelve('importado', 'herramientas');
});
add_action('wp_ajax_mpchat_probar', function () { check_ajax_referer('mpchat_ajax'); if (!current_user_can('manage_options')) wp_send_json_error(null, 403); wp_send_json(mpchat_prueba()); });
/* cómo dejó cada usuario la vista previa: equipo y chat abierto o cerrado */
function mpchat_mi_vista() { $v = (array) get_user_meta(get_current_user_id(), 'mpchat_vista', true); return array('eq' => ($v['eq'] ?? '') === 'pc' ? 'pc' : 'cel', 'ab' => ($v['ab'] ?? '') === '1' ? '1' : '0'); }
add_action('wp_ajax_mpchat_mivista', function () { check_ajax_referer('mpchat_ajax'); if (!current_user_can('manage_options')) wp_send_json_error(null, 403); update_user_meta(get_current_user_id(), 'mpchat_vista', array('eq' => ($_POST['eq'] ?? '') === 'pc' ? 'pc' : 'cel', 'ab' => ($_POST['ab'] ?? '') === '1' ? '1' : '0')); wp_send_json_success(); });
/* vista previa: usa el chat de verdad con lo que está en pantalla, sin guardar ni enviar nada */
add_action('wp_ajax_mpchat_vista', function () {
    check_ajax_referer('mpchat_ajax'); if (!current_user_can('manage_options')) wp_die('', 403);
    $j = json_decode((string) base64_decode(strtr((string) wp_unslash($_GET['o'] ?? ''), '-_', '+/')), true);   // phpcs:ignore
    $o = mpchat_limpia(is_array($j) ? $j : mpchat_opciones()); $d = mpchat_datos($o); foreach (array('movil', 'escritorio', 'aparece', 'baja', 'abre', 'horario', 'fuera', 'fueratxt') as $k) unset($d[$k]); $d['globoseg'] = '0'; $d['vista'] = '1'; $ab = !empty($_GET['abierto']);
    header('Content-Type: text/html; charset=utf-8'); ?><!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;background:#fff;overflow:hidden}.c{height:58px;background:#eaf0f7;display:flex;align-items:center;gap:12px;padding:0 20px}.c i{height:12px;border-radius:6px;background:#c9d6e6;width:64px}.c i:first-child{width:110px;background:#b4c6dc;margin-right:auto}.m{padding:24px 20px;display:grid;gap:13px}.m i{height:13px;border-radius:7px;background:#e6edf5}.m .f{height:170px;border-radius:14px;background:linear-gradient(135deg,#dbe8f6,#eef4fb)}.m .t{height:24px;width:62%;background:#d3dfed}</style></head><body><div class="c"><i></i><i></i><i></i></div><div class="m"><i class="t"></i><i class="f"></i><i></i><i style="width:92%"></i><i style="width:78%"></i><i class="f" style="height:120px"></i><i></i><i style="width:85%"></i></div>
    <?php echo mpchat_etiqueta($d);   // phpcs:ignore WordPress.Security.EscapeOutput
    if ($ab) echo '<script>(function e(n){if(window.acuiChat&&document.querySelector(".acuiboot"))acuiChat.abrir();else if(n<80)setTimeout(function(){e(n+1)},100)})(0)</script>'; ?></body></html><?php exit;
});

/* ---------- piezas del formulario ---------- */
function mpchat_si($k, $o, $t, $d = '') { echo '<label class="mp-si"><input type="checkbox" name="mpchat[' . esc_attr($k) . ']" value="1" ' . checked($o[$k], 1, false) . '><i aria-hidden="true"></i><span><b>' . esc_html($t) . '</b>' . ($d !== '' ? '<small>' . esc_html($d) . '</small>' : '') . '</span></label>'; }
function mpchat_tx($k, $o, $t, $mas = '', $d = '') { echo '<label class="mp-c"><b>' . esc_html($t) . '</b><input type="text" name="mpchat[' . esc_attr($k) . ']" value="' . esc_attr($o[$k]) . '" ' . $mas . '>' . ($d !== '' ? '<small>' . esc_html($d) . '</small>' : '') . '</label>'; }   // phpcs:ignore WordPress.Security.EscapeOutput
function mpchat_nu($k, $o, $t, $mi, $ma, $u, $d = '') { echo '<label class="mp-c mp-n"><b>' . esc_html($t) . '</b><span><input type="number" name="mpchat[' . esc_attr($k) . ']" value="' . esc_attr($o[$k]) . '" min="' . (int) $mi . '" max="' . (int) $ma . '"><em>' . esc_html($u) . '</em></span>' . ($d !== '' ? '<small>' . esc_html($d) . '</small>' : '') . '</label>'; }
function mpchat_ra($k, $o, $t, $mi, $ma, $u) { echo '<label class="mp-c mp-r"><b>' . esc_html($t) . ' <output>' . esc_html($o[$k] . $u) . '</output></b><input type="range" name="mpchat[' . esc_attr($k) . ']" value="' . esc_attr($o[$k]) . '" min="' . (int) $mi . '" max="' . (int) $ma . '" data-u="' . esc_attr($u) . '"></label>'; }
function mpchat_op($k, $o, $L, $cl = '') { echo '<div class="mp-op ' . esc_attr($cl) . '" role="radiogroup">'; foreach ($L as $v => $x) echo '<label><input type="radio" name="mpchat[' . esc_attr($k) . ']" value="' . esc_attr($v) . '" ' . checked((string) $o[$k], (string) $v, false) . '><span>' . ($x[2] ?? '') . '<b>' . esc_html($x[0]) . '</b>' . (!empty($x[1]) ? '<small>' . esc_html($x[1]) . '</small>' : '') . '</span></label>'; echo '</div>'; }   // phpcs:ignore WordPress.Security.EscapeOutput
function mpchat_cod($c) { echo '<div class="mp-cod"><code>' . esc_html($c) . '</code><button type="button" class="button" data-copia>Copiar</button></div>'; }
function mpchat_caja($t, $d = '') { echo '<section class="mp-caja"><h3>' . esc_html($t) . '</h3>' . ($d !== '' ? '<p class="mp-d">' . esc_html($d) . '</p>' : ''); }

function mpchat_pagina() {
    if (!current_user_can('manage_options')) return;
    $o = mpchat_opciones(); $im = function ($f) { return esc_url(plugins_url('img/' . $f, MPCHAT_FILE)); }; $panel = esc_url(mpchat_base() . 'panel/?t=prospectos'); $host = (string) (wp_parse_url(home_url())['host'] ?? '');
    $P = array('inicio' => array('Inicio', 'admin-home'), 'apariencia' => array('Apariencia', 'art'), 'mensajes' => array('Mensajes', 'format-chat'), 'programas' => array('Programas', 'screenoptions'), 'cuando' => array('Dónde y cuándo', 'calendar-alt'), 'insertar' => array('Insertar', 'editor-code'), 'herramientas' => array('Herramientas', 'admin-tools'), 'actualizaciones' => array('Actualizaciones', 'update'), 'ayuda' => array('Ayuda', 'editor-help'));
    $A = array('guardado' => array('success', 'Cambios guardados. Ya salen en tu página.'), 'restaurado' => array('success', 'Volviste a los ajustes iniciales.'), 'actualizado' => array('success', 'AcuiBoot quedó en la versión ' . MPCHAT_VER . '. Tus ajustes siguen iguales.'), 'importado' => array('success', 'Ajustes importados.'), 'malarchivo' => array('error', 'Ese archivo no es una copia de ajustes de mp-Chat.'));
    $av = sanitize_key($_GET['aviso'] ?? '');   // phpcs:ignore WordPress.Security.NonceVerification
    $fam = MPCHAT_Familia::yo(); $pie = $fam->creditos_texto(); $logo = esc_url($fam->url('logo-familia-80.png')); $nueva = current_user_can('update_plugins') && $fam->hay_nueva(); ?>
<div class="wrap mp" id="mpchat"><h1 class="screen-reader-text">AcuiBoot</h1><hr class="wp-header-end">
  <header class="mp-cab"><img src="<?php echo $im('cara.png'); // phpcs:ignore ?>" alt="" width="58" height="58"><div><strong>AcuiBoot</strong><span>mp-Chat AcuiSoft · Versión <?php echo esc_html(MPCHAT_VER); ?></span></div>
    <em id="mp-est" class="mp-chip">Revisando la conexión…</em><a class="button mp-bl" href="<?php echo $panel; // phpcs:ignore ?>" target="_blank" rel="noopener">Contestar los chats</a></header>
  <?php if (isset($A[$av])) echo '<div class="notice notice-' . esc_attr($A[$av][0]) . ' is-dismissible"><p>' . esc_html($A[$av][1]) . '</p></div>'; ?>
  <nav class="mp-tab" role="tablist"><?php foreach ($P as $k => $x) echo '<button type="button" role="tab" data-p="' . esc_attr($k) . '"><span class="dashicons dashicons-' . esc_attr($x[1]) . '"></span>' . esc_html($x[0]) . ($k === 'actualizaciones' && $nueva ? ' <span class="agf-globo">1</span>' : '') . '</button>'; ?></nav>
  <div class="mp-cols"><div class="mp-izq">
  <div data-pag="actualizaciones" hidden><?php $fam->tarjeta_actualizaciones(); mpchat_tarjeta(); ?></div>
  <form id="mp-f" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="mpchat_guardar"><input type="hidden" name="pestana" value="inicio"><?php wp_nonce_field('mpchat_guardar'); ?>

  <div data-pag="inicio">
    <?php mpchat_caja('Estado'); mpchat_si('activo', $o, 'Chat encendido en el sitio', 'Apagado, solo sale donde lo insertes: en una página, con un botón o con Elementor.'); ?>
      <div class="mp-est"><div id="mp-con" class="mp-con"><span class="dashicons dashicons-update"></span><div><b>Conexión con AcuiSuite</b><small>Revisando…</small></div></div><button type="button" class="button" id="mp-pru">Probar otra vez</button></div></section>
    <?php mpchat_caja('Primeros pasos'); ?><ol class="mp-pas"><li><b>Revisa la conexión.</b> Arriba debe decir que tu sitio está autorizado.</li><li><b>Dale tu estilo.</b> <a href="#apariencia">Apariencia</a>: botón, tamaño y colores. Lo ves al instante a la derecha.</li><li><b>Escoge qué ofrece.</b> <a href="#programas">Programas</a>: AcuiSoft Fish, AcuiSuite o los dos.</li><li><b>Decide dónde y cuándo sale.</b> <a href="#cuando">Dónde y cuándo</a>: páginas, equipos y horario.</li></ol></section>
    <?php mpchat_caja('Lo que se cambia en AcuiSuite'); ?><p class="mp-d">Las preguntas, las respuestas, los precios y los chats están en un solo lugar para todos tus sitios. Lo que cambies allá llega solo aquí.</p><p class="mp-bts"><a class="button" href="<?php echo $panel; // phpcs:ignore ?>" target="_blank" rel="noopener">Ver chats, registro y respuestas</a></p></section>
  </div>

  <div data-pag="apariencia" hidden>
    <?php mpchat_caja('Botón del chat'); mpchat_op('forma', $o, array('figura' => array('AcuiBoot', 'De cuerpo entero', '<img src="' . $im('acuiboot.png') . '" alt="" style="height:62px">'), 'circulo' => array('Redondo', 'Solo la cara', '<img src="' . $im('cara.png') . '" alt="" style="height:52px;border-radius:50%;border:3px solid #0d58b0;background:#fff">'), 'barra' => array('Con texto', 'Llama más la atención', '<span class="mp-ba"><img src="' . $im('cara.png') . '" alt="">¿Ayuda?</span>')), 'mp-for'); ?>
      <div data-si="forma=barra"><?php mpchat_tx('texto', $o, 'Texto del botón', 'maxlength="40"'); ?></div><?php mpchat_ra('tam', $o, 'Tamaño', 60, 160, ' %'); ?></section>
    <?php mpchat_caja('Lugar'); mpchat_op('pos', $o, array('izq' => array('Abajo a la izquierda'), 'der' => array('Abajo a la derecha'))); ?><div class="mp-2"><?php mpchat_nu('lado', $o, 'Distancia al lado', 0, 200, 'px'); mpchat_nu('abajo', $o, 'Distancia abajo', 0, 300, 'px', 'Súbela si tapa el botón de WhatsApp o una barra.'); ?></div></section>
    <?php mpchat_caja('Colores', 'Escoge una combinación o pon los tuyos. La letra cambia sola a blanco u oscuro para que siempre se lea.'); ?>
      <div class="mp-pal"><?php foreach (array('AcuiSoft' => array('', ''), 'Fish' => array('#0d58b0', '#d40a00'), 'Campo' => array('#0b6b41', '#15803d'), 'Laguna' => array('#0b6b7a', '#0e7490'), 'Atardecer' => array('#9a3412', '#c2410c'), 'Noche' => array('#111827', '#1f4f99')) as $n => $c) echo '<button type="button" data-c="' . esc_attr($c[0]) . '" data-a="' . esc_attr($c[1]) . '"><i style="background:linear-gradient(135deg,' . esc_attr($c[0] ?: '#0a2a5e') . ' 50%,' . esc_attr($c[1] ?: '#0d58b0') . ' 50%)"></i>' . esc_html($n) . '</button>'; ?></div>
      <div class="mp-2"><div class="mp-c"><b>Encabezado</b><input type="text" class="mp-col" name="mpchat[color]" value="<?php echo esc_attr($o['color']); ?>"></div><div class="mp-c"><b>Botones y mensajes</b><input type="text" class="mp-col" name="mpchat[acento]" value="<?php echo esc_attr($o['acento']); ?>"></div></div></section>
  </div>

  <div data-pag="mensajes" hidden>
    <?php mpchat_caja('Saludo', 'Vacíos, usan lo que tengas en AcuiSuite. Llénalos solo si en este sitio quieres decir algo distinto.'); ?><div class="mp-2"><?php mpchat_tx('titulo', $o, 'Nombre del asistente', 'maxlength="40" placeholder="AcuiBoot"'); mpchat_tx('firma', $o, 'Quién firma', 'maxlength="60" placeholder="Equipo AcuiSoft"'); ?></div>
      <label class="mp-c"><b>Saludo</b><textarea name="mpchat[saludo]" rows="3" maxlength="300" placeholder="👋 ¡Hola! Soy AcuiBoot, de la familia AcuiSoft. Produce más, gasta menos."><?php echo esc_textarea($o['saludo']); ?></textarea><small>Con **texto** sale en negrita. Después del saludo, AcuiBoot pregunta: ¿Qué te interesa?</small></label></section>
    <?php mpchat_caja('Globito', 'El mensaje corto que sale al lado del botón, una vez por visita.'); mpchat_si('globo_on', $o, 'Mostrar el globito'); ?><div class="mp-2" data-si="globo_on"><?php mpchat_tx('globo', $o, 'Texto', 'maxlength="60"'); mpchat_nu('globoseg', $o, 'Sale a los', 0, 600, 'segundos'); ?></div></section>
    <?php mpchat_caja('Sonido'); mpchat_si('sonido', $o, 'Sonar cuando un asesor responde', 'Solo si el visitante tiene el chat cerrado o está en otra pestaña.'); ?></section>
  </div>

  <div data-pag="programas" hidden>
    <?php mpchat_caja('¿Qué ofrece AcuiBoot en este sitio?'); mpchat_op('programas', $o, array('' => array('Los dos', 'El visitante escoge', '<span class="mp-ic"><img src="' . $im('prog-acuisoft-fish.png') . '" alt=""><img src="' . $im('prog-acuisuite.png') . '" alt=""></span>'), 'fish' => array('Solo AcuiSoft Fish', 'Control diario de la granja', '<span class="mp-ic"><img src="' . $im('prog-acuisoft-fish.png') . '" alt=""></span>'), 'suite' => array('Solo AcuiSuite', 'Herramientas técnicas', '<span class="mp-ic"><img src="' . $im('prog-acuisuite.png') . '" alt=""></span>')), 'mp-for'); ?></section>
    <div data-si="programas="><?php mpchat_caja('¿Cuál sale primero?'); mpchat_op('primero', $o, array('fish' => array('AcuiSoft Fish', 'Recomendado en acuisoft.com'), 'suite' => array('AcuiSuite', 'Recomendado si hablas a asesores y técnicos'))); mpchat_si('guia', $o, 'Ofrecer «Ayúdame a escoger»', 'Hace dos preguntas y recomienda el plan según la granja.'); ?></section></div>
  </div>

  <div data-pag="cuando" hidden>
    <?php mpchat_caja('Páginas'); mpchat_op('donde', $o, array('todo' => array('Todo el sitio'), 'solo' => array('Solo en las que escoja'), 'menos' => array('En todas, menos las que escoja')), 'mp-3'); ?>
      <div data-si="donde=solo|menos"><input type="search" class="mp-bus" placeholder="Buscar una página o entrada" aria-label="Buscar una página"><div class="mp-lis"><?php
        $L = get_posts(array('post_type' => array_values(array_diff(get_post_types(array('public' => true)), array('attachment', 'elementor_library', 'e-landing-page'))), 'post_status' => 'publish', 'numberposts' => 400, 'orderby' => array('post_type' => 'ASC', 'title' => 'ASC'))); $ya = array();
        foreach ($L as $q) { $ya[] = $q->ID; $t = get_post_type_object($q->post_type); echo '<label><input type="checkbox" name="mpchat[paginas][]" value="' . (int) $q->ID . '" ' . checked(in_array($q->ID, $o['paginas'], true), true, false) . '><span>' . esc_html(get_the_title($q) !== '' ? get_the_title($q) : '(sin título)') . '</span><small>' . esc_html($t ? $t->labels->singular_name : '') . '</small></label>'; }
        foreach (array_diff($o['paginas'], $ya) as $id) echo '<input type="hidden" name="mpchat[paginas][]" value="' . (int) $id . '">';
        if (!$L) echo '<p class="mp-d">Aún no hay páginas publicadas.</p>'; ?></div></div></section>
    <?php mpchat_caja('Visitantes y equipos'); ?><div class="mp-2"><?php mpchat_si('escritorio', $o, 'En computador y tablet'); mpchat_si('movil', $o, 'En celular'); ?></div><?php mpchat_si('registrados', $o, 'También a quienes entraron con su usuario de WordPress', 'Apágalo para que no te salga mientras trabajas en el sitio.'); ?></section>
    <?php mpchat_caja('Momento', 'En 0 sale de una vez. «Abrirse solo» pasa una vez por visita.'); ?><div class="mp-33"><?php mpchat_nu('aparece', $o, 'Mostrar el botón a los', 0, 600, 'segundos'); mpchat_nu('baja', $o, 'O al bajar por la página', 0, 100, '%'); mpchat_nu('abre', $o, 'Abrirse solo a los', 0, 3600, 'segundos'); ?></div></section>
    <?php mpchat_caja('Horario de los asesores', 'AcuiBoot puede contestar a toda hora. El horario es de las personas que atienden. Hora del sitio: ' . wp_date('g:i a') . ' (' . wp_timezone_string() . ').'); mpchat_si('horario', $o, 'Usar un horario de atención'); ?>
      <div data-si="horario"><div class="mp-dia"><?php foreach (array(1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom') as $n => $t) echo '<label><input type="checkbox" name="mpchat[dias][]" value="' . (int) $n . '" ' . checked(in_array($n, array_map('intval', $o['dias']), true), true, false) . '><span>' . esc_html($t) . '</span></label>'; ?></div>
      <div class="mp-2"><label class="mp-c"><b>Desde</b><input type="time" name="mpchat[desde]" value="<?php echo esc_attr($o['desde']); ?>"></label><label class="mp-c"><b>Hasta</b><input type="time" name="mpchat[hasta]" value="<?php echo esc_attr($o['hasta']); ?>"></label></div><p class="mp-st">Fuera de ese horario</p>
      <?php mpchat_op('fuera', $o, array('aviso' => array('Contesta AcuiBoot', 'Si piden un asesor, avisa y pide el correo'), 'ocultar' => array('No mostrar el chat'))); ?><div data-si="fuera=aviso"><?php mpchat_tx('fueratxt', $o, 'Mensaje cuando piden un asesor', 'maxlength="200" placeholder="En este momento no hay asesores. Déjanos tu pregunta y te respondemos a tu correo."'); ?></div></div></section>
  </div>

  <div data-pag="insertar" hidden>
    <?php mpchat_caja('Dentro de una página', 'Muestra el chat abierto, como parte de la página. Pégalo en un bloque de Código corto.'); ?><div class="mp-2"><label class="mp-c"><b>Qué insertar</b><select id="mp-gm"><option value="caja">El chat abierto</option><option value="boton">Un botón que abre el chat</option></select></label><label class="mp-c"><b>Programa</b><select id="mp-gp"><option value="">Que el visitante escoja</option><option value="fish">AcuiSoft Fish</option><option value="suite">AcuiSuite</option></select></label>
      <label class="mp-c" data-g="caja"><b>Alto en px</b><input type="number" id="mp-ga" value="560" min="380" max="900" step="10"></label><label class="mp-c" data-g="boton" hidden><b>Texto del botón</b><input type="text" id="mp-gt" maxlength="60" value="Chatea con nosotros"></label></div><div id="mp-gen"><?php mpchat_cod('[mp_chat]'); ?></div></section>
    <?php mpchat_caja('Desde un menú o un botón que ya tienes', 'Pon una de estas direcciones como enlace. Al tocarlo se abre el chat.'); mpchat_cod('#acuiboot'); mpchat_cod('#acuiboot-fish'); mpchat_cod('#acuiboot-suite'); ?><p class="mp-d">La primera abre el chat normal; las otras dos entran directo a AcuiSoft Fish o a AcuiSuite. Funcionan en las páginas donde sale el chat.</p></section>
    <?php mpchat_caja('Con Elementor o con bloques'); ?><p class="mp-d"><b>Elementor:</b> busca <b>AcuiBoot</b> en los widgets y arrástralo.<br><b>Editor de WordPress:</b> toca <b>+</b> y busca el bloque <b>AcuiBoot</b>.</p></section>
  </div>

  <div data-pag="herramientas" hidden>
    <?php mpchat_caja('Avanzado'); mpchat_tx('src', $o, 'Dirección del chat', 'class="code"', 'No la cambies, salvo que AcuiSuite pase a otra dirección.'); mpchat_si('borrar', $o, 'Borrar los ajustes si elimino el plugin', 'Los chats no se borran: están en AcuiSuite.'); ?></section>
  </div>
  <div class="mp-gua"><span id="mp-sin" hidden>Tienes cambios sin guardar</span><button class="button button-primary button-hero" type="submit">Guardar cambios</button></div>
  </form>

  <div data-pag="herramientas" hidden>
    <?php mpchat_caja('Copia de los ajustes', 'Sirve para poner los mismos ajustes en otro de tus sitios. No lleva claves ni chats.'); ?><div class="mp-bts"><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="mpchat_exportar"><?php wp_nonce_field('mpchat_exportar'); ?><button class="button">Descargar ajustes</button></form>
      <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="mpchat_importar"><?php wp_nonce_field('mpchat_importar'); ?><label class="button">Importar ajustes<input type="file" name="archivo" accept=".json,application/json" hidden onchange="this.form.submit()"></label></form>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('¿Volver a los ajustes iniciales? Se pierden los de este sitio.')"><input type="hidden" name="action" value="mpchat_restaurar"><?php wp_nonce_field('mpchat_restaurar'); ?><button class="button mp-rojo">Volver a los iniciales</button></form></div></section>
    <?php mpchat_caja('Datos para soporte', 'Si algo falla, copia esto y envíaselo a quien te da soporte.'); ?><textarea id="mp-inf" class="code" rows="7" readonly><?php echo esc_textarea('mp-Chat: ' . MPCHAT_VER . "\nAcuiSuite: revisando\nSitio: " . $host . "\nWordPress: " . get_bloginfo('version') . "\nPHP: " . PHP_VERSION . "\nTema: " . wp_get_theme()->get('Name') . "\nElementor: " . (defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : 'no')); ?></textarea><p><button type="button" class="button" id="mp-cinf">Copiar</button></p></section>
  </div>

  <div data-pag="ayuda" hidden><?php mpchat_caja('Preguntas frecuentes'); foreach (array(
      'No veo el chat en mi página' => 'Revisa que esté encendido en Inicio y que la página no esté excluida en Dónde y cuándo. Si entraste como administrador, mira que esté encendido para quienes entraron con su usuario.',
      'Dice que el sitio no está autorizado' => 'En AcuiSuite entra a Panel › AcuiBoot › Ajustes y agrega ' . $host . ' en Páginas donde puede funcionar.',
      'Cambié una respuesta o un precio y no sale' => 'Llega solo en menos de una hora. Para verlo ya, recarga la página con Ctrl + F5.',
      '¿Cómo actualizo AcuiBoot?' => 'Las versiones nuevas se detectan solas. En Actualizaciones pulsa «Actualizar a la versión…» o activa «Actualizar automáticamente». También puedes subir ahí el zip de la versión nueva. No tienes que desactivar ni borrar nada.',
      'Tapa el botón de WhatsApp' => 'En Apariencia ponlo al otro lado o aumenta la distancia abajo.',
      '¿Dónde contesto los chats?' => 'En AcuiSuite: Panel › AcuiBoot, o tocando a AcuiBoot en la página de inicio. Ahí activas también los avisos del celular.',
      '¿Qué datos guarda el plugin?' => 'Solo estos ajustes. Los chats se guardan en AcuiSuite. En Ajustes › Privacidad de WordPress tienes un texto sugerido para tu política.') as $q => $r) echo '<details><summary>' . esc_html($q) . '</summary><p>' . esc_html($r) . '</p></details>'; ?></section>
    <?php mpchat_caja('Créditos'); ?><div class="mp-cre"><img src="<?php echo $logo; // phpcs:ignore ?>" alt="Agroindustriales de la Guajira" width="54" height="54" style="object-fit:contain"><div><b>AcuiBoot <?php echo esc_html(MPCHAT_VER); ?> · mp-Chat AcuiSoft</b><p><?php echo esc_html($pie); ?></p></div></div></section></div>
  </div>

  <aside class="mp-vis"><div class="mp-vc"><b>Vista previa</b><div class="mp-seg" data-v="eq"><button type="button" data-x="pc" aria-pressed="false">Computador</button><button type="button" data-x="cel" aria-pressed="false">Celular</button></div><div class="mp-seg" data-v="ab"><button type="button" data-x="0" aria-pressed="false">Cerrado</button><button type="button" data-x="1" aria-pressed="false">Abierto</button></div></div><div class="mp-mar"><div class="mp-tel"><div class="mp-hor"><b>9:41</b><i class="mp-cam"></i><span><svg viewBox="0 0 18 14" width="18" height="14"><path fill="currentColor" d="M1 10h3v4H1zM6 7h3v7H6zM11 4h3v10h-3zM15.500 0h2.500v14h-2.500z"/></svg><em></em></span></div><div class="mp-dir"><span><?php echo esc_html($host); ?></span></div><iframe title="Vista previa del chat" id="mp-if"></iframe><div class="mp-ges"><i></i></div></div></div><small id="mp-mod"></small></aside>
  </div>
  <footer class="mp-pie"><img src="<?php echo $logo; // phpcs:ignore ?>" alt="" width="28" height="28" style="object-fit:contain"><span><?php echo esc_html($pie); ?> · Versión <?php echo esc_html(MPCHAT_VER); ?></span></footer>
</div><?php
}
