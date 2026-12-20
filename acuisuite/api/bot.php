<?php
/*
 * AcuiSuite · AcuiBoot: preguntas, respuestas y registro (1.5.90)
 * Las preguntas están en preguntas.txt. Lo que el dueño cambia en el Panel se guarda aparte (meta «chatFaq») y tiene prioridad.
 * Escoger preguntas no avisa a nadie: solo queda en el registro. El aviso sale cuando piden un asesor.
 */
declare(strict_types=1);

function faqBase(): array {
    static $T = null; if ($T !== null) return $T; $T = []; $q = null; $cierra = function () use (&$T, &$q) { if ($q) { $q['r'] = trim($q['r']); $T[count($T) - 1]['q'][] = $q; $q = null; } };
    foreach (preg_split('/\r\n|\n|\r/', (string)@file_get_contents(__DIR__ . '/preguntas.txt')) as $l) {
        if (preg_match('/^# (.+)$/u', $l, $m)) { $cierra(); $c = array_map('trim', explode('|', $m[1])); $T[] = ['id' => $c[0], 't' => $c[1] ?? $c[0], 'i' => $c[2] ?? '', 'g' => $c[3] ?? 'suite', 'q' => []]; }
        elseif (preg_match('/^\? (.+)$/u', $l, $m)) { $cierra(); $c = array_map('trim', explode('|', $m[1])); $q = ['id' => $c[0], 'p' => $c[1] ?? '', 'k' => $c[2] ?? '', 'g' => $c[3] ?? $T[count($T) - 1]['g'], 'r' => '']; }
        elseif ($q) $q['r'] .= $l . "\n";
    }
    $cierra(); return $T;
}
/* temas con los cambios del dueño: {e:{id:{p,r,off}}, n:[{id,t,p,r,k}]} */
function faqCambios(): array { $g = json_decode((string)meta('chatFaq', '{}'), true) ?: []; return ['e' => is_array($g['e'] ?? null) ? $g['e'] : [], 'n' => is_array($g['n'] ?? null) ? $g['n'] : []]; }
function faqTemas(bool $ocultas = false): array {
    $g = faqCambios(); $T = faqBase();
    foreach ($T as &$t) {
        $L = []; foreach ($t['q'] as $q) { $e = $g['e'][$q['id']] ?? null; if ($e) { foreach (['p', 'r'] as $k) if (trim((string)($e[$k] ?? '')) !== '') $q[$k] = (string)$e[$k]; $q['off'] = !empty($e['off']); $q['mod'] = true; } if ($ocultas || empty($q['off'])) $L[] = $q; }
        foreach ($g['n'] as $n) if (($n['t'] ?? '') === $t['id'] && ($ocultas || empty($n['off']))) $L[] = ['id' => (string)$n['id'], 'p' => (string)$n['p'], 'r' => (string)$n['r'], 'k' => (string)($n['k'] ?? ''), 'g' => $t['g'], 'nueva' => true, 'off' => !empty($n['off'])];
        $t['q'] = $L;
    }
    unset($t); return $T;
}
/* programas de la familia: fish = AcuiSoft Fish, suite = AcuiSuite, ambos = sale en los dos, guia = «Ayúdame a escoger» */
const PROGRAMAS = ['fish' => '🐠 AcuiSoft Fish', 'suite' => '🐟 AcuiSuite'];
function progDe(array $r): string { $g = (string)($r['prog'] ?? ''); return isset(PROGRAMAS[$g]) ? $g : ''; }
/* precios: un renglón por plan, «Plan | 1 mes | 6 meses | 1 año» (vacío si no hay esa duración) */
function tarifas(array $A): array {
    $L = []; foreach (preg_split('/\r\n|\n|\r/', (string)$A['tarifas']) as $x) { $c = array_map('trim', explode('|', $x)); if ($c[0] === '') continue; $v = []; foreach ([2 => [6, '6 meses'], 3 => [12, '1 año']] as /* 1.5.106: ya no hay plan de 1 mes (la columna se ignora) */ $i => [$m, $n]) { $p = (int)preg_replace('/\D/', '', $c[$i] ?? ''); if ($p > 0) $v[] = [$m, $n, $p]; } $L[$c[0]] = $v; }
    return $L;
}
function planEmoji(string $n): string { $n = chatLimpia($n); return str_contains($n, 'estandar') ? '🐟' : (str_contains($n, 'premium') ? '🐠' : (str_contains($n, 'profesional') ? '👨‍🔬' : '💳')); }
/* quiere comprar: se le muestran los planes; al escoger uno, entra un asesor */
function chatQuiereComprar(string $q): bool { return (bool)preg_match('/ (comprar|compro|comprarlo|adquirir|contratar|suscribirme|quiero el plan|me quedo con|activen el plan|pagar el plan|renovar mi plan) /', chatLlano($q)) && !preg_match('/^ (como|donde|cuando|puedo|que|cual) /', chatLlano($q)); }
function chatVars(string $t, array $A): string {
    $t = str_replace('Acuisoft', 'AcuiSoft', $t);
    if (!str_contains($t, '{')) return $t;
    $pesos = fn(int $n) => '$ ' . number_format($n, 0, ',', '.'); $L = tarifas($A); $uno = fn(array $v) => implode("\n", array_map(fn($x) => ['1 mes' => '🗓️', '6 meses' => '📆', '1 año' => '⭐'][$x[1]] . " {$x[1]}: **" . $pesos($x[2]) . '**', $v));
    $t = preg_replace_callback('/\{tarifa:([^}]+)\}/u', fn($m) => isset($L[trim($m[1])]) && $L[trim($m[1])] ? $uno($L[trim($m[1])]) : 'Pregúntale el precio a un asesor.', $t);
    $todas = implode("\n", array_map(fn($n, $v) => planEmoji($n) . " **Plan $n**\n" . $uno($v), array_keys($L), $L));
    $mes = implode("\n", array_filter(array_map(function ($n, $v) use ($pesos) { $u = array_values(array_filter($v, fn($x) => $x[0] === 12)); return $u ? planEmoji($n) . " **$n:** " . $pesos((int)round($u[0][2] / 12, -2)) . ' al mes, aproximadamente' : ''; }, array_keys($L), $L)));
    return str_replace(['{tarifas}', '{planes}', '{porMes}'], [$todas, $todas, $mes], $t);
}
function faqUna(string $id): ?array { foreach (faqTemas() as $t) foreach ($t['q'] as $q) if ($q['id'] === $id) return $q + ['t' => $t['id'], 'tn' => $t['t']]; return null; }
/* ---------- buscador: compara lo que escribió la persona con las preguntas y sus palabras clave ---------- */
function faqRaiz(string $w): string { if ($w === 'acuisoft' || $w === 'acuisuite') return $w; if (strlen($w) > 4) $w = (string)preg_replace('/(es|s)$/', '', $w); return strlen($w) > 5 ? substr($w, 0, 5) : $w; }
function faqPalabras(string $t): array {
    static $no = null; $no ??= array_flip(explode(' ', 'a al algo ante como con cual cuales de del desde donde el ella en era es esa ese eso esta este esto estan estoy fue ha hay he la las le les lo los me mi mis muy ni nos o para pero por porque pues que quien se ser si sin sobre son soy su sus te tengo tiene tienen tu tus un una unas uno unos y ya yo hola buenas buenos dias tardes noches quiero quisiera necesito puedo puede saber favor gracias dime'));
    $t = (string)preg_replace(['/ (hago|haces|hace|hacen|haria) /', '/ se me (borro|borraron|perdio|elimino) /', '/ acui ?fish /', '/ acui (soft|suite) /'], [' hacer ', ' recuperar $1 por error ', ' acuisoft fish ', ' acui$1 '], chatLlano($t));
    return array_values(array_unique(array_map('faqRaiz', array_filter(explode(' ', trim($t)), fn($w) => $w !== '' && !isset($no[$w]) && strlen($w) > 1 && !preg_match('/^\d{3,}$/', $w)))));
}
/* devuelve [[pregunta, puntaje 0..1], …] de mejor a peor */
function faqBusca(string $tx, int $max = 4, string $prog = ''): array {
    // si la persona nombra uno de los programas, manda eso; si no, el que escogió en el menú
    $ll = chatLlano($tx); $su = (bool)preg_match('/ (acui ?suite|suite) /', $ll); $fi = (bool)preg_match('/ (acui ?fish|acuisoft|fish) /', $ll); if ($su xor $fi) $prog = $su ? 'suite' : 'fish';
    static $I = null, $df = [], $n = 0;
    if ($I === null) { $I = []; foreach (faqTemas() as $t) if ($t['g'] !== 'guia') foreach ($t['q'] as $q) { $a = array_flip(faqPalabras($q['p'] . ' ' . $q['k'])); $I[] = [$q + ['t' => $t['id']], $a, array_flip(faqPalabras($t['t'])), array_flip(faqPalabras($q['p']))]; foreach ($a as $w => $_) $df[$w] = ($df[$w] ?? 0) + 1; $n++; } }
    $W = faqPalabras($tx); if (!$W) return [];
    $idf = fn($w) => log(1 + $n / (($df[$w] ?? 0) + .5)); $tot = 0.0; foreach ($W as $w) $tot += $idf((string)$w); $L = [];
    foreach ($I as [$q, $a, $b, $c]) { $s = 0.0; foreach ($W as $w) { $w = (string)$w; if (isset($a[$w])) $s += $idf($w) * (isset($c[$w]) ? 1.08 : 1); elseif (isset($b[$w])) $s += $idf($w) * .5; } $s /= $tot; $hit = 0; foreach ($W as $w) if (isset($c[$w])) $hit++; if ($c) $s += .12 * $hit / count($c); if ($prog !== '' && $q['g'] !== 'ambos' && $q['g'] !== $prog) $s *= .7; if ($s > .3) $L[] = [$q, $s]; }
    usort($L, fn($x, $y) => $y[1] <=> $x[1]); return array_slice($L, 0, $max);
}
function chatPidePersona(string $q): bool { $q = chatLlano($q); return (bool)preg_match('/ (hablar|comuni\w+|contactar|llamar|llamen|llamenme|llamame|atiend\w+|pasame|paseme) .*(persona|asesor|alguien|humano|agente|ustedes|vendedor)/', $q) || (bool)preg_match('/^ (un |una )?(asesor|asesora|persona|humano|agente|vendedor)( por favor)? $| (llamenme|llamame|que me llamen) /', $q); }

/* ---------- lo que hace el visitante con el bot. Devuelve null si el mensaje es para una persona ---------- */
/* 1.5.96: AcuiBoot solo responde sobre AcuiSoft Fish y AcuiSuite */
const BOT_FUERA = "🤖 Solo puedo ayudarte con temas de **AcuiSoft Fish** y **AcuiSuite**: qué hace cada programa, sus herramientas, cómo se usan, los planes y cómo comprarlos.\n🔎 Escoge un tema, escribe tu pregunta sobre los programas o habla con un asesor.";
function botDelTema(string $tx): bool {
    return (bool)preg_match('/ (acui\w*|suite|fish|soft\w*|program\w*|aplicac\w*|app|plan\w*|precio\w*|cuest\w*|vale|pag\w*|compr\w*|suscrip\w*|demo|prueba|gratis|licencia|usuario\w*|contrase\w*|clave|cuenta\w*|entrar|ingres\w*|instal\w*|celular|computador\w*|tablet\w*|android|internet|nube|copia\w*|respaldo\w*|manual|ayuda|asesor\w*|soporte|pez|peces|pescado\w*|estanque\w*|geomembrana|granja\w*|finca\w*|cultivo\w*|tilapia\w*|cachama\w*|basa|trucha|camaron\w*|agua|monitoreo|parametro\w*|oxigeno|ph|amonio|nitrito\w*|nitrato\w*|alcalinidad|temperatura|presupuesto\w*|proyecc\w*|visita\w*|informe\w*|reporte\w*|pdf|excel|feed|alimento\w*|concentrado\w*|formula\w*|volumen|siembra\w*|cosecha\w*|biometria\w*|alevino\w*|mortalidad|costo\w*|herramienta\w*|funcion\w*|sirve|tecnico\w*|piscicultura|acuicultura|acuicola\w*|piscicola\w*|chorizo) /', chatLlano($tx));
}
function botAtiende(array $r, array $A, callable $abre): ?array {
    global $P; $tipo = (string)($r['tipo'] ?? ''); if (!$A['bot'] || $tipo === 'asesor') return null;
    $prog = progDe($r); $guarda = function (array $p) use ($prog) { global $P; db()->prepare("UPDATE {$P}prospectos SET prog=IF(CHAR_LENGTH(?)=0,prog,?), ultimo=?, visto=?, escribe=0, atiendeU=IF(estado='cerrado','',atiendeU), atiende=IF(estado='cerrado','',atiende), estado=IF(estado='cerrado','bot',estado) WHERE id=?")->execute([$prog, $prog, ahora(), time(), $p['id']]); };
    if ($tipo === 'prog') { $p = $abre('bot'); $a = chatPon((int)$p['id'], 'v', 'g:' . ($prog ?: 'guia'), $prog ? PROGRAMAS[$prog] : '🤔 Ayúdame a escoger'); $guarda($p); return ['llave' => chatLlave((int)$p['id']), 'id' => $a, 'bot' => true]; }
    // los datos que deja al empezar, antes de preguntar
    if ($tipo === 'datos') {
        $no = chatTx($r['nombre'] ?? '', 80); $co = strtolower(chatTx($r['correo'] ?? '', 120)); $ci = chatTx($r['ciudad'] ?? '', 80); if (mb_strlen($no) < 2) throw new Falla('Escribe tu nombre'); if ($co === '' || !correoValido($co)) throw new Falla('Revisa tu correo');
        $p = $abre('bot'); $id = (int)$p['id']; db()->prepare("UPDATE {$P}prospectos SET nombre=?, correo=?, ciudad=IF(CHAR_LENGTH(?)=0,ciudad,?), acepta=? WHERE id=?")->execute([$no, $co, $ci, $ci, !empty($r['acepta']) ? 1 : 0, $id]);
        $a = chatPon($id, 'v', 'd:', '👤 ' . $no . ' · ' . $co . ($ci !== '' ? ' · ' . $ci : '')); $guarda($p); return ['llave' => chatLlave($id), 'id' => $a, 'bot' => true];
    }
    if ($tipo === 'preg') {
        $q = faqUna((string)($r['preg'] ?? '')); if (!$q) throw new Falla('Esa pregunta ya no está'); $p = $abre('bot'); $id = (int)$p['id'];
        $a = chatPon($id, 'v', 'p:' . $q['id'], $q['p']); $b = chatPon($id, 'b', 'bot', chatVars($q['r'], $A)); $guarda($p);
        return ['llave' => chatLlave($id), 'id' => $a, 'bid' => $b, 'bot' => true];
    }
    if ($tipo === 'util') {
        $q = faqUna((string)($r['preg'] ?? '')); if (!$q || empty($r['llave'])) return ['bot' => true]; $p = $abre('bot'); $si = !empty($r['si']);
        $a = chatPon((int)$p['id'], 'v', 'u:' . ($si ? 1 : 0) . ':' . $q['id'], $si ? '👍 Me sirvió' : '👎 No me sirvió'); $guarda($p); return ['id' => $a, 'bot' => true];
    }
    // texto escrito: si ya pidió un asesor, va para la persona; si no, contesta el bot
    $tx = chatTx($r['texto'] ?? '', 1500); if ($tx === '') return null;
    if (!empty($r['llave'])) { $p0 = chatDeLlave($r); if (in_array($p0['estado'], ['nuevo', 'atendido'], true)) return null; }
    if (chatPidePersona($tx)) return ['bot' => true, 'persona' => true];   // primero se le pregunta el nombre; el aviso sale después
    if (chatQuiereComprar($tx)) { $p = $abre('bot'); $id = (int)$p['id']; $a = chatPon($id, 'v', 't:2', $tx); $b = chatPon($id, 'b', 'bot', $re = '🛒 ¡Excelente decisión! ¿Qué plan quieres?'); $guarda($p); return ['llave' => chatLlave($id), 'id' => $a, 'bid' => $b, 'bot' => true, 'r' => $re, 'compra' => true]; }
    $hola = (bool)preg_match('/^ (hola|buenas|buenos|buen|dia|dias|tardes|noches|que|tal|como|estan|esta|saludos| )+ $/', chatLlano($tx)); $L = $hola ? [] : faqBusca($tx, 4, $prog);
    $di = $L && ($L[0][1] >= .78 || ($L[0][1] >= .6 && $L[0][1] - ($L[1][1] ?? 0) >= .12));
    // sin programa escogido y con respuesta parecida en los dos: se le muestran ambas para que escoja
    if ($di && $prog === '' && $L[0][0]['g'] !== 'ambos') foreach (array_slice($L, 1) as $o) if ($o[0]['g'] !== 'ambos' && $o[0]['g'] !== $L[0][0]['g'] && $L[0][1] - $o[1] < .3) { $di = false; break; }
    $L = array_values(array_filter($L, fn($x) => $x[1] >= ($di ? .55 : .42)));
    // 1.5.96: si no pregunta por los programas, se le dice que solo atiende esos temas (regla del dueño)
    if (!$hola && !$di && !botDelTema($tx)) $L = [];
    $re = $hola ? '👋 ¡Hola! Escoge un tema o escribe tu pregunta.' : ($di ? chatVars($L[0][0]['r'], $A) : ($L ? '🔎 Encontré esto. ¿Es alguna de estas?' : BOT_FUERA));
    $p = $abre('bot'); $id = (int)$p['id']; $a = chatPon($id, 'v', $hola ? '' : ($di ? 't:1:' . $L[0][0]['id'] : ($L ? 't:2' : 't:0')), $tx); $b = chatPon($id, 'b', 'bot', $re); $guarda($p);
    return ['llave' => chatLlave($id), 'id' => $a, 'bid' => $b, 'bot' => true, 'r' => $re, 'preg' => $di ? $L[0][0]['id'] : '', 'sug' => array_map(fn($x) => $x[0]['id'], $di ? array_slice($L, 1, 3) : $L), 'hola' => $hola];
}
/* últimos errores del chat: en la base de datos y, si ella es la que falla, en un archivo */
function falloChat(string $accion, string $det): void {
    $L = fallosChat(); array_unshift($L, [gmdate('Y-m-d H:i:s'), $accion, $det]); $j = (string)json_encode(array_slice($L, 0, 15), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    try { setMeta('chatFallos', $j); return; } catch (Throwable $e) {}
    global $DIR; try { if (is_dir((string)$DIR)) @file_put_contents($DIR . '/.chatfallos', $j); } catch (Throwable $e) {}
}
function fallosChat(): array { global $DIR; $j = ''; try { $j = (string)(meta('chatFallos', '') ?? ''); } catch (Throwable $e) {} if ($j === '' && is_file($DIR . '/.chatfallos')) $j = (string)@file_get_contents($DIR . '/.chatfallos'); $L = json_decode($j, true); return is_array($L) ? $L : []; }
/* lo último que consultó, para que el asesor llegue enterado */
function botResumen(int $id): string { global $P; try { $s = db()->prepare("SELECT texto FROM {$P}chatmsj WHERE pid=? AND de='v' AND (quien LIKE 'p:%' OR quien LIKE 't:%') ORDER BY id DESC LIMIT 3"); $s->execute([$id]); return implode(' · ', array_reverse($s->fetchAll(PDO::FETCH_COLUMN))); } catch (Throwable $e) { falloChat('resumen', $e->getMessage()); return ''; } }

/* ---------- Panel: registro de interacciones y edición de las respuestas ---------- */
function botPanel(array $yo, string $accion, array $r): void {
    global $P; soloDueno($yo);
    if ($accion === 'botFallosQuitar') { setMeta('chatFallos', '[]'); global $DIR; @unlink($DIR . '/.chatfallos'); out(['ok' => true]); }
    if ($accion === 'botFaq') { $B = []; foreach (faqBase() as $t) foreach ($t['q'] as $q) $B[$q['id']] = ['p' => $q['p'], 'r' => $q['r']]; out(['ok' => true, 'T' => faqTemas(true), 'base' => $B]); }
    if ($accion === 'botFaqSet') {
        $g = faqCambios(); $id = (string)($r['id'] ?? ''); $p = chatTx($r['p'] ?? '', 160); $x = trim(mb_substr(str_replace("\r", '', (string)($r['r'] ?? '')), 0, 2500)); $base = null; foreach (faqBase() as $t) foreach ($t['q'] as $q) if ($q['id'] === $id) $base = $q;
        if (!empty($r['quitar'])) { unset($g['e'][$id]); $g['n'] = array_values(array_filter($g['n'], fn($n) => $n['id'] !== $id)); }
        else {
            if ($p === '' || $x === '') throw new Falla('Escribe la pregunta y la respuesta'); $off = !empty($r['off']);
            if ($base) { if ($p === $base['p'] && $x === $base['r'] && !$off) unset($g['e'][$id]); else $g['e'][$id] = ['p' => $p === $base['p'] ? '' : $p, 'r' => $x === $base['r'] ? '' : $x, 'off' => $off]; }
            else {
                $t = (string)($r['t'] ?? ''); if (!in_array($t, array_column(faqBase(), 'id'), true)) throw new Falla('Escoge el tema'); $n = ['t' => $t, 'p' => $p, 'r' => $x, 'k' => chatTx($r['k'] ?? '', 200), 'off' => $off]; $hay = false;
                foreach ($g['n'] as &$v) if ($v['id'] === $id && $id !== '') { $v = ['id' => $id] + $n; $hay = true; } unset($v);
                if (!$hay) { if (count($g['n']) >= 200) throw new Falla('Ya hay 200 preguntas propias'); $g['n'][] = ['id' => 'x' . bin2hex(random_bytes(5))] + $n; }
            }
        }
        setMeta('chatFaq', (string)json_encode($g, JSON_UNESCAPED_UNICODE)); actividad($yo, 1, 'Cambió', 'cuenta', 'faq' . time(), 'Respuestas de AcuiBoot'); out(['ok' => true, 'T' => faqTemas(true)]);
    }
    $dias = (int)($r['dias'] ?? 30); $des = $dias > 0 ? gmdate('Y-m-d H:i:s', time() - $dias * 86400) : '2000-01-01 00:00:00'; $tit = []; foreach (faqTemas(true) as $t) foreach ($t['q'] as $q) $tit[$q['id']] = [$q['p'], (in_array($t['g'], ['fish', 'suite'], true) ? mb_substr(PROGRAMAS[$t['g']], 2) . ' · ' : '') . $t['t']];
    if ($accion === 'botRegistroHoja') {
        $s = db()->prepare("SELECT m.creado,m.de,m.quien,m.texto,p.id,p.nombre,p.correo,p.ciudad,p.sitio,p.cuenta,p.prog,p.pais,p.region,p.lugar,p.ipv FROM {$P}chatmsj m JOIN {$P}prospectos p ON p.id=m.pid WHERE m.creado>=? ORDER BY m.pid DESC, m.id LIMIT 30000"); $s->execute([$des]); $L = [];
        foreach ($s as $m) { $q = (string)$m['quien']; $ti = $m['de'] === 'n' ? 'Nota del equipo' : ($m['de'] === 'e' ? 'Respuesta del equipo' : ($m['de'] === 'b' ? 'AcuiBoot' : (str_starts_with($q, 'p:') ? 'Escogió una pregunta' : (str_starts_with($q, 'u:') || str_starts_with($q, 'c:') ? 'Opinión' : (str_starts_with($q, 'd:') ? 'Dejó sus datos' : (str_starts_with($q, 'g:') ? 'Escogió el programa' : (str_starts_with($q, 't:0') ? 'Escribió, sin respuesta' : (str_starts_with($q, 't:') ? 'Escribió' : ($q === 'asesor' ? 'Pidió un asesor' : 'Mensaje'))))))))); $L[] = [$m['creado'], (int)$m['id'], $m['nombre'], $m['correo'], $m['ciudad'], $m['cuenta'], $m['sitio'], $ti, str_starts_with($q, 'p:') ? ($tit[substr($q, 2)][1] ?? '') : '', $m['texto'], isset(PROGRAMAS[$m['prog']]) ? mb_substr(PROGRAMAS[$m['prog']], 2) : '', $m['pais'], geoTexto($m), $m['ipv']]; }
        out(['ok' => true, 'L' => $L]);
    }
    // botRegistro: cada parte se calcula aparte. Si una falla, las demás igual se ven y la causa sale arriba
    $mal1 = []; $haz = function (string $q, $si, callable $f) use (&$mal1) { try { return $f(); } catch (Throwable $e) { $mal1[] = $q . ': ' . mb_substr($e->getMessage(), 0, 220); return $si; } };
    $todo = function (string $sql, array $v): array { $s = db()->prepare($sql); $s->execute($v); return $s->fetchAll(PDO::FETCH_ASSOC); }; $M = "{$P}chatmsj"; $Q = "{$P}prospectos";
    // se leen los mensajes del período y se cuentan aquí, sin pedirle agrupaciones a la base de datos
    $V = $haz('mensajes', [], fn() => $todo("SELECT pid, quien, texto, creado FROM $M WHERE de='v' AND creado>=? ORDER BY id DESC LIMIT 60000", [$des]));
    $pg = []; $conv = $ases = $cu = $te = $ma = $sn = $np = $ut = []; $preg = $si = $no = 0;
    foreach ($V as $m) {
        $q = (string)$m['quien']; $pid = (int)$m['pid']; $tx = (string)$m['texto']; $conv[$pid] = 1; $f = '';
        if ($q === 'asesor') $ases[$pid] = 1;
        elseif (str_starts_with($q, 'u:1:')) $si++;
        elseif (str_starts_with($q, 'u:0:')) { $no++; $ma[substr($q, 4)] = ($ma[substr($q, 4)] ?? 0) + 1; }
        elseif (str_starts_with($q, 'p:') || str_starts_with($q, 't:')) {
            $preg++; $np[$pid] = ($np[$pid] ?? 0) + 1; $f = str_starts_with($q, 'p:') ? substr($q, 2) : (str_starts_with($q, 't:1:') ? substr($q, 4) : '');
            if ($q === 't:0') { $k = 't' . mb_strtolower($tx); $sn[$k] = [$tx, ($sn[$k][1] ?? 0) + 1, $sn[$k][2] ?? (string)$m['creado']]; }
            if ($f !== '' && isset($tit[$f])) { $cu['k' . $f] = ($cu['k' . $f] ?? 0) + 1; $te[$tit[$f][1]] = ($te[$tit[$f][1]] ?? 0) + 1; }
        }
        if (!str_starts_with($q, 'u:') && !str_starts_with($q, 'c:') && !str_starts_with($q, 'd:') && !isset($ut[$pid])) $ut[$pid] = $tx;
    }
    arsort($cu); arsort($te); arsort($ma); uasort($sn, fn($a, $b) => $b[1] <=> $a[1]); $top = $mal = [];
    foreach (array_slice($cu, 0, 12, true) as $k => $n) { $f = substr((string)$k, 1); $top[] = [$tit[$f][0], $tit[$f][1], $n, $f]; }
    foreach (array_slice($ma, 0, 8, true) as $f => $n) if (isset($tit[$f])) $mal[] = [$tit[$f][0], $tit[$f][1], $n, (string)$f];
    $por = 15; $pag = max(1, (int)($r['pag'] ?? 1)); $b = trim(chatLlano((string)($r['q'] ?? '')));
    $C = $haz('conversaciones', [], fn() => $todo("SELECT id, nombre, correo, ciudad, sitio, cuenta, estado, ultimo, prog, pais, region, lugar FROM $Q WHERE ultimo>=? ORDER BY ultimo DESC LIMIT 5000", [$des]));
    foreach ($C as $p) if (isset(PROGRAMAS[$p['prog']])) $pg[$p['prog']] = ($pg[$p['prog']] ?? 0) + 1; arsort($pg); $si2 = []; foreach ($C as $p) $si2[(string)$p['sitio']] = ($si2[(string)$p['sitio']] ?? 0) + 1; arsort($si2);
    if ($b !== '') { $tp = []; foreach ($V as $m) if (str_contains(chatLlano((string)$m['texto']), $b)) $tp[(int)$m['pid']] = 1; $C = array_values(array_filter($C, fn($p) => isset($tp[(int)$p['id']]) || str_contains(chatLlano($p['nombre'] . ' ' . $p['correo'] . ' ' . $p['ciudad'] . ' ' . $p['lugar'] . ' ' . $p['region'] . ' ' . $p['cuenta']), $b))); }
    out(['ok' => true, 'R' => ['conv' => count($conv), 'preg' => $preg, 'ases' => count($ases), 'si' => $si, 'no' => $no], 'prog' => array_map(fn($k, $n) => [PROGRAMAS[$k], $n], array_keys($pg), array_values($pg)), 'sitios' => array_map(fn($k, $n) => [$k, $n], array_keys($si2), array_values($si2)), 'top' => $top, 'temas' => array_map(fn($k, $n) => [$k, $n], array_keys($te), array_values($te)), 'sin' => array_slice(array_values($sn), 0, 15), 'mal' => $mal, 'tot' => count($C), 'por' => $por, 'fallos' => array_merge(array_map(fn($x) => ['', 'registro', $x], $mal1), array_slice(fallosChat(), 0, 5)),
        'L' => array_map(fn($p) => ['id' => (int)$p['id'], 'nombre' => (string)$p['nombre'], 'correo' => (string)$p['correo'], 'ciudad' => (string)$p['ciudad'], 'sitio' => (string)$p['sitio'], 'cuenta' => (string)$p['cuenta'], 'pais' => (string)$p['pais'], 'lugar' => geoTexto($p), 'prog' => PROGRAMAS[$p['prog']] ?? '', 'estado' => (string)$p['estado'], 'ultimo' => (string)$p['ultimo'], 'np' => $np[(int)$p['id']] ?? 0, 'ases' => isset($ases[(int)$p['id']]), 'ut' => $ut[(int)$p['id']] ?? ''], array_slice($C, ($pag - 1) * $por, $por))]);
}
