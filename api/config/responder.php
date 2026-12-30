<?php
require_once __DIR__ . '/cifrado.php';
// Responde los mensajes con tarea asignada de una campaña. Lo usan el botón de la bandeja y el cron.

require_once __DIR__ . '/adjuntos.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Con $id_mensaje solo se envía ese, y espera un momento si el cron está enviando
// Con $programadas salen solo las que tienen día y hora, y ya les tocó
function responderCampana($con, $id_campana, $id_mensaje = null, $programadas = false) {
    // que el botón y el cron no respondan lo mismo a la vez
    $espera = $id_mensaje ? 15 : 0;
    if (!$con->query("SELECT GET_LOCK('echo_respuestas', $espera)")->fetch_row()[0]) {
        return ['data' => [], 'error' => true, 'message' => 'Ya se están enviando respuestas'];
    }
    try {
        return enviarRespuestas($con, $id_campana, $id_mensaje, $programadas);
    } finally {
        $con->query("SELECT RELEASE_LOCK('echo_respuestas')");
    }
}

function enviarRespuestas($con, $id_campana, $id_mensaje = null, $programadas = false) {
    $correo = columnaCorreo();
    // la que tiene hora espera a su hora, salvo que se pida enviarla ahora
    $cuando = match (true) {
        (bool) $id_mensaje => '1',
        $programadas => 'b.programada_para <= NOW()',
        default => '(b.programada_para IS NULL OR b.programada_para <= NOW())',
    };
    $sql = "SELECT
                b.id_contacto,
                m.$correo AS email,
                b.id,
                b.asunto,
                b.idioma,
                b.mensaje,
                b.inc_audio,
                b.inc_video,
                b.inc_ficha,
                b.respuesta_editada,
                b.adjuntos,
                r.prefijo,
                r.respuesta,
                r.despedida,
                audio.url AS audio_url,
                video.url AS video_url,
                ficha.url AS ficha_url
            FROM bandejas_campaña b
            LEFT JOIN media_contacts m
                ON m.id = b.id_contacto
            LEFT JOIN respuestas_plantillas r
                ON CASE b.idioma
                    WHEN 'French' THEN 'fr'
                    WHEN 'Spanish' THEN 'esp'
                    WHEN 'English' THEN 'en'
                    WHEN 'Korean' THEN 'ko'
                    WHEN 'Russian' THEN 'ru'
                    WHEN 'Japanese' THEN 'jp'
                    WHEN 'Ukrainian' THEN 'uk'
                  END = r.idioma
            LEFT JOIN archivos AS audio
                ON audio.campaña_id = b.id_campaña
               AND audio.tipo = 'audio'
               AND b.inc_audio = 1
            LEFT JOIN archivos AS video
                ON video.campaña_id = b.id_campaña
               AND video.tipo = 'video'
               AND b.inc_video = 1
            LEFT JOIN archivos AS ficha
                ON ficha.campaña_id = b.id_campaña
               AND ficha.tipo = 'ficha'
               AND b.inc_ficha = 1
               AND ficha.idioma = CASE b.idioma
                    WHEN 'French' THEN 'fr'
                    WHEN 'Spanish' THEN 'esp'
                    WHEN 'English' THEN 'en'
                    WHEN 'Korean' THEN 'ko'
                    WHEN 'Russian' THEN 'ru'
                    WHEN 'Japanese' THEN 'jp'
                    WHEN 'Ukrainian' THEN 'uk'
               END
            WHERE b.estado = 0
              AND b.id_campaña = ?
              AND (? IS NULL OR b.id = ?)
              AND $cuando
            GROUP BY b.id"; // si hay dos audios guardados, que no salgan dos correos

    $stmt = $con->prepare($sql);
    $stmt->execute([$id_campana, $id_mensaje, $id_mensaje]);
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (!$filas) {
        return ['data' => [], 'error' => false, 'message' => 'No hay respuestas por enviar'];
    }

    $stmtCred = $con->prepare("SELECT ea.smtp_host, ea.smtp_port, ea.email, ea.password, ea.encryption, ea.sender_name
        FROM campañas c
        INNER JOIN email_accounts ea ON ea.id = c.id_email_account
        WHERE c.id = ?");
    $stmtCred->bind_param("i", $id_campana);
    $stmtCred->execute();
    $cred = $stmtCred->get_result()->fetch_assoc();

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $cred['smtp_host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $cred['email'];
    $mail->Password   = descifrar($cred['password']);
    $mail->SMTPSecure = $cred['encryption'];
    $mail->Port       = $cred['smtp_port'];
    $mail->CharSet    = 'UTF-8';
    $mail->Timeout    = 60;

    $conError = 0;
    $detalle = '';
    foreach ($filas as $fila) {
        try {
            $mail->setFrom($cred['email'], $cred['sender_name']);
            $mail->clearAddresses();
            $mail->clearAttachments();
            $mail->addAddress((string) $fila['email']);
            // si el medio ya respondió con "Re:", no repetirlo
            $mail->Subject = preg_match('/^re\s*:/i', $fila['asunto'])
                ? $fila['asunto']
                : trim($fila['prefijo'] . ' ' . $fila['asunto']);
            $mail->Body = armarRespuesta($fila);
            $adjuntos = leerAdjuntos($fila['adjuntos']);
            foreach ($adjuntos as $a) {
                $mail->addAttachment(rutaAdjunto($a), $a['nombre']);
            }
            $mail->send();

            $stmtUpd = $con->prepare("UPDATE bandejas_campaña SET estado = 1, adjuntos = NULL WHERE id = ?");
            $stmtUpd->bind_param("i", $fila['id']);
            $stmtUpd->execute();
            borrarAdjuntos($adjuntos);
            registrarLog($con, 'respuesta', 'ok', $id_campana, $fila['id_contacto'], $fila['email']);
        } catch (Exception $e) {
            // sigue en estado 0, se reintenta la próxima vez
            $conError++;
            $detalle = $e->getMessage();
            registrarLog($con, 'respuesta', 'error', $id_campana, $fila['id_contacto'], $fila['email'] . ': ' . $e->getMessage());
            // las que tienen hora se miran cada minuto: que no insista cada minuto
            $con->prepare("UPDATE bandejas_campaña SET programada_para = NOW() + INTERVAL 15 MINUTE WHERE id = ? AND programada_para <= NOW()")
                ->execute([$fila['id']]);
        }
    }

    // refrescar bandeja
    $stmtRef = $con->prepare("SELECT id_contacto, asunto, idioma, mensaje, id FROM bandejas_campaña WHERE id_campaña = ? AND estado = 0");
    $stmtRef->bind_param("i", $id_campana);
    $stmtRef->execute();

    return [
        'data' => $stmtRef->get_result()->fetch_all(MYSQLI_ASSOC),
        'error' => $conError > 0,
        'detalle' => $detalle,
        'message' => $conError > 0 ? "$conError emails no se pudieron enviar" : 'Emails enviados y bandeja recargada'
    ];
}

// Lo escrito en la bandeja o la plantilla en el idioma del medio, más los enlaces que pidió. Si falta algo no se envía incompleto.
function armarRespuesta($fila) {
    if (!$fila['respuesta_editada'] && !$fila['respuesta']) {
        throw new Exception("Falta la plantilla de respuesta en {$fila['idioma']}");
    }
    $mensaje = $fila['respuesta_editada']
        ?: trim(trim($fila['respuesta']) . "\n\n" . trim((string) $fila['despedida']));
    foreach (['audio', 'video', 'ficha'] as $tipo) {
        if (!$fila["inc_$tipo"]) {
            continue;
        }
        if (!$fila["{$tipo}_url"]) {
            throw new Exception("Falta el enlace de $tipo en Archivos ({$fila['idioma']})");
        }
        $mensaje .= "\n\n" . $fila["{$tipo}_url"];
    }
    return $mensaje;
}
