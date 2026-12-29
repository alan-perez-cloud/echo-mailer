<?php
// Entrar al panel, y crear el usuario la primera vez.
const SIN_SESION = true;
require_once __DIR__ . '/../config/entrada.php';
require_once __DIR__ . '/../config/usuarios.php';

const MAX_INTENTOS_LOGIN = 5;
const MINUTOS_BLOQUEO = 15;

$con = conectar();
$hayUsuario = (bool) $con->query("SELECT 1 FROM users LIMIT 1")->fetch_row();
// el primer usuario se crea solo desde el mismo equipo; en el servidor se crea por consola
$aqui = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    exit(json_encode(['hayUsuario' => $hayUsuario, 'puedeCrear' => !$hayUsuario && $aqui]));
}

$d = json_decode(file_get_contents('php://input'), true) ?: [];

if (($d['accion'] ?? '') === 'crear') {
    if ($hayUsuario || !$aqui) {
        cortar(403, 'El usuario ya existe');
    }
    try {
        $id = guardarUsuario($con, null, $d);
    } catch (InvalidArgumentException $e) {
        cortar(400, $e->getMessage());
    }
    registrarLog($con, 'acceso', 'ok', null, null, 'Usuario creado');
    exit(json_encode(['llave' => abrirSesion($con, $id)]));
}

$ip = $_SERVER['REMOTE_ADDR'];
$stmt = $con->prepare("SELECT COUNT(*) FROM intentos_login WHERE ip = ? AND fecha > NOW() - INTERVAL " . MINUTOS_BLOQUEO . " MINUTE");
$stmt->execute([$ip]);
if ($stmt->get_result()->fetch_row()[0] >= MAX_INTENTOS_LOGIN) {
    cortar(429, 'Demasiados intentos. Espera ' . MINUTOS_BLOQUEO . ' minutos');
}

$nombre = trim((string) ($d['usuario'] ?? ''));
$stmt = $con->prepare("SELECT id, password FROM users WHERE username = ? OR email = ? LIMIT 1");
$stmt->execute([$nombre, $nombre]);
$u = $stmt->get_result()->fetch_assoc();
// se comprueba siempre un hash, para que la espera no delate si el usuario existe
$bien = password_verify((string) ($d['clave'] ?? ''), $u['password'] ?? '$2y$10$1twEOgUHQ67iir8FNv1ErendC139HAf9KbsKRz/w8ldKoVyctzZpW');

if (!$u || !$bien) {
    $con->prepare("INSERT INTO intentos_login (ip) VALUES (?)")->execute([$ip]);
    registrarLog($con, 'acceso', 'error', null, null, "Intento fallido desde $ip");
    cortar(400, 'El usuario o la contraseña no coinciden');
}
$con->prepare("DELETE FROM intentos_login WHERE ip = ? OR fecha < NOW() - INTERVAL 1 DAY")->execute([$ip]);
registrarLog($con, 'acceso', 'ok', null, null, "Entrada desde $ip");
echo json_encode(['llave' => abrirSesion($con, $u['id'])]);
