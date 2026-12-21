<?php
/*
 * AcuiSuite · Servidor (PHP + MySQL)
 * Cuentas por granja, usuarios con niveles de acceso, y los datos de AcuiVisita
 * (clientes, granjas, informes, fotos, firmas y PDF) separados por cuenta.
 *
 * Niveles:
 *   Dueño de la plataforma (usuario "admin" de config.php): crea y desactiva cuentas, ve todo.
 *   Super usuario: maneja todos los usuarios y el nombre de su cuenta.
 *   Administrador: crea y edita operadores; puede borrar clientes y granjas.
 *   Operador: usa las herramientas; crea y edita clientes, granjas e informes.
 *
 * No hace falta editar este archivo: los datos van en config.php.
 */
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');

const AV_VERSION = '1.5.110';
const SUITE_COOKIE = 'acuisuite';
const ESQUEMA = 'v18';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

function out(array $o): void {
    header('Content-Type: application/json; charset=utf-8');
    $j = (string)json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // las respuestas grandes (todos los informes) viajan comprimidas: con señal lenta llegan mucho antes
    if (strlen($j) > 4096 && !headers_sent() && function_exists('gzencode') && !ini_get('zlib.output_compression') && stripos((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') !== false && ob_get_length() < 1) {
        $z = gzencode($j, 5); if ($z !== false) { header('Content-Encoding: gzip'); header('Vary: Accept-Encoding'); header('Content-Length: ' . strlen($z)); $j = $z; }
    }
    echo $j;
    exit;
}
class Falla extends Exception {}

/* ---------- configuración ---------- */
$CFG = @include __DIR__ . '/config.php';
if (!is_array($CFG)) {
    $nuevo = is_file(__DIR__ . '/config-nuevo.php');
    $msg = $nuevo ? 'Falta config.php. En la carpeta api, cambia el nombre de config-nuevo.php a config.php y escribe ahí los datos de tu base de datos.' : 'Falta el archivo config.php en la carpeta api.';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { pagina($msg, false); }
    out(['ok' => false, 'error' => $msg]);
}
$P = preg_replace('/[^a-z0-9_]/i', '', (string)($CFG['prefijo'] ?? 'av_'));
$DIR = rtrim((string)($CFG['carpeta_archivos'] ?? (__DIR__ . '/archivos')), '/');
$CLAVE = (string)($CFG['clave_admin'] ?? '');
$CLAVE_OK = strlen($CLAVE) >= 8 && $CLAVE !== 'CAMBIA-ESTA-CLAVE';
require_once __DIR__ . '/correo.php';
require_once __DIR__ . '/prueba.php';
require_once __DIR__ . '/clave.php';
require_once __DIR__ . '/juntos.php';
require_once __DIR__ . '/planes.php';
require_once __DIR__ . '/fish.php';
require_once __DIR__ . '/granjas.php';
require_once __DIR__ . '/chat.php';
require_once __DIR__ . '/bot.php';
require_once __DIR__ . '/chatact.php';
require_once __DIR__ . '/telegram.php';
require_once __DIR__ . '/recordar.php';
require_once __DIR__ . '/mapa.php';
require_once __DIR__ . '/actualizar.php';

function db(): PDO {
    static $pdo = null;
    global $CFG, $DIR, $P;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO(
            'mysql:host=' . ($CFG['db_servidor'] ?? 'localhost') . ';dbname=' . ($CFG['db_nombre'] ?? '') . ';charset=utf8mb4',
            (string)($CFG['db_usuario'] ?? ''), (string)($CFG['db_clave'] ?? ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');   // igual que las tablas: hay hostings que traen otro cotejamiento y fallan al comparar textos
    } catch (Throwable $e) {
        throw new Falla('No se pudo conectar con la base de datos. Revisa el nombre, el usuario y la clave en config.php.');
    }
    if (!is_file(marcaTablas())) tablasAlDia($pdo);
    return $pdo;
}
/* La marca lleva la huella de los archivos que crean las tablas: si alguien entra mientras se está subiendo una actualización
   (unos archivos nuevos y otros viejos), al terminar la subida las tablas se revisan otra vez y no queda faltando ninguna columna. */
function marcaTablas(): string {
    global $DIR, $P; static $h = null;
    if ($h === null) { $h = ''; foreach (['index', 'chat', 'telegram', 'planes', 'juntos'] as $f) $h .= (int)@filesize(__DIR__ . "/$f.php") . '.'; $h = hash('crc32b', $h); }
    return $DIR . '/.tablas-' . $P . ESQUEMA . '-' . $h;
}
function tablasAlDia(PDO $db): void { global $DIR, $P; crearTablas($db); if (!is_dir($DIR)) return; foreach (glob($DIR . '/.tablas-' . $P . 'v*') ?: [] as $f) @unlink($f); @file_put_contents(marcaTablas(), ahora()); }
/* errores de la base que se arreglan solos: falta una tabla o una columna, o fue una falla de un momento */
function bdOtraVez(Throwable $e): bool {
    if (!$e instanceof PDOException) return false; $c = (int)($e->errorInfo[1] ?? 0);
    if (in_array($c, [1054, 1146, 1366, 1267, 3988], true)) { try { tablasAlDia(db()); return true; } catch (Throwable $x) { error_log('AcuiSuite tablas: ' . $x->getMessage()); return false; } }
    return in_array($c, [1020, 1205, 1213, 1615, 2006, 2013], true);
}

function columnas(PDO $db, string $tabla): array {
    $c = [];
    foreach ($db->query("SHOW COLUMNS FROM `$tabla`") as $r) $c[$r['Field']] = $r;
    return $c;
}

function crearTablas(PDO $db): void {
    global $P, $CFG;
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}cuentas (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(120) NOT NULL DEFAULT '',
        correo VARCHAR(120) NOT NULL DEFAULT '',
        activo TINYINT(1) NOT NULL DEFAULT 1,
        nota VARCHAR(255) NOT NULL DEFAULT '',
        creado DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}datos (
        cuenta_id INT NOT NULL DEFAULT 1,
        id VARCHAR(100) NOT NULL,
        tipo VARCHAR(20) NOT NULL DEFAULT '',
        upd BIGINT NOT NULL DEFAULT 0,
        borrado TINYINT(1) NOT NULL DEFAULT 0,
        seq BIGINT NOT NULL DEFAULT 0,
        json MEDIUMTEXT NULL,
        autor VARCHAR(120) NOT NULL DEFAULT '',
        cambiado DATETIME NULL,
        PRIMARY KEY (cuenta_id, id), KEY seq (seq), KEY tipo (tipo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}usuarios (
        usuario VARCHAR(120) NOT NULL PRIMARY KEY,
        cuenta_id INT NOT NULL DEFAULT 1,
        nombre VARCHAR(80) NOT NULL DEFAULT '',
        correo VARCHAR(120) NOT NULL DEFAULT '',
        cargo VARCHAR(80) NOT NULL DEFAULT '',
        rol VARCHAR(10) NOT NULL DEFAULT 'operador',
        activo TINYINT(1) NOT NULL DEFAULT 1,
        firma VARCHAR(100) NOT NULL DEFAULT '',
        hash VARCHAR(255) NOT NULL DEFAULT '',
        creado DATETIME NULL,
        KEY cuenta (cuenta_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}sesiones (
        token CHAR(64) NOT NULL PRIMARY KEY,
        usuario VARCHAR(120) NOT NULL,
        creado DATETIME NOT NULL,
        usado DATETIME NOT NULL,
        KEY usuario (usuario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}meta (
        k VARCHAR(120) NOT NULL PRIMARY KEY,
        v MEDIUMTEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}sugerencias (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        cuenta_id INT NOT NULL DEFAULT 1,
        usuario VARCHAR(120) NOT NULL DEFAULT '',
        nombre VARCHAR(80) NOT NULL DEFAULT '',
        tipo VARCHAR(20) NOT NULL DEFAULT 'mejora',
        herramienta VARCHAR(60) NOT NULL DEFAULT '',
        texto TEXT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'nueva',
        nota VARCHAR(255) NOT NULL DEFAULT '',
        version VARCHAR(20) NOT NULL DEFAULT '',
        creado DATETIME NULL,
        visto TINYINT(1) NOT NULL DEFAULT 1,
        KEY estado (estado)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // registro de actividades: quién creó, cambió o borró qué y cuándo (para el Panel)
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}actividad (
        id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        cuenta_id INT NOT NULL DEFAULT 1,
        usuario VARCHAR(120) NOT NULL DEFAULT '',
        nombre VARCHAR(80) NOT NULL DEFAULT '',
        accion VARCHAR(20) NOT NULL DEFAULT '',
        tipo VARCHAR(20) NOT NULL DEFAULT '',
        ref VARCHAR(120) NOT NULL DEFAULT '',
        detalle VARCHAR(255) NOT NULL DEFAULT '',
        ip VARCHAR(64) NOT NULL DEFAULT '',
        fecha DATETIME NOT NULL,
        KEY cf (cuenta_id, fecha),
        KEY rf (ref, usuario, fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // 1.5.57: mensajes dentro de la aplicación (una fila por destinatario; "lote" une los del mismo envío)
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}mensajes (
        id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        lote CHAR(16) NOT NULL,
        de VARCHAR(120) NOT NULL DEFAULT '',
        de_nombre VARCHAR(80) NOT NULL DEFAULT '',
        para VARCHAR(120) NOT NULL DEFAULT '',
        para_nombre VARCHAR(80) NOT NULL DEFAULT '',
        asunto VARCHAR(150) NOT NULL DEFAULT '',
        texto TEXT NULL,
        creado DATETIME NOT NULL,
        leido DATETIME NULL DEFAULT NULL,
        KEY para (para, leido),
        KEY lote (lote),
        KEY de (de)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // 1.5.60: equipos que reciben los avisos (navegador con Web Push, o la app de Android)
    // 1.5.60: quien recibe un mensaje lo puede quitar de su campana (quien lo envió lo sigue viendo en Mensajes enviados)
    if (!isset(columnas($db, "{$P}mensajes")['quitado'])) $db->exec("ALTER TABLE {$P}mensajes ADD COLUMN quitado TINYINT(1) NOT NULL DEFAULT 0");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}avisos (
        id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(120) NOT NULL,
        tipo VARCHAR(10) NOT NULL DEFAULT 'web',
        hash CHAR(64) NOT NULL,
        destino TEXT NULL,
        p256dh VARCHAR(120) NOT NULL DEFAULT '',
        auth VARCHAR(40) NOT NULL DEFAULT '',
        equipo VARCHAR(80) NOT NULL DEFAULT '',
        creado DATETIME NOT NULL,
        usado DATETIME NOT NULL,
        UNIQUE KEY hash (hash),
        KEY usuario (usuario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}intentos (
        ip VARCHAR(64) NOT NULL,
        t DATETIME NOT NULL,
        KEY ip (ip, t)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // ---- actualización desde la versión 1.0 / 1.1 (una cuenta, sin niveles) ----
    $c = columnas($db, "{$P}datos");
    if (!isset($c['cuenta_id'])) {
        $db->exec("ALTER TABLE {$P}datos ADD COLUMN cuenta_id INT NOT NULL DEFAULT 1 FIRST, DROP PRIMARY KEY, ADD PRIMARY KEY (cuenta_id, id), MODIFY autor VARCHAR(120) NOT NULL DEFAULT ''");
    }
    $c = columnas($db, "{$P}usuarios");
    if (!isset($c['cuenta_id'])) $db->exec("ALTER TABLE {$P}usuarios ADD COLUMN cuenta_id INT NOT NULL DEFAULT 1 AFTER usuario, ADD KEY cuenta (cuenta_id)");
    if (!isset($c['correo'])) $db->exec("ALTER TABLE {$P}usuarios ADD COLUMN correo VARCHAR(120) NOT NULL DEFAULT '' AFTER nombre");
    if (stripos((string)($c['usuario']['Type'] ?? ''), '(120)') === false) $db->exec("ALTER TABLE {$P}usuarios MODIFY usuario VARCHAR(120) NOT NULL");
    $c = columnas($db, "{$P}sesiones");
    if (stripos((string)($c['usuario']['Type'] ?? ''), '(120)') === false) $db->exec("ALTER TABLE {$P}sesiones MODIFY usuario VARCHAR(120) NOT NULL");
    $c = columnas($db, "{$P}meta");
    if (stripos((string)($c['k']['Type'] ?? ''), '(120)') === false) $db->exec("ALTER TABLE {$P}meta MODIFY k VARCHAR(120) NOT NULL");
    $c = columnas($db, "{$P}sugerencias");
    if (!isset($c['visto'])) $db->exec("ALTER TABLE {$P}sugerencias ADD COLUMN visto TINYINT(1) NOT NULL DEFAULT 1");
    // accesos de demostración: la cuenta vence en esa fecha (NULL = cuenta normal, no vence)
    $c = columnas($db, "{$P}cuentas");
    if (!isset($c['vence'])) $db->exec("ALTER TABLE {$P}cuentas ADD COLUMN vence DATETIME NULL DEFAULT NULL AFTER nota");
    // plan de la cuenta (vacío = sin plan, estandar = 6 estanques, premium = 12, honoraria = colaborador sin costo) + estanques adicionales y la finca
    if (!isset($c['plan'])) $db->exec("ALTER TABLE {$P}cuentas ADD COLUMN plan VARCHAR(20) NOT NULL DEFAULT '' AFTER vence, ADD COLUMN extra INT NOT NULL DEFAULT 0 AFTER plan, ADD COLUMN finca VARCHAR(120) NOT NULL DEFAULT '' AFTER extra");
    // 1.5.56: datos extra de la cuenta (cliente, tipo de entidad, teléfono, WhatsApp, NIT…) y del usuario (profesión, WhatsApp, foto)
    $c = columnas($db, "{$P}cuentas");
    if (!isset($c['datos'])) $db->exec("ALTER TABLE {$P}cuentas ADD COLUMN datos MEDIUMTEXT NULL");
    // 1.5.62: cuenta en la papelera (se puede recuperar durante 30 días)
    if (!isset($c['borrada'])) $db->exec("ALTER TABLE {$P}cuentas ADD COLUMN borrada DATETIME NULL DEFAULT NULL");
    $c = columnas($db, "{$P}usuarios");
    if (!isset($c['datos'])) $db->exec("ALTER TABLE {$P}usuarios ADD COLUMN datos MEDIUMTEXT NULL");
    // 1.5.74: varias personas en el mismo presupuesto
    jnTablas($db);
    // 1.5.81: planes con fecha y chat con interesados
    planesTablas($db); chatTablas($db);
    // la cuenta 1 es la del dueño de la plataforma
    // 1.5.69: en las cuentas de clientes «Super usuario» y «Administrador» son un solo nivel, Administrador
    $db->exec("UPDATE {$P}usuarios SET rol='super' WHERE rol='admin' AND cuenta_id<>1");
    if (!(int)$db->query("SELECT COUNT(*) FROM {$P}cuentas WHERE id=1")->fetchColumn()) {
        $db->prepare("INSERT INTO {$P}cuentas (id,nombre,activo,creado) VALUES (1,?,1,?)")->execute([(string)($CFG['nombre_cuenta_principal'] ?? 'Agroguajira'), ahora()]);
    }
}

function meta(string $k, ?string $def = null): ?string {
    global $P;
    $s = db()->prepare("SELECT v FROM {$P}meta WHERE k=?");
    $s->execute([$k]);
    $v = $s->fetchColumn();
    return $v === false ? $def : (string)$v;
}
function setMeta(string $k, string $v): void {
    global $P;
    db()->prepare("INSERT INTO {$P}meta (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)")->execute([$k, $v]);
}

/* ---------- página de estado (al abrir /api/ en el navegador) ---------- */
function pagina(string $msg, bool $ok): void {
    header('Content-Type: text/html; charset=utf-8');
    $c = $ok ? '#1e9a4a' : '#d23a2f';
    echo '<!DOCTYPE html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>AcuiSuite · servidor</title><body style="font-family:system-ui,sans-serif;max-width:560px;margin:40px auto;padding:0 16px;color:#13283a">'
       . '<h2>AcuiSuite · servidor ' . AV_VERSION . '</h2><p style="padding:14px;border-radius:10px;background:' . ($ok ? '#e3f6e9' : '#fde8e6') . ';color:' . $c . ';font-weight:600">'
       . $msg . '</p></body></html>';
    exit;
}

if (isset($_GET['baja'])) { try { recBaja((string)$_GET['baja']); } catch (Throwable $e) { http_response_code(503); exit('No se pudo en este momento. Inténtalo más tarde.'); } }   // enlace «No quiero recibir más» de los recordatorios
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    try {
        db();
        if (!$CLAVE_OK) pagina('La base de datos está conectada, pero falta cambiar la clave_admin en config.php (mínimo 8 caracteres, distinta de CAMBIA-ESTA-CLAVE).', false);
        if (!is_dir($DIR)) @mkdir($DIR, 0755, true);
        if (!is_writable($DIR)) pagina('La base de datos está conectada, pero la carpeta api/archivos no permite guardar archivos. Dale permisos 755.', false);
        pagina('✓ Todo listo. La base de datos está conectada y AcuiSuite ya puede guardar en este servidor.', true);
    } catch (Throwable $e) {
        pagina(htmlspecialchars($e instanceof Falla ? $e->getMessage() : 'Error del servidor: ' . $e->getMessage()), false);
    }
}

/* ---------- utilidades ---------- */
function ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64); }
function ahora(): string { return gmdate('Y-m-d H:i:s'); }
function idSeguro(string $id): string {
    if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $id)) throw new Falla('Identificador inválido');
    return $id;
}
function nombreSeguro(string $s, int $max): string {
    $s = preg_replace('/[\\\\\/:*?"<>|\x00-\x1f]+/u', ' ', $s);
    $s = trim(preg_replace('/\s+/u', ' ', $s), " .");
    return mb_substr($s, 0, $max);
}
/* Carpeta de archivos de cada cuenta (la cuenta 1 conserva las carpetas de la versión 1.0) */
function carpeta(int $cuenta, string $sub): string {
    global $DIR;
    $d = $DIR . '/' . ($cuenta === 1 ? '' : 'c' . $cuenta . '/') . $sub;
    if (!is_dir($d) && !@mkdir($d, 0755, true)) throw new Falla('No se pudo crear la carpeta de archivos en el servidor (revisa permisos de api/archivos)');
    return $d;
}
function urlSuite(): string {
    $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $dir = rtrim(str_replace('\\', '/', dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/api/index.php')))), '/');
    return ($https ? 'https://' : 'http://') . servidor() . $dir . '/';
}
/* contraseñas: mínimo 8 caracteres, con letras y números, y que no sean de las más usadas */
function claveSegura(string $c): void {
    $comunes = ['12345678','123456789','1234567890','password','contraseña','contrasena','qwerty123','abc12345','acuisuite','acuisoft','11111111','00000000','12341234','password1','admin123','tilapia1','cachama1'];
    if (mb_strlen($c) < 8) throw new Falla('La contraseña debe tener al menos 8 caracteres');
    if (!preg_match('/\pL/u', $c) || !preg_match('/\d/', $c)) throw new Falla('La contraseña debe tener letras y números');
    if (in_array(mb_strtolower($c), $comunes, true) || preg_match('/^(.)\1+$/u', $c)) throw new Falla('Esa contraseña es muy fácil de adivinar. Usa otra');
}
function servidor(): string { return preg_replace('/[^a-z0-9.:-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'tu servidor')) ?: 'tu servidor'; }
function claveAzar(): string {
    $a = 'abcdefghjkmnpqrstuvwxyz'; $n = '23456789';
    $s = '';
    for ($i = 0; $i < 4; $i++) $s .= $a[random_int(0, strlen($a) - 1)];
    for ($i = 0; $i < 4; $i++) $s .= $n[random_int(0, strlen($n) - 1)];
    return ucfirst($s);
}
function correoValido(string $c): bool { return $c === '' || (bool)filter_var($c, FILTER_VALIDATE_EMAIL); }
const ROLES = ['super' => 'Super usuario', 'admin' => 'Administrador', 'operador' => 'Operador', 'tecnico' => 'Técnico', 'empleado' => 'Empleado', 'ventas' => 'Asesor de ventas'];
/* 1.5.69: en las cuentas de clientes los niveles son Administrador (por dentro 'super'), Operador, Técnico y Empleado.
   El administrador tiene acceso total a su cuenta: crea la granja y los estanques, edita y borra. Los demás crean informes y editan los suyos */
function basico(string $rol): bool { return $rol !== 'super' && $rol !== 'admin'; }
function nivelTxt(string $rol, int $cuenta): string { return $cuenta !== 1 && $rol === 'super' ? 'Administrador' : (ROLES[$rol] ?? 'Operador'); }
/* 1.5.71: el técnico no ve presupuestos; el empleado solo anota muestreos de agua y ve los suyos */
function tipoPermitido(array $yo, string $tipo, bool $escribe): bool {
    $r = (int)($yo['cuenta'] ?? 1) === 1 ? '' : (string)($yo['rol'] ?? '');
    if ($r === 'tecnico') return $tipo !== 'presupuesto' && $tipo !== 'precategorias';
    if ($r === 'empleado') return in_array($tipo, $escribe ? ['agua', 'granja'] : ['agua', 'granja', 'cliente', 'aguarangos'], true);
    return true;
}
/* quién tomó el muestreo: lo dice el registro; en los de antes, quien lo guardó */
function autorAgua(string $json, string $columna): string { $o = json_decode($json, true); return (string)((is_array($o) ? ($o['au'] ?? '') : '') ?: $columna); }
function cuantosEst($t): int { $t = trim((string)$t); return $t === '' ? 0 : (ctype_digit($t) ? min(500, (int)$t) : count(array_filter(array_map('trim', preg_split('/[,;\n]+/', $t) ?: [])))); }

/* ---------- cuentas ---------- */
function cuenta(int $id): ?array {
    global $P;
    $s = db()->prepare("SELECT * FROM {$P}cuentas WHERE id=?");
    $s->execute([$id]);
    $r = $s->fetch();
    return $r ?: null;
}
const DATOS_CUENTA = ['cliente' => 80, 'tipo' => 30, 'entidad' => 120, 'tipoDoc' => 40, 'zona' => 160, 'lat' => 20, 'lon' => 20, 'origen' => 100, 'telefono' => 30, 'whatsapp' => 30, 'nit' => 40, 'municipio' => 80, 'departamento' => 80, 'pais' => 60, 'direccion' => 160];
const DATOS_USUARIO = ['profesion' => 80, 'whatsapp' => 30, 'telefono' => 30];
/* 1.5.57: el cargo y la profesión son solo del equipo de trabajo (la cuenta principal). En las cuentas de clientes no se muestran ni se cambian. */
function conCargo(int $cuenta): bool { return $cuenta === 1; }
function sinCargo(int $cuenta, array $n): array { if (!conCargo($cuenta)) unset($n['cargo'], $n['profesion']); return $n; }
function leerDatos($json): array { $d = json_decode((string)($json ?? ''), true); return is_array($d) ? $d : []; }
/* mezcla los campos permitidos que llegan en $n con los que ya había */
function mezclarDatos(array $antes, array $n, array $campos): array {
    foreach ($campos as $k => $max) if (array_key_exists($k, $n)) $antes[$k] = $k === 'lat' || $k === 'lon' ? coord((string)$n[$k], $k === 'lat' ? 90 : 180) : trim(mb_substr((string)$n[$k], 0, $max));
    return $antes;
}
/* coordenada en grados decimales; si no es un número válido queda vacía */
function coord(string $v, int $max): string { $v = str_replace(',', '.', trim($v)); return is_numeric($v) && abs((float)$v) <= $max ? rtrim(rtrim(number_format((float)$v, 6, '.', ''), '0'), '.') : ''; }
/* 1.5.60: pone las coordenadas y la dirección rural de la ficha en la granja; solo si estaban vacías o eran las de la ficha anterior (no pisa lo que se corrigió en Visita) */
function ubicarGranja(array $g, array $d, array $antes = []): array {
    $va = trim((string)($g['lat'] ?? '')); $vo = trim((string)($g['lon'] ?? ''));
    $mio = ($va === '' && $vo === '') || (($antes['lat'] ?? '') !== '' && $va === $antes['lat'] && $vo === (string)($antes['lon'] ?? ''));
    if ($mio && ($d['lat'] ?? '') !== '' && ($d['lon'] ?? '') !== '') { $g['lat'] = $d['lat']; $g['lon'] = $d['lon']; }
    $z = (string)($d['zona'] ?? ''); if (in_array(mb_strtolower($z), ['rural', 'urbana'], true)) $z = '';
    $ve = trim((string)($g['vereda'] ?? ''));
    if ($z !== '' && ($ve === '' || $ve === (string)($antes['zona'] ?? ''))) $g['vereda'] = $z;
    return $g;
}
/* la granja de una cuenta (o de uno de sus clientes) a la que corresponde un nombre; si solo hay una, esa */
function granjaDe(int $cuenta, string $cliente, string $nombre): ?array {
    global $P;
    $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND borrado=0 AND tipo='granja'"); $s->execute([$cuenta]);
    $L = array_values(array_filter(array_map(fn($x) => json_decode((string)$x, true) ?: [], $s->fetchAll(PDO::FETCH_COLUMN)), fn($g) => isset($g['id']) && empty($g['estado']) && ($cliente === '' || (string)($g['clienteId'] ?? '') === $cliente)));
    foreach ($L as $g) if (mb_strtolower(trim((string)($g['nombre'] ?? ''))) === mb_strtolower(trim($nombre))) return $g;
    return count($L) === 1 ? $L[0] : null;
}
function guardarGranja(array $yo, int $cuenta, array $vieja, array $g): void {
    if ($g === $vieja) return;
    $t = (int)round(microtime(true) * 1000); $g['upd'] = $t;
    push([['id' => $g['id'], 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($g, JSON_UNESCAPED_UNICODE)]], ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'] ?? '', 'rol' => 'super', 'cuenta' => $cuenta, 'sinEspejo' => true] + (!empty($yo['callado']) ? ['callado' => true] : []));
}
/* el cliente de la cuenta principal que corresponde a una cuenta (el enlace guardado solo vale si el nombre o la granja coinciden) */
function espejoDe(array $c): string {
    global $P;
    $d = leerDatos($c['datos'] ?? ''); $o = (string)($d['origen'] ?? ''); if ($o === '') return '';
    $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND borrado=0 AND tipo='cliente' AND id=?"); $s->execute([$o]);
    $cli = json_decode((string)$s->fetchColumn(), true); if (!$cli) return '';
    $gs = array_map(fn($x) => json_decode((string)$x, true) ?: [], db()->query("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND borrado=0 AND tipo='granja'")->fetchAll(PDO::FETCH_COLUMN));
    return mismaPersona($c, $d, $cli, $gs) ? $o : '';
}
/* la ficha cambió de coordenadas o de dirección: pasa a la granja de la cuenta y a la de Visita y Monitoreo de la cuenta principal */
function ubicarCuenta(array $yo, int $id, array $antes): void {
    $c = cuenta($id); if (!$c || $id === 1) return;
    $d = leerDatos($c['datos'] ?? ''); $nom = (string)($c['finca'] ?: $c['nombre']);
    if ($g = granjaDe($id, '', $nom)) { guardarGranja($yo, $id, $g, ubicarGranja($g, $d, $antes)); if ($p = parDe($id, $g)) guardarGranja($yo, $p[0], $p[1], ubicarGranja($p[1], $d, $antes)); }
}
/* el cliente puso o cambió las coordenadas de su finca en Visita: quedan en su ficha y en la cuenta principal */
function ubicarDesdeGranja(array $yo, int $id, array $g, array $vieja): void {
    global $P;
    $c = cuenta($id); if (!$c) return;
    $n = ['lat' => coord((string)($g['lat'] ?? ''), 90), 'lon' => coord((string)($g['lon'] ?? ''), 180), 'zona' => trim((string)($g['vereda'] ?? ''))];
    $a = ['lat' => (string)($vieja['lat'] ?? ''), 'lon' => (string)($vieja['lon'] ?? ''), 'zona' => trim((string)($vieja['vereda'] ?? ''))];
    if ($n['lat'] === '' || $n['lon'] === '' || $n === $a) return;
    $d = leerDatos($c['datos'] ?? ''); $una = granjaDe($id, '', (string)($c['finca'] ?: $c['nombre']));
    if ($una && $una['id'] === ($g['id'] ?? '') && ((($d['lat'] ?? '') === '') || (($d['lat'] ?? '') === $a['lat'] && ($d['lon'] ?? '') === $a['lon']))) {
        $d['lat'] = $n['lat']; $d['lon'] = $n['lon'];
        db()->prepare("UPDATE {$P}cuentas SET datos=? WHERE id=?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $id]);
    }
    $p = parDe($id, $g);   // 1.5.110: la otra copia, por el enlace
    if ($p && $p[0] === 1) guardarGranja($yo, 1, $p[1], ubicarGranja($p[1], $n, $a));
}
/* foto de perfil: data URL de una imagen pequeña (la app la reduce a 192 px antes de enviarla) */
function leerFoto(array $antes, array $n): array {
    if (!array_key_exists('foto', $n)) return $antes;
    $f = (string)$n['foto'];
    if ($f === '') { unset($antes['foto']); return $antes; }
    if (!preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $f) || strlen($f) > 120000) throw new Falla('La foto no es válida o es muy grande');
    $antes['foto'] = $f;
    return $antes;
}
const PAPELERA_DIAS = 30;
function pubCuenta(array $c): array {
    $v = (string)($c['vence'] ?? '');
    return ['id' => (int)$c['id'], 'nombre' => (string)$c['nombre'], 'correo' => (string)$c['correo'], 'activo' => (bool)$c['activo'], 'nota' => (string)$c['nota'], 'creado' => (string)$c['creado'],
            'borrada' => (string)($c['borrada'] ?? ''), 'borraEl' => !empty($c['borrada']) ? gmdate('Y-m-d H:i:s', strtotime($c['borrada'] . ' UTC') + PAPELERA_DIAS * 86400) : '',
            'demo' => $v !== '', 'vence' => $v, 'vencida' => vencida($c),
            'plan' => (string)($c['plan'] ?? ''), 'extra' => (int)($c['extra'] ?? 0), 'finca' => (string)($c['finca'] ?? ''), 'estanques' => estanquesPlan((string)($c['plan'] ?? ''), (int)($c['extra'] ?? 0)), 'datos' => (object)leerDatos($c['datos'] ?? '')] + planPub($c);
}
const PLANES = ['' => 0, 'estandar' => 6, 'premium' => 12, 'honoraria' => 0, 'profesional' => 0];
function estanquesPlan(string $plan, int $extra): int { return (PLANES[$plan] ?? 0) + max(0, $extra); }
function leerPlan(array $n, ?array $antes): array {
    $plan = (string)($n['plan'] ?? ($antes['plan'] ?? ''));
    if (!array_key_exists($plan, PLANES)) $plan = '';
    $extra = max(0, min(500, (int)($n['extra'] ?? ($antes['extra'] ?? 0))));
    $finca = trim(mb_substr((string)($n['finca'] ?? ($antes['finca'] ?? '')), 0, 120));
    return [$plan, $extra, $finca];
}
/* demostración: la cuenta tiene fecha de vencimiento (UTC) y ya pasó */
function vencida(?array $c): bool { return $c && !empty($c['vence']) && strtotime($c['vence'] . ' UTC') <= time(); }
function contactoDemo(): array {
    $g = json_decode(meta('contactoDemo', '{}') ?? '{}', true) ?: [];
    return ['whatsapp' => '', 'correo' => (string)($g['correo'] ?? 'acuisuite@agroguajira.com'),
            'mensaje' => trim((string)($g['mensaje'] ?? '')) ?: ('Esperamos que te haya gustado. Para seguir usando AcuiSuite y conservar lo que hiciste en la demostración, adquiere tu suscripción.')];
}
$DEMO_FIN = null;
$PLAN_FIN = null;   // 1.5.106: plan vencido y ya pasaron los 5 días de solo ver

/* ---------- usuarios y sesiones ---------- */
/* 1.5.62: socios = super usuarios de la cuenta principal con acceso total (hacen lo mismo que admin). Solo admin los nombra o los quita */
function socios(): array { $l = json_decode(meta('socios', '[]') ?? '[]', true); return is_array($l) ? array_values(array_filter($l, 'is_string')) : []; }
function esSocio(array $u): bool { return (int)($u['cuenta_id'] ?? 0) === 1 && ($u['rol'] ?? '') === 'super' && !empty($u['activo']) && in_array((string)$u['usuario'], socios(), true); }
function ponerSocio(string $usuario, bool $si): void { $l = array_values(array_diff(socios(), [$usuario])); if ($si) $l[] = $usuario; setMeta('socios', json_encode($l, JSON_UNESCAPED_UNICODE)); }
function pub(array $u): array {
    $rol = isset(ROLES[$u['rol']]) ? $u['rol'] : 'operador';
    $cta = (int)($u['cuenta_id'] ?? 1);
    $dat = leerDatos($u['datos'] ?? '');
    if (!conCargo($cta)) unset($dat['profesion']);
    return ['usuario' => $u['usuario'], 'nombre' => $u['nombre'] !== '' ? $u['nombre'] : $u['usuario'], 'cargo' => conCargo($cta) ? (string)$u['cargo'] : '',
            'correo' => (string)($u['correo'] ?? ''), 'rol' => $rol, 'activo' => (bool)$u['activo'], 'firma' => (string)$u['firma'],
            'cuenta' => $cta, 'creado' => (string)($u['creado'] ?? '')] + (esSocio($u) ? ['dueno' => true, 'socio' => true] : []) + ($cta === 1 && $rol === 'ventas' ? ['ventas' => true] : []) + $dat;
}
function admin(): array {
    $p = json_decode(meta('perfilAdmin', '{}') ?? '{}', true) ?: [];
    return ['usuario' => 'admin', 'entrar' => (string)($p['entrar'] ?? ''), 'nombre' => (string)($p['nombre'] ?? ''), 'cargo' => (string)($p['cargo'] ?? ''), 'correo' => (string)($p['correo'] ?? ''),
            'rol' => 'super', 'dueno' => true, 'activo' => true, 'firma' => (string)($p['firma'] ?? ''), 'cuenta' => 1, 'creado' => '',
            'profesion' => (string)($p['profesion'] ?? ''), 'whatsapp' => (string)($p['whatsapp'] ?? ''), 'telefono' => (string)($p['telefono'] ?? ''), 'foto' => (string)($p['foto'] ?? '')];
}
/* 1.5.81: el dueño puede entrar con su nombre o su correo; por dentro sigue siendo admin */
function aliasAdmin(): string { $p = json_decode(meta('perfilAdmin', '{}') ?? '{}', true) ?: []; return (string)($p['entrar'] ?? ''); }
function usuario(string $u): ?array {
    global $P;
    $s = db()->prepare("SELECT * FROM {$P}usuarios WHERE usuario=?");
    $s->execute([$u]);
    $r = $s->fetch();
    return $r ?: null;
}
function esDueno(array $yo): bool { return !empty($yo['dueno']); }
function puedeUsuarios(array $yo): void { if (!in_array($yo['rol'], ['super', 'admin'], true)) throw new Falla('Solo el super usuario o el administrador pueden gestionar usuarios'); }
/* 1.5.90: el asesor de ventas solo atiende el chat. Todo lo que no esté en esta lista se le niega, venga de donde venga */
const VENTAS_PUEDE = ['ping', 'logout', 'claveCambiar', 'perfil', 'misMensajes', 'mensajesLeidos', 'mensajeQuitar', 'avisosClave', 'avisosActivar', 'avisosQuitar', 'avisosApp', 'avisosProbar', 'misAvisos', 'avisosVistos', 'sugerir',
    'prospectos', 'prospecto', 'prospectoEscribir', 'prospectoAtender', 'prospectoEstado', 'prospectoConsulta', 'prospectoPasar', 'prospectoBusca', 'prospectoMio', 'tgInfo', 'tgEnlace', 'tgSoltar', 'tgProbar'];
function esVentas(array $yo): bool { return (int)($yo['cuenta'] ?? 0) === 1 && ($yo['rol'] ?? '') === 'ventas'; }
function soloChat(array $yo): void { if (!esDueno($yo) && !esVentas($yo)) throw new Falla('Solo el equipo que atiende AcuiBoot puede hacer esto'); }
function soloDueno(array $yo): void { if (!esDueno($yo)) throw new Falla('Solo el dueño de la plataforma puede hacer esto'); }

function sesion(array $r): ?array {
    global $P, $CLAVE, $CLAVE_OK;
    if (!empty($r['key']) && $CLAVE_OK && hash_equals($CLAVE, (string)$r['key'])) return admin();
    $tok = (string)($r['token'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $tok)) return null;
    $h = hash('sha256', $tok);
    $s = db()->prepare("SELECT usuario, usado FROM {$P}sesiones WHERE token=?");
    $s->execute([$h]);
    $ses = $s->fetch();
    if (!$ses) return null;
    if (strtotime($ses['usado'] . ' UTC') < time() - 3600) db()->prepare("UPDATE {$P}sesiones SET usado=? WHERE token=?")->execute([ahora(), $h]);
    if ($ses['usuario'] === 'admin') return $CLAVE_OK ? admin() : null;
    $u = usuario($ses['usuario']);
    if (!$u || !$u['activo']) return null;
    $c = cuenta((int)$u['cuenta_id']);
    if ($c && vencida($c)) { global $DEMO_FIN; $DEMO_FIN = (string)$c['vence']; return null; }
    if ($c && estadoPlan($c) === 'cerrada') { global $PLAN_FIN; $PLAN_FIN = (string)$c['hasta']; return null; }
    return ($c && $c['activo']) ? pub($u) : null;
}

function galleta(string $valor, int $vence): void {
    $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie(SUITE_COOKIE, $valor, ['expires' => $vence, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

function login(string $usuario, string $clave): array {
    global $P, $CLAVE, $CLAVE_OK;
    if (!$CLAVE_OK) throw new Falla('El servidor aún no está listo: cambia la clave_admin en config.php');
    $db = db();
    $db->prepare("DELETE FROM {$P}intentos WHERE t < ?")->execute([gmdate('Y-m-d H:i:s', time() - 900)]);
    $s = $db->prepare("SELECT COUNT(*) FROM {$P}intentos WHERE ip=?");
    $s->execute([ip()]);
    if ((int)$s->fetchColumn() >= 10) throw new Falla('Demasiados intentos fallidos. Espera 15 minutos e inténtalo de nuevo.');
    $user = null;
    if ($usuario !== '' && $usuario === aliasAdmin()) $usuario = 'admin';
    if ($usuario === 'admin') {
        if (hash_equals($CLAVE, $clave)) $user = admin();
    } else {
        $u = usuario($usuario);
        /* 1.5.106: contraseña antigua de AcuiSoft Fish (sha256): se acepta una vez y queda con el cifrado de siempre */
        if ($u && str_starts_with((string)$u['hash'], 'fish256:') && hash_equals(substr((string)$u['hash'], 8), hash('sha256', $clave))) {
            $u['hash'] = password_hash($clave, PASSWORD_DEFAULT); $db->prepare("UPDATE {$P}usuarios SET hash=? WHERE usuario=?")->execute([$u['hash'], $u['usuario']]);
        }
        if ($u && password_verify($clave, $u['hash'])) {
            if (!$u['activo']) throw new Falla('Tu usuario está desactivado. Habla con el administrador de tu cuenta.');
            $c = cuenta((int)$u['cuenta_id']);
            if (!$c || !$c['activo']) { throw new Falla('Tu acceso a AcuiSuite está en pausa. Escríbenos por el chat de esta página.'); }
            if (estadoPlan($c) === 'cerrada') return ['ok' => false, 'error' => planCerradoTx((string)$c['hasta'])];
            if (vencida($c)) return ['ok' => false, 'error' => 'DEMO', 'vence' => (string)$c['vence'], 'contacto' => contactoDemo()];
            $user = pub($u);
        }
    }
    if (!$user) {
        $db->prepare("INSERT INTO {$P}intentos (ip,t) VALUES (?,?)")->execute([ip(), ahora()]);
        return ['ok' => false, 'error' => 'Usuario o contraseña incorrectos'];
    }
    $tok = bin2hex(random_bytes(32));
    $db->prepare("INSERT INTO {$P}sesiones (token,usuario,creado,usado) VALUES (?,?,?,?)")->execute([hash('sha256', $tok), $user['usuario'], ahora(), ahora()]);
    $db->prepare("DELETE FROM {$P}sesiones WHERE usado < ?")->execute([gmdate('Y-m-d H:i:s', time() - 180 * 86400)]);
    galleta($tok, time() + 180 * 86400);
    if (esDueno($user) && meta('sitio', '') !== urlSuite()) setMeta('sitio', urlSuite());   // dirección que llevan los enlaces de los correos
    actividad($user, (int)$user['cuenta'], 'Entró', 'sesion', $user['usuario'], 'Inició sesión');
    return ['ok' => true, 'token' => $tok, 'user' => $user, 'cuenta' => pubCuenta(cuenta((int)$user['cuenta']) ?? ['id' => 1, 'nombre' => '', 'correo' => '', 'activo' => 1, 'nota' => '', 'creado' => '']),
            'owner' => servidor(), 'carpeta' => ''];
}

/* Crea o edita un usuario, respetando los niveles de quien lo hace */
function saveUser(array $yo, array $n): array {
    global $P;
    $usuario = strtolower(trim((string)($n['usuario'] ?? '')));
    if ($usuario === 'admin') { if ($yo['usuario'] !== 'admin') throw new Falla('El usuario admin solo lo cambia él mismo'); return perfil($yo, $n); }
    if ($usuario !== '' && $usuario === aliasAdmin()) throw new Falla('Ese usuario ya es de otra persona. Escoge otro');
    if (!preg_match('/^[a-z0-9._@+-]{3,120}$/', $usuario)) throw new Falla('Usuario no válido: usa de 3 a 120 letras, números o un correo, sin espacios ni tildes');
    $correo = strtolower(trim((string)($n['correo'] ?? '')));
    if ($correo === '' && filter_var($usuario, FILTER_VALIDATE_EMAIL)) $correo = $usuario;
    if (!correoValido($correo)) throw new Falla('El correo no es válido');
    $u = usuario($usuario);
    $cuentaId = esDueno($yo) ? (int)($n['cuenta'] ?? ($u['cuenta_id'] ?? 1)) : (int)$yo['cuenta'];
    if (!cuenta($cuentaId)) throw new Falla('La cuenta no existe');
    $n = sinCargo($cuentaId, $n);
    if ($u && (int)$u['cuenta_id'] !== $cuentaId) throw new Falla('Ese usuario ya existe. Escoge otro nombre de usuario o correo.');
    $rol = isset(ROLES[$n['rol'] ?? '']) ? (string)$n['rol'] : 'operador';
    if ($cuentaId !== 1 && $rol === 'ventas') throw new Falla('El asesor de ventas es solo de tu equipo de trabajo'); if ($cuentaId !== 1 && $rol === 'admin') $rol = 'super'; elseif ($cuentaId === 1 && ($rol === 'tecnico' || $rol === 'empleado')) $rol = 'operador';
    if (!esDueno($yo)) {
        if ($yo['rol'] === 'admin') {
            if ($rol !== 'operador') throw new Falla('Un administrador solo puede crear o editar operadores');
            if ($u && $u['rol'] !== 'operador' && $u['usuario'] !== $yo['usuario']) throw new Falla('Un administrador solo puede editar operadores');
        } elseif ($yo['rol'] !== 'super') {
            throw new Falla('No tienes permiso para gestionar usuarios');
        }
        // a un socio con acceso total no lo puede cambiar alguien con menos permiso (ni su contraseña)
        if ($u && $u['usuario'] !== $yo['usuario'] && in_array($usuario, socios(), true)) throw new Falla('Esta persona tiene acceso total: solo la puede cambiar el dueño o un socio');
    }
    if ($u && $u['usuario'] === $yo['usuario'] && $rol !== $yo['rol']) throw new Falla('No puedes cambiar tu propio nivel');
    if (array_key_exists('total', $n) && $yo['usuario'] !== 'admin') unset($n['total']);   // el acceso total solo lo da o lo quita admin
    if (!empty($n['total']) && ($cuentaId !== 1 || $rol !== 'super')) throw new Falla('El acceso total es solo para un super usuario de tu equipo de trabajo');
    $clave = isset($n['clave']) ? (string)$n['clave'] : '';
    if (!$u || $clave !== '') claveSegura($clave);
    $nombre = trim(mb_substr((string)($n['nombre'] ?? ''), 0, 80)) ?: ($u['nombre'] ?? $usuario);
    $cargo = mb_substr((string)($n['cargo'] ?? ($u['cargo'] ?? '')), 0, 80);
    $activo = ($n['activo'] ?? true) !== false ? 1 : 0;
    if ($u && $u['usuario'] === $yo['usuario']) $activo = 1;
    $firma = array_key_exists('firma', $n) ? mb_substr((string)($n['firma'] ?? ''), 0, 100) : ($u['firma'] ?? '');
    $dat = json_encode(leerFoto(mezclarDatos(leerDatos($u['datos'] ?? ''), $n, DATOS_USUARIO), $n), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!$u) {
        db()->prepare("INSERT INTO {$P}usuarios (usuario,cuenta_id,nombre,correo,cargo,rol,activo,firma,hash,creado,datos) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$usuario, $cuentaId, $nombre, $correo, $cargo, $rol, $activo, $firma, password_hash($clave, PASSWORD_DEFAULT), ahora(), $dat]);
    } else {
        db()->prepare("UPDATE {$P}usuarios SET nombre=?, correo=?, cargo=?, rol=?, activo=?, firma=?, datos=? WHERE usuario=?")
            ->execute([$nombre, $correo, $cargo, $rol, $activo, $firma, $dat, $usuario]);
        if ($clave !== '') db()->prepare("UPDATE {$P}usuarios SET hash=? WHERE usuario=?")->execute([password_hash($clave, PASSWORD_DEFAULT), $usuario]);
        if (!$activo || $clave !== '') db()->prepare("DELETE FROM {$P}sesiones WHERE usuario=?")->execute([$usuario]);
    }
    if ($firma !== '') copiarFirma((int)$cuentaId, $firma);
    if (array_key_exists('total', $n)) { $ya = in_array($usuario, socios(), true); if ($ya !== !empty($n['total'])) { ponerSocio($usuario, !empty($n['total'])); actividad($yo, 1, 'Cambió', 'usuario', $usuario, (!empty($n['total']) ? 'Dio' : 'Quitó') . ' acceso total a ' . $nombre); } }
    elseif ($rol !== 'super' && in_array($usuario, socios(), true)) ponerSocio($usuario, false);
    $res = ['ok' => true, 'user' => pub(usuario($usuario))];
    if (!empty($n['enviar'])) {
        if ($correo === '') $res['correo'] = 'Este usuario no tiene correo: no se envió la bienvenida.';
        elseif ($clave === '') $res['correo'] = 'Para enviar el correo escribe o genera una contraseña nueva.';
        else {
            try { bienvenida($correo, $nombre, $usuario, $clave, $rol, (string)(cuenta($cuentaId)['nombre'] ?? ''), '', $cuentaId); $res['correo'] = 'enviado'; }
            catch (Throwable $e) { $res['correo'] = 'No se pudo enviar el correo: ' . $e->getMessage(); }
        }
    }
    return $res;
}

/* Cada usuario puede cambiar su propio nombre, cargo, firma y contraseña. */
function perfil(array $yo, array $n): array {
    global $P;
    if ($yo['usuario'] === 'admin') {
        $p = json_decode(meta('perfilAdmin', '{}') ?? '{}', true) ?: [];
        if (array_key_exists('nombre', $n)) $p['nombre'] = mb_substr((string)$n['nombre'], 0, 80);
        if (array_key_exists('cargo', $n)) $p['cargo'] = mb_substr((string)$n['cargo'], 0, 80);
        if (array_key_exists('firma', $n)) $p['firma'] = mb_substr((string)$n['firma'], 0, 100);
        if (array_key_exists('correo', $n) && correoValido(trim((string)$n['correo']))) $p['correo'] = trim((string)$n['correo']);
        if (array_key_exists('entrar', $n)) {
            $al = strtolower(trim((string)$n['entrar'])); if ($al === 'admin') $al = '';
            if ($al !== '' && !preg_match('/^[a-z0-9._@+-]{3,120}$/', $al)) throw new Falla('Usuario para entrar: de 3 a 120 letras, números o un correo, sin espacios ni tildes');
            if ($al !== '' && usuario($al)) throw new Falla('Ese usuario ya es de otra persona. Escoge otro');
            $p['entrar'] = $al;
        }
        $p = leerFoto(mezclarDatos($p, $n, DATOS_USUARIO), $n);
        if (!empty($n['clave'])) throw new Falla('La contraseña del usuario admin se cambia en el archivo config.php del servidor');
        setMeta('perfilAdmin', json_encode($p, JSON_UNESCAPED_UNICODE));
        if (!empty($p['firma'])) copiarFirma(1, (string)$p['firma']);
        return ['ok' => true, 'user' => admin()];
    }
    $u = usuario($yo['usuario']);
    if (!$u) throw new Falla('Usuario no encontrado');
    $n = sinCargo((int)$u['cuenta_id'], $n);
    if (array_key_exists('nombre', $n) && trim((string)$n['nombre']) !== '') $u['nombre'] = mb_substr((string)$n['nombre'], 0, 80);
    if (array_key_exists('cargo', $n)) $u['cargo'] = mb_substr((string)$n['cargo'], 0, 80);
    if (array_key_exists('firma', $n)) $u['firma'] = mb_substr((string)$n['firma'], 0, 100);
    $u['datos'] = json_encode(leerFoto(mezclarDatos(leerDatos($u['datos'] ?? ''), $n, DATOS_USUARIO), $n), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (array_key_exists('correo', $n) && trim((string)$n['correo']) !== '' && correoValido(strtolower(trim((string)$n['correo'])))) {
        $nc = strtolower(trim((string)$n['correo']));
        // el correo sirve para recuperar la contraseña: cambiarlo pide la actual
        if ($nc !== strtolower((string)($u['correo'] ?? '')) && !password_verify((string)($n['claveActual'] ?? ''), $u['hash'])) throw new Falla('Para cambiar tu correo escribe tu contraseña actual');
        $u['correo'] = $nc;
    }
    db()->prepare("UPDATE {$P}usuarios SET nombre=?, cargo=?, firma=?, datos=?, correo=? WHERE usuario=?")->execute([$u['nombre'], $u['cargo'], $u['firma'], $u['datos'], (string)($u['correo'] ?? ''), $u['usuario']]);
    if ($u['firma'] !== '') copiarFirma((int)$u['cuenta_id'], (string)$u['firma']);
    if (!empty($n['clave'])) {
        claveSegura((string)$n['clave']);
        if (!password_verify((string)($n['claveActual'] ?? ''), $u['hash'])) throw new Falla('La contraseña actual no es correcta');
        ponerClave($u['usuario'], (string)$n['clave'], tokenPropio($n));
    }
    return ['ok' => true, 'user' => pub($u)];
}

function users(array $yo, array $r): array {
    global $P;
    puedeUsuarios($yo);
    $cuentaId = esDueno($yo) ? (int)($r['cuenta'] ?? 1) : (int)$yo['cuenta'];
    $L = $cuentaId === 1 ? [admin()] : [];   // el dueño de la plataforma aparece en la cuenta principal
    $s = db()->prepare("SELECT * FROM {$P}usuarios WHERE cuenta_id=? ORDER BY FIELD(rol,'super','admin','operador','tecnico','empleado','ventas'), nombre, usuario");
    $s->execute([$cuentaId]);
    foreach ($s as $u) $L[] = pub($u);
    $c = cuenta($cuentaId);
    return ['ok' => true, 'users' => $L, 'cuenta' => $c ? pubCuenta($c) : null];
}
function delUser(array $yo, string $usuario): array {
    global $P;
    puedeUsuarios($yo);
    if ($usuario === $yo['usuario']) throw new Falla('No puedes eliminar tu propio usuario');
    $u = usuario($usuario);
    if (!$u) return ['ok' => true];
    if (!esDueno($yo)) {
        if ((int)$u['cuenta_id'] !== (int)$yo['cuenta']) throw new Falla('Ese usuario no es de tu cuenta');
        if ($yo['rol'] === 'admin' && $u['rol'] !== 'operador') throw new Falla('Un administrador solo puede eliminar operadores');
        if (in_array($usuario, socios(), true)) throw new Falla('Esta persona tiene acceso total: solo la puede eliminar el dueño o un socio');
    }
    if (in_array($usuario, socios(), true)) ponerSocio($usuario, false);
    db()->prepare("DELETE FROM {$P}usuarios WHERE usuario=?")->execute([$usuario]);
    db()->prepare("DELETE FROM {$P}sesiones WHERE usuario=?")->execute([$usuario]);
    // sus mensajes recibidos también: si luego se crea otra persona con ese usuario, no debe ver los de antes
    db()->prepare("DELETE FROM {$P}mensajes WHERE para=?")->execute([$usuario]);
    db()->prepare("DELETE FROM {$P}avisos WHERE usuario=?")->execute([$usuario]);
    actividad($yo, (int)$u['cuenta_id'], 'Borró', 'usuario', $usuario, trim(($u['nombre'] ?? '') . ' (' . $usuario . ')'));
    return ['ok' => true];
}

/* ---------- cuentas (granjas) ---------- */
/* por cuenta y granja: cuántos informes de visita y muestreos de agua tiene, y la fecha del último → [cuenta][granja][tipo] = [n, fecha] */
function usoGranjas(): array {
    global $P;
    $U = [];
    $suma = function (int $c, string $tipo, string $g, string $f, int $n) use (&$U): void {
        if ($g === '') return;
        $a = $U[$c][$g][$tipo] ?? [0, ''];
        $U[$c][$g][$tipo] = [$a[0] + $n, strcmp($f, $a[1]) > 0 ? $f : $a[1]];
    };
    foreach (['informe' => ['granjaId', 'fecha'], 'agua' => ['gra', 'when']] as $tipo => [$kg, $kf]) {
        try {
            $q = db()->query("SELECT cuenta_id, JSON_UNQUOTE(JSON_EXTRACT(json,'$.$kg')) AS g, MAX(LEFT(JSON_UNQUOTE(JSON_EXTRACT(json,'$.$kf')),10)) AS f, COUNT(*) AS n FROM {$P}datos WHERE tipo='$tipo' AND borrado=0 GROUP BY cuenta_id, g")->fetchAll();
            foreach ($q as $x) $suma((int)$x['cuenta_id'], $tipo, (string)$x['g'], (string)$x['f'], (int)$x['n']);
        } catch (Throwable $e) {   // base de datos sin funciones JSON, o un registro dañado: se cuenta en PHP
            foreach (db()->query("SELECT cuenta_id, json FROM {$P}datos WHERE tipo='$tipo' AND borrado=0") as $x) {
                $j = json_decode((string)$x['json'], true) ?: [];
                $suma((int)$x['cuenta_id'], $tipo, (string)($j[$kg] ?? ''), substr((string)($j[$kf] ?? ''), 0, 10), 1);
            }
        }
    }
    // cuántos de esos registros son datos de prueba
    foreach (['informe' => 'granjaId', 'agua' => 'gra'] as $tipo => $kg) foreach (db()->query("SELECT cuenta_id, json FROM {$P}datos WHERE tipo='$tipo' AND borrado=0 AND json LIKE '%\"demo\":1%'") as $x) { $j = json_decode((string)$x['json'], true) ?: []; if (!empty($j['demo'])) $suma((int)$x['cuenta_id'], 'prueba', (string)($j[$kg] ?? ''), '', 1); }
    return $U;
}
function cuentas(array $yo): array {
    global $P;
    soloDueno($yo);
    asegurarGranjas($yo, 0);
    try { enlazarGranjas($yo); } catch (Throwable $e) {}   // 1.5.110: las dos copias de la granja de cada cliente quedan enlazadas
    $L = [];
    foreach (db()->query("SELECT c.*, (SELECT COUNT(*) FROM {$P}usuarios u WHERE u.cuenta_id=c.id) AS usuarios,
            (SELECT COUNT(*) FROM {$P}datos d WHERE d.cuenta_id=c.id AND d.tipo='informe' AND d.borrado=0) AS informes
            FROM {$P}cuentas c ORDER BY c.id=1 DESC, c.nombre") as $c) {
        $L[] = pubCuenta($c) + ['usuarios' => (int)$c['usuarios'] + ((int)$c['id'] === 1 ? 1 : 0), 'informes' => (int)$c['informes'], 'clientes' => [], 'granjas' => 0, 'listaGranjas' => []];
    }
    // los clientes que cada cuenta creó en Visita o Monitoreo (con sus granjas)
    $ix = [];
    foreach ($L as $i => $x) $ix[$x['id']] = $i;
    // quién entra a cada cuenta: cuántos usuarios están activos y el titular (su super usuario)
    foreach (db()->query("SELECT cuenta_id, usuario, nombre, rol, activo FROM {$P}usuarios ORDER BY FIELD(rol,'super','admin','operador','tecnico','empleado','ventas'), creado") as $u) {
        $i = $ix[(int)$u['cuenta_id']] ?? null; if ($i === null) continue;
        $L[$i]['activos'] = ($L[$i]['activos'] ?? 0) + ((int)$u['activo'] ? 1 : 0);
        if (!isset($L[$i]['titular'])) $L[$i]['titular'] = (string)$u['nombre'];
    }
    $pa = json_decode(meta('perfilAdmin', '{}') ?? '{}', true) ?: []; $nomU = ['admin' => (string)($pa['nombre'] ?? '') !== '' ? (string)$pa['nombre'] : 'Administrador']; foreach (db()->query("SELECT usuario, nombre FROM {$P}usuarios") as $u) $nomU[(string)$u['usuario']] = (string)$u['nombre'] !== '' ? (string)$u['nombre'] : (string)$u['usuario'];
    $porDe = fn(array $j, string $au) => !empty($j['creadoPor']) ? ($nomU[(string)$j['creadoPor']] ?? ((string)($j['creadoNom'] ?? '') ?: (string)$j['creadoPor'])) : ($au !== '' ? ($nomU[$au] ?? $au) : '');   // 1.5.107: quién la creó (o, en las viejas, quién la guardó)
    $usoG = usoGranjas();
    foreach (db()->query("SELECT cuenta_id, tipo, json, autor FROM {$P}datos WHERE tipo IN ('cliente','granja') AND borrado=0") as $d) {
        $i = $ix[(int)$d['cuenta_id']] ?? null;
        if ($i === null) continue;
        $j = json_decode((string)$d['json'], true) ?: [];
        if ($d['tipo'] === 'granja') {
            if (!empty($j['estado'])) continue;   // granja quitada: sus informes se conservan, pero ya no sale en las tarjetas
            if (!empty($j['posE']) && is_array($j['est'] ?? null)) $j['est'] = array_intersect_key($j['est'], array_flip(nombresEstanques($j)));   // los estanques borrados no cuentan
            $gid = (string)($j['id'] ?? ''); $cu = $usoG[(int)$d['cuenta_id']][$gid] ?? [];
            $L[$i]['granjas']++;
            $L[$i]['listaGranjas'][] = ['id' => $gid, 'cliente' => (string)($j['clienteId'] ?? ''), 'nombre' => (string)($j['nombre'] ?? ''), 'municipio' => (string)($j['municipio'] ?? ''), 'estanques' => (string)($j['estanques'] ?? ''), 'lat' => (string)($j['lat'] ?? ''), 'lon' => (string)($j['lon'] ?? ''), 'vereda' => (string)($j['vereda'] ?? ''), 'prueba' => $cu['prueba'][0] ?? 0, 'm3' => round(array_sum(array_map(fn($e) => (float)($e['v'] ?? 0), is_array($j['est'] ?? null) ? $j['est'] : [])), 1), 'est' => is_array($j['est'] ?? null) && $j['est'] ? $j['est'] : new stdClass(), 'conTipo' => count(array_filter(is_array($j['est'] ?? null) ? $j['est'] : [], fn($e) => !empty($e['f']) && !empty($e['v']))),
                'informes' => $cu['informe'][0] ?? 0, 'ultimaVisita' => $cu['informe'][1] ?? '', 'muestreos' => $cu['agua'][0] ?? 0, 'ultimoMuestreo' => $cu['agua'][1] ?? '', 'por' => $porDe($j, (string)$d['autor']), 'creada' => !empty($j['creadoPor']), 'par' => (string)($j['par'] ?? '')];
            continue;
        }
        $L[$i]['clientes'][] = ['id' => (string)($j['id'] ?? ''), 'nombre' => (string)($j['nombre'] ?? ''), 'telefono' => (string)($j['telefono'] ?? ''), 'correo' => (string)($j['correo'] ?? ''),
            'municipio' => (string)($j['municipio'] ?? ''), 'documento' => (string)($j['documento'] ?? ''), 'plan' => (string)($j['plan'] ?? ''), 'estado' => (string)($j['estado'] ?? ''), 'propia' => (string)($j['propia'] ?? ''), 'propio' => !empty($j['propio']), 'cliente' => array_key_exists('cliente', $j) ? (bool)$j['cliente'] : null, 'por' => $porDe($j, (string)$d['autor']), 'creada' => !empty($j['creadoPor'])];
    }
    return ['ok' => true, 'cuentas' => $L];
}
/* 1.5.62: estado de un cliente: activo, standby (en pausa) o borrado (papelera).
   Lo que se hizo en la cuenta principal (clientes, granjas, informes, visitas y muestreos) nunca se borra: el cliente solo deja de salir en las listas. */
function estadoCliente(array $yo, string $id, string $estado): void {
    global $P;
    $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND borrado=0 AND tipo='cliente' AND id=?"); $s->execute([$id]);
    $c = json_decode((string)$s->fetchColumn(), true);
    if (!is_array($c) || (string)($c['estado'] ?? '') === $estado) return;
    if ($estado === '') unset($c['estado'], $c['estadoFecha']); else { $c['estado'] = $estado; $c['estadoFecha'] = ahora(); }
    $t = (int)round(microtime(true) * 1000); $c['upd'] = $t;
    push([['id' => $id, 'tipo' => 'cliente', 'upd' => $t, 'json' => json_encode($c, JSON_UNESCAPED_UNICODE)]], ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'], 'rol' => 'super', 'cuenta' => 1]);
}
function clienteEstado(array $yo, array $r): array {
    global $P;
    soloDueno($yo);
    $estado = (string)($r['estado'] ?? ''); if (!in_array($estado, ['activo', 'standby', 'borrado'], true)) throw new Falla('Estado no válido');
    $id = (int)($r['cuenta'] ?? 0); $cli = mb_substr((string)($r['cliente'] ?? ''), 0, 100);
    if ($id === 1) throw new Falla('Tu cuenta principal no se puede borrar ni pausar');
    $nom = '';
    if ($id) {
        $c = cuenta($id); if (!$c) throw new Falla('La cuenta no existe');
        $nom = (string)((leerDatos($c['datos'] ?? '')['cliente'] ?? '') ?: $c['nombre']);
        // al reactivar, si todos sus usuarios estaban desactivados y es uno solo, también se activa
        if ($estado === 'activo') usuariosActivar($id);
        db()->prepare("UPDATE {$P}cuentas SET activo=?, borrada=? WHERE id=?")->execute([$estado === 'activo' ? 1 : 0, $estado === 'borrado' ? (!empty($c['borrada']) ? $c['borrada'] : ahora()) : null, $id]);
        if ($estado !== 'activo') db()->prepare("DELETE s FROM {$P}sesiones s JOIN {$P}usuarios u ON u.usuario=s.usuario WHERE u.cuenta_id=?")->execute([$id]);
    }
    // con cuenta propia, el standby solo le pausa el acceso: en tu Visita y Monitoreo sigue igual
    if ($cli !== '' && !($id && $estado === 'standby')) estadoCliente($yo, $cli, $estado === 'activo' ? '' : $estado);
    if ($id) actividad($yo, 1, $estado === 'borrado' ? 'Borró' : 'Cambió', 'cuenta', (string)$id, ['activo' => 'Reactivó a ', 'standby' => 'Puso en standby a ', 'borrado' => 'Pasó a la papelera a '][$estado] . $nom);
    return ['ok' => true];
}
/* activa al usuario de una cuenta cuando es el único y está desactivado; si hay varios, se escogen en la cuenta */
function usuariosActivar(int $id): int {
    global $P;
    $s = db()->prepare("SELECT usuario, activo FROM {$P}usuarios WHERE cuenta_id=?"); $s->execute([$id]);
    $U = $s->fetchAll(PDO::FETCH_ASSOC);
    if (count($U) !== 1 || (int)$U[0]['activo']) return 0;
    db()->prepare("UPDATE {$P}usuarios SET activo=1 WHERE usuario=?")->execute([$U[0]['usuario']]);
    return 1;
}
/* 1.5.63: cada cuenta de cliente tiene su granja. Si a una le falta, se crea con el nombre de la cuenta y los estanques de su plan ($solo = 0: todas) */
function asegurarGranjas(array $yo, int $solo): void {
    global $P;
    $s = db()->prepare("SELECT c.* FROM {$P}cuentas c WHERE c.id>1 AND c.borrada IS NULL" . ($solo ? ' AND c.id=?' : '') . " AND NOT EXISTS (SELECT 1 FROM {$P}datos d WHERE d.cuenta_id=c.id AND d.tipo='granja' AND d.borrado=0)");
    $s->execute($solo ? [$solo] : []);
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $c) {
        try { granjaNueva($yo, ['cuenta' => (int)$c['id'], 'nombre' => (string)($c['finca'] ?: $c['nombre']), 'estanques' => estanquesPlan((string)$c['plan'], (int)$c['extra'])], true); } catch (Throwable $e) {}
    }
}
/* agrega una granja a la cuenta de un cliente (y a ese cliente en la cuenta principal), o a un cliente que solo está en la cuenta principal */
function granjaNueva(array $yo, array $r, bool $sistema = false): array {
    global $P;
    if (!$sistema) soloDueno($yo);
    $id = (int)($r['cuenta'] ?? 0); $cli = mb_substr((string)($r['cliente'] ?? ''), 0, 100);
    $nom = trim(mb_substr((string)($r['nombre'] ?? ''), 0, 120)); if ($nom === '') throw new Falla('Escribe el nombre de la granja');
    $ne = max(0, min(500, (int)($r['estanques'] ?? 0))); $t = (int)round(microtime(true) * 1000);
    $hacer = function (int $cu, string $cid, array $d, string $par = '') use ($yo, $nom, $ne, $t, $r): array {
        $g = ['id' => 'g' . bin2hex(random_bytes(5)), 'clienteId' => $cid, 'creado' => $t, 'upd' => $t, 'nombre' => $nom, 'vereda' => trim(mb_substr((string)($r['zona'] ?? ''), 0, 160)), 'municipio' => trim(mb_substr((string)(($r['municipio'] ?? '') ?: ($d['municipio'] ?? '')), 0, 80)), 'departamento' => trim(mb_substr((string)(($r['departamento'] ?? '') ?: ($d['departamento'] ?? '')), 0, 80)), 'pais' => trim(mb_substr((string)(($r['pais'] ?? '') ?: ($d['pais'] ?? '')), 0, 60)), 'especie' => '', 'estanques' => $ne ? (string)$ne : '',
              'lat' => coord((string)($r['lat'] ?? ''), 90), 'lon' => coord((string)($r['lon'] ?? ''), 180), 'msnm' => ''];
        if ($par !== '') $g['par'] = $par;   // 1.5.110: enlazada con su otra copia
        push([['id' => $g['id'], 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($g, JSON_UNESCAPED_UNICODE)]], ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'] ?? '', 'rol' => 'super', 'cuenta' => $cu, 'sinEspejo' => true]);
        return $g;
    };
    if ($id > 1) {
        $c = cuenta($id); if (!$c) throw new Falla('La cuenta no existe');
        $d = leerDatos($c['datos'] ?? '');
        $s = db()->prepare("SELECT id, json FROM {$P}datos WHERE cuenta_id=? AND borrado=0 AND tipo='cliente' ORDER BY seq"); $s->execute([$id]);
        $L = $s->fetchAll(PDO::FETCH_ASSOC); $cid = '';
        $tit = (string)(($d['cliente'] ?? '') ?: $c['nombre']);
        foreach ($L as $x) if (mb_strtolower(trim((string)(json_decode((string)$x['json'], true)['nombre'] ?? ''))) === mb_strtolower(trim($tit))) { $cid = (string)$x['id']; break; }
        if ($cid === '' && count($L) === 1) $cid = (string)$L[0]['id'];
        if ($cid === '') {
            $cid = 'c' . bin2hex(random_bytes(5)); $q = db()->prepare("SELECT nombre, correo FROM {$P}usuarios WHERE cuenta_id=? ORDER BY FIELD(rol,'super','admin','operador','tecnico','empleado','ventas') LIMIT 1"); $q->execute([$id]); $u = $q->fetch(PDO::FETCH_ASSOC) ?: [];
            $o = ['id' => $cid, 'creado' => $t, 'upd' => $t, 'nombre' => (string)(($d['cliente'] ?? '') ?: (($u['nombre'] ?? '') ?: $c['nombre'])), 'documento' => (string)($d['nit'] ?? ''), 'telefono' => (string)($d['whatsapp'] ?? ''), 'correo' => (string)($u['correo'] ?? $c['correo']), 'municipio' => (string)($d['municipio'] ?? ''), 'notas' => '', 'plan' => (string)$c['plan'], 'extra' => (int)$c['extra']];
            push([['id' => $cid, 'tipo' => 'cliente', 'upd' => $t, 'json' => json_encode($o, JSON_UNESCAPED_UNICODE)]], ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'] ?? '', 'rol' => 'super', 'cuenta' => $id]);
        }
        $ga = $hacer($id, $cid, $d);
        if (!$sistema) { $o = espejoDe($c); if ($o !== '') { $gm = $hacer(1, $o, $d, $id . ':' . $ga['id']); $ga2 = $ga; $ga2['par'] = '1:' . $gm['id']; guardarGranja($yo + ['callado' => true], $id, $ga, $ga2); } }
    } elseif ($cli !== '') {
        $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND borrado=0 AND tipo='cliente' AND id=?"); $s->execute([$cli]);
        $j = json_decode((string)$s->fetchColumn(), true); if (!$j) throw new Falla('El cliente no existe');
        $hacer(1, $cli, $j);
    } else throw new Falla('Elige el cliente');
    return ['ok' => true];
}
/* borra del todo las cuentas que llevan 30 días en la papelera (una vez al día). La cuenta principal nunca se toca */
function vaciarPapelera(): void {
    global $P;
    if (meta('papeleraDia', '') === gmdate('Y-m-d')) return;
    setMeta('papeleraDia', gmdate('Y-m-d'));
    $s = db()->prepare("SELECT id, nombre FROM {$P}cuentas WHERE id>1 AND activo=0 AND borrada IS NOT NULL AND borrada<?");
    $s->execute([gmdate('Y-m-d H:i:s', time() - PAPELERA_DIAS * 86400)]);
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $id = (int)$c['id']; $db = db();
        // primero queda guardada una copia completa de la cuenta en las copias de seguridad
        if (@file_put_contents(carpetaRespaldos() . '/papelera-' . gmdate('Y-m-d') . '-cuenta' . $id . '.json.gz', gzencode(copiaCuenta($id), 6), LOCK_EX) === false) continue;
        $db->beginTransaction();
        try {
            foreach (['sesiones' => 'usuario', 'avisos' => 'usuario', 'mensajes' => 'para'] as $t => $k) $db->prepare("DELETE x FROM {$P}$t x JOIN {$P}usuarios u ON u.usuario=x.$k WHERE u.cuenta_id=?")->execute([$id]);
            foreach (['usuarios', 'datos', 'prerev', 'prelog', 'previvo'] as $t) $db->prepare("DELETE FROM {$P}$t WHERE cuenta_id=?")->execute([$id]);
            $db->prepare("DELETE FROM {$P}cuentas WHERE id=? AND id>1")->execute([$id]);
            $db->commit();
        } catch (Throwable $e) { $db->rollBack(); continue; }
        actividad(['usuario' => 'sistema', 'nombre' => 'AcuiSuite', 'cuenta' => 1, 'rol' => 'super'], 1, 'Borró', 'cuenta', (string)$id, 'Se venció la papelera de ' . $c['nombre']);
    }
}
/* pone al día los estanques de las granjas de una cuenta (o de un solo cliente) cuando cambia el plan; solo toca las que tenían el número anterior o estaban vacías */
function estanquesCuenta(array $yo, int $cuenta, string $cliente, int $antes, int $ahora, string $plan, int $extra): void {
    global $P;
    $s = db()->prepare("SELECT tipo, json FROM {$P}datos WHERE cuenta_id=? AND borrado=0 AND tipo IN ('cliente','granja')");
    $s->execute([$cuenta]);
    $cs = []; $gs = [];
    foreach ($s as $r) { $j = json_decode((string)$r['json'], true) ?: []; if (!isset($j['id'])) continue; if ($r['tipo'] === 'cliente') $cs[$j['id']] = $j; else $gs[] = $j; }
    if ($cliente === '') { if (count($cs) !== 1) return; $cliente = (string)array_key_first($cs); }
    $mias = array_values(array_filter($gs, fn($g) => (string)($g['clienteId'] ?? '') === $cliente));
    $t = (int)round(microtime(true) * 1000); $L = [];
    if (isset($cs[$cliente])) { $c = $cs[$cliente]; $c['plan'] = $plan; $c['extra'] = $extra; $c['upd'] = $t; $L[] = ['id' => $c['id'], 'tipo' => 'cliente', 'upd' => $t, 'json' => json_encode($c, JSON_UNESCAPED_UNICODE)]; }
    if (count($mias) === 1) {
        $g = $mias[0]; $e = trim((string)($g['estanques'] ?? ''));
        // $antes = -1: el número lo acaba de escribir el dueño, cambia cualquier cantidad (los nombres propios no se tocan)
        if ($ahora > 0 && ($e === '' || (ctype_digit($e) && ($antes < 0 || $e === (string)$antes)))) { $g['estanques'] = (string)$ahora; $g['upd'] = $t; $L[] = ['id' => $g['id'], 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($g, JSON_UNESCAPED_UNICODE)]; }
    }
    if ($L) push($L, ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'], 'rol' => 'super', 'cuenta' => $cuenta]);
}
/* el cliente de una cuenta también queda en Visita y Monitoreo de la cuenta principal, con su granja y sus estanques, para hacerle informes y muestreos.
   Si ya existía (por el enlace guardado, el documento o el correo, y además el mismo nombre o granja) se usa ese mismo y no se duplica. */
/* palabras propias de un nombre (sin tildes ni palabras comunes), para saber si dos registros son de la misma persona o granja */
function palabrasNombre(string $s): array {
    $s = strtr(mb_strtolower($s), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $com = ['granja', 'finca', 'hacienda', 'empresa', 'asociacion', 'cooperativa', 'fundacion', 'piscicola', 'acuicola', 'cuenta', 'cliente', 'sociedad', 'grupo', 'san', 'santa', 'los', 'las', 'del', 'con', 'para', 'por', 'prueba', 'demo', 'sas', 'ltda'];
    return array_values(array_filter(preg_split('/[^a-z0-9]+/', $s) ?: [], fn($w) => strlen($w) > 2 && !in_array($w, $com, true)));
}
function mismaPersona(array $c, array $d, array $cli, array $granjas): bool {
    if (array_intersect(palabrasNombre((string)(($d['cliente'] ?? '') ?: $c['nombre'])), palabrasNombre((string)($cli['nombre'] ?? '')))) return true;
    $mias = palabrasNombre($c['nombre'] . ' ' . ($c['finca'] ?? '') . ' ' . ($d['entidad'] ?? ''));
    foreach ($granjas as $g) if ((string)($g['clienteId'] ?? '') === (string)($cli['id'] ?? '-') && array_intersect($mias, palabrasNombre((string)($g['nombre'] ?? '')))) return true;
    return false;
}
/* $estanques = true solo cuando el dueño acaba de llenar la ficha; con el botón «Agregar a mi Visita y Monitoreo» no se le cambia nada a un cliente que ya existe */
function clienteEspejo(array $yo, int $cuenta, bool $estanques = false): void {
    global $P;
    $c = cuenta($cuenta);
    if (!$c || $cuenta === 1) return;
    $d = leerDatos($c['datos'] ?? '');
    $n = estanquesPlan((string)$c['plan'], (int)$c['extra']);
    $q = db()->query("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND borrado=0 AND tipo='cliente'")->fetchAll(PDO::FETCH_COLUMN);
    $gs = array_map(fn($x) => json_decode((string)$x, true) ?: [], db()->query("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND borrado=0 AND tipo='granja'")->fetchAll(PDO::FETCH_COLUMN));
    $hay = null; $doc = preg_replace('/\W+/', '', (string)($d['nit'] ?? '')); $mail = strtolower((string)$c['correo']);
    foreach ($q as $js) {
        $j = json_decode((string)$js, true) ?: [];
        // el mismo correo o documento no basta: también tiene que coincidir el nombre o la granja
        if (!mismaPersona($c, $d, $j, $gs)) continue;
        if (($d['origen'] ?? '') !== '' && ($j['id'] ?? '') === $d['origen']) { $hay = $j; break; }
        if (($doc !== '' && preg_replace('/\W+/', '', (string)($j['documento'] ?? '')) === $doc) || ($mail !== '' && strtolower((string)($j['correo'] ?? '')) === $mail)) $hay = $hay ?: $j;
    }
    $t = (int)round(microtime(true) * 1000);
    $yo1 = ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'], 'rol' => 'super', 'cuenta' => 1];
    if ($hay) {
        $id = (string)$hay['id'];
        if (!empty($hay['estado']) && empty($c['borrada'])) estadoCliente($yo, $id, '');   // estaba en pausa o en la papelera: vuelve a las listas
        if ($estanques) estanquesCuenta($yo, 1, $id, -1, $n, (string)$c['plan'], (int)$c['extra']);
    } else {
        $id = 'c' . bin2hex(random_bytes(5));
        $mun = trim((string)($d['municipio'] ?? '') . ((($d['departamento'] ?? '') !== '') ? ', ' . $d['departamento'] : ''), ', ');
        $cli = ['id' => $id, 'creado' => $t, 'upd' => $t, 'nombre' => (string)(($d['cliente'] ?? '') ?: $c['nombre']), 'documento' => (string)($d['nit'] ?? ''), 'telefono' => (string)(($d['whatsapp'] ?? '') ?: ($d['telefono'] ?? '')), 'correo' => (string)$c['correo'], 'municipio' => $mun, 'notas' => '', 'plan' => (string)$c['plan'], 'extra' => (int)$c['extra']];
        $gra = ['id' => 'g' . bin2hex(random_bytes(5)), 'clienteId' => $id, 'creado' => $t, 'upd' => $t, 'nombre' => (string)($c['finca'] ?: $c['nombre']), 'vereda' => '', 'municipio' => (string)($d['municipio'] ?? ''), 'especie' => '', 'estanques' => $n ? (string)$n : '', 'lat' => '', 'lon' => '', 'msnm' => ''];
        $gra = ubicarGranja($gra, $d);
        $ga = granjaDe($cuenta, '', (string)$gra['nombre']); if ($ga && count(granjasActivas($cuenta)) === 1) $gra['par'] = $cuenta . ':' . $ga['id'];   // 1.5.110
        push([['id' => $id, 'tipo' => 'cliente', 'upd' => $t, 'json' => json_encode($cli, JSON_UNESCAPED_UNICODE)], ['id' => $gra['id'], 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($gra, JSON_UNESCAPED_UNICODE)]], $yo1);
    }
    if (($d['origen'] ?? '') !== $id) { $d['origen'] = $id; db()->prepare("UPDATE {$P}cuentas SET datos=? WHERE id=?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $cuenta]); }
    try { foreach (granjasActivas($cuenta) as $g) if ($p = parDe($cuenta, $g)) enlazarPar($yo, $cuenta, $g, $p[0], $p[1], false); } catch (Throwable $e) {}
}
/* El dueño crea cuentas nuevas (con su super usuario) y edita cualquiera; el super usuario solo cambia el nombre de la suya */
function saveCuenta(array $yo, array $n): array {
    global $P;
    $id = (int)($n['id'] ?? 0);
    $nombre = trim(mb_substr((string)($n['nombre'] ?? ''), 0, 120));
    if ($nombre === '') throw new Falla('Escribe el nombre de la granja o empresa');
    if (!esDueno($yo)) {
        if ($yo['rol'] !== 'super' || $id !== (int)$yo['cuenta']) throw new Falla('Solo el super usuario puede cambiar el nombre de su cuenta');
        $v0 = leerDatos(cuenta($id)['datos'] ?? ''); $n2 = array_intersect_key(is_array($n['datos'] ?? null) ? $n['datos'] : [], ['lat' => 1, 'lon' => 1, 'zona' => 1]);
        db()->prepare("UPDATE {$P}cuentas SET nombre=?, datos=? WHERE id=?")->execute([$nombre, json_encode(mezclarDatos($v0, $n2, DATOS_CUENTA), JSON_UNESCAPED_UNICODE), $id]);
        if ($n2) try { ubicarCuenta($yo, $id, $v0); } catch (Throwable $e) {}
        return ['ok' => true, 'cuenta' => pubCuenta(cuenta($id))];
    }
    $antes = $id ? cuenta($id) : null;
    if ($id && !$antes) throw new Falla('La cuenta no existe');
    $correo = strtolower(trim((string)($n['correo'] ?? ($antes['correo'] ?? ''))));
    if (!correoValido($correo)) throw new Falla('El correo no es válido');
    $nota = mb_substr((string)($n['nota'] ?? ($antes['nota'] ?? '')), 0, 255);
    if ($id) {
        $activo = ($n['activo'] ?? true) !== false || $id === 1 ? 1 : 0;
        [$plan, $extra, $finca] = leerPlan($n, $antes);
        $dat = json_encode(mezclarDatos(leerDatos($antes['datos'] ?? ''), is_array($n['datos'] ?? null) ? $n['datos'] : [], DATOS_CUENTA), JSON_UNESCAPED_UNICODE);
        db()->prepare("UPDATE {$P}cuentas SET nombre=?, correo=?, nota=?, activo=?, plan=?, extra=?, finca=?, datos=? WHERE id=?")->execute([$nombre, $correo, $nota, $activo, $plan, $extra, $finca, $dat, $id]);
        // demostración: extender (+días desde hoy o desde el vencimiento, lo que sea mayor) o convertir en cuenta normal
        $ext = (int)($n['extender'] ?? 0);
        if ($id !== 1 && !empty($n['sinVence'])) db()->prepare("UPDATE {$P}cuentas SET vence=NULL WHERE id=?")->execute([$id]);
        elseif ($id !== 1 && $ext > 0 && $ext <= 60) {
            $base = max(time(), !empty($antes['vence']) ? strtotime($antes['vence'] . ' UTC') : 0);
            db()->prepare("UPDATE {$P}cuentas SET vence=? WHERE id=?")->execute([gmdate('Y-m-d H:i:s', $base + $ext * 86400), $id]);
        }
        planFechas($yo, $id, $n);
        // si cambió el número de estanques, se actualiza en la finca de la cuenta y en el cliente de Visita y Monitoreo de la cuenta principal
        $nv = estanquesPlan($plan, $extra); $vj = estanquesPlan((string)($antes['plan'] ?? ''), (int)($antes['extra'] ?? 0));
        if ($id !== 1) try {
            if ($nv !== $vj) estanquesCuenta($yo, $id, '', $vj, $nv, $plan, $extra);
            if (!empty($n['espejo'])) clienteEspejo($yo, $id, true);
            elseif ($nv !== $vj && (string)(leerDatos($dat)['origen'] ?? '') !== '') clienteEspejo($yo, $id, true);
            ubicarCuenta($yo, $id, leerDatos($antes['datos'] ?? ''));
        } catch (Throwable $e) {}
        if (!$activo) db()->prepare("DELETE s FROM {$P}sesiones s JOIN {$P}usuarios u ON u.usuario=s.usuario WHERE u.cuenta_id=?")->execute([$id]);
        return ['ok' => true, 'cuenta' => pubCuenta(cuenta($id))];
    }
    // cuenta nueva + su super usuario
    $su = is_array($n['super'] ?? null) ? $n['super'] : [];
    $suUsuario = strtolower(trim((string)($su['usuario'] ?? $correo)));
    if ($suUsuario === '') throw new Falla('Escribe el correo del super usuario de la cuenta');
    if (usuario($suUsuario)) { $cx = cuenta((int)usuario($suUsuario)['cuenta_id']); throw new Falla(!empty($cx['borrada']) ? 'Ese correo es de «' . $cx['nombre'] . '», que está en la Papelera. Recupérala desde Clientes › Papelera.' : 'Ya existe un usuario con ese correo o nombre de usuario'); }
    $db = db();
    $db->beginTransaction();
    try {
        $dias = (int)($n['dias'] ?? 0);
        $vence = in_array($dias, [1, 3, 7], true) ? gmdate('Y-m-d H:i:s', time() + $dias * 86400) : null;
        [$plan, $extra, $finca] = leerPlan($n, null);
        $dc = mezclarDatos([], is_array($n['datos'] ?? null) ? $n['datos'] : [], DATOS_CUENTA);
        $db->prepare("INSERT INTO {$P}cuentas (nombre,correo,activo,nota,vence,plan,extra,finca,creado,datos) VALUES (?,?,1,?,?,?,?,?,?,?)")->execute([$nombre, $correo, $nota, $vence, $plan, $extra, $finca, ahora(), json_encode($dc, JSON_UNESCAPED_UNICODE)]);
        $nuevo = (int)$db->lastInsertId();
        if (!$vence && isset(DURACIONES[$plan]) && (int)($n['meses'] ?? 0) > 0) planFechas($yo, $nuevo, ['planAccion' => 'iniciar', 'meses' => (int)$n['meses']]);
        $r = saveUser($yo, ['usuario' => $suUsuario, 'correo' => (string)($su['correo'] ?? $correo), 'nombre' => (string)(($su['nombre'] ?? '') ?: ($dc['cliente'] ?? '')),
            'clave' => (string)($su['clave'] ?? ''), 'rol' => 'super', 'cuenta' => $nuevo, 'enviar' => false,
            'whatsapp' => (string)($su['whatsapp'] ?? ($dc['whatsapp'] ?? '')), 'telefono' => (string)($dc['telefono'] ?? ''), 'cargo' => (string)($su['cargo'] ?? ''), 'profesion' => (string)($su['profesion'] ?? '')]);
        $db->commit();
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
    // la finca de la cuenta queda creada en la suite (Visita y Monitoreo) con los estanques del plan
    if ($finca !== '') {
        try {
            $t = (int)round(microtime(true) * 1000); $cid = 'c' . bin2hex(random_bytes(5)); $gid = 'g' . bin2hex(random_bytes(5));
            $nest = estanquesPlan($plan, $extra);
            $cli = ['id' => $cid, 'creado' => $t, 'upd' => $t, 'nombre' => (string)(($dc['cliente'] ?? '') ?: ($r['user']['nombre'] ?: $nombre)), 'documento' => (string)($dc['nit'] ?? ''), 'telefono' => (string)(($dc['whatsapp'] ?? '') ?: ($dc['telefono'] ?? '')), 'correo' => (string)($r['user']['correo'] ?? ''), 'municipio' => trim((string)($dc['municipio'] ?? '') . ((($dc['departamento'] ?? '') !== '') ? ', ' . $dc['departamento'] : ''), ', '), 'notas' => '', 'plan' => $plan, 'extra' => $extra];
            $gra = ['id' => $gid, 'clienteId' => $cid, 'creado' => $t, 'upd' => $t, 'nombre' => $finca, 'vereda' => '', 'municipio' => (string)($dc['municipio'] ?? ''), 'especie' => '', 'estanques' => $nest ? (string)$nest : '', 'lat' => '', 'lon' => '', 'msnm' => ''];
            $gra = ubicarGranja($gra, $dc);
            push([['id' => $cid, 'tipo' => 'cliente', 'upd' => $t, 'json' => json_encode($cli, JSON_UNESCAPED_UNICODE)],
                  ['id' => $gid, 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($gra, JSON_UNESCAPED_UNICODE)]],
                 ['usuario' => $suUsuario, 'nombre' => (string)($r['user']['nombre'] ?? ''), 'rol' => 'super', 'cuenta' => $nuevo]);
        } catch (Throwable $e) { /* la cuenta queda creada aunque falle la finca */ }
    }
    if (($n['espejo'] ?? false)) { try { clienteEspejo($yo, $nuevo, true); ubicarCuenta($yo, $nuevo, []); } catch (Throwable $e) {} }
    $res = ['ok' => true, 'cuenta' => pubCuenta(cuenta($nuevo)), 'user' => $r['user']];
    $aj = ajustesCorreo();
    $res['resumen'] = ['vence' => (string)(cuenta($nuevo)['vence'] ?? ''), 'url' => urlSuite(), 'asunto' => (string)$aj['asunto'], 'mensaje' => mensajeBienvenida((string)$aj['mensaje'], $nuevo), 'remitente' => (string)$aj['remitente'], 'nivel' => nivelTxt('super', $nuevo)];
    if (!empty($n['enviar'])) {
        $mail = (string)($r['user']['correo'] ?? '');
        if ($mail === '') $res['correo'] = 'El super usuario no tiene correo: no se envió la bienvenida.';
        else {
            try { bienvenida($mail, (string)$r['user']['nombre'], $suUsuario, (string)($su['clave'] ?? ''), 'super', $nombre, (string)(cuenta($nuevo)['vence'] ?? ''), $nuevo); $res['correo'] = 'enviado'; }
            catch (Throwable $e) { $res['correo'] = 'No se pudo enviar el correo: ' . $e->getMessage(); }
        }
    }
    return $res;
}

/* ---------- correo de bienvenida ---------- */
function ajustesCorreo(): array {
    global $CFG;
    $g = json_decode(meta('correo', '{}') ?? '{}', true) ?: [];
    $d = ['remitente' => '', 'nombre' => 'AcuiSuite', 'clave' => '', 'servidor' => 'smtp.hostinger.com', 'puerto' => 465, 'seguridad' => 'ssl',
          'asunto' => 'Tu acceso a AcuiSuite',
          'mensaje' => "Te damos la bienvenida a AcuiSuite, las herramientas para tu granja acuícola: informes de visita, formulación de alimento, calidad de agua, volumen de estanques, proyección de cultivo y embutidos de pescado."];
    $a = array_merge($d, array_filter($g, fn($v) => $v !== null && $v !== ''));
    foreach (['remitente' => 'correo_remitente', 'nombre' => 'correo_nombre', 'clave' => 'smtp_clave', 'servidor' => 'smtp_servidor', 'puerto' => 'smtp_puerto', 'seguridad' => 'smtp_seguridad'] as $k => $ck) {
        if (!empty($CFG[$ck])) $a[$k] = $CFG[$ck];
    }
    return $a;
}
/* logo de AcuiSuite para el encabezado de los correos (dirección completa: los correos no muestran imágenes con ruta relativa) */
function logoCorreo(int $t = 56): string {
    $src = htmlspecialchars(urlSuite() . 'iconos/acuisuite4-192.png?v=4', ENT_QUOTES, 'UTF-8');
    return '<img src="' . $src . '" width="' . $t . '" height="' . $t . '" alt="AcuiSuite" style="display:block;width:' . $t . 'px;height:' . $t . 'px;border:0;border-radius:' . round($t * .22) . 'px">';
}
/* fecha UTC de la base de datos en hora de Colombia, p. ej. 21 dic 2026, 3:40 p. m. */
function fechaCorta(string $utc): string {
    $t = strtotime($utc . ' UTC');
    if (!$t) return $utc;
    $t -= 5 * 3600;
    $m = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][(int)gmdate('n', $t) - 1];
    $h = (int)gmdate('G', $t);
    return gmdate('j', $t) . " $m " . gmdate('Y', $t) . ', ' . (($h % 12) ?: 12) . gmdate(':i', $t) . ($h < 12 ? ' a. m.' : ' p. m.');
}
/* 1.5.109: el mensaje de bienvenida es el mismo para todos; la línea del regalo de AcuiSoft Fish solo va a quien la tiene,
   y cada tipo de cuenta lleva su propia línea (honoraria = cortesía, profesional, obsequio o AcuiSoft Fish) */
function mensajeBienvenida(string $base, int $cid): string {
    $c = $cid > 1 ? cuenta($cid) : null;
    $plan = (string)($c['plan'] ?? '');
    $demo = $c && (string)($c['vence'] ?? '') !== '';
    $regalo = $c && !$demo && $plan !== 'honoraria' && (esDeFish($cid) || esObsequio($plan, (int)($c['meses'] ?? 0)));
    $esRegalo = fn(string $l) => preg_match('/acuisoft\s*fish/iu', $l) && preg_match('/🎁|obsequi|beneficio|gratis|gratuit|regalo|incluid/iu', $l);
    $L = preg_split('/\R/u', $base); $suyas = [];
    foreach ($L as $i => $l) if ($esRegalo($l)) { $suyas[] = $l; unset($L[$i]); }
    $m = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $L)));
    if ($regalo) $extra = $suyas ? implode("\n", $suyas) : (esDeFish($cid) ? '🎁 Esta suite completa es un beneficio incluido de forma gratuita con tu suscripción activa a AcuiSoft Fish.' : '🎁 AcuiSuite va de obsequio durante todo el año de tu plan.');
    elseif ($c && $plan === 'honoraria') $extra = '🤝 Tu cuenta es de cortesía como colaborador: no tiene ningún costo.';
    elseif ($c && $plan === 'profesional' && !$demo) $extra = '💼 Con tu Plan Profesional manejas tus clientes y sus granjas sin límite.';
    else $extra = '';
    return $extra !== '' ? $m . "\n\n" . $extra : $m;
}
function bienvenida(string $para, string $nombre, string $usuario, string $clave, string $rol, string $cuenta, string $vence = '', int $cid = 1): void {
    $a = ajustesCorreo();
    $a['mensaje'] = mensajeBienvenida((string)$a['mensaje'], $cid);
    $url = urlSuite();
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $nivel = nivelTxt($rol, $cid);
    $html = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a">'
      . '<div style="max-width:560px;margin:0 auto;padding:24px 14px">'
      . '<div style="background:linear-gradient(135deg,#08377a,#0d58b0 45%,#00a6c9);color:#fff;border-radius:16px 16px 0 0;padding:22px 24px">'
      . '<table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse:collapse"><tr><td style="padding:0 14px 0 0;vertical-align:middle">' . logoCorreo() . '</td><td style="vertical-align:middle;color:#fff"><div style="font-size:26px;font-weight:800;font-style:italic">Acui<span style="color:#9fe8ff">Suite</span></div><div style="opacity:.9">Herramientas para la acuicultura</div></td></tr></table></div>'
      . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:22px 24px;border:1px solid #d5e1ea;border-top:0">'
      . '<p style="font-size:16px">Hola <b>' . $e($nombre) . '</b>,</p>'
      . '<p style="line-height:1.5">' . nl2br($e($a['mensaje'])) . '</p>'
      . '<table style="width:100%;border-collapse:collapse;margin:16px 0;background:#f2f7fb;border-radius:12px">'
      . ($cuenta !== '' ? '<tr><td style="padding:8px 14px;color:#4f6370">Cuenta</td><td style="padding:8px 14px"><b>' . $e($cuenta) . '</b></td></tr>' : '')
      . '<tr><td style="padding:8px 14px;color:#4f6370">Usuario</td><td style="padding:8px 14px"><b>' . $e($usuario) . '</b></td></tr>'
      . '<tr><td style="padding:8px 14px;color:#4f6370">Contraseña</td><td style="padding:8px 14px"><b style="font-family:Consolas,monospace;font-size:16px">' . $e($clave) . '</b></td></tr>'
      . '<tr><td style="padding:8px 14px;color:#4f6370">Nivel</td><td style="padding:8px 14px">' . $e($nivel) . '</td></tr>'
      . ($vence !== '' ? '<tr><td style="padding:8px 14px;color:#4f6370">Acceso de demostración</td><td style="padding:8px 14px"><b>Hasta el ' . $e(fechaCorta($vence)) . '</b></td></tr>' : '') . '</table>'
      . '<p style="text-align:center;margin:22px 0"><a href="' . $e($url) . '" style="display:inline-block;background:#0d58b0;color:#fff;text-decoration:none;font-weight:700;padding:13px 26px;border-radius:12px">Entrar a AcuiSuite</a></p>'
      . '<p style="font-size:13px;color:#4f6370;line-height:1.5">También puedes abrir: ' . $e($url) . '<br>Por seguridad, cambia tu contraseña al entrar (menú de tu nombre › <b>Cambiar contraseña</b>). '
      . 'Puedes instalar AcuiSuite en tu celular desde la misma página.</p></div>'
      . '<p style="text-align:center;font-size:12px;color:#4f6370">© AcuiSuite 2026 · Agroindustriales de la Guajira · Todos los derechos reservados</p></div></body></html>';
    $texto = "Hola $nombre,\n\n{$a['mensaje']}\n\n" . ($cuenta !== '' ? "Cuenta: $cuenta\n" : '') . "Usuario: $usuario\nContraseña: $clave\nNivel: $nivel\n" . ($vence !== '' ? 'Acceso de demostración hasta el ' . fechaCorta($vence) . "\n" : '') . "\nEntra aquí: $url\n\nPor seguridad, cambia tu contraseña al entrar.\n\n© AcuiSuite 2026 · Agroindustriales de la Guajira · Todos los derechos reservados\n";
    enviarCorreo($a, $para, $nombre, (string)$a['asunto'], $html, $texto);
}

/* ---------- mensaje al equipo de trabajo (Panel): se guarda el borrador y se envía por correo a los elegidos ---------- */
function mensajeEquipo(array $yo, array $r): array {
    global $P;
    puedeUsuarios($yo);
    $c = esDueno($yo) ? (int)($r['cuenta'] ?? 1) : (int)$yo['cuenta'];
    $k = 'msgEquipo:' . $c;
    $m = is_array($r['mensaje'] ?? null) ? $r['mensaje'] : null;
    if ($m === null) return ['ok' => true, 'mensaje' => json_decode(meta($k, '{}') ?? '{}', true) ?: new stdClass()];
    $asunto = trim(mb_substr((string)($m['asunto'] ?? ''), 0, 150));
    $texto = trim(mb_substr((string)($m['texto'] ?? ''), 0, 5000));
    setMeta($k, json_encode(['asunto' => $asunto, 'texto' => $texto], JSON_UNESCAPED_UNICODE));
    $para = array_slice(array_values(array_filter((array)($r['para'] ?? []), 'is_string')), 0, 200);
    if (!$para) return ['ok' => true, 'enviados' => 0, 'fallas' => []];
    if ($texto === '') throw new Falla('Escribe el mensaje');
    $a = ajustesCorreo();
    $e = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
    $n = 0; $fallas = [];
    foreach ($para as $us) {
        $u = $us === 'admin' ? admin() : usuario(strtolower($us));
        if (!$u || ($us !== 'admin' && (int)$u['cuenta_id'] !== $c)) continue;
        $mail = (string)($u['correo'] ?? '');
        $nom = (string)($u['nombre'] ?: $us);
        if (!correoValido($mail) || $mail === '') { $fallas[] = $nom . ' (sin correo)'; continue; }
        $html = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a"><div style="max-width:560px;margin:0 auto;padding:24px 14px">'
          . '<div style="background:linear-gradient(135deg,#0067FF,#00C2FF);color:#fff;border-radius:16px 16px 0 0;padding:20px 24px"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="padding:0 14px 0 0">' . logoCorreo() . '</td><td style="color:#fff"><div style="font-size:24px;font-weight:800;font-style:italic">Acui<span style="color:#d8f6ff">Suite</span></div><div style="opacity:.9">Mensaje para el equipo de trabajo</div></td></tr></table></div>'
          . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:22px 24px;border:1px solid #d5e1ea;border-top:0"><p style="font-size:16px">Hola <b>' . $e($nom) . '</b>,</p><p style="line-height:1.55">' . nl2br($e($texto)) . '</p>'
          . '<p style="font-size:13px;color:#4f6370">Enviado por ' . $e($yo['nombre'] ?: $yo['usuario']) . ' desde AcuiSuite · ' . $e(urlSuite()) . '</p></div>'
          . '<p style="text-align:center;font-size:12px;color:#4f6370">© AcuiSuite 2026 · Agroindustriales de la Guajira · Todos los derechos reservados</p></div></body></html>';
        try { enviarCorreo($a, $mail, $nom, $asunto !== '' ? $asunto : 'Mensaje del equipo de AcuiSuite', $html, "Hola $nom,\n\n$texto\n\n" . urlSuite()); $n++; }
        catch (Throwable $ex) { $fallas[] = $nom . ' (' . mb_substr($ex->getMessage(), 0, 80) . ')'; }
    }
    actividad($yo, $c, 'Envió', 'mensaje', 'equipo', $n . ' correo' . ($n === 1 ? '' : 's'));
    return ['ok' => true, 'enviados' => $n, 'fallas' => $fallas];
}

/* ---------- mensajes dentro de la aplicación: salen en el botón «Mensajes» de arriba en toda la suite ----------
   El dueño le escribe a cualquier usuario; el super usuario y el administrador, solo a los de su cuenta. */
function mensajesDestinos(array $yo): array {
    global $P;
    puedeUsuarios($yo);
    $s = db()->prepare("SELECT u.usuario, u.nombre, u.rol, u.cuenta_id, c.nombre AS cuenta FROM {$P}usuarios u JOIN {$P}cuentas c ON c.id=u.cuenta_id
        WHERE u.activo=1 AND c.activo=1 AND u.usuario<>?" . (esDueno($yo) ? '' : ' AND u.cuenta_id=?') . " ORDER BY c.id=1 DESC, c.nombre, u.nombre");
    $s->execute(esDueno($yo) ? [$yo['usuario']] : [$yo['usuario'], (int)$yo['cuenta']]);
    $L = [];
    if ($yo['usuario'] !== 'admin' && (int)$yo['cuenta'] === 1) $L[] = ['usuario' => 'admin', 'nombre' => admin()['nombre'] ?: 'Administrador', 'rol' => 'super', 'cuenta' => 1, 'cuentaNombre' => (string)(cuenta(1)['nombre'] ?? '')];
    foreach ($s as $u) $L[] = ['usuario' => $u['usuario'], 'nombre' => $u['nombre'] !== '' ? $u['nombre'] : $u['usuario'], 'rol' => $u['rol'], 'cuenta' => (int)$u['cuenta_id'], 'cuentaNombre' => (string)$u['cuenta']];
    // quién tiene los avisos activados en algún equipo
    try { $av = array_flip(db()->query("SELECT DISTINCT usuario FROM {$P}avisos")->fetchAll(PDO::FETCH_COLUMN)); foreach ($L as &$x) $x['avisos'] = isset($av[$x['usuario']]); unset($x); } catch (Throwable $e) {}
    return ['ok' => true, 'usuarios' => $L];
}
function mensajeEnviar(array $yo, array $r): array {
    global $P;
    puedeUsuarios($yo);
    $asunto = trim(mb_substr((string)($r['asunto'] ?? ''), 0, 150));
    $texto = trim(mb_substr((string)($r['texto'] ?? ''), 0, 5000));
    if ($texto === '') throw new Falla('Escribe el mensaje');
    // solo entran los usuarios a los que esta persona sí puede escribirles
    $puede = [];
    foreach (mensajesDestinos($yo)['usuarios'] as $u) $puede[$u['usuario']] = $u;
    $para = [];
    foreach ((array)($r['para'] ?? []) as $x) if (is_string($x) && isset($puede[$x])) $para[$x] = $puede[$x];
    if (!$para) throw new Falla('Elige al menos a una persona');
    $lote = bin2hex(random_bytes(8));
    $db = db();
    $db->beginTransaction();
    try {
        $s = $db->prepare("INSERT INTO {$P}mensajes (lote,de,de_nombre,para,para_nombre,asunto,texto,creado) VALUES (?,?,?,?,?,?,?,?)");
        $de = mb_substr((string)($yo['nombre'] ?: ($yo['usuario'] === 'admin' ? 'Administrador' : $yo['usuario'])), 0, 80);
        $t = ahora();
        foreach ($para as $x => $u) $s->execute([$lote, $yo['usuario'], $de, $x, mb_substr($u['nombre'], 0, 80), $asunto, $texto, $t]);
        $db->commit();
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
    $n = count($para);
    actividad($yo, (int)$yo['cuenta'], 'Envió', 'mensaje', $lote, 'Por la aplicación a ' . $n . ' persona' . ($n === 1 ? '' : 's') . ($asunto !== '' ? ': ' . $asunto : ''));
    $av = avisarMensaje(array_keys($para), $lote, $de, $asunto, $texto);
    return ['ok' => true, 'enviados' => $n] + $av;
}
/* ---------- avisos (notificaciones) en el celular, la tablet y el computador, aunque AcuiSuite esté cerrada ----------
   Navegadores: Web Push estándar (RFC 8291 y 8292) con llaves propias; no usa Firebase ni cuentas externas. App de Android: ella misma pregunta cada 15 minutos. */
function b64u(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }
function deB64u(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)); }
/* llave pública P-256 (65 bytes) en formato PEM */
function pemPublica(string $p): string { return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $p), 64, "\n") . "-----END PUBLIC KEY-----\n"; }
function llaveP256(): array {
    $k = @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$k) throw new Falla('El servidor no puede crear las llaves de los avisos (falta openssl)');
    $d = openssl_pkey_get_details($k);
    return [$k, "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT)];
}
/* llaves de los avisos: se crean una sola vez. No se deben borrar: con otras llaves cada equipo tendría que activarlos de nuevo */
function llavesAvisos(): array {
    $g = json_decode(meta('avisosLlaves', '') ?? '', true);
    if (is_array($g) && !empty($g['pem']) && !empty($g['pub'])) return $g;
    [$k, $pub] = llaveP256();
    if (!openssl_pkey_export($k, $pem)) throw new Falla('El servidor no puede crear las llaves de los avisos');
    $g = ['pem' => $pem, 'pub' => b64u($pub)];
    setMeta('avisosLlaves', json_encode($g));
    return $g;
}
/* contenido cifrado para un navegador (aes128gcm): solo ese equipo lo puede leer */
function cifrarAviso(string $texto, string $ua, string $auth): string {
    [$k, $mia] = llaveP256();
    $sec = openssl_pkey_derive(pemPublica($ua), $k, 32);
    if ($sec === false) throw new Falla('Llave del equipo inválida');
    $ikm = hash_hkdf('sha256', str_pad($sec, 32, "\0", STR_PAD_LEFT), 32, "WebPush: info\0" . $ua . $mia, $auth);
    $sal = random_bytes(16);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $sal);
    $non = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $sal);
    $tag = '';
    $c = openssl_encrypt($texto . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $non, $tag);
    return $sal . pack('N', 4096) . chr(65) . $mia . $c . $tag;
}
/* firma que identifica a este servidor ante el servicio de avisos del navegador (VAPID) */
function firmaAvisos(string $destino): string {
    $g = llavesAvisos(); $u = parse_url($destino);
    $t = b64u('{"typ":"JWT","alg":"ES256"}') . '.' . b64u(json_encode(['aud' => $u['scheme'] . '://' . $u['host'], 'exp' => time() + 43200, 'sub' => rtrim(urlSuite(), '/')], JSON_UNESCAPED_SLASHES));
    openssl_sign($t, $der, $g['pem'], OPENSSL_ALGO_SHA256);
    $o = 3; $rs = '';
    for ($i = 0; $i < 2; $i++) { $l = ord($der[$o]); $rs .= str_pad(ltrim(substr($der, $o + 1, $l), "\0"), 32, "\0", STR_PAD_LEFT); $o += $l + 2; }
    return 'vapid t=' . $t . '.' . b64u($rs) . ', k=' . $g['pub'];
}
/* solo los servicios de avisos de los navegadores conocidos */
function destinoAvisos(string $e): bool {
    $u = parse_url($e); $h = strtolower((string)($u['host'] ?? ''));
    return strlen($e) < 1500 && ($u['scheme'] ?? '') === 'https' && !isset($u['port']) && !isset($u['user']) && (bool)preg_match('/(^|\.)(googleapis\.com|push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com)$/', $h);
}
function avisosActivar(array $yo, array $r): array {
    global $P;
    $s = is_array($r['equipo'] ?? null) ? $r['equipo'] : [];
    $e = (string)($s['endpoint'] ?? ''); $p = (string)($s['p256dh'] ?? ''); $a = (string)($s['auth'] ?? '');
    if (!destinoAvisos($e) || strlen(deB64u($p)) !== 65 || strlen(deB64u($a)) !== 16) throw new Falla('Este navegador no entregó datos válidos para los avisos');
    db()->prepare("INSERT INTO {$P}avisos (usuario,tipo,hash,destino,p256dh,auth,equipo,creado,usado) VALUES (?,'web',?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE usuario=VALUES(usuario), destino=VALUES(destino), p256dh=VALUES(p256dh), auth=VALUES(auth), equipo=VALUES(equipo), usado=VALUES(usado)")
        ->execute([$yo['usuario'], hash('sha256', $e), $e, $p, $a, mb_substr((string)($s['nombre'] ?? ''), 0, 80), ahora(), ahora()]);
    // máximo 20 equipos por persona: se quedan los que se usaron de últimos
    $q = db()->prepare("SELECT id FROM {$P}avisos WHERE usuario=? ORDER BY usado DESC, id DESC LIMIT 100"); $q->execute([$yo['usuario']]);
    foreach (array_slice($q->fetchAll(PDO::FETCH_COLUMN), 20) as $x) db()->prepare("DELETE FROM {$P}avisos WHERE id=?")->execute([$x]);
    return ['ok' => true];
}
function avisosQuitar(array $yo, array $r): array {
    global $P;
    db()->prepare("DELETE FROM {$P}avisos WHERE usuario=? AND hash=?")->execute([$yo['usuario'], hash('sha256', (string)($r['endpoint'] ?? ''))]);
    return ['ok' => true];
}
/* manda un aviso a todos los equipos de esas personas. Devuelve cuántos equipos lo recibieron */
function avisarEquipos(array $usuarios, array $msj): int {
    global $P;
    if (!$usuarios || !function_exists('curl_multi_init')) return 0;
    $n = 0; $malos = [];
    // se suelta el turno de la base de datos: los demás pueden seguir trabajando mientras salen los avisos
    try { db()->query("SELECT RELEASE_LOCK('acuivisita_{$P}')"); } catch (Throwable $e) {}
    $txt = json_encode($msj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $q = db()->prepare("SELECT * FROM {$P}avisos WHERE tipo='web' AND usuario IN (" . implode(',', array_fill(0, count($usuarios), '?')) . ") ORDER BY usado DESC LIMIT 1500");
    $q->execute(array_values($usuarios));
    foreach (array_chunk($q->fetchAll(PDO::FETCH_ASSOC), 60) as $grupo) {
        $mh = curl_multi_init(); $hs = [];
        foreach ($grupo as $d) {
            try {
                $c = cifrarAviso($txt, deB64u($d['p256dh']), deB64u($d['auth']));
                $h = curl_init($d['destino']);
                curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $c, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: 604800', 'Urgency: high', 'Authorization: ' . firmaAvisos($d['destino'])]]);
                curl_multi_add_handle($mh, $h); $hs[] = [$h, $d];
            } catch (Throwable $e) { $malos[] = $d['id']; }
        }
        do { $s = curl_multi_exec($mh, $act); if ($act) curl_multi_select($mh, 1); } while ($act && $s === CURLM_OK);
        foreach ($hs as [$h, $d]) {
            $c = (int)curl_getinfo($h, CURLINFO_RESPONSE_CODE);
            if ($c >= 200 && $c < 300) $n++; elseif ($c === 404 || $c === 410) $malos[] = $d['id'];   // ese equipo ya no recibe avisos
            curl_multi_remove_handle($mh, $h); curl_close($h);
        }
        curl_multi_close($mh);
    }
    foreach ($malos as $x) db()->prepare("DELETE FROM {$P}avisos WHERE id=?")->execute([$x]);
    return $n;
}
function avisarMensaje(array $para, string $lote, string $de, string $asunto, string $texto): array {
    global $P;
    try {
        $n = avisarEquipos($para, ['t' => $asunto !== '' ? $asunto : 'Mensaje de ' . $de, 'c' => ($asunto !== '' ? $de . ': ' : '') . mb_substr($texto, 0, 400), 'id' => $lote, 'u' => '?mensajes=1']);
        $q = db()->prepare("SELECT COUNT(*) FROM {$P}avisos WHERE tipo='app' AND usado>? AND usuario IN (" . implode(',', array_fill(0, count($para), '?')) . ")");
        $q->execute(array_merge([gmdate('Y-m-d H:i:s', time() - 7 * 86400)], array_values($para)));
        return ['equipos' => $n, 'apps' => (int)$q->fetchColumn()];
    } catch (Throwable $e) { return ['equipos' => 0, 'apps' => 0]; }   // el mensaje ya quedó en la campana
}
/* la app de Android pregunta si hay mensajes nuevos para mostrarlos como notificación */
function avisosApp(array $yo, array $r): array {
    global $P;
    $h = hash('sha256', 'app:' . (string)($r['equipo'] ?? '') . ':' . $yo['usuario']);
    db()->prepare("INSERT INTO {$P}avisos (usuario,tipo,hash,destino,equipo,creado,usado) VALUES (?,'app',?,'',?,?,?) ON DUPLICATE KEY UPDATE usado=VALUES(usado), equipo=VALUES(equipo)")
        ->execute([$yo['usuario'], $h, mb_substr('App de Android ' . (string)($r['version'] ?? ''), 0, 80), ahora(), ahora()]);
    $s = db()->prepare("SELECT id, de_nombre, asunto, texto FROM {$P}mensajes WHERE para=? AND leido IS NULL AND id>? ORDER BY id DESC LIMIT 5");
    $s->execute([$yo['usuario'], (int)($r['desde'] ?? 0)]);
    $L = [];
    foreach (array_reverse($s->fetchAll(PDO::FETCH_ASSOC)) as $m) $L[] = ['id' => (int)$m['id'], 'titulo' => $m['asunto'] !== '' ? $m['asunto'] : 'Mensaje de ' . $m['de_nombre'], 'texto' => ($m['asunto'] !== '' ? $m['de_nombre'] . ': ' : '') . mb_substr((string)$m['texto'], 0, 400)];
    return ['ok' => true, 'mensajes' => $L];
}
/* borra del servidor los instaladores viejos de la app (deja el actual y el anterior) */
function limpiarApks(): void {
    if (meta('apksLimpios', '') === AV_VERSION) return;
    $d = __DIR__ . '/../descargas'; $j = json_decode((string)@file_get_contents($d . '/app.json'), true);
    $act = basename((string)($j['apk'] ?? ''));
    if ($act !== '' && is_file("$d/$act")) {
        $L = array_values(array_filter(array_map('basename', glob("$d/AcuiSuite-*.apk") ?: []), fn($f) => $f !== $act && preg_match('/^AcuiSuite-[\d.]+\.apk$/', $f)));
        natsort($L); $L = array_values($L); array_pop($L);
        foreach ($L as $f) @unlink("$d/$f");
    }
    setMeta('apksLimpios', AV_VERSION);
}
function mensajesEnviados(array $yo): array {
    global $P;
    puedeUsuarios($yo);
    $s = db()->prepare("SELECT lote FROM {$P}mensajes WHERE de=? GROUP BY lote ORDER BY MAX(id) DESC LIMIT 200");
    $s->execute([$yo['usuario']]);
    $L = [];
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $l) $L[$l] = null;
    if ($L) {
        $q = db()->prepare("SELECT lote, para, para_nombre, asunto, texto, creado, leido FROM {$P}mensajes WHERE de=? AND lote IN (" . implode(',', array_fill(0, count($L), '?')) . ") ORDER BY para_nombre");
        $q->execute(array_merge([$yo['usuario']], array_map('strval', array_keys($L))));
        foreach ($q as $m) {
            if (!$L[$m['lote']]) $L[$m['lote']] = ['lote' => $m['lote'], 'asunto' => $m['asunto'], 'texto' => $m['texto'], 'creado' => $m['creado'], 'para' => []];
            $L[$m['lote']]['para'][] = ['nombre' => $m['para_nombre'] ?: $m['para'], 'leido' => (string)($m['leido'] ?? '')];
        }
    }
    return ['ok' => true, 'mensajes' => array_values(array_filter($L))];
}
function mensajeBorrar(array $yo, string $lote): array {
    global $P;
    puedeUsuarios($yo);
    $s = db()->prepare("DELETE FROM {$P}mensajes WHERE lote=? AND de=?");
    $s->execute([$lote, $yo['usuario']]);
    if ($s->rowCount()) actividad($yo, (int)$yo['cuenta'], 'Borró', 'mensaje', $lote, 'Mensaje de la aplicación');
    return ['ok' => true];
}
/* los mensajes se borran solos: de la campana, 7 días después de leerlos; y del todo (también de Enviados), a los 90 días de enviados */
const MSJ_LEIDO_DIAS = 7;
const MSJ_TOTAL_DIAS = 90;
function limpiarMensajes(): void {
    global $P;
    if (meta('mensajesLimpios', '') === gmdate('Y-m-d')) return;
    setMeta('mensajesLimpios', gmdate('Y-m-d'));
    db()->prepare("UPDATE {$P}mensajes SET quitado=1 WHERE quitado=0 AND leido IS NOT NULL AND leido<?")->execute([gmdate('Y-m-d H:i:s', time() - MSJ_LEIDO_DIAS * 86400)]);
    db()->prepare("DELETE FROM {$P}mensajes WHERE creado<?")->execute([gmdate('Y-m-d H:i:s', time() - MSJ_TOTAL_DIAS * 86400)]);
}
function misMensajes(array $yo): array {
    global $P;
    $s = db()->prepare("SELECT id, de_nombre AS de, asunto, texto, creado, leido FROM {$P}mensajes WHERE para=? AND quitado=0 ORDER BY id DESC LIMIT 100");
    $s->execute([(string)$yo['usuario']]);
    $L = [];
    foreach ($s as $m) { $m['id'] = (int)$m['id']; $m['leido'] = $m['leido'] !== null; $L[] = $m; }
    return ['ok' => true, 'mensajes' => $L];
}
/* quita un mensaje (o todos los leídos, con id 0) solo de la campana de esta persona */
function mensajeQuitar(array $yo, int $id): array {
    global $P;
    db()->prepare("UPDATE {$P}mensajes SET quitado=1, leido=COALESCE(leido, ?) WHERE para=?" . ($id > 0 ? ' AND id=?' : ' AND leido IS NOT NULL'))->execute($id > 0 ? [ahora(), (string)$yo['usuario'], $id] : [ahora(), (string)$yo['usuario']]);
    return ['ok' => true, 'sinLeer' => mensajesSinLeer($yo)];
}
function mensajesSinLeer(array $yo): int {
    global $P;
    try {
        $s = db()->prepare("SELECT COUNT(*) FROM {$P}mensajes WHERE para=? AND leido IS NULL");
        $s->execute([(string)$yo['usuario']]);
        return (int)$s->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
function mensajesLeidos(array $yo, array $ids): array {
    global $P;
    $s = db()->prepare("UPDATE {$P}mensajes SET leido=? WHERE id=? AND para=? AND leido IS NULL");
    foreach (array_slice($ids, 0, 200) as $id) $s->execute([ahora(), (int)$id, (string)$yo['usuario']]);
    return ['ok' => true, 'sinLeer' => mensajesSinLeer($yo)];
}

/* ---------- datos de AcuiVisita (separados por cuenta) ---------- */
function pull(array $yo, int $since, string $tipo = ''): array {
    global $P;
    $c = (int)$yo['cuenta'];
    // con "tipo" solo trae ese tipo de registro (p. ej. el presupuesto), sin bajar todos los informes
    $s = db()->prepare("SELECT id, tipo, upd, borrado, seq, json, autor FROM {$P}datos WHERE cuenta_id=? AND seq > ?" . ($tipo !== '' ? " AND tipo=?" : "") . " ORDER BY seq");
    $s->execute($tipo !== '' ? [$c, $since, $tipo] : [$c, $since]);
    $items = [];
    $emp = $c !== 1 && ($yo['rol'] ?? '') === 'empleado';
    foreach ($s as $r) if (tipoPermitido($yo, (string)$r['tipo'], false) && !($emp && $r['tipo'] === 'agua' && !(int)$r['borrado'] && autorAgua((string)$r['json'], (string)$r['autor']) !== $yo['usuario'])) $items[] = ['id' => $r['id'], 'tipo' => $r['tipo'], 'upd' => (int)$r['upd'], 'del' => (bool)$r['borrado'], 'json' => $r['borrado'] ? '' : (string)$r['json']] + (($r['tipo'] === 'cliente' || $r['tipo'] === 'granja') && !$r['borrado'] ? ['por' => (string)$r['autor']] : []);   // de lo borrado basta el número; 1.5.107: de clientes y granjas, quién la guardó
    $m = db()->prepare("SELECT COALESCE(MAX(seq),0) FROM {$P}datos WHERE cuenta_id=?");
    $m->execute([$c]);
    return ['ok' => true, 'items' => $items, 'now' => max((int)$m->fetchColumn(), $since)];
}

/* ---------- registro de actividades ---------- */
const TIPO_TXT = ['propia' => 'Segunda granja propia (el plan trae 1)', 'cliente' => 'Cliente', 'granja' => 'Granja', 'informe' => 'Informe de visita', 'presupuesto' => 'Presupuesto', 'agua' => 'Muestreo de agua',
    'aguarangos' => 'Rangos de agua', 'ajustes' => 'Ajustes', 'usuario' => 'Usuario', 'respaldo' => 'Copia de seguridad', 'sugerencia' => 'Sugerencia', 'sesion' => 'Sesión', 'equipo' => 'Copia del equipo', 'mensaje' => 'Mensaje', 'acuisuite' => 'Actualización de AcuiSuite', 'herramienta' => 'Herramienta', 'permiso' => 'Sin permiso'];
function nombreDato(string $tipo, string $json): string {
    $o = json_decode($json, true); if (!is_array($o)) return '';
    switch ($tipo) {
        case 'cliente': case 'granja': return (string)($o['nombre'] ?? '');
        case 'presupuesto': return trim('N.º ' . str_pad((string)(int)($o['num'] ?? 0), 4, '0', STR_PAD_LEFT) . ' ' . (string)($o['pres']['nombre'] ?? ''));
        case 'informe': return trim('N.º ' . str_pad((string)(int)($o['numero'] ?? 0), 4, '0', STR_PAD_LEFT) . ' · ' . (string)($o['fecha'] ?? ''));
        case 'agua': return trim(str_replace('T', ' ', (string)($o['when'] ?? '')) . ' · ' . (string)($o['pond'] ?? ''), ' ·');
    }
    return '';
}
function actividad(array $yo, int $cuenta, string $accion, string $tipo, string $ref, string $detalle): void {
    global $P;
    try {
        $db = db();
        // los cambios repetidos del mismo dato por el mismo usuario se anotan una vez cada 30 minutos (la nube guarda muy seguido)
        if ($accion === 'Cambió' || $accion === 'Abrió' || $accion === 'Intentó') {
            $s = $db->prepare("SELECT COUNT(*) FROM {$P}actividad WHERE ref=? AND usuario=? AND accion=? AND cuenta_id=? AND fecha > ?");
            $s->execute([$ref, (string)$yo['usuario'], $accion, $cuenta, gmdate('Y-m-d H:i:s', time() - 1800)]);
            if ((int)$s->fetchColumn() > 0) return;
        }
        $db->prepare("INSERT INTO {$P}actividad (cuenta_id,usuario,nombre,accion,tipo,ref,detalle,ip,fecha) VALUES (?,?,?,?,?,?,?,?,?)")
           ->execute([$cuenta, (string)$yo['usuario'], mb_substr((string)($yo['nombre'] ?? ''), 0, 80), $accion, mb_substr($tipo, 0, 20), mb_substr($ref, 0, 120), mb_substr($detalle, 0, 255), ip(), ahora()]);
        if (random_int(1, 300) === 1) $db->prepare("DELETE FROM {$P}actividad WHERE fecha < ?")->execute([gmdate('Y-m-d H:i:s', time() - 730 * 86400)]);
    } catch (Throwable $e) {}
}
function verActividad(array $yo, array $r): array {
    global $P;
    puedeUsuarios($yo);
    $c = (int)$yo['cuenta'];
    if (esDueno($yo) && isset($r['cuenta'])) $c = (int)$r['cuenta'];
    $w = ['cuenta_id=?']; $a = [$c];
    $acc = (string)($r['accion'] ?? '');
    if (in_array($acc, ['Borró', 'Creó', 'Cambió', 'Entró', 'Restauró', 'Envió', 'Abrió', 'Intentó'], true)) { $w[] = 'accion=?'; $a[] = $acc; }
    if (($u = (string)($r['usuario'] ?? '')) !== '') { $w[] = 'usuario=?'; $a[] = $u; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($r['desde'] ?? ''))) { $w[] = 'fecha >= ?'; $a[] = $r['desde'] . ' 00:00:00'; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($r['hasta'] ?? ''))) { $w[] = 'fecha <= ?'; $a[] = $r['hasta'] . ' 23:59:59'; }
    $s = db()->prepare("SELECT id,usuario,nombre,accion,tipo,ref,detalle,ip,fecha FROM {$P}actividad WHERE " . implode(' AND ', $w) . " ORDER BY id DESC LIMIT 1000");
    $s->execute($a);
    $L = [];
    foreach ($s as $x) $L[] = ['id' => (int)$x['id'], 'usuario' => $x['usuario'], 'nombre' => $x['nombre'], 'accion' => $x['accion'], 'tipo' => $x['tipo'], 'que' => TIPO_TXT[$x['tipo']] ?? $x['tipo'],
        'detalle' => $x['detalle'], 'ip' => $x['ip'], 'fecha' => $x['fecha']];
    $us = db()->prepare("SELECT DISTINCT usuario, nombre FROM {$P}actividad WHERE cuenta_id=? ORDER BY nombre");
    $us->execute([$c]);
    return ['ok' => true, 'items' => $L, 'usuarios' => $us->fetchAll(PDO::FETCH_ASSOC), 'cuenta' => $c];
}

function push(array $items, array $yo): array {
    global $P;
    if (!$items) return ['ok' => true, 'n' => 0];
    if (count($items) > 200) throw new Falla('Demasiados registros en un solo envío');
    $c = (int)$yo['cuenta'];
    $db = db();
    $db->beginTransaction();
    try {
        $db->prepare("INSERT IGNORE INTO {$P}meta (k,v) VALUES ('seq', (SELECT COALESCE(MAX(seq),0) FROM {$P}datos))")->execute();
        $db->prepare("UPDATE {$P}meta SET v = LAST_INSERT_ID(CAST(v AS UNSIGNED) + ?) WHERE k='seq'")->execute([count($items)]);
        $seq = (int)$db->query("SELECT LAST_INSERT_ID()")->fetchColumn() - count($items) + 1;
        $tipoDe = $db->prepare("SELECT tipo FROM {$P}datos WHERE cuenta_id=? AND id=?");
        $jsonDe = $db->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND id=? AND tipo='informe' AND borrado=0");
        $antes = $db->prepare("SELECT tipo, borrado, json FROM {$P}datos WHERE cuenta_id=? AND id=?");
        $agua = $db->prepare("SELECT borrado, json, autor FROM {$P}datos WHERE cuenta_id=? AND id=?");
        $anotar = []; $nope = []; $ubic = []; $no = []; $estq = []; $datG = [];
        $cp = $c !== 1 ? cuenta($c) : null; $tope = $cp ? estanquesPlan((string)($cp['plan'] ?? ''), (int)($cp['extra'] ?? 0)) : 0; $conPlan = $tope > 0; $nuevasG = []; $pro = $cp && (string)($cp['plan'] ?? '') === 'profesional'; $hon = $cp && (string)($cp['plan'] ?? '') === 'honoraria';   // Plan Profesional: maneja sus propios clientes y granjas, sin límite
        $up = $db->prepare("INSERT INTO {$P}datos (cuenta_id,id,tipo,upd,borrado,seq,json,autor,cambiado) VALUES (?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE tipo=VALUES(tipo), upd=VALUES(upd), borrado=VALUES(borrado), seq=VALUES(seq), json=VALUES(json), autor=VALUES(autor), cambiado=VALUES(cambiado)");
        $n = 0;
        foreach ($items as $it) {
            if (!is_array($it)) continue;
            $id = (string)($it['id'] ?? '');
            if ($id === '' || strlen($id) > 100) continue;
            $del = !empty($it['del']);
            $tipo = mb_substr((string)($it['tipo'] ?? ''), 0, 20);
            if (!empty($yo['web']) && !$del && !tipoPermitido($yo, $tipo, true)) { $seq++; $no[] = $id; continue; }
            if ($del) {
                // los operadores no pueden borrar clientes ni granjas
                $tipoDe->execute([$c, $id]);
                $actual = (string)$tipoDe->fetchColumn();
                if (basico((string)$yo['rol']) && ($actual === 'cliente' || $actual === 'granja')) { $seq++; continue; }
                // en las cuentas de clientes solo borra el administrador
                if ($c !== 1 && !empty($yo['web']) && $actual !== '' && basico((string)$yo['rol'])) { $seq++; $no[] = $id; continue; }
                // 1.5.74: un presupuesto guardado solo lo borra el súper usuario (o el administrador de la cuenta)
                if ($actual === 'presupuesto' && !empty($yo['web']) && !jnPuedeBorrar($yo)) { $seq++; $no[] = $id; continue; }
                if ($actual !== '') $tipo = $actual;
            }
            // informes: cada usuario modifica solo los suyos; el super usuario, todos
            if ($yo['rol'] !== 'super' && ($tipo === 'informe' || $del)) {
                $jsonDe->execute([$c, $id]);
                $prev = $jsonDe->fetchColumn();
                if ($prev !== false && $prev !== '') {
                    $autor = (string)((json_decode((string)$prev, true) ?: [])['autor'] ?? '');
                    if (($autor !== '' && $autor !== $yo['usuario']) || ($autor === '' && basico((string)$yo['rol']))) { $seq++; continue; }
                }
            }
            $json = $del ? '' : (string)($it['json'] ?? '');
            // muestreos de agua en las cuentas de clientes: el administrador edita todos; los demás, los suyos
            if ($c !== 1 && !empty($yo['web']) && $tipo === 'agua' && basico((string)$yo['rol'])) {
                $agua->execute([$c, $id]); $va = $agua->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($va && !(int)$va['borrado'] && autorAgua((string)$va['json'], (string)$va['autor']) !== $yo['usuario']) { if ((string)$va['json'] !== $json) { $no[] = $id; $nope['agua'] = ($nope['agua'] ?? 0) + 1; } $seq++; continue; }
            }
            // en las cuentas de clientes: el cliente es uno solo y no se crea ni se borra desde ahí, y su plan no cambia.
            // 1.5.69: la granja y sus estanques los maneja el administrador de la cuenta, sin pasar los estanques de su plan; los demás solo anotan la siembra
            if ($c !== 1 && !empty($yo['web']) && ($tipo === 'cliente' || $tipo === 'granja')) {
                $antes->execute([$c, $id]); $va = $antes->fetch(PDO::FETCH_ASSOC) ?: null;
                $esta = $va && !(int)$va['borrado']; $bas = basico((string)$yo['rol']);
                if (!$esta && (($tipo === 'cliente' && !$pro) || $bas)) { $seq++; $no[] = $id; $nope[$tipo] = ($nope[$tipo] ?? 0) + 1; continue; }
                if ($del && $tipo === 'cliente' && !$pro) { $seq++; $no[] = $id; $nope[$tipo] = ($nope[$tipo] ?? 0) + 1; continue; }
                if (!$del) {
                    $jn = json_decode($json, true); $jv = $esta ? (json_decode((string)$va['json'], true) ?: []) : [];
                    if (!is_array($jn)) { $seq++; continue; }
                    if ($bas) {
                        $j2 = $jv; if ($tipo === 'granja' && is_array($jv['est'] ?? null)) foreach ($jv['est'] as $k => $e) { $s = $jn['est'][$k]['s'] ?? null; if (is_array($e) && is_string($s) && preg_match('/^(\d{4}-\d{2}-\d{2})?$/', $s)) $j2['est'][$k]['s'] = $s; }
                        if ($j2 == $jv) { if ($jn != $jv) { $no[] = $id; $nope[$tipo] = ($nope[$tipo] ?? 0) + 1; } $seq++; continue; }
                        $j2['upd'] = $jn['upd'] ?? ($jv['upd'] ?? 0); $jn = $j2;
                    } elseif ($tipo === 'cliente' && !$pro) { foreach (['plan', 'extra'] as $k) if (array_key_exists($k, $jv)) $jn[$k] = $jv[$k]; else unset($jn[$k]); }
                    elseif ($conPlan && cuantosEst($jn['estanques'] ?? '') > cuantosEst($jv['estanques'] ?? '')) {
                        $otras = $db->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND tipo='granja' AND borrado=0 AND id<>?"); $otras->execute([$c, $id]); $hay = 0;
                        foreach ($otras->fetchAll(PDO::FETCH_COLUMN) as $x) { $x = json_decode((string)$x, true) ?: []; if (empty($x['estado'])) $hay += cuantosEst($x['estanques'] ?? ''); }
                        if ($hay + cuantosEst($jn['estanques']) > $tope) { $jn['estanques'] = (string)($jv['estanques'] ?? ''); $no[] = $id; }
                    }
                    if ($tipo === 'granja' && !$esta) $nuevasG[] = $jn;
                    $json = json_encode($jn, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }
            /* 1.5.111: la cuenta de colaborador (honoraria) solo tiene su granja: una sola */
            if ($hon && !$del && !empty($yo['web']) && $tipo === 'granja') { $jp = json_decode($json, true); if (is_array($jp) && empty($jp['estado'])) { $og = array_filter(granjasActivas($c), fn($x) => $x['id'] !== $id); if (count($og) >= 1) { $antes->execute([$c, $id]); $vh = $antes->fetch(PDO::FETCH_ASSOC) ?: null; $eraA = $vh && !(int)$vh['borrado'] && empty((json_decode((string)$vh['json'], true) ?: [])['estado']); if (!$eraA) { $seq++; $no[] = $id; $nope['propia'] = ($nope['propia'] ?? 0) + 1; continue; } } } }
            /* 1.5.110: con Plan Profesional, una sola granja propia (las de Asesoría técnica, sin límite) */
            if ($pro && !$del && !empty($yo['web']) && ($tipo === 'cliente' || $tipo === 'granja')) { $jp = json_decode($json, true); if (is_array($jp) && isset($jp['id'])) { $pa = propiasPro($c, $cp, [], []); $pd = propiasPro($c, $cp, $tipo === 'cliente' ? [$jp] : [], $tipo === 'granja' ? [$jp] : []); if ($pd > PRO_PROPIAS && $pd > $pa) { $seq++; $no[] = $id; $nope['propia'] = ($nope['propia'] ?? 0) + 1; continue; } } }
            // 1.5.76: si de un estanque salen más peces de los sembrados, ese estanque queda como estaba
            if ($tipo === 'granja' && !$del && !empty($yo['web']) && strpos($json, '"pa"') + strpos($json, '"sie"') > 0) { $antes->execute([$c, $id]); $v0 = $antes->fetch(PDO::FETCH_ASSOC) ?: []; $j1 = json_decode($json, true); if (is_array($j1)) { [$j1, $ex] = frenaExceso(json_decode((string)($v0['json'] ?? ''), true) ?: [], $j1); if ($ex) { $json = (string)json_encode($j1, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $no[] = $id; } } }
            // 1.5.107: quién creó el cliente o la granja (no cambia aunque otro la edite): «Creada por…» en el Panel
            if (!$del && ($tipo === 'cliente' || $tipo === 'granja') && $json !== '') { $antes->execute([$c, $id]); $v0 = $antes->fetch(PDO::FETCH_ASSOC) ?: null; $j1 = json_decode($json, true);
                if (is_array($j1)) { $j0 = $v0 ? (json_decode((string)$v0['json'], true) ?: []) : [];
                    if (!empty($j0['creadoPor'])) { $j1['creadoPor'] = $j0['creadoPor']; $j1['creadoNom'] = (string)($j0['creadoNom'] ?? ''); }
                    elseif (!$v0 || (int)$v0['borrado']) { $j1['creadoPor'] = (string)$yo['usuario']; $j1['creadoNom'] = (string)($yo['nombre'] ?? ''); }
                    else unset($j1['creadoPor'], $j1['creadoNom']);
                    $json = (string)json_encode($j1, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); } }
            if (strlen($json) > 4000000) throw new Falla('Registro demasiado grande: ' . $id);
            $antes->execute([$c, $id]); $prev = $antes->fetch(PDO::FETCH_ASSOC) ?: null;
            $tp = $prev ? (string)$prev['tipo'] : $tipo;
            if ($tp === 'presupuesto' && !$del) {
                $jc = jnCompleto($yo, $c, $id, $json, $prev, false);
                if (!empty($jc['no'])) { $no[] = $id; if (!empty($jc['copia'])) { $k = $jc['copia']; $up->execute([$c, $k['id'], 'presupuesto', $k['upd'], 0, $seq, $k['json'], $yo['usuario'], ahora()]); } $seq++; continue; }
                $json = $jc['json'];
            }
            if ($tp !== 'equipo' && $tp !== 'ajustes' && $tp !== 'precategorias' && $tp !== 'borrado' && empty($yo['callado'])) {
                if ($del) { if ($prev && !(int)$prev['borrado']) $anotar[] = ['Borró', $tp, $id, nombreDato($tp, (string)$prev['json'])]; }
                elseif (!$prev || (int)$prev['borrado']) $anotar[] = ['Creó', $tp, $id, nombreDato($tp, $json)];
                elseif ((string)$prev['json'] !== $json) $anotar[] = ['Cambió', $tp, $id, nombreDato($tp, $json)];
            }
            if ($tp === 'granja' && !$del && empty($yo['sinEspejo'])) { $ga = json_decode((string)($prev['json'] ?? ''), true) ?: []; $gn = json_decode($json, true) ?: []; if ((($gn['est'] ?? null) != ($ga['est'] ?? null) && !empty($gn['est'])) || ($gn['sie'] ?? null) != ($ga['sie'] ?? null)) $estq[] = $gn; }
            if ($tp === 'granja' && !$del && $c !== 1 && empty($yo['sinEspejo'])) $ubic[] = [$json, (string)($prev['json'] ?? '')];
            if ($tp === 'granja' && !$del && $prev && !(int)$prev['borrado'] && empty($yo['sinEspejo'])) { $ga = json_decode((string)$prev['json'], true) ?: []; $gn = json_decode($json, true) ?: []; foreach (array_keys(GRANJA_DATOS) as $k) if ((string)($gn[$k] ?? '') !== (string)($ga[$k] ?? '')) { $datG[] = [$gn, $ga]; break; } }
            $up->execute([$c, $id, $tipo, (int)($it['upd'] ?? 0), $del ? 1 : 0, $seq++, $json, $yo['usuario'], ahora()]);
            $n++;
        }
        $db->commit();
        foreach ($anotar as $x) actividad($yo, $c, $x[0], $x[1], $x[2], $x[3]);
        /* 1.5.109: lo que alguien quiso guardar y su rol no le permite también queda anotado */
        if ($nope && empty($yo['callado'])) actividad($yo, $c, 'Intentó', 'permiso', 'nope', 'Intentó guardar sin permiso: ' . implode(', ', array_map(fn($t, $n) => mb_strtolower(TIPO_TXT[$t] ?? $t) . ($n > 1 ? ' (' . $n . ' veces)' : ''), array_keys($nope), $nope)));
        foreach ($ubic as [$a1, $a0]) { try { ubicarDesdeGranja($yo, $c, json_decode($a1, true) ?: [], json_decode($a0, true) ?: []); } catch (Throwable $e) {} }
        foreach ($estq as $g) { try { espejarEstanques($yo, $c, $g); } catch (Throwable $e) {} }
        // la granja que crea el administrador de la cuenta también sale en la ficha de ese cliente, en la cuenta principal
        if ($nuevasG && $cp && !$pro) { try { $o = espejoDe($cp); if ($o !== '') foreach ($nuevasG as $g) { $ida = (string)$g['id']; $g['id'] = 'g' . bin2hex(random_bytes(5)); $g['clienteId'] = $o; $g['par'] = $c . ':' . $ida; unset($g['creadoPor'], $g['creadoNom']);
            push([['id' => $g['id'], 'tipo' => 'granja', 'upd' => (int)($g['upd'] ?? 0), 'json' => json_encode($g, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]], ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'] ?? '', 'rol' => 'super', 'cuenta' => 1, 'sinEspejo' => true]);
            if ($ga = leerGranja($c, $ida)) { $g2 = $ga; $g2['par'] = '1:' . $g['id']; guardarGranja($yo + ['callado' => true], $c, $ga, $g2); } } } catch (Throwable $e) {} }
        /* 1.5.110: cambió el nombre o el lugar de una granja: la otra copia cambia igual */
        foreach ($datG as [$a1, $a0]) { try { espejarDatosGranja($yo, $c, $a1, $a0); } catch (Throwable $e) {} }
        return ['ok' => true, 'n' => $n] + ($no ? ['rechazados' => $no] : []);
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/* ---------- fotos y firmas ---------- */
function putImg(array $yo, string $id, string $dataUrl): array {
    $id = idSeguro($id);
    if (!preg_match('#^data:(image/(png|jpeg|jpg|webp|gif));base64,(.+)$#s', $dataUrl, $m)) throw new Falla('Imagen inválida');
    $ext = $m[2] === 'png' ? 'png' : ($m[2] === 'webp' ? 'webp' : ($m[2] === 'gif' ? 'gif' : 'jpg'));
    $d = carpeta((int)$yo['cuenta'], 'fotos');
    foreach (['jpg', 'png', 'webp', 'gif'] as $e) if (is_file("$d/$id.$e")) return ['ok' => true, 'existe' => true];
    $bin = base64_decode($m[3], true);
    if ($bin === false || strlen($bin) > 15000000) throw new Falla('Imagen inválida o demasiado grande');
    if (file_put_contents("$d/$id.$ext", $bin, LOCK_EX) === false) throw new Falla('No se pudo guardar la imagen en el servidor');
    return ['ok' => true];
}
function getImg(array $yo, string $id): array {
    $id = idSeguro($id);
    $d = carpeta((int)$yo['cuenta'], 'fotos');
    $tipos = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    foreach ($tipos as $e => $mime) {
        if (is_file("$d/$id.$e")) return ['ok' => true, 'data' => "data:$mime;base64," . base64_encode((string)file_get_contents("$d/$id.$e"))];
    }
    // las firmas también se guardan en la base de datos: si el archivo se perdió, se recupera de ahí
    $copia = meta('img:' . (int)$yo['cuenta'] . ':' . $id);
    if ($copia) { try { putImg($yo, $id, $copia); } catch (Throwable $e) {} return ['ok' => true, 'data' => $copia]; }
    return ['ok' => true, 'data' => null];
}

/* ---------- copia de seguridad de la cuenta (datos, usuarios con firma y lista de fotos) ---------- */
function respaldo(array $yo): array {
    global $P;
    if (!in_array($yo['rol'], ['super', 'admin'], true)) throw new Falla('Solo el super usuario o el administrador pueden copiar los datos de la nube');
    $c = (int)$yo['cuenta'];
    $s = db()->prepare("SELECT id, tipo, upd, borrado, json, autor FROM {$P}datos WHERE cuenta_id=? ORDER BY seq");
    $s->execute([$c]);
    $datos = [];
    foreach ($s as $r) $datos[] = ['id' => $r['id'], 'tipo' => $r['tipo'], 'upd' => (int)$r['upd'], 'del' => (bool)$r['borrado'], 'json' => (string)$r['json'], 'autor' => (string)$r['autor']];
    $u = db()->prepare("SELECT usuario, nombre, correo, cargo, rol, activo, firma, hash, creado, datos FROM {$P}usuarios WHERE cuenta_id=?");
    $u->execute([$c]);
    $usuarios = $u->fetchAll();
    $d = carpeta($c, 'fotos');
    $fotos = [];
    foreach ((array)@scandir($d) as $f) if (preg_match('/^([A-Za-z0-9_-]{1,80})\.(jpg|png|webp|gif)$/', (string)$f, $m)) $fotos[] = $m[1];
    return ['ok' => true, 'cuenta' => pubCuenta(cuenta($c)), 'datos' => $datos, 'usuarios' => $usuarios,
            'perfilAdmin' => $c === 1 ? (json_decode(meta('perfilAdmin', '{}') ?? '{}', true) ?: []) : null, 'fotos' => $fotos, 'version' => AV_VERSION];
}
/* restaura sin pisar lo más nuevo: un registro solo entra si no existe o si el de la copia es más reciente */
function restaurar(array $yo, array $r): array {
    global $P;
    if (!in_array($yo['rol'], ['super', 'admin'], true)) throw new Falla('Solo el super usuario o el administrador pueden restaurar la nube');
    $c = (int)$yo['cuenta'];
    $db = db();
    $items = is_array($r['datos'] ?? null) ? $r['datos'] : [];
    if (count($items) > 300) throw new Falla('Demasiados registros en un solo envío');
    $n = 0; $u = 0;
    if ($items) {
        $db->beginTransaction();
        try {
            $db->prepare("INSERT IGNORE INTO {$P}meta (k,v) VALUES ('seq', (SELECT COALESCE(MAX(seq),0) FROM {$P}datos))")->execute();
            $db->prepare("UPDATE {$P}meta SET v = LAST_INSERT_ID(CAST(v AS UNSIGNED) + ?) WHERE k='seq'")->execute([count($items)]);
            $seq = (int)$db->query("SELECT LAST_INSERT_ID()")->fetchColumn() - count($items) + 1;
            $ver = $db->prepare("SELECT upd FROM {$P}datos WHERE cuenta_id=? AND id=?");
            $up = $db->prepare("INSERT INTO {$P}datos (cuenta_id,id,tipo,upd,borrado,seq,json,autor,cambiado) VALUES (?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE tipo=VALUES(tipo), upd=VALUES(upd), borrado=VALUES(borrado), seq=VALUES(seq), json=VALUES(json), autor=VALUES(autor), cambiado=VALUES(cambiado)");
            foreach ($items as $it) {
                $seq++;
                if (!is_array($it)) continue;
                $id = (string)($it['id'] ?? '');
                if ($id === '' || strlen($id) > 100) continue;
                $updC = (int)($it['upd'] ?? 0);
                $ver->execute([$c, $id]);
                $act = $ver->fetchColumn();
                if ($act !== false && (int)$act >= $updC) continue;
                $del = !empty($it['del']);
                $json = $del ? '' : (string)($it['json'] ?? '');
                if (strlen($json) > 4000000) continue;
                if (!$del && ($it['tipo'] ?? '') === 'presupuesto') $json = jnCompleto($yo, $c, $id, $json, $act !== false ? ['borrado' => 0, 'json' => ''] : null, true)['json'];
                $up->execute([$c, $id, mb_substr((string)($it['tipo'] ?? ''), 0, 20), $updC, $del ? 1 : 0, $seq - 1, $json, mb_substr((string)($it['autor'] ?? $yo['usuario']), 0, 120), ahora()]);
                $n++;
            }
            $db->commit();
        } catch (Throwable $e) { $db->rollBack(); throw $e; }
    }
    // usuarios: los que faltan se vuelven a crear (con su misma contraseña); a los que existen se les completa la firma, el nombre y el cargo vacíos
    foreach ((is_array($r['usuarios'] ?? null) ? $r['usuarios'] : []) as $x) {
        if (!is_array($x)) continue;
        $us = strtolower(trim((string)($x['usuario'] ?? '')));
        if ($us === '' || $us === 'admin' || strlen($us) > 120) continue;
        $e = usuario($us);
        if ($e && (int)($e['cuenta_id'] ?? 1) !== $c) continue;
        $rol = isset(ROLES[(string)($x['rol'] ?? '')]) ? (string)$x['rol'] : 'operador';
        if ($rol === 'super' && $yo['rol'] !== 'super') $rol = 'admin'; if ((int)$yo['cuenta'] !== 1 && $rol === 'admin') $rol = 'super';
        if (!$e) {
            $h = (string)($x['hash'] ?? '');
            if ($h === '' || strlen($h) > 255) continue;
            $db->prepare("INSERT INTO {$P}usuarios (usuario,cuenta_id,nombre,correo,cargo,rol,activo,firma,hash,creado,datos) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
               ->execute([$us, $c, mb_substr((string)($x['nombre'] ?? ''), 0, 80), mb_substr((string)($x['correo'] ?? ''), 0, 120), mb_substr((string)($x['cargo'] ?? ''), 0, 80), $rol, empty($x['activo']) ? 0 : 1, mb_substr((string)($x['firma'] ?? ''), 0, 100), $h, ahora(), is_string($x['datos'] ?? null) && strlen($x['datos']) < 200000 ? $x['datos'] : null]);
            $u++;
        } else {
            $nom = $e['nombre'] !== '' ? $e['nombre'] : mb_substr((string)($x['nombre'] ?? ''), 0, 80);
            $car = $e['cargo'] !== '' ? $e['cargo'] : mb_substr((string)($x['cargo'] ?? ''), 0, 80);
            $fir = $e['firma'] !== '' ? $e['firma'] : mb_substr((string)($x['firma'] ?? ''), 0, 100);
            if ($nom !== $e['nombre'] || $car !== $e['cargo'] || $fir !== $e['firma']) {
                $db->prepare("UPDATE {$P}usuarios SET nombre=?, cargo=?, firma=? WHERE usuario=?")->execute([$nom, $car, $fir, $us]);
                $u++;
            }
        }
    }
    if ($c === 1 && is_array($r['perfilAdmin'] ?? null) && esDueno($yo)) {
        $p = json_decode(meta('perfilAdmin', '{}') ?? '{}', true) ?: [];
        foreach (['nombre', 'cargo', 'firma', 'correo'] as $k) if (empty($p[$k]) && !empty($r['perfilAdmin'][$k])) $p[$k] = mb_substr((string)$r['perfilAdmin'][$k], 0, 120);
        setMeta('perfilAdmin', json_encode($p, JSON_UNESCAPED_UNICODE));
    }
    return ['ok' => true, 'n' => $n, 'usuarios' => $u];
}

/* firma: copia en la base de datos para que no se pierda aunque se borre la carpeta api/archivos */
function copiarFirma(int $cuenta, string $id): void {
    if ($id === '' || !preg_match('/^[A-Za-z0-9_-]{1,80}$/', $id)) return;
    if (meta('img:' . $cuenta . ':' . $id)) return;
    $d = carpeta($cuenta, 'fotos');
    $tipos = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    foreach ($tipos as $e => $mime) {
        if (is_file("$d/$id.$e") && filesize("$d/$id.$e") < 3000000) { setMeta('img:' . $cuenta . ':' . $id, "data:$mime;base64," . base64_encode((string)file_get_contents("$d/$id.$e"))); return; }
    }
}
/* cuáles de estas fotos o firmas no están en el servidor (para volver a subirlas desde el equipo) */
function faltan(array $yo, array $ids): array {
    $d = carpeta((int)$yo['cuenta'], 'fotos');
    $f = [];
    foreach (array_slice($ids, 0, 2000) as $id) {
        $id = (string)$id;
        if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $id)) continue;
        $hay = false;
        foreach (['jpg', 'png', 'webp', 'gif'] as $e) if (is_file("$d/$id.$e")) { $hay = true; break; }
        if (!$hay && meta('img:' . (int)$yo['cuenta'] . ':' . $id)) { getImg($yo, $id); $hay = true; }
        if (!$hay) $f[] = $id;
    }
    return ['ok' => true, 'faltan' => $f];
}

/* ---------- respaldo automático diario en el servidor (api/respaldos, cerrado al navegador) ---------- */
function carpetaRespaldos(): string {
    $d = __DIR__ . '/respaldos';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\nOptions -Indexes\n");
    if (!is_file("$d/index.html")) @file_put_contents("$d/index.html", '');
    return $d;
}
function copiaCuenta(int $c): string {
    global $P;
    $s = db()->prepare("SELECT id, tipo, upd, borrado, json, autor FROM {$P}datos WHERE cuenta_id=? ORDER BY seq");
    $s->execute([$c]);
    $datos = [];
    foreach ($s as $r) $datos[] = ['id' => $r['id'], 'tipo' => $r['tipo'], 'upd' => (int)$r['upd'], 'del' => (bool)$r['borrado'], 'json' => (string)$r['json'], 'autor' => (string)$r['autor']];
    $u = db()->prepare("SELECT usuario, nombre, correo, cargo, rol, activo, firma, hash, creado, datos FROM {$P}usuarios WHERE cuenta_id=?");
    $u->execute([$c]);
    $usuarios = $u->fetchAll();
    $pa = $c === 1 ? (json_decode(meta('perfilAdmin', '{}') ?? '{}', true) ?: []) : null;
    // las firmas van dentro de la copia (las fotos siguen en api/archivos)
    $fotos = [];
    $ids = array_filter(array_merge(array_column($usuarios, 'firma'), [is_array($pa) ? ($pa['firma'] ?? '') : '']));
    foreach ($ids as $id) { try { $g = getImg(['cuenta' => $c], (string)$id); if (!empty($g['data'])) $fotos[$id] = $g['data']; } catch (Throwable $e) {} }
    $ct = cuenta($c);
    $pc = $ct ? pubCuenta($ct) : ['id' => $c, 'nombre' => ''];
    return json_encode(['app' => 'AcuiSuite', 'tipo' => 'copia', 'formato' => 1, 'automatica' => true, 'version' => AV_VERSION, 'fecha' => gmdate('c'), 'usuario' => 'copia automática del servidor',
        'cuenta' => $pc, 'local' => ['ls' => new stdClass(), 'idb' => new stdClass()],
        'nube' => ['cuenta' => $pc, 'datos' => $datos, 'usuarios' => $usuarios, 'perfilAdmin' => $pa, 'fotos' => (object)$fotos]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
function respaldoPlazo(): int { $n = (int)(meta('respaldoDias', '30') ?? 30); return max(7, min(365, $n ?: 30)); }
function respaldoAutomatico(bool $forzar = false): void {
    global $P;
    $hoy = gmdate('Y-m-d');
    if (!$forzar && meta('respaldoDia') === $hoy) return;
    // si falló, se vuelve a intentar cada 10 minutos (antes quedaba marcado el día aunque no se escribiera nada)
    if (!$forzar && (int)(meta('respaldoIntento', '0') ?? 0) > time() - 600) return;
    setMeta('respaldoIntento', (string)time());
    @set_time_limit(120);
    $ml = (string)ini_get('memory_limit');
    if ($ml !== '-1' && (int)$ml > 0 && (int)$ml < 512 && stripos($ml, 'G') === false) @ini_set('memory_limit', '512M');
    $d = carpetaRespaldos();
    $ok = 0; $err = [];
    if (!is_dir($d) || !is_writable($d)) $err[] = 'La carpeta api/respaldos no existe o no deja escribir';
    else {
        foreach (db()->query("SELECT id FROM {$P}cuentas")->fetchAll() as $c) {
            $id = (int)$c['id'];
            try {
                $n = @file_put_contents("$d/copia-$hoy-cuenta$id.json.gz", gzencode(copiaCuenta($id), 6), LOCK_EX);
                if ($n) $ok++; else $err[] = "cuenta $id: no se pudo escribir el archivo";
            } catch (Throwable $e) { $err[] = "cuenta $id: " . mb_substr($e->getMessage(), 0, 120); }
        }
        // el buzón de sugerencias también entra en la copia diaria del sitio
        try { @file_put_contents("$d/copia-$hoy-sugerencias.json.gz", gzencode((string)json_encode(db()->query("SELECT * FROM {$P}sugerencias ORDER BY id")->fetchAll(), JSON_UNESCAPED_UNICODE), 6), LOCK_EX); } catch (Throwable $e) {}
    }
    if ($ok > 0) { setMeta('respaldoDia', $hoy); setMeta('respaldoError', $err ? implode('; ', $err) : ''); }
    else setMeta('respaldoError', gmdate('Y-m-d H:i') . ' UTC · ' . ($err ? implode('; ', $err) : 'no hay cuentas'));
    // se guardan las de los últimos N días (el dueño elige el plazo en el Panel)
    $lim = time() - respaldoPlazo() * 86400;
    foreach ((array)@glob("$d/copia-*.json.gz") as $f) if (preg_match('/copia-(\d{4}-\d\d-\d\d)-/', basename((string)$f), $m) && strtotime($m[1]) < $lim) @unlink((string)$f);
}
function respaldosLista(array $yo): array {
    if (!in_array($yo['rol'], ['super', 'admin'], true)) throw new Falla('Solo el super usuario o el administrador pueden ver los respaldos automáticos');
    global $P;
    $c = (int)$yo['cuenta'];
    $todas = esDueno($yo);
    $nom = [];
    if ($todas) foreach (db()->query("SELECT id, nombre FROM {$P}cuentas")->fetchAll() as $x) $nom[(int)$x['id']] = (string)$x['nombre'];
    $L = [];
    foreach ((array)@glob(carpetaRespaldos() . '/copia-*-cuenta' . ($todas ? '*' : $c) . '.json.gz') as $f) {
        if (!preg_match('/^copia-(\d{4}-\d\d-\d\d)-cuenta(\d+)\.json\.gz$/', basename((string)$f), $m)) continue;
        $L[] = ['nombre' => basename((string)$f), 'fecha' => $m[1], 'cuenta' => (int)$m[2], 'cuentaNombre' => $nom[(int)$m[2]] ?? '', 'kb' => (int)round(filesize((string)$f) / 1024)];
    }
    usort($L, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));
    $o = ['ok' => true, 'respaldos' => $L, 'plazo' => respaldoPlazo(), 'ultimo' => (string)(meta('respaldoDia', '') ?? '')];
    if ($todas) { $o['error'] = (string)(meta('respaldoError', '') ?? ''); $o['semanal'] = (string)(meta('respaldoSemanal', '') ?? ''); }
    return $o;
}
function respaldoBajar(array $yo, string $nombre): array {
    if (!in_array($yo['rol'], ['super', 'admin'], true)) throw new Falla('Solo el super usuario o el administrador pueden bajar los respaldos automáticos');
    $c = (int)$yo['cuenta'];
    if (!preg_match('/^copia-\d{4}-\d\d-\d\d-cuenta' . (esDueno($yo) ? '\d+' : $c) . '\.json\.gz$/', $nombre)) throw new Falla('Respaldo no válido');
    $f = carpetaRespaldos() . '/' . $nombre;
    if (!is_file($f)) throw new Falla('Ese respaldo ya no existe');
    return ['ok' => true, 'copia' => (string)gzdecode((string)file_get_contents($f))];
}

/* ---------- respaldo de todo el sitio (todas las cuentas, usuarios, informes, ajustes y sugerencias) ---------- */
function respaldoSitio(array $yo, string $fecha): array {
    global $P;
    soloDueno($yo);
    $cuentas = [];
    if ($fecha !== '') {
        if (!preg_match('/^\d{4}-\d\d-\d\d$/', $fecha)) throw new Falla('Fecha no válida');
        foreach ((array)@glob(carpetaRespaldos() . "/copia-$fecha-cuenta*.json.gz") as $f) { $j = json_decode((string)gzdecode((string)file_get_contents((string)$f)), true); if ($j) $cuentas[] = $j; }
        if (!$cuentas) throw new Falla('No hay copias automáticas de ese día');
    } else {
        foreach (db()->query("SELECT id FROM {$P}cuentas ORDER BY id")->fetchAll() as $c) $cuentas[] = json_decode(copiaCuenta((int)$c['id']), true);
    }
    $sug = db()->query("SELECT * FROM {$P}sugerencias ORDER BY id")->fetchAll();
    if ($fecha !== '' && is_file(carpetaRespaldos() . "/copia-$fecha-sugerencias.json.gz")) $sug = json_decode((string)gzdecode((string)file_get_contents(carpetaRespaldos() . "/copia-$fecha-sugerencias.json.gz")), true) ?: $sug;
    $cs = [];
    foreach (db()->query("SELECT * FROM {$P}cuentas ORDER BY id")->fetchAll() as $c) $cs[] = pubCuenta($c);
    setMeta('respaldoSemanal', gmdate('c'));
    return ['ok' => true, 'semanal' => gmdate('c'), 'copia' => json_encode(['app' => 'AcuiSuite', 'tipo' => 'sitio', 'formato' => 1, 'version' => AV_VERSION, 'fecha' => $fecha !== '' ? $fecha : gmdate('c'),
        'cuentasLista' => $cs, 'cuentas' => $cuentas, 'sugerencias' => $sug], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
}
/* el dueño restaura una cuenta del respaldo del sitio: si la cuenta no existe, se vuelve a crear con su mismo número */
function cuentaDestino(array $yo, array $r): array {
    global $P;
    $d = (int)($r['cuentaDestino'] ?? 0);
    if ($d < 1) throw new Falla('Cuenta no válida');
    if (!cuenta($d)) db()->prepare("INSERT INTO {$P}cuentas (id,nombre,correo,activo,nota,creado) VALUES (?,?,?,?,?,?)")
        ->execute([$d, mb_substr((string)($r['cuentaNombre'] ?? ('Cuenta ' . $d)), 0, 120), '', 1, 'Restaurada de un respaldo', ahora()]);
    $yo['cuenta'] = $d;
    return $yo;
}
function restaurarSugerencias(array $yo, array $L): array {
    global $P;
    soloDueno($yo);
    $n = 0;
    $ex = db()->prepare("SELECT COUNT(*) FROM {$P}sugerencias WHERE usuario=? AND creado=? AND texto=?");
    $in = db()->prepare("INSERT INTO {$P}sugerencias (cuenta_id,usuario,nombre,tipo,herramienta,texto,estado,nota,version,creado) VALUES (?,?,?,?,?,?,?,?,?,?)");
    foreach (array_slice($L, 0, 2000) as $x) {
        if (!is_array($x)) continue;
        $ex->execute([(string)($x['usuario'] ?? ''), $x['creado'] ?? null, (string)($x['texto'] ?? '')]);
        if ((int)$ex->fetchColumn()) continue;
        $in->execute([(int)($x['cuenta_id'] ?? 1), mb_substr((string)($x['usuario'] ?? ''), 0, 120), mb_substr((string)($x['nombre'] ?? ''), 0, 80), mb_substr((string)($x['tipo'] ?? 'mejora'), 0, 20),
            mb_substr((string)($x['herramienta'] ?? ''), 0, 60), mb_substr((string)($x['texto'] ?? ''), 0, 4000), mb_substr((string)($x['estado'] ?? 'nueva'), 0, 20), mb_substr((string)($x['nota'] ?? ''), 0, 255), mb_substr((string)($x['version'] ?? ''), 0, 20), $x['creado'] ?? null]);
        $n++;
    }
    return ['ok' => true, 'n' => $n];
}

/* ---------- sugerencias de mejora y reportes de errores ---------- */
const SUG_ESTADOS = ['nueva', 'evaluacion', 'aprobada', 'hecha', 'descartada'];
function sugerir(array $yo, array $r): array {
    global $P;
    $t = trim((string)($r['texto'] ?? ''));
    if (mb_strlen($t) < 5) throw new Falla('Escribe tu sugerencia');
    $s = db()->prepare("SELECT COUNT(*) FROM {$P}sugerencias WHERE usuario=? AND creado > ?");
    $s->execute([(string)$yo['usuario'], gmdate('Y-m-d H:i:s', time() - 86400)]);
    if ((int)$s->fetchColumn() >= 20) throw new Falla('Ya enviaste muchas sugerencias hoy. Inténtalo mañana.');
    $tipo = in_array($r['tipo'] ?? '', ['mejora', 'error'], true) ? (string)$r['tipo'] : 'mejora';
    db()->prepare("INSERT INTO {$P}sugerencias (cuenta_id,usuario,nombre,tipo,herramienta,texto,estado,version,creado) VALUES (?,?,?,?,?,?,?,?,?)")
        ->execute([(int)$yo['cuenta'], (string)$yo['usuario'], mb_substr((string)($yo['nombre'] ?? ''), 0, 80), $tipo, mb_substr((string)($r['herramienta'] ?? ''), 0, 60), mb_substr($t, 0, 4000), 'nueva', mb_substr((string)($r['version'] ?? AV_VERSION), 0, 20), ahora()]);
    return ['ok' => true];
}
function sugerencias(array $yo): array {
    global $P;
    soloDueno($yo);
    $L = db()->query("SELECT s.*, c.nombre AS cuenta FROM {$P}sugerencias s LEFT JOIN {$P}cuentas c ON c.id=s.cuenta_id ORDER BY s.id DESC LIMIT 1000")->fetchAll();
    return ['ok' => true, 'sugerencias' => $L];
}
function sugerenciaEstado(array $yo, array $r): array {
    global $P;
    soloDueno($yo);
    $e = (string)($r['estado'] ?? '');
    if (!in_array($e, SUG_ESTADOS, true)) throw new Falla('Estado no válido');
    $id = (int)($r['id'] ?? 0);
    $s = db()->prepare("SELECT * FROM {$P}sugerencias WHERE id=?");
    $s->execute([$id]);
    $x = $s->fetch();
    if (!$x) throw new Falla('Esa sugerencia ya no existe');
    $nota = mb_substr((string)($r['nota'] ?? ''), 0, 255);
    $cambio = $x['estado'] !== $e;
    // si cambió el estado, el usuario lo verá al entrar a la suite (y por correo, si tiene)
    db()->prepare("UPDATE {$P}sugerencias SET estado=?, nota=?, visto=? WHERE id=?")->execute([$e, $nota, $cambio && $e !== 'nueva' ? 0 : (int)$x['visto'], $id]);
    $correo = '';
    if ($cambio && $e !== 'nueva') {
        $u = $x['usuario'] === 'admin' ? admin() : usuario((string)$x['usuario']);
        $para = (string)($u['correo'] ?? '');
        if ($para !== '' && correoValido($para)) {
            try { avisoSugerencia($para, (string)($u['nombre'] ?? $x['usuario']), $x, $e, $nota); $correo = 'enviado'; }
            catch (Throwable $er) { $correo = 'No se pudo enviar el correo: ' . $er->getMessage(); }
        } else $correo = 'sin correo';
    }
    return ['ok' => true, 'correo' => $correo];
}
const SUG_TXT = ['evaluacion' => 'está en evaluación', 'aprobada' => 'fue aprobada', 'hecha' => 'ya está incluida en AcuiSuite', 'descartada' => 'fue revisada y por ahora no se incluirá'];
function avisoSugerencia(string $para, string $nombre, array $x, string $e, string $nota): void {
    $a = ajustesCorreo();
    $h = fn($t) => htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8');
    $que = ($x['tipo'] === 'error' ? 'Tu reporte' : 'Tu sugerencia') . ' ' . (SUG_TXT[$e] ?? 'cambió de estado');
    $html = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a"><div style="max-width:560px;margin:0 auto;padding:24px 14px">'
      . '<div style="background:linear-gradient(135deg,#08377a,#0d58b0 45%,#00a6c9);color:#fff;border-radius:16px 16px 0 0;padding:20px 24px"><table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse:collapse"><tr><td style="padding:0 12px 0 0;vertical-align:middle">' . logoCorreo(48) . '</td><td style="vertical-align:middle;color:#fff;font-size:24px;font-weight:800;font-style:italic">Acui<span style="color:#9fe8ff">Suite</span></td></tr></table></div>'
      . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:22px 24px;border:1px solid #d5e1ea;border-top:0"><p>Hola <b>' . $h($nombre) . '</b>,</p><p style="font-size:17px"><b>' . $h($que) . '.</b></p>'
      . '<div style="background:#f2f7fb;border-radius:12px;padding:12px 14px;margin:12px 0;color:#3b5266">"' . nl2br($h(mb_substr((string)$x['texto'], 0, 600))) . '"</div>'
      . ($nota !== '' ? '<p><b>Respuesta:</b> ' . nl2br($h($nota)) . '</p>' : '')
      . '<p style="color:#4f6370;font-size:14px">Gracias por ayudarnos a mejorar AcuiSuite.</p></div></div></body></html>';
    enviarCorreo($a, $para, $nombre, $que, $html, $que . "\n\n\"" . $x['texto'] . "\"" . ($nota !== '' ? "\n\nRespuesta: $nota" : '') . "\n\nGracias por ayudarnos a mejorar AcuiSuite.");
}
function misAvisos(array $yo): array {
    global $P;
    $s = db()->prepare("SELECT id, tipo, texto, estado, nota, herramienta, creado FROM {$P}sugerencias WHERE usuario=? AND visto=0 ORDER BY id");
    $s->execute([(string)$yo['usuario']]);
    return ['ok' => true, 'avisos' => $s->fetchAll()];
}
function avisosVistos(array $yo, array $ids): array {
    global $P;
    $s = db()->prepare("UPDATE {$P}sugerencias SET visto=1 WHERE id=? AND usuario=?");
    foreach (array_slice($ids, 0, 200) as $id) $s->execute([(int)$id, (string)$yo['usuario']]);
    return ['ok' => true];
}
function sugerenciaBorrar(array $yo, int $id): array {
    global $P;
    soloDueno($yo);
    $t = db()->prepare("SELECT cuenta_id, nombre, texto FROM {$P}sugerencias WHERE id=?"); $t->execute([$id]); $sg = $t->fetch(PDO::FETCH_ASSOC);
    db()->prepare("DELETE FROM {$P}sugerencias WHERE id=?")->execute([$id]);
    if ($sg) actividad($yo, (int)$sg['cuenta_id'], 'Borró', 'sugerencia', 'sug:' . $id, mb_substr('N.º ' . $id . ' de ' . $sg['nombre'] . ': ' . (string)$sg['texto'], 0, 200));
    return ['ok' => true];
}

/* ---------- PDF de informes ---------- */
function putPdf(array $yo, string $name, string $b64, string $sub): array {
    $name = nombreSeguro($name, 150);
    if ($name === '') throw new Falla('Nombre de PDF inválido');
    if (!preg_match('/\.pdf$/i', $name)) $name .= '.pdf';
    $sub = nombreSeguro($sub, 120);
    $d = carpeta((int)$yo['cuenta'], 'pdf' . ($sub !== '' ? '/' . $sub : ''));
    $bin = base64_decode($b64, true);
    if ($bin === false || substr($bin, 0, 4) !== '%PDF') throw new Falla('PDF inválido');
    if (file_put_contents("$d/$name", $bin, LOCK_EX) === false) throw new Falla('No se pudo guardar el PDF en el servidor');
    return ['ok' => true];
}

/* ---------- vista previa del producto (enlace de un ítem del presupuesto) ----------
   Lee del servidor las etiquetas Open Graph de la página (imagen, título, precio). Solo http(s) a direcciones públicas; se guarda 7 días. */
function ipPublica(string $host): bool {
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    if (!$ips) return false;
    foreach ($ips as $ip) if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
    return true;
}
/* foto del producto de una página: og:image, twitter:image, la imagen del Product en JSON-LD, itemprop=image, image_src, y si no hay, la primera imagen grande */
function ogFoto(string $html, string $final, callable $m): string {
    $abs = function (string $i) use ($final): string {
        $i = html_entity_decode(trim(str_replace('\\/', '/', $i)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($i === '' || stripos($i, 'data:') === 0) return '';
        if (preg_match('#^https?://#i', $i)) return $i;
        $b = parse_url($final); $base = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '');
        if (substr($i, 0, 2) === '//') return ($b['scheme'] ?? 'https') . ':' . $i;
        if ($i[0] === '/') return $base . $i;
        $dir = preg_replace('#/[^/]*$#', '/', (string)($b['path'] ?? '/')) ?: '/';
        return $base . $dir . $i;
    };
    $i = $m(['og:image:secure_url', 'og:image', 'og:image:url', 'twitter:image', 'twitter:image:src', 'image']);
    if ($i !== '') return $abs($i);
    if (preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $ld)) foreach ($ld[1] as $j) {
        if (preg_match('/"image"\s*:\s*\[?\s*"([^"]+)"/', $j, $x)) return $abs($x[1]);
        if (preg_match('/"image"\s*:\s*\[?\s*\{[^}]*"(?:url|contentUrl)"\s*:\s*"([^"]+)"/', $j, $x)) return $abs($x[1]);
    }
    if (preg_match('/<link[^>]+rel\s*=\s*["\']image_src["\'][^>]*href\s*=\s*["\']([^"\']+)/i', $html, $x)) return $abs($x[1]);
    if (preg_match('/<img[^>]+itemprop\s*=\s*["\']image["\'][^>]*>/i', $html, $x) && preg_match('/\s(?:data-src|src)\s*=\s*["\']([^"\']+)/i', $x[0], $y)) return $abs($y[1]);
    if (preg_match_all('/<img\b[^>]*>/i', $html, $im)) foreach ($im[0] as $t) {
        if (preg_match('/logo|icon|sprite|banner|pixel|blank|placeholder|avatar|flag|\.svg|\.gif/i', $t)) continue;
        if (!preg_match('/\s(?:data-src|data-zoom-image|data-large_image|src)\s*=\s*["\']([^"\']+\.(?:jpe?g|png|webp)(?:\?[^"\']*)?)["\']/i', $t, $y)) continue;
        if (preg_match('/\swidth\s*=\s*["\']?(\d+)/i', $t, $w) && (int)$w[1] < 150) continue;
        return $abs($y[1]);
    }
    return '';
}
/* Mercado Libre: código del artículo (MCO-123456789…) o del producto de catálogo (/p/MCO123…) y consulta a api.mercadolibre.com */
function mlVista(string $url): ?array {
    $h = strtolower((string)parse_url($url, PHP_URL_HOST));
    if (!preg_match('/(^|\.)mercadoli[bv]re\.com(\.[a-z]{2})?$|(^|\.)mercadolibre\.[a-z]{2}$/', $h)) return null;
    $q = []; parse_str((string)parse_url($url, PHP_URL_QUERY), $q);
    $fr = (string)parse_url($url, PHP_URL_FRAGMENT);
    $path = (string)parse_url($url, PHP_URL_PATH);
    $item = ''; $prod = '';
    foreach (['item_id', 'wid'] as $c) if (!empty($q[$c]) && preg_match('/^([A-Z]{3})-?(\d{6,})$/', (string)$q[$c], $x)) { $item = $x[1] . $x[2]; break; }
    if ($item === '' && preg_match('/(?:wid|item_id)=([A-Z]{3})-?(\d{6,})/', $fr, $x)) $item = $x[1] . $x[2];
    if (preg_match('#/p/([A-Z]{3})(\d{5,})#', $path, $x)) $prod = $x[1] . $x[2];
    elseif ($item === '' && preg_match('#/([A-Z]{3})-?(\d{6,})#', $path, $x)) $item = $x[1] . $x[2];
    /* 1.5.110: Mercado Libre ya no responde sin clave (403): se usa el token de la aplicación del dueño (Panel › Sistema › Mercado Libre) */
    $tk = mlToken();
    $pedir = function (string $u, bool $otra = true) use (&$pedir, &$tk): ?array {
        $ch = curl_init($u);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 7, CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $tk !== '' ? ['Authorization: Bearer ' . $tk] : [])]);
        $t = (string)curl_exec($ch); $cod = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
        if ($cod === 401 && $tk !== '' && $otra) { $tk = mlToken(true); return $tk !== '' ? $pedir($u, false) : null; }   // el token venció antes de tiempo: se pide otro una vez
        if (($cod === 401 || $cod === 403) && $otra) setMeta('mlError', ($tk === '' ? 'Falta la clave de la aplicación de Mercado Libre' : 'Mercado Libre no dejó ver el producto (' . $cod . ')') . '|' . time());
        $j = $cod === 200 ? json_decode($t, true) : null;
        return is_array($j) ? $j : null;
    };
    $foto = function (array $j): string {
        foreach ((array)($j['pictures'] ?? []) as $p) { $u = (string)($p['secure_url'] ?? $p['url'] ?? ''); if ($u !== '') return preg_replace('#^http://#', 'https://', $u); }
        return preg_replace('#^http://#', 'https://', (string)($j['secure_thumbnail'] ?? $j['thumbnail'] ?? ''));
    };
    $j = null;
    if ($item !== '') {
        $j = $pedir('https://api.mercadolibre.com/items/' . $item);
        if (!$j) { $L = $pedir('https://api.mercadolibre.com/items?ids=' . $item); if ($L && isset($L[0]['body']) && (int)($L[0]['code'] ?? 0) === 200) $j = $L[0]['body']; }
    }
    if ((!$j || $foto($j) === '') && $prod !== '') $j = $pedir('https://api.mercadolibre.com/products/' . $prod) ?: $j;
    if (!$j || $foto($j) === '') return null;
    $precio = $j['price'] ?? ($j['buy_box_winner']['price'] ?? '');
    $moneda = (string)($j['currency_id'] ?? ($j['buy_box_winner']['currency_id'] ?? ''));
    return ['titulo' => mb_substr((string)($j['title'] ?? $j['name'] ?? ''), 0, 200), 'imagen' => mb_substr($foto($j), 0, 1000),
            'precio' => $precio === '' || $precio === null ? '' : (string)$precio, 'moneda' => mb_substr($moneda, 0, 5), 'sitio' => 'Mercado Libre'];
}
function ogVista(string $url): array {
    $url = trim($url);
    $u = parse_url($url);
    if (!$u || !in_array(strtolower($u['scheme'] ?? ''), ['http', 'https'], true) || empty($u['host']) || strlen($url) > 2000) return ['ok' => false, 'error' => 'Enlace no válido'];
    $k = 'og3:' . md5($url);
    /* 1.5.110: si alguien ya le puso foto a este enlace, esa sale para todos */
    $fp = fotoEnlaceDe($url);
    $c = json_decode(meta($k, '') ?? '', true);
    if (is_array($c) && ($c['t'] ?? 0) > time() - 7 * 86400) return ['ok' => true] + ($fp !== '' ? ['imagen' => $fp, 'puesta' => true] : []) + $c['d'];
    if ($fp !== '') { $o = ogVistaLeer($url, $k); return ['ok' => true, 'imagen' => $fp, 'puesta' => true] + $o + ['titulo' => '', 'precio' => '', 'moneda' => '', 'sitio' => (string)parse_url($url, PHP_URL_HOST)]; }
    return ogVistaLeer($url, $k);
}
function ogVistaLeer(string $url, string $k): array {
    // Mercado Libre no entrega la página del producto a los servidores (manda a verificación o a la portada): se usa su API pública con el código del artículo
    $ml = mlVista($url);
    if ($ml) { try { setMeta($k, json_encode(['t' => time(), 'd' => $ml], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); } catch (Throwable $e) {} return ['ok' => true] + $ml; }
    $html = ''; $final = $url;
    for ($i = 0; $i < 4; $i++) {   // sigue redirecciones a mano para revisar cada destino
        $h = parse_url($final, PHP_URL_HOST);
        if (!$h || !ipPublica($h)) return ['ok' => false, 'error' => 'Enlace no permitido'];
        $ch = curl_init($final);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 7, CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_ENCODING => '', CURLOPT_MAXFILESIZE => 3000000,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: es-CO,es;q=0.9']]);
        $html = (string)curl_exec($ch);
        $cod = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $loc = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);
        if ($cod >= 300 && $cod < 400 && $loc !== '') { $final = $loc; continue; }
        break;
    }
    // si la tienda no respondió con la página, se pide otra vez identificándose como la vista previa de AcuiSuite (algunas aceptan así)
    if (!preg_match('/og:title|og:image|<title|ld\+json/i', $html) && ($h = parse_url($final, PHP_URL_HOST)) && ipPublica($h)) {
        $ch = curl_init($final);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 7, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_ENCODING => '', CURLOPT_MAXFILESIZE => 3000000,
            CURLOPT_USERAGENT => 'AcuiSuite/' . AV_VERSION . ' (vista previa de enlaces; +' . urlSuite() . ')', CURLOPT_HTTPHEADER => ['Accept: text/html']]);
        $h2 = (string)curl_exec($ch); if ((int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200) $html = $h2; curl_close($ch);
    }
    $html = substr($html, 0, 600000);
    // si la tienda mandó a la portada, al ingreso o a una verificación, no es el producto: mejor no mostrar nada que mostrar algo equivocado
    $pf = (string)parse_url($final, PHP_URL_PATH);
    if ($final !== $url && (trim($pf, '/') === '' || preg_match('#login|signin|verif|captcha|challenge|gz/account#i', $final))) return ['ok' => true, 'titulo' => '', 'imagen' => '', 'precio' => '', 'moneda' => '', 'sitio' => (string)parse_url($url, PHP_URL_HOST)];
    $m = function (array $names) use ($html): string {
        foreach ($names as $n) {
            $q = preg_quote($n, '/');
            if (preg_match('/<meta[^>]+(?:property|name|itemprop)\s*=\s*["\']' . $q . '["\'][^>]*content\s*=\s*["\']([^"\']*)["\']/i', $html, $x)
             || preg_match('/<meta[^>]+content\s*=\s*["\']([^"\']*)["\'][^>]*(?:property|name|itemprop)\s*=\s*["\']' . $q . '["\']/i', $html, $x))
                if (trim($x[1]) !== '') return html_entity_decode(trim($x[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return '';
    };
    $titulo = $m(['og:title', 'twitter:title']);
    if ($titulo === '' && preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $x)) $titulo = html_entity_decode(trim(preg_replace('/\s+/', ' ', $x[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $img = ogFoto($html, $final, $m);
    $precio = $m(['product:price:amount', 'og:price:amount', 'price']);
    if ($precio === '' && preg_match('/"price"\s*:\s*"?([0-9][0-9.,]*)"?/', $html, $x)) $precio = $x[1];
    $moneda = $m(['product:price:currency', 'og:price:currency', 'priceCurrency']);
    if ($moneda === '' && preg_match('/"priceCurrency"\s*:\s*"([A-Z]{3})"/', $html, $x)) $moneda = $x[1];
    $d = ['titulo' => mb_substr($titulo, 0, 200), 'imagen' => mb_substr($img, 0, 1000), 'precio' => mb_substr($precio, 0, 30), 'moneda' => mb_substr($moneda, 0, 5),
          'sitio' => mb_substr($m(['og:site_name']) ?: (string)parse_url($final, PHP_URL_HOST), 0, 80)];
    if ($d['imagen'] !== '') try { setMeta($k, json_encode(['t' => time(), 'd' => $d], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); } catch (Throwable $e) {}
    return ['ok' => true] + $d;
}

/* foto de un producto que la tienda no deja mostrar desde otra página: la baja el servidor (solo imágenes de direcciones públicas, hasta 3 MB) */
function ogImagen(string $url): array {
    for ($i = 0; $i < 3; $i++) {
        $u = parse_url($url);
        if (!$u || !in_array(strtolower($u['scheme'] ?? ''), ['http', 'https'], true) || empty($u['host']) || !ipPublica($u['host'])) return ['ok' => false, 'error' => 'Enlace no permitido'];
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 3000000,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36', CURLOPT_HTTPHEADER => ['Accept: image/*']]);
        $b = (string)curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $l = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL); curl_close($ch);
        if ($c >= 300 && $c < 400 && $l !== '') { $url = $l; continue; }
        $t = $c === 200 && strlen($b) < 3000000 ? (@getimagesizefromstring($b)['mime'] ?? '') : '';
        if (!in_array($t, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) break;
        return ['ok' => true, 'data' => 'data:' . $t . ';base64,' . base64_encode($b)];
    }
    return ['ok' => false, 'error' => 'La foto no está disponible'];
}

/* ---------- entrada ---------- */
try {
    $raw = file_get_contents('php://input');
    $r = json_decode((string)$raw, true);
    if (!is_array($r)) out(['ok' => false, 'error' => 'Solicitud inválida']);
    if (isset($_GET['tg'])) tgRecibe($r);   // Telegram entrega lo que escriben los asesores
    $accion = (string)($r['action'] ?? '');
    if ($accion === 'version') { $o = ['ok' => true, 'version' => AV_VERSION];   // las apps lo preguntan cada 5 minutos: también sirve para que el servidor busque su versión nueva
        if (is_array($CFG) && actToca()) outSigue($o, 'actSegundoPlano'); out($o); }
    if ($accion === 'fishAviso') fishAviso((string)$raw, $r);   // 1.5.106: AcuiSoft Fish avisa (firmado con la clave secreta)
    if ($accion === 'login') out(login(strtolower(trim((string)($r['usuario'] ?? ''))), (string)($r['clave'] ?? '')));
    if ($accion === 'claveOlvido') claveOlvido($r);
    if ($accion === 'claveNueva') out(claveNueva($r));
    if (in_array($accion, ['chatConfig', 'chatAspecto', 'chatPreguntas', 'chatEnviar', 'chatDatos', 'chatSinc', 'chatTerminar'], true)) chatPublico($accion, $r);
    $yo = sesion($r);
    if (!$yo && $PLAN_FIN !== null) out(['ok' => false, 'error' => 'PLAN', 'mensaje' => planCerradoTx($PLAN_FIN), 'hasta' => $PLAN_FIN]);
    if (!$yo && $DEMO_FIN !== null) out(['ok' => false, 'error' => 'DEMO', 'vence' => $DEMO_FIN, 'contacto' => contactoDemo()]);
    if (!$yo) out(['ok' => false, 'error' => !empty($r['token']) ? 'SESION' : 'Clave incorrecta']);
    $r = frenoObservador($yo, $accion, $r);
    if (in_array($accion, ['fishEstado', 'fishClaveNueva', 'fishClaveQuitar', 'fishVistas'], true)) fishPanel($yo, $accion, $r);
    if (esVentas($yo) && !in_array($accion, VENTAS_PUEDE, true)) out(['ok' => false, 'error' => 'Tu usuario solo atiende los chats de AcuiBoot']);
    if (in_array($accion, ['botFaq', 'botFaqSet', 'botFallosQuitar', 'botRegistro', 'botRegistroHoja'], true)) botPanel($yo, $accion, $r);
    if ($accion === 'chatAjustesSet' || str_starts_with($accion, 'prospecto')) chatPanel($yo, $accion, $r);
    if (str_starts_with($accion, 'chatAct')) chatActualiza($yo, $accion, $r);
    if (preg_match('/^tg[A-Z]/', $accion)) tgPanel($yo, $accion, $r);
    if ($accion === 'mapaDatos') out(mapaDatos($yo, $r));
    if (preg_match('/^rec[A-Z]/', $accion)) recPanel($yo, $accion, $r);

    if ($accion === 'ogVista') out(ogVista((string)($r['url'] ?? '')));
    if ($accion === 'ogImagen') out(ogImagen((string)($r['url'] ?? '')));
    $db = db();
    if (preg_match('/^act[A-Z]/', $accion)) actPanel($yo, $accion, $r);   // Panel › Sistema › Actualizaciones
    // las consultas de cada pocos segundos (¿hay cambios?, ¿quién está?) no hacen fila con lo demás
    if ($accion === 'preVivos') out(preVivos($yo));
    if ($accion === 'preHistorial') out(preHistorial($yo, $r));
    if ($accion === 'preSinc' && empty($r['ops']) && jnRev((int)$yo['cuenta'], (string)($r['doc'] ?? ''))) out(preSinc($yo, $r, (string)$raw));
    $db->query("SELECT GET_LOCK('acuivisita_{$P}', 30)");
    try { respaldoAutomatico(); } catch (Throwable $e) {}
    try { limpiarApks(); } catch (Throwable $e) {}
    try { limpiarMensajes(); } catch (Throwable $e) {}
    try { vaciarPapelera(); } catch (Throwable $e) {}
    try { avisosPlan(); } catch (Throwable $e) {}   // 1.5.107: advertencias del plan por campana y correo
    switch ($accion) {
        case 'ping':       /* 1.5.105: la llave de las herramientas (galleta) se renueva si falta: sin ella el modo sin internet no podía guardar las herramientas (se quedaba en 14 %) */
                           $tk = (string)($r['token'] ?? ''); if (preg_match('/^[a-f0-9]{64}$/', $tk) && (string)($_COOKIE[SUITE_COOKIE] ?? '') !== $tk) galleta($tk, time() + 180 * 86400);
                           if ((int)$yo['cuenta'] !== 1) { try { asegurarGranjas($yo, (int)$yo['cuenta']); } catch (Throwable $e) {} }
                           if (!empty($yo['firma'])) { try { copiarFirma((int)$yo['cuenta'], (string)$yo['firma']); } catch (Throwable $e) {} }
                           $o = (['ok' => true, 'owner' => servidor(), 'carpeta' => '', 'user' => $yo, 'cuenta' => pubCuenta(cuenta((int)$yo['cuenta'])), 'version' => AV_VERSION, 'mensajes' => mensajesSinLeer($yo)]
                               + (esDueno($yo) ? ['chats' => chatSinLeer((string)$yo['usuario']), 'semanal' => (string)(meta('respaldoSemanal', '') ?? ''), 'actNueva' => actEstadoGuardado()] : (esVentas($yo) ? ['chats' => chatSinLeer((string)$yo['usuario'])] : [])));
                           /* después de responder: avisos programados y buscar (o instalar sola) la versión nueva de AcuiSuite */
                           $rec = esDueno($yo) && recordarToca(); $act = actToca();
                           if ($rec || $act) outSigue($o, function () use ($rec, $act) { if ($rec) recordarCorre(); if ($act) actSegundoPlano(); }); out($o);
        case 'logout':
            if (!empty($r['token'])) $db->prepare("DELETE FROM {$P}sesiones WHERE token=?")->execute([hash('sha256', (string)$r['token'])]);
            galleta('', time() - 3600);
            out(['ok' => true]);
        case 'users':      out(users($yo, $r));
        case 'saveUser':   puedeUsuarios($yo); out(saveUser($yo, is_array($r['user'] ?? null) ? $r['user'] : []));
        case 'claveCambiar': out(claveCambiar($yo, $r));
        case 'perfil':     out(perfil($yo, (is_array($r['perfil'] ?? null) ? $r['perfil'] : []) + ['token' => (string)($r['token'] ?? '')]));
        case 'actividad':  out(verActividad($yo, $r));
        /* 1.5.109: qué herramienta abrió cada quien (una vez cada 30 minutos por herramienta) */
        case 'abrio':      $hz = ['visita' => 'Visita', 'monitoreo' => 'Monitoreo', 'feed' => 'Feed', 'volumen' => 'Volumen', 'formula' => 'Formula', 'presupuesto' => 'Presupuesto y Proyección', 'panel' => 'Panel'];
                           $hk = (string)($r['herramienta'] ?? ''); if (isset($hz[$hk])) actividad($yo, (int)$yo['cuenta'], 'Abrió', 'herramienta', 'h:' . $hk, 'Abrió ' . $hz[$hk]); out(['ok' => true]);
        case 'delUser':    out(delUser($yo, (string)($r['usuario'] ?? '')));
        case 'mensajeEquipo': out(mensajeEquipo($yo, $r));
        case 'mensajesDestinos': out(mensajesDestinos($yo));
        case 'mensajeEnviar': out(mensajeEnviar($yo, $r));
        case 'mensajesEnviados': out(mensajesEnviados($yo));
        case 'mensajeBorrar': out(mensajeBorrar($yo, (string)($r['lote'] ?? '')));
        case 'misMensajes': out(misMensajes($yo));
        case 'mensajeQuitar':  out(mensajeQuitar($yo, (int)($r['id'] ?? 0)));
        case 'avisosClave':    $k = llavesAvisos(); out(['ok' => true, 'clave' => $k['pub']]);
        case 'avisosActivar':  out(avisosActivar($yo, $r));
        case 'avisosQuitar':   out(avisosQuitar($yo, $r));
        case 'avisosApp':      out(avisosApp($yo, $r));
        case 'avisosProbar':   out(['ok' => true, 'equipos' => avisarEquipos([$yo['usuario']], ['t' => 'Aviso de prueba', 'c' => 'Los avisos de AcuiSuite funcionan en este equipo.', 'id' => 'prueba', 'u' => ''])]);
        case 'mensajesLeidos': out(mensajesLeidos($yo, is_array($r['ids'] ?? null) ? $r['ids'] : []));
        case 'claveAzar':  out(['ok' => true, 'clave' => claveAzar()]);
        case 'cuentas':    out(cuentas($yo) + ['contactoDemo' => contactoDemo()]);
        case 'contactoDemo':
            soloDueno($yo);
            $cd = is_array($r['contacto'] ?? null) ? $r['contacto'] : [];
            $correoD = strtolower(trim((string)($cd['correo'] ?? '')));
            if ($correoD !== '' && !correoValido($correoD)) throw new Falla('El correo no es válido');
            setMeta('contactoDemo', json_encode(['correo' => $correoD, 'mensaje' => mb_substr(trim((string)($cd['mensaje'] ?? '')), 0, 400)], JSON_UNESCAPED_UNICODE));
            out(['ok' => true, 'contactoDemo' => contactoDemo()]);
        case 'clienteEstado': out(clienteEstado($yo, $r));
        case 'granjaNueva':   out(granjaNueva($yo, $r));
        case 'granjaVer':       out(granjaVer($yo, $r));
        case 'granjaEditar':    out(granjaEditar($yo, $r));
        case 'granjaQuitar':    out(granjaQuitar($yo, $r));
        case 'granjasEnlazar':  soloDueno($yo); out(['ok' => true, 'n' => enlazarGranjas($yo, true)]);
        case 'mlAjustes':       out(mlAjustes($yo, $r));
        case 'fotoEnlace':      out(fotoEnlace($yo, $r));
        case 'granjaEstanques': out(granjaEstanques($yo, $r));
        case 'pruebaEstado':    out(pruebaEstado($yo));
        case 'pruebaCrear':     out(pruebaCrear($yo));
        case 'pruebaBorrar':    out(pruebaBorrar($yo));
        case 'usuariosActivar': soloDueno($yo); out(['ok' => true, 'n' => usuariosActivar((int)($r['cuenta'] ?? 0))]);
        case 'clienteEspejo': soloDueno($yo); clienteEspejo($yo, (int)($r['cuenta'] ?? 0)); out(['ok' => true]);
        case 'saveCuenta': out(saveCuenta($yo, is_array($r['cuenta'] ?? null) ? $r['cuenta'] : []));
        case 'correoGet':
            soloDueno($yo);
            $a = ajustesCorreo(); $a['tieneClave'] = $a['clave'] !== ''; unset($a['clave']);
            out(['ok' => true, 'correo' => $a]);
        case 'correoSet':
            soloDueno($yo);
            $n = is_array($r['correo'] ?? null) ? $r['correo'] : [];
            $g = json_decode(meta('correo', '{}') ?? '{}', true) ?: [];
            foreach (['remitente', 'nombre', 'servidor', 'seguridad', 'asunto', 'mensaje'] as $k) if (array_key_exists($k, $n)) $g[$k] = mb_substr(trim((string)$n[$k]), 0, $k === 'mensaje' ? 2000 : 200);
            if (array_key_exists('puerto', $n)) $g['puerto'] = (int)$n['puerto'];
            if (!empty($n['clave'])) $g['clave'] = (string)$n['clave'];
            if (!empty($g['remitente']) && !filter_var($g['remitente'], FILTER_VALIDATE_EMAIL)) throw new Falla('El correo remitente no es válido');
            setMeta('correo', json_encode($g, JSON_UNESCAPED_UNICODE));
            out(['ok' => true]);
        case 'correoPrueba':
            soloDueno($yo);
            $para = trim((string)($r['para'] ?? ''));
            if (!filter_var($para, FILTER_VALIDATE_EMAIL)) throw new Falla('Escribe un correo válido para la prueba');
            bienvenida($para, 'Prueba', 'usuario.de.prueba', 'Clave1234', 'operador', 'Cuenta de prueba');
            out(['ok' => true]);
    }
    // de aquí en adelante: datos de AcuiVisita de la cuenta de quien entra
    switch ($accion) {
        case 'preSinc':  out(preSinc($yo, $r, (string)$raw));
        case 'pull':     out(pull($yo, (int)($r['since'] ?? 0), mb_substr((string)($r['tipo'] ?? ''), 0, 20)));
        case 'push':     out(push(is_array($r['items'] ?? null) ? $r['items'] : [], $yo + ['web' => true]));
        case 'faltan':   out(faltan($yo, is_array($r['ids'] ?? null) ? $r['ids'] : []));
        case 'respaldo': out(respaldo($yo));
        case 'respaldosLista': out(respaldosLista($yo));
        case 'respaldoBajar': out(respaldoBajar($yo, (string)($r['nombre'] ?? '')));
        case 'restaurar': out(restaurar(isset($r['cuentaDestino']) && esDueno($yo) ? cuentaDestino($yo, $r) : $yo, $r));
        case 'putImg':   out(putImg(isset($r['cuentaDestino']) && esDueno($yo) ? cuentaDestino($yo, $r) : $yo, (string)($r['id'] ?? ''), (string)($r['data'] ?? '')));
        case 'respaldoSitio': out(respaldoSitio($yo, (string)($r['fecha'] ?? '')));
        case 'respaldoPlazo': soloDueno($yo); setMeta('respaldoDias', (string)max(7, min(365, (int)($r['dias'] ?? 30)))); respaldoAutomatico(true); out(['ok' => true, 'plazo' => respaldoPlazo()]);
        case 'respaldoAhora': soloDueno($yo); respaldoAutomatico(true); out(['ok' => true, 'error' => (string)(meta('respaldoError', '') ?? ''), 'ultimo' => (string)(meta('respaldoDia', '') ?? '')]);
        case 'restaurarSugerencias': out(restaurarSugerencias($yo, is_array($r['sugerencias'] ?? null) ? $r['sugerencias'] : []));
        case 'sugerir':  out(sugerir($yo, $r));
        case 'misAvisos': out(misAvisos($yo));
        case 'avisosVistos': out(avisosVistos($yo, is_array($r['ids'] ?? null) ? $r['ids'] : []));
        case 'sugerencias': out(sugerencias($yo));
        case 'sugerenciaEstado': out(sugerenciaEstado($yo, $r));
        case 'sugerenciaBorrar': out(sugerenciaBorrar($yo, (int)($r['id'] ?? 0)));
        case 'getImg':   out(getImg($yo, (string)($r['id'] ?? '')));
        case 'putPdf':   out(putPdf($yo, (string)($r['name'] ?? ''), (string)($r['data'] ?? ''), (string)($r['carpeta'] ?? '')));
    }
    out(['ok' => false, 'error' => 'Acción desconocida']); // el bloqueo se libera solo al cerrar la conexión
} catch (Falla $e) {
    out(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('AcuiSuite: ' . $e->getMessage());
    // al dueño se le muestra la causa; a los demás, no. Las del chat quedan anotadas para verlas en el Registro
    $det = mb_substr($e->getMessage(), 0, 300) . ' · ' . basename($e->getFile()) . ':' . $e->getLine(); $due = false; try { $due = !empty($yo) && esDueno($yo); } catch (Throwable $x) {}
    if (str_starts_with((string)($accion ?? ''), 'chat') || str_starts_with((string)($accion ?? ''), 'bot') || str_starts_with((string)($accion ?? ''), 'prospecto')) falloChat((string)$accion, $det);
    $otra = bdOtraVez($e); if (($accion ?? '') === 'chatEnviar') chatDeshace();
    out(['ok' => false, 'error' => 'Error del servidor. Inténtalo de nuevo en un momento.' . ($due ? ' [' . $det . ']' : '')] + ($otra ? ['otra' => 1] : []));
}
