<?php
/**
 * POST /api/usuarios/actualizar.php
 * Actualizar datos de un usuario (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$datos = obtenerDatosEntrada();

$id = isset($datos['id']) && is_numeric($datos['id']) ? (int)$datos['id'] : null;
if (!$id) {
    responderJSON(false, 'El campo id es obligatorio', null, 400);
}

$nombre = isset($datos['nombre']) ? trim((string)$datos['nombre']) : '';
$email = isset($datos['email']) ? trim((string)$datos['email']) : '';
$rol = isset($datos['rol']) ? strtolower(trim((string)$datos['rol'])) : 'empleado';
$activo = isset($datos['activo']) ? (int)$datos['activo'] : 1;
$password = isset($datos['password']) && trim((string)$datos['password']) !== '' ? (string)$datos['password'] : null;

$errores = [];
if ($nombre === '') {
    $errores[] = 'El nombre es obligatorio';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'Debe ingresar un correo electrónico válido';
}
if (!in_array($rol, ['jefe', 'empleado'], true)) {
    $errores[] = 'El rol debe ser jefe o empleado';
}
if ($password !== null && strlen($password) < 6) {
    $errores[] = 'La nueva contraseña debe tener al menos 6 caracteres';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    // Validar existencia
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        responderJSON(false, 'Usuario no encontrado', null, 404);
    }

    // Validar email no duplicado por otro usuario
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetch()) {
        responderJSON(false, 'El correo electrónico ya pertenece a otro usuario', null, 400);
    }

    if ($password !== null) {
        $hashPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, password = ?, rol = ?, activo = ? WHERE id = ?");
        $stmt->execute([$nombre, $email, $hashPassword, $rol, $activo, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, rol = ?, activo = ? WHERE id = ?");
        $stmt->execute([$nombre, $email, $rol, $activo, $id]);
    }

    $stmt = $pdo->prepare("SELECT id, nombre, email, rol, activo, created_at FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $actualizado = $stmt->fetch();
    $actualizado['id'] = (int)$actualizado['id'];
    $actualizado['activo'] = (int)$actualizado['activo'];

    responderJSON(true, 'Usuario actualizado con éxito', $actualizado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al actualizar usuario', null, 500);
}
