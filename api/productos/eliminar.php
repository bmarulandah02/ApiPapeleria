<?php
/**
 * POST /api/productos/eliminar.php
 * Desactivar un producto o servicio (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$id = obtenerIdParametro();

if (!$id) {
    responderJSON(false, 'Debe especificar el id del producto', null, 400);
}

try {
    $stmt = $pdo->prepare("SELECT id FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        responderJSON(false, 'Producto no encontrado', null, 404);
    }

    $stmt = $pdo->prepare("UPDATE productos SET activo = 0 WHERE id = ?");
    $stmt->execute([$id]);

    responderJSON(true, 'Producto desactivado exitosamente', null, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al desactivar producto', null, 500);
}
