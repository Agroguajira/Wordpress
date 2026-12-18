<?php
/*
 * AcuiSuite · recordatorios por correo a quien preguntó en el chat y no siguió.
 * Solo a quien dejó su correo y marcó que los quiere recibir: dos como máximo, de día, y con enlace para no recibir más.
 * Se configuran en Panel › AcuiBoot › Ajustes › Recordatorios. No hace falta editar este archivo.
 */
declare(strict_types=1);

const REC_T1 = "Hace unos días nos preguntaste por **{programa}**. ¿Todavía te interesa probarlo?\n\nTe ayudamos a dejarlo listo con los datos de tu granja y resolvemos tus dudas en el mismo chat.";
const REC_T2 = "Este es nuestro último recordatorio. Si todavía quieres probar **{programa}**, escríbenos y te ayudamos a empezar.\n\nSi no es el momento, no tienes que hacer nada. El chat sigue abierto para cuando lo necesites.";
function recLimpia(array $v): array {
    $t = fn(string $k, string $d, int $n) => trim((string)($v[$k] ?? '')) !== '' ? trim(mb_substr(str_replace("\r", '', (string)$v[$k]), 0, $n)) : $d; $n = fn(string $k, int $d, int $a, int $b) => is_numeric($v[$k] ?? null) ? max($a, min($b, (int)$v[$k])) : $d;
    $o = ['on' => !empty($v['on']), 'd1' => $n('d1', 3, 1, 30), 'dos' => array_key_exists('dos', $v) ? !empty($v['dos']) : true, 'd2' => $n('d2', 10, 2, 60), 'a1' => str_replace("\n", ' ', $t('a1', '{nombre}, ¿seguimos con {programa}?', 120)), 't1' => $t('t1', REC_T1, 1200), 'a2' => str_replace("\n", ' ', $t('a2', '{nombre}, ¿todavía quieres probar {programa}?', 120)), 't2' => $t('t2', REC_T2, 1200)];
    if ($o['d2'] <= $o['d1']) $o['d2'] = $o['d1'] + 1; return $o;
}
function recLlave(string $correo): string { return substr(hash_hmac('sha256', 'baja:' . strtolower($correo), chatSecreto()), 0, 32); }
function recMensaje(array $p, int $n, array $R): array {
    $no = trim((string)(preg_split('/\s+/', (string)$p['nombre'])[0] ?? '')); $pr = isset(PROGRAMAS[$p['prog'] ?? '']) ? trim((string)preg_replace('/^[^\p{L}]+/u', '', PROGRAMAS[$p['prog']])) : 'AcuiSoft';
    $f = function (string $t) use ($no, $pr) { $t = $no === '' ? (string)preg_replace('/\{nombre\}\s*,?\s*/u', '', $t) : str_replace('{nombre}', $no, $t); $t = str_replace('{programa}', $pr, $t); return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1); };
    return [$f($R['a' . $n]), $f($R['t' . $n]), $no];
}
function recEnvia(array $p, int $n, array $R, string $para = ''): void {
    $a = ajustesCorreo(); $A = chatAjustes(); $a['nombre'] = $A['firma']; $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); [$as, $tx, $no] = recMensaje($p, $n, $R);
    $u = urlSuite() . ((int)$p['id'] ? '#chat=' . chatLlave((int)$p['id']) : ''); $b = urlSuite() . 'api/?baja=' . rtrim(strtr(base64_encode(strtolower((string)$p['correo'])), '+/', '-_'), '=') . '.' . recLlave((string)$p['correo']);
    $h = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a"><div style="max-width:560px;margin:0 auto;padding:24px 14px"><div style="background:#0d4fa8;background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0);color:#fff;border-radius:16px 16px 0 0;padding:18px 24px"><div style="font-size:20px;font-weight:700">' . $e($A['firma']) . '</div><div style="font-size:14px">Produce más, gasta menos</div></div>'
       . '<div style="background:#fff;border:1px solid #d5e1ea;border-top:0;border-radius:0 0 16px 16px;padding:22px 24px;font-size:16px;line-height:1.55"><p style="margin-top:0">Hola' . ($no !== '' ? ', <b>' . $e($no) . '</b>' : '') . ':</p><p>' . (string)preg_replace('/\*\*([^*]+)\*\*/', '<b>$1</b>', nl2br($e($tx))) . '</p>'
       . '<p style="text-align:center;margin:24px 0"><a href="' . $e($u) . '" style="display:inline-block;background:#0d58b0;color:#fff;text-decoration:none;font-weight:700;padding:13px 26px;border-radius:12px">Seguir la conversación</a></p>'
       . '<p style="font-size:13px;color:#4f6370;margin-bottom:0">Te escribimos porque pediste recordatorios en nuestro chat. <a href="' . $e($b) . '" style="color:#0d58b0">No quiero recibir más</a>.</p></div></div></body></html>';
    enviarCorreo($a, $para !== '' ? $para : (string)$p['correo'], (string)$p['nombre'], $as, $h, 'Hola' . ($no !== '' ? ', ' . $no : '') . ":\n\n" . str_replace('**', '', $tx) . "\n\nSeguir la conversación: $u\n\nTe escribimos porque pediste recordatorios en nuestro chat. No quiero recibir más: $b\n");
}
/* a quién le toca hoy */
function recTocan(array $R, int $max): array {
    global $P; $d = fn(int $n) => gmdate('Y-m-d H:i:s', time() - $n * 86400); $L = [];
    $s = db()->prepare("SELECT * FROM {$P}prospectos WHERE acepta=1 AND correo<>'' AND estado<>'bloqueado' AND recor=0 AND ultimo<=? AND ultimo>? ORDER BY ultimo DESC LIMIT " . ($max * 3)); $s->execute([$d($R['d1']), $d(60)]); foreach ($s->fetchAll() as $p) $L[] = [$p, 1];
    // el segundo, solo si no ha vuelto a escribir después del primero
    if ($R['dos']) { $s = db()->prepare("SELECT * FROM {$P}prospectos WHERE acepta=1 AND correo<>'' AND estado<>'bloqueado' AND recor=1 AND ultimo<=? AND recorT<? AND ultimo<=FROM_UNIXTIME(recorT + 43200) ORDER BY recorT LIMIT " . ($max * 3)); $s->execute([$d($R['d2']), time() - ($R['d2'] - $R['d1']) * 86400]); foreach ($s->fetchAll() as $p) $L[] = [$p, 2]; }
    return $L;
}
/* tareas que corren solas con el movimiento del chat: recordatorios e informe del día de Telegram */
function recordarToca(): bool { return recToca() || tgInformeToca() || tgNovedadToca(); }
function recordarCorre(): void { try { tgNovedad(); tgInforme(); } catch (Throwable $e) { falloChat('informe', $e->getMessage()); } recCorre(); }
function recToca(): bool {
    try { if (!chatAjustes()['rec']['on']) return false; $h = (int)gmdate('G', time() - 5 * 3600); return $h >= 8 && $h < 18 && (int)meta('recorHora', '0') < time() - 3600; } catch (Throwable $e) { return false; }
}
function recCorre(): void {
    global $P; if (!recToca()) return; setMeta('recorHora', (string)time()); $R = chatAjustes()['rec']; $n = 0; $ya = [];
    foreach (recTocan($R, 15) as [$p, $v]) {
        if ($n >= 15) break; $co = strtolower((string)$p['correo']); $salta = isset($ya[$co]);
        // ya es cliente, o le escribimos hace poco desde otra conversación
        if (!$salta) { $s = db()->prepare("SELECT COUNT(*) FROM {$P}usuarios WHERE LOWER(correo)=? AND activo=1"); $s->execute([$co]); $salta = (int)$s->fetchColumn() > 0; }
        if (!$salta) { $s = db()->prepare("SELECT COUNT(*) FROM {$P}prospectos WHERE LOWER(correo)=? AND id<>? AND (recorT>? OR ultimo>?)"); $s->execute([$co, $p['id'], time() - 30 * 86400, $p['ultimo']]); $salta = (int)$s->fetchColumn() > 0; }
        $u = db()->prepare("UPDATE {$P}prospectos SET recor=?, recorT=? WHERE id=? AND recor=?"); $u->execute([$salta ? 9 : $v, $salta ? (int)$p['recorT'] : time(), $p['id'], $p['recor']]); if ($salta || !$u->rowCount()) continue;
        $ya[$co] = 1; $n++; try { recEnvia($p, $v, $R); chatPon((int)$p['id'], 'b', 'rec', '📧 Te enviamos un recordatorio a tu correo.'); } catch (Throwable $e) { db()->prepare("UPDATE {$P}prospectos SET recor=?, recorT=? WHERE id=?")->execute([$p['recor'], $p['recorT'], $p['id']]); falloChat('recordatorio', $e->getMessage()); break; }   // si el correo falla, no cuenta: se intenta otra vez en una hora
    }
}
function recPanel(array $yo, string $accion, array $r): void {
    global $P; soloDueno($yo);
    if ($accion === 'recInfo') { $s = db()->query("SELECT SUM(acepta=1 AND correo<>'') a, SUM(recorT>" . (time() - 30 * 86400) . " AND recor IN (1,2)) e FROM {$P}prospectos")->fetch(); out(['ok' => true, 'aceptan' => (int)$s['a'], 'enviados' => (int)$s['e']]); }
    if ($accion === 'recPrueba') { $co = (string)($yo['correo'] ?? ''); if ($co === '' || !correoValido($co)) throw new Falla('Primero pon tu correo en tu perfil'); $n = (int)($r['n'] ?? 1) === 2 ? 2 : 1; recEnvia(['id' => 0, 'nombre' => (string)$yo['nombre'], 'correo' => $co, 'prog' => 'suite'], $n, recLimpia(is_array($r['rec'] ?? null) ? $r['rec'] : [])); out(['ok' => true, 'a' => $co]); }
    if ($accion === 'recUno') {
        $p = chatPro((int)($r['id'] ?? 0)); if (!$p) throw new Falla('Esa conversación ya no existe'); if ($p['correo'] === '') throw new Falla('No dejó su correo'); if (!(int)$p['acepta']) throw new Falla('No pidió recibir recordatorios. Si le escribes en el chat, tu respuesta le llega a su correo.');
        if ((int)$p['recorT'] > time() - 2 * 86400) throw new Falla('Ya le enviamos uno hace menos de dos días'); recEnvia($p, 1, chatAjustes()['rec']); db()->prepare("UPDATE {$P}prospectos SET recor=GREATEST(recor,1), recorT=? WHERE id=?")->execute([time(), $p['id']]); chatPon((int)$p['id'], 'b', 'rec', '📧 Te enviamos un recordatorio a tu correo.'); out(['ok' => true]);
    }
    out(['ok' => false, 'error' => 'Acción desconocida']);
}
/* «No quiero recibir más»: pide un toque, porque algunos correos abren los enlaces solos para revisarlos */
function recBaja(string $k): void {
    global $P; $x = explode('.', $k, 2); $co = strtolower((string)base64_decode(strtr($x[0], '-_', '+/'))); $vale = $co !== '' && hash_equals(recLlave($co), (string)($x[1] ?? '')); $ya = false;
    if ($vale && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { db()->prepare("UPDATE {$P}prospectos SET acepta=0 WHERE LOWER(correo)=?")->execute([$co]); $ya = true; }
    header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex'); header('Referrer-Policy: no-referrer');
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Recordatorios de AcuiSoft</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#edf3f9;font:17px/1.5 system-ui,sans-serif;color:#13283a;padding:20px;box-sizing:border-box}div{max-width:420px;background:#fff;border:1px solid #d5e1ea;border-radius:18px;padding:26px;text-align:center}h1{font-size:21px;margin:0 0 8px}button{margin-top:14px;border:0;border-radius:12px;background:#0d58b0;color:#fff;font:inherit;font-weight:700;padding:12px 24px;cursor:pointer}</style><div>'
       . ($ya ? '<h1>Listo</h1><p>No te enviaremos más recordatorios. El chat sigue abierto si nos necesitas.</p>' : ($vale ? '<h1>¿No quieres recibir más recordatorios?</h1><p>Solo dejamos de enviarte los recordatorios del chat.</p><form method="post"><button>No recibir más</button></form>' : '<h1>Ese enlace no es válido</h1><p>Ábrelo otra vez desde el correo.</p>')) . '</div></html>'; exit;
}
