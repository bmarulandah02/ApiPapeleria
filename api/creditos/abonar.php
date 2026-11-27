<?php
/**
 * POST /api/creditos/abonar.php
 * Registrar un abono a la deuda de un estudiante.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario();
$datos = obtenerDatosEntrada();

$credito_id = isset($datos['credito_id']) && is_numeric($datos['credito_id']) ? (int)$datos['credito_id'] : null;
$monto = isset($datos['monto']) && is_numeric($datos['monto']) ? (float)$datos['monto'] : null;
$metodo_pago = isset($datos['metodo_pago']) && in_array(strtolower($datos['metodo_pago']), ['efectivo', 'nequi', 'daviplata', 'transferencia'], true) ? strtolower($datos['metodo_pago']) : 'efectivo';
$notas = isset($datos['notas']) ? trim((string)$datos['notas']) : 'Abono a deuda';

$errores = [];
if (!$credito_id) {
    $errores[] = 'El campo credito_id es obligatorio';
}
if ($monto === null || $monto <= 0) {
    $errores[] = 'El monto del abono debe ser mayor a 0';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, venta_id, estudiante_nombre, monto_total, monto_abonado, saldo, estado FROM creditos WHERE id = ? FOR UPDATE");
    $stmt->execute([$credito_id]);
    $credito = $stmt->fetch();

    if (!$credito) {
        $pdo->rollBack();
        responderJSON(false, 'Crédito no encontrado', null, 404);
    }

    if ($credito['estado'] === 'pagado' || (float)$credito['saldo'] <= 0) {
        $pdo->rollBack();
        responderJSON(false, 'Este crédito ya está totalmente cancelado', null, 400);
    }

    $saldoActual = (float)$credito['saldo'];
    if ($monto > $saldoActual) {
        $pdo->rollBack();
        responderJSON(false, "El monto del abono ($monto) no puede ser mayor al saldo pendiente ($saldoActual)", null, 400);
    }

    $nuevoAbonoTotal = (float)$credito['monto_abonado'] + $monto;
    $nuevoEstado = ($nuevoAbonoTotal >= (float)$credito['monto_total']) ? 'pagado' : 'pendiente';

    // 1. Actualizar crédito
    $stmtUp = $pdo->prepare("UPDATE creditos SET monto_abonado = ?, estado = ? WHERE id = ?");
    $stmtUp->execute([$nuevoAbonoTotal, $nuevoEstado, $credito_id]);

    // 2. Insertar en tabla pagos
    $stmtPago = $pdo->prepare("INSERT INTO pagos (venta_id, credito_id, usuario_id, metodo_pago, monto, notas, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmtPago->execute([
        (int)$credito['venta_id'],
        $credito_id,
        (int)$usuarioAuth['sub'],
        $metodo_pago,
        $monto,
        $notas
    ]);
    $pagoId = (int)$pdo->lastInsertId();

    $pdo->commit();

    // Consultar estado final actualizado
    $stmtFinal = $pdo->prepare("SELECT id, estudiante_nombre, monto_total, monto_abonado, saldo, estado FROM creditos WHERE id = ?");
    $stmtFinal->execute([$credito_id]);
    $actualizado = $stmtFinal->fetch();
    $actualizado['id'] = (int)$actualizado['id'];
    $actualizado['monto_total'] = (float)$actualizado['monto_total'];
    $actualizado['monto_abonado'] = (float)$actualizado['monto_abonado'];
    $actualizado['saldo'] = (float)$actualizado['saldo'];

    responderJSON(true, 'Abono registrado exitosamente', [
        'pago_id' => $pagoId,
        'credito' => $actualizado
    ], 200);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    responderJSON(false, 'Error interno al registrar el abono', null, 500);
}
