<?php
// Mi usuario: ver, cambiar y salir.
require_once __DIR__ . '/../config/entrada.php';
require_once __DIR__ . '/../config/usuarios.php';

$con = conectar();
$yo = usuarioActual($con);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    exit(json_encode(['usuario' => $yo['username'], 'correo' => $yo['email']], JSON_UNESCAPED_UNICODE));
}

$d = json_decode(file_get_contents('php://input'), true) ?: [];

if (($d['accion'] ?? '') === 'salir') {
    cerrarSesion($con, llaveRecibida());
    exit(json_encode(['ok' => true]));
}

$stmt = $con->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$yo['id']]);
if (!password_verify((string) ($d['actual'] ?? ''), $stmt->get_result()->fetch_row()[0])) {
    cortar(400, 'La contraseña actual no es correcta');
}
try {
    guardarUsuario($con, $yo['id'], $d);
} catch (InvalidArgumentException $e) {
    cortar(400, $e->getMessage());
}
// con contraseña nueva, los demás equipos tienen que volver a entrar
if (($d['clave'] ?? '') !== '') {
    $con->prepare("DELETE FROM sesiones WHERE id_usuario = ? AND clave <> ?")->execute([$yo['id'], hash('sha256', llaveRecibida())]);
}
registrarLog($con, 'acceso', 'ok', null, null, 'Usuario cambiado');
echo json_encode(['ok' => true]);
