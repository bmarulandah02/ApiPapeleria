<?php
/**
 * POST /api/proveedores/eliminar.php
 * Desactivar o eliminar un proveedor (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$id = obtenerIdParametro();

if (!$id) {
    responderJSON(false, 'Debe especificar el id del proveedor', null, 400);
}

try {
    $stmt = $pdo->prepare("SELECT id FROM proveedores WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        responderJSON(false, 'Proveedor no encontrado', null, 404);
    }

    // Desactivar lógicamente
    $stmt = $pdo->prepare("UPDATE proveedores SET activo = 0 WHERE id = ?");
    $stmt->execute([$id]);

    responderJSON(true, 'Proveedor desactivado exitosamente', null, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al desactivar proveedor', null, 500);
}
