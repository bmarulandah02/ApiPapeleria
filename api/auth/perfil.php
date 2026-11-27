<?php
/**
 * GET /api/auth/perfil.php
 * Consulta la información del usuario autenticado actual.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

$usuarioAuth = autenticarUsuario();

try {
    $stmt = $pdo->prepare("SELECT id, nombre, email, rol, activo, created_at FROM usuarios WHERE id = ?");
    $stmt->execute([(int)$usuarioAuth['sub']]);
    $perfil = $stmt->fetch();

    if (!$perfil) {
        responderJSON(false, 'Usuario no encontrado', null, 404);
    }

    $perfil['id'] = (int)$perfil['id'];
    $perfil['activo'] = (int)$perfil['activo'];

    responderJSON(true, 'Perfil de usuario obtenido', $perfil, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al consultar perfil', null, 500);
}
