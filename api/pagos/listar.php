<?php
/**
 * GET /api/pagos/listar.php
 * Listar pagos e ingresos registrados en caja.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

$usuarioAuth = autenticarUsuario();

$fecha = isset($_GET['fecha']) ? trim((string)$_GET['fecha']) : null;
$metodo = isset($_GET['metodo']) ? trim((string)$_GET['metodo']) : null;

try {
    $sql = "SELECT p.id, p.venta_id, p.credito_id, p.usuario_id, u.nombre AS cobrado_por, 
                   p.metodo_pago, p.monto, p.notas, p.fecha 
            FROM pagos p 
            JOIN usuarios u ON p.usuario_id = u.id 
            WHERE 1=1";
    $params = [];

    if ($fecha) {
        $sql .= " AND DATE(p.fecha) = ?";
        $params[] = $fecha;
    }
    if ($metodo && in_array($metodo, ['efectivo', 'nequi', 'daviplata', 'transferencia'], true)) {
        $sql .= " AND p.metodo_pago = ?";
        $params[] = $metodo;
    }

    $sql .= " ORDER BY p.fecha DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pagos = $stmt->fetchAll();

    foreach ($pagos as &$pg) {
        $pg['id'] = (int)$pg['id'];
        $pg['venta_id'] = $pg['venta_id'] ? (int)$pg['venta_id'] : null;
        $pg['credito_id'] = $pg['credito_id'] ? (int)$pg['credito_id'] : null;
        $pg['usuario_id'] = (int)$pg['usuario_id'];
        $pg['monto'] = (float)$pg['monto'];
    }

    responderJSON(true, 'Listado de pagos recibidos', $pagos, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al listar pagos', null, 500);
}
