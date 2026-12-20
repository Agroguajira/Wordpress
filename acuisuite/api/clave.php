<?php
/*
 * AcuiSuite · Contraseñas: cambiar la propia y recuperar el usuario o la contraseña por correo.
 * No hace falta editar este archivo.
 */
declare(strict_types=1);

const CLAVE_MIN = 60;   // minutos que dura el enlace del correo

function tokenPropio(array $r): string { $t = (string)($r['token'] ?? ''); return $t !== '' ? $t : (string)($_COOKIE[SUITE_COOKIE] ?? ''); }

/* guarda la contraseña nueva y cierra las demás sesiones de esa persona (menos la de este equipo, si se indica) */
function ponerClave(string $usuario, string $clave, string $menos = ''): void {
    global $P;
    db()->prepare("UPDATE {$P}usuarios SET hash=? WHERE usuario=?")->execute([password_hash($clave, PASSWORD_DEFAULT), $usuario]);
    db()->prepare("DELETE FROM {$P}sesiones WHERE usuario=? AND token<>?")->execute([$usuario, $menos === '' ? '' : hash('sha256', $menos)]);
    db()->prepare("DELETE FROM {$P}meta WHERE k LIKE 'olvido:%' AND v LIKE ?")->execute(['%|' . addcslashes($usuario, '%_\\')]);
}

/* con la sesión abierta: pide la actual */
function claveCambiar(array $yo, array $r): array {
    if ($yo['usuario'] === 'admin') throw new Falla('La contraseña del usuario admin se cambia en el archivo api/config.php del servidor');
    $u = usuario($yo['usuario']);
    if (!$u) throw new Falla('Usuario no encontrado');
    if (esDeFish((int)$u['cuenta_id'])) throw new Falla('Tu cuenta viene de AcuiSoft Fish: cambia la contraseña en AcuiSoft Fish y aquí se actualiza sola.');
    topeClave('c:' . ip(), 10);
    if (!password_verify((string)($r['actual'] ?? ''), $u['hash'])) { anotaClave('c:' . ip()); throw new Falla('La contraseña actual no es correcta'); }
    $n = (string)($r['clave'] ?? '');
    claveSegura($n);
    if (password_verify($n, $u['hash'])) throw new Falla('La contraseña nueva es igual a la actual');
    ponerClave($u['usuario'], $n, tokenPropio($r));
    actividad($yo, (int)$u['cuenta_id'], 'Cambió', 'usuario', $u['usuario'], 'Cambió su contraseña');
    return ['ok' => true];
}

/* freno a los intentos, en la misma tabla de la entrada (15 minutos) */
function topeClave(string $quien, int $max): void {
    global $P;
    db()->prepare("DELETE FROM {$P}intentos WHERE t < ?")->execute([gmdate('Y-m-d H:i:s', time() - 900)]);
    $s = db()->prepare("SELECT COUNT(*) FROM {$P}intentos WHERE ip=?");
    $s->execute([mb_substr($quien, 0, 64)]);
    if ((int)$s->fetchColumn() >= $max) throw new Falla('Demasiados intentos. Espera 15 minutos e inténtalo de nuevo.');
}
function anotaClave(string $quien): void { global $P; db()->prepare("INSERT INTO {$P}intentos (ip,t) VALUES (?,?)")->execute([mb_substr($quien, 0, 64), ahora()]); }

function correoDe(array $u): string {
    foreach ([(string)($u['correo'] ?? ''), (string)$u['usuario']] as $c) if ($c !== '' && filter_var($c, FILTER_VALIDATE_EMAIL)) return strtolower($c);
    return '';
}

/* sin sesión: recibe un usuario o un correo. La respuesta es siempre la misma, para no revelar quién tiene cuenta */
function claveOlvido(array $r): void {
    global $P;
    $d = mb_strtolower(trim(mb_substr((string)($r['dato'] ?? ''), 0, 120)));
    if (mb_strlen($d) < 3) throw new Falla('Escribe tu usuario o tu correo');
    if ($d === 'admin') throw new Falla('La contraseña del usuario admin se cambia en el archivo api/config.php del servidor');
    topeClave('o:' . ip(), 5);
    anotaClave('o:' . ip());
    if (ajustesCorreo()['remitente'] === '') { throw new Falla('El envío de correos no está configurado. Pídele una contraseña nueva al administrador.'); }
    // se responde primero: así la demora del correo tampoco revela nada
    $j = json_encode(['ok' => true, 'min' => CLAVE_MIN], JSON_UNESCAPED_UNICODE);
    ignore_user_abort(true);
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8'); header('Content-Length: ' . strlen($j)); header('Connection: close');
    echo $j;
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request(); else flush();
    try { claveEnviar($d); } catch (Throwable $e) { error_log('AcuiSuite, recuperar contraseña: ' . $e->getMessage()); }
    exit;
}

function claveEnviar(string $d): void {
    global $P;
    limpiarOlvidos();
    $s = db()->prepare("SELECT * FROM {$P}usuarios WHERE activo=1 AND (usuario=? OR correo=?) LIMIT 20");
    $s->execute([$d, $d]);
    $por = [];
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $c = cuenta((int)$u['cuenta_id']);
        if (!$c || !$c['activo'] || vencida($c)) continue;
        if (isset(leerDatos($c['datos'] ?? '')['fishId'])) continue;   // 1.5.106: las cuentas de AcuiSoft Fish recuperan la contraseña en AcuiSoft Fish
        // como máximo 3 enlaces por hora para la misma persona
        $q = db()->prepare("SELECT COUNT(*) FROM {$P}meta WHERE k LIKE 'olvido:%' AND v LIKE ?");
        $q->execute(['%|' . addcslashes($u['usuario'], '%_\\')]);
        if ((int)$q->fetchColumn() >= 3) continue;
        $m = correoDe($u);
        if ($m === '') claveSinCorreo($u, $c); else $por[$m][] = [$u, $c];
    }
    foreach ($por as $m => $L) {
        $filas = []; $a = ajustesCorreo();
        $url = (meta('sitio', '') ?: urlSuite());
        foreach ($L as [$u, $c]) {
            $t = bin2hex(random_bytes(32));
            setMeta('olvido:' . hash('sha256', $t), time() . '|' . $u['usuario']);
            $filas[] = [$u, $c, $url . '#restablecer=' . $t];
        }
        [$html, $texto] = claveCorreo((string)$L[0][0]['nombre'], $filas);
        enviarCorreo($a, $m, (string)$L[0][0]['nombre'], 'Recupera tu acceso a AcuiSuite', $html, $texto);
    }
}
function limpiarOlvidos(): void { global $P; db()->prepare("DELETE FROM {$P}meta WHERE k LIKE 'olvido:%' AND CAST(v AS UNSIGNED) < ?")->execute([time() - CLAVE_MIN * 60]); }

/* la persona no tiene correo registrado: se le avisa en la campana a quien le puede poner una contraseña nueva */
function claveSinCorreo(array $u, array $c): void {
    global $P;
    $k = 'olvidoAviso:' . $u['usuario'];
    if ((int)meta($k, '0') > time() - 3600) return;
    setMeta($k, (string)time());
    $para = [];
    $s = db()->prepare("SELECT usuario,nombre FROM {$P}usuarios WHERE cuenta_id=? AND activo=1 AND rol IN ('super','admin') AND usuario<>?");
    $s->execute([(int)$u['cuenta_id'], $u['usuario']]);
    foreach ($s as $x) $para[$x['usuario']] = $x['nombre'];
    if (!$para) { $para['admin'] = 'Administrador'; foreach (socios() as $x) if ($x !== $u['usuario']) $para[$x] = $x; }
    $lote = bin2hex(random_bytes(8)); $as = 'Pidió recuperar su contraseña';
    $tx = ($u['nombre'] ?: $u['usuario']) . ' (usuario ' . $u['usuario'] . ', ' . $c['nombre'] . ') no puede entrar y no tiene correo registrado. Confirma que es esa persona y ponle una contraseña nueva en el Panel.';
    $i = db()->prepare("INSERT INTO {$P}mensajes (lote,de,de_nombre,para,para_nombre,asunto,texto,creado) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($para as $x => $n) $i->execute([$lote, 'acuisuite', 'AcuiSuite', $x, mb_substr((string)$n, 0, 80), $as, $tx, ahora()]);
    avisarMensaje(array_map('strval', array_keys($para)), $lote, 'AcuiSuite', $as, $tx);
}

function claveCorreo(string $nombre, array $filas): array {
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $h = ''; $t = '';
    foreach ($filas as [$u, $c, $url]) {
        $h .= '<div style="background:#f2f7fb;border-radius:12px;padding:14px 16px;margin:14px 0"><div style="color:#4f6370">Tu usuario' . (count($filas) > 1 ? ' en ' . $e($c['nombre']) : '') . '</div>'
            . '<div style="font-size:18px;font-weight:700;margin:2px 0 14px">' . $e($u['usuario']) . '</div>'
            . '<a href="' . $e($url) . '" style="display:inline-block;background:#0d58b0;color:#fff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:12px">Crear una contraseña nueva</a></div>';
        $t .= 'Usuario: ' . $u['usuario'] . "\nCrear una contraseña nueva: $url\n\n";
    }
    $fin = 'El enlace sirve una sola vez y vence en 1 hora. Si no pediste este correo, no hagas nada: tu contraseña sigue igual.';
    $html = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a"><div style="max-width:560px;margin:0 auto;padding:24px 14px">'
      . '<div style="background:#0a2a5e;background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0);color:#fff;border-radius:16px 16px 0 0;padding:20px 24px"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="padding:0 14px 0 0;vertical-align:middle">' . logoCorreo() . '</td><td style="color:#fff;font-size:26px;font-weight:800;font-style:italic">Acui<span style="color:#9fe8ff">Suite</span></td></tr></table></div>'
      . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:22px 24px;border:1px solid #d5e1ea;border-top:0"><p style="font-size:16px;margin-top:0">Hola <b>' . $e($nombre) . '</b>,</p><p style="line-height:1.5">Pediste recuperar tu acceso a AcuiSuite. Este es tu usuario, y con el botón creas una contraseña nueva.</p>' . $h
      . '<p style="font-size:13px;color:#4f6370;line-height:1.5">' . $fin . '</p></div><p style="text-align:center;font-size:12px;color:#4f6370">© AcuiSuite 2026 · Agroindustriales de la Guajira</p></div></body></html>';
    return [$html, "Hola $nombre,\n\nPediste recuperar tu acceso a AcuiSuite.\n\n$t$fin\n"];
}

function olvidoDe(string $t): ?array {
    if (!preg_match('/^[a-f0-9]{64}$/', $t)) return null;
    $k = 'olvido:' . hash('sha256', $t); $v = (string)meta($k, '');
    if ($v === '') return null;
    [$cuando, $us] = explode('|', $v, 2) + ['0', ''];
    if ((int)$cuando < time() - CLAVE_MIN * 60) return null;
    $u = usuario($us);
    $c = $u ? cuenta((int)$u['cuenta_id']) : null;
    return $u && $u['activo'] && $c && $c['activo'] ? ['k' => $k, 'u' => $u] : null;
}
/* el enlace del correo: primero se consulta de quién es, y luego se guarda la contraseña nueva */
function claveNueva(array $r): array {
    global $P;
    topeClave('r:' . ip(), 20);
    $o = olvidoDe((string)($r['t'] ?? ''));
    if (!$o) { anotaClave('r:' . ip()); limpiarOlvidos(); throw new Falla('Este enlace ya venció o ya se usó. Pide uno nuevo.'); }
    $u = $o['u'];
    if (!isset($r['clave'])) return ['ok' => true, 'usuario' => $u['usuario'], 'nombre' => $u['nombre']];
    claveSegura((string)$r['clave']);
    $x = db()->prepare("DELETE FROM {$P}meta WHERE k=?"); $x->execute([$o['k']]);
    if ($x->rowCount() !== 1) throw new Falla('Este enlace ya venció o ya se usó. Pide uno nuevo.');
    ponerClave($u['usuario'], (string)$r['clave']);
    db()->prepare("DELETE FROM {$P}intentos WHERE ip=?")->execute([ip()]);
    actividad(pub($u), (int)$u['cuenta_id'], 'Cambió', 'usuario', $u['usuario'], 'Recuperó su contraseña con el enlace del correo');
    return ['ok' => true, 'usuario' => $u['usuario']];
}
