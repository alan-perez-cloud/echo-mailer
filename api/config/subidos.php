<?php
// Archivos que se guardan en este servidor: audio, video y fichas.

const CARPETA_SUBIDOS = __DIR__ . '/../archivos/subidos/';
const RUTA_SUBIDOS = '/archivos/subidos/';
const RUTA_PDF = '/fichas/pdf/';

// Dirección de la carpeta api que verán los medios en sus enlaces
function direccionApi() {
    if ($publica = entorno('URL_PUBLICA')) {
        return rtrim($publica, '/');
    }
    $seguro = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($seguro ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME'], 2);
}

// Nombre limpio para que el medio reciba "Grupo-Lanzamiento.wav" y no "mezcla final 3.wav"
function nombreLimpio($texto, $otro) {
    $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto) ?: '';
    return substr(trim(preg_replace('/[^A-Za-z0-9]+/', '-', str_replace(["'", '"', '^', '~', '`'], '', $t)), '-'), 0, 70) ?: $otro;
}

// Borra el archivo de un enlace, solo si está guardado aquí y ya nadie lo usa
function borrarSubido($con, $url) {
    $stmt = $con->prepare("SELECT id FROM archivos WHERE url = ? LIMIT 1");
    $stmt->execute([$url]);
    if ($stmt->get_result()->fetch_assoc()) {
        return;
    }
    if (preg_match('#' . RUTA_SUBIDOS . '([a-f0-9]{12})/#', $url, $m)) {
        $carpeta = CARPETA_SUBIDOS . $m[1];
        array_map('unlink', glob("$carpeta/*") ?: []);
        @rmdir($carpeta);
    } elseif (str_contains($url, RUTA_PDF)) {
        @unlink(__DIR__ . '/../fichas/pdf/' . basename($url));
    }
}
