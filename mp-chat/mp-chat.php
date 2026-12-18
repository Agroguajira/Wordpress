<?php
/**
 * Plugin Name:       mp-Chat AcuiSoft
 * Description:       AcuiBoot, el asistente de chat de AcuiSoft Fish y AcuiSuite. Contesta preguntas, recomienda planes y le avisa a un asesor. Con panel de apariencia, mensajes, horario, páginas y vista previa. Funciona en todo el sitio, con Elementor, bloques y códigos cortos.
 * Version:           2.3.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Agroindustriales de la Guajira
 * License:           GPL-2.0-or-later
 * Text Domain:       mp-chat
 */
if (!defined('ABSPATH')) exit;

define('MPCHAT_VER', '2.3.1');   // la misma versión de AcuiBoot (comun/chat.js)
define('MPCHAT_SRC', 'https://acuisuite.agroguajira.com/comun/chat.js');
define('MPCHAT_FILE', __FILE__);
define('MPCHAT_CREDITOS', 'Desarrollado por Agroindustriales de la Guajira');

require_once __DIR__ . '/inc/opciones.php';
require_once __DIR__ . '/inc/sitio.php';
if (is_admin()) { require_once __DIR__ . '/inc/panel.php'; require_once __DIR__ . '/inc/actualizar.php'; }

register_uninstall_hook(__FILE__, 'mpchat_borrar');
function mpchat_borrar() { $o = (array) get_option('mpchat', array()); delete_option('mpchat_ver'); delete_metadata('user', 0, 'mpchat_vista', '', true); if (!empty($o['borrar'])) delete_option('mpchat'); }
