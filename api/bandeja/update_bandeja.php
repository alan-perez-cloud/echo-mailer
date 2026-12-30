<?php
require_once __DIR__ . '/../config/entrada.php';
// Guarda la respuesta escrita en la bandeja: queda programada (0), en revisión manual (2) o se envía ya.
header("Content-Type: application/json");

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/logs.php';
require __DIR__ . '/../config/modo_prueba.php';
require __DIR__ . '/../config/adjuntos.php';
require __DIR__ . '/../config/responder.php';

try {
    // si la subida supera post_max_size, PHP la descarta entera
    if (!$_POST && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        throw new RuntimeException('Los adjuntos superan el límite del servidor');
    }
    $datos = json_decode($_POST['datos'] ?? '', true);
    $id = intval($datos['id_respuesta'] ?? 0);
    $estado = $datos['estado'] ?? null;
    if (!$id || !in_array($estado, [0, 2], true)) {
        throw new RuntimeException('Faltan datos de la respuesta');
    }
    $para = null;
    if ($estado === 0 && empty($datos['ahora']) && !empty($datos['programada_para'])) {
        $para = DateTime::createFromFormat('Y-m-d\TH:i', $datos['programada_para'], new DateTimeZone('America/Lima'));
        if (!$para || $para->getTimestamp() < time() - 60) {
            throw new RuntimeException('Elige un día y una hora que no hayan pasado');
        }
        $para = $para->format('Y-m-d H:i:00');
    }

    $con = conectar();
    $stmt = $con->prepare("SELECT id_campaña, adjuntos FROM bandejas_campaña WHERE id = ?");
    $stmt->execute([$id]);
    $fila = $stmt->get_result()->fetch_assoc();
    if (!$fila) {
        throw new RuntimeException('Ese mensaje ya no existe');
    }

    $antes = leerAdjuntos($fila['adjuntos']);
    $siguen = array_filter($antes, fn($a) => in_array($a['archivo'], $datos['adjuntos'] ?? [], true));
    $adjuntos = guardarAdjuntos(array_values($siguen), $_FILES['adjuntos'] ?? []);

    // el texto vacío significa usar la plantilla
    $stmt = $con->prepare("UPDATE bandejas_campaña
        SET inc_audio = ?, inc_video = ?, inc_ficha = ?, estado = ?, respuesta_editada = ?, adjuntos = ?, programada_para = ? WHERE id = ?");
    $stmt->execute([
        intval(!empty($datos['audio'])),
        intval(!empty($datos['video'])),
        intval(!empty($datos['ficha'])),
        $estado,
        trim($datos['respuesta'] ?? '') ?: null,
        $adjuntos ? json_encode($adjuntos, JSON_UNESCAPED_UNICODE) : null,
        $para,
        $id
    ]);
    borrarAdjuntos(array_diff_key($antes, $siguen));

    $respuesta = ['ok' => true, 'modo_prueba' => modoPrueba()];
    if ($estado === 0 && !empty($datos['ahora'])) {
        $envio = responderCampana($con, (int) $fila['id_campaña'], $id);
        if ($envio['error']) {
            // queda programada, así que el cron lo vuelve a intentar
            $respuesta['ok'] = false;
            $respuesta['error'] = 'No se pudo enviar ahora y quedó programada. ' . ($envio['detalle'] ?? $envio['message']);
            $respuesta['guardada'] = true;
        }
    }
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
