<?php
/**
 * GET /api/usuarios/listar.php
 * Listar todos los usuarios del sistema (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

// Proteger con JWT: Solo el jefe puede administrar usuarios
$usuarioAuth = autenticarUsuario(['jefe']);

try {
    $stmt = $pdo->query("SELECT id, nombre, email, rol, activo, created_at FROM usuarios ORDER BY id ASC");
    $usuarios = $stmt->fetchAll();

    foreach ($usuarios as &$u) {
        $u['id'] = (int)$u['id'];
        $u['activo'] = (int)$u['activo'];
    }

    responderJSON(true, 'Listado de usuarios', $usuarios, 200);
} catch (PDOException $e) {
    responderJSON(false, 'Error al listar usuarios', null, 500);
}
