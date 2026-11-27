<?php
/**
 * GET /api/pagos/ver.php?id=1
 * Consultar el detalle de un pago específico.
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
    $stmt = $pdo->prepare("SELECT p.id, p.venta_id, p.credito_id, p.usuario_id, u.nombre AS cobrado_por, 
                                  p.metodo_pago, p.monto, p.notas, p.fecha 
                           FROM pagos p 
                           JOIN usuarios u ON p.usuario_id = u.id 
                           WHERE p.id = ?");
    $stmt->execute([$id]);
    $pago = $stmt->fetch();

    if (!$pago) {
        responderJSON(false, 'Pago no encontrado', null, 404);
    }

    $pago['id'] = (int)$pago['id'];
    $pago['venta_id'] = $pago['venta_id'] ? (int)$pago['venta_id'] : null;
    $pago['credito_id'] = $pago['credito_id'] ? (int)$pago['credito_id'] : null;
    $pago['usuario_id'] = (int)$pago['usuario_id'];
    $pago['monto'] = (float)$pago['monto'];

    responderJSON(true, 'Detalle del pago', $pago, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al consultar pago', null, 500);
}
