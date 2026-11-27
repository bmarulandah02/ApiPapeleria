<?php
/**
 * Configuración de cabeceras CORS, Content-Type y funciones de respuesta estándar.
 * Formato requerido por SENA ADSO: { "exito": bool, "mensaje": string, "datos": mixed }
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Responder inmediatamente al preflight de CORS
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

/**
 * Envía una respuesta JSON unificada con el formato oficial del proyecto.
 *
 * @param bool $exito true o false
 * @param string $mensaje Mensaje descriptivo para el cliente/usuario
 * @param mixed $datos Datos resultantes o arreglo de errores
 * @param int $codigoHttp Código de estado HTTP (200, 400, 401, 403, 404, 405, 500)
 */
function responderJSON($exito, $mensaje, $datos = null, $codigoHttp = 200) {
    http_response_code($codigoHttp);
    echo json_encode([
        'exito' => (bool)$exito,
        'mensaje' => (string)$mensaje,
        'datos' => $datos
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Obtiene los datos enviados en la petición (soporta JSON en php://input y application/x-www-form-urlencoded).
 *
 * @return array
 */
function obtenerDatosEntrada() {
    $cuerpoCrudo = file_get_contents('php://input');
    $datos = json_decode($cuerpoCrudo, true);
    if (!is_array($datos) && !empty($_POST)) {
        $datos = $_POST;
    }
    return is_array($datos) ? $datos : [];
}

/**
 * Obtiene el ID numérico recibido por GET o en el cuerpo de la petición.
 *
 * @return int|null
 */
function obtenerIdParametro() {
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        return (int)$_GET['id'];
    }
    $datos = obtenerDatosEntrada();
    if (isset($datos['id']) && is_numeric($datos['id'])) {
        return (int)$datos['id'];
    }
    return null;
}
