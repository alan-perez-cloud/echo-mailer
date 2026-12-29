<?php
require_once __DIR__ . '/../config/entrada.php';
header("Content-Type: application/json");

require_once '../config/conexion.php';

$id = intval($_GET['campana_id'] ?? 0);
$con = conectar();

function filas($con, $sql, $id) {
    $stmt = $con->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$campana = filas($con, "SELECT c.id, c.artista, c.nombre_lanzamiento, c.tipo_de_lanzamiento, c.music_genre, c.fecha_creacion, ea.sender_name
    FROM campañas c
    LEFT JOIN email_accounts ea ON ea.id = c.id_email_account
    WHERE c.id = ?", $id)[0] ?? null;

if (!$campana) {
    echo json_encode(['error' => true, 'message' => 'Campaña no encontrada'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Solo correos enviados, y cada medio cuenta una vez aunque responda varias
$paises = filas($con, "SELECT COALESCE(NULLIF(m.country, ''), 'Sin país') AS pais,
        COUNT(DISTINCT e.id_contacto) AS contactados,
        COUNT(DISTINCT b.id_contacto) AS respondieron
    FROM enviados e
    JOIN media_contacts m ON m.id = e.id_contacto
    LEFT JOIN bandejas_campaña b ON b.id_campaña = e.campaña_id AND b.id_contacto = e.id_contacto
    WHERE e.campaña_id = ? AND e.estado = 1
    GROUP BY pais
    ORDER BY respondieron DESC, contactados DESC, pais", $id);

// Día de la primera respuesta de cada medio
$dias = filas($con, "SELECT DATE(primera) AS dia, COUNT(*) AS cantidad
    FROM (SELECT MIN(b.fecha) AS primera
          FROM bandejas_campaña b
          JOIN enviados e ON e.campaña_id = b.id_campaña AND e.id_contacto = b.id_contacto AND e.estado = 1
          WHERE b.id_campaña = ?
          GROUP BY b.id_contacto) r
    GROUP BY dia
    ORDER BY dia", $id);

$contactados = array_sum(array_column($paises, 'contactados'));
$respondieron = array_sum(array_column($paises, 'respondieron'));

echo json_encode([
    'id_campaña' => (int) $campana['id'],
    'artista' => $campana['artista'],
    'nombre_lanzamiento' => $campana['nombre_lanzamiento'],
    'tipo_de_lanzamiento' => $campana['tipo_de_lanzamiento'],
    'genero' => $campana['music_genre'],
    'cuenta' => $campana['sender_name'],
    'fecha_creacion' => $campana['fecha_creacion'],
    'contactados' => $contactados,
    'respondieron' => $respondieron,
    'porcentaje' => $contactados ? (int) round($respondieron / $contactados * 100) : 0,
    'paises' => $paises,
    'dias' => $dias
], JSON_UNESCAPED_UNICODE);
