<?php
/*
 * AcuiSuite · Cuentas que llegan de AcuiSoft Fish (1.5.106)
 *
 * AcuiSoft Fish avisa cada vez que crea una cuenta, registra un pago, compra estanques o cambia una contraseña.
 * El aviso trae el estado completo de la granja; AcuiSuite crea o actualiza la cuenta con lo mismo:
 * plan (Estándar o Premium, la Prueba entra como Demo), estanques del plan + adicionales, vencimiento
 * y los usuarios con su misma contraseña (las dos plataformas usan el mismo cifrado).
 *
 * Reglas del dueño:
 *  - Son cuentas independientes: no son «Granjas que asesoro» y no se crean en AcuiSuite, solo se reciben.
 *  - El Plan Profesional y el Honorario solo se crean en AcuiSuite.
 *  - La contraseña se cambia en AcuiSoft Fish y aquí se actualiza sola.
 *
 * Seguridad: el aviso va firmado con una clave secreta (HMAC-SHA256 del cuerpo, encabezado X-AcuiSuite-Firma)
 * que se crea en Panel › Sistema › AcuiSoft Fish. Sin esa clave nadie puede crear cuentas.
 */
declare(strict_types=1);

const FISH_TOLERANCIA = 900;   // segundos: un aviso más viejo que esto se rechaza

/* la cuenta llegó de AcuiSoft Fish (su contraseña se cambia allá) */
function esDeFish(int $cuenta): bool { if ($cuenta <= 1) return false; $c = cuenta($cuenta); return $c && isset(leerDatos($c['datos'] ?? '')['fishId']); }
function fishClave(): string { return (string)(meta('fishClave', '') ?? ''); }

/* entrada pública: solo pasa con la firma correcta */
function fishAviso(string $raw, array $r): void {
    $k = fishClave();
    if ($k === '') out(['ok' => false, 'error' => 'La conexión con AcuiSoft Fish no está activada en AcuiSuite']);
    $f = strtolower(trim((string)($_SERVER['HTTP_X_ACUISUITE_FIRMA'] ?? '')));
    if ($f === '' || !hash_equals(hash_hmac('sha256', $raw, $k), $f)) { usleep(300000); out(['ok' => false, 'error' => 'Firma no válida']); }
    $t = (int)($r['t'] ?? 0);
    if (abs(time() - $t) > FISH_TOLERANCIA) out(['ok' => false, 'error' => 'El aviso está vencido: revisa la hora del servidor de AcuiSoft Fish']);
    $ev = (string)($r['evento'] ?? '');
    $L = $ev === 'traslado' ? (is_array($r['granjas'] ?? null) ? $r['granjas'] : []) : [is_array($r['granja'] ?? null) ? $r['granja'] : []];
    $res = []; $nuevas = []; $renov = [];
    foreach (array_slice($L, 0, 500) as $g) {
        if (!is_array($g) || empty($g['id'])) continue;
        try { $x = fishGranja($g); $res[] = $x; if ($x['accion'] === 'nueva') $nuevas[] = $x; elseif ($x['accion'] === 'renovada') $renov[] = $x; }
        catch (Throwable $e) { $res[] = ['id' => (string)$g['id'], 'ok' => false, 'error' => $e->getMessage()]; }
    }
    setMeta('fishUltimo', gmdate('Y-m-d H:i:s') . '|' . $ev . '|' . count($res));
    if ($nuevas || $renov) try { fishAvisarDueno($nuevas, $renov, $ev === 'traslado'); } catch (Throwable $e) {}
    out(['ok' => true, 'evento' => $ev, 'resultado' => $res]);
}

/* plan de Fish → plan de AcuiSuite */
function fishPlan(array $g): array {
    $n = mb_strtolower((string)($g['plan'] ?? ''));
    $prueba = (int)($g['dias_prueba'] ?? 0) > 0 || str_contains($n, 'prueba');
    $plan = str_contains($n, 'premium') ? 'premium' : 'estandar';
    $meses = mb_strtolower((string)($g['periocidad'] ?? '')) === 'anual' ? 12 : 6;
    return [$plan, $prueba, $meses];
}
/* el vencimiento de Fish es una fecha (Y-m-d): vale hasta el final de ese día en Colombia */
function fishVence(string $d): ?string {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return null;
    $x = new DateTime($d . ' 23:59:59', new DateTimeZone('America/Bogota'));
    return gmdate('Y-m-d H:i:s', $x->getTimestamp());
}
function fishCuentaDe(string $fid): ?array {
    global $P;
    $s = db()->prepare("SELECT * FROM {$P}cuentas WHERE id>1 AND datos LIKE ? ORDER BY id LIMIT 1");
    $s->execute(['%"fishId":"' . str_replace(['%', '_'], ['\\%', '\\_'], $fid) . '"%']);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}
/* contraseña de Fish: bcrypt se usa tal cual; la antigua (sha256) se guarda marcada y se pasa a bcrypt la primera vez que entra */
function fishHash(string $h): string {
    if (preg_match('/^\$2[aby]\$\d{2}\$[.\/A-Za-z0-9]{53}$/', $h)) return $h;
    if (preg_match('/^[a-f0-9]{64}$/i', $h)) return 'fish256:' . strtolower($h);
    return '';
}

function fishGranja(array $g): array {
    global $P;
    $fid = mb_substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)$g['id']), 0, 20);
    if ($fid === '') throw new Falla('Granja sin identificador');
    $nombre = trim(mb_substr((string)($g['nombre'] ?? ''), 0, 120)) ?: 'Granja ' . $fid;
    [$plan, $prueba, $meses] = fishPlan($g);
    $extra = max(0, min(500, (int)($g['extras'] ?? 0)));
    $vence = fishVence((string)($g['vence'] ?? ''));
    $activa = (string)($g['estado'] ?? 'activo') !== 'inactivo';
    $U = array_values(array_filter(is_array($g['usuarios'] ?? null) ? $g['usuarios'] : [], fn($u) => is_array($u) && filter_var((string)($u['email'] ?? ''), FILTER_VALIDATE_EMAIL)));
    $yo = admin() + ['auto' => true]; $yo['nombre'] = 'AcuiSoft Fish';
    $c = fishCuentaDe($fid);
    // si no está unida todavía: se busca por el correo del usuario principal (así no se duplica una cuenta que ya existía)
    if (!$c && $U) { $u0 = usuario(strtolower((string)$U[0]['email'])); if ($u0 && (int)$u0['cuenta_id'] > 1) $c = cuenta((int)$u0['cuenta_id']); }
    $accion = 'actualizada';
    if (!$c) {
        if (!$U) throw new Falla('La granja ' . $nombre . ' no tiene un usuario con correo');
        $p0 = $U[0]; $mail = strtolower((string)$p0['email']);
        if (usuario($mail)) throw new Falla('El correo ' . $mail . ' ya es de un usuario de tu equipo de trabajo: no se creó la cuenta');
        $r = saveCuenta($yo, ['nombre' => $nombre, 'correo' => $mail, 'plan' => $plan, 'extra' => $extra, 'finca' => $nombre, 'nota' => $prueba ? 'Demo' : '',
            'datos' => ['cliente' => (string)($p0['nombre'] ?? ''), 'direccion' => (string)($g['direccion'] ?? '')],
            'super' => ['usuario' => $mail, 'correo' => $mail, 'nombre' => (string)($p0['nombre'] ?? ''), 'clave' => 'Fish-' . bin2hex(random_bytes(9)) . '#9']]);
        $c = cuenta((int)$r['cuenta']['id']); $accion = 'nueva';
    }
    $id = (int)$c['id'];
    $d = leerDatos($c['datos'] ?? ''); $d['fishId'] = $fid; $d['fishPlan'] = (string)($g['plan'] ?? '');
    if ($prueba) {
        db()->prepare("UPDATE {$P}cuentas SET plan=?, extra=?, vence=?, datos=?, activo=? WHERE id=?")->execute([$plan, $extra, $vence, json_encode($d, JSON_UNESCAPED_UNICODE), $activa ? 1 : 0, $id]);
    } else {
        db()->prepare("UPDATE {$P}cuentas SET plan=?, extra=?, vence=NULL, desde=COALESCE(desde,?), hasta=?, meses=?, datos=?, activo=? WHERE id=?")
            ->execute([$plan, $extra, ahora(), $vence, $meses, json_encode($d, JSON_UNESCAPED_UNICODE), $activa ? 1 : 0, $id]);
    }
    // renovó: el vencimiento nuevo es más tarde que el que tenía
    $vjo = (string)(($prueba ? ($c['vence'] ?? '') : ($c['hasta'] ?? '')) ?: '');
    if ($accion !== 'nueva' && $vence && ($vjo === '' || strtotime($vence . ' UTC') > strtotime($vjo . ' UTC') + 3600)) $accion = 'renovada';
    // estanques: si cambió el plan o los adicionales, se actualizan en la finca de la cuenta
    $vj = estanquesPlan((string)($c['plan'] ?? ''), (int)($c['extra'] ?? 0)); $nv = estanquesPlan($plan, $extra);
    if ($accion !== 'nueva' && $nv !== $vj) try { estanquesCuenta($yo, $id, '', $vj, $nv, $plan, $extra); } catch (Throwable $e) {}
    // usuarios: los mismos de Fish, con su misma contraseña
    foreach ($U as $k => $u) {
        $mail = strtolower((string)$u['email']); $h = fishHash((string)($u['hash'] ?? ''));
        $x = usuario($mail);
        if ($x && (int)$x['cuenta_id'] !== $id) continue;   // ese correo es de otra cuenta: no se toca
        if (!$x) {
            try { saveUser($yo, ['usuario' => $mail, 'correo' => $mail, 'nombre' => (string)($u['nombre'] ?? ''), 'rol' => ($u['rol'] ?? '') === 'admin' || $k === 0 ? 'super' : 'operador', 'cuenta' => $id, 'clave' => 'Fish-' . bin2hex(random_bytes(9)) . '#9', 'enviar' => false]); }
            catch (Throwable $e) { continue; }
        }
        if ($h !== '') db()->prepare("UPDATE {$P}usuarios SET hash=? WHERE usuario=? AND cuenta_id=?")->execute([$h, $mail, $id]);
        $act = ($u['estado'] ?? 1) ? 1 : 0;
        db()->prepare("UPDATE {$P}usuarios SET activo=? WHERE usuario=? AND cuenta_id=?")->execute([$act, $mail, $id]);
    }
    // los usuarios que ya no están en AcuiSoft Fish quedan desactivados (no se borran)
    if ($U) { $M = array_map(fn($u) => strtolower((string)$u['email']), $U); db()->prepare("UPDATE {$P}usuarios SET activo=0 WHERE cuenta_id=? AND usuario NOT IN (" . implode(',', array_fill(0, count($M), '?')) . ")")->execute(array_merge([$id], $M)); }
    if (!$activa) db()->prepare("DELETE s FROM {$P}sesiones s JOIN {$P}usuarios u ON u.usuario=s.usuario WHERE u.cuenta_id=?")->execute([$id]);
    $txt = ['nueva' => 'Llegó de AcuiSoft Fish', 'renovada' => 'Renovó en AcuiSoft Fish', 'actualizada' => 'Se actualizó desde AcuiSoft Fish'][$accion];
    try { actividad($yo, $id, 'Cambió', 'cuenta', 'fish' . time(), $txt . ': ' . ($prueba ? 'Prueba' : ($plan === 'premium' ? 'Plan Premium' : 'Plan Estándar') . ' · ' . ($meses === 12 ? '1 año' : '6 meses')) . ($vence ? ' · vence ' . substr((string)($g['vence'] ?? ''), 0, 10) : '')); } catch (Throwable $e) {}
    if ($accion !== 'actualizada') { $nw = json_decode(meta('fishNuevas', '[]') ?? '[]', true) ?: []; $nw[] = $id; setMeta('fishNuevas', json_encode(array_values(array_unique(array_map('intval', $nw))))); }
    return ['id' => $fid, 'ok' => true, 'cuenta' => $id, 'accion' => $accion, 'nombre' => $nombre, 'plan' => $prueba ? 'Prueba' : ($plan === 'premium' ? 'Plan Premium' : 'Plan Estándar'), 'meses' => $prueba ? 0 : $meses, 'vence' => substr((string)($g['vence'] ?? ''), 0, 10)];
}

/* «Nueva suscripción de AcuiSoft Fish»: en la campana, en el celular y por correo, al dueño y a los socios */
function fishAvisarDueno(array $nuevas, array $renov, bool $lote): void {
    global $P;
    $fila = fn($x) => $x['nombre'] . ' · ' . $x['plan'] . ($x['meses'] ? ' · ' . ($x['meses'] === 12 ? '1 año' : '6 meses') : '') . ($x['vence'] ? ' · vence ' . $x['vence'] : '');
    $n = count($nuevas) + count($renov);
    $asunto = $lote ? 'Llegaron ' . $n . ($n === 1 ? ' suscripción' : ' suscripciones') . ' de AcuiSoft Fish'
        : ($nuevas ? 'Nueva suscripción de AcuiSoft Fish' : 'Renovó su suscripción de AcuiSoft Fish');
    $texto = ($nuevas ? ($lote ? "Nuevas:\n" : '') . implode("\n", array_map($fila, $nuevas)) : '') . ($nuevas && $renov ? "\n\n" : '') . ($renov ? ($lote || $nuevas ? "Renovaron:\n" : '') . implode("\n", array_map($fila, $renov)) : '')
        . "\n\nLa ves en Panel › Gestión de usuarios › AcuiSoft Fish.";
    $para = array_values(array_unique(array_merge(['admin'], socios())));
    $lt = bin2hex(random_bytes(8)); $t = ahora();
    $s = db()->prepare("INSERT INTO {$P}mensajes (lote,de,de_nombre,para,para_nombre,asunto,texto,creado) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($para as $x) { $u = $x === 'admin' ? admin() : (usuario($x) ?: []); $s->execute([$lt, 'acuisoft-fish', 'AcuiSoft Fish', $x, mb_substr((string)($u['nombre'] ?? ''), 0, 80), $asunto, $texto, $t]); }
    avisarMensaje($para, $lt, 'AcuiSoft Fish', $asunto, $texto);
    $a = ajustesCorreo(); if ($a['remitente'] === '') return;
    $h = fn($q) => htmlspecialchars((string)$q, ENT_QUOTES, 'UTF-8');
    $html = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a"><div style="max-width:560px;margin:0 auto;padding:24px 14px">'
        . '<div style="background:linear-gradient(135deg,#08377a,#0d58b0 45%,#00a6c9);color:#fff;border-radius:16px 16px 0 0;padding:20px 24px">' . logoCorreo(44) . '<div style="font-size:20px;font-weight:700;margin-top:8px">' . $h($asunto) . '</div></div>'
        . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:22px 24px;border:1px solid #d5e1ea;border-top:0"><p style="white-space:pre-line">' . $h($texto) . '</p>'
        . '<p><a href="' . $h(urlSuite() . 'panel/?t=fish') . '" style="display:inline-block;background:#0067FF;color:#fff;text-decoration:none;font-weight:700;padding:10px 16px;border-radius:10px">Ver en el Panel</a></p></div></div></body></html>';
    foreach ($para as $x) { $u = $x === 'admin' ? admin() : (usuario($x) ?: []); $m = (string)($u['correo'] ?? ''); if ($m !== '') try { enviarCorreo($a, $m, (string)($u['nombre'] ?? ''), $asunto, $html, $asunto . "\n\n" . $texto); } catch (Throwable $e) {} }
}

/* Panel › Sistema › AcuiSoft Fish (solo el dueño) */
function fishPanel(array $yo, string $accion, array $r): void {
    global $P;
    if (!esDueno($yo)) throw new Falla('Solo el dueño de AcuiSuite ve las cuentas de AcuiSoft Fish');
    if ($accion === 'fishClaveNueva') {
        $k = bin2hex(random_bytes(24)); setMeta('fishClave', $k);
        actividad($yo, 1, 'Cambió', 'sistema', 'fish', fishClave() !== '' ? 'Creó una clave nueva para la conexión con AcuiSoft Fish' : 'Activó la conexión con AcuiSoft Fish');
        out(['ok' => true, 'clave' => $k]);
    }
    if ($accion === 'fishClaveQuitar') { setMeta('fishClave', ''); actividad($yo, 1, 'Cambió', 'sistema', 'fish', 'Apagó la conexión con AcuiSoft Fish'); out(['ok' => true]); }
    if ($accion === 'fishVistas') { setMeta('fishNuevas', '[]'); out(['ok' => true]); }
    // fishEstado
    $s = db()->query("SELECT * FROM {$P}cuentas WHERE id>1 AND borrada IS NULL AND datos LIKE '%\"fishId\"%' ORDER BY nombre");
    $nw = array_map('intval', json_decode(meta('fishNuevas', '[]') ?? '[]', true) ?: []);
    $L = [];
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $q = db()->prepare("SELECT usuario, nombre, activo FROM {$P}usuarios WHERE cuenta_id=? ORDER BY FIELD(rol,'super','admin','operador','tecnico','empleado'), usuario"); $q->execute([(int)$c['id']]);
        $L[] = pubCuenta($c) + ['nueva' => in_array((int)$c['id'], $nw, true), 'usuarios' => $q->fetchAll(PDO::FETCH_ASSOC)];
    }
    $u = explode('|', (string)(meta('fishUltimo', '') ?? ''));
    out(['ok' => true, 'activa' => fishClave() !== '', 'url' => urlSuite() . 'api/', 'ultimo' => $u[0] ?? '', 'ultimoEvento' => $u[1] ?? '', 'cuentas' => $L, 'nuevas' => count($nw)]);
}
