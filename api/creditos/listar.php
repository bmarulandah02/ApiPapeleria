<?php
/**
 * GET /api/creditos/listar.php
 * Listar fiados a estudiantes con filtros opcionales.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

$usuarioAuth = autenticarUsuario();

$estado = isset($_GET['estado']) ? trim((string)$_GET['estado']) : null;
$buscar = isset($_GET['buscar']) ? trim((string)$_GET['buscar']) : null;

try {
    $sql = "SELECT c.id, c.venta_id, c.estudiante_nombre, c.estudiante_telefono, c.estudiante_ficha, 
                   c.monto_total, c.monto_abonado, c.saldo, c.estado, c.fecha_limite, c.observaciones, c.created_at 
            FROM creditos c 
            WHERE 1=1";
    $params = [];

    if ($estado && in_array($estado, ['pendiente', 'pagado'], true)) {
        $sql .= " AND c.estado = ?";
        $params[] = $estado;
    }
    if ($buscar) {
        $sql .= " AND (c.estudiante_nombre LIKE ? OR c.estudiante_ficha LIKE ? OR c.estudiante_telefono LIKE ?)";
        $params[] = "%$buscar%";
        $params[] = "%$buscar%";
        $params[] = "%$buscar%";
    }

    $sql .= " ORDER BY c.estado DESC, c.fecha_limite ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $creditos = $stmt->fetchAll();

    foreach ($creditos as &$c) {
        $c['id'] = (int)$c['id'];
        $c['venta_id'] = (int)$c['venta_id'];
        $c['monto_total'] = (float)$c['monto_total'];
        $c['monto_abonado'] = (float)$c['monto_abonado'];
        $c['saldo'] = (float)$c['saldo'];
    }

    responderJSON(true, 'Listado de créditos y fiados', $creditos, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al listar créditos', null, 500);
}
