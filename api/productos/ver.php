<?php
/**
 * GET /api/productos/ver.php?id=1
 * Consultar el detalle de un producto o servicio por ID.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

$usuarioAuth = autenticarUsuario();
$id = obtenerIdParametro();

if (!$id) {
    responderJSON(false, 'Debe especificar el parámetro id en la URL', null, 400);
}

try {
    $stmt = $pdo->prepare("SELECT p.id, p.proveedor_id, pv.empresa AS proveedor_nombre, pv.telefono AS proveedor_telefono, 
                                  p.nombre, p.categoria, p.tipo, p.precio, p.stock, p.activo, p.created_at 
                           FROM productos p 
                           LEFT JOIN proveedores pv ON p.proveedor_id = pv.id 
                           WHERE p.id = ?");
    $stmt->execute([$id]);
    $producto = $stmt->fetch();

    if (!$producto) {
        responderJSON(false, 'Producto o servicio no encontrado', null, 404);
    }

    $producto['id'] = (int)$producto['id'];
    $producto['proveedor_id'] = $producto['proveedor_id'] ? (int)$producto['proveedor_id'] : null;
    $producto['precio'] = (float)$producto['precio'];
    $producto['stock'] = (int)$producto['stock'];
    $producto['activo'] = (int)$producto['activo'];

    responderJSON(true, 'Producto encontrado', $producto, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al consultar producto', null, 500);
}
