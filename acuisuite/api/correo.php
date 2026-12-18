<?php
/*
 * AcuiSuite · Envío de correos por SMTP (por ejemplo, el correo de tu dominio en Hostinger).
 * Sin librerías externas. No hace falta editar este archivo.
 */
declare(strict_types=1);

function enviarCorreo(array $a, string $para, string $paraNombre, string $asunto, string $html, string $texto): void {
    $de = trim((string)($a['remitente'] ?? ''));
    if ($de === '' || !filter_var($de, FILTER_VALIDATE_EMAIL)) throw new Exception('Falta configurar el correo remitente (Panel › Correo de bienvenida)');
    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) throw new Exception('Correo de destino no válido');
    $deNombre = (string)($a['nombre'] ?? 'AcuiSuite');
    $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
    $dominio = substr(strrchr($de, '@') ?: '@localhost', 1);
    $limite = 'acui_' . bin2hex(random_bytes(8));
    $cab = [
        'Date: ' . date('r'),
        'From: ' . $enc($deNombre) . " <$de>",
        'To: ' . ($paraNombre !== '' ? $enc($paraNombre) . ' ' : '') . "<$para>",
        'Subject: ' . $enc($asunto),
        'Message-ID: <' . bin2hex(random_bytes(12)) . "@$dominio>",
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"$limite\"",
    ];
    $cuerpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texto))
            . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
            . "--$limite--\r\n";
    $clave = (string)($a['clave'] ?? '');
    if ($clave === '') {
        // sin contraseña SMTP: usa la función mail() del hosting
        $h = array_filter($cab, fn($l) => !preg_match('/^(To|Subject):/', $l));
        if (!@mail($para, $enc($asunto), $cuerpo, implode("\r\n", $h), '-f' . $de)) throw new Exception('El servidor no pudo enviar el correo');
        return;
    }
    smtp((string)($a['servidor'] ?? 'smtp.hostinger.com'), (int)($a['puerto'] ?? 465), (string)($a['seguridad'] ?? 'ssl'), $de, $clave, $de, $para,
        implode("\r\n", $cab) . "\r\n\r\n" . $cuerpo);
}

function smtp(string $host, int $puerto, string $seg, string $usuario, string $clave, string $de, string $para, string $mensaje): void {
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $dest = ($seg === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $puerto;
    $f = @stream_socket_client($dest, $errno, $err, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$f) throw new Exception("No se pudo conectar con el servidor de correo $host:$puerto ($err)");
    stream_set_timeout($f, 25);
    $leer = function () use ($f): array {
        $txt = '';
        while (($l = fgets($f, 1024)) !== false) { $txt .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return [(int)substr($txt, 0, 3), trim($txt)];
    };
    $cmd = function (string $c, array $ok) use ($f, $leer): string {
        fwrite($f, $c . "\r\n");
        [$code, $txt] = $leer();
        if (!in_array($code, $ok, true)) {
            $visible = preg_match('/^(AUTH|[A-Za-z0-9+\/=]{8,}$)/', $c) ? '(autenticación)' : $c;
            throw new Exception($code === 535 ? 'El servidor de correo rechazó el usuario o la contraseña del correo remitente' : "El servidor de correo respondió $code a $visible: $txt");
        }
        return $txt;
    };
    try {
        [$code] = $leer();
        if ($code !== 220) throw new Exception('El servidor de correo no respondió');
        $yo = preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        $cmd("EHLO $yo", [250]);
        if ($seg === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($f, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new Exception('No se pudo activar TLS');
            $cmd("EHLO $yo", [250]);
        }
        if ($seg !== 'ninguna') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($usuario), [334]);
            $cmd(base64_encode($clave), [235]);
        }
        $cmd("MAIL FROM:<$de>", [250]);
        $cmd("RCPT TO:<$para>", [250, 251]);
        $cmd('DATA', [354]);
        $datos = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $mensaje));
        $cmd($datos . "\r\n.", [250]);
        $cmd('QUIT', [221, 250]);
    } finally {
        fclose($f);
    }
}
