<?php
/**
 * Configuración de la API y Conexión a Base de Datos
 * Compatible con servidores locales (Laragon/XAMPP) y hostings gratuitos.
 */

// Configuración de Base de Datos
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'papeleria_sena');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de Seguridad JWT
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'ClaveSecretaPapeleriaSENA2026*ADSO_Segura!');
define('JWT_EXP_HOURS', 24); // Duración de token de 24 horas
