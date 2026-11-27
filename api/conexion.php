<?php
/**
 * Conexión a la base de datos MySQL con PDO.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/cors.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
} catch (PDOException $e) {
    responderJSON(false, 'No se pudo conectar a la base de datos: ' . $e->getMessage(), null, 500);
}
