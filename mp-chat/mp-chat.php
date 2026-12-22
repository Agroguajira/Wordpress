<?php
/**
 * Plugin Name:       mp-Chat AcuiSoft
 * Description:       AcuiBoot, el asistente de chat de AcuiSoft Fish y AcuiSuite. Contesta preguntas, recomienda planes y le avisa a un asesor. Con panel de apariencia, mensajes, horario, páginas y vista previa. Funciona en todo el sitio, con Elementor, bloques y códigos cortos.
 * Version:           2.3.3
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Agroindustriales de la Guajira
 * Author URI:        https://agroindustrialesdelaguajira.com/
 * Plugin URI:        https://github.com/Agroguajira/wordpress
 * License:           GPL-2.0-or-later
 * Text Domain:       mp-chat
 * Update URI:        https://github.com/Agroguajira/wordpress
 *
 * © mp-Chat AcuiSoft · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */
if (!defined('ABSPATH')) exit;

define('MPCHAT_VER', '2.3.3');   // AcuiBoot (comun/chat.js) 2.3.1; la 2.3.2 y la 2.3.3 solo cambian el plugin
define('MPCHAT_SRC', 'https://acuisuite.agroguajira.com/comun/chat.js');
define('MPCHAT_FILE', __FILE__);
define('MPCHAT_CREDITOS', 'Desarrollado por Agroindustriales de la Guajira');

require_once __DIR__ . '/inc/opciones.php';
require_once __DIR__ . '/inc/sitio.php';
/* créditos y actualizaciones desde GitHub (familia Agroindustriales de la Guajira) */
require_once __DIR__ . '/includes/familia.php';
MPCHAT_Familia::iniciar(array(
    'archivo'     => MPCHAT_FILE,
    'version'     => MPCHAT_VER,
    'nombre'      => 'mp-Chat AcuiSoft',
    'zip'         => 'mp-chat-acuisoft',
    'pagina'      => 'mp-chat',
    'panel'       => false,   // AcuiBoot tiene su propio panel en pestañas
    'enlaces'     => false,
    'descripcion' => 'AcuiBoot, el asistente de chat de AcuiSoft Fish y AcuiSuite, para WordPress.',
));
if (is_admin()) { require_once __DIR__ . '/inc/panel.php'; require_once __DIR__ . '/inc/actualizar.php'; }

register_uninstall_hook(__FILE__, 'mpchat_borrar');
function mpchat_borrar() { $o = (array) get_option('mpchat', array()); delete_option('mpchat_ver'); delete_metadata('user', 0, 'mpchat_vista', '', true); if (!empty($o['borrar'])) delete_option('mpchat'); }
