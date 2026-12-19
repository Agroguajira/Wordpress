<?php
/*
 * AcuiSuite · Actualizaciones automáticas desde GitHub (Panel › Sistema › Actualizaciones).
 *
 * - Busca sola la versión nueva (como máximo cada 15 minutos) leyendo AV_VERSION de
 *   acuisuite/api/index.php en la rama main del repositorio Agroguajira/wordpress.
 * - Descarga dist/acuisuite-{versión}.zip, revisa cada archivo con su huella (acuisuite.json),
 *   guarda copia de lo que cambia, instala y comprueba que el servidor responde. Si algo falla,
 *   vuelve solo a la versión anterior.
 * - Nunca toca config.php, los respaldos ni la carpeta de archivos (fotos, firmas, PDF).
 * - Opción «Actualizar automáticamente»: instala sola la versión nueva cuando alguien abre AcuiSuite.
 *
 * © AcuiSuite 2026 · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 * No hace falta editar este archivo.
 */
declare(strict_types=1);

const ACT_CADA = 900;   // 15 minutos entre revisiones automáticas
const ACT_TOPE = 83886080;   // 80 MB como máximo por paquete
const ACT_NO_TOCAR = '#^(api/config\.php|api/respaldos/|api/archivos/|acuisuite\.json$)#i';

/* 1.5.96: AcuiSuite tiene su propio repositorio privado (Agroguajira/acuisuite). Para leerlo hace falta un token
   de GitHub de solo lectura, que el dueño pega en Panel › Sistema › Actualizaciones (o en config.php como
   'actualizar_token'). Sin token se sigue usando el repositorio público de antes, para no cortar las actualizaciones. */
const ACT_REPO_NUEVO = 'Agroguajira/acuisuite';
const ACT_REPO_VIEJO = 'Agroguajira/wordpress';
function actToken(): string {
    global $CFG; $t = trim((string)($CFG['actualizar_token'] ?? ''));
    if ($t === '') { try { $t = trim((string)(meta('actToken', '') ?? '')); } catch (Throwable $e) { $t = ''; } }
    return preg_match('/^[A-Za-z0-9_]{20,255}$/', $t) ? $t : '';
}
function actCab(): array { $t = actToken(); return $t !== '' ? ['Authorization: Bearer ' . $t] : []; }
function actRepo(): array {
    global $CFG;
    $repo = preg_replace('#[^A-Za-z0-9_.\-/]#', '', (string)($CFG['actualizar_repo'] ?? (actToken() !== '' ? ACT_REPO_NUEVO : ACT_REPO_VIEJO)));
    $rama = preg_replace('#[^A-Za-z0-9_.\-/]#', '', (string)($CFG['actualizar_rama'] ?? 'main'));
    $raw = (string)($CFG['actualizar_raw'] ?? '');   // solo para pruebas: otra dirección con la misma estructura del repositorio
    return ['raw' => preg_match('#^https?://#', $raw) ? rtrim($raw, '/') . '/' : 'https://raw.githubusercontent.com/' . $repo . '/' . $rama . '/', 'repo' => $repo, 'rama' => $rama];
}
function actRaiz(): string { return dirname(__DIR__); }
function actCarpeta(): string { $d = carpetaRespaldos() . '/actualizacion'; if (!is_dir($d)) @mkdir($d, 0755, true); return $d; }

/* descarga de GitHub; devuelve el contenido o lanza Falla */
function actBaja(string $url, int $tope, ?string $guardar = null, array $cab = []): string {
    if (!function_exists('curl_init')) throw new Falla('A tu hosting le falta la extensión cURL de PHP para buscar actualizaciones.');
    $c = curl_init($url . (str_contains($url, '?') ? '&' : '?') . 't=' . time());
    $fh = $guardar ? fopen($guardar, 'wb') : null;
    $o = [CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4, CURLOPT_TIMEOUT => $guardar ? 240 : 20, CURLOPT_CONNECTTIMEOUT => 8,
          CURLOPT_USERAGENT => 'AcuiSuite/' . AV_VERSION, CURLOPT_HTTPHEADER => array_merge(['Cache-Control: no-cache'], $cab), CURLOPT_NOPROGRESS => false,
          CURLOPT_PROGRESSFUNCTION => fn($r, $t, $n) => $n > $tope ? 1 : 0];
    if ($fh) $o[CURLOPT_FILE] = $fh; else $o[CURLOPT_RETURNTRANSFER] = true;
    curl_setopt_array($c, $o);
    $x = curl_exec($c); $h = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $e = curl_error($c); unset($c);
    if ($fh) fclose($fh);
    if ($x === false || $h !== 200) {
        if ($guardar) @unlink($guardar);
        if ($h === 404) throw new Falla('El archivo no está en el repositorio (código 404).', 404);
        throw new Falla('No se pudo conectar con GitHub' . ($e !== '' ? ' (' . $e . ')' : ($h ? ' (código ' . $h . ')' : '')) . '. Revisa la conexión del servidor.');
    }
    return $guardar ? '' : (string)$x;
}

/* 1.5.95: el mismo archivo por dos caminos (raw.githubusercontent.com y la API de GitHub): si uno falla o
   todavía no tiene el archivo nuevo en su memoria, se usa el otro */
function actBajaVarias(string $ruta, int $tope, ?string $guardar = null): string {
    $R = actRepo(); $A = actCab(); $vias = [[$R['raw'] . $ruta, $A]];
    if (empty($GLOBALS['CFG']['actualizar_raw'])) $vias[] = ['https://api.github.com/repos/' . $R['repo'] . '/contents/' . $ruta . '?ref=' . rawurlencode($R['rama']), array_merge(['Accept: application/vnd.github.raw'], $A)];
    $err = null;
    foreach ($vias as [$url, $cab]) { try { return actBaja($url, $tope, $guardar, $cab); } catch (Falla $e) { if (!$err || $err->getCode() === 404) $err = $e; } }
    throw $err;
}

/* ---------- ¿hay versión nueva? ---------- */
function actGuardado(): array { $j = json_decode((string)(meta('actRemota', '') ?? ''), true); return is_array($j) ? $j : []; }
function actRemota(bool $forzar = false): array {
    $c = actGuardado();
    if (!$forzar && isset($c['t']) && time() - (int)$c['t'] < ACT_CADA) return $c;
    $n = ['t' => time(), 'v' => (string)($c['v'] ?? ''), 'notas' => $c['notas'] ?? [], 'error' => ''];
    try {
        $php = actBajaVarias('acuisuite/api/index.php', 2000000);
        if (!preg_match("/const AV_VERSION = '(\d+\.\d+\.\d+)'/", $php, $m)) throw new Falla('El repositorio no indica la versión de AcuiSuite.');
        $n['v'] = $m[1]; $n['notas'] = [];
        if (version_compare($n['v'], AV_VERSION, '>')) {
            try {
                $L = json_decode(actBajaVarias('acuisuite/novedades.json', 3000000), true);
                foreach (is_array($L) ? $L : [] as $x) {
                    $v = (string)($x['v'] ?? ''); if (!preg_match('/^\d+\.\d+\.\d+$/', $v) || !version_compare($v, AV_VERSION, '>') || version_compare($v, $n['v'], '>')) continue;
                    $n['notas'][] = ['v' => $v, 'fecha' => mb_substr((string)($x['fecha'] ?? ''), 0, 10), 'notas' => array_slice(array_map(fn($t) => mb_substr((string)$t, 0, 240), is_array($x['notas'] ?? null) ? $x['notas'] : []), 0, 10)];
                    if (count($n['notas']) >= 15) break;
                }
            } catch (Throwable $e) {}
        }
    } catch (Throwable $e) { $n['error'] = $e->getMessage(); }
    setMeta('actRemota', (string)json_encode($n, JSON_UNESCAPED_UNICODE));
    return $n;
}
/* versión nueva ya conocida (sin conectarse a GitHub): para el aviso del panel */
function actEstadoGuardado(): string { try { $v = (string)(actGuardado()['v'] ?? ''); return $v !== '' && version_compare($v, AV_VERSION, '>') ? $v : ''; } catch (Throwable $e) { return ''; } }
function actAuto(): bool { return meta('actAuto', '0') === '1'; }
function actEstado(bool $forzar = false): array {
    $c = actRemota($forzar); $nueva = isset($c['v']) && $c['v'] !== '' && version_compare((string)$c['v'], AV_VERSION, '>') ? (string)$c['v'] : '';
    $u = json_decode((string)(meta('actUltima', '') ?? ''), true);
    return ['ok' => true, 'tienes' => AV_VERSION, 'nueva' => $nueva, 'notas' => $nueva ? ($c['notas'] ?? []) : [], 'revisado' => (int)($c['t'] ?? 0),
        'error' => (string)($c['error'] ?? ''), 'auto' => actAuto(), 'antes' => actCopiaInfo(), 'ultima' => is_array($u) ? $u : null,
        'repo' => actRepo()['repo'], 'token' => actToken() !== '', 'tokenCfg' => trim((string)($GLOBALS['CFG']['actualizar_token'] ?? '')) !== '', 'zip' => class_exists('ZipArchive'), 'curl' => function_exists('curl_init')];
}

/* ---------- el paquete ---------- */
function actRutaOk(string $n): bool {
    return $n !== '' && strlen($n) < 200 && !str_contains($n, '..') && !str_contains($n, '\\') && $n[0] !== '/' && preg_match('#^[A-Za-z0-9._\-/ ]+$#', $n) && !preg_match('#(^|/)\.git(/|$)#i', $n);
}
/* revisa el zip por dentro sin instalar nada; devuelve la lista de archivos con su huella */
function actRevisa(string $zip, string $ver): array {
    $no = 'El paquete descargado no es una actualización válida de AcuiSuite. No se instaló nada.';
    if (!class_exists('ZipArchive')) throw new Falla('A tu hosting le falta la extensión Zip de PHP. Sube la actualización completa de AcuiSuite por el administrador de archivos.');
    $z = new ZipArchive(); if ($z->open($zip) !== true) throw new Falla($no);
    try {
        $j = json_decode((string)$z->getFromName('acuisuite.json'), true);
        if (!is_array($j) || ($j['app'] ?? '') !== 'AcuiSuite' || ($j['version'] ?? '') !== $ver || !is_array($j['archivos'] ?? null) || count($j['archivos']) < 10) throw new Falla($no);
        $A = $j['archivos']; $vistos = [];
        for ($i = 0; $i < $z->numFiles; $i++) {
            $n = (string)$z->getNameIndex($i); if ($n === 'acuisuite.json' || str_ends_with($n, '/')) continue;
            if (!isset($A[$n]) || !actRutaOk($n) || preg_match(ACT_NO_TOCAR, $n)) throw new Falla($no);
            $x = $z->getFromIndex($i); if ($x === false || !hash_equals((string)$A[$n], hash('sha256', $x))) throw new Falla('El paquete llegó dañado o incompleto (' . $n . '). No se instaló nada; intenta otra vez.');
            if (str_ends_with($n, '.php')) { try { token_get_all($x, TOKEN_PARSE); } catch (Throwable $e) { throw new Falla('La actualización trae un error (' . $n . '). No se instaló nada.'); } }
            if ($n === 'api/index.php' && !str_contains($x, "const AV_VERSION = '" . $ver . "'")) throw new Falla($no);
            $vistos[$n] = 1;
        }
        if (array_diff_key($A, $vistos) || !isset($vistos['api/index.php'], $vistos['index.html'])) throw new Falla($no);
    } finally { @$z->close(); }
    return $A;
}
function actPaquete(): string { return actCarpeta() . '/paquete.zip'; }
function actDescarga(string $ver, bool $escogida = false): array {
    if (!preg_match('/^\d+\.\d+\.\d+$/', $ver)) throw new Falla('Versión no válida.');
    if ($escogida) {
        if ($ver === AV_VERSION) throw new Falla('Ya tienes instalada la versión ' . $ver . '.');
        $f = actPaquete(); @unlink($f); @set_time_limit(300); actBajaVersion($ver, $f); $A = actRevisa($f, $ver);
        return ['ver' => $ver, 'n' => count($A), 'mb' => round(filesize($f) / 1048576, 1)];
    }
    if (!version_compare($ver, AV_VERSION, '>')) throw new Falla('Ya tienes la versión más reciente.');
    $f = actPaquete(); @unlink($f); @set_time_limit(300);
    try { actBajaVarias('dist/acuisuite-' . $ver . '.zip', ACT_TOPE, $f); }
    catch (Falla $e) {
        /* el aviso era viejo (esa versión ya no está): se vuelve a consultar el repositorio y se baja la última publicada */
        $c = actRemota(true); $v2 = (string)($c['v'] ?? '');
        if ($v2 === '' || $v2 === $ver || !version_compare($v2, AV_VERSION, '>')) throw new Falla('No se pudo descargar la actualización ' . $ver . ' (' . $e->getMessage() . '). Intenta en unos minutos o instala el .zip de la carpeta dist/ del repositorio.');
        $ver = $v2;
        try { actBajaVarias('dist/acuisuite-' . $ver . '.zip', ACT_TOPE, $f); }
        catch (Falla $x) { throw new Falla('No se pudo descargar la actualización ' . $ver . ' (' . $x->getMessage() . '). Intenta en unos minutos o instala el .zip de la carpeta dist/ del repositorio.'); }
    }
    $A = actRevisa($f, $ver);
    return ['ver' => $ver, 'n' => count($A), 'mb' => round(filesize($f) / 1048576, 1)];
}

/* ---------- 1.5.96: versiones publicadas, para volver a una versión o a una fecha escogida ---------- */
function actApi(string $ruta): array {
    $R = actRepo(); $x = actBaja('https://api.github.com/repos/' . $R['repo'] . '/' . $ruta, 3000000, null, array_merge(['Accept: application/vnd.github+json'], actCab()));
    $j = json_decode($x, true); return is_array($j) ? $j : [];
}
function actVersiones(): array {
    $L = [];
    try {
        foreach (actApi('releases?per_page=100') as $r) {
            if (!is_array($r) || !empty($r['draft']) || !preg_match('/^v?(\d+\.\d+\.\d+)$/', (string)($r['tag_name'] ?? ''), $m)) continue;
            $as = null; foreach ((array)($r['assets'] ?? []) as $a) if (($a['name'] ?? '') === 'acuisuite-' . $m[1] . '.zip') $as = $a;
            if ($as) $L[$m[1]] = ['v' => $m[1], 'fecha' => (string)($r['published_at'] ?? $r['created_at'] ?? ''), 'notas' => mb_substr(trim((string)($r['body'] ?? '')), 0, 600), 'asset' => (int)$as['id']];
        }
    } catch (Throwable $e) {}
    try {
        foreach (actApi('contents/dist?ref=' . rawurlencode(actRepo()['rama'])) as $f)
            if (is_array($f) && preg_match('/^acuisuite-(\d+\.\d+\.\d+)\.zip$/', (string)($f['name'] ?? ''), $m) && !isset($L[$m[1]])) $L[$m[1]] = ['v' => $m[1], 'fecha' => '', 'notas' => '', 'asset' => 0];
    } catch (Throwable $e) {}
    uksort($L, fn($a, $b) => version_compare($b, $a));
    return array_values($L);
}
function actBajaVersion(string $ver, string $f): void {
    foreach (actVersiones() as $x) if ($x['v'] === $ver && $x['asset']) {
        $R = actRepo(); actBaja('https://api.github.com/repos/' . $R['repo'] . '/releases/assets/' . $x['asset'], ACT_TOPE, $f, array_merge(['Accept: application/octet-stream'], actCab())); return;
    }
    actBajaVarias('dist/acuisuite-' . $ver . '.zip', ACT_TOPE, $f);
}

/* ---------- instalar y volver atrás ---------- */
function actDestinoOk(string $n): bool {
    global $DIR; $f = actRaiz() . '/' . $n;
    foreach ([$DIR, carpetaRespaldos()] as $p) { $rp = realpath($p); $rd = realpath(dirname($f)); if ($rp && $rd && ($rd === $rp || str_starts_with($rd . '/', $rp . '/'))) return false; }
    return true;
}
function actPon(string $n, string $x): void {
    $f = actRaiz() . '/' . $n; $d = dirname($f);
    if (!is_dir($d) && !@mkdir($d, 0755, true)) throw new Falla('No se pudo crear la carpeta de ' . $n . '. Revisa los permisos de tu hosting.');
    $t = $f . '.nuevo'; if (file_put_contents($t, $x, LOCK_EX) !== strlen($x)) { @unlink($t); throw new Falla('No se pudo escribir ' . $n . '. Revisa el espacio y los permisos de tu hosting.'); }
    @chmod($t, is_file($f) ? (fileperms($f) & 0777) : 0644); if (!rename($t, $f)) { @unlink($t); throw new Falla('No se pudo cambiar ' . $n . '.'); }
    clearstatcache(true, $f); if (str_ends_with($n, '.php') && function_exists('opcache_invalidate')) @opcache_invalidate($f, true);
}
function actCopia(): string { $d = actCarpeta() . '/copia'; if (!is_dir($d)) @mkdir($d, 0755, true); return $d; }
function actBorraCopia(): void { foreach (glob(actCopia() . '/*') ?: [] as $f) @unlink($f); }
function actCopiaInfo(): ?array { $j = json_decode((string)@file_get_contents(actCopia() . '/copia.json'), true); return is_array($j) && !empty($j['version']) ? ['ver' => (string)$j['version'], 'fecha' => (string)($j['fecha'] ?? '')] : null; }
function actVuelve(): string {
    $d = actCopia(); $j = json_decode((string)@file_get_contents("$d/copia.json"), true); if (!is_array($j) || empty($j['archivos'])) throw new Falla('No hay una versión anterior guardada');
    $L = [];
    foreach ($j['archivos'] as $n => $h) {
        if (!actRutaOk((string)$n) || preg_match(ACT_NO_TOCAR, (string)$n)) throw new Falla('La copia guardada no es válida');
        if ($h === '') continue; $x = (string)@file_get_contents("$d/" . str_replace('/', '__', (string)$n)); if (!hash_equals((string)$h, hash('sha256', $x))) throw new Falla('La copia guardada está dañada'); $L[$n] = $x;
    }
    foreach ($L as $n => $x) actPon((string)$n, $x);
    foreach ($j['archivos'] as $n => $h) if ($h === '') @unlink(actRaiz() . '/' . $n);
    return (string)$j['version'];
}
/* ¿responde el servidor con la versión nueva? null = el hosting no deja hacer la prueba */
function actResponde(string $ver): ?bool {
    if (!function_exists('curl_init')) return null;
    $c = curl_init(urlSuite() . 'api/'); curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '{"action":"version"}', CURLOPT_HTTPHEADER => ['Content-Type: text/plain'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
    $x = curl_exec($c); $h = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); unset($c);
    if ($x === false || $h === 0 || ($h >= 300 && $h < 500)) return null;
    $j = json_decode((string)$x, true); if ($h >= 500 || !is_array($j)) return false;
    return ($j['version'] ?? '') === $ver ? true : null;   // opcache viejo: no es una falla de la versión nueva
}
function actInstala(string $ver, array $yo): array {
    $f = actPaquete(); if (!is_file($f)) throw new Falla('Primero hay que descargar la actualización.');
    $A = actRevisa($f, $ver); $ya = AV_VERSION; ignore_user_abort(true); @set_time_limit(300);
    $lk = fopen(actCarpeta() . '/.instalando', 'c'); if (!$lk || !flock($lk, LOCK_EX | LOCK_NB)) throw new Falla('Ya se está instalando una actualización. Espera un momento.');
    try {
        $z = new ZipArchive(); $z->open($f);
        foreach ($A as $n => $h) {
            if (!actDestinoOk((string)$n)) throw new Falla('La actualización quiere cambiar una carpeta de datos (' . $n . '). No se instaló nada.');
            $t = actRaiz() . '/' . $n; $d = dirname($t); while (!is_dir($d)) $d = dirname($d);
            if (!is_writable($d) || (is_file($t) && !is_writable($t))) throw new Falla('El servidor no deja cambiar ' . $n . '. Revisa los permisos. No se instaló nada.');
        }
        /* copia de lo que va a cambiar */
        $d = actCopia(); actBorraCopia();
        $c = ['version' => $ya, 'fecha' => gmdate('c'), 'archivos' => []]; $cambian = [];
        foreach ($A as $n => $h) {
            $t = actRaiz() . '/' . $n;
            if (!is_file($t)) { $c['archivos'][$n] = ''; $cambian[] = $n; continue; }
            $v = (string)file_get_contents($t); $hv = hash('sha256', $v); if (hash_equals($hv, (string)$h)) continue;
            if (file_put_contents("$d/" . str_replace('/', '__', (string)$n), $v) !== strlen($v)) throw new Falla('No se pudo guardar la copia de seguridad. No se instaló nada.');
            $c['archivos'][$n] = $hv; $cambian[] = $n;
        }
        if (!file_put_contents("$d/copia.json", json_encode($c))) throw new Falla('No se pudo guardar la copia de seguridad. No se instaló nada.');
        /* api/index.php al final: así la versión cambia cuando ya está todo lo demás */
        usort($cambian, fn($a, $b) => ($a === 'api/index.php') <=> ($b === 'api/index.php'));
        try { foreach ($cambian as $n) actPon((string)$n, (string)$z->getFromName((string)$n)); }
        catch (Throwable $e) { try { actVuelve(); actBorraCopia(); } catch (Throwable $x) {} throw new Falla($e->getMessage() . ' AcuiSuite sigue en la versión ' . $ya . '.'); }
        finally { @$z->close(); }
        if (actResponde($ver) === false) { actVuelve(); actBorraCopia(); setMeta('actFallo', $ver); throw new Falla('La versión ' . $ver . ' no respondió bien y AcuiSuite volvió a la ' . $ya . '. No perdiste nada.'); }
    } finally { flock($lk, LOCK_UN); fclose($lk); }
    @file_put_contents(actCarpeta() . '/instalada.json', json_encode(['version' => $ver, 'archivos' => $A]));
    @unlink($f);
    setMeta('actUltima', (string)json_encode(['de' => $ya, 'a' => $ver, 'fecha' => gmdate('c'), 'auto' => !empty($yo['auto'])]));
    try { actividad($yo, 1, 'Cambió', 'acuisuite', $ver, ($yo['auto'] ?? false ? 'Actualización automática' : 'Actualizó') . ' de AcuiSuite ' . $ya . ' a la ' . $ver); } catch (Throwable $e) {}
    return ['ok' => true, 'ver' => $ver, 'antes' => $ya, 'n' => count($cambian)];
}


/* ---------- 1.5.96: limpiar archivos que ya no usa AcuiSuite (de versiones viejas) ----------
   Solo mira archivos del programa (carpetas de AcuiSuite) que no están en la versión instalada. Nunca toca
   config.php, las fotos, firmas y PDF (api/archivos), las copias (api/respaldos), los .htaccess ni la app de
   Android que se ofrece hoy. Antes de borrar guarda todo en un .zip, para poder deshacerlo. */
const PURGA_CARPETAS = '#^(acui[a-z]+|comun|fuentes|iconos|panel|descargas|api)/#';
const PURGA_NUNCA = '#(^api/(config[^/]*\.php|archivos/|respaldos/)|(^|/)\.[^/]+$|(^|/)\.[^/]+/|(^|/)error_log$|(^|/)php\.ini$)#i';
function actManifiesto(): array {
    $f = actCarpeta() . '/instalada.json'; $j = json_decode((string)@file_get_contents($f), true);
    if (is_array($j) && ($j['version'] ?? '') === AV_VERSION && is_array($j['archivos'] ?? null)) return $j['archivos'];
    $z = actCarpeta() . '/manifiesto.zip'; @unlink($z); @set_time_limit(300);
    try { actBajaVersion(AV_VERSION, $z); $A = actRevisa($z, AV_VERSION); } finally { @unlink($z); }
    @file_put_contents($f, json_encode(['version' => AV_VERSION, 'archivos' => $A])); return $A;
}
function actPurgaLista(): array {
    $A = actManifiesto(); $raiz = actRaiz(); $L = []; $tot = 0;
    $apk = ''; $j = json_decode((string)@file_get_contents($raiz . '/descargas/app.json'), true); if (is_array($j)) $apk = ltrim((string)($j['apk'] ?? ''), '/');
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY);
    foreach ($it as $f) {
        if (!$f->isFile() || $f->isLink()) continue;
        $n = str_replace('\\', '/', substr($f->getPathname(), strlen($raiz) + 1));
        if (isset($A[$n]) || $n === $apk || !actRutaOk($n) || !preg_match(PURGA_CARPETAS, $n) || preg_match(PURGA_NUNCA, $n) || preg_match(ACT_NO_TOCAR, $n)) continue;
        if (str_starts_with($n, 'api/') && !str_ends_with($n, '.php') && !str_ends_with($n, '.txt')) continue;   // en api/ solo código viejo
        $b = (int)$f->getSize(); $L[] = ['n' => $n, 'b' => $b, 'f' => gmdate('Y-m-d', (int)$f->getMTime())]; $tot += $b;
        if (count($L) >= 3000) break;
    }
    usort($L, fn($a, $b) => strcmp($a['n'], $b['n']));
    return ['ok' => true, 'archivos' => $L, 'total' => $tot, 'deshacer' => actPurgaUltima()];
}
function actPurgaUltima(): ?array { $L = glob(carpetaRespaldos() . '/limpieza-*.zip') ?: []; rsort($L); if (!$L) return null; return ['nombre' => basename($L[0]), 'fecha' => gmdate('c', (int)filemtime($L[0])), 'mb' => round(filesize($L[0]) / 1048576, 1)]; }
function actPurga(array $yo, array $pide): array {
    if (!class_exists('ZipArchive')) throw new Falla('A tu hosting le falta la extensión Zip de PHP.');
    $ok = []; foreach (actPurgaLista()['archivos'] as $x) $ok[$x['n']] = 1;
    $L = array_values(array_filter(array_map('strval', $pide), fn($n) => isset($ok[$n]))); if (!$L) throw new Falla('No hay archivos para limpiar.');
    $raiz = actRaiz(); $zf = carpetaRespaldos() . '/limpieza-' . gmdate('Ymd-His') . '.zip'; $z = new ZipArchive();
    if ($z->open($zf, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new Falla('No se pudo guardar la copia antes de limpiar. No se borró nada.');
    foreach ($L as $n) $z->addFile($raiz . '/' . $n, $n);
    if (!$z->close() || !is_file($zf)) { @unlink($zf); throw new Falla('No se pudo guardar la copia antes de limpiar. No se borró nada.'); }
    $c = new ZipArchive(); if ($c->open($zf) !== true || $c->numFiles !== count($L)) { @unlink($zf); throw new Falla('La copia salió incompleta. No se borró nada.'); } $c->close();
    $b = 0; $no = [];
    foreach ($L as $n) { $f = $raiz . '/' . $n; $s = (int)@filesize($f); if (@unlink($f)) $b += $s; else $no[] = $n; }
    foreach (array_unique(array_map(fn($n) => dirname($raiz . '/' . $n), $L)) as $d) { while (strlen($d) > strlen($raiz) && @rmdir($d)) $d = dirname($d); }   // carpetas que quedaron vacías
    try { actividad($yo, 1, 'Borró', 'acuisuite', 'limpieza', 'Limpió ' . (count($L) - count($no)) . ' archivos sin uso (' . round($b / 1048576, 1) . ' MB). Copia: ' . basename($zf)); } catch (Throwable $e) {}
    return ['ok' => true, 'n' => count($L) - count($no), 'mb' => round($b / 1048576, 1), 'fallaron' => $no, 'copia' => basename($zf)];
}
function actPurgaDeshace(array $yo): array {
    $u = actPurgaUltima(); if (!$u) throw new Falla('No hay una limpieza para deshacer.');
    $zf = carpetaRespaldos() . '/' . $u['nombre']; $z = new ZipArchive(); if ($z->open($zf) !== true) throw new Falla('La copia de la limpieza está dañada.');
    $n = 0;
    try { for ($i = 0; $i < $z->numFiles; $i++) { $k = (string)$z->getNameIndex($i); if (!actRutaOk($k) || preg_match(PURGA_NUNCA, $k) || !preg_match(PURGA_CARPETAS, $k) || is_file(actRaiz() . '/' . $k)) continue; actPon($k, (string)$z->getFromIndex($i)); $n++; } }
    finally { $z->close(); }
    @rename($zf, $zf . '.deshecha');
    try { actividad($yo, 1, 'Cambió', 'acuisuite', 'limpieza', 'Deshizo la limpieza: volvieron ' . $n . ' archivos'); } catch (Throwable $e) {}
    return ['ok' => true, 'n' => $n];
}

/* ---------- en segundo plano, al abrir AcuiSuite ---------- */
function actToca(): bool {
    try { $c = actGuardado(); return !isset($c['t']) || time() - (int)$c['t'] >= ACT_CADA || (actAuto() && ($c['v'] ?? '') !== '' && version_compare((string)$c['v'], AV_VERSION, '>')); } catch (Throwable $e) { return false; }
}
function actSegundoPlano(): void {
    global $P; try { db()->query("SELECT RELEASE_LOCK('acuivisita_{$P}')"); } catch (Throwable $e) {}
    $lk = @fopen(actCarpeta() . '/.revisando', 'c'); if (!$lk || !flock($lk, LOCK_EX | LOCK_NB)) return;
    try {
        $c = actRemota(); $v = (string)($c['v'] ?? '');
        if (!actAuto() || $v === '' || !version_compare($v, AV_VERSION, '>') || meta('actFallo', '') === $v) return;
        [$iv, $it] = array_pad(explode('|', (string)meta('actIntento', '')), 2, '0'); if ($iv === $v && time() - (int)$it < 21600) return;   // si falló, otra vez en 6 horas
        setMeta('actIntento', $v . '|' . time());
        $v = actDescarga($v)['ver']; actInstala($v, ['usuario' => 'admin', 'nombre' => 'Actualización automática', 'auto' => true]);
    } catch (Throwable $e) { error_log('AcuiSuite actualización automática: ' . $e->getMessage()); }
    finally { flock($lk, LOCK_UN); fclose($lk); }
}

/* ---------- Panel › Sistema › Actualizaciones (solo el dueño) ---------- */
function actPanel(array $yo, string $accion, array $r): void {
    soloDueno($yo);
    if ($accion === 'actEstado') out(actEstado());
    if ($accion === 'actBuscar') { setMeta('actFallo', ''); setMeta('actIntento', ''); out(actEstado(true)); }
    if ($accion === 'actAutoSet') { setMeta('actAuto', !empty($r['auto']) ? '1' : '0'); if (!empty($r['auto'])) setMeta('actFallo', ''); out(actEstado()); }
    if ($accion === 'actDescargar') out(['ok' => true] + actDescarga((string)($r['ver'] ?? ''), !empty($r['escogida'])));
    if ($accion === 'actPurgaLista') out(actPurgaLista());
    if ($accion === 'actPurga') out(actPurga($yo, is_array($r['archivos'] ?? null) ? $r['archivos'] : []));
    if ($accion === 'actPurgaDeshace') out(actPurgaDeshace($yo));
    if ($accion === 'actVersiones') out(['ok' => true, 'tienes' => AV_VERSION, 'versiones' => actVersiones(), 'repo' => actRepo()['repo']]);
    if ($accion === 'actToken') {
        $t = trim((string)($r['token'] ?? ''));
        if ($t !== '' && !preg_match('/^[A-Za-z0-9_]{20,255}$/', $t)) throw new Falla('Ese no parece un token de GitHub. Cópialo completo, sin espacios.');
        $antes = (string)(meta('actToken', '') ?? ''); setMeta('actToken', $t);
        if ($t !== '') { try { actBaja('https://raw.githubusercontent.com/' . ACT_REPO_NUEVO . '/main/acuisuite/api/index.php', 2000000, null, ['Authorization: Bearer ' . $t]); }
            catch (Throwable $e) { setMeta('actToken', $antes); throw new Falla('Con ese token no se pudo leer el repositorio ' . ACT_REPO_NUEVO . ' (' . $e->getMessage() . '). Revisa que tenga permiso de lectura de «Contents» en ese repositorio.'); } }
        setMeta('actRemota', ''); try { actividad($yo, 1, 'Cambió', 'acuisuite', 'token', $t !== '' ? 'Conectó las actualizaciones al repositorio ' . ACT_REPO_NUEVO : 'Quitó el token de GitHub de las actualizaciones'); } catch (Throwable $e) {}
        out(actEstado(true));
    }
    if ($accion === 'actInstalar') {
        $v = (string)($r['ver'] ?? ''); $de = AV_VERSION; $o = actInstala($v, $yo);
        /* si escogió una versión anterior, la automática no vuelve a subirla sola hasta que salga otra más nueva */
        if (version_compare($v, $de, '<')) { $c = actGuardado(); setMeta('actFallo', (string)($c['v'] ?? $de)); }
        out($o);
    }
    if ($accion === 'actVolver') {
        $de = AV_VERSION; $v = actVuelve(); actBorraCopia();
        setMeta('actFallo', $de);   // la automática no vuelve a poner la versión que se quitó a mano
        try { actividad($yo, 1, 'Cambió', 'acuisuite', $v, 'Volvió de AcuiSuite ' . $de . ' a la ' . $v); } catch (Throwable $e) {}
        out(['ok' => true, 'ver' => $v]);
    }
    out(['ok' => false, 'error' => 'Acción desconocida']);
}
