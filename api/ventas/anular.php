<?php
/**
 * POST /api/ventas/anular.php
 * Anular una venta y reponer el stock de los productos físicos (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$id = obtenerIdParametro();

if (!$id) {
    responderJSON(false, 'Debe especificar el id de la venta a anular', null, 400);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, estado FROM ventas WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $venta = $stmt->fetch();

    if (!$venta) {
        $pdo->rollBack();
        responderJSON(false, 'Venta no encontrada', null, 404);
    }

    if ($venta['estado'] === 'anulada') {
        $pdo->rollBack();
        responderJSON(false, 'La venta ya se encuentra anulada', null, 400);
    }

    // 1. Obtener ítems físicos para reponer stock
    $stmtItems = $pdo->prepare("SELECT dv.producto_id, dv.cantidad, p.tipo 
                                FROM detalle_ventas dv 
                                JOIN productos p ON dv.producto_id = p.id 
                                WHERE dv.venta_id = ?");
    $stmtItems->execute([$id]);
    $items = $stmtItems->fetchAll();

    $stmtReponer = $pdo->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
    foreach ($items as $item) {
        if ($item['tipo'] === 'producto') {
            $stmtReponer->execute([(int)$item['cantidad'], (int)$item['producto_id']]);
        }
    }

    // 2. Marcar venta como anulada
    $stmtUpdate = $pdo->prepare("UPDATE ventas SET estado = 'anulada' WHERE id = ?");
    $stmtUpdate->execute([$id]);

    $pdo->commit();

    responderJSON(true, 'Venta anulada y stock reestablecido con éxito', null, 200);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    responderJSON(false, 'Error interno al anular la venta', null, 500);
}
