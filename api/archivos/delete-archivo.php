<?php

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    exit(0);
}

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");

require_once '../config/conexion.php';
require_once '../config/subidos.php';

$data = json_decode(file_get_contents("php://input"));
$id = $data->id ?? null;

if ($id) {
    $pdo = conectar();
    $stmt = $pdo->prepare("SELECT * FROM archivos WHERE id = ?");
    $stmt->execute([$id]);
    $archivo = $stmt->get_result()->fetch_assoc();
    $stmt = $pdo->prepare("DELETE FROM archivos WHERE id = ?");
    $stmt->execute([$id]);
    if ($archivo) {
        borrarSubido($pdo, $archivo['url']);
        // sin su PDF, la ficha tiene que poder aprobarse otra vez; si era la original, con cualquiera de sus copias
        if (str_contains($archivo['url'], RUTA_PDF)) {
            $pdo->prepare("UPDATE fichas f JOIN fichas q ON q.`id_campaña` = f.`id_campaña` AND q.idioma = ?
                SET f.aprobada_el = NULL WHERE f.`id_campaña` = ? AND (q.original = 1 OR f.id = q.id)")
                ->execute([$archivo['idioma'], $archivo['campaña_id']]);
        }
    }
    echo json_encode(["mensaje" => "Eliminado"]);
} else {
    http_response_code(400);
    echo json_encode(["error" => "ID no válido"]);
}
?>
