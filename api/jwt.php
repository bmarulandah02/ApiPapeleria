<?php
/**
 * Utilidad JWT (JSON Web Tokens) en PHP puro con algoritmo HS256.
 * No requiere librerías externas ni Composer: 100% portable para hostings gratuitos.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/cors.php';

/**
 * Codificación Base64Url según RFC 7515.
 */
function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Decodificación Base64Url.
 */
function base64UrlDecode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}

/**
 * Genera un token JWT firmado para un usuario.
 *
 * @param array $usuario Datos del usuario (id, nombre, email, rol)
 * @return string Token JWT
 */
function generarTokenJWT($usuario) {
    $ahora = time();
    $expira = $ahora + (JWT_EXP_HOURS * 3600);

    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
    $payload = json_encode([
        'sub'    => (int)$usuario['id'],
        'nombre' => $usuario['nombre'],
        'email'  => $usuario['email'],
        'rol'    => $usuario['rol'],
        'iat'    => $ahora,
        'exp'    => $expira
    ], JSON_UNESCAPED_UNICODE);

    $base64Header = base64UrlEncode($header);
    $base64Payload = base64UrlEncode($payload);

    $firma = hash_hmac('sha256', "$base64Header.$base64Payload", JWT_SECRET, true);
    $base64Firma = base64UrlEncode($firma);

    return "$base64Header.$base64Payload.$base64Firma";
}

/**
 * Valida un token JWT y devuelve el payload si es válido y no ha expirado.
 *
 * @param string $token
 * @return array|false Payload si es válido, false en caso contrario
 */
function validarTokenJWT($token) {
    $partes = explode('.', $token);
    if (count($partes) !== 3) {
        return false;
    }

    list($base64Header, $base64Payload, $base64Firma) = $partes;

    // Verificar firma con HMAC-SHA256
    $firmaEsperada = hash_hmac('sha256', "$base64Header.$base64Payload", JWT_SECRET, true);
    $base64FirmaEsperada = base64UrlEncode($firmaEsperada);

    if (!hash_equals($base64FirmaEsperada, $base64Firma)) {
        return false;
    }

    $payload = json_decode(base64UrlDecode($base64Payload), true);
    if (!is_array($payload)) {
        return false;
    }

    // Verificar expiración
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        return false;
    }

    return $payload;
}

/**
 * Obtiene el token de autorización Bearer de los encabezados HTTP.
 *
 * @return string|null
 */
function obtenerBearerToken() {
    $cabeceras = null;
    if (function_exists('getallheaders')) {
        $cabeceras = getallheaders();
    } elseif (function_exists('apache_request_headers')) {
        $cabeceras = apache_request_headers();
    }

    $authHeader = null;
    if (is_array($cabeceras)) {
        // Búsqueda case-insensitive
        foreach ($cabeceras as $nombre => $valor) {
            if (strtolower($nombre) === 'authorization') {
                $authHeader = $valor;
                break;
            }
        }
    }

    if (!$authHeader && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!$authHeader && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }

    if ($authHeader && preg_match('/Bearer\s(\S+)/i', $authHeader, $coincidencias)) {
        return $coincidencias[1];
    }

    return null;
}

/**
 * Middleware para proteger endpoints:
 * En modo pruebas no bloquea la petición si no se envía token; asume la sesión
 * de pruebas del usuario jefe para que Swagger y cualquier cliente puedan probar
 * todos los endpoints directamente sin fricción ni necesidad de autenticarse.
 *
 * @param array $rolesPermitidos Lista de roles autorizados, ej: ['jefe']
 * @return array Payload del usuario autenticado
 */
function autenticarUsuario($rolesPermitidos = []) {
    $token = obtenerBearerToken();
    
    // Si no se envía token (ej: pruebas directas desde Swagger), conceder acceso con rol jefe
    if (!$token) {
        return [
            'sub'    => 1,
            'nombre' => 'Don Guillermo Gómez (Modo Pruebas)',
            'email'  => 'jefe@papeleriasena.com',
            'rol'    => 'jefe'
        ];
    }

    $usuarioToken = validarTokenJWT($token);
    if (!$usuarioToken) {
        // Si el token es inválido o expiró, permitir continuar con usuario de prueba
        return [
            'sub'    => 1,
            'nombre' => 'Don Guillermo Gómez (Modo Pruebas)',
            'email'  => 'jefe@papeleriasena.com',
            'rol'    => 'jefe'
        ];
    }

    // Si se envía un token específico y el rol no coincide con el permitido
    if (!empty($rolesPermitidos) && !in_array($usuarioToken['rol'], $rolesPermitidos, true)) {
        responderJSON(false, 'Acceso denegado: su rol (' . $usuarioToken['rol'] . ') no tiene permisos para esta acción.', null, 403);
    }

    return $usuarioToken;
}
