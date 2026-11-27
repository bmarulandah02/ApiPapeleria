<?php
/**
 * GET /api/ventas/listar.php
 * Listar ventas registradas con filtros opcionales.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

$usuarioAuth = autenticarUsuario();

$fecha = isset($_GET['fecha']) ? trim((string)$_GET['fecha']) : null;
$tipo = isset($_GET['tipo']) ? trim((string)$_GET['tipo']) : null;
$estado = isset($_GET['estado']) ? trim((string)$_GET['estado']) : null;

try {
    $sql = "SELECT v.id, v.usuario_id, u.nombre AS usuario_nombre, v.cliente_nombre, v.cliente_ficha, 
                   v.total, v.tipo_venta, v.estado, v.fecha 
            FROM ventas v 
            JOIN usuarios u ON v.usuario_id = u.id 
            WHERE 1=1";
    $params = [];

    if ($fecha) {
        $sql .= " AND DATE(v.fecha) = ?";
        $params[] = $fecha;
    }
    if ($tipo && in_array($tipo, ['contado', 'credito'], true)) {
        $sql .= " AND v.tipo_venta = ?";
        $params[] = $tipo;
    }
    if ($estado && in_array($estado, ['completada', 'anulada'], true)) {
        $sql .= " AND v.estado = ?";
        $params[] = $estado;
    }

    $sql .= " ORDER BY v.fecha DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ventas = $stmt->fetchAll();

    foreach ($ventas as &$v) {
        $v['id'] = (int)$v['id'];
        $v['usuario_id'] = (int)$v['usuario_id'];
        $v['total'] = (float)$v['total'];
    }

    responderJSON(true, 'Listado de ventas', $ventas, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al listar ventas', null, 500);
}
