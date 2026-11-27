<?php
/**
 * GET /api/creditos/ver.php?id=1
 * Consultar el detalle de un crédito/fiado y su historial de abonos.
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
    $stmt = $pdo->prepare("SELECT c.id, c.venta_id, c.estudiante_nombre, c.estudiante_telefono, c.estudiante_ficha, 
                                  c.monto_total, c.monto_abonado, c.saldo, c.estado, c.fecha_limite, c.observaciones, c.created_at,
                                  v.fecha AS fecha_venta, u.nombre AS vendedor
                           FROM creditos c
                           JOIN ventas v ON c.venta_id = v.id
                           JOIN usuarios u ON v.usuario_id = u.id
                           WHERE c.id = ?");
    $stmt->execute([$id]);
    $credito = $stmt->fetch();

    if (!$credito) {
        responderJSON(false, 'Crédito o fiado no encontrado', null, 404);
    }

    $credito['id'] = (int)$credito['id'];
    $credito['venta_id'] = (int)$credito['venta_id'];
    $credito['monto_total'] = (float)$credito['monto_total'];
    $credito['monto_abonado'] = (float)$credito['monto_abonado'];
    $credito['saldo'] = (float)$credito['saldo'];

    // Historial de abonos
    $stmtPagos = $pdo->prepare("SELECT p.id, p.metodo_pago, p.monto, p.notas, p.fecha, u.nombre AS cobrado_por 
                                FROM pagos p 
                                JOIN usuarios u ON p.usuario_id = u.id 
                                WHERE p.credito_id = ? 
                                ORDER BY p.fecha ASC");
    $stmtPagos->execute([$id]);
    $abonos = $stmtPagos->fetchAll();
    foreach ($abonos as &$ab) {
        $ab['id'] = (int)$ab['id'];
        $ab['monto'] = (float)$ab['monto'];
    }
    $credito['abonos'] = $abonos;

    responderJSON(true, 'Detalle del crédito', $credito, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al consultar crédito', null, 500);
}
