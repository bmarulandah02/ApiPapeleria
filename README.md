# API REST - Papelería del SENA

API REST desarrollada en **PHP con MySQL (PDO)**, asegurada mediante **JWT (JSON Web Tokens)** y documentada con **Swagger (OpenAPI 3.0)**, construida a la medida de la papelería ubicada frente a la sede del **SENA**, operada por **un trabajador y el jefe del negocio**.

Sigue al 100% las especificaciones y convenciones del taller **SENA ADSO: Consumo de APIs REST**:
- Métodos estándar: `GET` para consultar (`listar.php`, `ver.php`), `POST` para crear, actualizar y eliminar (`crear.php`, `actualizar.php`, `eliminar.php`).
- Formato uniforme de respuesta:
  ```json
  {
    "exito": true,
    "mensaje": "Texto descriptivo para el usuario",
    "datos": { ... }
  }
  ```
- Códigos HTTP: `200` (OK), `400` (Validación), `401` (No autenticado), `403` (Prohibido por rol), `404` (No encontrado), `405` (Método no permitido), `500` (Error de servidor).
- Soporte total de CORS (`Access-Control-Allow-Origin: *` y preflight `OPTIONS`).

---

## 1. Usuarios y Credenciales de Prueba por Rol (Para Evaluación JWT)

| Rol | Nombre | Correo Electrónico | Contraseña en Texto Plano | Permisos |
| :--- | :--- | :--- | :--- | :--- |
| **`jefe`** | Don Guillermo Gómez | `jefe@papeleriasena.com` | `Jefe2026*` | Acceso total: CRUD usuarios, anulación de ventas, proveedores, analíticas |
| **`empleado`** | Laura Marcela Morales | `empleado@papeleriasena.com` | `Empleado2026*` | Atención de mostrador: ventas, copias/impresiones, fiados y abonos |

---

## 2. Estructura de Carpetas y Endpoints CRUD

Cada módulo cuenta con su carpeta propia y scripts independientes, ideal para cualquier hosting:

```
ApiPapeleria/
├── api/
│   ├── config.php                  # Parámetros de conexión DB y JWT_SECRET
│   ├── cors.php                    # Cabeceras CORS y helper responderJSON()
│   ├── conexion.php                # Instancia PDO con charset utf8mb4
│   ├── jwt.php                     # Middleware nativo de generación y verificación JWT
│   │
│   ├── auth/
│   │   ├── login.php               # POST: inicio de sesión y emisión de token JWT
│   │   └── perfil.php              # GET: datos del usuario autenticado
│   │
│   ├── usuarios/                   # CRUD Usuarios (Solo Jefe)
│   │   ├── listar.php              # GET: listar trabajadores y jefe
│   │   ├── ver.php                 # GET: consultar por id
│   │   ├── crear.php               # POST: registrar nuevo trabajador
│   │   ├── actualizar.php          # POST: editar datos o contraseña
│   │   └── eliminar.php            # POST: desactivar usuario
│   │
│   ├── proveedores/                # CRUD Proveedores mayoristas
│   │   ├── listar.php              # GET: consultar distribuidores de papel y útiles
│   │   ├── ver.php                 # GET: detalle y productos que suministra
│   │   ├── crear.php               # POST: nuevo proveedor (Solo Jefe)
│   │   ├── actualizar.php          # POST: actualizar proveedor (Solo Jefe)
│   │   └── eliminar.php            # POST: desactivar proveedor (Solo Jefe)
│   │
│   ├── productos/                  # CRUD Útiles físicos y servicios de mostrador
│   │   ├── listar.php              # GET: lista con filtros (?tipo=producto|servicio, ?buscar=)
│   │   ├── ver.php                 # GET: detalle del producto/servicio
│   │   ├── crear.php               # POST: registrar producto o servicio
│   │   ├── actualizar.php          # POST: modificar precio, stock o proveedor
│   │   └── eliminar.php            # POST: desactivar producto (Solo Jefe)
│   │
│   ├── ventas/                     # Módulo de Ventas y Analíticas
│   │   ├── listar.php              # GET: ventas con filtros (?fecha=, ?tipo=contado|credito)
│   │   ├── ver.php                 # GET: detalle completo de venta con ítems y pagos
│   │   ├── crear.php               # POST: registra venta de mostrador (contado o fiado)
│   │   ├── anular.php              # POST: anula venta y repone stock (Solo Jefe)
│   │   └── analisis.php            # GET: métricas de ingresos, fiados y top productos
│   │
│   ├── creditos/                   # Apartado de Fiados para Estudiantes
│   │   ├── listar.php              # GET: lista fiados (?estado=pendiente|pagado)
│   │   ├── ver.php                 # GET: saldo, datos del aprendiz e historial de abonos
│   │   ├── abonar.php              # POST: recibe abono, descuenta saldo y actualiza estado
│   │   └── actualizar.php          # POST: actualizar teléfono o fecha límite
│   │
│   └── pagos/                      # Control de Ingresos y Flujo de Caja
│       ├── listar.php              # GET: pagos por método (?metodo=efectivo|nequi|daviplata)
│       ├── ver.php                 # GET: detalle de pago
│       └── crear.php               # POST: registro manual de ingreso a caja
│
├── database/
│   ├── papeleria_sena.sql          # Script SQL con DDL + semillas
│   └── README.md                   # Documentación técnica de la base de datos
│
├── docs.html                       # Interfaz interactiva Swagger UI
├── openapi.yaml                    # Especificación OpenAPI 3.0 completa
├── openapi.json                    # Versión JSON de la especificación OpenAPI
├── index.php                       # Redirección automática a docs.html
└── .htaccess                       # Paso de Authorization Bearer en Apache
```

---

## 3. Cómo Probar la API en Local (Laragon)

1. **Importar la Base de Datos:**
   - La base de datos `papeleria_sena` se importa ejecutando:
     ```bash
     mysql -u root < database/papeleria_sena.sql
     ```
2. **Abrir la Documentación Interactiva de Swagger:**
   - URL: `http://localhost/ApiPapeleria/docs.html`
3. **Flujo de Prueba en Swagger:**
   - Haz clic en `POST /auth/login.php` -> **Try it out** -> Ejecuta con las credenciales del **Jefe** o **Empleado**.
   - Copia el `token` devuelto.
   - Haz clic en el botón superior verde **Authorize** e ingresa el token.
   - Ahora puedes probar todos los endpoints protegidos directamente desde la interfaz.

---

## 4. Despliegue en Hosting Gratuito

1. **Base de Datos:**
   - Crear una base de datos MySQL en el hosting (ej. Alwaysdata, InfinityFree, Clever Cloud).
   - Importar el archivo `database/papeleria_sena.sql`.
2. **Configuración:**
   - En `api/config.php`, ajustar las constantes `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS` con los datos suministrados por el hosting (o configurarlos como variables de entorno).
3. **Subida de Archivos:**
   - Subir el contenido de este repositorio a la carpeta `public_html` o raíz del hosting vía FTP o File Manager.
4. **URLs de Entrega:**
   - **URL de la API:** `https://tu-dominio.com/api/`
   - **URL de Swagger:** `https://tu-dominio.com/docs.html`
