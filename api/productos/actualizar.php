<?php
/**
 * POST /api/productos/actualizar.php
 * Actualizar producto, stock, precio o proveedor.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario();
$datos = obtenerDatosEntrada();

$id = isset($datos['id']) && is_numeric($datos['id']) ? (int)$datos['id'] : null;
if (!$id) {
    responderJSON(false, 'El campo id es obligatorio', null, 400);
}

$nombre = isset($datos['nombre']) ? trim((string)$datos['nombre']) : '';
$categoria = isset($datos['categoria']) && trim((string)$datos['categoria']) !== '' ? trim((string)$datos['categoria']) : 'Papelería';
$tipo = isset($datos['tipo']) ? strtolower(trim((string)$datos['tipo'])) : 'producto';
$precio = isset($datos['precio']) && is_numeric($datos['precio']) ? (float)$datos['precio'] : null;
$stock = isset($datos['stock']) && is_numeric($datos['stock']) ? (int)$datos['stock'] : 0;
$proveedor_id = isset($datos['proveedor_id']) && is_numeric($datos['proveedor_id']) ? (int)$datos['proveedor_id'] : null;
$activo = isset($datos['activo']) ? (int)$datos['activo'] : 1;

$errores = [];
if ($nombre === '') {
    $errores[] = 'El nombre es obligatorio';
}
if (!in_array($tipo, ['producto', 'servicio'], true)) {
    $errores[] = 'El tipo debe ser producto o servicio';
}
if ($precio === null || $precio < 0) {
    $errores[] = 'El precio debe ser un número mayor o igual a 0';
}
if ($stock < 0) {
    $errores[] = 'El stock no puede ser negativo';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    $stmt = $pdo->prepare("SELECT id FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        responderJSON(false, 'Producto no encontrado', null, 404);
    }

    if ($proveedor_id) {
        $stmtP = $pdo->prepare("SELECT id FROM proveedores WHERE id = ?");
        $stmtP->execute([$proveedor_id]);
        if (!$stmtP->fetch()) {
            responderJSON(false, 'El proveedor especificado no existe', null, 400);
        }
    }

    $stmt = $pdo->prepare("UPDATE productos SET proveedor_id = ?, nombre = ?, categoria = ?, tipo = ?, precio = ?, stock = ?, activo = ? WHERE id = ?");
    $stmt->execute([$proveedor_id, $nombre, $categoria, $tipo, $precio, $stock, $activo, $id]);

    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $actualizado = $stmt->fetch();
    $actualizado['id'] = (int)$actualizado['id'];
    $actualizado['proveedor_id'] = $actualizado['proveedor_id'] ? (int)$actualizado['proveedor_id'] : null;
    $actualizado['precio'] = (float)$actualizado['precio'];
    $actualizado['stock'] = (int)$actualizado['stock'];
    $actualizado['activo'] = (int)$actualizado['activo'];

    responderJSON(true, 'Producto actualizado con éxito', $actualizado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al actualizar producto', null, 500);
}
