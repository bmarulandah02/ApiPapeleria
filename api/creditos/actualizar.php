<?php
/**
 * POST /api/creditos/actualizar.php
 * Modificar fecha límite u observaciones de un crédito.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario();
$datos = obtenerDatosEntrada();

$id = isset($datos['id']) && is_numeric($datos['id']) ? (int)$datos['id'] : null;
if (!$id) {
    responderJSON(false, 'El campo id es obligatorio', null, 400);
}

$telefono = isset($datos['estudiante_telefono']) ? trim((string)$datos['estudiante_telefono']) : null;
$fecha_limite = isset($datos['fecha_limite']) ? trim((string)$datos['fecha_limite']) : null;
$observaciones = isset($datos['observaciones']) ? trim((string)$datos['observaciones']) : null;

try {
    $stmt = $pdo->prepare("SELECT id FROM creditos WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        responderJSON(false, 'Crédito no encontrado', null, 404);
    }

    $sql = "UPDATE creditos SET ";
    $sets = [];
    $params = [];

    if ($telefono !== null) {
        $sets[] = "estudiante_telefono = ?";
        $params[] = $telefono;
    }
    if ($fecha_limite !== null) {
        $sets[] = "fecha_limite = ?";
        $params[] = $fecha_limite;
    }
    if ($observaciones !== null) {
        $sets[] = "observaciones = ?";
        $params[] = $observaciones;
    }

    if (empty($sets)) {
        responderJSON(false, 'No se enviaron campos para actualizar', null, 400);
    }

    $sql .= implode(', ', $sets) . " WHERE id = ?";
    $params[] = $id;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $stmt = $pdo->prepare("SELECT id, estudiante_nombre, estudiante_telefono, monto_total, monto_abonado, saldo, estado, fecha_limite, observaciones FROM creditos WHERE id = ?");
    $stmt->execute([$id]);
    $actualizado = $stmt->fetch();
    $actualizado['id'] = (int)$actualizado['id'];
    $actualizado['monto_total'] = (float)$actualizado['monto_total'];
    $actualizado['monto_abonado'] = (float)$actualizado['monto_abonado'];
    $actualizado['saldo'] = (float)$actualizado['saldo'];

    responderJSON(true, 'Crédito actualizado con éxito', $actualizado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al actualizar crédito', null, 500);
}
