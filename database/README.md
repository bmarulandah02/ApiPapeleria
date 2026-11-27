# Base de Datos: Papelería SENA (`papeleria_sena`)

Modelo relacional ágil y conciso de **7 tablas**, diseñado a la medida de una papelería pequeña para estudiantes del SENA, atendida por **un trabajador y el jefe del negocio**.

---

## 1. Módulos y Tablas (7 Entidades)

```mermaid
erDiagram
    usuarios ||--o{ ventas : "registra venta"
    usuarios ||--o{ pagos : "recibe pago"
    proveedores ||--o{ productos : "suministra"
    productos ||--o{ detalle_ventas : "se vende"
    ventas ||--o{ detalle_ventas : "contiene ítems"
    ventas ||--o| creditos : "genera fiado"
    ventas ||--o{ pagos : "recibe pago directo"
    creditos ||--o{ pagos : "recibe abonos"
```

1. **`usuarios`**:
   - Maneja la autenticación y los dos roles: **`jefe`** (administrador) y **`empleado`** (mostrador).
   - Campos: `id`, `nombre`, `email`, `password` (Bcrypt), `rol`, `activo`, `created_at`.

2. **`proveedores`**:
   - Directorio de proveedores mayoristas a quienes el jefe pide papel, tintas, carpetas y útiles.
   - Campos: `id`, `empresa`, `contacto`, `telefono`, `email`, `direccion`, `productos_suministra`, `activo`, `created_at`.

3. **`productos`**:
   - Catálogo unificado de **útiles físicos** (carpetas SENA, hojas examen, esferos) y **servicios** (fotocopias, impresiones, anillados).
   - Enlace opcional a su proveedor (`proveedor_id`).
   - Campos: `id`, `proveedor_id`, `nombre`, `categoria`, `tipo` (`producto` / `servicio`), `precio`, `stock`, `activo`, `created_at`.

4. **`ventas`**:
   - Registro de transacciones del mostrador (ventas de contado o a crédito).
   - Base para las analíticas de ventas.
   - Campos: `id`, `usuario_id`, `cliente_nombre`, `cliente_ficha`, `total`, `tipo_venta` (`contado` / `credito`), `estado` (`completada` / `anulada`), `fecha`.

5. **`detalle_ventas`**:
   - Ítems vendidos por transacción con sus cantidades y subtotales.
   - Campos: `id`, `venta_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`.

6. **`creditos` (Apartado de Fiados para Estudiantes)**:
   - Control de los aprendices que fían copias, trabajos o útiles para pagar después.
   - Calcula automáticamente el `saldo` (`monto_total - monto_abonado`).
   - Campos: `id`, `venta_id`, `estudiante_nombre`, `estudiante_telefono`, `estudiante_ficha`, `monto_total`, `monto_abonado`, `saldo`, `estado` (`pendiente` / `pagado`), `fecha_limite`, `observaciones`, `created_at`.

7. **`pagos`**:
   - Registro de ingresos de dinero: pagos completos de contado o abonos a fiados.
   - Registra el método de pago (`efectivo`, `nequi`, `daviplata`, `transferencia`) y quién lo recibió.
   - Campos: `id`, `venta_id`, `credito_id`, `usuario_id`, `metodo_pago`, `monto`, `notas`, `fecha`.

---

## 2. Usuarios de Prueba para JWT

| Rol | Nombre | Correo Electrónico | Contraseña en Texto Plano |
| :--- | :--- | :--- | :--- |
| **`jefe`** | Don Guillermo Gómez | `jefe@papeleriasena.com` | `Jefe2026*` |
| **`empleado`** | Laura Marcela Morales | `empleado@papeleriasena.com` | `Empleado2026*` |

---

## 3. Consultas para Análisis de Ventas y Gestión

### A. Productos y su Proveedor Principal:
```sql
SELECT 
    pr.nombre AS producto,
    pr.categoria,
    pr.precio,
    pr.stock,
    COALESCE(pv.empresa, 'Sin proveedor asignado') AS proveedor,
    pv.telefono AS telefono_proveedor
FROM productos pr
LEFT JOIN proveedores pv ON pr.proveedor_id = pv.id
WHERE pr.tipo = 'producto';
```

### B. Ventas por Día (Contado vs Fiados):
```sql
SELECT 
    DATE(v.fecha) AS fecha_dia,
    COUNT(v.id) AS total_transacciones,
    SUM(v.total) AS total_facturado,
    SUM(CASE WHEN v.tipo_venta = 'contado' THEN v.total ELSE 0 END) AS ventas_contado,
    SUM(CASE WHEN v.tipo_venta = 'credito' THEN v.total ELSE 0 END) AS ventas_fiadas
FROM ventas v
WHERE v.estado = 'completada'
GROUP BY DATE(v.fecha)
ORDER BY fecha_dia DESC;
```

### C. Cartera de Fiados Pendientes por Cobrar:
```sql
SELECT 
    id,
    estudiante_nombre,
    estudiante_telefono,
    estudiante_ficha,
    monto_total,
    monto_abonado,
    saldo,
    fecha_limite
FROM creditos
WHERE estado = 'pendiente'
ORDER BY fecha_limite ASC;
```
