<?php
/**
 * GET /api/ventas/ver.php?id=1
 * Consultar el detalle completo de una venta.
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
    $stmt = $pdo->prepare("SELECT v.id, v.usuario_id, u.nombre AS usuario_nombre, v.cliente_nombre, v.cliente_ficha, 
                                  v.total, v.tipo_venta, v.estado, v.fecha 
                           FROM ventas v 
                           JOIN usuarios u ON v.usuario_id = u.id 
                           WHERE v.id = ?");
    $stmt->execute([$id]);
    $venta = $stmt->fetch();

    if (!$venta) {
        responderJSON(false, 'Venta no encontrada', null, 404);
    }

    $venta['id'] = (int)$venta['id'];
    $venta['usuario_id'] = (int)$venta['usuario_id'];
    $venta['total'] = (float)$venta['total'];

    // Detalle de ítems vendidos
    $stmtDetalle = $pdo->prepare("SELECT dv.id, dv.producto_id, p.nombre AS producto_nombre, p.tipo, 
                                         dv.cantidad, dv.precio_unitario, dv.subtotal 
                                  FROM detalle_ventas dv 
                                  JOIN productos p ON dv.producto_id = p.id 
                                  WHERE dv.venta_id = ?");
    $stmtDetalle->execute([$id]);
    $items = $stmtDetalle->fetchAll();
    foreach ($items as &$it) {
        $it['id'] = (int)$it['id'];
        $it['producto_id'] = (int)$it['producto_id'];
        $it['cantidad'] = (int)$it['cantidad'];
        $it['precio_unitario'] = (float)$it['precio_unitario'];
        $it['subtotal'] = (float)$it['subtotal'];
    }
    $venta['items'] = $items;

    // Si es crédito, consultar información del fiado
    if ($venta['tipo_venta'] === 'credito') {
        $stmtCred = $pdo->prepare("SELECT id, estudiante_nombre, estudiante_telefono, estudiante_ficha, monto_total, monto_abonado, saldo, estado, fecha_limite, observaciones FROM creditos WHERE venta_id = ?");
        $stmtCred->execute([$id]);
        $credito = $stmtCred->fetch();
        if ($credito) {
            $credito['id'] = (int)$credito['id'];
            $credito['monto_total'] = (float)$credito['monto_total'];
            $credito['monto_abonado'] = (float)$credito['monto_abonado'];
            $credito['saldo'] = (float)$credito['saldo'];
            $venta['credito'] = $credito;
        }
    }

    // Pagos registrados
    $stmtPagos = $pdo->prepare("SELECT p.id, p.metodo_pago, p.monto, p.notas, p.fecha, u.nombre AS cobrado_por 
                                FROM pagos p 
                                JOIN usuarios u ON p.usuario_id = u.id 
                                WHERE p.venta_id = ?");
    $stmtPagos->execute([$id]);
    $pagos = $stmtPagos->fetchAll();
    foreach ($pagos as &$pg) {
        $pg['id'] = (int)$pg['id'];
        $pg['monto'] = (float)$pg['monto'];
    }
    $venta['pagos'] = $pagos;

    responderJSON(true, 'Detalle de venta', $venta, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al consultar venta', null, 500);
}
