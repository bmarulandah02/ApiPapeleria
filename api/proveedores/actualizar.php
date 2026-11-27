<?php
/**
 * POST /api/proveedores/actualizar.php
 * Actualizar información de un proveedor mayorista (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$datos = obtenerDatosEntrada();

$id = isset($datos['id']) && is_numeric($datos['id']) ? (int)$datos['id'] : null;
if (!$id) {
    responderJSON(false, 'El campo id es obligatorio', null, 400);
}

$empresa = isset($datos['empresa']) ? trim((string)$datos['empresa']) : '';
$contacto = isset($datos['contacto']) ? trim((string)$datos['contacto']) : null;
$telefono = isset($datos['telefono']) ? trim((string)$datos['telefono']) : '';
$email = isset($datos['email']) && trim((string)$datos['email']) !== '' ? trim((string)$datos['email']) : null;
$direccion = isset($datos['direccion']) ? trim((string)$datos['direccion']) : null;
$productos_suministra = isset($datos['productos_suministra']) ? trim((string)$datos['productos_suministra']) : null;
$activo = isset($datos['activo']) ? (int)$datos['activo'] : 1;

$errores = [];
if ($empresa === '') {
    $errores[] = 'El nombre de la empresa es obligatorio';
}
if ($telefono === '') {
    $errores[] = 'El teléfono es obligatorio';
}
if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El correo electrónico no tiene un formato válido';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    $stmt = $pdo->prepare("SELECT id FROM proveedores WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        responderJSON(false, 'Proveedor no encontrado', null, 404);
    }

    $stmt = $pdo->prepare("UPDATE proveedores SET empresa = ?, contacto = ?, telefono = ?, email = ?, direccion = ?, productos_suministra = ?, activo = ? WHERE id = ?");
    $stmt->execute([$empresa, $contacto, $telefono, $email, $direccion, $productos_suministra, $activo, $id]);

    $stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id = ?");
    $stmt->execute([$id]);
    $actualizado = $stmt->fetch();
    $actualizado['id'] = (int)$actualizado['id'];
    $actualizado['activo'] = (int)$actualizado['activo'];

    responderJSON(true, 'Proveedor actualizado con éxito', $actualizado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al actualizar proveedor', null, 500);
}
