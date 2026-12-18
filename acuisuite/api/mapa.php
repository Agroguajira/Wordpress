<?php
/*
 * AcuiSuite · desde dónde escriben los interesados del chat: país, departamento y ciudad aproximados a partir de la conexión (IP).
 * El lugar lo da GeoJS (get.geojs.io), gratis y sin clave. La IP se borra a los 90 días; el lugar queda. No hace falta editar este archivo.
 */
declare(strict_types=1);

/* ciudades que la gente escribe: son más exactas que el lugar de la conexión, que en datos móviles casi siempre dice Bogotá */
const GEO_CO = ['riohacha' => [11.54, -72.91], 'maicao' => [11.38, -72.24], 'uribia' => [11.71, -72.27], 'fonseca' => [10.89, -72.85], 'san juan del cesar' => [10.77, -73.00], 'villanueva' => [10.61, -72.98], 'dibulla' => [11.27, -73.31], 'barrancas' => [10.96, -72.79], 'albania' => [11.16, -72.59], 'manaure' => [11.77, -72.44],
    'bogota' => [4.71, -74.07], 'medellin' => [6.25, -75.56], 'cali' => [3.45, -76.53], 'barranquilla' => [10.97, -74.80], 'cartagena' => [10.39, -75.48], 'santa marta' => [11.24, -74.20], 'valledupar' => [10.46, -73.25], 'monteria' => [8.75, -75.88], 'sincelejo' => [9.30, -75.40], 'cucuta' => [7.89, -72.50], 'bucaramanga' => [7.12, -73.12], 'barrancabermeja' => [7.07, -73.85],
    'ibague' => [4.44, -75.23], 'neiva' => [2.93, -75.28], 'campoalegre' => [2.69, -75.33], 'yaguara' => [2.66, -75.52], 'garzon' => [2.20, -75.63], 'villavicencio' => [4.14, -73.63], 'acacias' => [3.99, -73.76], 'yopal' => [5.34, -72.39], 'arauca' => [7.08, -70.76], 'pasto' => [1.21, -77.28], 'tumaco' => [1.80, -78.76], 'popayan' => [2.44, -76.61], 'armenia' => [4.53, -75.68], 'pereira' => [4.81, -75.69], 'manizales' => [5.07, -75.52], 'tunja' => [5.54, -73.36],
    'florencia' => [1.61, -75.61], 'mocoa' => [1.15, -76.65], 'quibdo' => [5.69, -76.66], 'leticia' => [-4.21, -69.94], 'san jose del guaviare' => [2.57, -72.64], 'puerto carreno' => [6.19, -67.49], 'san andres' => [12.58, -81.70], 'apartado' => [7.88, -76.63], 'magangue' => [9.24, -74.75], 'aguachica' => [8.31, -73.61], 'girardot' => [4.30, -74.80], 'espinal' => [4.15, -74.88], 'buenaventura' => [3.88, -77.03], 'palmira' => [3.54, -76.30], 'lorica' => [9.24, -75.81]];
function geoIp(): string { $c = (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''); return filter_var($c, FILTER_VALIDATE_IP) ? $c : ip(); }
/* una vez por conversación, después de contestarle al visitante */
function geoPone(int $id): void {
    global $P, $CFG; $s = db()->prepare("SELECT geo FROM {$P}prospectos WHERE id=?"); $s->execute([$id]); if ((int)$s->fetchColumn() !== 0) return; $ip = geoIp();
    $u = db()->prepare("UPDATE {$P}prospectos SET geo=2, ipv=? WHERE id=? AND geo=0"); $u->execute([$ip, $id]); if (!$u->rowCount()) return;
    if (random_int(1, 40) === 1) db()->prepare("UPDATE {$P}prospectos SET ipv='' WHERE ipv<>'' AND ultimo<?")->execute([gmdate('Y-m-d H:i:s', time() - 90 * 86400)]);
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) && empty($CFG['geo_api'])) return; if (!function_exists('curl_init')) return;
    $c = curl_init(rtrim((string)($CFG['geo_api'] ?? 'https://get.geojs.io'), '/') . '/v1/ip/geo/' . rawurlencode($ip) . '.json'); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4]); $x = curl_exec($c); unset($c);
    $j = is_string($x) ? json_decode($x, true) : null; $cc = strtoupper((string)($j['country_code'] ?? ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''))); if (!preg_match('/^[A-Z]{2}$/', $cc)) return; $n = fn(string $k) => is_numeric($j[$k] ?? null) ? round((float)$j[$k], 3) : 0;
    db()->prepare("UPDATE {$P}prospectos SET geo=1, pais=?, region=?, lugar=?, lat=?, lon=? WHERE id=?")->execute([$cc, chatTx($j['region'] ?? '', 80), chatTx($j['city'] ?? '', 80), $n('latitude'), $n('longitude'), $id]);
}
/* el sitio que se pinta en el mapa: primero la ciudad que escribió; si no, la de la conexión */
function geoDe(array $p): array {
    $c = trim((string)preg_replace('/\s+/', ' ', (string)preg_replace('/[^a-z ]+/', ' ', chatLimpia(explode(',', (string)$p['ciudad'])[0])))); $c = preg_replace('/ (d c|dc|colombia|huila|meta|la guajira|guajira)$/', '', $c);
    if ($c !== '' && isset(GEO_CO[$c]) && in_array($p['pais'], ['', 'CO'], true)) return ['l' => mb_convert_case(trim(explode(',', (string)$p['ciudad'])[0]), MB_CASE_TITLE), 'c' => 'CO', 'y' => GEO_CO[$c][0], 'x' => GEO_CO[$c][1], 'k' => $c, 'dijo' => true];
    return ['l' => (string)$p['lugar'], 'c' => (string)$p['pais'], 'y' => (float)$p['lat'], 'x' => (float)$p['lon'], 'k' => $p['pais'] . '|' . chatLimpia((string)$p['lugar']), 'dijo' => false];
}
function geoTexto(array $p): string { return implode(', ', array_filter([(string)$p['lugar'], (string)$p['region'] !== (string)$p['lugar'] ? (string)$p['region'] : ''])); }
function mapaDatos(array $yo, array $r): array {
    global $P; soloDueno($yo); $d = (int)($r['dias'] ?? 30); $s = db()->prepare("SELECT nombre,correo,ciudad,pais,region,lugar,lat,lon,estado FROM {$P}prospectos WHERE ultimo>=? ORDER BY ultimo DESC LIMIT 5000"); $s->execute([$d > 0 ? gmdate('Y-m-d H:i:s', time() - $d * 86400) : '2000-01-01']); $L = $C = []; $sin = 0;
    foreach ($s as $p) { $g = geoDe($p); if ($g['c'] === '') { $sin++; continue; } $C[$g['c']] = ($C[$g['c']] ?? 0) + 1; if (!$g['y'] && !$g['x']) continue; $k = $g['k']; if (!isset($L[$k])) $L[$k] = ['l' => $g['l'], 'c' => $g['c'], 'y' => $g['y'], 'x' => $g['x'], 'n' => 0, 'd' => 0]; $L[$k]['n']++; if ($p['correo'] !== '') $L[$k]['d']++; }
    usort($L, fn($a, $b) => $b['n'] <=> $a['n']); arsort($C); return ['ok' => true, 'L' => array_slice($L, 0, 300), 'P' => array_map(fn($k, $n) => [$k, $n], array_keys($C), array_values($C)), 'sin' => $sin];
}
