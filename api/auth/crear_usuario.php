<?php
// Genera el hash de una contraseña. Uso, solo desde consola: php api/auth/crear_usuario.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

fwrite(STDERR, 'Contraseña: ');
$clave = rtrim((string) fgets(STDIN), "\r\n");

if ($clave === '') {
    fwrite(STDERR, "La contraseña no puede estar vacía\n");
    exit(1);
}

echo password_hash($clave, PASSWORD_DEFAULT) . PHP_EOL;
