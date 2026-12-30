<?php
// Guarda una línea en la tabla logs. Si falla, la tarea sigue y el error va al log de PHP.
function registrarLog($con, $tarea, $resultado, $idCampana = null, $idContacto = null, $detalle = null) {
    try {
        $stmt = $con->prepare("INSERT INTO logs (tarea, resultado, id_campaña, id_contacto, detalle) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            throw new RuntimeException($con->error);
        }
        $stmt->bind_param("ssiis", $tarea, $resultado, $idCampana, $idContacto, $detalle);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log("No se pudo guardar el log: " . $e->getMessage());
    }
}
