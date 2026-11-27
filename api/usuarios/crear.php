<?php
/**
 * POST /api/usuarios/crear.php
 * Crear un nuevo usuario / trabajador (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$datos = obtenerDatosEntrada();

$nombre = isset($datos['nombre']) ? trim((string)$datos['nombre']) : '';
$email = isset($datos['email']) ? trim((string)$datos['email']) : '';
$password = isset($datos['password']) ? (string)$datos['password'] : '';
$rol = isset($datos['rol']) ? strtolower(trim((string)$datos['rol'])) : 'empleado';

$errores = [];
if ($nombre === '') {
    $errores[] = 'El nombre es obligatorio';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'Debe ingresar un correo electrónico válido';
}
if (strlen($password) < 6) {
    $errores[] = 'La contraseña debe tener mínimo 6 caracteres';
}
if (!in_array($rol, ['jefe', 'empleado'], true)) {
    $errores[] = 'El rol debe ser jefe o empleado';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    // Validar email único
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        responderJSON(false, 'El correo electrónico ya está registrado', null, 400);
    }

    $hashPassword = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol, activo, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
    $stmt->execute([$nombre, $email, $hashPassword, $rol]);
    $nuevoId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT id, nombre, email, rol, activo, created_at FROM usuarios WHERE id = ?");
    $stmt->execute([$nuevoId]);
    $creado = $stmt->fetch();
    $creado['id'] = (int)$creado['id'];
    $creado['activo'] = (int)$creado['activo'];

    responderJSON(true, 'Usuario creado con éxito', $creado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al registrar usuario', null, 500);
}
