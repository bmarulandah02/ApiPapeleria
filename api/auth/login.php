<?php
/**
 * POST /api/auth/login.php
 * Inicio de sesión y emisión de token JWT.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$datos = obtenerDatosEntrada();
$email = isset($datos['email']) ? trim((string)$datos['email']) : '';
$password = isset($datos['password']) ? (string)$datos['password'] : '';

$errores = [];
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'Debe proporcionar un correo electrónico válido';
}
if ($password === '') {
    $errores[] = 'La contraseña es obligatoria';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    $stmt = $pdo->prepare("SELECT id, nombre, email, password, rol, activo FROM usuarios WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        responderJSON(false, 'Credenciales incorrectas: correo o contraseña no válidos', null, 401);
    }

    if ((int)$usuario['activo'] !== 1) {
        responderJSON(false, 'Usuario inactivo. Comuníquese con el administrador', null, 403);
    }

    if (!password_verify($password, $usuario['password'])) {
        responderJSON(false, 'Credenciales incorrectas: correo o contraseña no válidos', null, 401);
    }

    // Generar token JWT
    $token = generarTokenJWT($usuario);

    responderJSON(true, 'Inicio de sesión exitoso', [
        'token'   => $token,
        'usuario' => [
            'id'     => (int)$usuario['id'],
            'nombre' => $usuario['nombre'],
            'email'  => $usuario['email'],
            'rol'    => $usuario['rol']
        ]
    ], 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno del servidor al procesar el inicio de sesión', null, 500);
}
