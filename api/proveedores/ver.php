<?php
/**
 * GET /api/proveedores/ver.php?id=1
 * Consultar un proveedor por ID.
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
    $stmt = $pdo->prepare("SELECT id, empresa, contacto, telefono, email, direccion, productos_suministra, activo, created_at FROM proveedores WHERE id = ?");
    $stmt->execute([$id]);
    $proveedor = $stmt->fetch();

    if (!$proveedor) {
        responderJSON(false, 'Proveedor no encontrado', null, 404);
    }

    $proveedor['id'] = (int)$proveedor['id'];
    $proveedor['activo'] = (int)$proveedor['activo'];

    // Opcional: obtener los productos que suministra este proveedor
    $stmtProd = $pdo->prepare("SELECT id, nombre, precio, stock FROM productos WHERE proveedor_id = ? AND activo = 1");
    $stmtProd->execute([$id]);
    $proveedor['productos'] = $stmtProd->fetchAll();

    responderJSON(true, 'Proveedor encontrado', $proveedor, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al consultar proveedor', null, 500);
}
