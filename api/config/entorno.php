<?php
// Lee api/bandeja/.env, donde van las claves y lo que cambia entre esta computadora y el servidor.
require_once __DIR__ . '/../vendor/autoload.php';

Dotenv\Dotenv::createImmutable(__DIR__ . '/../bandeja')->safeLoad();

function entorno($nombre, $defecto = '') {
    return $_ENV[$nombre] ?? $defecto;
}
