<?php
/**
 * POST /api/productos/crear.php
 * Crear un nuevo producto físico o servicio de papelería.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

// Jefe o empleado pueden registrar productos
$usuarioAuth = autenticarUsuario();
$datos = obtenerDatosEntrada();

$nombre = isset($datos['nombre']) ? trim((string)$datos['nombre']) : '';
$categoria = isset($datos['categoria']) && trim((string)$datos['categoria']) !== '' ? trim((string)$datos['categoria']) : 'Papelería';
$tipo = isset($datos['tipo']) ? strtolower(trim((string)$datos['tipo'])) : 'producto';
$precio = isset($datos['precio']) && is_numeric($datos['precio']) ? (float)$datos['precio'] : null;
$stock = isset($datos['stock']) && is_numeric($datos['stock']) ? (int)$datos['stock'] : ($tipo === 'servicio' ? 9999 : 0);
$proveedor_id = isset($datos['proveedor_id']) && is_numeric($datos['proveedor_id']) ? (int)$datos['proveedor_id'] : null;

$errores = [];
if ($nombre === '') {
    $errores[] = 'El nombre del producto o servicio es obligatorio';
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
    // Si se envió proveedor_id, validar que exista
    if ($proveedor_id) {
        $stmtP = $pdo->prepare("SELECT id FROM proveedores WHERE id = ?");
        $stmtP->execute([$proveedor_id]);
        if (!$stmtP->fetch()) {
            responderJSON(false, 'El proveedor especificado no existe', null, 400);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO productos (proveedor_id, nombre, categoria, tipo, precio, stock, activo, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
    $stmt->execute([$proveedor_id, $nombre, $categoria, $tipo, $precio, $stock]);
    $nuevoId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$nuevoId]);
    $creado = $stmt->fetch();
    $creado['id'] = (int)$creado['id'];
    $creado['proveedor_id'] = $creado['proveedor_id'] ? (int)$creado['proveedor_id'] : null;
    $creado['precio'] = (float)$creado['precio'];
    $creado['stock'] = (int)$creado['stock'];
    $creado['activo'] = (int)$creado['activo'];

    responderJSON(true, 'Producto o servicio creado con éxito', $creado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al crear producto', null, 500);
}
