<?php
/*
 * AcuiSuite · actualizar solo AcuiBoot (el chat) desde Panel › AcuiBoot › Ajustes › Actualizar.
 * Recibe un zip con acuiboot.json y únicamente archivos del chat. Guarda copia de lo anterior y vuelve atrás si algo falla.
 * No hace falta editar este archivo.
 */
declare(strict_types=1);

const CHATACT_OK = '#^(comun/(chat|prospectos|registro|chatajustes)\.js|comun/vista-chat\.html|comun/mapa\.json|api/(chat|bot|telegram|recordar|mapa)\.php|api/preguntas\.txt|iconos/suite/(acuiboot|acuiboot-cara|prog-acuisuite|prog-acuisoft-fish)\.png)$#';
function chatRaiz(): string { return dirname(__DIR__); }
function chatVerDe(string $js): string { return preg_match("/var VER = '(\d+\.\d+\.\d+)'/", $js, $m) ? $m[1] : ''; }
function chatVer(): string { return chatVerDe((string)@file_get_contents(chatRaiz() . '/comun/chat.js')); }
function chatCopia(): string { return carpetaRespaldos() . '/acuiboot'; }

/* mira el zip por dentro sin instalar nada */
function chatActLee(string $b64): array {
    $no = 'Este archivo no es una actualización de AcuiBoot. Sube el zip que se llama acuiboot y la versión.';
    if (!class_exists('ZipArchive')) throw new Falla('A tu hosting le falta la extensión Zip de PHP. Sube la actualización completa de AcuiSuite por el administrador de archivos.');
    $bin = base64_decode($b64, true); if ($bin === false || strlen($bin) < 100 || strlen($bin) > 6291456 || substr($bin, 0, 2) !== 'PK') throw new Falla($no);
    $t = tempnam(sys_get_temp_dir(), 'acb'); if ($t === false || file_put_contents($t, $bin) === false) throw new Falla('El servidor no pudo guardar el archivo. Revisa el espacio de tu hosting.');
    $z = new ZipArchive(); $A = [];
    try {
        if ($z->open($t) !== true) throw new Falla($no);
        if ($z->numFiles < 2 || $z->numFiles > 40) throw new Falla($no);
        $tot = 0;
        for ($i = 0; $i < $z->numFiles; $i++) { $s = $z->statIndex($i); $n = (string)($s['name'] ?? ''); $tot += (int)($s['size'] ?? 0); if ($tot > 12582912 || ($n !== 'acuiboot.json' && !preg_match(CHATACT_OK, $n))) throw new Falla($no); $A[$n] = (string)$z->getFromIndex($i); }
    } finally { @$z->close(); @unlink($t); }
    $j = json_decode($A['acuiboot.json'] ?? '', true); unset($A['acuiboot.json']);
    if (!is_array($j) || ($j['app'] ?? '') !== 'AcuiBoot' || !is_array($j['archivos'] ?? null) || !isset($A['comun/chat.js'])) throw new Falla($no);
    $v = (string)($j['version'] ?? ''); if (!preg_match('/^\d+\.\d+\.\d+$/', $v) || chatVerDe($A['comun/chat.js']) !== $v) throw new Falla($no);
    if (array_diff_key($A, $j['archivos']) || array_diff_key($j['archivos'], $A)) throw new Falla($no);
    foreach ($A as $n => $x) {
        if (!hash_equals((string)$j['archivos'][$n], hash('sha256', $x))) throw new Falla('El archivo está dañado o incompleto. Descárgalo otra vez.');
        if (str_ends_with($n, '.php')) { try { token_get_all($x, TOKEN_PARSE); } catch (Throwable $e) { throw new Falla('La actualización trae un error (' . $n . '). No se instaló nada.'); } }
        if (str_ends_with($n, '.png') && substr($x, 0, 4) !== "\x89PNG") throw new Falla($no);
    }
    $ya = chatVer();
    if ($ya !== '' && version_compare($v, $ya, '<')) throw new Falla('Ese archivo es la versión ' . $v . ', más vieja que la tuya (' . $ya . '). No se instaló.');
    if ($v === $ya) throw new Falla('Ya tienes AcuiBoot ' . $v . '. No hay nada que actualizar.');
    $su = (string)($j['suite'] ?? ''); if ($su !== '' && version_compare(AV_VERSION, $su, '<')) throw new Falla('Esta versión del chat necesita AcuiSuite ' . $su . ' o más nueva. Tienes la ' . AV_VERSION . '.');
    return ['ver' => $v, 'notas' => array_slice(array_map(fn($x) => mb_substr((string)$x, 0, 200), is_array($j['notas'] ?? null) ? $j['notas'] : []), 0, 12), 'A' => $A];
}
/* escribe al lado y después cambia el nombre: nunca queda un archivo a medias */
function chatPonArchivo(string $n, string $x): void {
    $f = chatRaiz() . '/' . $n; $t = $f . '.nuevo'; if (file_put_contents($t, $x, LOCK_EX) !== strlen($x)) { @unlink($t); throw new Falla('No se pudo escribir ' . $n . '. Revisa el espacio y los permisos de tu hosting.'); }
    @chmod($t, is_file($f) ? (fileperms($f) & 0777) : 0644); if (!rename($t, $f)) { @unlink($t); throw new Falla('No se pudo cambiar ' . $n . '.'); }
    clearstatcache(true, $f); if (str_ends_with($n, '.php') && function_exists('opcache_invalidate')) @opcache_invalidate($f, true);
}
function chatVuelve(): string {
    $d = chatCopia(); $j = json_decode((string)@file_get_contents("$d/copia.json"), true); if (!is_array($j) || empty($j['archivos'])) throw new Falla('No hay una versión anterior guardada');
    foreach ($j['archivos'] as $n => $h) { if (!preg_match(CHATACT_OK, (string)$n)) throw new Falla('La copia guardada no es válida'); if ($h === '') continue; $x = (string)@file_get_contents("$d/" . str_replace('/', '__', $n)); if (!hash_equals($h, hash('sha256', $x))) throw new Falla('La copia guardada está dañada'); $L[$n] = $x; }
    foreach ($L ?? [] as $n => $x) chatPonArchivo($n, $x);
    foreach ($j['archivos'] as $n => $h) if ($h === '') @unlink(chatRaiz() . '/' . $n);
    return (string)$j['version'];
}
function chatCopiaInfo(): ?array { $j = json_decode((string)@file_get_contents(chatCopia() . '/copia.json'), true); return is_array($j) && !empty($j['version']) ? ['ver' => $j['version'], 'fecha' => (string)($j['fecha'] ?? '')] : null; }
/* ¿sigue respondiendo el servidor con los archivos nuevos? null = el hosting no deja hacer la prueba */
function chatResponde(): ?bool {
    if (!function_exists('curl_init')) return null;
    foreach (['version', 'chatConfig', 'chatPreguntas'] as $a) {
        $c = curl_init(urlSuite() . 'api/'); curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['action' => $a]), CURLOPT_HTTPHEADER => ['Content-Type: text/plain'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
        $x = curl_exec($c); $h = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); unset($c); if ($x === false || $h === 0 || ($h >= 300 && $h < 500)) return null;
        $j = json_decode((string)$x, true); if ($h >= 500 || !is_array($j) || (empty($j['ok']) && stripos((string)($j['error'] ?? ''), 'servidor') !== false)) return false;
    }
    return true;
}
/* instalar cambia programas del servidor: pide otra vez la contraseña */
function chatPideClave(array $yo, string $clave): void {
    global $CLAVE, $CLAVE_OK; topeClave('c:' . ip(), 10); $ok = false;
    if ($yo['usuario'] === 'admin') $ok = $CLAVE_OK && hash_equals($CLAVE, $clave); else { $u = usuario((string)$yo['usuario']); $ok = $u && password_verify($clave, $u['hash']); }
    if (!$ok) { anotaClave('c:' . ip()); throw new Falla('La contraseña no es correcta'); }
}
function chatActualiza(array $yo, string $accion, array $r): void {
    soloDueno($yo);
    if ($accion === 'chatActInfo') out(['ok' => true, 'ver' => chatVer(), 'antes' => chatCopiaInfo()]);
    if ($accion === 'chatActRevisa') { $z = chatActLee((string)($r['zip'] ?? '')); out(['ok' => true, 'ver' => $z['ver'], 'tienes' => chatVer(), 'notas' => $z['notas'], 'n' => count($z['A'])]); }
    if ($accion === 'chatActVolver') {
        chatPideClave($yo, (string)($r['clave'] ?? '')); $de = chatVer(); $v = chatVuelve(); foreach (glob(chatCopia() . '/*') ?: [] as $f) @unlink($f);
        actividad($yo, (int)$yo['cuenta'], 'Cambió', 'acuiboot', $v, 'Volvió de AcuiBoot ' . $de . ' a la ' . $v); out(['ok' => true, 'ver' => $v]);
    }
    if ($accion !== 'chatActInstala') out(['ok' => false, 'error' => 'Acción desconocida']);
    chatPideClave($yo, (string)($r['clave'] ?? '')); $z = chatActLee((string)($r['zip'] ?? '')); $ya = chatVer(); ignore_user_abort(true); @set_time_limit(120);
    foreach ($z['A'] as $n => $x) { $f = chatRaiz() . '/' . $n; if (!is_writable(dirname($f)) || (is_file($f) && !is_writable($f))) throw new Falla('El servidor no deja cambiar ' . $n . '. No se instaló nada.'); }
    $d = chatCopia(); if (!is_dir($d) && !@mkdir($d, 0755, true)) throw new Falla('No se pudo guardar la copia de seguridad. No se instaló nada.');
    foreach (glob("$d/*") ?: [] as $f) @unlink($f);
    $c = ['version' => $ya, 'fecha' => gmdate('c'), 'archivos' => []];
    foreach ($z['A'] as $n => $x) { $f = chatRaiz() . '/' . $n; if (!is_file($f)) { $c['archivos'][$n] = ''; continue; } $v = (string)file_get_contents($f); if (file_put_contents("$d/" . str_replace('/', '__', $n), $v) !== strlen($v)) throw new Falla('No se pudo guardar la copia de seguridad. No se instaló nada.'); $c['archivos'][$n] = hash('sha256', $v); }
    if (!file_put_contents("$d/copia.json", json_encode($c))) throw new Falla('No se pudo guardar la copia de seguridad. No se instaló nada.');
    try { foreach ($z['A'] as $n => $x) chatPonArchivo($n, $x); } catch (Throwable $e) { chatVuelve(); throw new Falla($e->getMessage() . ' AcuiBoot sigue en la versión ' . $ya . '.'); }
    if (chatResponde() === false) { chatVuelve(); throw new Falla('La versión nueva no respondió bien y AcuiBoot volvió a la ' . $ya . '. No perdiste nada.'); }
    actividad($yo, (int)$yo['cuenta'], 'Cambió', 'acuiboot', $z['ver'], 'Actualizó AcuiBoot de la ' . $ya . ' a la ' . $z['ver']);
    out(['ok' => true, 'ver' => $z['ver'], 'antes' => $ya]);
}
