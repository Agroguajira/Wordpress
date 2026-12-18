<?php
/*
 * AcuiSuite · Control de acceso
 * Las herramientas solo se abren si la persona ya entró con su usuario y contraseña
 * en la pantalla de inicio de AcuiSuite, y su usuario y su cuenta están activos.
 * No hace falta editar este archivo.
 */
declare(strict_types=1);

function acuisuite_usuario(): ?array {
    $tok = (string)($_COOKIE['acuisuite'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $tok)) return null;
    $CFG = @include __DIR__ . '/config.php';
    if (!is_array($CFG)) return null;
    $P = preg_replace('/[^a-z0-9_]/i', '', (string)($CFG['prefijo'] ?? 'av_'));
    try {
        $db = new PDO('mysql:host=' . ($CFG['db_servidor'] ?? 'localhost') . ';dbname=' . ($CFG['db_nombre'] ?? '') . ';charset=utf8mb4',
            (string)($CFG['db_usuario'] ?? ''), (string)($CFG['db_clave'] ?? ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $s = $db->prepare("SELECT usuario FROM {$P}sesiones WHERE token = ?");
        $s->execute([hash('sha256', $tok)]);
        $usuario = $s->fetchColumn();
        if ($usuario === false) return null;
        if ($usuario === 'admin') return ['usuario' => 'admin', 'rol' => 'super', 'dueno' => true];
        $s = $db->prepare("SELECT u.rol, u.activo, c.activo AS cuenta_activa FROM {$P}usuarios u LEFT JOIN {$P}cuentas c ON c.id = u.cuenta_id WHERE u.usuario = ?");
        $s->execute([$usuario]);
        $r = $s->fetch();
    } catch (Throwable $e) {
        return null;
    }
    if (!$r || !(int)$r['activo'] || ($r['cuenta_activa'] !== null && !(int)$r['cuenta_activa'])) return null;
    return ['usuario' => $usuario, 'rol' => (string)$r['rol'], 'dueno' => false];
}

/* 1.5.71: herramientas de cada nivel en las cuentas de clientes. Los demás niveles abren todas */
const ACUI_SOLO = ['tecnico' => ['acuivisita', 'acuiagua', 'acuifeed', 'acuiform', 'acuivol'], 'empleado' => ['acuiagua'], 'ventas' => ['panel']];
/* Entrega la herramienta, o manda a la pantalla de acceso si no ha entrado.
   $roles: niveles que pueden abrirla (vacío = todos). */
function acuisuite_pagina(string $archivo, string $volver, array $roles = []): void {
    header('Cache-Control: no-cache, private');
    header('X-Content-Type-Options: nosniff');
    $u = acuisuite_usuario();
    if (!$u) {
        header('Location: ../?entrar=1&volver=' . rawurlencode($volver), true, 302);
        exit;
    }
    $solo = ACUI_SOLO[$u['rol']] ?? null;
    if (($roles && !in_array($u['rol'], $roles, true)) || ($solo !== null && !in_array(basename(dirname($archivo)), $solo, true))) {
        header('Location: ../', true, 302);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    readfile($archivo);
}
