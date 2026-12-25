<?php
require_once __DIR__ . '/probar_cuenta.php';

// Pasa una campaña de en espera (4) a en proceso (3). El cron de mailing la envía en su siguiente pasada.
// Solo puede haber una campaña abierta por cuenta de correo: al lanzar esta se cierran las anteriores.
function lanzarCampana($con, $id) {
    $con->begin_transaction();

    $stmt = $con->prepare("UPDATE campañas SET activa = 3, programada_para = NULL, motivo_pausa = NULL
        WHERE id = ? AND activa = 4
        AND EXISTS (SELECT 1 FROM enviados e WHERE e.campaña_id = ? AND e.estado = 0)");
    $stmt->bind_param("ii", $id, $id);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        $con->rollback();
        return false;
    }

    $stmt = $con->prepare("UPDATE campañas c
        JOIN campañas nueva ON nueva.id = ? AND nueva.id_email_account = c.id_email_account
        SET c.activa = 2
        WHERE c.id <> nueva.id AND c.activa IN (0, 1, 3)");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $con->commit();
    return true;
}

// Lanza las campañas en espera cuya fecha programada ya llegó
function lanzarProgramadas($con) {
    $res = $con->query("SELECT id FROM campañas WHERE activa = 4 AND programada_para <= NOW() ORDER BY programada_para");
    foreach ($res->fetch_all(MYSQLI_ASSOC) as $fila) {
        $id = (int) $fila['id'];
        // si la cuenta falla, queda en espera y se vuelve a intentar en la próxima pasada
        if (!cuentaLista($con, $id)) {
            continue;
        }
        if (!lanzarCampana($con, $id)) {
            registrarLog($con, 'envio', 'error', $id, null, 'Campaña programada sin contactos, no se lanzó');
        }
    }
}
