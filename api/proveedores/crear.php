<?php
/**
 * POST /api/proveedores/crear.php
 * Registrar un nuevo proveedor mayorista (solo jefe).
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(false, 'Este endpoint debe llamarse por POST', null, 405);
}

$usuarioAuth = autenticarUsuario(['jefe']);
$datos = obtenerDatosEntrada();

$empresa = isset($datos['empresa']) ? trim((string)$datos['empresa']) : '';
$contacto = isset($datos['contacto']) ? trim((string)$datos['contacto']) : null;
$telefono = isset($datos['telefono']) ? trim((string)$datos['telefono']) : '';
$email = isset($datos['email']) && trim((string)$datos['email']) !== '' ? trim((string)$datos['email']) : null;
$direccion = isset($datos['direccion']) ? trim((string)$datos['direccion']) : null;
$productos_suministra = isset($datos['productos_suministra']) ? trim((string)$datos['productos_suministra']) : null;

$errores = [];
if ($empresa === '') {
    $errores[] = 'El nombre de la empresa o proveedor es obligatorio';
}
if ($telefono === '') {
    $errores[] = 'El teléfono de contacto es obligatorio';
}
if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El correo electrónico no tiene un formato válido';
}

if (!empty($errores)) {
    responderJSON(false, 'Datos inválidos', $errores, 400);
}

try {
    $stmt = $pdo->prepare("INSERT INTO proveedores (empresa, contacto, telefono, email, direccion, productos_suministra, activo, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
    $stmt->execute([$empresa, $contacto, $telefono, $email, $direccion, $productos_suministra]);
    $nuevoId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id = ?");
    $stmt->execute([$nuevoId]);
    $creado = $stmt->fetch();
    $creado['id'] = (int)$creado['id'];
    $creado['activo'] = (int)$creado['activo'];

    responderJSON(true, 'Proveedor registrado con éxito', $creado, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error interno al registrar el proveedor', null, 500);
}
