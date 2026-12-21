<?php
/* 1.5.64 · Estanques de las granjas y datos de prueba. Lo carga index.php (usa sus funciones). */
const EST_F = ['circ', 'rect', 'art', 'jag'];
const EST_M = ['geo', 'conc', 'tierra'];

function nombresEstanques(array $g): array {
    $t = trim((string)($g['estanques'] ?? '')); if ($t === '') return [];
    if (ctype_digit($t)) { $L = []; for ($i = 1; $i <= min(200, (int)$t); $i++) $L[] = "Estanque $i"; return $L; }
    return array_values(array_filter(array_map(fn($x) => ctype_digit(trim($x)) ? 'Estanque ' . trim($x) : trim($x), preg_split('/[,;\n]+/', $t)), fn($x) => $x !== ''));
}
/* m³ y espejo de agua con las mismas fórmulas de Volumen */
function medirEstanque(array $e): ?array {
    $n = fn($k) => max(0.0, (float)($e[$k] ?? 0)); $A = $n('A'); $B = $n('B'); $C = $n('C'); $D = $n('D'); $h = $n('ha'); $H = $n('ht') ?: $h;
    if (!$A || !$h || $h > $H) return null;
    if ($e['f'] === 'circ') { $a = M_PI * $A * $A / 4; $v = $a * $h; }
    elseif (!$B) return null;
    elseif ($e['f'] === 'rect') { $a = $A * $B; $v = $a * $h; }
    else { $C = $C ?: $A; $D = $D ?: $B; $t = $h / $H; $a = ($C + ($A - $C) * $t) * ($D + ($B - $D) * $t); $A1 = $C * $D; $v = $h / 3 * ($A1 + $a + sqrt($A1 * $a)); }
    return ['v' => round($v, 2), 'a' => round($a, 2)];
}
/* fecha en que se sembró el estanque (de ella sale la etapa del cultivo) */
function fechaSiembra(array $e): string { $s = (string)($e['s'] ?? ''); return preg_match('/^(20\d\d)-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : ''; }
/* lo sembrado en el estanque: fecha, especie y cantidad de peces */
function cultivoEst(array $e): array { $x = []; if ($s = fechaSiembra($e)) $x['s'] = $s; $sp = trim(mb_substr(strip_tags((string)($e['sp'] ?? '')), 0, 40)); if ($sp !== '') $x['sp'] = $sp; $n = (int)($e['n'] ?? 0); if ($n > 0) $x['n'] = min(50000000, $n); return $x + cicloExtra($e); }
/* 1.5.75: lo demás de una siembra: peso inicial, proveedor, de qué estanque vino y cosechas parciales */
function fechaDia($f): string { $f = (string)$f; return preg_match('/^(20\d\d)-(\d\d)-(\d\d)$/', $f, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $f : ''; }
function cicloExtra(array $e): array { $x = []; $t = fn($k, $n) => trim(mb_substr(strip_tags((string)(is_scalar($e[$k] ?? '') ? $e[$k] ?? '' : '')), 0, $n)); if (is_numeric($e['pi'] ?? null) && $e['pi'] > 0) $x['pi'] = min(50000, round((float)$e['pi'], 2)); if (($v = $t('pv', 60)) !== '') $x['pv'] = $v; if (($v = $t('dd', 60)) !== '') $x['dd'] = $v;
    if (is_array($e['pa'] ?? null)) foreach (array_slice($e['pa'], 0, 60) as $p) if (is_array($p) && ($f = fechaDia($p['f'] ?? ''))) $x['pa'][] = ['f' => $f, 'c' => max(0, min(50000000, (int)($p['c'] ?? 0))), 'kg' => max(0, min(5000000, round((float)($p['kg'] ?? 0), 2)))] + (empty($p['es']) ? [] : ['es' => 1]) + (empty($p['mu']) ? [] : ['mu' => 1]); return $x; }
/* 1.5.76: de un estanque no salen más peces de los que se sembraron. Lo que ya estaba guardado así no se toca */
function salieron(array $c): int { $t = (int)($c['c'] ?? 0); foreach (is_array($c['pa'] ?? null) ? $c['pa'] : [] as $p) $t += (int)(is_array($p) ? ($p['c'] ?? 0) : 0); return $t; }
function frenaExceso(array $g0, array $g): array {
    $mal = []; $pasa = fn($c) => is_array($c) && (int)($c['n'] ?? 0) > 0 && salieron($c) > (int)$c['n'];
    foreach (is_array($g['est'] ?? null) ? $g['est'] : [] as $n => $e) if ($pasa($e) && $e != ($g0['est'][$n] ?? null)) $mal[$n] = 1;
    foreach (is_array($g['sie'] ?? null) ? $g['sie'] : [] as $n => $L) { $ya = array_column(is_array($g0['sie'][$n] ?? null) ? $g0['sie'][$n] : [], null, 'id'); foreach (is_array($L) ? $L : [] as $c) if ($pasa($c) && !isset($ya[(string)($c['id'] ?? '')])) $mal[$n] = 1; }
    foreach (array_keys($mal) as $n) foreach (['est', 'sie'] as $k) { if (isset($g0[$k][$n])) $g[$k][$n] = $g0[$k][$n]; else unset($g[$k][$n]); }
    return [$g, array_map('strval', array_keys($mal))];
}
/* ciclos terminados de cada estanque */
function limpiarSie($sie, array $nombres): array { $o = []; if (!is_array($sie)) return $o; foreach ($nombres as $n) if (is_array($sie[$n] ?? null)) foreach (array_slice($sie[$n], -60) as $c) { if (!is_array($c) || !($f = fechaDia($c['f'] ?? ''))) continue; $x = ['id' => preg_replace('/[^a-z0-9]/i', '', mb_substr((string)($c['id'] ?? ''), 0, 24)), 'f' => $f] + cultivoEst($c); $x['mo'] = in_array($c['mo'] ?? '', ['cosecha', 'mortalidad', 'traslado', 'otro'], true) ? $c['mo'] : 'otro'; if (($k = (int)($c['c'] ?? 0)) > 0) $x['c'] = min(50000000, $k); if (!empty($c['es'])) $x['es'] = 1; foreach (['kg', 'al', 'v'] as $k) if (is_numeric($c[$k] ?? null) && $c[$k] > 0) $x[$k] = min(50000000, round((float)$c[$k], 2)); foreach (['de' => 60, 'nt' => 200] as $k => $l) if (($v = trim(mb_substr(strip_tags((string)($c[$k] ?? '')), 0, $l))) !== '') $x[$k] = $v; $o[$n][] = $x; } return $o; }
function limpiarEst($est, array $nombres): array {
    $o = []; if (!is_array($est)) return $o;
    foreach ($nombres as $n) {
        $e = $est[$n] ?? null; if (!is_array($e) || !in_array($e['f'] ?? '', EST_F, true) || !in_array($e['m'] ?? '', EST_M, true)) { if (is_array($e) && ($s = cultivoEst($e))) $o[$n] = $s; continue; }
        $x = ['f' => $e['f'], 'm' => $e['f'] === 'jag' ? 'tierra' : $e['m']];
        foreach (['A', 'B', 'C', 'D', 'ha', 'ht'] as $k) if (is_numeric($e[$k] ?? null) && $e[$k] > 0) $x[$k] = min(5000, round((float)$e[$k], 3));
        $m = medirEstanque($x); if ($m) $x += $m; if (!empty($e['pr'])) $x['pr'] = 1; $x += cultivoEst($e);
        $o[$n] = $x;
    }
    return $o;
}
/* el lugar de cada estanque, con los borrados: así los informes de antes siguen con el estanque que les toca */
function lugaresEst($p, array $L): array { if (!is_array($p)) return []; $R = []; foreach (array_merge(array_slice($p, 0, 400), $L) as $n) if (is_string($n) && ($n = trim(mb_substr($n, 0, 60))) !== '' && !in_array($n, $R, true)) $R[] = $n; return $R === $L ? [] : $R; }
function sinPrueba(array $est): array { foreach ($est as $n => $e) if (!empty($e['pr']) && !empty($e['f'])) $est[$n] = ['f' => $e['f'], 'm' => $e['m']] + cultivoEst($e); return $est; }

/* la granja de un cliente está en su cuenta y también en la principal: los estanques quedan iguales en las dos */
function espejarEstanques(array $yo, int $cu, array $g): void {
    global $P; $nom = (string)($g['nombre'] ?? ''); $est = sinPrueba(is_array($g['est'] ?? null) ? $g['est'] : []);
    $pon = function (int $c2, ?array $m) use ($yo, $g, $est): void {
        if (!$m) return; $n = $m; if ($est || isset($g['sie'])) { $n['est'] = array_merge(is_array($m['est'] ?? null) ? array_diff_key($m['est'], array_flip(nombresEstanques($g))) : [], $est); if (!$n['est']) unset($n['est']); }
        if (!empty($g['sie'])) $n['sie'] = $g['sie']; else unset($n['sie']);
        if (trim((string)($g['estanques'] ?? '')) !== '') $n['estanques'] = (string)$g['estanques'];
        if (!empty($g['posE'])) $n['posE'] = $g['posE']; else unset($n['posE']);
        guardarGranja($yo, $c2, $m, $n);
    };
    /* 1.5.110: la otra copia se busca por el enlace (antes solo por el nombre: si se renombraba una, no se encontraba) */
    $p = parDe($cu, $g); if ($p) { $pon($p[0], $p[1]); return; }
    if ($cu !== 1) { $c = cuenta($cu); if ($c && ($o = espejoDe($c)) !== '') $pon(1, granjaDe(1, $o, $nom)); return; }
    $cli = (string)($g['clienteId'] ?? ''); if ($cli === '') return;
    foreach (db()->query("SELECT * FROM {$P}cuentas WHERE id>1 AND borrada IS NULL") as $c) if ((string)(leerDatos($c['datos'] ?? '')['origen'] ?? '') === $cli && espejoDe($c) === $cli) $pon((int)$c['id'], granjaDe((int)$c['id'], '', $nom));
}
function leerGranja(int $cu, string $id): ?array {
    global $P; $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND id=? AND tipo='granja' AND borrado=0"); $s->execute([$cu, $id]);
    $g = json_decode((string)$s->fetchColumn(), true); return is_array($g) ? $g : null;
}
function granjaVer(array $yo, array $r): array {
    $cu = (int)($r['cuenta'] ?? 0) ?: (int)$yo['cuenta']; if ($cu !== (int)$yo['cuenta']) soloDueno($yo);
    $g = leerGranja($cu, mb_substr((string)($r['id'] ?? ''), 0, 100)); if (!$g) throw new Falla('No se encontró la granja');
    return ['ok' => true, 'granja' => $g];
}
function granjaEstanques(array $yo, array $r): array {
    $mia = (int)$yo['cuenta']; $cu = (int)($r['cuenta'] ?? 0) ?: $mia; if ($cu !== $mia) soloDueno($yo);
    if ($mia !== 1 && basico((string)$yo['rol'])) throw new Falla('Los estanques los configura el administrador de tu cuenta');
    $g0 = leerGranja($cu, mb_substr((string)($r['id'] ?? ''), 0, 100)); if (!$g0) throw new Falla('No se encontró la granja');
    $g = $g0; $antes = count(nombresEstanques($g0)); $c = $cu !== 1 ? cuenta($cu) : null;
    $fijo = $mia !== 1 && $c && estanquesPlan((string)($c['plan'] ?? ''), (int)($c['extra'] ?? 0)) > 0;
    $proH = $c && in_array((string)($c['plan'] ?? ''), ['profesional', 'honoraria'], true); if ($fijo && $proH && !granjaPropiaDe($cu, $c, $g0)) $fijo = false;   // 1.5.113: en Asesoría técnica no hay tope; el tope es para su granja propia
    $pide = mb_substr(trim((string)($r['estanques'] ?? '')), 0, 4000);
    if ($fijo && cuantosEst($pide) > $antes) {   // con plan: la suma de sus granjas no pasa de los estanques del plan
        global $P; $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND tipo='granja' AND borrado=0 AND id<>?"); $s->execute([$cu, (string)$g0['id']]); $hay = 0; $tope = estanquesPlan((string)($c['plan'] ?? ''), (int)($c['extra'] ?? 0));
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $x) { $x = json_decode((string)$x, true) ?: []; if (empty($x['estado']) && (!$proH || granjaPropiaDe($cu, $c, $x))) $hay += cuantosEst($x['estanques'] ?? ''); }
        if ($hay + cuantosEst($pide) > $tope) throw new Falla("Tu plan es de $tope estanques. Baja la cantidad, o pide más estanques.");
    }
    $g['estanques'] = $pide;
    $L = nombresEstanques($g); $pos = lugaresEst($r['posE'] ?? null, $L); if ($pos) $g['posE'] = $pos; else unset($g['posE']); $g['est'] = limpiarEst($r['est'] ?? null, $pos ?: $L); if (!$g['est']) unset($g['est']);
    if (!empty($r['ordM'])) $g['ordM'] = 1; elseif (array_key_exists('ordM', $r)) unset($g['ordM']);   // 1.5.113: orden manual de los estanques
    if (array_key_exists('sie', $r)) { $g['sie'] = limpiarSie($r['sie'], $pos ?: $L); if (!$g['sie']) unset($g['sie']); }
    [, $mal] = frenaExceso($g0, $g); if ($mal) throw new Falla('En ' . implode(', ', $mal) . ' salen más peces de los que hay. Revisa la cantidad.');
    guardarGranja($yo, $cu, $g0, $g); espejarEstanques($yo, $cu, $g);
    if ($cu === 1 && count($L) !== $antes) extraCliente($yo, (string)($g['clienteId'] ?? ''), count($L) - $antes);
    return ['ok' => true, 'granja' => $g];
}
/* si el cliente tiene plan, los estanques que se agregan quedan como adicionales */
function extraCliente(array $yo, string $cli, int $mas): void {
    global $P; $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND id=? AND tipo='cliente' AND borrado=0"); $s->execute([$cli]);
    $c = json_decode((string)$s->fetchColumn(), true); if (!is_array($c) || empty($c['plan'])) return;
    $t = (int)round(microtime(true) * 1000); $c['extra'] = max(0, (int)($c['extra'] ?? 0) + $mas); $c['upd'] = $t;
    push([['id' => $cli, 'tipo' => 'cliente', 'upd' => $t, 'json' => json_encode($c, JSON_UNESCAPED_UNICODE)]], yoUno($yo));
}
function yoUno(array $yo): array { return ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'] ?? '', 'rol' => 'super', 'cuenta' => 1, 'callado' => true, 'sinEspejo' => true]; }

/* ================= datos de prueba ================= */
/* los estanques que indicó el administrador para sus clientes: se buscan por el nombre de la granja */
const PRUEBA_TIPOS = [
    'delicias' => [['circ', 'geo', 4], ['art', 'geo', 2]],
    'fontana' => [['circ', 'geo', 4]],
    'poderosa' => [['jag', 'tierra', 2]],
    'trupillos' => [['rect', 'conc', 2], ['rect', 'geo', 2]],
];
const PRUEBA_HIST = ['delicias' => 'carga', 'fontana' => 'algas', 'poderosa' => 'oxigeno', 'trupillos' => 'acida'];
const PRUEBA_MED = [
    'circ' => ['A' => 8, 'ha' => 1.2, 'ht' => 1.4], 'rect' => ['A' => 12, 'B' => 6, 'ha' => 1.1, 'ht' => 1.3],
    'art' => ['A' => 20, 'B' => 10, 'C' => 17, 'D' => 7, 'ha' => 1.2, 'ht' => 1.5], 'jag' => ['A' => 40, 'B' => 25, 'C' => 32, 'D' => 17, 'ha' => 1.6, 'ht' => 2],
];
function claveGranja(array $g): string { $n = strtr(mb_strtolower((string)($g['nombre'] ?? '')), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']); foreach (PRUEBA_TIPOS as $k => $x) if (strpos($n, $k) !== false) return $k; return ''; }
function datosPrincipal(string $tipo): array {
    global $P; $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=1 AND borrado=0 AND tipo=?"); $s->execute([$tipo]);
    return array_values(array_filter(array_map(fn($x) => json_decode((string)$x, true) ?: [], $s->fetchAll(PDO::FETCH_COLUMN)), fn($x) => isset($x['id'])));
}
function granjasParaPrueba(): array {
    $C = []; foreach (datosPrincipal('cliente') as $c) if (empty($c['estado']) && empty($c['demo'])) $C[$c['id']] = $c;
    $L = []; foreach (datosPrincipal('granja') as $g) if (empty($g['estado']) && empty($g['demo']) && isset($C[$g['clienteId'] ?? ''])) $L[] = [$g, $C[$g['clienteId']]];
    usort($L, fn($a, $b) => strcoll((string)$a[1]['nombre'], (string)$b[1]['nombre'])); return $L;
}
function cuentasSinEspejo(): array { // clientes con cuenta y acceso que todavía no están en la Visita y Monitoreo de la principal
    global $P; $L = [];
    foreach (db()->query("SELECT c.*, (SELECT COUNT(*) FROM {$P}usuarios u WHERE u.cuenta_id=c.id AND u.activo=1) AS act FROM {$P}cuentas c WHERE c.id>1 AND c.activo=1 AND c.borrada IS NULL") as $c) if ((int)$c['act'] > 0 && espejoDe($c) === '') $L[] = $c;
    return $L;
}
function pruebaEstado(array $yo): array {
    soloDueno($yo); $n = []; $r = []; $hay = 0;
    foreach (['informe' => 'granjaId', 'agua' => 'gra'] as $t => $k) foreach (datosPrincipal($t) as $x) { $g = (string)($x[$k] ?? ''); if (!empty($x['demo'])) { $n[$g] = ($n[$g] ?? 0) + 1; $hay++; } else $r[$g] = ($r[$g] ?? 0) + 1; }
    $L = []; foreach (granjasParaPrueba() as [$g, $c]) $L[] = ['cliente' => (string)$c['nombre'], 'granja' => (string)($g['nombre'] ?? 'Granja'), 'estanques' => max(count(nombresEstanques($g)), 1), 'prueba' => $n[$g['id']] ?? 0, 'reales' => $r[$g['id']] ?? 0];
    foreach (cuentasSinEspejo() as $c) $L[] = ['cliente' => (string)((leerDatos($c['datos'] ?? '')['cliente'] ?? '') ?: $c['nombre']), 'granja' => (string)($c['finca'] ?: $c['nombre']) . ' (se agrega a tu Visita y Monitoreo)', 'estanques' => max(1, estanquesPlan((string)$c['plan'], (int)$c['extra'])), 'prueba' => 0, 'reales' => 0];
    $L[] = ['cliente' => 'Cliente de prueba', 'granja' => 'Granja de prueba', 'estanques' => 2, 'prueba' => 0, 'reales' => 0];
    foreach (datosPrincipal('granja') as $g) if (!empty($g['demo'])) $L[count($L) - 1]['prueba'] += $n[$g['id']] ?? 0;
    return ['ok' => true, 'granjas' => $L, 'hay' => $hay];
}
function pruebaBorrar(array $yo): array {
    soloDueno($yo); $t = (int)round(microtime(true) * 1000); $it = []; $n = 0;
    foreach (['informe', 'agua', 'granja', 'cliente'] as $tp) foreach (datosPrincipal($tp) as $x) if (!empty($x['demo'])) { $it[] = ['id' => ($tp === 'agua' ? 'agua:' : '') . preg_replace('/^agua:/', '', (string)$x['id']), 'tipo' => $tp, 'upd' => $t, 'del' => true]; if ($tp === 'informe' || $tp === 'agua') $n++; }
    foreach (datosPrincipal('granja') as $g) if (empty($g['demo']) && is_array($g['est'] ?? null) && ($e = sinPrueba($g['est'])) !== $g['est']) { $g['est'] = $e; $g['upd'] = $t; $it[] = ['id' => $g['id'], 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($g, JSON_UNESCAPED_UNICODE)]; }
    foreach (array_chunk($it, 150) as $p) push($p, yoUno($yo));
    if ($n) actividad($yo, 1, 'Borró', 'informe', '', "Datos de prueba: $n registros");
    return ['ok' => true, 'n' => $n];
}
function rampa(float $t, float $a, float $e = 1.2): float { return pow(max(0, min(1, ($t - $a) / max(.01, 1 - $a))), $e); }
/* valores del agua de un estanque en el momento t (0 = siembra, 1 = hoy) según la historia de la granja y el tipo de estanque */
function aguaPrueba(string $h, array $e, int $k, float $t): array {
    $az = fn($a) => (mt_rand(0, 1000) / 500 - 1) * $a; $f = $e['f']; $tierra = $e['m'] === 'tierra';
    $v = ['temp' => 28.2 + .6 * sin($t * 5 + $k), 'od' => $tierra ? 5.7 : 6.2, 'ph' => $tierra ? 7.2 : 7.5, 'alc' => $tierra ? 72 : ($e['m'] === 'conc' ? 112 : 94), 'amonio' => .12 + .1 * $t, 'nitrito' => .05 + .05 * $t, 'nitrato' => 10 + 14 * $t, 'tds' => ($tierra ? 17 : 12) + 7 * $t, 'secchi' => $tierra ? 42 : 46, 'ce' => 780 + 60 * $t, 'sal' => .3];
    if ($h === 'carga') { $p = [.35, 1, .75, .2, .55, .3][$k % 6] * rampa($t, .5); $v['amonio'] += 1.05 * $p; $v['nitrito'] += .55 * $p; $v['nitrato'] += 70 * $p; $v['od'] -= 2.6 * $p; $v['tds'] += 34 * $p; $v['secchi'] -= 9 * $p; }
    if ($h === 'algas') { $p = [1, .25, .7, .5][$k % 4] * rampa($t, .35, 1); $v['ph'] += 1.5 * $p; $v['od'] += 2.7 * $p + .5 * $p * sin($t * 30); $v['secchi'] -= 17 * $p; $v['tds'] += 14 * $p; }
    if ($h === 'oxigeno') { $p = [1, .65][$k % 2] * exp(-pow(($t - .62) / .17, 2)); $v['od'] -= 3 * $p; $v['tds'] += 30 * $p; $v['secchi'] -= 10 * $p; $v['amonio'] += .35 * $p; }
    if ($h === 'acida') { $p = [1, .85, .5, .4][$k % 4] * (1 - rampa($t, .35, .8)); $v['ph'] -= 1.45 * $p; $v['alc'] -= 78 * $p; }
    if ($h === 'clara') { $p = [.2, 1][$k % 2] * rampa($t, .4); $v['secchi'] += 13 * $p; $v['temp'] += 2.9 * $p; $v['alc'] += 60 * $p; }
    foreach (['temp' => [.3, 1], 'od' => [.18, 1], 'ph' => [.08, 1], 'alc' => [3, 0], 'amonio' => [.03, 2], 'nitrito' => [.015, 2], 'nitrato' => [2, 0], 'tds' => [1.5, 0], 'secchi' => [1.2, 0], 'ce' => [12, 0], 'sal' => [.03, 1]] as $q => [$r, $d]) $v[$q] = round(max(0, $v[$q] + $az($r)), $d);
    return $v;
}
/* como los califica AcuiSuite (tilapia roja, convencional): '' ideal, 'R' aceptable, 'M' crítico */
function calPrueba(array $v, string $k): string { $r = ['temp' => [22, 34, 26, 30], 'od' => [3.5, 99, 5, 7], 'ph' => [6, 8.8, 6.5, 8], 'alc' => [20, 300, 50, 150], 'amonio' => [0, 1, 0, .5], 'nitrito' => [0, 1, 0, .3], 'nitrato' => [0, 150, 0, 100], 'tds' => [0, 70, 0, 25], 'secchi' => [30, 60, 40, 50]][$k]; $x = $v[$k]; return $x >= $r[2] && $x <= $r[3] ? '' : ($x >= $r[0] && $x <= $r[1] ? 'R' : 'M'); }
function visitaPrueba(array $V, string $et): array {
    $E = []; $n = fn($L) => count($L) === 1 ? 'el estanque ' . $L[0] : 'los estanques ' . implode(', ', array_slice($L, 0, -1)) . ' y ' . end($L); $M = [];
    foreach ($V as $k => $v) {
        $od = calPrueba($v, 'od'); $se = calPrueba($v, 'secchi'); $td = calPrueba($v, 'tds'); $am = calPrueba($v, 'amonio'); $ph = calPrueba($v, 'ph'); $verde = $v['secchi'] < 40 && $v['ph'] > 7.9;
        $p = fn(...$x) => in_array('M', $x, true) ? 'M' : (in_array('R', $x, true) ? 'R' : 'B');
        $E[] = ['0' => $p($se), '1' => $p($am), '2' => $p($td), '3' => $verde ? ($v['ph'] > 8.8 ? 'M' : 'R') : 'B', '4' => $od === 'M' && $v['od'] < 5 ? 'R' : 'B', '5' => $p($v['od'] < 5 ? $od : '', $am), '6' => $v['od'] < 3.5 ? 'R' : 'B', '7' => $p($od, $ph, $am, $td)];
        $i = $k + 1;
        if ($v['od'] < 5) $M['od'][] = $i; if ($v['od'] > 7) $M['sob'][] = $i; if ($v['amonio'] > .5) $M['am'][] = $i; if ($v['nitrito'] > .3) $M['ni'][] = $i; if ($v['ph'] > 8) $M['phA'][] = $i; if ($v['ph'] < 6.5) $M['phB'][] = $i; if ($v['alc'] < 50) $M['alc'][] = $i; if ($v['tds'] > 25) $M['tds'][] = $i; if ($v['secchi'] < 40) $M['tur'][] = $i; if ($v['secchi'] > 50) $M['cla'][] = $i; if ($v['temp'] > 30) $M['cal'][] = $i;
    }
    $T = ['od' => 'Encender aireadores de medianoche a 6 a. m. y bajar la ración en %s hasta que el oxígeno pase de 5 mg/L.', 'am' => 'Reducir el alimento un 30 %% y hacer recambio parcial en %s para bajar el amonio.', 'ni' => 'Revisar el nitrito cada dos días en %s y consultar el uso de sal.', 'phA' => 'No encalar ni fertilizar %s. Repetir el pH en la mañana y hacer recambio parcial.', 'sob' => 'Medir oxígeno al amanecer en %s: de día está alto por las algas.', 'phB' => 'Aplicar cal agrícola poco a poco en %s y volver a medir el pH en una semana.', 'alc' => 'Subir la alcalinidad de %s por encima de 50 mg/L con cal agrícola.', 'tds' => 'Retirar los sólidos del fondo de %s y revisar que no sobre alimento.', 'tur' => 'Medir con disco Secchi cada semana en %s y suspender la fertilización.', 'cla' => 'Fertilizar de forma controlada %s para dar color al agua.', 'cal' => 'Alimentar en horas frescas y subir el nivel del agua en %s.'];
    $R = []; foreach ($T as $k => $x) if (isset($M[$k])) $R[] = str_replace([' de el ', ' a el '], [' del ', ' al '], sprintf($x, $n($M[$k])));
    if (!$R) $R[] = count($V) === 1 ? 'Mantener el manejo actual: el estanque está en rango.' : 'Mantener el manejo actual: todos los estanques están en rango.';
    $R[] = 'Medir siempre a la misma hora y llevar el registro de alimento y mortalidad.';
    $o = ['Inicio' => 'Alevinos activos y con buen consumo.', 'Levante' => 'Crecimiento parejo. Se revisó la talla con un muestreo con atarraya.', 'Pre-engorde' => 'Aumentó la ración y con ella la carga de materia orgánica.', 'Engorde' => 'Peces cerca de la talla de cosecha. Vigilar el oxígeno de madrugada.'][$et];
    return [$E, array_slice($R, 0, 6), $o . (isset($M['od']) ? ' En ' . $n($M['od']) . ' los peces se vieron boqueando temprano.' : '') . (isset($M['phA']) ? ' Agua verde en ' . $n($M['phA']) . '.' : '') . ' Informe de prueba: los datos son inventados.'];
}
function pruebaCrear(array $yo): array {
    soloDueno($yo); @set_time_limit(120); pruebaBorrar($yo); $yo1 = yoUno($yo); $t = (int)round(microtime(true) * 1000);
    foreach (cuentasSinEspejo() as $c) { try { clienteEspejo($yo, (int)$c['id'], true); } catch (Throwable $e) {} }
    $cid = 'prc' . bin2hex(random_bytes(4)); $gid = 'prg' . bin2hex(random_bytes(4));
    $gp = ['id' => $gid, 'clienteId' => $cid, 'creado' => $t, 'upd' => $t, 'nombre' => 'Granja de prueba', 'vereda' => 'Carraipía', 'municipio' => 'Maicao', 'especie' => 'Tilapia roja', 'estanques' => '2', 'lat' => '11.3704', 'lon' => '-72.2593', 'msnm' => '37', 'demo' => 1,
        'est' => limpiarEst(['Estanque 1' => ['f' => 'circ', 'm' => 'conc', 's' => gmdate('Y-m-d', time() - 150 * 86400), 'sp' => 'Tilapia roja', 'n' => 1200] + PRUEBA_MED['circ'], 'Estanque 2' => ['f' => 'art', 'm' => 'conc', 's' => gmdate('Y-m-d', time() - 150 * 86400), 'sp' => 'Tilapia roja', 'n' => 3600] + PRUEBA_MED['art']], ['Estanque 1', 'Estanque 2'])];
    $cp = ['id' => $cid, 'creado' => $t, 'upd' => $t, 'nombre' => 'Cliente de prueba', 'documento' => '', 'telefono' => '', 'correo' => '', 'municipio' => 'Maicao', 'notas' => 'Datos inventados para probar AcuiSuite.', 'plan' => '', 'extra' => 0, 'demo' => 1];
    push([['id' => $cid, 'tipo' => 'cliente', 'upd' => $t, 'json' => json_encode($cp, JSON_UNESCAPED_UNICODE)], ['id' => $gid, 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($gp, JSON_UNESCAPED_UNICODE)]], $yo1);
    // la primera fecha real de cada granja: lo de prueba queda antes
    $real = []; foreach (['informe' => ['granjaId', 'fecha'], 'agua' => ['gra', 'when']] as $tp => [$kg, $kf]) foreach (datosPrincipal($tp) as $x) { $g = (string)($x[$kg] ?? ''); $d = substr((string)($x[$kf] ?? ''), 0, 10); if ($g !== '' && preg_match('/^\d{4}-\d\d-\d\d$/', $d) && (!isset($real[$g]) || $d < $real[$g])) $real[$g] = $d; }
    $it = []; $ni = 0; $na = 0; $num = 9000; $otras = ['carga', 'algas', 'oxigeno', 'acida', 'clara']; $q = 0; $tz = new DateTimeZone('America/Bogota');
    foreach (array_merge(granjasParaPrueba(), [[$gp, $cp]]) as [$g, $c]) {
        $cl = claveGranja($g); $h = PRUEBA_HIST[$cl] ?? (!empty($g['demo']) ? 'clara' : $otras[$q++ % 5]); $L = nombresEstanques($g);
        if (empty($g['demo'])) { // tipos que indicó el administrador (solo donde falten) y medidas de ejemplo donde no hay
            $g0 = $g; $tt = []; foreach (PRUEBA_TIPOS[$cl] ?? [] as [$f, $m, $n]) for ($i = 0; $i < $n; $i++) $tt[] = [$f, $m];
            if (!$L) { $g['estanques'] = (string)(count($tt) ?: 3); $L = nombresEstanques($g); }
            $est = is_array($g['est'] ?? null) ? $g['est'] : [];
            foreach ($L as $i => $n) { if (empty($est[$n]['f'])) { [$f, $m] = $tt[$i] ?? ['circ', 'geo']; if (!$tt) continue; $est[$n] = ['f' => $f, 'm' => $m]; } if (empty($est[$n]['v'])) $est[$n] = array_merge($est[$n], PRUEBA_MED[$est[$n]['f']], ['pr' => 1]); }
            $g['est'] = limpiarEst($est, !empty($g['posE']) ? $g['posE'] : $L); if (!$g['est']) unset($g['est']);
            if (trim((string)($g['especie'] ?? '')) === '') $g['especie'] = 'Tilapia roja';
            if ($g !== $g0) { $g['upd'] = $t; $it[] = ['id' => $g['id'], 'tipo' => 'granja', 'upd' => $t, 'json' => json_encode($g, JSON_UNESCAPED_UNICODE)]; espejarEstanques($yo, 1, $g); }
        }
        $L = array_slice($L, 0, 12); if (!$L) continue; if (!empty($g['posE'])) $L = array_intersect($g['posE'], $L); /* cada uno en su lugar de la granja */ $nE = max(array_keys($L)) + 1; mt_srand(crc32((string)($g['nombre'] ?? 'x')));
        $fin = new DateTime('now', $tz); if (isset($real[$g['id']])) { $r = new DateTime($real[$g['id']], $tz); $r->modify('-7 days'); if ($r < $fin) $fin = $r; }

        for ($j = 0; $j <= 10; $j++) { // 11 tomas cada 15 días: las pares son visitas, las demás muestreos de Monitoreo
            $p = $j / 10; $d = (clone $fin)->modify('-' . ((10 - $j) * 15) . ' days'); $et = $p < .2 ? 'Inicio' : ($p < .45 ? 'Levante' : ($p < .75 ? 'Pre-engorde' : 'Engorde')); $V = [];
            foreach ($L as $k => $n) $V[$k] = aguaPrueba($h, $g['est'][$n] ?? ['f' => 'circ', 'm' => 'geo'], $k, $p);
            $ms = $d->getTimestamp() * 1000;
            if ($j % 2 === 0) {
                foreach ($L as $k => $n) { // cada informe de Visita es de un solo estanque
                $v = $V[$k]; [$E, $R, $o] = visitaPrueba([$k => $v], $et); $E = $E[0]; $f = $g['est'][$n]['f'] ?? ''; $es = $g['est'][$n]['v'] ?? 0;
                $sp = $f === 'jag'; $den = ['Inicio' => $sp ? '8' : '60', 'Levante' => $sp ? '6' : '45', 'Pre-engorde' => $sp ? '4' : '30', 'Engorde' => $sp ? '3' : '20'][$et];
                $en = fn($x, $vac) => array_merge($k ? array_fill(0, $k, $vac) : [], [$x]);
                $id = 'pri' . bin2hex(random_bytes(6)); $num++; $ni++; $txt = preg_match('/^Estanque (\d+)$/', $n, $mm) ? $mm[1] : $n;
                $i = ['id' => $id, 'granjaId' => $g['id'], 'creado' => $ms + $k * 1000, 'upd' => $t, 'numero' => $num, 'fecha' => $d->format('Y-m-d'), 'hora' => sprintf('07:%02d', min(59, 10 + $k * 4)), 'estanque' => $txt, '_estAuto' => $txt, 'nE' => $nE, 'selE' => [$k], 'especie' => (string)(trim((string)($g['especie'] ?? '')) ?: 'Tilapia roja'), 'siembra' => (clone $fin)->modify('-150 days')->format('Y-m-d'), 'etapa' => $et, 'densidad' => "$den peces/m³", 'volumen' => $es ? str_replace('.', ',', (string)round($es, 1)) : '',
                    'lat' => (string)($g['lat'] ?? ''), 'lon' => (string)($g['lon'] ?? ''), 'msnm' => (string)($g['msnm'] ?? ''), 'params' => array_map(fn($x) => $en((string)$v[$x], ''), ['ph' => 'ph', 'od' => 'od', 'temp' => 'temp', 'tds' => 'tds', 'sal' => 'sal', 'ce' => 'ce']),
                    'aguaExtra' => $en(['alc' => (string)$v['alc'], 'amonio' => (string)$v['amonio'], 'nitrito' => (string)$v['nitrito'], 'nitrato' => (string)$v['nitrato'], 'secchi' => (string)$v['secchi']], new stdClass()), 'aguaSp' => (object)[(string)$k => ['sp' => 'troja', 'sys' => 'conv', 'etapa' => $et]],
                    'eval' => (object)$E, 'evalE' => $en((object)$E, new stdClass()), 'recs' => $R, 'obs' => $o, 'fotos' => [], 'responsable' => (string)($yo['nombre'] ?? ''), 'cargo' => '', 'firma' => null, 'usarFirmaDef' => false, 'firmaUsr' => null, 'guardado' => true, 'autor' => $yo['usuario'], 'autorNombre' => (string)($yo['nombre'] ?? ''), 'demo' => 1];
                $it[] = ['id' => $id, 'tipo' => 'informe', 'upd' => $t, 'json' => json_encode($i, JSON_UNESCAPED_UNICODE)];
                }
            } else foreach ($L as $k => $n) {
                $id = 'pra' . bin2hex(random_bytes(6)); $v = []; foreach (['temp', 'od', 'ph', 'alc', 'amonio', 'nitrito', 'nitrato', 'tds', 'secchi'] as $x) $v[$x] = (string)$V[$k][$x]; $na++;
                $it[] = ['id' => "agua:$id", 'tipo' => 'agua', 'upd' => $t, 'json' => json_encode(['id' => $id, 't' => gmdate('Y-m-d\TH:i:s.000\Z', (int)($ms / 1000)), 'sp' => 'troja', 'sys' => 'conv', 'vals' => $v, 'pond' => $n, 'etapa' => $et, 'when' => $d->format('Y-m-d') . sprintf('T07:%02d', min(59, 10 + $k * 4)), 'gra' => $g['id'], 'cli' => $g['clienteId'], 'cu' => 1, 'demo' => 1, 'upd' => $t], JSON_UNESCAPED_UNICODE)];
            }
        }
    }
    foreach (array_chunk($it, 150) as $p) push($p, $yo1);
    actividad($yo, 1, 'Creó', 'informe', '', "Datos de prueba: $ni informes y $na muestreos");
    return ['ok' => true, 'informes' => $ni, 'muestreos' => $na];
}
