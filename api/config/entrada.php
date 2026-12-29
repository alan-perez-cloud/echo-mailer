<?php
// Va en la primera línea de cada endpoint: permisos del navegador, sesión y registro de fallos.
// Los que se usan sin haber entrado definen antes SIN_SESION.
const ENTRADA = true;

// las tareas automáticas corren desde la consola del servidor y no pasan por aquí
if (PHP_SAPI === 'cli') {
    return;
}

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/logs.php';
require_once __DIR__ . '/sesion.php';

ini_set('display_errors', 0);

// Solo el panel puede usar la API desde un navegador: el de este mismo equipo, o los de URL_PANEL
function origenPermitido() {
    $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
    $aqui = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    $paneles = array_map(fn($p) => rtrim(trim($p), '/'), explode(',', entorno('URL_PANEL')));
    return $origen !== '' && (in_array($origen, $paneles, true) || parse_url($origen, PHP_URL_HOST) === $aqui) ? $origen : null;
}

header_register_callback(function () {
    header_remove('Access-Control-Allow-Origin');
    header('Vary: Origin');
    if ($origen = origenPermitido()) {
        header("Access-Control-Allow-Origin: $origen");
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Max-Age: 600');
    }
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
});

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function cortar($codigo, $mensaje) {
    http_response_code($codigo);
    header('Content-Type: application/json');
    echo json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}

// Cualquier fallo que nadie atrapó queda en el registro
function anotarFallo($detalle) {
    try {
        $con = conectar();
        // si algo quedó a medias, que no arrastre también esta nota
        $con->rollback();
        registrarLog($con, 'sistema', 'error', null, null, basename($_SERVER['SCRIPT_NAME']) . ': ' . $detalle);
    } catch (Throwable) {
        error_log($detalle);
    }
}
set_exception_handler(function (Throwable $e) {
    anotarFallo($e->getMessage() . ' en ' . basename($e->getFile()) . ':' . $e->getLine());
    cortar(500, 'Algo falló. El detalle quedó en el registro');
});
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        anotarFallo($e['message'] . ' en ' . basename($e['file']) . ':' . $e['line']);
        if (!headers_sent()) {
            cortar(500, 'Algo falló. El detalle quedó en el registro');
        }
    }
});

if (!defined('SIN_SESION') && !usuarioActual(conectar())) {
    cortar(401, 'Vuelve a entrar');
}
