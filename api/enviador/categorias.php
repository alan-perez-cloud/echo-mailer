<?php
// Categorías que acepta la base. La pantalla Crear las lee de aquí: para agregar una basta con cambiar la base.
require_once __DIR__ . '/../config/entrada.php';
header('Content-Type: application/json');
include_once '../config/conexion.php';

$con = conectar();
$columna = mysqli_fetch_assoc(mysqli_query($con, "SHOW COLUMNS FROM `campañas` LIKE 'music_genre'"));
preg_match_all("/'([^']*)'/", $columna['Type'], $categorias);

echo json_encode($categorias[1], JSON_UNESCAPED_UNICODE);
