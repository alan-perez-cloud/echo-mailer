<?php
// Lo que hizo el sistema, de lo más nuevo a lo más viejo.
require_once __DIR__ . '/../config/entrada.php';

const POR_PAGINA = 100;

$con = conectar();
$antes = intval($_GET['antes'] ?? 0) ?: PHP_INT_MAX;
$campana = intval($_GET['campana'] ?? 0);
$errores = ($_GET['ver'] ?? '') === 'errores';

$stmt = $con->prepare("SELECT l.id, l.fecha, l.tarea, l.resultado, l.detalle, c.nombre_lanzamiento AS lanzamiento, m.name AS medio
    FROM logs l
    LEFT JOIN `campañas` c ON c.id = l.`id_campaña`
    LEFT JOIN media_contacts m ON m.id = l.id_contacto
    WHERE l.id < ? AND (? = 0 OR l.`id_campaña` = ?) AND (? = 0 OR l.resultado = 'error')
    ORDER BY l.id DESC LIMIT " . (POR_PAGINA + 1));
$e = (int) $errores;
$stmt->execute([$antes, $campana, $campana, $e]);
$filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
echo json_encode(['filas' => array_slice($filas, 0, POR_PAGINA), 'hayMas' => count($filas) > POR_PAGINA], JSON_UNESCAPED_UNICODE);
