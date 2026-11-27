<?php
/**
 * POST /api/ventas/crear.php
 * Registrar una nueva venta en mostrador (contado o a crédito/fiado).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario();
$datos = obtenerDatosEntrada();

$cliente_nombre = isset($datos['cliente_nombre']) && trim((string)$datos['cliente_nombre']) !== '' ? trim((string)$datos['cliente_nombre']) : 'Estudiante';
$cliente_ficha = isset($datos['cliente_ficha']) ? trim((string)$datos['cliente_ficha']) : null;
$tipo_venta = isset($datos['tipo_venta']) && in_array(strtolower($datos['tipo_venta']), ['contado', 'credito'], true) ? strtolower($datos['tipo_venta']) : 'contado';
$items = isset($datos['items']) && is_array($datos['items']) ? $datos['items'] : [];

$errores = [];
if (empty($items)) {
    $errores[] = 'Debe incluir al menos un producto o servicio en la venta';
}

if ($tipo_venta === 'credito') {
    $telefonoEstudiante = isset($datos['estudiante_telefono']) ? trim((string)$datos['estudiante_telefono']) : '';
    if ($telefonoEstudiante === '') {
        $errores[] = 'Para ventas a crédito (fiados) es obligatorio el teléfono del estudiante';
    }
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    $pdo->beginTransaction();

    $totalCalculado = 0.00;
    $lineasProcesadas = [];

    // Validar cada ítem y consultar precio real en la base de datos
    $stmtProducto = $pdo->prepare("SELECT id, nombre, tipo, precio, stock, activo FROM productos WHERE id = ? FOR UPDATE");

    foreach ($items as $indice => $item) {
        $prodId = isset($item['producto_id']) && is_numeric($item['producto_id']) ? (int)$item['producto_id'] : null;
        $cantidad = isset($item['cantidad']) && is_numeric($item['cantidad']) ? (int)$item['cantidad'] : 1;

        if (!$prodId || $cantidad <= 0) {
            $pdo->rollBack();
            responderJSON(false, "Ítem #$indice inválido: debe tener producto_id y cantidad mayor a 0", null, 400);
        }

        $stmtProducto->execute([$prodId]);
        $producto = $stmtProducto->fetch();

        if (!$producto || (int)$producto['activo'] !== 1) {
            $pdo->rollBack();
            responderJSON(false, "El producto o servicio con ID $prodId no existe o está inactivo", null, 400);
        }

        // Si es producto físico, verificar stock disponible
        if ($producto['tipo'] === 'producto' && (int)$producto['stock'] < $cantidad) {
            $pdo->rollBack();
            responderJSON(false, "Stock insuficiente para '{$producto['nombre']}'. Disponible: {$producto['stock']}", null, 400);
        }

        $precioUnitario = (float)$producto['precio'];
        $subtotal = $precioUnitario * $cantidad;
        $totalCalculado += $subtotal;

        $lineasProcesadas[] = [
            'producto_id'     => $prodId,
            'nombre'          => $producto['nombre'],
            'tipo'            => $producto['tipo'],
            'cantidad'        => $cantidad,
            'precio_unitario' => $precioUnitario,
            'subtotal'        => $subtotal
        ];
    }

    // 1. Insertar venta
    $stmtVenta = $pdo->prepare("INSERT INTO ventas (usuario_id, cliente_nombre, cliente_ficha, total, tipo_venta, estado, fecha) VALUES (?, ?, ?, ?, ?, 'completada', NOW())");
    $stmtVenta->execute([
        (int)$usuarioAuth['sub'],
        $cliente_nombre,
        $cliente_ficha,
        $totalCalculado,
        $tipo_venta
    ]);
    $nuevaVentaId = (int)$pdo->lastInsertId();

    // 2. Insertar detalle_ventas y descontar stock si es producto físico
    $stmtDetalle = $pdo->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
    $stmtStock = $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");

    foreach ($lineasProcesadas as $linea) {
        $stmtDetalle->execute([
            $nuevaVentaId,
            $linea['producto_id'],
            $linea['cantidad'],
            $linea['precio_unitario'],
            $linea['subtotal']
        ]);

        if ($linea['tipo'] === 'producto') {
            $stmtStock->execute([$linea['cantidad'], $linea['producto_id']]);
        }
    }

    // 3. Manejo de pago o crédito
    $metodoPago = isset($datos['metodo_pago']) && in_array(strtolower($datos['metodo_pago']), ['efectivo', 'nequi', 'daviplata', 'transferencia'], true) ? strtolower($datos['metodo_pago']) : 'efectivo';
    $montoPagado = isset($datos['monto_pagado']) && is_numeric($datos['monto_pagado']) ? (float)$datos['monto_pagado'] : 0.00;

    $creditoId = null;

    if ($tipo_venta === 'contado') {
        // En venta de contado, se registra el pago por el total
        $pagoRegistrar = $montoPagado > 0 ? $montoPagado : $totalCalculado;
        $stmtPago = $pdo->prepare("INSERT INTO pagos (venta_id, credito_id, usuario_id, metodo_pago, monto, notas, fecha) VALUES (?, NULL, ?, ?, ?, 'Pago contado en mostrador', NOW())");
        $stmtPago->execute([$nuevaVentaId, (int)$usuarioAuth['sub'], $metodoPago, $pagoRegistrar]);

    } elseif ($tipo_venta === 'credito') {
        // En venta a crédito / fiado
        $abonoInicial = $montoPagado > 0 ? min($montoPagado, $totalCalculado) : 0.00;
        $estadoCredito = ($abonoInicial >= $totalCalculado) ? 'pagado' : 'pendiente';
        $fechaLimite = isset($datos['fecha_limite']) ? trim((string)$datos['fecha_limite']) : null;
        $obs = isset($datos['observaciones']) ? trim((string)$datos['observaciones']) : 'Fiado a estudiante';

        $stmtCredito = $pdo->prepare("INSERT INTO creditos (venta_id, estudiante_nombre, estudiante_telefono, estudiante_ficha, monto_total, monto_abonado, estado, fecha_limite, observaciones, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmtCredito->execute([
            $nuevaVentaId,
            $cliente_nombre,
            $telefonoEstudiante,
            $cliente_ficha,
            $totalCalculado,
            $abonoInicial,
            $estadoCredito,
            $fechaLimite,
            $obs
        ]);
        $creditoId = (int)$pdo->lastInsertId();

        // Si dio abono inicial, registrar el pago asociado
        if ($abonoInicial > 0) {
            $stmtPago = $pdo->prepare("INSERT INTO pagos (venta_id, credito_id, usuario_id, metodo_pago, monto, notas, fecha) VALUES (?, ?, ?, ?, ?, 'Abono inicial de fiado', NOW())");
            $stmtPago->execute([$nuevaVentaId, $creditoId, (int)$usuarioAuth['sub'], $metodoPago, $abonoInicial]);
        }
    }

    $pdo->commit();

    responderJSON(true, 'Venta registrada con éxito', [
        'venta_id'     => $nuevaVentaId,
        'tipo_venta'   => $tipo_venta,
        'total'        => $totalCalculado,
        'credito_id'   => $creditoId,
        'items_total'  => count($lineasProcesadas)
    ], 200);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    responderJSON(false, 'Error al registrar la venta: ' . $e->getMessage(), null, 500);
}
