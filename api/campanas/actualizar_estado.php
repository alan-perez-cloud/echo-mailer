<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}



require_once '../config/conexion.php';
require_once '../config/probar_cuenta.php';
$conn = conectar();

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['id']) || !isset($data['activa'])) {
  echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
  exit;
}

$id = intval($data['id']);
$activa = intval($data['activa']);

// para reanudar, la cuenta tiene que pasar la prueba; si quedan envíos vuelve a estar en proceso
if ($activa !== 0) {
  if ($fallo = falloDeCuenta($conn, $id, true, true)) {
    echo json_encode(['success' => false, 'error' => $fallo], JSON_UNESCAPED_UNICODE);
    exit;
  }
  $stmt = $conn->prepare("SELECT 1 FROM enviados WHERE campaña_id = ? AND estado = 0 LIMIT 1");
  $stmt->execute([$id]);
  $activa = $stmt->get_result()->fetch_row() ? 3 : 1;
}

$stmt = $conn->prepare("UPDATE campañas SET activa = ?, motivo_pausa = NULL WHERE id = ?");
$stmt->bind_param("ii", $activa, $id);

if ($stmt->execute()) {
  echo json_encode(['success' => true, 'activa' => $activa]);
} else {
  echo json_encode(['success' => false, 'error' => 'Error al ejecutar query']);
}

$stmt->close();
$conn->close();
?>
