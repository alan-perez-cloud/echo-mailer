<?php
// Sesiones del panel. En la base queda solo el hash de la llave: quien lea la tabla no puede entrar con ella.

const DIAS_SESION = 30;

function abrirSesion($con, $idUsuario, $duracion = '+' . DIAS_SESION . ' days') {
    $llave = bin2hex(random_bytes(32));
    $con->query("DELETE FROM sesiones WHERE vence < NOW()");
    $con->prepare("INSERT INTO sesiones (clave, id_usuario, vence) VALUES (?, ?, ?)")
        ->execute([hash('sha256', $llave), $idUsuario, date('Y-m-d H:i:s', strtotime($duracion))]);
    return $llave;
}

// La llave llega en la cabecera Authorization de cada pedido
function llaveRecibida() {
    $c = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer ([a-f0-9]{64})$/', $c, $m) ? $m[1] : '';
}

function usuarioActual($con) {
    static $usuario = false;
    if ($usuario === false) {
        $clave = hash('sha256', llaveRecibida());
        $stmt = $con->prepare("SELECT u.id, u.username, u.email, s.vence FROM sesiones s
            INNER JOIN users u ON u.id = s.id_usuario WHERE s.clave = ? AND s.vence > NOW()");
        $stmt->execute([$clave]);
        $usuario = $stmt->get_result()->fetch_assoc();
        // mientras se use no caduca; las sesiones cortas del PDF no se alargan
        if ($usuario && strtotime($usuario['vence']) > time() + 3600 && strtotime($usuario['vence']) < strtotime('+' . (DIAS_SESION - 1) . ' days')) {
            $con->prepare("UPDATE sesiones SET vence = ? WHERE clave = ?")
                ->execute([date('Y-m-d H:i:s', strtotime('+' . DIAS_SESION . ' days')), $clave]);
        }
    }
    return $usuario;
}

function cerrarSesion($con, $llave) {
    $con->prepare("DELETE FROM sesiones WHERE clave = ?")->execute([hash('sha256', $llave)]);
}
