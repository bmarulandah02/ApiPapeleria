<?php
/**
 * GET /api/ventas/analisis.php
 * Métricas y analíticas de ventas para la papelería del SENA.
 */

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJSON(false, 'Este endpoint debe llamarse por GET', null, 405);
}

$usuarioAuth = autenticarUsuario();

try {
    // 1. Métricas generales
    $stmtHoy = $pdo->query("SELECT 
        COALESCE(SUM(total), 0) AS ventas_hoy,
        COUNT(id) AS cantidad_ventas_hoy
        FROM ventas 
        WHERE estado = 'completada' AND DATE(fecha) = CURDATE()");
    $metricasHoy = $stmtHoy->fetch();

    $stmtTotal = $pdo->query("SELECT 
        COALESCE(SUM(total), 0) AS ventas_totales,
        COUNT(id) AS total_operaciones,
        COALESCE(SUM(CASE WHEN tipo_venta = 'contado' THEN total ELSE 0 END), 0) AS total_contado,
        COALESCE(SUM(CASE WHEN tipo_venta = 'credito' THEN total ELSE 0 END), 0) AS total_fiados
        FROM ventas 
        WHERE estado = 'completada'");
    $metricasTotales = $stmtTotal->fetch();

    // 2. Cartera de fiados pendientes
    $stmtFiados = $pdo->query("SELECT 
        COALESCE(SUM(saldo), 0) AS saldo_pendiente_cobro,
        COUNT(id) AS cantidad_estudiantes_deben
        FROM creditos 
        WHERE estado = 'pendiente'");
    $metricasFiados = $stmtFiados->fetch();

    // 3. Flujo por método de pago (Efectivo vs Nequi/Daviplata)
    $stmtPagos = $pdo->query("SELECT 
        metodo_pago,
        COUNT(id) AS transacciones,
        COALESCE(SUM(monto), 0) AS total_recaudado
        FROM pagos 
        GROUP BY metodo_pago");
    $porMetodoPago = $stmtPagos->fetchAll();
    foreach ($porMetodoPago as &$mp) {
        $mp['transacciones'] = (int)$mp['transacciones'];
        $mp['total_recaudado'] = (float)$mp['total_recaudado'];
    }

    // 4. Top 5 productos y servicios más vendidos
    $stmtTop = $pdo->query("SELECT 
        pr.nombre,
        pr.tipo,
        SUM(dv.cantidad) AS cantidad_vendida,
        SUM(dv.subtotal) AS ingreso_generado
        FROM detalle_ventas dv
        JOIN productos pr ON dv.producto_id = pr.id
        JOIN ventas v ON dv.venta_id = v.id
        WHERE v.estado = 'completada'
        GROUP BY pr.id
        ORDER BY cantidad_vendida DESC
        LIMIT 5");
    $topProductos = $stmtTop->fetchAll();
    foreach ($topProductos as &$tp) {
        $tp['cantidad_vendida'] = (int)$tp['cantidad_vendida'];
        $tp['ingreso_generado'] = (float)$tp['ingreso_generado'];
    }

    // 5. Ventas por empleado / usuario
    $stmtVendedor = $pdo->query("SELECT 
        u.nombre AS trabajador,
        u.rol,
        COUNT(v.id) AS ventas_realizadas,
        COALESCE(SUM(v.total), 0) AS total_vendido
        FROM ventas v
        JOIN usuarios u ON v.usuario_id = u.id
        WHERE v.estado = 'completada'
        GROUP BY u.id");
    $porVendedor = $stmtVendedor->fetchAll();
    foreach ($porVendedor as &$pv) {
        $pv['ventas_realizadas'] = (int)$pv['ventas_realizadas'];
        $pv['total_vendido'] = (float)$pv['total_vendido'];
    }

    $analisis = [
        'resumen' => [
            'ventas_hoy'                => (float)$metricasHoy['ventas_hoy'],
            'cantidad_ventas_hoy'       => (int)$metricasHoy['cantidad_ventas_hoy'],
            'ventas_totales_historicas' => (float)$metricasTotales['ventas_totales'],
            'total_operaciones'         => (int)$metricasTotales['total_operaciones'],
            'total_contado'             => (float)$metricasTotales['total_contado'],
            'total_fiados'              => (float)$metricasTotales['total_fiados'],
            'cartera_pendiente_estudiantes' => (float)$metricasFiados['saldo_pendiente_cobro'],
            'estudiantes_con_deuda'     => (int)$metricasFiados['cantidad_estudiantes_deben']
        ],
        'por_metodo_pago' => $porMetodoPago,
        'top_mas_vendidos' => $topProductos,
        'por_vendedor'    => $porVendedor
    ];

    responderJSON(true, 'Análisis de ventas generado con éxito', $analisis, 200);

} catch (PDOException $e) {
    responderJSON(false, 'Error al generar análisis de ventas', null, 500);
}
