<?php
/**
 * POST /api/pagos/crear.php
 * Registrar un pago o ingreso manual a caja.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario();
$datos = obtenerDatosEntrada();

$monto = isset($datos['monto']) && is_numeric($datos['monto']) ? (float)$datos['monto'] : null;
$metodo_pago = isset($datos['metodo_pago']) && in_array(strtolower($datos['metodo_pago']), ['efectivo', 'nequi', 'daviplata', 'transferencia'], true) ? strtolower($datos['metodo_pago']) : 'efectivo';
$venta_id = isset($datos['venta_id']) && is_numeric($datos['venta_id']) ? (int)$datos['venta_id'] : null;
$credito_id = isset($datos['credito_id']) && is_numeric($datos['credito_id']) ? (int)$datos['credito_id'] : null;
$notas = isset($datos['notas']) ? trim((string)$datos['notas']) : 'Pago manual registrado';

$errores = [];
if ($monto === null || $monto <= 0) {
    $errores[] = 'El monto debe ser un valor numérico mayor a 0';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    $stmt = $pdo->prepare("INSERT INTO pagos (venta_id, credito_id, usuario_id, metodo_pago, monto, notas, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$venta_id, $credito_id, (int)$usuarioAuth['sub'], $metodo_pago, $monto, $notas]);
    $nuevoId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT * FROM pagos WHERE id = ?");
    $stmt->execute([$nuevoId]);
    $creado = $stmt->fetch();
    $creado['id'] = (int)$creado['id'];
    $creado['venta_id'] = $creado['venta_id'] ? (int)$creado['venta_id'] : null;
    $creado['credito_id'] = $creado['credito_id'] ? (int)$creado['credito_id'] : null;
    $creado['usuario_id'] = (int)$creado['usuario_id'];
    $creado['monto'] = (float)$creado['monto'];

    responderJSON(true, 'Pago registrado con éxito', $creado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al registrar pago', null, 500);
}
