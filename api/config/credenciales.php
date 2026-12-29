<?php
require_once __DIR__ . '/entrada.php';
header("Content-Type: application/json");

$con = conectar();

if(!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['error' => 'No se recibió el ID']);
    exit;
}

$id = intval($_GET['id']);

// nunca devolver la columna password
$sql = "SELECT id, sender_name, email, smtp_host, smtp_port, imap_host, imap_port, encryption
        FROM email_accounts WHERE id = $id";

$resultado = mysqli_query($con, $sql);

if($resultado && mysqli_num_rows($resultado) > 0) {
    $fila = mysqli_fetch_assoc($resultado);
    echo json_encode($fila);
} else {
    echo json_encode(['error' => 'No se encontró la firma']);
}

mysqli_close($con);

?>