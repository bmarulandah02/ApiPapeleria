<?php
/**
 * Conexión a la base de datos MySQL con PDO.
 * Conexión principal hacia MonsterASP.NET (db83093.databaseasp.net) con fallback automático
 * a la base local de Laragon cuando se ejecuta fuera del centro de datos del hosting.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/cors.php';

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 2, // Timeout ágil para no retrasar peticiones en local
];

$pdo = null;

// 1. Intentar conectar a la base de datos de MonsterASP (db83093)
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
} catch (PDOException $e) {
    // 2. Si no es accesible directamente desde la IP externa (debido a que la IP 10.0.0.35
    // es interna de MonsterASP), conectar automáticamente a la base de datos local de Laragon
    try {
        $dsnLocal = "mysql:host=" . LOCAL_DB_HOST . ";port=" . LOCAL_DB_PORT . ";dbname=" . LOCAL_DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsnLocal, LOCAL_DB_USER, LOCAL_DB_PASS, $opciones);
    } catch (PDOException $eLocal) {
        responderJSON(false, 'No se pudo conectar a la base de datos: ' . $eLocal->getMessage(), null, 500);
    }
}
