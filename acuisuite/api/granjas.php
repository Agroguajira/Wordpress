<?php
/* 1.5.110 · granjas y clientes
   1) La granja de un cliente con cuenta está en dos copias: la de su cuenta y la de su ficha en la cuenta principal (Visita y Monitoreo).
      Desde esta versión las dos quedan ENLAZADAS por su id (campo «par» = "<cuenta>:<id de la otra>"). Así, si se le cambia el nombre a una,
      la otra cambia igual y el Panel nunca la muestra dos veces.
   2) La configuración de granjas y clientes se hace en el Panel: editar y quitar una granja (las dos copias a la vez).
   3) Plan Profesional: una sola granja propia; las de Asesoría técnica, sin límite.
   4) Mercado Libre con la clave de la aplicación del dueño, y foto guardada por enlace en Presupuesto. */

const GRANJA_DATOS = ['nombre' => 120, 'municipio' => 80, 'departamento' => 80, 'pais' => 60, 'vereda' => 160];

/* las granjas activas de una cuenta (si se da $cli, solo las de ese cliente) */
function granjasActivas(int $cu, string $cli = ''): array {
    global $P;
    $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND borrado=0 AND tipo='granja'"); $s->execute([$cu]);
    $L = [];
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $x) { $g = json_decode((string)$x, true); if (is_array($g) && isset($g['id']) && empty($g['estado']) && ($cli === '' || (string)($g['clienteId'] ?? '') === $cli)) $L[] = $g; }
    return $L;
}
/* la cuenta de cliente cuya ficha en la cuenta principal es $cli */
function cuentaDeFicha(string $cli): ?array {
    global $P;
    if ($cli === '') return null;
    foreach (db()->query("SELECT * FROM {$P}cuentas WHERE id>1 AND borrada IS NULL") as $c) if ((string)(leerDatos($c['datos'] ?? '')['origen'] ?? '') === $cli && espejoDe($c) === $cli) return $c;
    return null;
}
function nomG($g): string { return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string)($g['nombre'] ?? '')))); }
/* la otra copia de una granja: [cuenta, granja] o null. Primero por el enlace; luego por el nombre; si cada lado tiene una sola, son la misma */
function parDe(int $cu, array $g): ?array {
    if ($cu !== 1) { $c = cuenta($cu); if (!$c) return null; $o = espejoDe($c); if ($o === '') return null; $otro = 1; $L = granjasActivas(1, $o); $mias = granjasActivas($cu); }
    else { $c = cuentaDeFicha((string)($g['clienteId'] ?? '')); if (!$c) return null; $otro = (int)$c['id']; $L = granjasActivas($otro); $mias = granjasActivas(1, (string)$g['clienteId']); }
    $id = (string)($g['id'] ?? ''); $par = (string)($g['par'] ?? ''); $yo = $cu . ':' . $id;
    foreach ($L as $x) if ($par === $otro . ':' . $x['id']) return [$otro, $x];
    foreach ($L as $x) if ((string)($x['par'] ?? '') === $yo) return [$otro, $x];
    $libre = fn($x) => ($x['par'] ?? '') === '' || $x['par'] === $yo;
    foreach ($L as $x) if ($libre($x) && nomG($x) === nomG($g) && nomG($g) !== '') return [$otro, $x];
    $mias = array_values(array_filter($mias, fn($x) => $x['id'] !== $id)); $mias[] = $g;
    if (count($L) === 1 && count($mias) === 1 && $libre($L[0])) return [$otro, $L[0]];
    return null;
}
/* deja enlazadas las dos copias (y, si se pide, con los mismos datos de nombre y lugar) */
function enlazarPar(array $yo, int $cu, array $g, int $c2, array $x, bool $datos): void {
    $a = $g; $b = $x;
    $a['par'] = $c2 . ':' . $x['id']; $b['par'] = $cu . ':' . $g['id'];
    if ($datos) foreach (array_keys(GRANJA_DATOS) as $k) if (array_key_exists($k, $g)) $b[$k] = $g[$k];
    $y = ['usuario' => $yo['usuario'], 'nombre' => $yo['nombre'] ?? '', 'rol' => 'super', 'callado' => true];
    if ($a != $g) guardarGranja($y + ['cuenta' => $cu], $cu, $g, $a);
    if ($b != $x) guardarGranja($y + ['cuenta' => $c2], $c2, $x, $b);
}
/* la granja cambió de nombre o de lugar: la otra copia cambia igual */
function espejarDatosGranja(array $yo, int $cu, array $g, array $vieja): void {
    $cambio = false; foreach (array_keys(GRANJA_DATOS) as $k) if ((string)($g[$k] ?? '') !== (string)($vieja[$k] ?? '')) $cambio = true;
    $p = parDe($cu, $vieja ?: $g) ?: parDe($cu, $g); if (!$p) return;
    enlazarPar($yo, $cu, leerGranja($cu, (string)$g['id']) ?: $g, $p[0], $p[1], $cambio);
}
/* una vez al día: enlaza los pares que ya existen. Si los nombres no coinciden (se cambió solo uno), queda el que no es el nombre automático de la cuenta */
function enlazarGranjas(array $yo, bool $ya = false): int {
    if (!$ya && meta('granjasParDia', '') === gmdate('Y-m-d')) return 0;
    setMeta('granjasParDia', gmdate('Y-m-d'));
    global $P; $n = 0;
    foreach (db()->query("SELECT * FROM {$P}cuentas WHERE id>1 AND borrada IS NULL")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        try {
            $o = espejoDe($c); if ($o === '') continue;
            foreach (granjasActivas((int)$c['id']) as $g) {
                $p = parDe((int)$c['id'], $g); if (!$p) continue; [$c2, $x] = $p;
                $ok = ($g['par'] ?? '') === $c2 . ':' . $x['id'] && ($x['par'] ?? '') === $c['id'] . ':' . $g['id'];
                if ($ok && nomG($g) === nomG($x)) continue;
                $auto = nomG(['nombre' => $c['finca'] ?: $c['nombre']]);
                // el nombre que vale: el que no es el automático; si los dos lo son o ninguno, el cambiado más reciente
                $usaX = nomG($g) !== nomG($x) && ((nomG($g) === $auto && nomG($x) !== $auto) || (!(nomG($x) === $auto && nomG($g) !== $auto) && (int)($x['upd'] ?? 0) > (int)($g['upd'] ?? 0)));
                if ($usaX) enlazarPar($yo, $c2, $x, (int)$c['id'], $g, true); else enlazarPar($yo, (int)$c['id'], $g, $c2, $x, nomG($g) !== nomG($x));
                if (nomG($g) !== nomG($x)) actividad($yo, 1, 'Cambió', 'granja', (string)$g['id'], 'Unió las dos copias de la granja ' . ($usaX ? $x['nombre'] : $g['nombre']));
                $n++;
            }
        } catch (Throwable $e) {}
    }
    return $n;
}

/* ---------- Panel: editar y quitar una granja ---------- */
function puedeGranja(array $yo, int $cu): void {
    if (esDueno($yo)) return;
    if ($cu !== (int)$yo['cuenta'] || basico((string)$yo['rol'])) throw new Falla('Solo el administrador de la cuenta configura las granjas');
}
function granjaEditar(array $yo, array $r): array {
    $cu = (int)($r['cuenta'] ?? 0) ?: (int)$yo['cuenta']; puedeGranja($yo, $cu);
    $g0 = leerGranja($cu, mb_substr((string)($r['id'] ?? ''), 0, 100)); if (!$g0) throw new Falla('No se encontró la granja');
    $g = $g0;
    foreach (GRANJA_DATOS as $k => $max) { $q = $k === 'vereda' ? 'zona' : $k; if (array_key_exists($q, $r)) $g[$k] = trim(mb_substr((string)$r[$q], 0, $max)); }
    if (trim((string)$g['nombre']) === '') throw new Falla('Escribe el nombre de la granja');
    foreach (['lat' => 90, 'lon' => 180] as $k => $m) if (array_key_exists($k, $r)) $g[$k] = coord((string)$r[$k], $m);
    if ($g == $g0) return ['ok' => true, 'granja' => $g0];
    guardarGranja($yo, $cu, $g0, $g);
    try { espejarDatosGranja($yo, $cu, $g, $g0); } catch (Throwable $e) {}
    actividad($yo, $cu, 'Cambió', 'granja', (string)$g['id'], (string)$g['nombre']);
    return ['ok' => true, 'granja' => leerGranja($cu, (string)$g['id'])];
}
/* quitar: la granja deja de salir en las listas (en las dos copias). Sus informes y muestreos NO se borran */
function granjaQuitar(array $yo, array $r): array {
    $cu = (int)($r['cuenta'] ?? 0) ?: (int)$yo['cuenta']; puedeGranja($yo, $cu);
    $g0 = leerGranja($cu, mb_substr((string)($r['id'] ?? ''), 0, 100)); if (!$g0) throw new Falla('No se encontró la granja');
    $p = parDe($cu, $g0);
    $quita = function (int $c, array $g) use ($yo): void { $n = $g; $n['estado'] = 'borrado'; $n['estadoFecha'] = ahora(); guardarGranja($yo, $c, $g, $n); };
    $quita($cu, $g0); if ($p) $quita($p[0], $p[1]);
    actividad($yo, $cu, 'Borró', 'granja', (string)$g0['id'], 'Quitó la granja ' . ($g0['nombre'] ?? '') . ' (sus informes y muestreos se conservan)');
    return ['ok' => true, 'dos' => (bool)$p];
}

/* ---------- Plan Profesional: una sola granja propia ---------- */
const PRO_PROPIAS = 1;
function cliPropio(array $cli, array $cp): bool {
    if (!empty($cli['propia']) || ($cli['propio'] ?? null) === true) return true;
    if (($cli['propio'] ?? null) === false || !empty($cli['cliente'])) return false;
    $n = mb_strtolower(trim((string)($cli['nombre'] ?? ''))); if ($n === '') return false;
    $d = leerDatos($cp['datos'] ?? '');
    foreach ([(string)$cp['nombre'], (string)($d['cliente'] ?? '')] as $x) if ($x !== '' && mb_strtolower(trim($x)) === $n) return true;
    return false;
}
/* 1.5.112: ¿la granja es del cliente propio de la cuenta? */
function granjaPropiaDe(int $cu, array $cp, array $g): bool {
    global $P; $ci = (string)($g['clienteId'] ?? ''); if ($ci === '') return true;
    $s = db()->prepare("SELECT json FROM {$P}datos WHERE cuenta_id=? AND tipo='cliente' AND borrado=0"); $s->execute([$cu]);
    foreach ($s as $x) { $j = json_decode((string)$x['json'], true); if (is_array($j) && ($j['id'] ?? '') === $ci) return cliPropio($j, $cp); }
    return false;
}
/* cuántas granjas propias tendría la cuenta si se guardan estos clientes y granjas (los que vienen reemplazan a los guardados) */
function propiasPro(int $cu, array $cp, array $nuevosC, array $nuevasG): int {
    global $P;
    $C = []; $G = [];
    $s = db()->prepare("SELECT tipo, json FROM {$P}datos WHERE cuenta_id=? AND borrado=0 AND tipo IN ('cliente','granja')"); $s->execute([$cu]);
    foreach ($s as $x) { $j = json_decode((string)$x['json'], true); if (!is_array($j) || !isset($j['id'])) continue; if ($x['tipo'] === 'cliente') $C[$j['id']] = $j; else $G[$j['id']] = $j; }
    foreach ($nuevosC as $j) $C[$j['id']] = $j; foreach ($nuevasG as $j) $G[$j['id']] = $j;
    $n = 0;
    foreach ($G as $g) { if (!empty($g['estado'])) continue; $c = $C[(string)($g['clienteId'] ?? '')] ?? null; if ($c && empty($c['estado']) && cliPropio($c, $cp)) $n++; }
    return $n;
}

/* ---------- Mercado Libre: clave de la aplicación del dueño ---------- */
function mlApp(): array { $a = json_decode(meta('mlApp', '{}') ?? '{}', true); return is_array($a) ? $a : []; }
/* token de la aplicación (client_credentials). Dura unas 6 horas: se guarda y se pide otro 10 minutos antes de que venza */
function mlToken(bool $nuevo = false): string {
    $a = mlApp(); if (empty($a['id']) || empty($a['secreto'])) return '';
    $t = json_decode(meta('mlToken', '{}') ?? '{}', true) ?: [];
    if (!$nuevo && !empty($t['token']) && (int)($t['vence'] ?? 0) > time() + 600 && ($t['app'] ?? '') === $a['id']) return (string)$t['token'];
    $ch = curl_init('https://api.mercadolibre.com/oauth/token');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => http_build_query(['grant_type' => 'client_credentials', 'client_id' => (string)$a['id'], 'client_secret' => (string)$a['secreto']])]);
    $b = (string)curl_exec($ch); $cod = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    $j = json_decode($b, true) ?: [];
    if ($cod !== 200 || empty($j['access_token'])) { setMeta('mlError', mb_substr((string)($j['message'] ?? $j['error'] ?? ('HTTP ' . $cod)), 0, 200) . '|' . time()); return ''; }
    setMeta('mlToken', json_encode(['token' => $j['access_token'], 'vence' => time() + max(600, (int)($j['expires_in'] ?? 21600)), 'app' => $a['id']]));
    setMeta('mlError', '');
    return (string)$j['access_token'];
}
function mlAjustes(array $yo, array $r): array {
    soloDueno($yo);
    if (array_key_exists('id', $r) || array_key_exists('secreto', $r)) {
        $a = mlApp(); $id = preg_replace('/\D+/', '', (string)($r['id'] ?? ($a['id'] ?? ''))); $se = trim((string)($r['secreto'] ?? ''));
        if (!empty($r['quitar'])) { setMeta('mlApp', '{}'); setMeta('mlToken', '{}'); actividad($yo, 1, 'Cambió', 'ajustes', 'mlApp', 'Quitó la clave de Mercado Libre'); return mlAjustes($yo, []); }
        if ($id === '' || strlen($id) > 30) throw new Falla('Escribe el App ID (solo números)');
        if ($se === '' && empty($a['secreto'])) throw new Falla('Escribe la clave secreta');
        setMeta('mlApp', json_encode(['id' => $id, 'secreto' => $se !== '' ? mb_substr($se, 0, 120) : $a['secreto']]));
        setMeta('mlToken', '{}');
        actividad($yo, 1, 'Cambió', 'ajustes', 'mlApp', 'Guardó la clave de Mercado Libre');
        $ok = mlToken(true) !== '';
        return mlAjustes($yo, []) + ['probada' => $ok];
    }
    $a = mlApp(); $e = explode('|', (string)meta('mlError', ''));
    $t = json_decode(meta('mlToken', '{}') ?? '{}', true) ?: [];
    return ['ok' => true, 'id' => (string)($a['id'] ?? ''), 'tieneSecreto' => !empty($a['secreto']), 'conectada' => !empty($t['token']) && (int)($t['vence'] ?? 0) > time(), 'error' => $e[0] ?? '', 'errorFecha' => isset($e[1]) ? gmdate('Y-m-d H:i:s', (int)$e[1]) : ''];
}

/* ---------- Presupuesto: foto puesta por una persona para un enlace; le sale a todos los que usen el mismo enlace ---------- */
function fotoEnlaceDe(string $url): string { return (string)(meta('ogf:' . md5(trim($url)), '') ?? ''); }
function fotoEnlace(array $yo, array $r): array {
    $url = trim((string)($r['url'] ?? '')); if ($url === '' || strlen($url) > 2000 || !preg_match('#^https?://#i', $url)) throw new Falla('Enlace no válido');
    $d = (string)($r['foto'] ?? '');
    if ($d === '') { setMeta('ogf:' . md5($url), ''); return ['ok' => true]; }
    if (!preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $d) || strlen($d) > 220000) throw new Falla('La foto no es válida o pesa mucho');
    $bin = base64_decode(substr($d, strpos($d, ',') + 1), true); if ($bin === false || !@getimagesizefromstring($bin)) throw new Falla('La foto no es válida');
    setMeta('ogf:' . md5($url), $d);
    return ['ok' => true];
}
