<?php
require_once __DIR__ . '/../config/entrada.php';
require __DIR__.'/../vendor/autoload.php';

// incluir archivos necesarios
require_once '../config/conexion.php';
require_once '../config/logs.php';
require_once '../config/clasificar.php';

header('Content-Type: application/json');
set_time_limit(300);

try {
    echo json_encode(clasificarCampana(conectar(), intval($_GET['id_campana'] ?? 0)), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['fallo' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
