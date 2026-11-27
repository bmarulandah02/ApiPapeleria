<?php
/**
 * GET /api/usuarios/ver.php?id=1
 * Consultar un usuario específico (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);

$id = obtenerIdParametro();
if (!$id) {
    responderJSON(false, 'Debe especificar el parámetro id en la URL', null, 400);
}

try {
    $stmt = $pdo->prepare("SELECT id, nombre, email, rol, activo, created_at FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        responderJSON(false, 'Usuario no encontrado', null, 404);
    }

    $usuario['id'] = (int)$usuario['id'];
    $usuario['activo'] = (int)$usuario['activo'];

    responderJSON(true, 'Usuario encontrado', $usuario, 200);
} catch (PDOException $e) {
    responderJSON(false, 'Error al consultar usuario', null, 500);
}
