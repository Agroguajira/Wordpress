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
