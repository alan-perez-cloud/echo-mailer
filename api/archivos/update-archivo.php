<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");


require_once '../config/conexion.php';
require_once '../config/subidos.php';

// obtener datos JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Verificar datos
if (!isset($data['id'], $data['tipo'], $data['url'])) {
  echo json_encode(['error' => 'Faltan datos obligatorios']);
  exit;
}

$id = $data['id'];
$tipo = $data['tipo'];
$url = $data['url'];
$idioma = isset($data['idioma']) ? $data['idioma'] : null;

// Conexión
$conn = conectar();
if (!$conn) {
  echo json_encode(['error' => 'Error de conexión']);
  exit;
}

$antes = $conn->prepare("SELECT url FROM archivos WHERE id = ?");
$antes->execute([$id]);
$antes = $antes->get_result()->fetch_assoc()['url'] ?? '';

// Preparar SQL
if ($tipo === 'ficha') {
  $sql = "UPDATE archivos SET tipo = ?, idioma = ?, url = ? WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sssi", $tipo, $idioma, $url, $id);
} else {
  $sql = "UPDATE archivos SET tipo = ?, idioma = NULL, url = ? WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssi", $tipo, $url, $id);
}

// Ejecutar
if ($stmt->execute()) {
  // el archivo que ya no se usa no se queda ocupando disco
  if ($antes !== $url) {
    borrarSubido($conn, $antes);
  }
  echo json_encode(['ok' => true]);
} else {
  echo json_encode(['error' => 'No se pudo actualizar', 'detalle' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
