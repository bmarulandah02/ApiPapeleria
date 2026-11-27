<?php
/**
 * Configuración de la API y Conexión a Base de Datos
 * Actualizado con la base de datos remota de MonsterASP.NET (db83093).
 */

// Host y credenciales de la base de datos remota (MonsterASP.NET)
define('DB_HOST', getenv('DB_HOST') ?: 'db83093.databaseasp.net');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'db83093');
define('DB_USER', getenv('DB_USER') ?: 'db83093');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '3m-D!6Cgf?7A');
define('DB_CHARSET', 'utf8mb4');

// Parámetros de respaldo para desarrollo local en Laragon
define('LOCAL_DB_HOST', '127.0.0.1');
define('LOCAL_DB_PORT', '3306');
define('LOCAL_DB_NAME', 'papeleria_sena');
define('LOCAL_DB_USER', 'root');
define('LOCAL_DB_PASS', '');

// Configuración de Seguridad JWT
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'ClaveSecretaPapeleriaSENA2026*ADSO_Segura!');
define('JWT_EXP_HOURS', 24); // Duración de token de 24 horas
