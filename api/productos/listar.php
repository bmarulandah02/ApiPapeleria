<?php
/**
 * GET /api/productos/listar.php
 * Listar productos físicos y servicios de mostrador.
 * Soporta filtros: ?tipo=producto / ?tipo=servicio / ?categoria=... / ?buscar=...
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

// Autenticación: tanto jefe como empleado pueden consultar productos
$usuarioAuth = autenticarUsuario();

$tipo = isset($_GET['tipo']) ? trim((string)$_GET['tipo']) : null;
$categoria = isset($_GET['categoria']) ? trim((string)$_GET['categoria']) : null;
$buscar = isset($_GET['buscar']) ? trim((string)$_GET['buscar']) : null;

try {
    $sql = "SELECT p.id, p.proveedor_id, pv.empresa AS proveedor_nombre, p.nombre, p.categoria, p.tipo, p.precio, p.stock, p.activo, p.created_at 
            FROM productos p 
            LEFT JOIN proveedores pv ON p.proveedor_id = pv.id 
            WHERE p.activo = 1";
    $params = [];

    if ($tipo && in_array($tipo, ['producto', 'servicio'], true)) {
        $sql .= " AND p.tipo = ?";
        $params[] = $tipo;
    }
    if ($categoria) {
        $sql .= " AND p.categoria = ?";
        $params[] = $categoria;
    }
    if ($buscar) {
        $sql .= " AND (p.nombre LIKE ? OR p.categoria LIKE ?)";
        $params[] = "%$buscar%";
        $params[] = "%$buscar%";
    }

    $sql .= " ORDER BY p.categoria ASC, p.nombre ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll();

    foreach ($productos as &$item) {
        $item['id'] = (int)$item['id'];
        $item['proveedor_id'] = $item['proveedor_id'] ? (int)$item['proveedor_id'] : null;
        $item['precio'] = (float)$item['precio'];
        $item['stock'] = (int)$item['stock'];
        $item['activo'] = (int)$item['activo'];
    }

    responderJSON(true, 'Listado de productos y servicios', $productos, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al listar productos', null, 500);
}
