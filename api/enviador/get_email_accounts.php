<?php
require_once __DIR__ . '/../config/entrada.php';
header("Content-Type: application/json");

include_once '../config/conexion.php';

$con = conectar();

mysqli_set_charset($con, "utf8");

$sql = "SELECT id, sender_name, probada_el, prueba_envio, prueba_lectura, prueba_error FROM email_accounts";

$resultado = mysqli_query($con, $sql);

$datos = [];

while ($fila = mysqli_fetch_assoc($resultado)) {
    $datos[] = $fila;
}

echo json_encode($datos, JSON_UNESCAPED_UNICODE);

