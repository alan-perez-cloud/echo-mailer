<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/conexion.php';
require_once '../config/lanzar.php';

function responder($datos) {
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$id = intval($data['id'] ?? 0);
if (!$id) {
    responder(['success' => false, 'error' => 'ID de campaña requerido']);
}

$con = conectar();

// la cuenta se prueba al lanzar y también al programar la fecha
if (!array_key_exists('programada_para', $data) || $data['programada_para'] !== null) {
    if ($fallo = falloDeCuenta($con, $id)) {
        responder(['success' => false, 'error' => $fallo]);
    }
}

// sin programada_para: lanzar ahora
if (!array_key_exists('programada_para', $data)) {
    responder(lanzarCampana($con, $id)
        ? ['success' => true]
        : ['success' => false, 'error' => 'La campaña no está en espera o no tiene contactos']);
}

// con programada_para: guardar la fecha, o quitarla si viene null
$fecha = $data['programada_para'];
if ($fecha !== null) {
    $d = DateTime::createFromFormat('!Y-m-d\TH:i', $fecha);
    if (!$d || $d->format('Y-m-d\TH:i') !== $fecha) {
        responder(['success' => false, 'error' => 'Fecha no válida']);
    }
    $fecha = $d->format('Y-m-d H:i:s');

    // se compara con el reloj de MySQL, el mismo que usa el cron
    $stmt = $con->prepare("SELECT ? > NOW() AS futura");
    $stmt->bind_param("s", $fecha);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()['futura']) {
        responder(['success' => false, 'error' => 'La fecha ya pasó']);
    }
}

$stmt = $con->prepare("UPDATE campañas SET programada_para = ? WHERE id = ? AND activa = 4");
$stmt->bind_param("si", $fecha, $id);
$stmt->execute();

$stmt = $con->prepare("SELECT programada_para FROM campañas WHERE id = ? AND activa = 4");
$stmt->bind_param("i", $id);
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();

responder($fila
    ? ['success' => true, 'programada_para' => $fila['programada_para']]
    : ['success' => false, 'error' => 'La campaña no está en espera']);
