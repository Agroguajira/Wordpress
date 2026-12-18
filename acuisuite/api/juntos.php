<?php
/*
 * AcuiSuite · Presupuesto entre varias personas (1.5.74)
 * Cada quien envía solo lo que cambió. Aquí se une con lo de los demás, dato por dato, y queda anotado quién lo hizo.
 * Operaciones (las mismas de acuipresupuesto/juntos.js):
 *   ['p',[ruta…],valor]  ['cn',cat,nombre]  ['c+',{i,n},después]  ['c-',cat,[ítems]]  ['co',[cats]]
 *   ['i+',cat,{ítem},después]  ['i',ítem,campo,valor]  ['i-',ítem]  ['io',cat,[ítems]]  ['im',ítem,cat,después]
 */
declare(strict_types=1);

function jnTablas(PDO $db): void {
    global $P;
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}prerev (cuenta_id INT NOT NULL, doc VARCHAR(100) NOT NULL, rev INT NOT NULL DEFAULT 0, PRIMARY KEY (cuenta_id, doc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}prelog (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta_id INT NOT NULL, doc VARCHAR(100) NOT NULL, rev INT NOT NULL, ses VARCHAR(40) NOT NULL DEFAULT '', usuario VARCHAR(120) NOT NULL DEFAULT '', nombre VARCHAR(80) NOT NULL DEFAULT '',
        det MEDIUMTEXT NULL, inv MEDIUMTEXT NULL, fecha DATETIME NOT NULL, KEY doc (cuenta_id, doc, rev)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}previvo (cuenta_id INT NOT NULL, doc VARCHAR(100) NOT NULL, ses VARCHAR(40) NOT NULL, usuario VARCHAR(120) NOT NULL, nombre VARCHAR(80) NOT NULL DEFAULT '', ed VARCHAR(80) NOT NULL DEFAULT '', visto INT NOT NULL DEFAULT 0, PRIMARY KEY (cuenta_id, doc, ses)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
function jnRev(int $c, string $doc): int { global $P; $s = db()->prepare("SELECT rev FROM {$P}prerev WHERE cuenta_id=? AND doc=?"); $s->execute([$c, $doc]); return (int)$s->fetchColumn(); }
function jnPonRev(int $c, string $doc, int $rev): void { global $P; db()->prepare("INSERT INTO {$P}prerev (cuenta_id,doc,rev) VALUES (?,?,?) ON DUPLICATE KEY UPDATE rev=VALUES(rev)")->execute([$c, $doc, $rev]); }
function jnCod($v): string { return (string)json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function jnIgual($a, $b): bool { return jnCod($a) === jnCod($b); }

/* cada categoría y cada ítem tiene su identificador: así se reconoce aunque cambie de lugar o de nombre */
function jnIds(stdClass $d): void {
    $ya = []; if (!isset($d->pres) || !is_object($d->pres)) $d->pres = new stdClass; if (!isset($d->pres->cats) || !is_array($d->pres->cats)) $d->pres->cats = [];
    $nue = function ($v) use (&$ya): string { $v = is_string($v) && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $v) ? $v : ''; while ($v === '' || isset($ya[$v])) $v = bin2hex(random_bytes(5)); $ya[$v] = 1; return $v; };
    foreach ($d->pres->cats as $c) { if (!is_object($c)) continue; $c->i = $nue($c->i ?? ''); if (!isset($c->it) || !is_array($c->it)) $c->it = []; foreach ($c->it as $x) if (is_object($x)) $x->i = $nue($x->i ?? ''); }
}
function jnPos(array $L, $id): int { foreach ($L as $k => $x) if (($x->i ?? null) === $id) return $k; return -1; }
function jnItem(stdClass $d, $id): ?array { foreach ($d->pres->cats as $k => $c) { $j = jnPos($c->it, $id); if ($j >= 0) return [$k, $j]; } return null; }
function jnMete(array &$L, $x, $desp): void { $j = $desp === null ? -1 : jnPos($L, $desp); if ($desp !== null && $j < 0) $j = count($L) - 1; array_splice($L, $j + 1, 0, [$x]); }
/* ordena según la lista; lo que la lista no trae (lo agregó otro) se queda detrás de su vecino de antes */
function jnOrden(array &$L, array $ids): void {
    $por = []; foreach ($L as $x) $por[$x->i] = $x; $N = []; foreach ($ids as $id) if (is_string($id) && isset($por[$id])) { $N[] = $por[$id]; unset($por[$id]); }
    foreach ($L as $k => $x) if (isset($por[$x->i])) jnMete($N, $x, $k ? $L[$k - 1]->i : null); $L = $N;
}
function jnVer($v) { if (is_string($v)) return strncmp($v, 'data:', 5) === 0 ? '(foto)' : mb_substr($v, 0, 140); return is_scalar($v) || $v === null ? $v : '…'; }

/* aplica las operaciones sobre $d; $inv = cómo devolverlas; $det = qué cambió, para los avisos y el historial */
function jnAplicar(stdClass $d, array $ops, array &$inv, array &$det): void {
    $C = &$d->pres->cats;
    foreach (array_slice($ops, 0, 4000) as $o) {
        if (!is_array($o) || !isset($o[0])) continue; $t = (string)$o[0];
        if ($t === 'p') {
            $r = $o[1] ?? null; if (!is_array($r) || !$r || count($r) > 3) continue; foreach ($r as $q) if (!is_string($q) || !preg_match('/^[\w .@-]{1,40}$/', $q)) continue 2;
            if (!(($r[0] === 'pres' && count($r) === 2 && $r[1] !== 'cats') || ($r[0] === 'plan' && (count($r) === 2 ? $r[1] !== 'proys' : $r[1] === 'proys')) || $r === ['borrador'])) continue;
            $n = $d; $u = array_pop($r); foreach ($r as $q) { if (!isset($n->$q) || !is_object($n->$q)) $n->$q = new stdClass; $n = $n->$q; }
            $hay = property_exists($n, $u); $a = $hay ? $n->$u : null; $quita = !array_key_exists(2, $o); if ($quita ? !$hay : ($hay && jnIgual($a, $o[2]))) continue;
            if ($quita) unset($n->$u); else $n->$u = $o[2]; array_unshift($inv, $hay ? ['p', $o[1], $a] : ['p', $o[1]]); $det[] = ['k' => 'p', 'f' => implode('.', $o[1]), 'a' => jnVer($a), 'b' => $quita ? null : jnVer($o[2])];
        } elseif ($t === 'c+') {
            $x = $o[1] ?? null; if (!is_object($x) || !is_string($x->i ?? null) || jnPos($C, $x->i) >= 0 || count($C) >= 200) continue;
            $n = (object)['n' => mb_substr((string)($x->n ?? ''), 0, 200), 'it' => [], 'i' => $x->i]; jnMete($C, $n, $o[2] ?? null); array_unshift($inv, ['c-', $n->i, []]); $det[] = ['k' => 'c+', 'ci' => $n->i, 'c' => $n->n];
        } elseif ($t === 'cn') {
            $k = jnPos($C, $o[1] ?? ''); if ($k < 0 || !is_string($o[2] ?? null) || $C[$k]->n === $o[2]) continue; array_unshift($inv, ['cn', $o[1], $C[$k]->n]); $det[] = ['k' => 'cn', 'ci' => $o[1], 'c' => mb_substr($o[2], 0, 200), 'a' => $C[$k]->n]; $C[$k]->n = mb_substr($o[2], 0, 200);
        } elseif ($t === 'c-') {
            $k = jnPos($C, $o[1] ?? ''); if ($k < 0) continue; $q = array_flip(array_filter((array)($o[2] ?? []), 'is_string')); $c = $C[$k]; $des = $k ? $C[$k - 1]->i : null; $v = [['c+', (object)['i' => $c->i, 'n' => $c->n], $des]]; $p = null; $R = [];
            foreach ($c->it as $x) { if (isset($q[$x->i])) $v[] = ['i+', $c->i, clone $x, $p]; else $R[] = $x; $p = $x->i; }
            $det[] = ['k' => $R ? 'c-q' : 'c-', 'ci' => $c->i, 'c' => $c->n, 'n' => count($c->it) - count($R)]; if ($R) { $c->it = $R; array_shift($v); } else array_splice($C, $k, 1); $inv = array_merge($v, $inv);
        } elseif ($t === 'co') {
            $a = array_map(fn($x) => $x->i, $C); jnOrden($C, (array)($o[1] ?? [])); if (array_map(fn($x) => $x->i, $C) === $a) continue; array_unshift($inv, ['co', $a]); $det[] = ['k' => 'co'];
        } elseif ($t === 'i+') {
            $k = jnPos($C, $o[1] ?? ''); $x = $o[2] ?? null; if ($k < 0 || !is_object($x) || !is_string($x->i ?? null) || jnItem($d, $x->i) || count($C[$k]->it) >= 2000) continue;
            jnMete($C[$k]->it, $x, $o[3] ?? null); array_unshift($inv, ['i-', $x->i]); $det[] = ['k' => 'i+', 'i' => $x->i, 'ci' => $C[$k]->i, 'c' => $C[$k]->n, 'd' => jnVer($x->d ?? '')];
        } elseif ($t === 'i') {
            $w = jnItem($d, $o[1] ?? ''); $f = $o[2] ?? ''; if (!$w || !is_string($f) || $f === 'i' || !preg_match('/^\w{1,20}$/', $f)) continue; $x = $C[$w[0]]->it[$w[1]]; $hay = property_exists($x, $f); $a = $hay ? $x->$f : null; $quita = !array_key_exists(3, $o);
            if ($quita ? !$hay : ($hay && jnIgual($a, $o[3]))) continue; if (!$quita && !is_scalar($o[3]) && $o[3] !== null) continue; if ($quita) unset($x->$f); else $x->$f = $o[3];
            array_unshift($inv, $hay ? ['i', $o[1], $f, $a] : ['i', $o[1], $f]); $det[] = ['k' => 'i', 'i' => $o[1], 'ci' => $C[$w[0]]->i, 'c' => $C[$w[0]]->n, 'd' => jnVer($f === 'd' ? ($a ?? '') : ($x->d ?? '')), 'f' => $f, 'a' => jnVer($a), 'b' => $quita ? null : jnVer($o[3])];
        } elseif ($t === 'i-') {
            $w = jnItem($d, $o[1] ?? ''); if (!$w) continue; $L = &$C[$w[0]]->it; $x = $L[$w[1]]; array_unshift($inv, ['i+', $C[$w[0]]->i, $x, $w[1] ? $L[$w[1] - 1]->i : null]); $det[] = ['k' => 'i-', 'i' => $x->i, 'ci' => $C[$w[0]]->i, 'c' => $C[$w[0]]->n, 'd' => jnVer($x->d ?? '')]; array_splice($L, $w[1], 1); unset($L);
        } elseif ($t === 'im') {
            $w = jnItem($d, $o[1] ?? ''); $k = jnPos($C, $o[2] ?? ''); if (!$w || $k < 0) continue; $L = &$C[$w[0]]->it; $x = $L[$w[1]]; array_unshift($inv, ['im', $x->i, $C[$w[0]]->i, $w[1] ? $L[$w[1] - 1]->i : null]); array_splice($L, $w[1], 1); unset($L); jnMete($C[$k]->it, $x, $o[3] ?? null); $det[] = ['k' => 'im', 'i' => $x->i, 'ci' => $C[$k]->i, 'c' => $C[$k]->n, 'd' => jnVer($x->d ?? '')];
        } elseif ($t === 'io') {
            $k = jnPos($C, $o[1] ?? ''); if ($k < 0) continue; $a = array_map(fn($x) => $x->i, $C[$k]->it); jnOrden($C[$k]->it, (array)($o[2] ?? [])); if (array_map(fn($x) => $x->i, $C[$k]->it) === $a) continue; array_unshift($inv, ['io', $o[1], $a]); $det[] = ['k' => 'io', 'ci' => $o[1], 'c' => $C[$k]->n];
        }
    }
}
/* las fotos de los productos viajan una sola vez: después, solo su huella */
function jnFlaco(stdClass $d): stdClass { $e = json_decode(jnCod($d)); foreach ($e->pres->cats as $c) foreach ($c->it as $x) if (is_string($x->img ?? null) && strncmp($x->img, 'data:', 5) === 0) $x->img = '~' . hash('crc32b', $x->img); return $e; }

function preSinc(array $yo, array $r, string $raw): array {
    global $P;
    $c = (int)$yo['cuenta']; $doc = (string)($r['doc'] ?? ''); if ($doc === '' || strlen($doc) > 80) throw new Falla('Presupuesto no válido'); $id = 'presupuesto:' . $doc;
    if (!tipoPermitido($yo, 'presupuesto', true)) throw new Falla('Tu nivel no abre presupuestos');
    $db = db(); $ses = mb_substr((string)($r['ses'] ?? ''), 0, 40); $nom = mb_substr((string)(($yo['nombre'] ?? '') ?: ($yo['usuario'] === 'admin' ? 'Administrador' : $yo['usuario'])), 0, 80);
    if (!empty($r['salir'])) $db->prepare("DELETE FROM {$P}previvo WHERE cuenta_id=? AND doc=? AND ses=?")->execute([$c, $doc, $ses]);
    $tiene = (int)($r['rev'] ?? 0); $ops = []; if (!empty($r['ops'])) { $o = json_decode($raw); $ops = is_array($o->ops ?? null) ? $o->ops : []; }
    $res = ['ok' => true]; $s = $db->prepare("SELECT borrado, autor FROM {$P}datos WHERE cuenta_id=? AND id=?"); $s->execute([$c, $id]); $f = $s->fetch();
    if (!$f) return $res + ['falta' => true];
    if ((int)$f['borrado']) { $u = $f['autor'] === 'admin' ? admin() : usuario((string)$f['autor']); return $res + ['borrado' => true, 'quien' => (string)(($u['nombre'] ?? '') ?: ($f['autor'] === 'admin' ? 'El administrador' : 'Otra persona'))]; }
    $rev = jnRev($c, $doc); $dio = false;
    if ($ops || !$rev || $tiene !== $rev) {
        $db->beginTransaction();
        try {
            $s = $db->prepare("SELECT json, upd FROM {$P}datos WHERE cuenta_id=? AND id=? AND borrado=0 FOR UPDATE"); $s->execute([$c, $id]); $f = $s->fetch(); if (!$f) { $db->rollBack(); return $res + ['falta' => true]; }
            $d = json_decode((string)$f['json']); if (!is_object($d)) { $db->rollBack(); throw new Falla('El presupuesto no se pudo leer'); }
            $rev = jnRev($c, $doc); $upd = (int)$f['upd']; $nuevo = !$rev; if ($nuevo) { jnIds($d); $rev = 1; }
            $inv = []; $det = []; if ($ops) jnAplicar($d, $ops, $inv, $det);
            if ($det) { $rev++; $dio = true; $upd = max($upd + 1, (int)round(microtime(true) * 1000)); $d->upd = $upd; }
            if ($nuevo || $det) {
                $d->rev = $rev; $json = jnCod($d); if (strlen($json) > 4000000) { $db->rollBack(); throw new Falla('El presupuesto es demasiado grande'); }
                $db->prepare("INSERT IGNORE INTO {$P}meta (k,v) VALUES ('seq', (SELECT COALESCE(MAX(seq),0) FROM {$P}datos))")->execute(); $db->prepare("UPDATE {$P}meta SET v = LAST_INSERT_ID(CAST(v AS UNSIGNED) + 1) WHERE k='seq'")->execute(); $seq = (int)$db->query("SELECT LAST_INSERT_ID()")->fetchColumn();
                $db->prepare("UPDATE {$P}datos SET json=?, upd=?, seq=?, autor=IF(?,?,autor), cambiado=? WHERE cuenta_id=? AND id=?")->execute([$json, $upd, $seq, $det ? 1 : 0, (string)$yo['usuario'], ahora(), $c, $id]); jnPonRev($c, $doc, $rev);
                if ($det) $db->prepare("INSERT INTO {$P}prelog (cuenta_id,doc,rev,ses,usuario,nombre,det,inv,fecha) VALUES (?,?,?,?,?,?,?,?,?)")->execute([$c, $doc, $rev, $ses, (string)$yo['usuario'], $nom, jnCod($det), jnCod($inv), ahora()]);
            }
            $db->commit();
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        $res['upd'] = $upd; if ($dio) $res['mio'] = $det;
        if ($tiene + ($dio ? 1 : 0) !== $rev) $res['doc'] = empty($r['conImg']) ? jnFlaco($d) : $d;
        if ($dio) actividad($yo, $c, 'Cambió', 'presupuesto', $id, nombreDato('presupuesto', jnCod($d)));
    }
    $res['rev'] = $rev;
    if ($tiene > 0 && $tiene < $rev) {
        $s = $db->prepare("SELECT id, rev, usuario, nombre, det, fecha FROM {$P}prelog WHERE cuenta_id=? AND doc=? AND rev>? AND ses<>? ORDER BY rev DESC LIMIT 80"); $s->execute([$c, $doc, $tiene, $ses]);
        $res['cambios'] = array_reverse(array_map(fn($x) => ['id' => (int)$x['id'], 'rev' => (int)$x['rev'], 'u' => $x['usuario'], 'n' => $x['nombre'], 'det' => json_decode((string)$x['det']), 'f' => $x['fecha']], $s->fetchAll()));
    }
    if ($ses !== '' && empty($r['salir']) && empty($r['fondo'])) {
        $t = time(); $db->prepare("INSERT INTO {$P}previvo (cuenta_id,doc,ses,usuario,nombre,ed,visto) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE ed=VALUES(ed), visto=VALUES(visto), nombre=VALUES(nombre)")->execute([$c, $doc, $ses, (string)$yo['usuario'], $nom, mb_substr((string)($r['ed'] ?? ''), 0, 80), $t]);
        if (random_int(1, 40) === 1) { $db->prepare("DELETE FROM {$P}previvo WHERE visto<?")->execute([$t - 300]); $db->prepare("DELETE FROM {$P}prelog WHERE fecha<?")->execute([gmdate('Y-m-d H:i:s', $t - 180 * 86400)]); }
        $s = $db->prepare("SELECT ses, usuario, nombre, ed FROM {$P}previvo WHERE cuenta_id=? AND doc=? AND ses<>? AND visto>? ORDER BY nombre"); $s->execute([$c, $doc, $ses, $t - 40]);
        $res['gente'] = array_map(fn($x) => ['s' => $x['ses'], 'u' => $x['usuario'], 'n' => $x['nombre'], 'ed' => $x['ed']], $s->fetchAll());
    }
    return $res;
}
/* quién está en cada presupuesto, para la lista de Guardados */
function preVivos(array $yo): array { global $P; $s = db()->prepare("SELECT doc, usuario, nombre FROM {$P}previvo WHERE cuenta_id=? AND visto>? ORDER BY nombre"); $s->execute([(int)$yo['cuenta'], time() - 40]); $V = []; foreach ($s as $x) if ($x['usuario'] !== $yo['usuario']) $V[$x['doc']][$x['usuario']] = $x['nombre']; return ['ok' => true, 'vivos' => (object)array_map('array_values', $V)]; }
function preHistorial(array $yo, array $r): array {
    global $P; if (!tipoPermitido($yo, 'presupuesto', false)) throw new Falla('Tu nivel no abre presupuestos');
    if (is_array($r['inv'] ?? null)) { $I = array_slice(array_map('intval', $r['inv']), 0, 300); if (!$I) return ['ok' => true, 'ops' => []]; $s = db()->prepare("SELECT inv FROM {$P}prelog WHERE cuenta_id=? AND doc=? AND id IN (" . implode(',', array_fill(0, count($I), '?')) . ") ORDER BY id DESC"); $s->execute(array_merge([(int)$yo['cuenta'], (string)($r['doc'] ?? '')], $I)); $O = []; foreach ($s as $x) foreach (json_decode((string)$x['inv']) ?: [] as $o) $O[] = $o; return ['ok' => true, 'ops' => $O]; }
    $s = db()->prepare("SELECT id, rev, usuario, nombre, det, fecha FROM {$P}prelog WHERE cuenta_id=? AND doc=? ORDER BY id DESC LIMIT 600"); $s->execute([(int)$yo['cuenta'], (string)($r['doc'] ?? '')]);
    return ['ok' => true, 'items' => array_map(fn($x) => ['id' => (int)$x['id'], 'u' => $x['usuario'], 'n' => $x['nombre'], 'det' => json_decode((string)$x['det']), 'f' => $x['fecha']], $s->fetchAll())];
}
/* un presupuesto nuevo no repite el número de otro que se creó al mismo tiempo */
function jnNumero(int $c, string $id, string $json): string {
    global $P; $o = json_decode($json); if (!is_object($o)) return $json; $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND tipo='presupuesto' AND borrado=0 AND id<>?"); $s->execute([$c, $id]); $U = [];
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $j) { if (preg_match('/"num":(\d+)/', (string)$j, $m)) $U[(int)$m[1]] = 1; } $n = (int)($o->num ?? 0); if ($n > 0 && !isset($U[$n])) return $json; $o->num = ($U ? max(array_keys($U)) : 0) + 1; return jnCod($o);
}
/* solo el súper usuario (en la cuenta principal) o el administrador (en la de un cliente) borra presupuestos guardados */
function jnPuedeBorrar(array $yo): bool { return ($yo['rol'] ?? '') === 'super' || !empty($yo['dueno']); }
/*
 * Un presupuesto que llega completo: nuevo, restaurado o de una versión anterior de la herramienta.
 * Si alguien ya lo cambió, no se pisa: lo que llegó queda aparte, como otro presupuesto, y no se pierde nada.
 */
function jnCompleto(array $yo, int $c, string $id, string $json, ?array $prev, bool $forzar): array {
    $doc = substr($id, 12); $hay = $prev && !(int)$prev['borrado']; $rev = jnRev($c, $doc); $d = json_decode($json);
    if (strncmp($id, 'presupuesto:', 12) !== 0 || !is_object($d) || !isset($d->pres)) return ['json' => $json];
    if ($hay && $rev && !$forzar && (int)($d->rev ?? 0) !== $rev) {
        $v = json_decode((string)$prev['json']); $q = fn($o) => jnCod([$o->pres ?? null, $o->plan ?? null]); if (is_object($v) && $q($v) === $q($d)) return ['no' => true];
        $d->id = substr(preg_replace('/\W/', '', $doc), 0, 40) . 'c' . hash('crc32b', $q($d)); $d->borrador = true; unset($d->rev); $n = trim((string)(($yo['nombre'] ?? '') ?: $yo['usuario'])); if (is_object($d->pres)) $d->pres->nombre = trim((string)($d->pres->nombre ?? '')) . ' (cambios de ' . $n . ' sin unir)';
        return ['no' => true, 'copia' => ['id' => 'presupuesto:' . $d->id, 'json' => jnNumero($c, 'presupuesto:' . $d->id, jnCod($d)), 'upd' => (int)($d->upd ?? 0)]];
    }
    if (!$hay && !$forzar) { $d = json_decode(jnNumero($c, $id, $json)); }
    jnIds($d); $d->rev = $rev + 1; jnPonRev($c, $doc, $rev + 1); global $P;
    db()->prepare("INSERT INTO {$P}prelog (cuenta_id,doc,rev,ses,usuario,nombre,det,inv,fecha) VALUES (?,?,?,'',?,?,?,'[]',?)")->execute([$c, $doc, $rev + 1, (string)$yo['usuario'], mb_substr((string)(($yo['nombre'] ?? '') ?: $yo['usuario']), 0, 80), jnCod([['k' => $hay ? ($forzar ? 'resta' : 'todo') : 'nuevo']]), ahora()]);
    return ['json' => jnCod($d)];
}
