<?php
// Ritmo del envío: lotes chicos y pausas que nunca se repiten, como si escribiera una persona.
const LOTE_MIN = 2;
const LOTE_MAX = 5;
const PAUSA_MIN = 15;      // segundos entre un correo y otro
const PAUSA_MAX = 75;
const ESPERA_MIN = 2;      // minutos entre un lote y el siguiente
const ESPERA_MAX = 8;
const TOPE_DIARIO = 30;    // correos por cuenta cada 24 horas: la cuenta es nueva

// ¿Ya pasó la espera desde el último correo de la cuenta?
// La espera sale del id de ese último envío: cambia en cada lote y no hay que guardarla en ninguna parte.
function tocaLote($con, $idCuenta) {
    $stmt = $con->prepare("SELECT l.id, TIMESTAMPDIFF(SECOND, l.fecha, NOW()) AS hace
        FROM logs l JOIN campañas c ON c.id = l.id_campaña
        WHERE l.tarea = 'envio' AND l.resultado IN ('ok', 'error') AND l.id_contacto IS NOT NULL AND c.id_email_account = ?
        ORDER BY l.id DESC LIMIT 1");
    $stmt->execute([$idCuenta]);
    $ultimo = $stmt->get_result()->fetch_assoc();
    if (!$ultimo) {
        return true;
    }
    $rango = (ESPERA_MAX - ESPERA_MIN) * 60;
    $espera = ESPERA_MIN * 60 + hexdec(substr(md5("lote {$ultimo['id']}"), 0, 7)) % ($rango + 1);
    return $ultimo['hace'] >= $espera;
}

// Cuántos correos puede mandar todavía la cuenta en estas 24 horas
function quedanHoy($con, $idCuenta) {
    $stmt = $con->prepare("SELECT COUNT(*) FROM logs l JOIN campañas c ON c.id = l.id_campaña
        WHERE l.tarea = 'envio' AND l.resultado = 'ok' AND l.id_contacto IS NOT NULL AND c.id_email_account = ?
        AND l.fecha > NOW() - INTERVAL 1 DAY");
    $stmt->execute([$idCuenta]);
    return max(0, TOPE_DIARIO - $stmt->get_result()->fetch_row()[0]);
}

// Avisa una sola vez en los registros, no en cada pasada
function avisarTope($con, $idCampana) {
    $stmt = $con->prepare("SELECT 1 FROM logs WHERE tarea = 'envio' AND resultado = 'ignorado' AND id_campaña = ?
        AND detalle LIKE 'Tope de%' AND fecha > NOW() - INTERVAL 1 DAY LIMIT 1");
    $stmt->execute([$idCampana]);
    if (!$stmt->get_result()->fetch_row()) {
        registrarLog($con, 'envio', 'ignorado', $idCampana, null, 'Tope de ' . TOPE_DIARIO . ' correos en 24 horas: sigue sola cuando se libere');
    }
}

// Entre un correo y otro. Devuelve false si mientras tanto pausaron o cerraron la campaña.
function pausaHumana($con, $idCampana) {
    sleep(random_int(PAUSA_MIN, PAUSA_MAX));
    return (int) $con->query("SELECT activa FROM campañas WHERE id = " . (int) $idCampana)->fetch_row()[0] === 3;
}

// Rechazos seguidos que ya venían de los lotes anteriores: con lotes chicos, uno solo no alcanza para notar un bloqueo.
// Se cuentan desde el último correo que salió bien, o desde la última vez que la campaña se detuvo.
function rechazosPrevios($con, $idCampana) {
    $stmt = $con->prepare("SELECT COUNT(*) FROM enviados e
        WHERE e.campaña_id = ? AND e.estado = 0 AND e.intentos = 1 AND EXISTS (
            SELECT 1 FROM logs l WHERE l.tarea = 'envio' AND l.resultado = 'error'
            AND l.id_campaña = e.campaña_id AND l.id_contacto = e.id_contacto
            AND l.id > (SELECT COALESCE(MAX(x.id), 0) FROM logs x WHERE x.tarea = 'envio' AND x.id_campaña = e.campaña_id
                AND (x.resultado = 'ok' OR (x.resultado = 'error' AND x.id_contacto IS NULL))))");
    $stmt->execute([$idCampana]);
    return (int) $stmt->get_result()->fetch_row()[0];
}
