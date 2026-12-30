<?php
header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if (isset($_GET['pretty'])) {
    header("Content-Type: text/plain");
}

// Manejar preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

include '../config/conexion.php';
include '../config/logs.php';
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../config/modo_prueba.php';

require __DIR__.'/../config/responder.php';

echo json_encode(
    responderCampana(conectar(), intval($_GET['id_campana'])),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
