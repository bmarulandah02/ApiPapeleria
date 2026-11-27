<?php
/**
 * POST /api/usuarios/eliminar.php
 * Desactivar o eliminar un usuario (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$id = obtenerIdParametro();

if (!$id) {
    responderJSON(false, 'Debe especificar el id del usuario', null, 400);
}

if ($id === (int)$usuarioAuth['sub']) {
    responderJSON(false, 'No puedes eliminar tu propio usuario en sesión', null, 400);
}

try {
    $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        responderJSON(false, 'Usuario no encontrado', null, 404);
    }

    // Desactivamos lógicamente para no romper integridad referencial con ventas
    $stmt = $pdo->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?");
    $stmt->execute([$id]);

    responderJSON(true, 'Usuario desactivado exitosamente', null, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al desactivar usuario', null, 500);
}
