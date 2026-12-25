<?php
// Cifra las contraseñas de las cuentas de envío. La clave está en api/bandeja/.env, fuera de la base:
// una copia de la base sola no sirve para leerlas.
require_once __DIR__ . '/../vendor/autoload.php';

const MARCA_CIFRADO = 'enc:';

function claveCuentas($crear = false) {
    $env = __DIR__ . '/../bandeja/.env';
    $leida = is_file($env) ? (Dotenv\Dotenv::parse(file_get_contents($env))['CLAVE_CUENTAS'] ?? '') : '';
    if (!$leida && $crear) {
        $leida = base64_encode(random_bytes(32));
        if (!file_put_contents($env, "\nCLAVE_CUENTAS=\"$leida\"\n", FILE_APPEND | LOCK_EX)) {
            throw new RuntimeException('No se pudo guardar CLAVE_CUENTAS en api/bandeja/.env');
        }
    }
    $clave = base64_decode($leida, true);
    if (!$clave || strlen($clave) !== 32) {
        throw new RuntimeException('Falta CLAVE_CUENTAS en api/bandeja/.env, o no es válida');
    }
    return $clave;
}

function cifrar($texto, $crear = true) {
    $iv = random_bytes(12);
    $cifrado = openssl_encrypt($texto, 'aes-256-gcm', claveCuentas($crear), OPENSSL_RAW_DATA, $iv, $sello);
    return MARCA_CIFRADO . base64_encode($iv . $sello . $cifrado);
}

// Las guardadas antes del cifrado se devuelven tal cual
function descifrar($guardado) {
    if (!str_starts_with((string) $guardado, MARCA_CIFRADO)) {
        return $guardado;
    }
    $datos = base64_decode(substr($guardado, strlen(MARCA_CIFRADO)));
    $texto = openssl_decrypt(substr($datos, 28), 'aes-256-gcm', claveCuentas(), OPENSSL_RAW_DATA, substr($datos, 0, 12), substr($datos, 12, 16));
    if ($texto === false) {
        throw new RuntimeException('No se pudo leer la contraseña: CLAVE_CUENTAS cambió, vuelve a escribirla en Cuentas');
    }
    return $texto;
}
