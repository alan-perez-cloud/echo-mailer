<?php
// Crea el usuario del panel, o le pone otra contraseña si se olvidó. Solo desde consola:
//   php api/auth/crear_usuario.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/conexion.php';
require __DIR__ . '/../config/usuarios.php';

function preguntar($que) {
    fwrite(STDERR, "$que: ");
    return rtrim((string) fgets(STDIN), "\r\n");
}

$con = conectar();
$actual = $con->query("SELECT id, username, email FROM users ORDER BY id LIMIT 1")->fetch_assoc();
$nombre = preguntar('Usuario' . ($actual ? " [{$actual['username']}]" : '')) ?: ($actual['username'] ?? '');
$correo = preguntar('Correo' . ($actual && $actual['email'] ? " [{$actual['email']}]" : ' (opcional)')) ?: ($actual['email'] ?? '');
$clave = preguntar('Contraseña nueva');

try {
    if ($clave === '') {
        throw new InvalidArgumentException('Falta la contraseña');
    }
    $id = guardarUsuario($con, $actual['id'] ?? null, ['usuario' => $nombre, 'correo' => $correo, 'clave' => $clave]);
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
$con->prepare("DELETE FROM sesiones WHERE id_usuario = ?")->execute([$id]);
$con->query("DELETE FROM intentos_login");
echo "Listo. Entra con el usuario $nombre\n";
