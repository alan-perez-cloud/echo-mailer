<?php
// Modo de prueba: todo se envía a test_email y se leen solo respuestas de test_email.
// Está activo mientras no se ponga MODO_PRUEBA=0 en api/bandeja/.env
function modoPrueba() {
    Dotenv\Dotenv::createImmutable(__DIR__ . '/../bandeja')->safeLoad();
    return ($_ENV['MODO_PRUEBA'] ?? '1') !== '0';
}

// Columna de media_contacts que se usa como dirección
function columnaCorreo() {
    return modoPrueba() ? 'test_email' : 'email';
}
