<?php
// Comprueba que una cuenta de envío puede enviar y leer.
require_once __DIR__ . '/cifrado.php';

use PHPMailer\PHPMailer\PHPMailer;

const MINUTOS_PRUEBA = 5;

function motivoDeFallo($detalle, $servidor, $puerto) {
    // primero la conexión: sin ella el servidor nunca llegó a mirar la contraseña
    if (preg_match('/can.?t connect|can not connect|could not connect|failed to connect|couldn.?t (open|connect)|refused|timed out|no such host|getaddrinfo|network|unreach|certificate|socket|connect\(\) failed/i', $detalle)
        && !preg_match('/AUTHENTICATIONFAILED|\b535\b/i', $detalle)) {
        return "no se pudo conectar con $servidor en el puerto $puerto";
    }
    if (preg_match('/authenticat|credential|password|login|535/i', $detalle)) {
        return 'el servidor rechazó el correo o la contraseña';
    }
    return mb_substr(trim(strip_tags($detalle)), 0, 150) ?: "$servidor cortó la conexión sin decir por qué";
}

// Con $enviar se manda un correo real de la cuenta a sí misma; sin él, solo entra y sale.
function probarCuenta($c, $clave, $enviar = true) {
    $errores = [];

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->CharSet = 'UTF-8';
    $mail->Host = $c['smtp_host'];
    $mail->Port = $c['smtp_port'];
    $mail->SMTPSecure = $c['encryption'];
    $mail->SMTPAuth = true;
    $mail->Username = $c['email'];
    $mail->Password = $clave;
    $mail->Timeout = 15;
    try {
        if ($enviar) {
            $mail->setFrom($c['email'], $c['sender_name']);
            $mail->addAddress($c['email']);
            $mail->Subject = 'Prueba de Echo Mailer';
            $mail->Body = 'La cuenta ' . $c['email'] . ' puede enviar. Este correo se puede borrar.';
            $envio = $mail->send();
        } else {
            $envio = $mail->smtpConnect();
            $mail->smtpClose();
        }
    } catch (Exception $e) {
        $envio = false;
        $errores[] = 'Envío: ' . motivoDeFallo($e->getMessage(), $c['smtp_host'], $c['smtp_port']);
    }

    $buzon = false;
    if (function_exists('imap_open')) {
        imap_timeout(IMAP_OPENTIMEOUT, 15);
        $buzon = @imap_open(direccionBuzon($c), $c['email'], $clave, OP_READONLY, 1);
        $detalle = implode(' ', imap_errors() ?: []);
    } else {
        $detalle = 'falta activar la extensión imap en el php.ini de XAMPP';
    }
    if ($buzon) {
        imap_close($buzon);
    } else {
        $errores[] = 'Lectura: ' . (function_exists('imap_open') ? motivoDeFallo($detalle, $c['imap_host'], $c['imap_port']) : $detalle);
    }

    return ['ok' => true, 'envio' => (bool) $envio, 'lectura' => (bool) $buzon, 'fallo' => implode('. ', $errores) ?: null];
}

// La seguridad elegida en Cuentas es la del envío. La lectura va cifrada desde el inicio, salvo en el puerto 143.
function direccionBuzon($c) {
    $seguridad = (int) $c['imap_port'] === 143 ? 'tls' : 'ssl';
    return "{{$c['imap_host']}:{$c['imap_port']}/imap/$seguridad/novalidate-cert}INBOX";
}

function guardarPrueba($con, $id, $r) {
    $con->prepare("UPDATE email_accounts SET probada_el = NOW(), prueba_envio = ?, prueba_lectura = ?, prueba_error = ? WHERE id = ?")
        ->execute([(int) $r['envio'], (int) $r['lectura'], $r['fallo'], $id]);
}

function probarGuardada($con, $cuenta, $enviar = true) {
    $r = probarCuenta($cuenta, descifrar($cuenta['password']), $enviar);
    guardarPrueba($con, $cuenta['id'], $r);
    return $r;
}

// Antes de lanzar y antes de cada lote: devuelve por qué la cuenta no sirve, o null si está bien.
// Una prueba buena de hace menos de 5 minutos vale y no se repite.
function falloDeCuenta($con, $id_campana, $enviar = true, $repetir = false) {
    $stmt = $con->prepare("SELECT ea.*, ea.prueba_envio = 1 AND ea.prueba_lectura = 1
            AND ea.probada_el > NOW() - INTERVAL " . MINUTOS_PRUEBA . " MINUTE AS reciente
        FROM campañas c INNER JOIN email_accounts ea ON ea.id = c.id_email_account WHERE c.id = ?");
    $stmt->execute([$id_campana]);
    $cuenta = $stmt->get_result()->fetch_assoc();
    if (!$cuenta) {
        return 'La campaña no tiene cuenta de envío';
    }
    if ($cuenta['reciente'] && !$repetir) {
        return null;
    }
    try {
        $error = probarGuardada($con, $cuenta, $enviar)['fallo'];
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
    return $error ? "La cuenta {$cuenta['email']} tiene un problema. $error" : null;
}

// Detiene la campaña y deja escrito por qué. No sigue hasta que alguien la reanude y la prueba salga bien.
function pausarPorFallo($con, $id_campana, $motivo) {
    // una programada vuelve a quedar en espera, sin fecha
    $con->prepare("UPDATE campañas SET activa = IF(activa = 4, 4, 0), programada_para = NULL, motivo_pausa = ? WHERE id = ?")
        ->execute([$motivo, $id_campana]);
    registrarLog($con, 'envio', 'error', $id_campana, null, "Campaña detenida. $motivo");
}

// Para las tareas automáticas. Se prueba dos veces, por si fue un corte momentáneo de internet.
function cuentaLista($con, $id_campana) {
    if (!falloDeCuenta($con, $id_campana, false)) {
        return true;
    }
    sleep(20);
    if (!$fallo = falloDeCuenta($con, $id_campana, false)) {
        return true;
    }
    pausarPorFallo($con, $id_campana, $fallo);
    return false;
}
