<?php
require_once __DIR__ . '/entorno.php';

// PHP y MySQL con la misma hora, sin depender de la configuración del servidor
date_default_timezone_set('America/Lima');

if (PHP_SAPI !== 'cli') {
    // un endpoint sin entrada.php quedaría abierto a cualquiera: mejor que no funcione
    defined('ENTRADA') || exit(http_response_code(403));
    header('Content-Type: application/json');
}

function conectar() {
    static $con = null;
    // con cada llamada se reutiliza la misma conexión, salvo que ya la hayan cerrado
    try {
        if ($con && @$con->ping()) {
            return $con;
        }
    } catch (Throwable) {
        $con = null;
    }
    // sin nada en el .env usa los valores de XAMPP
    $con = mysqli_connect(entorno('DB_HOST', 'localhost'), entorno('DB_USER', 'root'), entorno('DB_PASS'), entorno('DB_NAME', 'promotion_system'));
    $con->set_charset('utf8mb4');
    $con->query("SET time_zone = '" . date('P') . "'");
    return $con;
}
