<?php
/*
 * AcuiSuite · Chat en vivo con interesados (1.5.81)
 * Lo usan la página de inicio y los sitios donde esté el plugin mp-Chat. Nunca entrega teléfonos, correos ni nombres del equipo.
 * El visitante no tiene cuenta: se reconoce por una llave firmada (id-firma) que guarda su navegador.
 */
declare(strict_types=1);

const CHAT_SITIOS = "agroguajira.com\nacuisoft.com";

function chatTablas(PDO $db): void {
    global $P;
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}prospectos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(80) NOT NULL DEFAULT '', correo VARCHAR(120) NOT NULL DEFAULT '', ciudad VARCHAR(80) NOT NULL DEFAULT '', interes VARCHAR(80) NOT NULL DEFAULT '',
        sitio VARCHAR(80) NOT NULL DEFAULT '', pagina VARCHAR(255) NOT NULL DEFAULT '', cuenta VARCHAR(160) NOT NULL DEFAULT '', estado VARCHAR(12) NOT NULL DEFAULT 'nuevo', atiende VARCHAR(120) NOT NULL DEFAULT '', atiendeU VARCHAR(160) NOT NULL DEFAULT '', verU VARCHAR(160) NOT NULL DEFAULT '', verN VARCHAR(120) NOT NULL DEFAULT '', verT INT NOT NULL DEFAULT 0, creado DATETIME NOT NULL, ultimo DATETIME NOT NULL,
        visto INT NOT NULL DEFAULT 0, escribe INT NOT NULL DEFAULT 0, escribeEq INT NOT NULL DEFAULT 0, espera INT NOT NULL DEFAULT 0, avisos TINYINT NOT NULL DEFAULT 0, primera INT NOT NULL DEFAULT 0, sinleer INT NOT NULL DEFAULT 0, correoEnv INT NOT NULL DEFAULT 0, iph CHAR(40) NOT NULL DEFAULT '', prog VARCHAR(8) NOT NULL DEFAULT '', acepta TINYINT NOT NULL DEFAULT 0, recor TINYINT NOT NULL DEFAULT 0, recorT INT NOT NULL DEFAULT 0, ipv VARCHAR(45) NOT NULL DEFAULT '', geo TINYINT NOT NULL DEFAULT 0, pais CHAR(2) NOT NULL DEFAULT '', region VARCHAR(80) NOT NULL DEFAULT '', lugar VARCHAR(80) NOT NULL DEFAULT '', lat DECIMAL(8,3) NOT NULL DEFAULT 0, lon DECIMAL(8,3) NOT NULL DEFAULT 0, consulta INT NOT NULL DEFAULT 0, consultaU VARCHAR(160) NOT NULL DEFAULT '',
        KEY ultimo (ultimo), KEY iph (iph, creado)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS {$P}chatmsj (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, pid INT NOT NULL, de CHAR(1) NOT NULL, quien VARCHAR(120) NOT NULL DEFAULT '', texto TEXT NOT NULL, creado DATETIME NOT NULL, KEY pid (pid, id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // 1.5.83: si a una tabla le falta una columna, o no guarda emojis, se arregla sola
    $tx = fn(int $n) => "VARCHAR($n) NOT NULL DEFAULT ''"; $en = 'INT NOT NULL DEFAULT 0';
    $debe = ['prospectos' => ['nombre' => $tx(80), 'correo' => $tx(120), 'ciudad' => $tx(80), 'interes' => $tx(80), 'sitio' => $tx(80), 'pagina' => $tx(255), 'cuenta' => $tx(160), 'estado' => "VARCHAR(12) NOT NULL DEFAULT 'nuevo'", 'atiende' => $tx(120), 'atiendeU' => $tx(160), 'verU' => $tx(160), 'verN' => $tx(120), 'verT' => $en, 'visto' => $en, 'escribe' => $en, 'escribeEq' => $en, 'espera' => $en, 'avisos' => 'TINYINT NOT NULL DEFAULT 0', 'primera' => $en, 'sinleer' => $en, 'correoEnv' => $en, 'iph' => "CHAR(40) NOT NULL DEFAULT ''", 'prog' => $tx(8), 'acepta' => 'TINYINT NOT NULL DEFAULT 0', 'recor' => 'TINYINT NOT NULL DEFAULT 0', 'recorT' => $en, 'ipv' => $tx(45), 'geo' => 'TINYINT NOT NULL DEFAULT 0', 'pais' => "CHAR(2) NOT NULL DEFAULT ''", 'region' => $tx(80), 'lugar' => $tx(80), 'lat' => 'DECIMAL(8,3) NOT NULL DEFAULT 0', 'lon' => 'DECIMAL(8,3) NOT NULL DEFAULT 0', 'consulta' => $en, 'consultaU' => $tx(160)], 'chatmsj' => ['quien' => $tx(120)]];
    foreach ($debe as $t => $L) { $hay = array_change_key_case(columnas($db, $P . $t)); foreach ($L as $c => $def) if (!isset($hay[strtolower($c)])) $db->exec("ALTER TABLE {$P}$t ADD COLUMN $c $def"); }
    foreach (['prospectos' => 'interes', 'chatmsj' => 'texto'] as $t => $c) { $f = $db->query("SHOW FULL COLUMNS FROM {$P}$t LIKE '$c'")->fetch(); if ($f && !str_starts_with((string)$f['Collation'], 'utf8mb4')) $db->exec("ALTER TABLE {$P}$t CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); }
}
function chatSecreto(): string { $s = (string)meta('chatSecreto', ''); if ($s === '') { $s = bin2hex(random_bytes(32)); setMeta('chatSecreto', $s); } return $s; }
function chatLlave(int $id): string { return $id . '-' . substr(hash_hmac('sha256', 'chat:' . $id, chatSecreto()), 0, 40); }
function chatIp(): string { return substr(hash_hmac('sha256', 'ip:' . ip(), chatSecreto()), 0, 40); }
function chatPro(int $id): ?array { global $P; $s = db()->prepare("SELECT * FROM {$P}prospectos WHERE id=?"); $s->execute([$id]); return $s->fetch() ?: null; }
function chatDeLlave(array $r): array {
    $t = (string)($r['llave'] ?? ''); if (!preg_match('/^(\d{1,9})-[a-f0-9]{40}$/', $t, $m) || !hash_equals(chatLlave((int)$m[1]), $t)) throw new Falla('CHAT');
    $p = chatPro((int)$m[1]); if (!$p) throw new Falla('CHAT'); return $p;
}
function chatTx($v, int $max): string { return trim(mb_substr(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/u', ' ', (string)$v) ?? '', 0, $max)); }
function chatPon(int $pid, string $de, string $quien, string $texto): int { global $P; db()->prepare("INSERT INTO {$P}chatmsj (pid,de,quien,texto,creado) VALUES (?,?,?,?,?)")->execute([$pid, $de, $quien, $texto, ahora()]); $id = (int)db()->lastInsertId(); $GLOBALS['chatHecho']['m'][] = $id; return $id; }
/* si algo falla a mitad de camino se quita lo que alcanzó a guardarse, para que al enviar otra vez no quede repetido */
function chatDeshace(): void { global $P; $H = $GLOBALS['chatHecho'] ?? []; $GLOBALS['chatHecho'] = []; try { foreach ($H['m'] ?? [] as $i) db()->prepare("DELETE FROM {$P}chatmsj WHERE id=?")->execute([$i]); if (!empty($H['p'])) db()->prepare("DELETE FROM {$P}prospectos WHERE id=?")->execute([$H['p']]); } catch (Throwable $e) {} }
function chatMsjs(int $pid, int $desde, bool $equipo): array {
    global $P; $s = db()->prepare("SELECT id,de,quien,texto,creado FROM {$P}chatmsj WHERE pid=? AND id>?" . ($equipo ? '' : " AND de<>'n'") . ' ORDER BY id LIMIT 300'); $s->execute([$pid, $desde]);   // de='n': notas del equipo, el cliente nunca las recibe
    return array_map(fn($m) => ['id' => (int)$m['id'], 'de' => $m['de'], 'x' => $m['texto'], 'f' => $m['creado']] + ($equipo && str_starts_with((string)$m['quien'], 'hola:') ? ['hola' => 1] : []) + ($m['de'] === 'b' && $m['quien'] === 'bot' ? ['bot' => 1] : []) + ($equipo ? ['q' => preg_replace('/^hola:/', '', (string)$m['quien'])] : []), $s->fetchAll());
}

/* cómo se ve y cuándo sale el chat en AcuiSuite. En WordPress lo decide el panel del plugin de cada sitio */
function chatAp(array $v): array {
    $tx = fn(string $k, string $d, int $n) => array_key_exists($k, $v) ? trim(mb_substr((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$v[$k]), 0, $n)) : $d;
    $nu = fn(string $k, int $d, int $a, int $b) => is_numeric($v[$k] ?? null) ? max($a, min($b, (int)$v[$k])) : $d; $de = fn(string $k, array $L) => in_array((string)($v[$k] ?? ''), $L, true) ? (string)$v[$k] : $L[0];
    $si = fn(string $k, bool $d = true) => array_key_exists($k, $v) ? !empty($v[$k]) : $d; $co = fn(string $k) => preg_match('/^#[0-9a-f]{6}$/i', (string)($v[$k] ?? '')) ? strtolower((string)$v[$k]) : ''; $ho = fn(string $k, string $d) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($v[$k] ?? '')) ? (string)$v[$k] : $d;
    return ['forma' => $de('forma', ['figura', 'circulo', 'barra']), 'texto' => $tx('texto', '¿Necesitas ayuda?', 40), 'tam' => $nu('tam', 100, 60, 160), 'pos' => $de('pos', ['der', 'izq']), 'lado' => $nu('lado', 18, 0, 200), 'abajo' => $nu('abajo', 18, 0, 300), 'color' => $co('color'), 'acento' => $co('acento'),
        'globo_on' => $si('globo_on', false), 'globo' => $tx('globo', '¿Te ayudo?', 60), 'globoseg' => $nu('globoseg', 5, 0, 600), 'sonido' => $si('sonido'), 'programas' => $de('programas', ['', 'fish', 'suite']), 'primero' => $de('primero', ['suite', 'fish']), 'guia' => $si('guia'),
        'movil' => $si('movil'), 'escritorio' => $si('escritorio'), 'aparece' => $nu('aparece', 0, 0, 600), 'abre' => $nu('abre', 0, 0, 3600),
        'horario' => $si('horario', false), 'dias' => array_values(array_intersect([1, 2, 3, 4, 5, 6, 7], array_map('intval', is_array($v['dias'] ?? null) ? $v['dias'] : [1, 2, 3, 4, 5]))), 'desde' => $ho('desde', '08:00'), 'hasta' => $ho('hasta', '17:00'), 'fuera' => $de('fuera', ['aviso', 'ocultar']), 'fueratxt' => $tx('fueratxt', '', 200)];
}
/* lo mismo, como lo lee comun/chat.js: solo va lo que cambia frente a lo normal */
function chatApDatos(array $a): array {
    $d = ['pos' => $a['pos'], 'forma' => $a['forma'] === 'figura' ? '' : $a['forma'], 'texto' => $a['forma'] === 'barra' ? $a['texto'] : '', 'tam' => $a['tam'] === 100 ? '' : $a['tam'], 'lado' => $a['lado'] === 18 ? '' : $a['lado'], 'abajo' => $a['abajo'] === 18 ? '' : $a['abajo'], 'color' => $a['color'], 'acento' => $a['acento'],
        'globo' => $a['globo_on'] && $a['globo'] !== '' ? $a['globo'] : '-', 'globoseg' => $a['globoseg'] === 5 ? '' : $a['globoseg'], 'sonido' => $a['sonido'] ? '' : '0', 'programas' => $a['programas'], 'primero' => $a['primero'], 'guia' => $a['guia'] ? '' : '0', 'movil' => $a['movil'] ? '' : '0', 'escritorio' => $a['escritorio'] ? '' : '0', 'aparece' => $a['aparece'] ?: '', 'abre' => $a['abre'] ?: ''];
    if ($a['horario'] && $a['dias']) $d += ['horario' => implode(',', $a['dias']) . '|' . $a['desde'] . '|' . $a['hasta'] . '|America/Bogota', 'fuera' => $a['fuera'], 'fueratxt' => $a['fueratxt']];
    return array_filter($d, fn($x) => (string)$x !== '');
}
/* ajustes: se cambian en Panel › AcuiBoot › Ajustes */
function chatAjustes(): array {
    $g = json_decode((string)meta('chatAjustes', '{}'), true) ?: [];
    $d = ['activo' => true, 'bot' => true, 'datosIni' => 'si', 'inact' => '30', 'bienv' => true, 'bienvTx' => '👋 {saludo}, {nombre}. Te saluda el {firma}. {ayuda}', 'nombre' => 'AcuiBoot', 'firma' => 'Equipo AcuiSoft', 'saludo' => '👋 ¡Hola! Soy **AcuiBoot**, de la familia **AcuiSoft**.' . "\n" . '🐟 **Produce más, gasta menos.**', 'tarifas' => "Estándar | 80000 | 300000 | 550000\nPremium | 100000 | 360000 | 650000\nProfesional | | 280000 | 480000", 'datos' => '', 'sitios' => CHAT_SITIOS,
        'rapidas' => "*Saludo | 👋 Hola {nombre}, gracias por escribirnos. Ya te atiendo. | hola,buenas,buenos,dias,tardes,noches\n*Dame 2 minutos | ⏱️ Dame 2 minutos y te respondo con calma. | \n*Ya lo reviso | 🔍 Ya lo reviso y te cuento en un momento. | \n*¿Algo más? | 😊 ¿Te ayudo en algo más? | \nPrecios y planes | 💰 Estos son los precios en pesos colombianos:{tarifas}🎁 Con la suscripción de 1 año de Acuisoft Fish, Estándar o Premium, la suite AcuiSuite es gratis. Si solo quieres la suite, tu opción es el Plan Profesional. ¿Es para tu granja o asesoras a otros productores? | precio,precios,vale,cuesta,costo,valor,cuanto,plan,planes,mensualidad\nPlan para granja | 🏡 Para tu granja está el plan Estándar de Acuisoft Fish, para 6 estanques, y el Premium, para 12. A los dos les puedes sumar más estanques. Si ya tienes el de 1 año, AcuiSuite está incluida: no pagas más. | comprar granja,plan granja,productor,obsequio,gratis,regalo\nYa tiene plan anual | 🎁 Con tu plan de 1 año de Acuisoft Fish ya tienes AcuiSuite incluida, con todas las herramientas. Puedes crear tus granjas, configurar tus estanques y darles usuario a tus trabajadores. | anual,crear granja,crear granjas,ya tengo,incluido\nPlan para asesor | 👨‍🔬 El Plan Profesional es para asesores, técnicos y formuladores de proyectos. Llevas a tus clientes con informes de visita, calidad del agua, presupuesto y proyección. Hay plan de 6 meses y de 1 año. | asesor,asesoro,asesoria,tecnico,profesional,proyecto,proyectos,formular,formulo,clientes,consultor,zootecnista,ingeniero\n*Activar la demo | 🎉 Te activo la demo de 7 días. ¿Me confirmas tu nombre y tu correo? Ahí te llega el acceso. | demo,prueba,probar,ensayar,demostracion\n*Cuántos estanques | 🌊 ¿Cuántos estanques tienes y qué especie cultivas? Así te digo qué plan te sirve. | \nEstanques adicionales | ➕ Sí, puedes agregar más estanques a cualquiera de los planes, al comprar o después. | adicional,adicionales,agregar,ampliar\nCelular y computador | 📱 AcuiSuite funciona en el celular, la tablet y el computador, con el mismo usuario. Se abre en el navegador y la puedes instalar. | celular,android,iphone,computador,tablet,instalar,descargar\nSin internet | 📶 En el campo puedes anotar visitas y muestreos sin señal. Cuando vuelve el internet, se suben solos. | internet,señal,senal,conexion,offline\n*Forma de pago | 🛒 Te paso los datos para el pago y, apenas lo confirmemos, te activamos el plan. | pagar,pago,transferencia,nequi,bancolombia,tarjeta,comprar,compro,factura\nQué es AcuiSuite | 🧰 AcuiSuite reúne las herramientas de una granja piscícola: calidad del agua, visitas técnicas con informe, siembras y cosechas, presupuesto y proyección, formulación de alimento y volumen de estanques. | que es,sirve,funciona,hace,trata,herramientas,suite,acuisuite,informacion,info\nDiferencia con Acuisoft Fish | 🐠 Acuisoft Fish lleva el control diario de la alimentación y las biometrías de tus estanques. AcuiSuite te da el agua, las visitas, los presupuestos y la proyección. Con el plan de 1 año de Acuisoft Fish tienes las dos. | acuisoft,diferencia,alimentacion,biometria,biometrias,racion\nEspecies | 🐟 Trabaja con Tilapia Roja, Tilapia Nilótica, Cachama y Basa, cada una con sus rangos de agua y su tabla de alimentación. | especie,especies,basa,bocachico,trucha\nInformes | 📄 Los informes salen en PDF, con fotos y gráficas, listos para compartir por WhatsApp o correo. Los presupuestos también salen en Excel. | informe,informes,pdf,excel,reporte,reportes,imprimir\nTrabajadores | 👥 Puedes crear usuarios para tus trabajadores. Cada uno ve solo lo que le toca y todo queda en tu cuenta. | trabajador,trabajadores,empleado,empleados,usuario,usuarios\nSeguridad de los datos | 🔒 Tu información queda guardada en la nube, en tu cuenta, y solo la ven las personas a las que tú les des acceso. | seguro,segura,seguridad,privacidad,nube,perder\n*Productos y alevinos | 🛒 Cuéntame qué producto necesitas, qué cantidad y en qué municipio estás, y te confirmo. | vende,venden,venta,alevino,alevinos,concentrado,concentrados,geomembrana,geotanque,geotanques,tanque,tanques,aireador,aireadores,envio,envios,envian,despacho,cotizacion,cotizar\n*Despedida | 🙌 Gracias por escribirnos, {nombre}. Quedamos atentos por aquí. | gracias,chao,listo,adios"];
    foreach ($d as $k => $v) if (array_key_exists($k, $g) && ($k === 'activo' || $k === 'bot' || $k === 'bienv' || trim((string)$g[$k]) !== '' || $k === 'datos')) $d[$k] = $g[$k];
    // los textos de antes de la 1.5.85, si siguen iguales, pasan a los nuevos
    if ($d['saludo'] === '👋 ¡Hola! Soy AcuiBoot, el asistente de AcuiSuite. ¿En qué te ayudo?') $d['saludo'] = '👋 ¡Hola! Soy **AcuiBoot**, de la familia **AcuiSoft**.' . "\n" . '🐟 **Produce más, gasta menos.**'; if ($d['firma'] === 'Equipo AcuiSuite') $d['firma'] = 'Equipo AcuiSoft';
    $d['rapidas'] = str_replace('Acuisoft', 'AcuiSoft', (string)$d['rapidas']); $d['rapidas'] = str_replace(['Aquí puedes ver los planes y sus precios: {planes}', '{planes}'], '💰 Estos son los precios en pesos colombianos:{tarifas}', (string)$d['rapidas']);
    $d['rec'] = recLimpia(is_array($g['rec'] ?? null) ? $g['rec'] : []); if (!in_array($d['datosIni'], ['si', 'fijo', 'no'], true)) $d['datosIni'] = 'si'; if (!in_array((string)$d['inact'], ['15', '30', '60', 'no'], true)) $d['inact'] = '30';
    $d['ap'] = chatAp(is_array($g['ap'] ?? null) ? $g['ap'] : []);
    $d['tarifasTx'] = "\n" . chatVars('{tarifas}', $d) . "\n";   // para las respuestas de un toque del equipo
    return $d;
}
function chatLimpia(string $t): string { $t = mb_strtolower($t); return strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']); }
function chatLlano(string $t): string { return ' ' . trim((string)preg_replace('/[^a-z0-9]+/', ' ', chatLimpia($t))) . ' '; }
/* el chat solo responde en esta suite y en los dominios autorizados */
function chatSitio(): string {
    $o = (string)($_SERVER['HTTP_ORIGIN'] ?? ''); $h = strtolower((string)parse_url($o, PHP_URL_HOST)); $yo = strtolower(preg_replace('/:\d+$/', '', servidor()) ?? '');
    if ($h === '' || $h === $yo) return $yo;
    foreach (preg_split('/[\s,]+/', (string)chatAjustes()['sitios']) as $d) { $d = strtolower(preg_replace('#^(https?://)?(www\.)?#', '', trim($d)) ?? ''); $d = explode('/', $d)[0]; if ($d !== '' && ($h === $d || str_ends_with($h, '.' . $d))) return preg_replace('/^www\./', '', $h) ?? $h; }
    throw new Falla('Este sitio no está autorizado para usar el chat');
}
/* responde al navegador de una vez y sigue trabajando (los avisos tardan) */
function outSigue(array $o, callable $f): void {
    $j = (string)json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ignore_user_abort(true);
    header('Content-Type: application/json; charset=utf-8'); header('Content-Length: ' . strlen($j)); header('Connection: close'); echo $j;
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request(); else { while (ob_get_level() > 0) @ob_end_flush(); flush(); }
    try { $f(); } catch (Throwable $e) { error_log('AcuiSuite chat: ' . $e->getMessage()); }
    exit;
}
function chatSupers(): array { return array_values(array_unique(array_merge(['admin'], socios()))); }
function chatVentas(): array { global $P; static $v = null; return $v ??= db()->query("SELECT usuario FROM {$P}usuarios WHERE cuenta_id=1 AND rol='ventas' AND activo=1")->fetchAll(PDO::FETCH_COLUMN); }
function chatEquipo(): array { return array_values(array_unique(array_merge(chatSupers(), chatVentas()))); }
function chatNomU(string $u): string { $x = $u === 'admin' ? admin() : (usuario($u) ?? []); return chatNomEquipo(['nombre' => (string)($x['nombre'] ?? ''), 'usuario' => $u]); }
/* el asesor de ventas ve los que nadie ha tomado y los suyos */
function chatVe(array $p, string $u): bool { return in_array($u, chatSupers(), true) || $p['atiendeU'] === $u || ($p['atiendeU'] === '' && in_array($p['estado'], ['nuevo', 'atendido'], true)) || ($p['estado'] === 'cerrado' && $p['atiende'] !== '' && $p['atiende'] === chatNomU($u)); }
/* si alguien ya lo atiende, los mensajes nuevos le suenan solo a esa persona; si se demora 3 minutos, vuelven a sonarles a todos */
function chatAvisa(array $p, string $texto, int $vez): void {
    $quienes = $p['estado'] === 'atendido' && $p['atiendeU'] !== '' && $vez === 1 ? [$p['atiendeU']] : array_values(array_filter(chatEquipo(), fn($u) => chatVe($p, $u)));
    $q = $p['nombre'] !== '' ? $p['nombre'] : 'Un visitante';
    avisarEquipos($quienes, ['t' => (str_starts_with($texto, '🛒') ? '💰 ¡Quiere comprar! ' : '') . ($vez >= 5 ? '⏰ Cliente esperando: ' : ($vez >= 2 ? '🔔 Sigue esperando: ' : '🙋 ')) . $q . ($p['ciudad'] !== '' ? ' · ' . $p['ciudad'] : ''),
        'c' => mb_substr((isset(PROGRAMAS[$p['prog'] ?? '']) ? PROGRAMAS[$p['prog']] . ' · ' : '') . 'desde ' . $p['sitio'] . "\n" . $texto, 0, 400), 'id' => 'chat' . $p['id'], 'u' => 'panel/?t=prospectos&chat=' . $p['id'], 'k' => 'chat']);
}

/* ---------- lado del visitante (sin sesión) ---------- */
function chatPublico(string $accion, array $r): void {
    global $P; $sitio = chatSitio(); $A = chatAjustes();
    if ($accion === 'chatAspecto') out(['ok' => true, 'd' => (object)chatApDatos($A['ap'])]);
    if ($accion === 'chatConfig') { $o = (['ok' => true, 'pide' => $A['datosIni'], 'inact' => (int)$A['inact'], 'activo' => (bool)$A['activo'], 'nombre' => $A['nombre'], 'firma' => $A['firma'], 'saludo' => $A['saludo'], 'datos' => $A['datos'], 'bot' => (bool)$A['bot']]); if (recordarToca()) outSigue($o, 'recordarCorre'); out($o); }
    if (!$A['activo']) throw new Falla('El chat no está disponible en este momento');
    if ($accion === 'chatPreguntas') out(['ok' => true, 'planes' => array_values(array_filter(array_map(fn($n, $v) => ['n' => $n, 'i' => planEmoji((string)$n), 'g' => str_contains(chatLimpia((string)$n), 'profesional') ? 'suite' : 'fish', 'd' => array_map(fn($x) => [$x[1], '$ ' . number_format($x[2], 0, ',', '.')], $v)], array_keys($tf = tarifas($A)), $tf), fn($x) => $x['d'])), 'T' => array_values(array_filter(array_map(fn($t) => ['id' => $t['id'], 't' => $t['t'], 'i' => $t['i'], 'g' => $t['g'], 'q' => array_map(fn($q) => ['id' => $q['id'], 'p' => str_replace('Acuisoft', 'AcuiSoft', $q['p']), 'g' => $q['g'], 'r' => chatVars($q['r'], $A)], $t['q'])], faqTemas()), fn($t) => $t['q']))]);
    if ($accion === 'chatEnviar') {
        if (trim((string)($r['web'] ?? '')) !== '') out(['ok' => true, 'llave' => '', 'm' => []]);   // casilla trampa: solo la llenan los robots
        $ip = chatIp(); $hace = fn(int $s) => gmdate('Y-m-d H:i:s', time() - $s);
        // abre la conversación de la persona, o la crea. «bot»: solo está escogiendo preguntas; «nuevo»: pidió una persona
        $abre = function (string $estado) use ($r, $ip, $hace, $sitio): array {
            global $P; $s = db()->prepare("SELECT COUNT(*) FROM {$P}prospectos WHERE iph=? AND estado='bloqueado' AND creado>?"); $s->execute([$ip, $hace(30 * 86400)]); if ((int)$s->fetchColumn()) throw new Falla('El chat no está disponible en este momento');
            if (!empty($r['llave'])) {
                $p = chatDeLlave($r); if ($p['estado'] === 'bloqueado') throw new Falla('El chat no está disponible en este momento');
                $s = db()->prepare("SELECT COUNT(*) FROM {$P}chatmsj WHERE pid=? AND de='v' AND creado>?"); $s->execute([$p['id'], $hace(600)]); if ((int)$s->fetchColumn() >= 80) throw new Falla('Vas muy rápido. Espera un momento.'); return $p;
            }
            $s = db()->prepare("SELECT COUNT(*) FROM {$P}prospectos WHERE iph=? AND creado>?"); $s->execute([$ip, $hace(3600)]); if ((int)$s->fetchColumn() >= 20) throw new Falla('Demasiadas conversaciones nuevas. Inténtalo más tarde.');
            $s = db()->prepare("SELECT COUNT(*) FROM {$P}prospectos WHERE creado>?"); $s->execute([$hace(3600)]); if ((int)$s->fetchColumn() >= 300) throw new Falla('El chat está muy ocupado. Inténtalo en unos minutos.');
            $co = strtolower(chatTx($r['correo'] ?? '', 120)); if (!correoValido($co)) throw new Falla('El correo no es válido');
            $cta = ''; $yo = empty($r['token']) && $sitio !== strtolower(preg_replace('/:\d+$/', '', servidor()) ?? '') ? null : sesion($r); if ($yo) { $c = cuenta((int)$yo['cuenta']); $cta = mb_substr(($c['nombre'] ?? '') . ' (' . $yo['usuario'] . ')', 0, 160); }
            db()->prepare("INSERT INTO {$P}prospectos (nombre,correo,ciudad,interes,sitio,pagina,cuenta,estado,creado,ultimo,visto,iph,prog) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([chatTx($r['nombre'] ?? '', 80), $co, chatTx($r['ciudad'] ?? '', 80), chatTx($r['interes'] ?? '', 80), $sitio, chatTx($r['pagina'] ?? '', 255), $cta, $estado, ahora(), ahora(), time(), $ip, progDe($r)]);
            return chatPro($GLOBALS['chatHecho']['p'] = (int)db()->lastInsertId());
        };
        if (($b = botAtiende($r, $A, $abre)) !== null) { if (empty($r['llave']) && !empty($b['llave'])) outSigue(['ok' => true] + $b, fn() => geoPone((int)$b['llave'])); out(['ok' => true] + $b); }
        $tx = chatTx($r['texto'] ?? '', 1500); if ($tx === '') throw new Falla('Escribe un mensaje');
        if (preg_match_all('#https?://|www\.#i', $tx) > 2) throw new Falla('El mensaje tiene demasiados enlaces');
        $co = strtolower(chatTx($r['correo'] ?? '', 120)); if ($co !== '' && !correoValido($co)) throw new Falla('El correo no es válido');
        $p = $abre('nuevo'); $id = (int)$p['id']; $no = chatTx($r['nombre'] ?? '', 80); $ci = chatTx($r['ciudad'] ?? '', 80); $pr = progDe($r);
        db()->prepare("UPDATE {$P}prospectos SET nombre=IF(CHAR_LENGTH(?)=0,nombre,?), correo=IF(CHAR_LENGTH(?)=0,correo,?), ciudad=IF(CHAR_LENGTH(?)=0,ciudad,?), prog=IF(CHAR_LENGTH(?)=0,prog,?), acepta=IF(?,1,acepta) WHERE id=?")->execute([$no, $no, $co, $co, $ci, $ci, $pr, $pr, !empty($r['acepta']) ? 1 : 0, $id]); $nuevo = $p['estado'] !== 'atendido'; $pide = empty($r['llave']) || in_array($p['estado'], ['bot', 'cerrado'], true);
        $vio = $pide ? botResumen($id) : ''; $mi = chatPon($id, 'v', $pide ? 'asesor' : '', $tx);
        // con alguien atendiendo llega un aviso normal; si nadie atiende, empieza la cuenta de 30 y 60 segundos
        db()->prepare("UPDATE {$P}prospectos SET ultimo=?, visto=?, escribe=0, sinleer=sinleer+1, interes=IF(CHAR_LENGTH(?)=0,interes,?), atiendeU=IF(estado IN ('cerrado','bot'),'',atiendeU), atiende=IF(estado IN ('cerrado','bot'),'',atiende), estado=IF(estado IN ('cerrado','bot'),'nuevo',estado), espera=IF(espera=0,?,espera), avisos=IF(espera=0 OR avisos=0,1,avisos) WHERE id=?")->execute([ahora(), time(), $in = mb_substr($vio, 0, 80), $in, time(), $id]);
        $p = chatPro($id); $avisa = (int)$p['avisos'] === 1 || !$nuevo;
        outSigue(['ok' => true, 'llave' => chatLlave($id), 'id' => $mi, 'bot' => false, 'pide' => $pide], function () use ($p, $tx, $avisa, $vio) { tgCliente($p, $tx . ($vio !== '' ? "\nConsultó: " . $vio : '')); if ($avisa) chatAvisa($p, $tx . ($vio !== '' ? "\nConsultó: " . $vio : ''), 1); geoPone((int)$p['id']); });
    }
    $p = chatDeLlave($r); $id = (int)$p['id'];
    if ($p['estado'] === 'bloqueado') throw new Falla('CHAT');
    if ($accion === 'chatDatos') {
        $co = strtolower(chatTx($r['correo'] ?? '', 120)); if ($co === '' || !correoValido($co)) throw new Falla('El correo no es válido');
        db()->prepare("UPDATE {$P}prospectos SET nombre=IF(CHAR_LENGTH(?)=0,nombre,?), correo=?, ciudad=IF(CHAR_LENGTH(?)=0,ciudad,?) WHERE id=?")->execute([$n = chatTx($r['nombre'] ?? '', 80), $n, $co, $c = chatTx($r['ciudad'] ?? '', 80), $c, $id]);
        chatPon($id, 'b', '', '✅ Listo, guardé tu correo. Si te tienes que ir, te respondemos ahí.'); out(['ok' => true]);
    }
    // el visitante termina la conversación, o dice cómo lo atendieron
    if ($accion === 'chatTerminar') {
        $nota = (int)($r['nota'] ?? 0);
        if ($nota) { if ($nota < 1 || $nota > 3) throw new Falla('Nota no válida'); $s = db()->prepare("SELECT COUNT(*) FROM {$P}chatmsj WHERE pid=? AND quien LIKE ? AND creado>?"); $s->execute([$id, 'c:%', gmdate('Y-m-d H:i:s', time() - 3600)]); if (!(int)$s->fetchColumn()) chatPon($id, 'v', 'c:' . $nota, [1 => '😕 Atención: mala', 2 => '😐 Atención: regular', 3 => '😊 Atención: buena'][$nota]); out(['ok' => true]); }
        if (!in_array($p['estado'], ['nuevo', 'atendido'], true)) out(['ok' => true]);
        $sol = !empty($r['solo']); chatPon($id, 'b', 'fin', $sol ? '⏱️ Conversación cerrada por inactividad.' : '✅ Conversación terminada.'); db()->prepare("UPDATE {$P}prospectos SET estado='cerrado', espera=0, avisos=0, escribe=0, sinleer=0, ultimo=? WHERE id=?")->execute([ahora(), $id]);
        outSigue(['ok' => true], function () use ($p, $id, $sol) { tgAlDia($id); tgAviso($p, $sol ? '⏱️ El chat con <b>' . tgH(tgNom($p)) . '</b> se cerró por inactividad.' : '✅ <b>' . tgH(tgNom($p)) . '</b> terminó la conversación.', '', true); if (!$sol) avisarEquipos(chatEquipo(), ['t' => '✅ Terminó el chat', 'c' => ($p['nombre'] ?: 'Un visitante') . ' terminó la conversación', 'id' => 'chat' . $id, 'u' => 'panel/?t=prospectos&chat=' . $id, 'k' => 'chatOk']); });
    }
    if ($accion === 'chatSinc') {
        $ya = time(); $tarde = [];
        db()->prepare("UPDATE {$P}prospectos SET visto=?, escribe=? WHERE id=?")->execute([$ya, !empty($r['escribe']) ? $ya : 0, $id]);
        // nadie ha respondido y el visitante sigue ahí: el aviso vuelve a sonar cada 15 segundos en el primer minuto, y a los 90 y 120
        if ((int)$p['espera'] > 0 && $p['estado'] !== 'atendido') foreach ([[1, 15], [2, 30], [3, 45], [4, 60], [5, 90], [6, 120]] as [$v, $s]) {
            if ((int)$p['avisos'] !== $v || $ya - (int)$p['espera'] < $s) continue;
            $u = db()->prepare("UPDATE {$P}prospectos SET avisos=? WHERE id=? AND avisos=?"); $u->execute([$v + 1, $id, $v]); if (!$u->rowCount()) break;
            if ($v === 2 || $v === 4) chatPon($id, 'b', '', $v === 2 ? '⏳ Ya le avisamos al asesor. Enseguida te atiende.' : ($p['correo'] === '' ? '📧 Los asesores están con otros clientes. Déjanos tu correo y te respondemos ahí, aunque cierres esta página.' : '📧 Los asesores están con otros clientes. Si te tienes que ir, te respondemos a tu correo.'));
            $tarde = [$v + 1]; break;
        }
        if ((int)$p['espera'] > 0 && $p['estado'] === 'atendido' && (int)$p['avisos'] < 9 && $ya - (int)$p['espera'] >= 180) { $u = db()->prepare("UPDATE {$P}prospectos SET avisos=9 WHERE id=? AND avisos<9"); $u->execute([$id]); if ($u->rowCount()) $tarde = [9]; }
        $p = chatPro($id);
        $o = ['ok' => true, 'm' => chatMsjs($id, (int)($r['desde'] ?? 0), false), 'estado' => $p['estado'], 'escribe' => $ya - (int)$p['escribeEq'] < 6, 'ahi' => $ya - (int)$p['verT'] < 45, 'sinCorreo' => $p['correo'] === ''];
        if ($tarde) { $s = db()->prepare("SELECT texto FROM {$P}chatmsj WHERE pid=? AND de='v' ORDER BY id DESC LIMIT 1"); $s->execute([$id]); $tx = (string)$s->fetchColumn(); outSigue($o, function () use ($p, $tx, $tarde) { chatAvisa($p, $tx, $tarde[0]); if (in_array($tarde[0], [5, 9], true)) tgCliente($p, $tx, $tarde[0]); }); }
        out($o);
    }
    out(['ok' => false, 'error' => 'Acción desconocida']);
}

/* ---------- lado del equipo (dueño y socios) ---------- */
function chatPubPro(array $p, string $yo = ''): array {
    $ya = time(); $de = $p['estado'] === 'atendido' && $p['atiendeU'] !== '';
    return ['id' => (int)$p['id'], 'nombre' => $p['nombre'], 'correo' => $p['correo'], 'ciudad' => $p['ciudad'], 'interes' => $p['interes'], 'prog' => PROGRAMAS[$p['prog'] ?? ''] ?? '', 'sitio' => $p['sitio'], 'pagina' => $p['pagina'], 'cuenta' => $p['cuenta'], 'estado' => $p['estado'], 'atiende' => $p['atiende'], 'mio' => $de && $p['atiendeU'] === $yo, 'otro' => $de && $p['atiendeU'] !== $yo, 'viendo' => $p['verU'] !== '' && $p['verU'] !== $yo && $ya - (int)$p['verT'] < 20 ? $p['verN'] : '',
        'creado' => $p['creado'], 'ultimo' => $p['ultimo'], 'ahi' => $ya - (int)$p['visto'] < 12, 'escribe' => $ya - (int)$p['escribe'] < 6, 'espera' => (int)$p['espera'] ? max(1, $ya - (int)$p['espera']) : 0, 'primera' => (int)$p['primera'], 'acepta' => (bool)($p['acepta'] ?? 0), 'pais' => (string)($p['pais'] ?? ''), 'lugar' => geoTexto($p), 'ip' => (string)($p['ipv'] ?? ''), 'recor' => (int)($p['recorT'] ?? 0), 'sinleer' => (int)$p['sinleer'], 'consulta' => (int)($p['consulta'] ?? 0) ? max(1, $ya - (int)$p['consulta']) : 0, 'consultaDe' => (int)($p['consulta'] ?? 0) ? chatNomU((string)$p['consultaU']) : '', 'miConsulta' => (int)($p['consulta'] ?? 0) && $p['consultaU'] === $yo] + (isset($p['txt']) ? ['txt' => (string)$p['txt'], 'de' => (string)$p['deU'], 'bot' => $p['deU'] === 'b' && $p['quU'] === 'bot'] : []);
}
/* cuenta los que le tocan a la persona: los que nadie ha tomado y los suyos */
function chatSinLeer(string $yo): int { global $P; try { $s = db()->prepare("SELECT COUNT(*) FROM {$P}prospectos WHERE sinleer>0 AND estado<>'bloqueado' AND (estado<>'atendido' OR atiendeU IN ('',?))" . (in_array($yo, chatSupers(), true) ? '' : " AND estado<>'cerrado'")); $s->execute([$yo]); $n = (int)$s->fetchColumn(); if (in_array($yo, chatSupers(), true)) { $s = db()->prepare("SELECT COUNT(*) FROM {$P}prospectos WHERE consulta>0 AND consultaU<>? AND NOT (sinleer>0 AND (estado<>'atendido' OR atiendeU IN ('',?)))"); $s->execute([$yo, $yo]); $n += (int)$s->fetchColumn(); } return $n; } catch (Throwable $e) { return 0; } }
function chatNomEquipo(array $yo): string { $n = trim((string)$yo['nombre']); return $n !== '' ? $n : ($yo['usuario'] === 'admin' ? 'Administrador' : (string)$yo['usuario']); }
/* ---------- respuestas rápidas: lo último que preguntó la persona → las que mejor sirven ---------- */
/* solo el último mensaje sin contestar. Si es muy corto («y con 10?»), se une con el anterior. La bienvenida no cuenta como respuesta */
function chatUltima(array $ms): string {
    $u = []; $hola = false; foreach (array_reverse($ms) as $m) { if (!empty($m['hola'])) $hola = true; if ($m['de'] === 'e' && empty($m['hola'])) break; if ($m['de'] !== 'v' || preg_match('/^(u:|p:|g:|c:|d:)/', (string)($m['q'] ?? '')) || ($m['q'] ?? '') === 'asesor' && chatPidePersona((string)$m['x'])) continue; $u[] = (string)$m['x']; if (count($u) > 1 || count(faqPalabras($u[0])) > 1 || chatCortes($u[0]) === 2) break; }
    if ($hola && count($u) === 1 && chatCortes($u[0]) === 1) return '';   // solo saludó y ya recibió la bienvenida
    return trim(implode(' ', array_reverse($u)));
}
/* 1 = solo saluda, 2 = solo agradece o se despide, 0 = otra cosa */
function chatCortes(string $t): int { $w = chatLlano($t); return preg_match('/^ ((hola|buenas|buenos|buen|dia|dias|tardes|noches|que|tal|como|estan|esta|saludos) )+$/', $w) ? 1 : (preg_match('/^ ((ok|okey|vale|listo|perfecto|muchas|mil|gracias|chao|adios|muy|amable|bueno|bien|hasta|luego) )+$/', $w) ? 2 : 0); }
/* «Título | respuesta | palabras», una por línea */
function chatLineas(string $t, string $de = ''): array {
    $L = []; foreach (preg_split('/\r?\n/', $t) as $x) { $q = array_map('trim', explode('|', $x)); $q[0] = ltrim($q[0], "* \t"); if ($q[0] === '') continue; $r = count($q) > 1 ? $q[1] : $q[0]; if ($r !== '') $L[] = ['t' => count($q) > 1 ? $q[0] : mb_substr($q[0], 0, 34), 'r' => $r, 'k' => array_values(array_filter(array_map(fn($y) => trim(chatLlano($y)), explode(',', str_replace(';', ',', $q[2] ?? ''))))), 'de' => $de]; }
    return $L;
}
function chatMioLlave(string $u): string { return 'chatMio:' . substr(hash('sha256', $u), 0, 24); }
/* lo propio de cada asesor: su bienvenida y sus respuestas */
function chatMio(string $u): array { $m = json_decode((string)meta(chatMioLlave($u), '{}'), true); return ['bienv' => (string)($m['bienv'] ?? ''), 'rapidas' => (string)($m['rapidas'] ?? '')]; }
/* pone el nombre, el saludo según la hora de Colombia y los precios */
function chatArma(string $t, array $p, array $A, string $ayuda = '¿En qué te ayudo?'): string {
    $n = trim((string)($p['nombre'] ?? '')) !== '' ? (string)(preg_split('/\s+/', trim((string)$p['nombre']))[0] ?? '') : ''; $h = (int)gmdate('G', time() - 5 * 3600);
    $t = (string)preg_replace_callback('/,?\s*\{nombre\}/u', fn($m) => $n !== '' ? str_replace('{nombre}', $n, $m[0]) : '', $t);
    return trim(str_replace(['{planes}', '{tarifas}', '{saludo}', '{firma}', '{ayuda}'], [(string)$A['tarifasTx'], (string)$A['tarifasTx'], $h >= 5 && $h < 12 ? 'Buenos días' : ($h >= 12 && $h < 19 ? 'Buenas tardes' : 'Buenas noches'), (string)$A['firma'], $ayuda], $t));
}
/* las que sirven para esa pregunta, de mejor a peor: las mías, las del equipo y las del banco de AcuiBoot */
function chatMejores(string $u, array $p, string $yo, int $max = 3, float $min = .3): array {
    if ($u === '') return []; $A = chatAjustes(); $w = chatLlano($u); $L = []; $solo = chatCortes($u) > 0;
    foreach (array_merge(chatLineas(chatMio($yo)['rapidas'], 'mia'), chatLineas((string)$A['rapidas'])) as $i => $x) { $n = 0; foreach ($x['k'] as $k) if (str_contains($w, " $k ")) $n++; if ($n && ($solo || !preg_match('/^(saludo|despedida)$/i', $x['t']))) $L[] = ['t' => $x['t'], 'r' => chatArma($x['r'], $p, $A), 's' => min(.95, ($x['de'] === 'mia' ? .72 : .5) + .16 * ($n - 1) + .1 * $n / max(1, count(faqPalabras($u)))) - $i / 10000]; }
    if (!$solo) foreach (faqBusca($u, $max, (string)($p['prog'] ?? '')) as $x) $L[] = ['t' => $x[0]['p'], 'r' => chatVars($x[0]['r'], $A), 's' => $x[1]];
    usort($L, fn($a, $b) => $b['s'] <=> $a['s']); $L = array_filter($L, fn($x) => $x['s'] >= $min); return array_map(fn($x) => ['t' => $x['t'], 'r' => $x['r']], array_slice(array_values($L), 0, $max));
}
/* en la lista de chats: la última pregunta de quien espera y la mejor respuesta, para contestar sin abrir */
function chatTarjetas(array $L, string $yo): array {
    global $P; $I = []; foreach ($L as $p) if (count($I) < 15 && ($p['estado'] === 'nuevo' || ($p['estado'] === 'atendido' && in_array($p['atiendeU'], ['', $yo], true))) && (int)$p['espera'] > 0) $I[(int)$p['id']] = $p; if (!$I) return [];
    $M = []; foreach (db()->query("SELECT id,pid,de,quien,texto FROM {$P}chatmsj WHERE pid IN (" . implode(',', array_keys($I)) . ") AND de IN ('v','e') ORDER BY id DESC LIMIT 600") as $m) $M[(int)$m['pid']][] = ['de' => $m['de'], 'x' => $m['texto'], 'q' => $m['quien']] + (str_starts_with((string)$m['quien'], 'hola:') ? ['hola' => 1] : []);
    $o = []; foreach ($I as $i => $p) { $u = chatUltima(array_reverse($M[$i] ?? [])); if ($u === '') continue; $s = chatMejores($u, $p, $yo, 1, .45); $o[$i] = ['preg' => mb_substr($u, 0, 300)] + ($s ? ['sg' => $s[0]] : []); } return $o;
}
/* la bienvenida sale al tocar Atender; la de cada asesor manda sobre la general */
function chatBienvenida(array $p, string $yo): string {
    $A = chatAjustes(); if (!$A['bienv']) return ''; $t = chatMio($yo)['bienv']; if ($t === '') $t = (string)$A['bienvTx']; if ($t === '') return '';
    return chatTx(chatArma($t, $p, $A, count(faqPalabras(chatUltima(chatMsjs((int)$p['id'], 0, true)))) ? 'Ya reviso tu pregunta y te respondo.' : '¿En qué te ayudo?'), 600);
}
/* frases de la 2.3.0 para quien ya tenía guardada su lista: se agregan una sola vez */
const CHAT_FRASES = ["*Ya lo reviso | 🔍 Ya lo reviso y te cuento en un momento. | ", "*¿Algo más? | 😊 ¿Te ayudo en algo más? | "];
function chatFrasesNuevas(): void {
    if (meta('chatFrases', '') === '1') return; setMeta('chatFrases', '1'); $g = json_decode((string)meta('chatAjustes', '{}'), true) ?: []; if (trim((string)($g['rapidas'] ?? '')) === '') return;
    $t = (string)$g['rapidas']; $ya = array_map(fn($x) => mb_strtolower($x['t']), chatLineas($t)); foreach (CHAT_FRASES as $f) if (!in_array(mb_strtolower(ltrim(trim(explode('|', $f)[0]), '* ')), $ya, true)) $t .= "\n" . $f; $g['rapidas'] = mb_substr($t, 0, 12000); setMeta('chatAjustes', (string)json_encode($g, JSON_UNESCAPED_UNICODE));
}
/* «Mis respuestas»: ver, guardar todas, o agregar una (para mí o para todo el equipo) */
function chatLimpiaLinea(string $t, int $n): string { return trim((string)preg_replace('/\s*[\r\n|]+\s*/u', ' ', chatTx($t, $n))); }
function chatMioAgrega(string $u, string $l): array { $m = chatMio($u); if (count(chatLineas($m['rapidas'])) >= 60) throw new Falla('Ya tienes 60 respuestas. Quita alguna en Mis respuestas.'); $m['rapidas'] = trim($m['rapidas'] . "\n" . $l); setMeta(chatMioLlave($u), (string)json_encode($m, JSON_UNESCAPED_UNICODE)); return $m; }
/* palabras de la pregunta que sirven para reconocerla la próxima vez */
function chatClaves(string $t): string { $no = explode(' ', 'para como cual cuanto cuantos cuando donde esta este esto tiene tienen tengo puede puedo quiero quisiera necesito hola buenas buenos dias tardes noches gracias favor usted ustedes sobre desde hasta porque solo tambien algo mucho seria hacer'); return implode(',', array_slice(array_values(array_unique(array_filter(explode(' ', trim(chatLlano($t))), fn($w) => strlen($w) > 3 && !in_array($w, $no, true)))), 0, 5)); }
function chatMioAccion(string $u, bool $ven, array $r): void {
    $m = chatMio($u); $h = (string)($r['que'] ?? '');
    if ($h === 'guarda') {
        $L = []; foreach (array_slice(is_array($r['L'] ?? null) ? $r['L'] : [], 0, 60) as $x) { $t = chatLimpiaLinea((string)($x['t'] ?? ''), 60); $y = chatLimpiaLinea((string)($x['r'] ?? ''), 1200); if ($y === '') continue; $L[] = ($t !== '' ? $t : mb_substr($y, 0, 34)) . ' | ' . $y . ' | ' . chatLimpiaLinea((string)($x['k'] ?? ''), 200); }
        $m = ['bienv' => chatLimpiaLinea((string)($r['bienv'] ?? ''), 300), 'rapidas' => implode("\n", $L)]; setMeta(chatMioLlave($u), (string)json_encode($m, JSON_UNESCAPED_UNICODE));
    } elseif ($h === 'agrega') {
        $t = chatLimpiaLinea((string)($r['t'] ?? ''), 60); $y = chatLimpiaLinea((string)($r['r'] ?? ''), 1200); if ($t === '' || $y === '') throw new Falla('Escribe el título y la respuesta'); $l = "$t | $y | " . chatLimpiaLinea((string)($r['k'] ?? ''), 200);
        if (!empty($r['equipo'])) {
            if ($ven) throw new Falla('Las respuestas del equipo las cambia un super usuario'); $g = json_decode((string)meta('chatAjustes', '{}'), true) ?: []; $z = trim((string)($g['rapidas'] ?? '')) !== '' ? (string)$g['rapidas'] : (string)chatAjustes()['rapidas'];
            if (mb_strlen($z . $l) > 12000) throw new Falla('La lista del equipo está llena. Quita alguna en Ajustes › Precios y respuestas.'); $g['rapidas'] = $z . "\n" . $l; setMeta('chatAjustes', (string)json_encode($g, JSON_UNESCAPED_UNICODE));
        } else $m = chatMioAgrega($u, $l);
    }
    out(['ok' => true, 'mias' => $m]);
}
/* responder y tomar un chat: lo usan el Panel y Telegram */
function chatEscribe(array $p, string $uo, string $quien, string $tx): array {
    global $P; $id = (int)$p['id']; if ($tx === '') throw new Falla('Escribe un mensaje');
    if ($p['estado'] === 'atendido' && !in_array($p['atiendeU'], ['', $uo], true)) throw new Falla('Lo atiende ' . $p['atiende'] . '. Toca «Atenderlo yo» para responder tú.');
    $mi = chatPon($id, 'e', $quien, $tx); $ya = time(); $lejos = $ya - (int)$p['visto'] > 25 && $p['correo'] !== '' && $ya - (int)$p['correoEnv'] > 180;
    db()->prepare("UPDATE {$P}prospectos SET ultimo=?, estado=IF(estado='bloqueado',estado,'atendido'), atiende=?, atiendeU=?, primera=IF(primera=0 AND espera>0,GREATEST(1,?-espera),primera), espera=0, avisos=0, sinleer=0, escribeEq=0, correoEnv=IF(?,?,correoEnv) WHERE id=?")->execute([ahora(), $quien, $uo, $ya, $lejos ? 1 : 0, $ya, $id]);
    $e = 'no'; if ($lejos) { try { chatCorreo($p, $tx); $e = 'si'; } catch (Throwable $x) { $e = 'mal'; db()->prepare("UPDATE {$P}prospectos SET correoEnv=0 WHERE id=?")->execute([$id]); } }
    return ['id' => $mi, 'correo' => $e, 'toma' => $p['estado'] !== 'atendido'];
}
/* «pasar» es tomar a propósito el cliente que atiende el socio; sin eso, gana el primero que lo toque */
function chatToma(array $p, string $uo, string $quien, bool $pasa, bool $hola = false): bool {
    global $P; $id = (int)$p['id']; $u = db()->prepare("UPDATE {$P}prospectos SET estado='atendido', atiende=?, atiendeU=?, avisos=0 WHERE id=? AND estado<>'bloqueado' AND atiendeU<>? AND (estado<>'atendido' OR atiendeU=''" . ($pasa ? ' OR 1=1' : '') . ')'); $u->execute([$quien, $uo, $id, $uo]); $si = $u->rowCount() > 0;
    if (!$si) { $q = chatPro($id); if ($q['estado'] === 'atendido' && $q['atiendeU'] !== $uo) throw new Falla($q['atiende'] . ' lo tomó primero'); if ($q['estado'] !== 'atendido') { db()->prepare("UPDATE {$P}prospectos SET estado='atendido', avisos=0 WHERE id=? AND estado<>'bloqueado'")->execute([$id]); $si = true; } }
    if ($si && $p['estado'] !== 'atendido') { $b = $hola && $p['estado'] === 'nuevo' ? chatBienvenida($p, $uo) : ''; if ($b !== '') chatPon($id, 'e', 'hola:' . $quien, $b); else chatPon($id, 'b', $quien, '🙋 Ya estás hablando con un asesor del equipo.'); } return $si;
}
/* ---------- dentro del equipo: preguntar, responder y pasar. Son notas con de='n': el cliente nunca las recibe ---------- */
function chatConsulta(array $p, string $u, string $quien, string $tx, bool $avisa): callable {
    global $P; $id = (int)$p['id']; if (in_array($p['estado'], ['bloqueado', 'cerrado'], true)) throw new Falla('Esa conversación ya terminó'); if ($p['estado'] === 'atendido' && !in_array($p['atiendeU'], ['', $u], true)) throw new Falla('Lo atiende ' . $p['atiende']);
    $a = array_values(array_diff(chatSupers(), [$u])); if (!$a) throw new Falla('No hay otro super usuario a quien preguntarle'); $toma = $p['estado'] === 'nuevo' && chatToma($p, $u, $quien, false);
    if ($avisa) chatEscribe((array)chatPro($id), $u, $quien, '⏳ Dame un momento, lo confirmo con el equipo y ya te respondo.');
    chatPon($id, 'n', 'q:' . $quien, $tx); db()->prepare("UPDATE {$P}prospectos SET consulta=?, consultaU=? WHERE id=?")->execute([time(), $u, $id]);
    return function () use ($p, $u, $quien, $tx, $a, $toma) { if ($toma) chatTomado($p, $u, $quien); avisarEquipos($a, ['t' => '❓ ' . $quien . ' pregunta', 'c' => 'Sobre ' . tgNom($p) . ': ' . mb_substr($tx, 0, 300), 'id' => 'chat' . $p['id'], 'u' => 'panel/?t=prospectos&chat=' . $p['id'], 'k' => 'chat']); tgConsulta($p, $quien, $tx, $a); };
}
function chatRespondeConsulta(array $p, string $u, string $quien, string $tx): callable {
    global $P; $id = (int)$p['id']; $a = (string)($p['consultaU'] ?? ''); if (!in_array($u, chatSupers(), true)) throw new Falla('Las consultas las responde un super usuario'); if ($a === '') throw new Falla('Esa conversación no tiene preguntas del equipo');
    $mi = chatPon($id, 'n', 'r:' . $quien, $tx); db()->prepare("UPDATE {$P}prospectos SET consulta=0, sinleer=GREATEST(sinleer,1) WHERE id=?")->execute([$id]);
    return function () use ($p, $u, $a, $quien, $tx, $mi) { if ($a === $u) return; avisarEquipos([$a], ['t' => '💡 ' . $quien . ' te respondió', 'c' => 'Sobre ' . tgNom($p) . ': ' . mb_substr($tx, 0, 300), 'id' => 'chat' . $p['id'], 'u' => 'panel/?t=prospectos&chat=' . $p['id'], 'k' => 'chat']); tgRespuesta($p, $quien, $tx, $a, $mi); };
}
function chatPasa(array $p, string $u, string $quien, string $a, string $mot): callable {
    global $P; $id = (int)$p['id']; if (!in_array($p['estado'], ['nuevo', 'atendido'], true)) throw new Falla('Esa conversación ya terminó'); if ($a === $u) throw new Falla('Ese chat ya lo atiendes tú'); if ($a !== '' && !in_array($a, chatEquipo(), true)) throw new Falla('Esa persona no atiende el chat');
    if ($p['estado'] === 'atendido' && !in_array($p['atiendeU'], ['', $u], true) && !in_array($u, chatSupers(), true)) throw new Falla('Lo atiende ' . $p['atiende']);
    $na = $a !== '' ? chatNomU($a) : ''; $s = db()->prepare("UPDATE {$P}prospectos SET estado=?, atiende=?, atiendeU=?, espera=?, avisos=1, sinleer=GREATEST(sinleer,1), consulta=0, escribeEq=0 WHERE id=? AND atiendeU=? AND estado=?"); $s->execute([$a !== '' ? 'atendido' : 'nuevo', $na, $a, time(), $id, $p['atiendeU'], $p['estado']]); if (!$s->rowCount()) throw new Falla('El chat cambió mientras lo pasabas. Míralo otra vez.');
    chatPon($id, 'n', 'p:' . $quien, 'Pasó el chat a ' . ($a !== '' ? $na : 'cualquiera del equipo') . ($mot !== '' ? '. ' . $mot : '.')); chatPon($id, 'b', 'pasa', '🙋 Te va a atender otra persona del equipo. Ya puede ver lo que conversamos.');
    $q = $a !== '' ? [$a] : array_values(array_diff(chatEquipo(), [$u])); return function () use ($id, $quien, $mot, $q) { $p = (array)chatPro($id); avisarEquipos($q, ['t' => '↪️ ' . $quien . ' te pasó un chat', 'c' => tgNom($p) . ($mot !== '' ? ': ' . $mot : ''), 'id' => 'chat' . $id, 'u' => 'panel/?t=prospectos&chat=' . $id, 'k' => 'chat']); tgAlDia($id); tgPasado($p, $quien, $mot, $q); };
}
function chatTomado(array $p, string $uo, string $quien): void { avisarEquipos(chatEquipo(), ['t' => '✓ Lo atiende ' . $quien, 'c' => 'Chat con ' . ($p['nombre'] ?: 'un visitante'), 'id' => 'chat' . $p['id'], 'u' => 'panel/?t=prospectos&chat=' . $p['id'], 'k' => 'chatOk']); tgAviso($p, '✓ A <b>' . tgH(tgNom($p)) . '</b> lo atiende ' . tgH($quien) . '.', $uo); tgAlDia((int)$p['id']); }
function chatPanel(array $yo, string $accion, array $r): void {
    global $P; $ven = esVentas($yo); if ($ven) soloChat($yo); else soloDueno($yo); $id = (int)($r['id'] ?? 0); $quien = chatNomEquipo($yo); $uo = (string)$yo['usuario'];
    if ($accion === 'prospectoBusca') { $q = chatTx($r['q'] ?? '', 200); out(['ok' => true, 'L' => mb_strlen($q) < 3 ? [] : array_map(fn($x) => ['t' => $x[0]['p'], 'r' => chatVars($x[0]['r'], chatAjustes())], array_values(array_filter(faqBusca($q, 8, (string)($r['prog'] ?? '')), fn($x) => $x[1] >= .3)))]); }
    if ($accion === 'prospectos') {
        chatFrasesNuevas();
        $L = db()->query("SELECT p.*, (SELECT texto FROM {$P}chatmsj m WHERE m.pid=p.id ORDER BY m.id DESC LIMIT 1) txt, (SELECT de FROM {$P}chatmsj m WHERE m.pid=p.id ORDER BY m.id DESC LIMIT 1) deU, (SELECT quien FROM {$P}chatmsj m WHERE m.pid=p.id ORDER BY m.id DESC LIMIT 1) quU FROM {$P}prospectos p WHERE p.estado<>'bot'" . ($ven ? ' AND (p.atiendeU=' . db()->quote($uo) . " OR (p.atiendeU='' AND p.estado IN ('nuevo','atendido')) OR (p.estado='cerrado' AND p.atiende=" . db()->quote($quien) . '))' : '') . " ORDER BY " . ($ven ? '' : '(p.consulta>0 AND p.consultaU<>' . db()->quote($uo) . ') DESC, ') . "(p.espera>0 AND p.estado='nuevo') DESC, (p.estado='atendido' AND p.atiendeU<>'' AND p.atiendeU<>" . db()->quote($uo) . "), p.ultimo DESC LIMIT 300")->fetchAll();
        $s = db()->prepare("SELECT COUNT(*) FROM {$P}avisos WHERE tipo='web' AND usuario=?"); $s->execute([$yo['usuario']]);
        $sg = chatTarjetas($L, $uo); out(['ok' => true, 'L' => array_map(fn($x) => ($ven ? ['ip' => ''] : []) + chatPubPro($x, $uo) + ($sg[(int)$x['id']] ?? []), $L), 'avisos' => (int)$s->fetchColumn(), 'mias' => chatMio($uo), 'ajustes' => $ven ? array_intersect_key(chatAjustes(), ['nombre' => 1, 'firma' => 1, 'rapidas' => 1, 'tarifasTx' => 1, 'bienv' => 1, 'bienvTx' => 1]) : chatAjustes(), 'equipo' => array_values(array_map(fn($u) => ['u' => $u, 'n' => chatNomU($u), 'v' => in_array($u, chatVentas(), true), 'tg' => !empty(tgGente()[$u]['chat'])], array_filter(chatEquipo(), fn($u) => $u !== $uo)))]);
    }
    if ($accion === 'chatAjustesSet') {
        $n = is_array($r['ajustes'] ?? null) ? $r['ajustes'] : []; $g = [];
        foreach (['nombre' => 40, 'firma' => 60, 'saludo' => 300, 'tarifas' => 600, 'datos' => 200, 'sitios' => 600, 'rapidas' => 12000] as $k => $m) $g[$k] = trim(mb_substr((string)($n[$k] ?? ''), 0, $m));
        foreach (['datos'] as $k) if ($g[$k] !== '' && !preg_match('#^https://#i', $g[$k])) throw new Falla('Los enlaces deben empezar por https://');
        $g['activo'] = !empty($n['activo']); $g['bot'] = !empty($n['bot']); $g['bienv'] = array_key_exists('bienv', $n) ? !empty($n['bienv']) : chatAjustes()['bienv']; $g['bienvTx'] = trim(mb_substr((string)($n['bienvTx'] ?? chatAjustes()['bienvTx']), 0, 300)); $g['datosIni'] = in_array($n['datosIni'] ?? '', ['si', 'fijo', 'no'], true) ? $n['datosIni'] : chatAjustes()['datosIni']; $g['inact'] = in_array((string)($n['inact'] ?? ''), ['15', '30', '60', 'no'], true) ? (string)$n['inact'] : chatAjustes()['inact']; $g['rec'] = is_array($n['rec'] ?? null) ? recLimpia($n['rec']) : chatAjustes()['rec']; $g['ap'] = chatAp(is_array($n['ap'] ?? null) ? $n['ap'] : chatAjustes()['ap']); setMeta('chatAjustes', (string)json_encode($g, JSON_UNESCAPED_UNICODE)); out(['ok' => true, 'ajustes' => chatAjustes()]);
    }
    if ($accion === 'prospectoMio') chatMioAccion($uo, $ven, $r);
    $p = chatPro($id); if (!$p) throw new Falla('Esa conversación ya no existe'); if (!chatVe($p, $uo)) throw new Falla('Ese chat lo atiende otra persona del equipo');
    if ($accion === 'prospecto') {
        db()->prepare("UPDATE {$P}prospectos SET sinleer=IF(estado='atendido' AND atiendeU NOT IN ('',?),sinleer,0), escribeEq=IF(?,?,escribeEq), verN=IF(verU IN ('',?) OR verT<?,?,verN), verT=IF(verU IN ('',?) OR verT<?,?,verT), verU=IF(verU IN ('',?) OR verT=?,?,verU) WHERE id=?")->execute([$uo, !empty($r['escribe']) ? 1 : 0, $t = time(), $uo, $t - 20, $quien, $uo, $t - 20, $t, $uo, $t, $uo, $id]);
        out(['ok' => true, 'p' => ($ven ? ['ip' => ''] : []) + chatPubPro($pa = chatPro($id), $uo), 'm' => $ms = chatMsjs($id, (int)($r['desde'] ?? 0), true), 'sug' => chatMejores(chatUltima((int)$r['desde'] ? chatMsjs($id, 0, true) : $ms), $pa, $uo)]);
    }
    if ($accion === 'prospectoAtender') {
        $si = chatToma($p, $uo, $quien, !$ven && !empty($r['pasar']), empty($r['pasar']));
        outSigue(['ok' => true, 'p' => chatPubPro(chatPro($id), $uo)], function () use ($si, $p, $uo, $quien, $id) { if ($si) chatTomado($p, $uo, $quien); else tgAlDia($id); });
    }
    if ($accion === 'prospectoEscribir') {
        $tx = chatTx($r['texto'] ?? '', 3000); if ($tx === '') throw new Falla('Escribe un mensaje');
        $e = chatEscribe($p, $uo, $quien, $tx);
        outSigue(['ok' => true, 'id' => $e['id'], 'correo' => $e['correo']], function () use ($e, $p, $uo, $quien) { if ($e['toma']) chatTomado($p, $uo, $quien); });
    }
    if ($accion === 'prospectoConsulta') {
        $tx = chatTx($r['texto'] ?? '', 2000); if (mb_strlen($tx) < 2) throw new Falla(empty($r['resp']) ? 'Escribe tu pregunta' : 'Escribe la respuesta');
        if (!empty($r['resp'])) { if ($ven) throw new Falla('Las consultas las responde un super usuario'); $f = chatRespondeConsulta($p, $uo, $quien, $tx); } else $f = chatConsulta($p, $uo, $quien, $tx, !empty($r['avisa'])); outSigue(['ok' => true], $f);
    }
    if ($accion === 'prospectoPasar') { $f = chatPasa($p, $uo, $quien, (string)($r['para'] ?? ''), chatTx($r['motivo'] ?? '', 300)); outSigue(['ok' => true], $f); }
    if ($accion === 'prospectoEstado') { $e = (string)($r['estado'] ?? ''); if ($ven && $e !== 'cerrado') throw new Falla('Solo un super usuario puede hacer esto'); if (!in_array($e, ['cerrado', 'bloqueado', 'atendido'], true)) throw new Falla('Estado no válido'); db()->prepare("UPDATE {$P}prospectos SET estado=?, atiende=IF(?='atendido',?,atiende), atiendeU=IF(?='atendido',?,''), espera=0, avisos=0, sinleer=0, consulta=0 WHERE id=?")->execute([$e, $e, $quien, $e, $uo, $id]); outSigue(['ok' => true], fn() => tgAlDia($id)); }
    if ($accion === 'prospectoBorrar') { db()->prepare("DELETE FROM {$P}chatmsj WHERE pid=?")->execute([$id]); db()->prepare("DELETE FROM {$P}prospectos WHERE id=?")->execute([$id]); outSigue(['ok' => true], fn() => tgAlDia($id)); }
    out(['ok' => false, 'error' => 'Acción desconocida']);
}
/* el visitante ya no está en la página: la respuesta le llega al correo, con un enlace para seguir */
function chatCorreo(array $p, string $tx): void {
    $a = ajustesCorreo(); $A = chatAjustes(); $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); $u = urlSuite() . '#chat=' . chatLlave((int)$p['id']); $a['nombre'] = $A['firma'];
    $h = '<!DOCTYPE html><html><body style="margin:0;background:#edf3f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#13283a"><div style="max-width:560px;margin:0 auto;padding:24px 14px"><div style="background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0);color:#fff;border-radius:16px 16px 0 0;padding:18px 24px;font-size:20px;font-weight:800">' . $e($A['firma']) . '</div>'
       . '<div style="background:#fff;border:1px solid #d5e1ea;border-top:0;border-radius:0 0 16px 16px;padding:22px 24px"><p style="font-size:16px">Hola' . ($p['nombre'] !== '' ? ' <b>' . $e($p['nombre']) . '</b>' : '') . ', respondimos tu mensaje:</p><p style="background:#eaf3fd;border-radius:12px;padding:14px 16px;line-height:1.5">' . nl2br($e($tx)) . '</p>'
       . '<p style="text-align:center;margin:22px 0"><a href="' . $e($u) . '" style="display:inline-block;background:#0d58b0;color:#fff;text-decoration:none;font-weight:700;padding:13px 26px;border-radius:12px">Seguir la conversación</a></p><p style="font-size:13px;color:#4f6370">Responde desde ese botón. El enlace es solo tuyo: no lo compartas.</p></div></div></body></html>';
    enviarCorreo($a, $p['correo'], $p['nombre'], 'Respondimos tu mensaje · ' . $A['firma'], $h, "Hola {$p['nombre']}, respondimos tu mensaje:\n\n$tx\n\nSigue la conversación aquí: $u\n");
}
