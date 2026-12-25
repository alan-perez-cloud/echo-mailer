<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/conexion.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['id_respuesta'])) {
    echo json_encode(['error' => 'Falta id_respuesta']);
    exit;
}

$idRespuesta = $data['id_respuesta'];
$estado = $data['estado'] ?? 0;

if ($estado === 0) {
    if (!isset($data['audio'], $data['video'], $data['ficha'])) {
        echo json_encode(['error' => 'Faltan datos obligatorios para programar']);
        exit;
    }
    $audio = $data['audio'];
    $video = $data['video'];
    $ficha = $data['ficha'];
} else {
    $audio = 0;
    $video = 0;
    $ficha = 0;
}

// texto escrito en la bandeja; vacío significa usar la plantilla
$respuesta = trim($data['respuesta'] ?? '') ?: null;

$conn = conectar();
if (!$conn) {
    echo json_encode(['error' => 'Error de conexión']);
    exit;
}

$sql = "UPDATE bandejas_campaña SET inc_audio = ?, inc_video = ?, inc_ficha = ?, estado = ?, respuesta_editada = ? WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt->execute([$audio, $video, $ficha, $estado, $respuesta, $idRespuesta])) {
    echo json_encode(['ok' => true, 'mensaje' => 'Actualizado correctamente']);
} else {
    echo json_encode(['error' => 'No se pudo actualizar', 'detalle' => $stmt->error]);
}

$stmt = null;
$conn = null;
?>