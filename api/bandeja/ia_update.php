<?php


require __DIR__.'/../vendor/autoload.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// incluir archivos necesarios
require_once '../config/conexion.php';
require_once '../config/logs.php';
require_once '../config/clasificar.php';

if (!isset($_GET['id_campana']) || empty($_GET['id_campana'])) {
    die("Error: Debe proporcionar el parámetro 'id_campana' en la URL.\nEjemplo: ?id_campana=32\n");
}

$id_campana = intval($_GET['id_campana']);

try {
    clasificarCampana(conectar(), $id_campana);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
