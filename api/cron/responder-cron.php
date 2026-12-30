<?php
require_once __DIR__ . '/../config/entrada.php';
// Clasifica y responde los mensajes nuevos de todas las campañas abiertas.
// Va después de extraer_imap-cron.php
// Con la palabra programadas solo envía las respuestas a las que ya les llegó su día y hora.
require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/logs.php';
require __DIR__ . '/../config/modo_prueba.php';
require __DIR__ . '/../config/clasificar.php';
require __DIR__ . '/../config/responder.php';

set_time_limit(300);
header('Content-Type: text/plain; charset=UTF-8');

$con = conectar();

if (($argv[1] ?? '') === 'programadas') {
    // se escribieron a mano: salen aunque la campaña ya esté cerrada, pero no si está en pausa
    $listas = $con->query("SELECT DISTINCT b.id_campaña FROM bandejas_campaña b JOIN campañas c ON c.id = b.id_campaña
        WHERE b.estado = 0 AND b.programada_para <= NOW() AND c.activa IN (1, 2, 3)")->fetch_all();
    foreach ($listas as [$id]) {
        echo "Campaña $id: " . responderCampana($con, (int) $id, null, true)['message'] . "\n";
    }
    exit;
}

$campanas = $con->query("SELECT id FROM campañas WHERE activa IN (1, 3)")->fetch_all(MYSQLI_ASSOC);

foreach ($campanas as $campana) {
    $id = (int) $campana['id'];
    $r = clasificarCampana($con, $id);
    echo "Campaña $id: {$r['listos']} clasificados, {$r['quedan']} pendientes" . ($r['fallo'] ? ". {$r['fallo']}" : '') . "\n";
    echo "Campaña $id: " . responderCampana($con, $id)['message'] . "\n";
}
