<?php
// Archivos que se adjuntan a una respuesta de la bandeja. Se guardan hasta que se envía.
const CARPETA_ADJUNTOS = __DIR__ . '/../adjuntos';
// Gmail rechaza correos de más de 25 MB y el adjunto crece un tercio al enviarse
const MAX_ADJUNTOS = 15 * 1024 * 1024;
const TIPOS_ADJUNTO = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'mp3', 'wav', 'flac', 'm4a', 'aif', 'aiff', 'mp4', 'mov', 'zip'];

function leerAdjuntos($json) {
    return json_decode((string) $json, true) ?: [];
}

function rutaAdjunto($adjunto) {
    return CARPETA_ADJUNTOS . '/' . basename($adjunto['archivo']);
}

function borrarAdjuntos($adjuntos) {
    foreach ($adjuntos as $a) {
        if (is_file(rutaAdjunto($a))) {
            unlink(rutaAdjunto($a));
        }
    }
}

// Une los que se conservan con los recién subidos y devuelve la lista final
function guardarAdjuntos($conservados, $subidos) {
    $nuevos = [];
    foreach ($subidos['name'] ?? [] as $i => $nombre) {
        if ($subidos['error'][$i] !== UPLOAD_ERR_OK) {
            throw new RuntimeException("No se pudo subir $nombre");
        }
        if (!in_array(strtolower(pathinfo($nombre, PATHINFO_EXTENSION)), TIPOS_ADJUNTO, true)) {
            throw new RuntimeException("$nombre no es un tipo de archivo permitido");
        }
        $nuevos[] = ['nombre' => $nombre, 'archivo' => bin2hex(random_bytes(16)), 'bytes' => $subidos['size'][$i], 'tmp' => $subidos['tmp_name'][$i]];
    }
    if (array_sum(array_column(array_merge($conservados, $nuevos), 'bytes')) > MAX_ADJUNTOS) {
        throw new RuntimeException('Los adjuntos pasan de 15 MB, envía los archivos grandes con un enlace');
    }
    foreach ($nuevos as &$a) {
        if (!move_uploaded_file($a['tmp'], rutaAdjunto($a))) {
            throw new RuntimeException("No se pudo guardar {$a['nombre']}");
        }
        unset($a['tmp']);
    }
    return array_merge($conservados, $nuevos);
}
