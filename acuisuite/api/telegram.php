<?php
/*
 * AcuiSuite · contestar los chats de AcuiBoot desde Telegram.
 * El bot lo crea el dueño con @BotFather y pega su token en Panel › AcuiBoot › Ajustes › Telegram. Cada asesor conecta su Telegram con un enlace de un solo uso.
 * No se pide ni se guarda ningún número de teléfono, y el cliente nunca ve quién contesta por aquí. No hace falta editar este archivo.
 */
declare(strict_types=1);

function tgBot(): array { $b = json_decode((string)meta('tgBot', '{}'), true); return is_array($b) && !empty($b['token']) ? $b : []; }
function tgGente(): array { $g = json_decode((string)meta('tgGente', '{}'), true); return is_array($g) ? $g : []; }
function tgGuarda(array $g): void { setMeta('tgGente', (string)json_encode((object)$g, JSON_UNESCAPED_UNICODE)); }
function tgTabla(): void { global $P; static $ya = false; if ($ya) return; $ya = true; if (meta('tgTabla', '') === '2') return; db()->exec("CREATE TABLE IF NOT EXISTS {$P}tgmsj (chat BIGINT NOT NULL, msg BIGINT NOT NULL, pid INT NOT NULL DEFAULT 0, creado DATETIME NOT NULL, PRIMARY KEY (chat, msg), KEY creado (creado)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); if (!isset(columnas(db(), $P . 'tgmsj')['k'])) db()->exec("ALTER TABLE {$P}tgmsj ADD COLUMN k CHAR(1) NOT NULL DEFAULT ''"); setMeta('tgTabla', '2'); }
/* llama a Telegram. El token nunca sale en los errores */
function tgPide(string $que, array $d = [], string $token = '', int $max = 8): array {
    global $CFG; $token = $token !== '' ? $token : (string)(tgBot()['token'] ?? ''); if ($token === '') return ['ok' => false, 'description' => 'sin bot'];
    if (!function_exists('curl_init')) return ['ok' => false, 'description' => 'A tu hosting le falta la extensión cURL de PHP'];
    $c = curl_init(rtrim((string)($CFG['telegram_api'] ?? 'https://api.telegram.org'), '/') . '/bot' . $token . '/' . $que);
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $max, CURLOPT_CONNECTTIMEOUT => 5]);
    $x = curl_exec($c); unset($c); $j = is_string($x) ? json_decode($x, true) : null; return is_array($j) ? $j : ['ok' => false, 'description' => 'Telegram no respondió'];
}
function tgH(string $t): string { return (string)preg_replace('/\*\*([^*\n]+)\*\*/', '<b>$1</b>', htmlspecialchars($t, ENT_NOQUOTES, 'UTF-8')); }
/* envía un mensaje a un asesor y recuerda de qué cliente es, para saber a quién va si lo responde */
function tgDi(int $chat, string $html, int $pid = 0, array $bot = [], string $k = ''): void {
    global $P; $d = ['chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true]]; if ($bot) $d['reply_markup'] = ['inline_keyboard' => $bot];
    $r = tgPide('sendMessage', $d); if (!$pid || empty($r['ok'])) return; $m = (int)$r['result']['message_id']; db()->prepare("INSERT IGNORE INTO {$P}tgmsj (chat,msg,pid,k,creado) VALUES (?,?,?,?,?)")->execute([$chat, $m, $pid, $k, ahora()]);
    if ($k === 'b') tgSinBotones($chat, $pid, $m);
}
/* los botones de un cliente quedan solo en su último mensaje: los de antes se quitan (k = 'b' es un mensaje con botones del chat) */
function tgSinBotones(int $chat, int $pid, int $menos): void {
    global $P; $s = db()->prepare("SELECT msg FROM {$P}tgmsj WHERE chat=? AND pid=? AND k='b' AND msg<>? ORDER BY msg DESC LIMIT 5"); $s->execute([$chat, $pid, $menos]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $v) tgPide('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => (int)$v, 'reply_markup' => ['inline_keyboard' => []]], '', 5);
    db()->prepare("UPDATE {$P}tgmsj SET k='' WHERE chat=? AND pid=? AND k='b' AND msg<>?")->execute([$chat, $pid, $menos]);
}
/* alguien atendió, pasó o terminó el chat en AcuiSuite o en otro Telegram: los botones que ya se enviaron muestran cómo quedó */
function tgAlDia(int $pid): void {
    global $P; if (!tgBot()) return; tgTabla(); $s = db()->prepare("SELECT chat, MAX(msg) m FROM {$P}tgmsj WHERE pid=? AND k='b' GROUP BY chat"); $s->execute([$pid]); $F = $s->fetchAll(); if (!$F) return;
    $p = chatPro($pid); $Q = []; foreach (tgGente() as $u => $g) if (!empty($g['chat']) && in_array((string)$u, chatEquipo(), true)) $Q[(int)$g['chat']] = (string)$u;
    foreach ($F as $f) { $u = $Q[(int)$f['chat']] ?? ''; $b = $u === '' ? [] : tgEstado($p, $u, $pid); tgPide('editMessageReplyMarkup', ['chat_id' => (int)$f['chat'], 'message_id' => (int)$f['m'], 'reply_markup' => ['inline_keyboard' => $b]], '', 5); }
}
function tgEstado(?array $p, string $u, int $pid): array {
    $s = in_array($u, chatSupers(), true); if (!$p) return [[tgB('🗑️ Conversación borrada', 'n')]]; if ($p['estado'] === 'bloqueado') return [[tgB('🚫 Bloqueado', "s:$pid")]];
    if (!in_array($p['estado'], ['nuevo', 'atendido'], true)) return array_merge([[tgB('✅ Conversación terminada', "s:$pid")]], $s ? [[tgB('✍️ Escribirle', "c:$pid")]] : []);
    if ($p['estado'] === 'nuevo' || $p['atiendeU'] === '') return array_merge(tgSugiere($p, $u), tgBotones($p, $u)); $mio = $p['atiendeU'] === $u;
    return array_merge([[tgB($mio ? '✓ Lo atiendes tú' : '👤 Lo atiende ' . tgCorta($p['atiende'], 30), "s:$pid")]], $mio ? tgSugiere($p, $u) : [], tgBotones($p, $u));
}
/* pide que escriban algo: k dice qué es («q» pregunta al equipo, «r» respuesta a quien preguntó) */
function tgForza(int $chat, string $html, int $pid, string $k, string $pista): void { global $P; $r = tgPide('sendMessage', ['chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'reply_markup' => ['force_reply' => true, 'input_field_placeholder' => $pista]]); if (!empty($r['ok'])) db()->prepare("INSERT IGNORE INTO {$P}tgmsj (chat,msg,pid,k,creado) VALUES (?,?,?,?,?)")->execute([$chat, (int)$r['result']['message_id'], $pid, $k, ahora()]); }
function tgB(string $t, string $d): array { return ['text' => $t, 'callback_data' => $d]; }
function tgNom(array $p): string { return $p['nombre'] !== '' ? (string)$p['nombre'] : 'Visitante ' . $p['id']; }
function tgBotones(array $p, string $u): array {
    $id = (int)$p['id']; $s = in_array($u, chatSupers(), true); $f = [tgB('⚡ Respuestas listas', "r:$id")]; $f2 = array_merge($s ? [] : [tgB('❓ Preguntar', "k:$id")], [tgB('↪️ Pasar', "w:$id"), tgB('✅ Terminar', "t:$id")]); $otro = $p['estado'] === 'atendido' && !in_array($p['atiendeU'], ['', $u], true);
    return $otro ? ($s ? [[tgB('🙋 Atenderlo yo', "p:$id")]] : []) : ($p['estado'] === 'nuevo' ? [[tgB('🙋 Atender', "a:$id")], $f, $f2] : [$f, $f2]);
}
/* el asesor dueño de ese Telegram, si todavía es del equipo */
function tgAsesor(int $chat): ?array { foreach (tgGente() as $u => $g) if ((int)($g['chat'] ?? 0) === $chat && in_array((string)$u, chatEquipo(), true)) { if ($u === 'admin') return admin(); $x = usuario((string)$u); if ($x && $x['activo']) return pub($x); } return null; }
/* en qué cliente va cada asesor: act = al que le está respondiendo, ult = el último que le escribió */
function tgVa(string $u, ?array $n = null): array { $k = 'tgVa:' . substr(hash('sha256', $u), 0, 24); $v = json_decode((string)meta($k, '{}'), true); $v = (is_array($v) ? $v : []) + ['act' => 0, 'ult' => 0, 't' => 0, 'tx' => '', 'con' => 0]; if ($n !== null) { $v = array_merge($v, $n); setMeta($k, (string)json_encode($v, JSON_UNESCAPED_UNICODE)); } return $v; }

/* ---------- preguntas del asesor de ventas al equipo ---------- */
function tgConsulta(array $p, string $quien, string $tx, array $a): void {
    if (!tgBot()) return; tgTabla(); $G = tgGente(); $id = (int)$p['id']; $M = array_slice(array_values(array_filter(chatMsjs($id, 0, true), fn($x) => $x['de'] === 'v' && !preg_match('/^(d:|g:|u:|c:)/', (string)$x['q']))), -3); $c = ''; foreach ($M as $x) $c .= "\n👤 " . tgH(tgCorta($x['x'], 300));
    foreach ($a as $u) if (!empty($G[$u]['chat'])) { tgVa($u, ['con' => $id, 'act' => 0]); tgDi((int)$G[$u]['chat'], '❓ <b>' . tgH($quien) . '</b> pregunta sobre <b>' . tgH(tgNom($p)) . "</b>\n\n<b>" . tgH($tx) . '</b>' . ($c !== '' ? "\n\n<i>Lo que escribió el cliente:</i>" . $c : '') . "\n\n<i>Desliza este mensaje para responderle. El cliente no lo ve.</i>", $id, [[tgB('✍️ Responder a ' . mb_substr($quien, 0, 24), "z:$id")], [tgB('💬 Ver el chat', "f:$id"), tgB('🙋 Atenderlo yo', "p:$id")]], 'r'); }
}
function tgRespuesta(array $p, string $quien, string $tx, string $a, int $mi): void { $G = tgGente(); if (!tgBot() || empty($G[$a]['chat'])) return; tgTabla(); $id = (int)$p['id']; tgVa($a, ['act' => $id, 'ult' => $id, 't' => time()]); tgDi((int)$G[$a]['chat'], '💡 <b>' . tgH($quien) . '</b> te respondió sobre <b>' . tgH(tgNom($p)) . "</b>\n\n" . tgH($tx) . "\n\n<i>El cliente todavía no lo ha visto.</i>", $id, [[tgB('📤 Enviar así al cliente', "y:$id:$mi")], [tgB('❓ Preguntar otra cosa', "k:$id")]]); }
function tgPasado(array $p, string $quien, string $mot, array $q): void {
    if (!tgBot()) return; tgTabla(); $G = tgGente(); $id = (int)$p['id']; $M = array_slice(array_filter(chatMsjs($id, 0, true), fn($x) => in_array($x['de'], ['v', 'e'], true)), -5); $c = ''; foreach ($M as $x) $c .= "\n" . ($x['de'] === 'v' ? '👤 ' : '➡️ ') . tgH(tgCorta($x['x'], 250));
    foreach ($q as $u) if (!empty($G[$u]['chat'])) { if ($p['atiendeU'] === $u) tgVa($u, ['act' => $id, 'ult' => $id, 't' => time()]); tgDi((int)$G[$u]['chat'], '↪️ <b>' . tgH($quien) . '</b> te pasó el chat de <b>' . tgH(tgNom($p)) . '</b>' . ($mot !== '' ? "\n\n<b>Motivo:</b> " . tgH($mot) : '') . "\n" . $c, $id, array_merge(tgSugiere($p, $u), tgBotones($p, $u)), 'b'); }
}

/* ---------- lo que escribe el cliente llega a Telegram ---------- */
function tgCliente(array $p, string $tx, int $vez = 1): void {
    if (!tgBot()) return; $G = tgGente(); if (!$G) return; tgTabla();
    $q = $p['estado'] === 'atendido' && $p['atiendeU'] !== '' && $vez === 1 ? [$p['atiendeU']] : chatEquipo(); $id = (int)$p['id'];
    foreach ($q as $u) {
        if (empty($G[$u]['chat']) || !chatVe($p, (string)$u) || ($p['verU'] === $u && time() - (int)$p['verT'] < 6)) continue;   // lo está viendo en AcuiSuite en este momento
        $cab = $vez > 1 ? '⏰ <b>' . tgH(tgNom($p)) . '</b> sigue esperando' : ($p['estado'] === 'nuevo' ? '🙋 <b>' . tgH(tgNom($p)) . '</b>' . ($p['ciudad'] !== '' ? ' · ' . tgH($p['ciudad']) : '') . "\n<i>" . tgH((isset(PROGRAMAS[$p['prog'] ?? '']) ? PROGRAMAS[$p['prog']] . ' · ' : '') . 'desde ' . $p['sitio']) . '</i>' : '💬 <b>' . tgH(tgNom($p)) . '</b>');
        tgVa((string)$u, ['ult' => $id]); tgDi((int)$G[$u]['chat'], $cab . "\n\n" . tgH(mb_substr($tx, 0, 3000)), $id, array_merge(tgSugiere($p, (string)$u), tgBotones($p, (string)$u)), 'b');
    }
}
function tgAviso(array $p, string $html, string $menos = '', bool $soloMio = false): void { if (!tgBot()) return; foreach (tgGente() as $u => $g) if ($u !== $menos && !empty($g['chat']) && in_array((string)$u, chatEquipo(), true) && (!$soloMio || $p['atiendeU'] === $u)) tgDi((int)$g['chat'], $html, (int)$p['id']); }

/* ---------- registro desde Telegram: resumen, interesados, buscar y sin respuesta ---------- */
const TG_MENU = [['chats', 'Ver los chats abiertos'], ['resumen', 'Cómo va el chat: hoy, 7 o 30 días'], ['interesados', 'Los últimos que escribieron'], ['buscar', 'Buscar por nombre, correo, ciudad o palabra'], ['sinrespuesta', 'Lo que AcuiBoot no supo contestar'], ['informe', 'Informe del día a las 6 p. m.'], ['ayuda', 'Cómo se usa']];
function tgMenu(): void { $v = md5((string)json_encode(TG_MENU)); if (meta('tgMenu', '') === $v) return; setMeta('tgMenu', $v); tgPide('setMyCommands', ['commands' => array_map(fn($x) => ['command' => $x[0], 'description' => $x[1]], TG_MENU)]); }
/* el día empieza a medianoche de Colombia; atras = 1 es ayer */
function tgDesde(int $dias, int $atras = 0): string { return gmdate('Y-m-d H:i:s', intdiv(time() - 5 * 3600, 86400) * 86400 + 5 * 3600 - ($dias - 1 + $atras) * 86400); }
function tgHace(string $f): string { $s = max(0, time() - (int)strtotime($f . ' UTC')); return $s < 60 ? 'ahora' : ($s < 3600 ? 'hace ' . intdiv($s, 60) . ' min' : ($s < 86400 ? 'hace ' . intdiv($s, 3600) . ' h' : gmdate('d/m/Y', (int)strtotime($f . ' UTC') - 5 * 3600))); }
function tgDato(string $des, string $has = ''): array {
    global $P; $s = db()->prepare("SELECT pid, de, quien, texto FROM {$P}chatmsj WHERE creado>=? AND creado<? ORDER BY id DESC LIMIT 60000"); $s->execute([$des, $has !== '' ? $has : '2100-01-01']); $C = $A = $E = $Q = $N = []; $o = [0, 0, 0, 0];
    foreach ($s as $m) { $p = (int)$m['pid']; $q = (string)$m['quien']; if ($m['de'] === 'e') { $E[$p] = 1; continue; } if ($m['de'] !== 'v') continue; $C[$p] = 1; if ($q === 'asesor') $A[$p] = 1; elseif (str_starts_with($q, 'p:')) { $k = 'k' . $m['texto']; $Q[$k] = ($Q[$k] ?? 0) + 1; } elseif ($q === 't:0') $N[mb_strtolower((string)$m['texto'])] = 1; elseif (preg_match('/^c:([123])$/', $q, $x)) $o[(int)$x[1]]++; }
    $G = $L = []; $co = 0; foreach (array_chunk(array_keys($C), 500) as $ids) foreach (db()->query("SELECT * FROM {$P}prospectos WHERE id IN (" . implode(',', array_map('intval', $ids)) . ')') as $p) { if ($p['correo'] !== '') $co++; if (isset(PROGRAMAS[$p['prog']])) $G[PROGRAMAS[$p['prog']]] = ($G[PROGRAMAS[$p['prog']]] ?? 0) + 1; $g = geoDe($p); if ($g['l'] !== '') { $k = $g['l'] . ($g['c'] !== '' && $g['c'] !== 'CO' ? ' (' . $g['c'] . ')' : ''); $L[$k] = ($L[$k] ?? 0) + 1; } }
    arsort($Q); arsort($G); arsort($L); return ['conv' => count($C), 'ases' => count($A), 'resp' => count(array_intersect_key($E, $C)), 'correo' => $co, 'prog' => $G, 'lug' => array_slice($L, 0, 5, true), 'preg' => array_slice($Q, 0, 3, true), 'sin' => count($N), 'op' => $o];
}
function tgEsperan(): int { global $P; return (int)db()->query("SELECT COUNT(*) FROM {$P}prospectos WHERE espera>0 AND estado IN ('nuevo','atendido')")->fetchColumn(); }
function tgResumenTx(string $tit, array $d): string {
    $li = fn(array $L) => implode(' · ', array_map(fn($k, $n) => tgH((string)$k) . ' <b>' . $n . '</b>', array_keys($L), array_values($L)));
    $t = '📊 <b>' . $tit . "</b>\n"; if (!$d['conv']) $t .= "\nNo hubo conversaciones.\n";
    else {
        $t .= "\n💬 Conversaciones: <b>{$d['conv']}</b>\n🙋 Pidieron asesor: <b>{$d['ases']}</b>\n✅ Les contestaron: <b>{$d['resp']}</b>\n📧 Dejaron correo: <b>{$d['correo']}</b>\n";
        if ($d['prog']) $t .= "\n<b>Programa:</b> " . $li($d['prog']) . "\n"; if ($d['lug']) $t .= '<b>Lugar:</b> ' . $li($d['lug']) . "\n";
        if ($d['preg']) { $t .= "\n<b>Lo más preguntado</b>\n"; foreach ($d['preg'] as $k => $n) $t .= '• ' . tgH(mb_substr((string)$k, 1, 120)) . " <b>$n</b>\n"; }
        if (array_sum($d['op'])) $t .= "\n<b>Atención:</b> 😊 {$d['op'][3]} · 😐 {$d['op'][2]} · 😕 {$d['op'][1]}\n"; if ($d['sin']) $t .= "🤔 Sin respuesta: <b>{$d['sin']}</b> · /sinrespuesta\n";
    }
    $e = tgEsperan(); return $t . "\n" . ($e ? '⏰ <b>' . $e . ($e === 1 ? '</b> cliente espera respuesta' : '</b> clientes esperan respuesta') . ' · /chats' : '👍 Nadie está esperando respuesta');
}
function tgResumen(int $chat, int $dias, int $msg = 0): void {
    $dias = in_array($dias, [1, 7, 30], true) ? $dias : 1; $T = [1 => 'Hoy', 7 => 'Últimos 7 días', 30 => 'Últimos 30 días']; $b = [[]]; foreach ([1 => 'Hoy', 7 => '7 días', 30 => '30 días'] as $n => $t) $b[0][] = tgB(($n === $dias ? '• ' : '') . $t, "m:$n"); $b[] = [tgB('👥 Ver interesados', 'i:1')]; $tx = tgResumenTx($T[$dias], tgDato(tgDesde($dias)));
    if ($msg) tgPide('editMessageText', ['chat_id' => $chat, 'message_id' => $msg, 'text' => $tx, 'parse_mode' => 'HTML', 'reply_markup' => ['inline_keyboard' => $b]]); else tgDi($chat, $tx, 0, $b);
}
/* una línea por persona, sin el correo: ese solo sale al abrir la ficha */
function tgFilas(array $L, int $des = 0): array {
    global $P; $t = ''; $b = []; $u = db()->prepare("SELECT texto FROM {$P}chatmsj WHERE pid=? AND de='v' AND quien NOT LIKE 'd:%' AND quien NOT LIKE 'g:%' AND quien NOT LIKE 'u:%' AND quien NOT LIKE 'c:%' ORDER BY id DESC LIMIT 1");
    foreach ($L as $i => $p) { $g = geoDe($p); $u->execute([$p['id']]); $q = (string)$u->fetchColumn(); $n = $des + $i + 1; $t .= "\n<b>$n. " . tgH(tgNom($p)) . '</b>' . ($p['estado'] === 'nuevo' ? ' 🔴' : '') . "\n" . tgH(implode(' · ', array_filter([$g['l'], PROGRAMAS[$p['prog']] ?? '', tgHace((string)$p['ultimo'])]))) . ($q !== '' ? "\n<i>" . tgH(tgCorta($q, 110)) . '</i>' : '') . "\n"; $b[] = tgB($n . '. ' . mb_substr(tgNom($p), 0, 22), 'f:' . $p['id']); }
    return [$t, array_chunk($b, 2)];
}
function tgInteresados(int $chat, int $pag): void {
    global $P; $pag = max(1, min(50, $pag)); $de = ($pag - 1) * 8; $L = db()->query("SELECT * FROM {$P}prospectos WHERE estado<>'bloqueado' ORDER BY ultimo DESC LIMIT $de,9")->fetchAll(); if (!$L) { tgDi($chat, $pag > 1 ? 'No hay más.' : 'Aún no hay conversaciones.'); return; }
    $mas = count($L) > 8; [$t, $b] = tgFilas(array_slice($L, 0, 8), $de); if ($mas) $b[] = [tgB('Ver más ›', 'i:' . ($pag + 1))]; tgDi($chat, '👥 <b>Últimos interesados</b>' . "\n" . $t, 0, $b);
}
function tgBusca(int $chat, string $q): void {
    global $P; $q = trim(mb_substr($q, 0, 80)); if (mb_strlen($q) < 2) { tgDi($chat, 'Escribe al menos 2 letras. Ejemplo: <b>/buscar Riohacha</b>'); return; } $k = '%' . addcslashes($q, '%_\\') . '%';
    $s = db()->prepare("SELECT * FROM {$P}prospectos p WHERE nombre LIKE ? OR correo LIKE ? OR ciudad LIKE ? OR lugar LIKE ? OR region LIKE ? OR cuenta LIKE ? OR EXISTS (SELECT 1 FROM {$P}chatmsj m WHERE m.pid=p.id AND m.de<>'b' AND m.texto LIKE ?) ORDER BY ultimo DESC LIMIT 9"); $s->execute([$k, $k, $k, $k, $k, $k, $k]); $L = $s->fetchAll();
    if (!$L) { tgDi($chat, '🔎 No encontré nada con «' . tgH($q) . '».'); return; } $mas = count($L) > 8; [$t, $b] = tgFilas(array_slice($L, 0, 8)); tgDi($chat, '🔎 <b>Resultados de «' . tgH($q) . "»</b>\n" . $t . ($mas ? "\nHay más. Escribe algo más preciso, o búscalo en AcuiSuite › Registro." : ''), 0, $b);
}
function tgPregunta(int $chat): void { global $P; $r = tgPide('sendMessage', ['chat_id' => $chat, 'text' => '🔎 ¿Qué quieres buscar? Responde este mensaje con un nombre, un correo, una ciudad o una palabra.', 'reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Ej.: Riohacha']]); if (!empty($r['ok'])) db()->prepare("INSERT IGNORE INTO {$P}tgmsj (chat,msg,pid,creado) VALUES (?,?,-1,?)")->execute([$chat, (int)$r['result']['message_id'], ahora()]); }
function tgFicha(int $chat, array $p, string $u): void {
    $E = ['bot' => 'Solo habló con AcuiBoot', 'nuevo' => 'Espera un asesor', 'atendido' => 'Lo atiende ' . $p['atiende'], 'cerrado' => 'Conversación terminada', 'bloqueado' => 'Bloqueado']; $id = (int)$p['id'];
    $t = '👤 <b>' . tgH(tgNom($p)) . "</b>\n" . tgH(implode("\n", array_filter([$p['correo'] !== '' ? '📧 ' . $p['correo'] . ((int)$p['acepta'] ? ' · acepta recordatorios' : '') : '📧 No dejó correo', $p['ciudad'] !== '' ? '🏠 ' . $p['ciudad'] : '', $p['pais'] !== '' ? '📍 Conexión: ' . implode(', ', array_filter([geoTexto($p), $p['pais']])) : '', PROGRAMAS[$p['prog']] ?? '', '🌐 ' . $p['sitio'], $p['cuenta'] !== '' ? '🔑 ' . $p['cuenta'] : '', '🕐 ' . tgHace((string)$p['ultimo']) . ' · ' . ($E[$p['estado']] ?? '')]))) . "\n";
    $M = array_values(array_filter(chatMsjs($id, 0, true), fn($x) => !str_starts_with((string)($x['q'] ?? ''), 'd:'))); $c = ''; foreach (array_slice($M, -12) as $x) $c .= "\n" . ($x['de'] === 'v' ? '👤 ' : ($x['de'] === 'e' ? '➡️ ' : ($x['de'] === 'n' ? '📝 ' : '🤖 '))) . tgH(tgCorta($x['x'], $x['de'] === 'b' ? 120 : 260));
    $n = count($M); $b = in_array($p['estado'], ['nuevo', 'atendido'], true) ? tgBotones($p, $u) : ($p['estado'] === 'bloqueado' ? [] : [[tgB('✍️ Escribirle', "c:$id")]]); tgDi($chat, $t . ($n > 12 ? "\n<i>Los últimos 12 de $n mensajes</i>" : '') . $c, $id, $b, 'b');
}
function tgSinRespuesta(int $chat): void {
    global $P; $s = db()->prepare("SELECT texto, creado FROM {$P}chatmsj WHERE de='v' AND quien='t:0' AND creado>=? ORDER BY id DESC LIMIT 1000"); $s->execute([tgDesde(30)]); $L = []; foreach ($s as $m) { $k = 'k' . mb_strtolower(trim((string)$m['texto'])); $L[$k] = [(string)$m['texto'], ($L[$k][1] ?? 0) + 1]; } uasort($L, fn($a, $b) => $b[1] <=> $a[1]);
    if (!$L) { tgDi($chat, '👏 En los últimos 30 días AcuiBoot supo contestar todo.'); return; } $t = "🤔 <b>Sin respuesta</b> (últimos 30 días)\n"; foreach (array_slice($L, 0, 15) as [$x, $n]) $t .= "\n• " . tgH(tgCorta($x, 160)) . ($n > 1 ? " <b>$n</b>" : ''); tgDi($chat, $t . "\n\nPara ponerles respuesta: AcuiSuite › Panel › AcuiBoot › Registro.");
}
/* informe del día: sale con el primer movimiento después de las 6 p. m.; si no hubo, en la mañana con lo de ayer. Sin conversaciones no se envía */
function tgInformeDia(): string { $c = time() - 5 * 3600; $h = (int)gmdate('G', $c); return $h >= 18 ? gmdate('Y-m-d', $c) : ($h >= 7 && $h < 12 ? gmdate('Y-m-d', $c - 86400) : ''); }
function tgInformeToca(): bool { try { if (!tgBot() || !array_filter(tgGente(), fn($g) => !empty($g['chat']) && ($g['inf'] ?? 1))) return false; $d = tgInformeDia(); return $d !== '' && (string)meta('tgInforme', '') < $d; } catch (Throwable $e) { return false; } }
function tgInforme(): void {
    if (!tgInformeToca()) return; tgTabla(); $d = tgInformeDia(); $nada = (string)meta('tgInforme', '') === ''; setMeta('tgInforme', $d); $hoy = $d === gmdate('Y-m-d', time() - 5 * 3600); if ($nada && !$hoy) return;   // recién instalado: empieza con el de esta tarde
    $x = $hoy ? tgDato(tgDesde(1)) : tgDato(tgDesde(1, 1), tgDesde(1)); if (!$x['conv']) return; $t = tgResumenTx($hoy ? 'Informe de hoy' : 'Informe de ayer', $x); foreach (tgGente() as $u => $g) if (!empty($g['chat']) && ($g['inf'] ?? 1) && in_array((string)$u, chatSupers(), true)) tgDi((int)$g['chat'], $t, 0, [[tgB('👥 Ver interesados', 'i:1')]]);
}

/* al subir una versión nueva de AcuiSuite, el bot les avisa una vez a los dueños (al asesor de ventas no) con lo que trae */
function tgNovedadToca(): bool { try { return tgBot() && (string)meta('tgVersion', '') !== AV_VERSION && array_filter(tgGente(), fn($g) => !empty($g['chat'])); } catch (Throwable $e) { return false; } }
function tgNovedad(): void {
    if (!tgNovedadToca()) return; $J = json_decode((string)@file_get_contents(dirname(__DIR__) . '/novedades.json'), true); if (!is_array($J) || ($J[0]['v'] ?? '') !== AV_VERSION) return;   // todavía se está subiendo
    setMeta('tgVersion', AV_VERSION); $t = '🚀 <b>AcuiSuite ' . AV_VERSION . "</b> quedó instalada.\n"; foreach (array_slice($J[0]['detalle'] ?? [], 0, 8) as $x) $t .= "\n• " . tgH((string)($x['x'] ?? ''));
    foreach (tgGente() as $u => $g) if (!empty($g['chat']) && in_array((string)$u, chatSupers(), true)) tgDi((int)$g['chat'], $t);
}

/* ---------- lo que hace el asesor en Telegram ---------- */
function tgListas(array $p, string $u): array {
    $A = chatAjustes(); $L = []; foreach (chatMejores(chatUltima(chatMsjs((int)$p['id'], 0, true)), $p, $u) as $x) $L[$x['r']] = ['t' => '✓ ' . $x['t'], 'r' => $x['r']];
    foreach (array_merge(chatLineas(chatMio($u)['rapidas'], 'mia'), chatLineas((string)$A['rapidas'])) as $x) { $r = chatArma($x['r'], $p, $A); if ($r !== '' && !isset($L[$r])) $L[$r] = ['t' => ($x['de'] === 'mia' ? '⭐ ' : '') . $x['t'], 'r' => $r]; }
    return array_values($L);
}
function tgHuella(string $r): string { return substr(md5($r), 0, 10); }
/* la respuesta de un botón, aunque el cliente ya haya escrito otra cosa */
function tgDeHuella(array $p, string $u, string $k): ?array {
    foreach (tgListas($p, $u) as $x) if (tgHuella($x['r']) === $k) return $x; $A = chatAjustes();
    foreach (faqTemas() as $t) foreach ($t['q'] as $q) { $r = chatVars($q['r'], $A); if (tgHuella($r) === $k) return ['t' => $q['p'], 'r' => $r]; } return null;
}
/* la mejor respuesta para lo último que preguntó: primero se ve completa y después se envía */
function tgSugiere(array $p, string $u): array { $s = chatMejores(chatUltima(chatMsjs((int)$p['id'], 0, true)), $p, $u, 1, .45); return $s ? [[tgB('💡 ' . tgCorta($s[0]['t'], 52), 'v:' . $p['id'] . ':' . tgHuella($s[0]['r']))]] : []; }
/* corta sin partir palabras */
function tgCorta(string $t, int $n): string { $t = str_replace('**', '', $t); if (mb_strlen($t) <= $n) return $t; $c = mb_substr($t, 0, $n); $k = preg_replace('/\s+\S*$/u', '', $c); return rtrim((string)($k !== '' && mb_strlen((string)$k) > $n * .5 ? $k : $c), " \n.,:;·-") . '…'; }
function tgAbiertos(string $u = ''): array { global $P; return db()->query("SELECT * FROM {$P}prospectos WHERE estado IN ('nuevo','atendido')" . ($u === '' || in_array($u, chatSupers(), true) ? '' : ' AND atiendeU IN (\'\',' . db()->quote($u) . ')') . " ORDER BY espera>0 DESC, ultimo DESC LIMIT 12")->fetchAll(); }
function tgElige(int $chat, string $u, string $html, string $acc): void {
    $L = tgAbiertos($u); if (!$L) { tgDi($chat, '😊 No hay chats abiertos en este momento.'); return; }
    tgDi($chat, $html, 0, array_map(fn($p) => [tgB(($p['estado'] === 'nuevo' ? '🔴 ' : (time() - (int)$p['visto'] < 12 ? '🟢 ' : '⚪ ')) . mb_substr(tgNom($p), 0, 30) . ($p['estado'] === 'atendido' && !in_array($p['atiendeU'], ['', $u], true) ? ' · ' . mb_substr($p['atiende'], 0, 16) : ''), $acc . ':' . $p['id'])], $L));
}
function tgEnvia(int $chat, array $yo, int $pid, string $tx, bool $mano = false): void {
    $u = (string)$yo['usuario']; $p = chatPro($pid); if (!$p) { tgDi($chat, 'Esa conversación ya no existe.'); return; }
    if ($p['estado'] === 'bloqueado') { tgDi($chat, '🚫 Esa persona está bloqueada.'); return; }
    try { $r = chatEscribe($p, $u, chatNomEquipo($yo), chatTx($tx, 3000)); } catch (Falla $e) { tgDi($chat, tgH($e->getMessage()), $pid, tgBotones($p, $u), 'b'); return; }
    if ($mano && (mb_strlen($tx) < 25 || in_array($tx, array_column(tgListas($p, $u), 'r'), true))) $mano = false;
    tgVa($u, ['act' => $pid, 'ult' => $pid, 't' => time(), 'tx' => '']); $fuera = time() - (int)$p['visto'] > 25;
    tgDi($chat, '✓ Enviado a <b>' . tgH(tgNom($p)) . '</b>' . ($r['correo'] === 'si' ? '. Ya no estaba en la página: le llegó a su correo.' : ($fuera ? '. Ya no está en la página; lo verá si vuelve.' : '')), $pid, $mano ? [[tgB('💾 Guardar como respuesta rápida', "g:$pid:" . $r['id'])]] : []); if ($r['toma']) chatTomado($p, $u, chatNomEquipo($yo));
}
function tgTexto(int $chat, array $yo, array $m): void {
    global $P; $u = (string)$yo['usuario']; $tx = trim((string)($m['text'] ?? ''));
    if ($tx === '') { tgDi($chat, '📝 Por ahora solo puedo enviar texto. Escríbelo y le llega al cliente.'); return; }
    if (preg_match('#^/(start|chats|ayuda|help|resumen|registro|interesados|buscar|sinrespuesta|informe)\b(?:@\w+)?\s*(.*)$#is', $tx, $k)) {
        $o = strtolower($k[1]);
        if (esVentas($yo) && !in_array($o, ['start', 'chats', 'ayuda', 'help'], true)) { tgDi($chat, 'Esa opción es de los super usuarios. Usa /chats o /ayuda.'); return; }
        if ($o === 'resumen' || $o === 'registro') { tgResumen($chat, preg_match('/^(7|30)/', $k[2], $n) ? (int)$n[1] : 1); return; } if ($o === 'interesados') { tgInteresados($chat, 1); return; } if ($o === 'sinrespuesta') { tgSinRespuesta($chat); return; }
        if ($o === 'buscar') { if (trim($k[2]) === '') tgPregunta($chat); else tgBusca($chat, $k[2]); return; }
        if ($o === 'informe') { $si = (tgGente()[$u]['inf'] ?? 1) ? 1 : 0; tgDi($chat, '🕕 <b>Informe del día</b>: ' . ($si ? 'encendido' : 'apagado') . ".\n\nA las 6 p. m. te llega cuántos escribieron, qué preguntaron y quién espera. Los días sin conversaciones no llega.", 0, [[tgB($si ? 'Apagar' : 'Encender', 'h:' . ($si ? 2 : 1))]]); return; }
        if (esVentas($yo) && $o !== 'start' && $o !== 'chats') { tgDi($chat, "<b>Cómo contestar</b>\n\n• Toca <b>Atender</b> y escribe, o desliza el mensaje del cliente para responderlo.\n• <b>💡</b>: la mejor respuesta para lo que preguntó. La lees completa antes de enviarla.\n• <b>⚡ Respuestas listas</b>: un toque y se envía. Las tuyas salen con ⭐.\n• <b>❓ Preguntar</b>: si no sabes algo, le preguntas al equipo. El cliente no lo ve.\n• <b>↪️ Pasar</b>: le entregas el chat a otra persona.\n• <b>/chats</b>: ver los chats abiertos y cambiar de cliente."); return; }
        if (in_array($o, ['ayuda', 'help'], true)) tgDi($chat, "<b>Cómo contestar</b>\n\n• Desliza el mensaje del cliente para <b>responderlo</b>, o toca <b>Atender</b> y escribe.\n• <b>💡</b>: la mejor respuesta para lo que preguntó. La lees completa antes de enviarla.\n• <b>⚡ Respuestas listas</b>: un toque y se envía. Las tuyas salen con ⭐.\n• <b>/chats</b>: ver los chats abiertos y cambiar de cliente.\n\n<b>Registro</b>\n\n• <b>/resumen</b>: cómo va el chat hoy, en 7 o en 30 días.\n• <b>/interesados</b>: los últimos que escribieron, con sus datos.\n• <b>/buscar</b> Riohacha: por nombre, correo, ciudad o palabra.\n• <b>/sinrespuesta</b>: lo que AcuiBoot no supo contestar.\n• <b>/informe</b>: encender o apagar el informe de las 6 p. m.\n\nEl cliente solo ve «" . tgH((string)chatAjustes()['firma']) . '».');
        else tgElige($chat, $u, '💬 <b>Chats abiertos</b>. Toca uno para contestarlo.', 'c'); return;
    }
    if ($tx[0] === '/') { tgDi($chat, 'No conozco esa orden. Mira todas en /ayuda.'); return; }
    if (!empty($m['reply_to_message']['message_id'])) { $s = db()->prepare("SELECT pid, k FROM {$P}tgmsj WHERE chat=? AND msg=?"); $s->execute([$chat, (int)$m['reply_to_message']['message_id']]); $f = $s->fetch() ?: ['pid' => 0, 'k' => '']; $pid = (int)$f['pid'];
        if ($f['k'] === 'r' || $f['k'] === 'q') { tgInterno($chat, $yo, $pid, $tx, $f['k']); return; }
        if ($f['k'] === 's') { tgGuardaRapida($chat, $u, $pid, $tx); return; }
        if ($pid === -1) {   // pidió buscar, pero después escribió un cliente: puede ser para él. No adivina
            $s = db()->prepare("SELECT pid FROM {$P}tgmsj WHERE chat=? AND msg>? AND k='b' ORDER BY msg DESC LIMIT 1"); $s->execute([$chat, (int)$m['reply_to_message']['message_id']]); $pc = chatPro((int)$s->fetchColumn());
            if (!$pc || !in_array($pc['estado'], ['nuevo', 'atendido'], true)) { tgBusca($chat, $tx); return; } tgVa($u, ['tx' => mb_substr($tx, 0, 3000)]);
            tgDi($chat, "🤔 <b>¿Qué hago con esto?</b>\n\n«" . tgH(tgCorta($tx, 200)) . '»', 0, [[tgB('🔎 Buscarlo', 'S:1')], [tgB('👤 Enviarlo a ' . tgCorta(tgNom($pc), 24), 'e:' . $pc['id'])]]); return; }
        if ($pid) { tgEnvia($chat, $yo, $pid, $tx, true); return; } }
    $v = tgVa($u);
    // acaban de preguntarle algo: lo que escriba puede ser para quien preguntó, no para el cliente. Nunca adivina
    if ((int)$v['con'] && ($pc = chatPro((int)$v['con'])) && (int)$pc['consulta'] && $pc['consultaU'] !== $u) { tgVa($u, ['tx' => mb_substr($tx, 0, 3000)]); $n = chatNomU((string)$pc['consultaU']); tgDi($chat, "🤔 <b>¿Para quién es?</b>\n\n«" . tgH(mb_substr($tx, 0, 200)) . '»', 0, [[tgB('💡 Para ' . mb_substr($n, 0, 24) . ' (el cliente no lo ve)', 'Y:' . $pc['id'])], [tgB('👤 Para un cliente', 'E:1')]]); return; }
    $vale = function (int $id) use ($v): bool { $p = $id ? chatPro($id) : null; return $p && (in_array($p['estado'], ['nuevo', 'atendido'], true) || ($p['estado'] !== 'bloqueado' && (int)($v['fz'] ?? 0) === $id)); };   // fz: lo escogió a propósito aunque ya no esté abierto
    if ($v['act'] && $v['act'] === $v['ult'] && time() - (int)$v['t'] < 10800 && $vale((int)$v['act'])) { tgEnvia($chat, $yo, (int)$v['act'], $tx, true); return; }
    $L = tgAbiertos($u); if (count($L) === 1) { tgEnvia($chat, $yo, (int)$L[0]['id'], $tx, true); return; }
    tgVa($u, ['tx' => mb_substr($tx, 0, 3000)]); tgElige($chat, $u, '🤔 <b>¿A quién se lo envío?</b>' . "\n\n«" . tgH(mb_substr($tx, 0, 200)) . '»', 'e');   // con varios clientes escribiendo, nunca adivina
}
/* guarda para mí lo que escribí, con el título que respondí */
function tgGuardaRapida(int $chat, string $u, int $pid, string $t): void {
    $v = tgVa($u); $id = (int)($v['gu'] ?? 0); $r = ''; $q = ''; foreach (chatMsjs($pid, 0, true) as $x) { if ($x['id'] === $id && $x['de'] === 'e') { $r = $x['x']; break; } if ($x['de'] === 'v' && !preg_match('/^(u:|g:|c:|d:)/', (string)$x['q']) && !chatPidePersona((string)$x['x'])) $q = $x['x']; }
    if ($r === '') { tgDi($chat, 'No encontré ese mensaje. Guárdalo desde AcuiSuite, en Mis respuestas.'); return; } $t = chatLimpiaLinea($t, 60);
    try { chatMioAgrega($u, "$t | " . chatLimpiaLinea($r, 1200) . ' | ' . chatClaves($q)); } catch (Falla $e) { tgDi($chat, tgH($e->getMessage())); return; } tgVa($u, ['gu' => 0]);
    tgDi($chat, '⭐ Guardada en tus respuestas como <b>' . tgH($t) . '</b>. La cambias en AcuiSuite › AcuiBoot › Mis respuestas.');
}
/* pregunta al equipo, o respuesta a quien preguntó */
function tgInterno(int $chat, array $yo, int $pid, string $tx, string $k): void {
    $u = (string)$yo['usuario']; $p = chatPro($pid); if (!$p) { tgDi($chat, 'Esa conversación ya no existe.'); return; }
    try { $f = $k === 'r' ? chatRespondeConsulta($p, $u, chatNomEquipo($yo), chatTx($tx, 2000)) : chatConsulta($p, $u, chatNomEquipo($yo), chatTx($tx, 2000), true); } catch (Falla $e) { tgDi($chat, tgH($e->getMessage())); return; }
    if ($k === 'r') { tgVa($u, ['con' => 0, 'tx' => '']); tgDi($chat, '✓ Le respondiste a <b>' . tgH(chatNomU((string)$p['consultaU'])) . '</b>. El cliente no lo ve.'); } else tgDi($chat, '✓ Pregunta enviada al equipo. Al cliente le dijimos que lo estás confirmando.', $pid); $f();
}
function tgBoton(int $chat, array $yo, array $c): void {
    $u = (string)$yo['usuario']; $n = chatNomEquipo($yo); $d = explode(':', (string)($c['data'] ?? ''), 3); $id = (int)($d[1] ?? 0); $p = $id ? chatPro($id) : null;
    $dice = fn(string $t = '') => tgPide('answerCallbackQuery', ['callback_query_id' => (string)$c['id']] + ($t !== '' ? ['text' => $t] : []));
    $s = in_array($u, chatSupers(), true); if (!$s && (in_array($d[0], ['m', 'i', 'h', 'f', 'p', 'z', 'Y', 'S'], true) || ($p && !chatVe($p, $u)))) { $dice($p && !chatVe($p, $u) ? 'Ese chat lo atiende otra persona' : 'Eso es de los super usuarios'); return; }
    if ($d[0] === 'E') { $dice(); $v = tgVa($u, ['con' => 0]); tgElige($chat, $u, '👤 <b>¿A cuál cliente se lo envío?</b>' . "\n\n«" . tgH(mb_substr((string)$v['tx'], 0, 200)) . '»', 'e'); return; }
    if ($d[0] === 'm') { $dice(); tgResumen($chat, $id, (int)($c['message']['message_id'] ?? 0)); return; } if ($d[0] === 'i') { $dice(); tgInteresados($chat, $id); return; }
    if ($d[0] === 'h') { $G = tgGente(); if (isset($G[$u])) { $G[$u]['inf'] = $id === 1 ? 1 : 0; tgGuarda($G); } $dice($id === 1 ? 'Encendido' : 'Apagado'); tgDi($chat, $id === 1 ? '🕕 Listo, el informe del día te llega a las 6 p. m.' : '🔕 Ya no te llega el informe. Lo enciendes otra vez con /informe.'); return; }
    if ($d[0] === 'S') { $dice(); $v = tgVa($u); if ($v['tx'] === '') { tgPregunta($chat); return; } tgVa($u, ['tx' => '']); tgBusca($chat, (string)$v['tx']); return; }
    if ($d[0] === 'n') { $dice('Listo'); return; } if (!$p) { $dice('Esa conversación ya no existe'); return; }
    if ($d[0] === 'a' || $d[0] === 'p') {
        try { $si = chatToma($p, $u, $n, $d[0] === 'p', true); } catch (Falla $e) { $dice($e->getMessage()); tgAlDia($id); return; }
        $dice('Lo atiendes tú'); tgVa($u, ['act' => $id, 'ult' => $id, 't' => time()]); $b = ''; if ($si) foreach (array_slice(chatMsjs($id, 0, true), -2) as $x) if (!empty($x['hola'])) $b = $x['x']; tgDi($chat, '🙋 Atiendes a <b>' . tgH(tgNom($p)) . '</b>. ' . ($b !== '' ? "Ya le llegó tu bienvenida:\n<i>" . tgH($b) . "</i>\n\nEscribe y le llega." : 'Escribe y le llega.'), $id); if ($si) chatTomado($p, $u, $n); return;
    }
    if ($d[0] === 's') { $dice($p['estado'] === 'atendido' ? ($p['atiendeU'] === $u ? 'Lo atiendes tú' : 'Lo atiende ' . $p['atiende']) : ($p['estado'] === 'nuevo' ? 'Está esperando un asesor' : ($p['estado'] === 'bloqueado' ? 'Está bloqueado' : 'La conversación terminó'))); tgAlDia($id); return; }
    if ($d[0] === 'v') { $x = tgDeHuella($p, $u, (string)($d[2] ?? '')); if (!$x) { $dice('Esa respuesta cambió. Toca ⚡ Respuestas listas.'); return; } $dice(); tgDi($chat, '💡 <b>' . tgH(ltrim($x['t'], '✓ ')) . "</b>\n\n" . tgH(str_replace('**', '', $x['r'])) . "\n\n<i>¿Se la envío a " . tgH(tgNom($p)) . '?</i>', $id, [[tgB('📤 Enviar', "q:$id:" . $d[2])], [tgB('⚡ Ver otras', "r:$id")]]); return; }
    if ($d[0] === 'g') { $dice(); tgVa($u, ['gu' => (int)($d[2] ?? 0)]); tgForza($chat, '💾 ¿Con qué título la guardo? Solo la ves tú.', $id, 's', 'Ej.: Entrega en Neiva'); return; }
    if ($d[0] === 'f') { $dice(); tgFicha($chat, $p, $u); return; }
    if ($d[0] === 'k') { $dice(); tgForza($chat, '❓ ¿Qué le quieres preguntar al equipo sobre <b>' . tgH(tgNom($p)) . '</b>? Escríbelo aquí. El cliente no lo ve.', $id, 'q', 'Tu pregunta al equipo'); return; }
    if ($d[0] === 'z') { $dice(); if (!(int)$p['consulta']) { tgDi($chat, 'Esa pregunta ya la respondieron.'); return; } tgForza($chat, '💡 Escribe la respuesta para <b>' . tgH(chatNomU((string)$p['consultaU'])) . '</b>. El cliente no la ve.', $id, 'r', 'Tu respuesta'); return; }
    if ($d[0] === 'Y') { $dice(); $v = tgVa($u); if ($v['tx'] === '') { tgDi($chat, 'Ese mensaje ya se envió.'); return; } tgInterno($chat, $yo, $id, (string)$v['tx'], 'r'); return; }
    if ($d[0] === 'y') { foreach (chatMsjs($id, (int)($d[2] ?? 0) - 1, true) as $x) if ($x['id'] === (int)($d[2] ?? 0) && $x['de'] === 'n' && str_starts_with((string)$x['q'], 'r:')) { $dice('Enviando…'); tgEnvia($chat, $yo, $id, $x['x']); return; } $dice('No encontré esa respuesta'); return; }
    if ($d[0] === 'w') { $dice(); $b = []; foreach (chatEquipo() as $q) if ($q !== $u) $b[] = [tgB('👤 ' . mb_substr(chatNomU($q), 0, 30) . (in_array($q, chatVentas(), true) ? ' · Ventas' : ''), "W:$id:" . substr(md5($q), 0, 10))]; $b[] = [tgB('👥 Cualquiera del equipo', "W:$id:0")]; $b[] = [tgB('Cancelar', 'n')]; tgDi($chat, '↪️ ¿A quién le pasas el chat de <b>' . tgH(tgNom($p)) . '</b>?', 0, $b); return; }
    if ($d[0] === 'W') { $a = ''; foreach (chatEquipo() as $q) if (substr(md5($q), 0, 10) === ($d[2] ?? '')) $a = $q; if ($a === '' && ($d[2] ?? '') !== '0') { $dice('Esa persona ya no atiende el chat'); return; } try { $f = chatPasa($p, $u, $n, $a, ''); } catch (Falla $e) { $dice($e->getMessage()); return; } $dice('Listo'); tgVa($u, ['act' => 0, 'ult' => 0, 'fz' => 0]); tgDi($chat, '↪️ Le pasaste el chat de <b>' . tgH(tgNom($p)) . '</b> a ' . tgH($a !== '' ? chatNomU($a) : 'cualquiera del equipo') . '.'); $f(); return; }
    if ($d[0] === 'c') {
        $dice(); tgVa($u, ['act' => $id, 'ult' => $id, 't' => time(), 'fz' => $id]); $M = array_slice(chatMsjs($id, 0, true), -6); $t = '💬 <b>' . tgH(tgNom($p)) . '</b>' . (time() - (int)$p['visto'] < 12 ? ' · en línea' : ' · ya no está en la página' . ($p['correo'] !== '' ? ': lo que escribas le llega a su correo' : ' y no dejó correo')) . "\n";
        foreach ($M as $x) $t .= "\n" . ($x['de'] === 'v' ? '👤 ' : ($x['de'] === 'e' ? '➡️ ' : ($x['de'] === 'n' ? '📝 ' : '🤖 '))) . tgH(tgCorta($x['x'], 350)); tgDi($chat, $t . "\n\n<i>Escribe y le llega.</i>", $id, in_array($p['estado'], ['nuevo', 'atendido'], true) ? array_merge(tgSugiere($p, $u), tgBotones($p, $u)) : [], 'b'); return;
    }
    if ($d[0] === 'e') { $v = tgVa($u); $dice(); if ($v['tx'] === '') { tgDi($chat, 'Ese mensaje ya se envió. Escríbelo otra vez si lo necesitas.'); return; } tgVa($u, ['tx' => '']); tgEnvia($chat, $yo, $id, (string)$v['tx']); return; }
    if ($d[0] === 'r') { $dice(); $L = array_slice(tgListas($p, $u), 0, 30); tgDi($chat, '⚡ Toca una y le llega a <b>' . tgH(tgNom($p)) . '</b>:', $id, array_map(fn($x) => [tgB(tgCorta($x['t'], 56), 'q:' . $id . ':' . tgHuella($x['r']))], $L)); return; }
    if ($d[0] === 'q') { if ($x = tgDeHuella($p, $u, (string)($d[2] ?? ''))) { $dice('Enviando…'); tgEnvia($chat, $yo, $id, $x['r']); return; } $dice('Esa respuesta cambió. Abre la lista otra vez.'); return; }
    if ($d[0] === 't') { $dice(); tgDi($chat, '¿Terminar la conversación con <b>' . tgH(tgNom($p)) . '</b>?', $id, [[tgB('Sí, terminar', "T:$id"), tgB('No', 'n')]]); return; }
    if ($d[0] === 'T') { global $P; db()->prepare("UPDATE {$P}prospectos SET estado='cerrado', atiendeU='', espera=0, avisos=0, sinleer=0, consulta=0 WHERE id=? AND estado IN ('nuevo','atendido')")->execute([$id]); $dice('Terminada'); tgVa($u, ['act' => 0, 'ult' => 0, 'fz' => 0]); tgDi($chat, '✅ Terminaste con <b>' . tgH(tgNom($p)) . '</b>.'); tgAlDia($id); return; }
    $dice();
}
/* Telegram llama aquí (api/?tg=1) con una clave secreta que solo conocen los dos */
function tgRecibe(array $r): void {
    global $P; $b = tgBot(); if (!$b || !hash_equals((string)$b['secreto'], (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''))) { http_response_code(403); out(['ok' => false]); }
    tgTabla(); $s = db()->prepare("INSERT IGNORE INTO {$P}tgmsj (chat,msg,creado) VALUES (0,?,?)"); $s->execute([(int)($r['update_id'] ?? 0), ahora()]); if (!$s->rowCount()) out(['ok' => true]);   // Telegram repite si no le contestan a tiempo
    outSigue(['ok' => true], function () use ($r, $b) {
        global $P; if (random_int(1, 60) === 1) db()->prepare("DELETE FROM {$P}tgmsj WHERE creado<?")->execute([gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
        $c = $r['callback_query'] ?? null; $m = $c['message'] ?? ($r['message'] ?? null); if (!is_array($m) || ($m['chat']['type'] ?? '') !== 'private') return; $chat = (int)$m['chat']['id'];
        if (!$c && preg_match('#^/start ([a-f0-9]{24})$#', (string)($m['text'] ?? ''), $k)) {
            $C = json_decode((string)meta('tgCod', '{}'), true) ?: []; $x = $C[$k[1]] ?? null; unset($C[$k[1]]); setMeta('tgCod', (string)json_encode((object)$C));
            if (!$x || time() - (int)$x['t'] > 1800 || !in_array((string)$x['u'], chatEquipo(), true)) { tgDi($chat, '⌛ Ese enlace ya venció. Pide otro en AcuiSuite › Panel › AcuiBoot › Ajustes › Telegram.'); return; }
            $G = array_filter(tgGente(), fn($g) => (int)($g['chat'] ?? 0) !== $chat); if (in_array($x['u'], chatVentas(), true)) tgPide('setMyCommands', ['commands' => [['command' => 'chats', 'description' => 'Ver los chats abiertos'], ['command' => 'ayuda', 'description' => 'Cómo se usa']], 'scope' => ['type' => 'chat', 'chat_id' => $chat]]); $G[(string)$x['u']] = ['chat' => $chat, 'n' => mb_substr(trim((string)($m['from']['first_name'] ?? '')), 0, 60), 'f' => gmdate('c')]; tgGuarda($G);
            tgDi($chat, "✅ <b>Listo, quedaste conectado.</b>\n\nAquí te llegan los clientes de AcuiBoot. Desliza un mensaje para responderlo, o toca <b>Atender</b> y escribe.\n\n/chats: ver los chats abiertos\n/ayuda: todo lo que puedes hacer\n\n🔒 El cliente no ve tu nombre de Telegram ni tu número.");
            $ad = $x['u'] === 'admin' ? admin() : (usuario((string)$x['u']) ?? []); foreach ($G as $q => $g) if ($q !== $x['u'] && !empty($g['chat']) && in_array((string)$q, chatSupers(), true)) tgDi((int)$g['chat'], '🟢 <b>' . tgH(chatNomEquipo(['nombre' => (string)($ad['nombre'] ?? ''), 'usuario' => (string)$x['u']])) . '</b> también quedó conectado a Telegram.'); return;
        }
        tgMenu(); $yo = tgAsesor($chat); if (!$yo) { if (!$c && str_starts_with((string)($m['text'] ?? ''), '/start')) tgDi($chat, '🔒 Este bot es privado, del equipo que atiende AcuiBoot.'); return; }
        try { if ($c) tgBoton($chat, $yo, $c); else tgTexto($chat, $yo, $m); } catch (Throwable $e) { error_log('AcuiSuite Telegram: ' . $e->getMessage()); tgDi($chat, '⚠️ No se pudo hacer. Inténtalo otra vez o contesta desde AcuiSuite.'); }
        tgInforme();
    });
}

/* ---------- Panel › AcuiBoot › Ajustes › Telegram ---------- */
function tgPanel(array $yo, string $accion, array $r): void {
    soloChat($yo); $ven = esVentas($yo); $b = tgBot(); $u = (string)$yo['usuario'];
    $info = function () use ($u, $ven): array { $b = tgBot(); $L = []; foreach ($ven ? [$u] : chatEquipo() as $q) { $x = $q === 'admin' ? admin() : usuario($q); if (!$x) continue; $g = tgGente()[$q] ?? null; $L[] = ['n' => (string)($x['nombre'] ?? '') !== '' ? $x['nombre'] : ($q === 'admin' ? 'Administrador' : $q), 'yo' => $q === $u, 'si' => !empty($g['chat']), 'f' => (string)($g['f'] ?? ''), 'v' => in_array($q, chatVentas(), true)]; } return ['ok' => true, 'bot' => (string)($b['nombre'] ?? ''), 'gente' => $L]; };
    if ($accion === 'tgInfo') out($info());
    if (in_array($accion, ['tgPoner', 'tgQuitar'], true)) soloDueno($yo);
    if ($accion === 'tgPoner') {
        chatPideClave($yo, (string)($r['clave'] ?? '')); $t = trim((string)($r['bot'] ?? '')); if (!preg_match('/^\d{6,12}:[A-Za-z0-9_-]{30,60}$/', $t)) throw new Falla('Ese código no parece un token de BotFather. Cópialo completo, con los números, los dos puntos y las letras.');
        $x = tgPide('getMe', [], $t); if (empty($x['ok'])) throw new Falla(($x['description'] ?? '') === 'Telegram no respondió' ? 'Tu hosting no logró hablar con Telegram. Inténtalo otra vez; si sigue, pídele al hosting que permita conexiones a api.telegram.org.' : 'Telegram no reconoce ese token. Revísalo en BotFather.');
        $se = bin2hex(random_bytes(24)); $w = tgPide('setWebhook', ['url' => urlSuite() . 'api/?tg=1', 'secret_token' => $se, 'allowed_updates' => ['message', 'callback_query'], 'drop_pending_updates' => true, 'max_connections' => 10], $t);
        if (empty($w['ok'])) throw new Falla('Telegram no aceptó la dirección de AcuiSuite: ' . mb_substr((string)($w['description'] ?? ''), 0, 160));
        if ($b && $b['token'] !== $t) { tgPide('deleteWebhook', [], $b['token']); tgGuarda([]); } tgTabla();
        setMeta('tgBot', (string)json_encode(['token' => $t, 'nombre' => (string)($x['result']['username'] ?? ''), 'secreto' => $se])); setMeta('tgMenu', ''); tgMenu();
        actividad($yo, (int)$yo['cuenta'], 'Cambió', 'acuiboot', 'telegram', 'Conectó el bot de Telegram'); out($info());
    }
    if ($accion === 'tgQuitar') { chatPideClave($yo, (string)($r['clave'] ?? '')); if ($b) tgPide('deleteWebhook'); setMeta('tgBot', '{}'); setMeta('tgGente', '{}'); actividad($yo, (int)$yo['cuenta'], 'Cambió', 'acuiboot', 'telegram', 'Desconectó el bot de Telegram'); out($info()); }
    if (!$b) throw new Falla('Primero conecta el bot');
    if ($accion === 'tgEnlace') { $C = array_filter(json_decode((string)meta('tgCod', '{}'), true) ?: [], fn($x) => time() - (int)$x['t'] < 1800 && $x['u'] !== $u); $k = bin2hex(random_bytes(12)); $C[$k] = ['u' => $u, 't' => time()]; setMeta('tgCod', (string)json_encode($C)); out(['ok' => true, 'url' => 'https://t.me/' . $b['nombre'] . '?start=' . $k]); }
    if ($accion === 'tgSoltar') { $G = tgGente(); unset($G[$u]); tgGuarda($G); out($info()); }
    if ($accion === 'tgProbar') { $c = (int)(tgGente()[$u]['chat'] ?? 0); if (!$c) throw new Falla('Primero conecta tu Telegram'); tgTabla(); tgDi($c, '🔔 Prueba de AcuiBoot: por aquí te llegan los clientes.'); out(['ok' => true]); }
    out(['ok' => false, 'error' => 'Acción desconocida']);
}
