<?php
require_once __DIR__ . '/../config/entrada.php';
require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/conexion.php';
require __DIR__ . '/../config/modo_prueba.php';

$id = intval($_GET['id_campana'] ?? 0);
$correo = columnaCorreo();
$con = conectar();

$stmt = $con->prepare("SELECT e.id, e.estado, m.name, m.$correo AS email, m.country, m.media_type, m.secondary_language
    FROM enviados e
    JOIN media_contacts m ON m.id = e.id_contacto
    WHERE e.campaña_id = ?
    ORDER BY m.name");
$stmt->bind_param("i", $id);
$stmt->execute();

echo json_encode([
    'modo_prueba' => modoPrueba(),
    'contactos' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)
], JSON_UNESCAPED_UNICODE);
