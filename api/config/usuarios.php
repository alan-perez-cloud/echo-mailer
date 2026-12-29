<?php
const LARGO_CLAVE = 10;

// Crea el usuario o cambia el que ya existe. Sin contraseña nueva, queda la que tenía.
function guardarUsuario($con, $id, $d) {
    $nombre = trim((string) ($d['usuario'] ?? ''));
    $correo = trim((string) ($d['correo'] ?? ''));
    $clave = (string) ($d['clave'] ?? '');
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 60) {
        throw new InvalidArgumentException('El usuario debe tener al menos 3 letras');
    }
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('El correo no es válido');
    }
    if (mb_strlen($clave) < LARGO_CLAVE && ($clave !== '' || !$id)) {
        throw new InvalidArgumentException('La contraseña debe tener al menos ' . LARGO_CLAVE . ' caracteres');
    }
    if (!$id) {
        $con->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)")
            ->execute([$nombre, $correo ?: null, password_hash($clave, PASSWORD_DEFAULT)]);
        return $con->insert_id;
    }
    $con->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?")->execute([$nombre, $correo ?: null, $id]);
    if ($clave !== '') {
        $con->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($clave, PASSWORD_DEFAULT), $id]);
    }
    return $id;
}
