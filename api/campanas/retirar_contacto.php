<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/conexion.php';

$data = json_decode(file_get_contents("php://input"), true);
$id = intval($data['id'] ?? 0);

// solo mientras la campaña está en espera; no borra el contacto, lo quita de la lista
$con = conectar();
$stmt = $con->prepare("DELETE e FROM enviados e
    JOIN campañas c ON c.id = e.campaña_id
    WHERE e.id = ? AND e.estado = 0 AND c.activa = 4");
$stmt->bind_param("i", $id);
$stmt->execute();

echo json_encode($stmt->affected_rows === 1
    ? ['success' => true]
    : ['success' => false, 'error' => 'La campaña ya se lanzó, no se puede retirar'], JSON_UNESCAPED_UNICODE);
