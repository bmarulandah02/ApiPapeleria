-- ==============================================================================
-- BASE DE DATOS SIMPLIFICADA: PAPELERÍA SENA
-- Diseñada para negocio pequeño atendido por 1 empleado y el jefe.
-- 7 Tablas: usuarios, proveedores, productos, ventas, detalle_ventas, creditos (fiados), pagos.
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `papeleria_sena` 
  DEFAULT CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE `papeleria_sena`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `pagos`;
DROP TABLE IF EXISTS `creditos`;
DROP TABLE IF EXISTS `detalle_ventas`;
DROP TABLE IF EXISTS `ventas`;
DROP TABLE IF EXISTS `productos`;
DROP TABLE IF EXISTS `proveedores`;
DROP TABLE IF EXISTS `usuarios`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------------------
-- 1. TABLA: usuarios
-- Maneja los dos roles del negocio ('jefe' y 'empleado') y la autenticación JWT.
-- ------------------------------------------------------------------------------
CREATE TABLE `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `rol` ENUM('jefe', 'empleado') NOT NULL DEFAULT 'empleado',
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. TABLA: proveedores
-- Distribuidores mayoristas a quienes el jefe compra resmas, carpetas e insumos.
-- ------------------------------------------------------------------------------
CREATE TABLE `proveedores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `empresa` VARCHAR(120) NOT NULL,
  `contacto` VARCHAR(100) NULL,
  `telefono` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NULL,
  `direccion` VARCHAR(150) NULL,
  `productos_suministra` VARCHAR(255) NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. TABLA: productos
-- Agrupa útiles físicos y servicios de mostrador. Se asocia opcionalmente al proveedor.
-- ------------------------------------------------------------------------------
CREATE TABLE `productos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `proveedor_id` INT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `categoria` VARCHAR(50) NOT NULL DEFAULT 'Papelería',
  `tipo` ENUM('producto', 'servicio') NOT NULL DEFAULT 'producto',
  `precio` DECIMAL(10,2) NOT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_productos_proveedor` (`proveedor_id`),
  CONSTRAINT `fk_productos_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. TABLA: ventas
-- Registro central de cada venta (contado o a crédito/fiado).
-- ------------------------------------------------------------------------------
CREATE TABLE `ventas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `cliente_nombre` VARCHAR(100) NOT NULL DEFAULT 'Estudiante',
  `cliente_ficha` VARCHAR(50) NULL,
  `total` DECIMAL(10,2) NOT NULL,
  `tipo_venta` ENUM('contado', 'credito') NOT NULL DEFAULT 'contado',
  `estado` ENUM('completada', 'anulada') NOT NULL DEFAULT 'completada',
  `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ventas_fecha` (`fecha`),
  INDEX `idx_ventas_usuario` (`usuario_id`),
  CONSTRAINT `fk_ventas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. TABLA: detalle_ventas
-- Artículos o servicios vendidos en cada transacción.
-- ------------------------------------------------------------------------------
CREATE TABLE `detalle_ventas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `venta_id` INT NOT NULL,
  `producto_id` INT NOT NULL,
  `cantidad` INT NOT NULL DEFAULT 1,
  `precio_unitario` DECIMAL(10,2) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  INDEX `idx_detalle_venta` (`venta_id`),
  CONSTRAINT `fk_detalle_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. TABLA: creditos (El apartado de fiados para estudiantes)
-- Control de estudiantes que fían fotocopias, carpetas o útiles para pagar después.
-- ------------------------------------------------------------------------------
CREATE TABLE `creditos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `venta_id` INT NOT NULL,
  `estudiante_nombre` VARCHAR(100) NOT NULL,
  `estudiante_telefono` VARCHAR(20) NOT NULL,
  `estudiante_ficha` VARCHAR(50) NULL,
  `monto_total` DECIMAL(10,2) NOT NULL,
  `monto_abonado` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `saldo` DECIMAL(10,2) GENERATED ALWAYS AS (`monto_total` - `monto_abonado`) STORED,
  `estado` ENUM('pendiente', 'pagado') NOT NULL DEFAULT 'pendiente',
  `fecha_limite` DATE NULL,
  `observaciones` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_creditos_estado` (`estado`),
  INDEX `idx_creditos_estudiante` (`estudiante_nombre`),
  CONSTRAINT `fk_creditos_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. TABLA: pagos
-- Registro de ingresos de dinero: pagos de contado o abonos a fiados/créditos.
-- ------------------------------------------------------------------------------
CREATE TABLE `pagos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `venta_id` INT NULL,
  `credito_id` INT NULL,
  `usuario_id` INT NOT NULL,
  `metodo_pago` ENUM('efectivo', 'nequi', 'daviplata', 'transferencia') NOT NULL DEFAULT 'efectivo',
  `monto` DECIMAL(10,2) NOT NULL,
  `notas` VARCHAR(255) NULL,
  `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pagos_fecha` (`fecha`),
  INDEX `idx_pagos_metodo` (`metodo_pago`),
  CONSTRAINT `fk_pagos_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_credito` FOREIGN KEY (`credito_id`) REFERENCES `creditos` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- DATOS INICIALES REALISTAS (SEMILLAS)
-- ==============================================================================

-- 1. Usuarios: 1 Jefe y 1 Empleado
-- Passwords:
-- Jefe: Jefe2026*
-- Empleado: Empleado2026*
INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `rol`, `activo`) VALUES
(1, 'Don Guillermo Gómez', 'jefe@papeleriasena.com', '$2y$10$dTwd5pcIeP9Q7KAoINAD6O4iuHSUXksFfbTk/TqOWxPsCCnQUaOAS', 'jefe', 1),
(2, 'Laura Marcela Morales', 'empleado@papeleriasena.com', '$2y$10$EiiObrf8SqfKBpYSHDQZveRljSVlGCFOn57XCdwfrh.CKVmjytqQi', 'empleado', 1);

-- 2. Proveedores mayoristas
INSERT INTO `proveedores` (`id`, `empresa`, `contacto`, `telefono`, `email`, `direccion`, `productos_suministra`, `activo`) VALUES
(1, 'Distribuidora Papelera del Valle', 'Carlos Rendón', '3157779900', 'ventas@papeleradelvalle.com', 'Carrera 4 # 15-20, Cartago', 'Resmas de papel Reprograf, carpetas SENA y ganchos', 1),
(2, 'Mayorista Escolar & Útiles', 'Patricia Vega', '3108882233', 'pedidos@mayorescolar.com', 'Calle 10 # 8-45, Pereira', 'Esferos Kilométrico, marcadores de tablero, borradores y reglas', 1),
(3, 'Suministros Gráficos & Tintas', 'Jorge Ramírez', '3124445566', 'tintas@sumigrafos.com', 'Calle 12 # 5-30, Cartago', 'Tóner láser, tintas, espirales para anillado y acetatos', 1);

-- 3. Productos y Servicios comunes en la papelería del SENA (enlazados a sus proveedores)
INSERT INTO `productos` (`id`, `proveedor_id`, `nombre`, `categoria`, `tipo`, `precio`, `stock`, `activo`) VALUES
-- Productos físicos
(1, 1, 'Carpeta Legajadora SENA 4 Aletas', 'Carpetas SENA', 'producto', 3500.00, 50, 1),
(2, 1, 'Gancho Legajador Plástico (Unidad)', 'Carpetas SENA', 'producto', 200.00, 150, 1),
(3, 1, 'Hoja de Examen Cuadriculada', 'Hojas', 'producto', 200.00, 300, 1),
(4, 1, 'Paquete Hoja Examen x 50', 'Hojas', 'producto', 5000.00, 20, 1),
(5, 2, 'Esfero Kilométrico Negro', 'Útiles', 'producto', 1500.00, 40, 1),
(6, 2, 'Esfero Kilométrico Azul', 'Útiles', 'producto', 1500.00, 40, 1),
(7, 2, 'Lápiz Mirado 2', 'Útiles', 'producto', 1800.00, 30, 1),
(8, 2, 'Borrador de Nata', 'Útiles', 'producto', 1200.00, 25, 1),
(9, 2, 'Marcador Borrable Tablero', 'Útiles', 'producto', 3800.00, 15, 1),
(10, NULL, 'Agua Cristal 600ml', 'Bebidas', 'producto', 2000.00, 24, 1),
-- Servicios de mostrador (proveedor_id es null o 3 para tintas)
(11, 3, 'Fotocopia B/N Carta', 'Copias e Impresión', 'servicio', 200.00, 9999, 1),
(12, 3, 'Fotocopia B/N Oficio', 'Copias e Impresión', 'servicio', 300.00, 9999, 1),
(13, 3, 'Impresión B/N Carta', 'Copias e Impresión', 'servicio', 300.00, 9999, 1),
(14, 3, 'Impresión Color Carta', 'Copias e Impresión', 'servicio', 800.00, 9999, 1),
(15, 3, 'Anillado Documento', 'Acabados', 'servicio', 4000.00, 9999, 1),
(16, 3, 'Plastificado Carnet SENA', 'Acabados', 'servicio', 2000.00, 9999, 1);

-- 4. Ventas de ejemplo
-- Venta 1: Contado en mostrador (Carpeta + Gancho + 2 Fotocopias) = $4.100
INSERT INTO `ventas` (`id`, `usuario_id`, `cliente_nombre`, `cliente_ficha`, `total`, `tipo_venta`, `estado`, `fecha`) VALUES
(1, 2, 'Carlos Osorio', '2619852', 4100.00, 'contado', 'completada', '2026-11-23 07:15:00');

-- Venta 2: Contado rápido (1 Hoja examen + 1 Esfero azul) = $1.700
INSERT INTO `ventas` (`id`, `usuario_id`, `cliente_nombre`, `cliente_ficha`, `total`, `tipo_venta`, `estado`, `fecha`) VALUES
(2, 2, 'Mariana Gómez', '2754123', 1700.00, 'contado', 'completada', '2026-11-23 07:30:00');

-- Venta 3: A CRÉDITO / FIADO (Aprendiz que no tenía para pagar el trabajo completo)
-- Impresión de proyecto (10 impresiones a color + anillado) = 10 * 800 + 4000 = $12.000
INSERT INTO `ventas` (`id`, `usuario_id`, `cliente_nombre`, `cliente_ficha`, `total`, `tipo_venta`, `estado`, `fecha`) VALUES
(3, 2, 'Andrés Morales', '2698741', 12000.00, 'credito', 'completada', '2026-11-23 07:45:00');

-- 5. Detalle de las ventas
-- Detalle Venta 1
INSERT INTO `detalle_ventas` (`id`, `venta_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(1, 1, 1, 1, 3500.00, 3500.00),
(2, 1, 2, 1, 200.00, 200.00),
(3, 1, 11, 2, 200.00, 400.00);

-- Detalle Venta 2
INSERT INTO `detalle_ventas` (`id`, `venta_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(4, 2, 3, 1, 200.00, 200.00),
(5, 2, 6, 1, 1500.00, 1500.00);

-- Detalle Venta 3 (La venta fiada)
INSERT INTO `detalle_ventas` (`id`, `venta_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(6, 3, 14, 10, 800.00, 8000.00),
(7, 3, 15, 1, 4000.00, 4000.00);

-- 6. Registro en Créditos (Fiados de estudiantes)
-- Andrés Morales fía $12.000, abona $5.000, le queda un saldo de $7.000 para el viernes
INSERT INTO `creditos` (`id`, `venta_id`, `estudiante_nombre`, `estudiante_telefono`, `estudiante_ficha`, `monto_total`, `monto_abonado`, `estado`, `fecha_limite`, `observaciones`) VALUES
(1, 3, 'Andrés Morales', '3113456789', '2698741', 12000.00, 5000.00, 'pendiente', '2026-11-27', 'Abonó $5.000 en efectivo, cancela el saldo de $7.000 el viernes al mediodía');

-- 7. Pagos registrados
-- Pago Venta 1: Pagó $4.100 en efectivo
INSERT INTO `pagos` (`id`, `venta_id`, `credito_id`, `usuario_id`, `metodo_pago`, `monto`, `notas`, `fecha`) VALUES
(1, 1, NULL, 2, 'efectivo', 4100.00, 'Pago completo venta de mostrador', '2026-11-23 07:15:00');

-- Pago Venta 2: Pagó $1.700 por Nequi
INSERT INTO `pagos` (`id`, `venta_id`, `credito_id`, `usuario_id`, `metodo_pago`, `monto`, `notas`, `fecha`) VALUES
(2, 2, NULL, 2, 'nequi', 1700.00, 'Transferencia Nequi aprendiz Mariana', '2026-11-23 07:30:00');

-- Pago Venta 3 (Abono al fiado): Abonó $5.000 en efectivo
INSERT INTO `pagos` (`id`, `venta_id`, `credito_id`, `usuario_id`, `metodo_pago`, `monto`, `notas`, `fecha`) VALUES
(3, 3, 1, 2, 'efectivo', 5000.00, 'Abono inicial al crédito/fiado #1', '2026-11-23 07:45:00');
