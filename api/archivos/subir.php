<?php
// Sube audio, video o PDF por partes: así no importa el límite de tamaño de PHP.
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require __DIR__ . '/../config/conexion.php';
require __DIR__ . '/../config/logs.php';
require __DIR__ . '/../config/subidos.php';

const FORMATOS = [
    'audio' => ['wav', 'flac', 'mp3'],
    'video' => ['mp4', 'mov'],
    'ficha' => ['pdf'],
];

function guardarParte($temporal, $desde, $total) {
    if ($desde === 0) {
        foreach (glob(dirname($temporal) . '/echo-subida-*') ?: [] as $viejo) {
            if (filemtime($viejo) < time() - 86400) {
                @unlink($viejo);
            }
        }
        if (disk_free_space(CARPETA_SUBIDOS) < $total + 200 * 1024 * 1024) {
            throw new RuntimeException('No hay espacio en el disco para ese archivo');
        }
    }
    $f = fopen($temporal, 'c+b');
    $tiene = fstat($f)['size'];
    if ($tiene < $desde) {
        throw new RuntimeException('Se perdió una parte del archivo. Vuelve a subirlo');
    }
    // si una parte se repite por un corte, pisa la anterior
    ftruncate($f, $desde);
    fseek($f, $desde);
    $escrito = stream_copy_to_stream(fopen('php://input', 'rb'), $f);
    if (!$escrito || !fflush($f)) {
        throw new RuntimeException('No se pudo escribir el archivo en el servidor');
    }
    fclose($f);
    return $desde + $escrito;
}

function terminar($con, $temporal, $campana, $tipo, $idioma, $extension, $total) {
    if (!is_file($temporal) || filesize($temporal) !== $total) {
        throw new RuntimeException('El archivo no llegó completo. Vuelve a subirlo');
    }
    $contenido = function_exists('mime_content_type') ? (string) mime_content_type($temporal) : '';
    if (!in_array($extension, FORMATOS[$tipo], true) || str_starts_with($contenido, 'text/') || str_starts_with($contenido, 'image/')
        || ($extension === 'pdf' && $contenido !== '' && $contenido !== 'application/pdf')) {
        throw new RuntimeException('Ese archivo no es un ' . strtoupper(implode(', ', FORMATOS[$tipo])));
    }
    $id = bin2hex(random_bytes(6));
    $nombre = nombreLimpio("{$campana['artista']} {$campana['nombre_lanzamiento']}", ucfirst($tipo)) . ($idioma ? "-$idioma" : '');
    mkdir(CARPETA_SUBIDOS . $id);
    if (!rename($temporal, CARPETA_SUBIDOS . "$id/$nombre.$extension")) {
        throw new RuntimeException('No se pudo guardar el archivo en el servidor');
    }
    @chmod(CARPETA_SUBIDOS . "$id/$nombre.$extension", 0644);
    $foto = $_FILES['miniatura'] ?? null;
    if ($foto && $foto['error'] === UPLOAD_ERR_OK && (getimagesize($foto['tmp_name'])['mime'] ?? '') === 'image/jpeg') {
        move_uploaded_file($foto['tmp_name'], CARPETA_SUBIDOS . "$id/$nombre.jpg");
    }

    // un lanzamiento lleva un audio, un video y una ficha por idioma: el nuevo ocupa el lugar del anterior
    $stmt = $con->prepare("SELECT id, url FROM archivos WHERE `campaña_id` = ? AND tipo = ? AND (tipo <> 'ficha' OR idioma = ?)");
    $stmt->execute([$campana['id'], $tipo, $idioma]);
    $antes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $url = direccionApi() . RUTA_SUBIDOS . "$id/$nombre.$extension";
    $con->prepare("INSERT INTO archivos (`campaña_id`, tipo, idioma, url) VALUES (?, ?, ?, ?)")->execute([$campana['id'], $tipo, $idioma, $url]);
    foreach ($antes as $a) {
        $con->prepare("DELETE FROM archivos WHERE id = ?")->execute([$a['id']]);
        borrarSubido($con, $a['url']);
    }
    registrarLog($con, 'archivo', 'ok', $campana['id'], null, "Subido $tipo: $nombre.$extension, " . round($total / 1048576, 1) . ' MB');
    return $url;
}

$con = null;
$campana = 0;
$accion = $_GET['accion'] ?? '';
$tipo = $_GET['tipo'] ?? '';
try {
    $con = conectar();
    $campana = intval($_GET['campana'] ?? 0);
    $total = intval($_GET['total'] ?? 0);
    if (!preg_match('/^[a-f0-9]{16,40}$/', $_GET['subida'] ?? '') || !isset(FORMATOS[$tipo])) {
        throw new RuntimeException('Faltan datos de la subida');
    }
    $temporal = sys_get_temp_dir() . '/echo-subida-' . $_GET['subida'];

    switch ($accion) {
        case 'parte':
            $r = ['recibido' => guardarParte($temporal, max(0, intval($_GET['desde'] ?? 0)), $total)];
            break;
        case 'listo':
            $stmt = $con->prepare("SELECT id, artista, nombre_lanzamiento FROM `campañas` WHERE id = ?");
            $stmt->execute([$campana]);
            $fila = $stmt->get_result()->fetch_assoc() ?: throw new RuntimeException('Ese lanzamiento ya no existe');
            $idioma = $tipo === 'ficha' ? preg_replace('/[^a-z]/', '', $_GET['idioma'] ?? '') : null;
            $r = ['url' => terminar($con, $temporal, $fila, $tipo, $idioma, strtolower($_GET['extension'] ?? ''), $total)];
            break;
        case 'cancelar':
            @unlink($temporal);
            $r = ['ok' => true];
            break;
        default:
            throw new RuntimeException('Acción no válida');
    }
    echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    if (isset($temporal) && $accion === 'listo') {
        @unlink($temporal);
    }
    if ($con) {
        registrarLog($con, 'archivo', 'error', $campana ?: null, null, "$accion $tipo: " . $e->getMessage());
    }
    http_response_code(500);
    echo json_encode(['error' => get_class($e) === 'RuntimeException' ? $e->getMessage() : 'No se pudo subir. El detalle quedó en el registro'], JSON_UNESCAPED_UNICODE);
}
