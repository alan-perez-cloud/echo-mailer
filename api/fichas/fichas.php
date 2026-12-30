<?php
require_once __DIR__ . '/../config/entrada.php';
// Fichas del artista: guardar la original, corregir, traducir y aprobar.
header("Content-Type: application/json");

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/logs.php';
require __DIR__ . '/../config/groq_fichas.php';
require __DIR__ . '/../config/subidos.php';

const CARPETA_FOTOS = __DIR__ . '/fotos/';
const CARPETA_PDF = __DIR__ . '/pdf/';

function buscarFicha($con, $campana, $idioma = null) {
    $stmt = $con->prepare("SELECT * FROM fichas WHERE `id_campaña` = ? AND " . ($idioma ? "original = 0 AND idioma = ?" : "original = 1"));
    $stmt->execute($idioma ? [$campana, $idioma] : [$campana]);
    $f = $stmt->get_result()->fetch_assoc();
    if ($f) {
        $f['datos'] = json_decode($f['datos'], true);
    }
    return $f;
}

function guardarFicha($con, $campana, $idioma, $original, $datos) {
    $con->prepare("INSERT INTO fichas (`id_campaña`, idioma, original, datos) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE original = VALUES(original), datos = VALUES(datos), aprobada_el = NULL")
        ->execute([$campana, $idioma, $original, json_encode($datos, JSON_UNESCAPED_UNICODE)]);
}

function idiomaValido($idioma) {
    return isset(IDIOMAS_FICHA[$idioma]) ? $idioma : throw new RuntimeException('Ese idioma no está disponible');
}

// Deja solo lo que lleva la ficha y quita las filas vacías
function limpiarDatos($d) {
    $texto = fn($v, $max = 200) => mb_substr(trim(is_string($v ?? null) ? $v : ''), 0, $max);
    $fila = fn($f, $campos) => array_combine(array_keys($campos), array_map(fn($c, $max) => $texto($f[$c] ?? '', $max), array_keys($campos), $campos));
    $filas = fn($lista, $campos) => array_values(array_filter(
        array_map(fn($f) => $fila($f, $campos), array_slice(is_array($lista) ? $lista : [], 0, 30)),
        fn($f) => implode('', $f) !== ''
    ));
    $foto = basename($texto($d['foto'] ?? ''));
    $foto = $foto !== '' && is_file(CARPETA_FOTOS . $foto) ? $foto : '';
    $lado = fn($v) => max(0, min(100, round(is_numeric($v) ? $v : 50, 1)));
    return [
        'foto' => $foto,
        // solo si se acomodó: las fichas anteriores no cambian
        ...($foto !== '' && is_array($d['foco'] ?? null) ? ['foco' => ['x' => $lado($d['foco']['x'] ?? null), 'y' => $lado($d['foco']['y'] ?? null)]] : []),
        'nombre' => $texto($d['nombre'] ?? ''),
        'estilo' => $texto($d['estilo'] ?? ''),
        'grupo' => $texto($d['grupo'] ?? '', 5000),
        'musicos' => $filas($d['musicos'] ?? [], ['nombre' => 120, 'instrumento' => 120, 'bio' => 800]),
        'festivales' => $texto($d['festivales'] ?? '', 2000),
        'prensa' => $filas($d['prensa'] ?? [], ['frase' => 500, 'medio' => 200]),
        'contacto' => $fila($d['contacto'] ?? [], ['nombre' => 120, 'correo' => 150, 'telefono' => 60]),
        'redes' => $fila($d['redes'] ?? [], array_fill_keys(['instagram', 'youtube', 'spotify', 'bandcamp', 'facebook', 'web'], 300)),
    ];
}

function textosDe($d) {
    $t = [$d['estilo'], $d['grupo'], $d['festivales']];
    foreach ($d['musicos'] as $m) {
        array_push($t, $m['instrumento'], $m['bio']);
    }
    foreach ($d['prensa'] as $p) {
        array_push($t, $p['frase'], $p['medio']);
    }
    return array_values(array_unique(array_filter($t, fn($x) => $x !== '')));
}

function nombresDe($d) {
    return array_values(array_filter([$d['nombre'] ?? '', $d['contacto']['nombre'] ?? '', ...array_column($d['musicos'] ?? [], 'nombre')]));
}

function subirFoto($campana) {
    $f = $_FILES['foto'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('La foto no llegó completa');
    }
    $tipo = (getimagesize($f['tmp_name']) ?: [])['mime'] ?? '';
    if ($tipo !== 'image/jpeg') {
        throw new RuntimeException('Ese archivo no es una foto');
    }
    $nombre = $campana . '-' . bin2hex(random_bytes(8)) . '.jpg';
    if (!move_uploaded_file($f['tmp_name'], CARPETA_FOTOS . $nombre)) {
        throw new RuntimeException('No se pudo guardar la foto en el servidor');
    }
    return $nombre;
}

function traducirFicha($con, $campana, $idioma) {
    $original = buscarFicha($con, $campana) ?: throw new RuntimeException('Guarda primero los datos de la ficha');
    $copia = buscarFicha($con, $campana, $idioma);
    $textos = textosDe($original['datos']);
    // lo que ya estaba traducido se queda, con sus correcciones: solo se pide lo nuevo
    $hechos = array_intersect_key($copia['datos'] ?? [], array_flip($textos));
    $faltan = array_values(array_filter($textos, fn($t) => !isset($hechos[$t])));
    if ($faltan) {
        $nuevos = traducirTextos($faltan, $original['idioma'], $idioma, nombresDe($original['datos']));
        $hechos += array_combine($faltan, $nuevos);
    }
    if ($faltan || !$copia) {
        guardarFicha($con, $campana, $idioma, 0, (object) $hechos);
        registrarLog($con, 'ficha', 'ok', $campana, null, 'Traducida a ' . IDIOMAS_FICHA[$idioma] . ': ' . count($faltan) . ' textos');
    }
}

// Quita de Archivos las fichas en PDF que ya no valen. Los enlaces puestos a mano no se tocan.
function quitarPdf($con, $campana, $idioma = null) {
    $stmt = $con->prepare("SELECT id, url FROM archivos WHERE `campaña_id` = ? AND tipo = 'ficha' AND url LIKE ?" . ($idioma ? " AND idioma = ?" : ""));
    $stmt->execute([$campana, '%' . RUTA_PDF . '%', ...($idioma ? [$idioma] : [])]);
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $a) {
        $con->prepare("DELETE FROM archivos WHERE id = ?")->execute([$a['id']]);
        borrarSubido($con, $a['url']);
    }
}

// El PDF llega hecho desde el navegador: aquí solo se comprueba y se guarda
function guardarPdf($campo, $idioma, $grupo) {
    $f = $_FILES[$campo] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
        throw new RuntimeException('El PDF no llegó completo. Vuelve a intentarlo');
    }
    $archivo = nombreLimpio($grupo, 'Ficha') . "-$idioma-" . bin2hex(random_bytes(5)) . '.pdf';
    if (!move_uploaded_file($f['tmp_name'], CARPETA_PDF . $archivo)) {
        throw new RuntimeException('No se pudo guardar el PDF en el servidor');
    }
    return $archivo;
}

function publicarPdf($con, $campana, $idioma, $archivo) {
    $url = direccionApi() . RUTA_PDF . $archivo;
    quitarPdf($con, $campana, $idioma);
    // un lanzamiento lleva una sola ficha por idioma: si había otra puesta a mano, sale
    $stmt = $con->prepare("SELECT id, url FROM archivos WHERE `campaña_id` = ? AND tipo = 'ficha' AND idioma = ?");
    $stmt->execute([$campana, $idioma]);
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $a) {
        $con->prepare("DELETE FROM archivos WHERE id = ?")->execute([$a['id']]);
        borrarSubido($con, $a['url']);
    }
    $con->prepare("INSERT INTO archivos (`campaña_id`, tipo, idioma, url) VALUES (?, 'ficha', ?, ?)")->execute([$campana, $idioma, $url]);
    registrarLog($con, 'ficha', 'ok', $campana, null, "PDF creado: $archivo");
}

$con = null;
$campana = 0;
$accion = 'leer';
try {
    $con = conectar();
    if (isset($_GET['foto'])) {
        // la foto para armar el PDF: el navegador solo puede usarla si llega por la API
        $foto = CARPETA_FOTOS . basename($_GET['foto']);
        if (!preg_match('/^\d+-[a-f0-9]{16}\.jpg$/', $_GET['foto']) || !is_file($foto)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($foto));
        readfile($foto);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $campana = intval($_GET['campana'] ?? 0);
        $stmt = $con->prepare("SELECT idioma, original, datos, aprobada_el FROM fichas WHERE `id_campaña` = ?");
        $stmt->execute([$campana]);
        $fichas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($fichas as &$f) {
            $f['original'] = (bool) $f['original'];
            $f['datos'] = json_decode($f['datos']);
        }
        exit(json_encode($fichas, JSON_UNESCAPED_UNICODE));
    }

    $d = $_POST ?: json_decode(file_get_contents('php://input'), true) ?: [];
    $accion = $d['accion'] ?? '';
    $campana = intval($d['campana'] ?? 0);
    $stmt = $con->prepare("SELECT id FROM `campañas` WHERE id = ?");
    $stmt->execute([$campana]);
    if (!$stmt->get_result()->fetch_assoc()) {
        throw new RuntimeException('Ese lanzamiento ya no existe');
    }

    $r = ['ok' => true];
    switch ($accion) {
        case 'foto':
            $r['foto'] = subirFoto($campana);
            break;

        case 'guardar':
            $idioma = idiomaValido($d['idioma'] ?? '');
            $datos = limpiarDatos($d['datos'] ?? []);
            if ($datos['nombre'] === '') {
                throw new RuntimeException('Escribe el nombre del grupo');
            }
            $antes = buscarFicha($con, $campana);
            // si la original cambia de idioma, sus copias salieron de otro texto
            if ($antes && $antes['idioma'] !== $idioma) {
                $con->prepare("DELETE FROM fichas WHERE `id_campaña` = ?")->execute([$campana]);
                $antes = null;
            }
            if (!$antes || $antes['datos'] != $datos) {
                guardarFicha($con, $campana, $idioma, 1, $datos);
                quitarPdf($con, $campana);
                // las copias llevan la foto y los nombres de la original: hay que mirarlas otra vez
                $con->prepare("UPDATE fichas SET aprobada_el = NULL WHERE `id_campaña` = ?")->execute([$campana]);
            }
            break;

        case 'idiomas':
            $elegidos = array_map('idiomaValido', $d['idiomas'] ?? []);
            foreach (array_diff(array_keys(IDIOMAS_FICHA), $elegidos, [buscarFicha($con, $campana)['idioma'] ?? '']) as $fuera) {
                quitarPdf($con, $campana, $fuera);
            }
            $stmt = $con->prepare("DELETE FROM fichas WHERE `id_campaña` = ? AND original = 0 AND NOT FIND_IN_SET(idioma, ?)");
            $stmt->execute([$campana, implode(',', $elegidos)]);
            break;

        case 'corregir':
            $r += corregirTexto((string) ($d['texto'] ?? ''), idiomaValido($d['idioma'] ?? ''), array_filter((array) ($d['nombres'] ?? []), 'is_string'));
            break;

        case 'traducir':
            traducirFicha($con, $campana, idiomaValido($d['idioma'] ?? ''));
            break;

        case 'texto':
            $f = buscarFicha($con, $campana, idiomaValido($d['idioma'] ?? ''));
            $de = $d['de'] ?? '';
            $a = trim($d['a'] ?? '');
            if (!isset($f['datos'][$de]) || $a === '') {
                throw new RuntimeException('El texto no puede quedar vacío');
            }
            $f['datos'][$de] = $a;
            guardarFicha($con, $campana, $f['idioma'], 0, $f['datos']);
            quitarPdf($con, $campana, $f['idioma']);
            break;

        case 'aprobar':
            $original = buscarFicha($con, $campana);
            $copia = buscarFicha($con, $campana, idiomaValido($d['idioma'] ?? ''));
            if (!$original || !$copia) {
                throw new RuntimeException('Esa ficha ya no existe');
            }
            // la original se aprueba con la primera copia: se revisan una al lado de la otra
            // primero se guardan todos los archivos: si uno llega mal, no queda aprobada a medias
            $listas = [];
            foreach ($original['aprobada_el'] ? ['copia' => $copia] : ['original' => $original, 'copia' => $copia] as $cual => $f) {
                $listas[] = [$f, guardarPdf($cual, $f['idioma'], $original['datos']['nombre'])];
            }
            foreach ($listas as [$f, $archivo]) {
                publicarPdf($con, $campana, $f['idioma'], $archivo);
                $con->prepare("UPDATE fichas SET aprobada_el = NOW() WHERE id = ?")->execute([$f['id']]);
            }
            break;

        default:
            throw new RuntimeException('Acción no válida');
    }
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
} catch (EsperaGroq $e) {
    echo json_encode(['espera' => $e->segundos]);
} catch (Throwable $e) {
    if ($con) {
        registrarLog($con, 'ficha', 'error', $campana ?: null, null, "$accion: " . $e->getMessage() . ($e->getPrevious() ? '. ' . $e->getPrevious()->getMessage() : ''));
    }
    http_response_code(500);
    $visible = get_class($e) === 'RuntimeException' ? $e->getMessage() : 'No se pudo completar. El detalle quedó en el registro';
    echo json_encode(['error' => $visible], JSON_UNESCAPED_UNICODE);
}
