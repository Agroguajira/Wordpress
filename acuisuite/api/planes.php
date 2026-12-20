<?php
/*
 * AcuiSuite · Planes con duración (1.5.81)
 * Estándar y Premium son de Acuisoft; con 1 año llevan AcuiSuite de obsequio. Profesional es solo AcuiSuite.
 * Al vencer: 48 horas con todo, y después la cuenta queda como observador (ve todo, no cambia nada).
 * Una cuenta sin fecha no vence. Los precios no van aquí: están en la página web.
 */
declare(strict_types=1);

const DURACIONES = ['estandar' => [6, 12], 'premium' => [6, 12], 'profesional' => [6, 12]];
const GRACIA_HORAS = 48;
const OBS_DIAS = 5;   // 1.5.106 (regla del dueño): después de las 48 horas, 5 días en los que solo se ve; luego la cuenta se cierra (no se borra nada)

function planesTablas(PDO $db): void {
    global $P;
    $c = columnas($db, "{$P}cuentas");
    if (!isset($c['hasta'])) $db->exec("ALTER TABLE {$P}cuentas ADD COLUMN desde DATETIME NULL DEFAULT NULL, ADD COLUMN hasta DATETIME NULL DEFAULT NULL, ADD COLUMN meses TINYINT NOT NULL DEFAULT 0");
}
/* '' = sin fecha · ok · gracia (las 48 horas) · obs (observador, 5 días) · cerrada (no entra; sus datos se guardan y vuelve al renovar) */
function estadoPlan(?array $c): string {
    if (!$c || (int)$c['id'] === 1 || empty($c['hasta'])) return '';
    $f = strtotime($c['hasta'] . ' UTC'); $t = time();
    return $t < $f ? 'ok' : ($t < $f + GRACIA_HORAS * 3600 ? 'gracia' : ($t < $f + GRACIA_HORAS * 3600 + OBS_DIAS * 86400 ? 'obs' : 'cerrada'));
}
function planCerradoTx(string $h): string { $t = $h !== '' ? strtotime($h . ' UTC') : 0; return 'Tu plan venció' . ($t ? ' el ' . (new DateTime('@' . $t))->setTimezone(new DateTimeZone('America/Bogota'))->format('d/m/Y') : '') . ' y ya pasaron los días para renovarlo. Renuévalo para volver a entrar: todos tus datos están guardados.'; }
function cortePlan(array $c): int { return empty($c['hasta']) ? 0 : strtotime($c['hasta'] . ' UTC') + GRACIA_HORAS * 3600; }
function esObsequio(string $plan, int $meses): bool { return $meses === 12 && ($plan === 'estandar' || $plan === 'premium'); }
/* suma meses sin pasarse al mes siguiente (31 de enero + 1 mes = 28 de febrero) */
function masMeses(int $t, int $m): string {
    $d = (new DateTime('@' . $t))->setTimezone(new DateTimeZone('America/Bogota')); $dia = (int)$d->format('j');
    $d->modify('first day of this month')->modify("+$m months"); $d->setDate((int)$d->format('Y'), (int)$d->format('n'), min($dia, (int)$d->format('t')));
    return gmdate('Y-m-d H:i:s', $d->getTimestamp());
}
function planPub(array $c): array {
    $k = cortePlan($c);
    return ['meses' => (int)($c['meses'] ?? 0), 'desde' => (string)($c['desde'] ?? ''), 'hasta' => (string)($c['hasta'] ?? ''), 'corte' => $k ? gmdate('Y-m-d H:i:s', $k) : '',
            'estadoPlan' => estadoPlan($c), 'obsequio' => esObsequio((string)($c['plan'] ?? ''), (int)($c['meses'] ?? 0))];
}
function mesesValidos(string $plan, int $m): bool { return in_array($m, DURACIONES[$plan] ?? [], true); }
/* acciones de la ficha: iniciar (cuenta nueva o demo que compró), renovar, fecha (a mano) y quitar */
function planFechas(array $yo, int $id, array $n): void {
    global $P;
    $a = (string)($n['planAccion'] ?? ''); if ($id === 1 || $a === '') return;
    $c = cuenta($id); if (!$c) return; $plan = (string)$c['plan']; $m = (int)($n['meses'] ?? 0); $ya = time();
    if ($a === 'quitar') { db()->prepare("UPDATE {$P}cuentas SET desde=NULL, hasta=NULL, meses=0 WHERE id=?")->execute([$id]); actividad($yo, $id, 'Cambió', 'cuenta', 'plan' . $ya, 'Quitó la fecha del plan'); return; }
    if ($a === 'fecha') {
        $f = (string)($n['hastaDia'] ?? ''); $d = DateTime::createFromFormat('!Y-m-d', $f, new DateTimeZone('America/Bogota'));
        if (!$d || $d->format('Y-m-d') !== $f) throw new Falla('La fecha del plan no es válida');
        $h = gmdate('Y-m-d H:i:s', $d->getTimestamp() + 86399);
        db()->prepare("UPDATE {$P}cuentas SET vence=NULL, desde=COALESCE(desde,?), hasta=?, meses=? WHERE id=?")->execute([ahora(), $h, mesesValidos($plan, $m) ? $m : (int)$c['meses'], $id]);
        actividad($yo, $id, 'Cambió', 'cuenta', 'plan' . $ya, 'Plan hasta el ' . $d->format('d/m/Y')); return;
    }
    if (!mesesValidos($plan, $m)) throw new Falla('Escoge la duración del plan');
    $viva = $a === 'renovar' && !empty($c['hasta']) && strtotime($c['hasta'] . ' UTC') > $ya;
    $base = $viva ? strtotime($c['hasta'] . ' UTC') : $ya;
    db()->prepare("UPDATE {$P}cuentas SET vence=NULL, desde=?, hasta=?, meses=? WHERE id=?")->execute([$viva ? ($c['desde'] ?: ahora()) : ahora(), masMeses($base, $m), $m, $id]);
    actividad($yo, $id, 'Cambió', 'cuenta', 'plan' . $ya, ($a === 'renovar' ? 'Renovó el plan' : 'Empezó el plan') . ' ' . $plan . ' · ' . $m . ($m === 1 ? ' mes' : ' meses'));
}
/* observador: solo pasan las consultas. Lo hecho sin señal antes del corte sí se sube */
function frenoObservador(array $yo, string $accion, array $r): array {
    if ((int)$yo['cuenta'] === 1) return $r;
    $c = cuenta((int)$yo['cuenta']); if (estadoPlan($c) !== 'obs') return $r;
    $ver = ['ping', 'logout', 'users', 'claveCambiar', 'perfil', 'actividad', 'misMensajes', 'mensajeQuitar', 'mensajesLeidos', 'avisosClave', 'avisosActivar', 'avisosQuitar', 'avisosApp', 'avisosProbar',
            'cuentas', 'granjaVer', 'pull', 'faltan', 'respaldo', 'respaldosLista', 'respaldoBajar', 'sugerir', 'misAvisos', 'avisosVistos', 'getImg', 'preVivos', 'preHistorial', 'ogVista', 'ogImagen'];
    if (in_array($accion, $ver, true)) return $r;
    if ($accion === 'preSinc' && empty($r['ops'])) return $r;
    if ($accion === 'push') {
        $k = cortePlan($c) * 1000; $L = is_array($r['items'] ?? null) ? $r['items'] : [];
        $r['items'] = array_values(array_filter($L, fn($x) => is_array($x) && empty($x['del']) && (int)($x['upd'] ?? 0) > 0 && (int)$x['upd'] <= $k));
        if ($r['items'] || !$L) return $r;
    }
    out(['ok' => false, 'error' => 'Tu plan venció y estás como observador: puedes ver todo, pero no hacer cambios. Escríbenos por el chat para renovarlo.', 'obs' => true, 'cuenta' => pubCuenta($c)]);
}

/* 1.5.107: advertencias del plan por la campana, el celular y el correo (regla del dueño: «con advertencia»).
   Una vez por paso y por fecha de vencimiento: 7 días antes, venció (48 horas), solo ver (5 días), último día y cerrada.
   Al cerrarse una cuenta también se le avisa al dueño y a los socios. Se revisa una vez por hora, con la primera llamada. */
function avisosPlan(): void {
    global $P;
    $hr = gmdate('Y-m-d H'); if (meta('planAvisoHora', '') === $hr) return; setMeta('planAvisoHora', $hr);
    $t = time(); $fmt = fn($x) => (new DateTime('@' . $x))->setTimezone(new DateTimeZone('America/Bogota'));
    $dia = fn($x) => $fmt($x)->format('d/m/Y'); $hora = fn($x) => str_replace(['AM', 'PM'], ['a. m.', 'p. m.'], $fmt($x)->format('g:i A'));
    foreach (db()->query("SELECT id, nombre, hasta, datos FROM {$P}cuentas WHERE id>1 AND activo=1 AND borrada IS NULL AND hasta IS NOT NULL") as $c) {
        $f = strtotime($c['hasta'] . ' UTC'); if (!$f) continue;
        $k = $f + GRACIA_HORAS * 3600; $z = $k + OBS_DIAS * 86400;
        $paso = $t >= $f - 7 * 86400 && $t < $f ? 'p7' : ($t >= $f && $t < $k ? 'venc' : ($t >= $k && $t < $z - 86400 ? 'obs' : ($t >= $z - 86400 && $t < $z ? 'ult' : ($t >= $z && $t < $z + 2 * 86400 ? 'cerr' : ''))));
        if ($paso === '') continue;
        $mk = 'planAviso:' . $c['id']; $ya = (string)meta($mk, ''); $clave = $c['hasta'] . '|' . $paso;
        if ($ya === $clave || ($ya !== '' && strpos($ya, $c['hasta'] . '|') === 0 && $paso === 'p7')) continue;
        setMeta($mk, $clave);
        $fish = strpos((string)$c['datos'], '"fishId"') !== false; $ren = $fish ? 'Renuévalo en AcuiSoft Fish.' : 'Escríbenos para renovarlo.';
        $M = [
            'p7' => ['Tu plan de AcuiSuite vence el ' . $dia($f), 'Tu plan vence el ' . $dia($f) . ' a las ' .$hora($f) . ' ' . $ren . ' Así sigues usando todo sin parar.'],
            'venc' => ['Tu plan de AcuiSuite se venció', 'Tu plan venció el ' . $dia($f) . '. Puedes seguir usando todo hasta el ' . $dia($k) . ' a las ' . $hora($k) . ' Después solo podrás ver tu granja durante 5 días. ' . $ren],
            'obs' => ['Tu cuenta de AcuiSuite está en solo ver', 'Ahora solo puedes ver y exportar. Tu cuenta se cierra el ' . $dia($z) . ' a las ' . $hora($z) . ' Tus datos no se borran. ' . $ren],
            'ult' => ['Mañana se cierra tu cuenta de AcuiSuite', 'Es el último día para renovar: tu cuenta se cierra el ' . $dia($z) . ' a las ' . $hora($z) . ' Tus datos no se borran. ' . $ren],
            'cerr' => ['Tu cuenta de AcuiSuite se cerró', 'Tu plan venció y pasaron los días para renovarlo, por eso la cuenta se cerró. Todos tus datos están guardados: al renovar vuelves a entrar donde ibas. ' . $ren],
        ];
        [$asunto, $texto] = $M[$paso];
        $u = db()->prepare("SELECT usuario, nombre, correo FROM {$P}usuarios WHERE cuenta_id=? AND activo=1 AND rol IN ('super','admin')"); $u->execute([(int)$c['id']]);
        $U = $u->fetchAll(PDO::FETCH_ASSOC);
        if ($U) planAvisar($U, $asunto, $texto, 'AcuiSuite', 'acuisuite', '');
        if ($paso === 'cerr') {
            $D = array_map(fn($x) => $x === 'admin' ? ['usuario' => 'admin'] + admin() : (usuario($x) ?: ['usuario' => $x]), array_values(array_unique(array_merge(['admin'], socios()))));
            planAvisar($D, 'Se cerró la cuenta de ' . $c['nombre'], 'La cuenta de ' . $c['nombre'] . ' se cerró porque su plan venció el ' . $dia($f) . ' y no se renovó. Sus datos están guardados: al renovarle el plan vuelve a entrar.', 'AcuiSuite', 'acuisuite', 'panel/');
        }
    }
}
function planAvisar(array $U, string $asunto, string $texto, string $de, string $deId, string $ir): void {
    global $P;
    $lt = bin2hex(random_bytes(8)); $t = ahora(); $para = [];
    $s = db()->prepare("INSERT INTO {$P}mensajes (lote,de,de_nombre,para,para_nombre,asunto,texto,creado) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($U as $x) { $x['usuario'] = (string)($x['usuario'] ?? ''); if ($x['usuario'] === '') continue; $para[] = $x['usuario']; $s->execute([$lt, $deId, $de, $x['usuario'], mb_substr((string)($x['nombre'] ?? ''), 0, 80), $asunto, $texto, $t]); }
    if (!$para) return;
    try { avisarMensaje($para, $lt, $de, $asunto, $texto); } catch (Throwable $e) {}
    $a = ajustesCorreo(); if ($a['remitente'] === '') return;
    $h = fn($q) => htmlspecialchars((string)$q, ENT_QUOTES, 'UTF-8');
    $html = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a"><div style="max-width:560px;margin:0 auto;padding:24px 14px">'
        . '<div style="background:linear-gradient(135deg,#08377a,#0d58b0 45%,#00a6c9);color:#fff;border-radius:16px 16px 0 0;padding:20px 24px">' . logoCorreo(44) . '<div style="font-size:20px;font-weight:700;margin-top:8px">' . $h($asunto) . '</div></div>'
        . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:22px 24px;border:1px solid #d5e1ea;border-top:0"><p style="font-size:16px;line-height:1.5">' . $h($texto) . '</p>'
        . '<p><a href="' . $h(urlSuite() . $ir) . '" style="display:inline-block;background:#0067FF;color:#fff;text-decoration:none;font-weight:700;padding:10px 16px;border-radius:10px">Abrir AcuiSuite</a></p></div></div></body></html>';
    foreach ($U as $x) { $m = (string)($x['correo'] ?? ''); if ($m !== '') try { enviarCorreo($a, $m, (string)($x['nombre'] ?? ''), $asunto, $html, $asunto . "\n\n" . $texto); } catch (Throwable $e) {} }
}

