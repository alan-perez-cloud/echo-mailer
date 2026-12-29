<?php
require_once __DIR__ . '/../config/entrada.php';
header("Content-Type: application/json");

if (isset($_GET['pretty'])) {
    header("Content-Type: text/plain");
}

include_once '../config/conexion.php';
include_once '../config/logs.php';
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../config/modo_prueba.php';

require __DIR__.'/../config/responder.php';

echo json_encode(
    responderCampana(conectar(), intval($_GET['id_campana'])),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
