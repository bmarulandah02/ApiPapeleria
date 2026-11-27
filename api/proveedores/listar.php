<?php
/**
 * GET /api/proveedores/listar.php
 * Listar proveedores mayoristas registrados.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

// Requiere estar autenticado
$usuarioAuth = autenticarUsuario();

try {
    $stmt = $pdo->query("SELECT id, empresa, contacto, telefono, email, direccion, productos_suministra, activo, created_at FROM proveedores ORDER BY empresa ASC");
    $proveedores = $stmt->fetchAll();

    foreach ($proveedores as &$p) {
        $p['id'] = (int)$p['id'];
        $p['activo'] = (int)$p['activo'];
    }

    responderJSON(true, 'Listado de proveedores', $proveedores, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al listar proveedores', null, 500);
}
