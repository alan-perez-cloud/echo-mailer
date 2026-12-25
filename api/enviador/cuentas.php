<?php
// Cuentas de envío: listar, guardar, probar y borrar. La contraseña nunca sale de aquí.
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require __DIR__ . '/../config/conexion.php';
require __DIR__ . '/../config/cifrado.php';

use PHPMailer\PHPMailer\PHPMailer;

function buscarCuenta($con, $id) {
    $stmt = $con->prepare("SELECT * FROM email_accounts WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->get_result()->fetch_assoc() ?: throw new RuntimeException('Esa cuenta ya no existe');
}

function validarCuenta($con, $d) {
    $c = [
        'sender_name' => trim($d['sender_name'] ?? ''),
        'email' => trim($d['email'] ?? ''),
        'smtp_host' => trim($d['smtp_host'] ?? ''),
        'smtp_port' => intval($d['smtp_port'] ?? 0),
        'imap_host' => trim($d['imap_host'] ?? ''),
        'imap_port' => intval($d['imap_port'] ?? 0),
        'encryption' => $d['encryption'] ?? '',
    ];
    if (in_array('', $c, true) || in_array(0, $c, true) || !in_array($c['encryption'], ['tls', 'ssl'], true)) {
        throw new RuntimeException('Completa todos los datos de la cuenta');
    }
    if (!filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('El correo no es válido');
    }
    // Google muestra la contraseña de aplicación con espacios, que no forman parte de ella
    $clave = $d['password'] ?? '';
    if (str_ends_with($c['smtp_host'], 'gmail.com')) {
        $clave = preg_replace('/\s+/', '', $clave);
    }
    if ($clave === '') {
        $antes = intval($d['id'] ?? 0) ? buscarCuenta($con, $d['id']) : null;
        // si cambia el correo o el servidor se pide otra vez, para no mandar la guardada a otro sitio
        foreach (['email', 'smtp_host', 'imap_host'] as $campo) {
            if (!$antes || $antes[$campo] !== $c[$campo]) {
                throw new RuntimeException('Escribe la contraseña de esta cuenta');
            }
        }
        $clave = descifrar($antes['password']);
    }
    return [$c, $clave];
}

function probarCuenta($c, $clave) {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $c['smtp_host'];
    $mail->Port = $c['smtp_port'];
    $mail->SMTPSecure = $c['encryption'];
    $mail->SMTPAuth = true;
    $mail->Username = $c['email'];
    $mail->Password = $clave;
    $mail->Timeout = 15;
    try {
        $envio = $mail->smtpConnect();
        $mail->smtpClose();
    } catch (Exception $e) {
        $envio = false;
    }
    imap_timeout(IMAP_OPENTIMEOUT, 15);
    $buzon = @imap_open("{{$c['imap_host']}:{$c['imap_port']}/imap/ssl/novalidate-cert}INBOX", $c['email'], $clave, OP_READONLY, 1);
    imap_errors();
    if ($buzon) {
        imap_close($buzon);
    }
    return ['ok' => true, 'envio' => (bool) $envio, 'lectura' => (bool) $buzon];
}

try {
    $con = conectar();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // cifra las que quedaron en texto plano
        foreach ($con->query("SELECT id, password FROM email_accounts WHERE password NOT LIKE 'enc:%'")->fetch_all(MYSQLI_ASSOC) as $c) {
            $con->prepare("UPDATE email_accounts SET password = ? WHERE id = ?")->execute([cifrar($c['password']), $c['id']]);
        }
        echo json_encode($con->query("SELECT id, sender_name, email, smtp_host, smtp_port, imap_host, imap_port, encryption,
            (SELECT COUNT(*) FROM campañas c WHERE c.id_email_account = ea.id) AS campanas
            FROM email_accounts ea ORDER BY sender_name")->fetch_all(MYSQLI_ASSOC), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $d = json_decode(file_get_contents('php://input'), true) ?: [];
    $id = intval($d['id'] ?? 0);
    switch ($d['accion'] ?? '') {
        case 'guardar':
            [$c, $clave] = validarCuenta($con, $d);
            $valores = [...array_values($c), cifrar($clave)];
            $campos = [...array_keys($c), 'password'];
            if ($id) {
                $con->prepare('UPDATE email_accounts SET ' . implode(' = ?, ', $campos) . ' = ? WHERE id = ?')->execute([...$valores, $id]);
            } else {
                $con->prepare('INSERT INTO email_accounts (' . implode(', ', $campos) . ') VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute($valores);
            }
            echo json_encode(['ok' => true]);
            break;
        case 'probar':
            echo json_encode(probarCuenta(...validarCuenta($con, $d)));
            break;
        case 'borrar':
            $stmt = $con->prepare("SELECT COUNT(*) FROM campañas WHERE id_email_account = ?");
            $stmt->execute([$id]);
            if ($stmt->get_result()->fetch_row()[0]) {
                throw new RuntimeException('Tiene campañas guardadas, no se puede borrar');
            }
            $con->prepare("DELETE FROM email_accounts WHERE id = ?")->execute([$id]);
            echo json_encode(['ok' => true]);
            break;
        default:
            throw new RuntimeException('Acción desconocida');
    }
} catch (RuntimeException $e) {
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
