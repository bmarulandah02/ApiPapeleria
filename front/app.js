/**
 * Plataforma Web - Papelería SENA
 * Consumo de API REST en PHP con JavaScript fetch puro
 * Soporta CRUD completo, gestión de fiados, POS de mostrador y consola de pruebas
 */

// =============================================================================
// 1. CONFIGURACIÓN Y ESTADO GLOBAL
// =============================================================================
const API_BASE = '../api';

let estado = {
  token: localStorage.getItem('papeleria_jwt_token') || null,
  usuario: JSON.parse(localStorage.getItem('papeleria_usuario') || 'null'),
  productos: [],
  proveedores: [],
  carrito: [] // [{ producto_id, nombre, precio, tipo, cantidad }]
};

// =============================================================================
// 2. UTILIDAD FETCH (CONEXIÓN Y MANEJO DE ERRORES)
// =============================================================================
/**
 * Realiza peticiones fetch() autenticadas a los endpoints de la API.
 */
async function apiFetch(endpoint, metodo = 'GET', cuerpo = null) {
  const url = endpoint.startsWith('http') ? endpoint : (endpoint.startsWith('/') ? `${API_BASE}${endpoint.replace('/api', '')}` : `${API_BASE}/${endpoint}`);
  
  const cabeceras = {
    'Content-Type': 'application/json'
  };

  if (estado.token) {
    cabeceras['Authorization'] = `Bearer ${estado.token}`;
  }

  const opciones = {
    method: metodo,
    headers: cabeceras
  };

  if (cuerpo && (metodo === 'POST' || metodo === 'PUT')) {
    opciones.body = typeof cuerpo === 'string' ? cuerpo : JSON.stringify(cuerpo);
  }

  const inicio = performance.now();
  try {
    const respuesta = await fetch(url, opciones);
    const tiempo = Math.round(performance.now() - inicio);
    const json = await respuesta.json();
    return { status: respuesta.status, ok: respuesta.ok, tiempo, json };
  } catch (err) {
    const tiempo = Math.round(performance.now() - inicio);
    return {
      status: 0,
      ok: false,
      tiempo,
      json: { exito: false, mensaje: 'Error de red o servidor inaccesible: ' + err.message, datos: null }
    };
  }
}

/**
 * Muestra alertas visuales en la zona superior.
 */
function mostrarAlerta(mensaje, esExito = true) {
  const alerta = document.getElementById('mensaje-global');
  if (!alerta) return;

  let texto = mensaje;
  if (Array.isArray(mensaje)) {
    texto = mensaje.join(', ');
  }

  alerta.textContent = texto;
  alerta.className = `alerta ${esExito ? 'ok' : 'error'}`;
  alerta.style.display = 'block';

  setTimeout(() => {
    alerta.style.display = 'none';
  }, 5000);
}

// =============================================================================
// 3. AUTENTICACIÓN Y SESIÓN JWT
// =============================================================================
async function iniciarSesion(email, password) {
  const res = await apiFetch('/auth/login.php', 'POST', { email, password });
  if (res.ok && res.json.exito) {
    estado.token = res.json.datos.token;
    estado.usuario = res.json.datos.usuario;
    localStorage.setItem('papeleria_jwt_token', estado.token);
    localStorage.setItem('papeleria_usuario', JSON.stringify(estado.usuario));
    
    mostrarAlerta(`Bienvenido(a), ${estado.usuario.nombre} (${estado.usuario.rol})`, true);
    actualizarVistaAuth();
    cargarDatosIniciales();
  } else {
    mostrarAlerta(res.json.mensaje || 'Error al iniciar sesión', false);
  }
}

function cerrarSesion() {
  estado.token = null;
  estado.usuario = null;
  localStorage.removeItem('papeleria_jwt_token');
  localStorage.removeItem('papeleria_usuario');
  actualizarVistaAuth();
  mostrarAlerta('Sesión cerrada. Inicie sesión para operar la papelería.', false);
}

function actualizarVistaAuth() {
  const divSesion = document.getElementById('usuario-sesion');
  const divLogin = document.getElementById('login-rapido');
  const lblNombre = document.getElementById('lbl-usuario-nombre');
  const lblRol = document.getElementById('lbl-usuario-rol');
  const inputConsolaToken = document.getElementById('consola-token');

  if (estado.token && estado.usuario) {
    divSesion.style.display = 'flex';
    divLogin.style.display = 'none';
    lblNombre.textContent = estado.usuario.nombre;
    lblRol.textContent = estado.usuario.rol;
    lblRol.className = `badge-rol ${estado.usuario.rol}`;
    if (inputConsolaToken) {
      inputConsolaToken.value = `Bearer ${estado.token}`;
    }
  } else {
    divSesion.style.display = 'none';
    divLogin.style.display = 'flex';
    if (inputConsolaToken) {
      inputConsolaToken.value = '';
    }
  }
}

// =============================================================================
// 4. MÓDULO: PRODUCTOS Y SERVICIOS (CRUD)
// =============================================================================
async function cargarProductos() {
  const tipo = document.getElementById('filtro-tipo').value;
  const buscar = document.getElementById('filtro-buscar').value.trim();

  let url = '/productos/listar.php';
  const params = [];
  if (tipo) params.push(`tipo=${encodeURIComponent(tipo)}`);
  if (buscar) params.push(`buscar=${encodeURIComponent(buscar)}`);
  if (params.length) url += `?${params.join('&')}`;

  const res = await apiFetch(url);
  const tbody = document.querySelector('#tabla-productos tbody');
  tbody.innerHTML = '';

  if (res.ok && res.json.exito && Array.isArray(res.json.datos)) {
    estado.productos = res.json.datos;
    if (estado.productos.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8" class="txt-centrado">No hay productos o servicios registrados</td></tr>';
      return;
    }

    estado.productos.forEach(p => {
      const tr = tbody.insertRow();
      tr.insertCell().textContent = p.id;
      
      const tdTipo = tr.insertCell();
      const badgeTipo = document.createElement('span');
      badgeTipo.className = `badge ${p.tipo}`;
      badgeTipo.textContent = p.tipo;
      tdTipo.appendChild(badgeTipo);

      tr.insertCell().textContent = p.nombre;
      tr.insertCell().textContent = p.categoria;
      tr.insertCell().textContent = `$${Number(p.precio).toLocaleString('es-CO')}`;
      
      const tdStock = tr.insertCell();
      tdStock.textContent = p.tipo === 'servicio' ? 'Tarifa' : p.stock;

      tr.insertCell().textContent = p.proveedor_nombre || '-';

      const tdAcciones = tr.insertCell();
      const divAcc = document.createElement('div');
      divAcc.className = 'acciones-fila';

      const btnEdit = document.createElement('button');
      btnEdit.className = 'btn-sm btn-accion-editar';
      btnEdit.textContent = '✏ Editar';
      btnEdit.onclick = () => abrirModalProducto(p);
      divAcc.appendChild(btnEdit);

      if (estado.usuario && estado.usuario.rol === 'jefe') {
        const btnElim = document.createElement('button');
        btnElim.className = 'btn-sm btn-peligro';
        btnElim.textContent = '🗑';
        btnElim.title = 'Desactivar producto';
        btnElim.onclick = () => eliminarProducto(p.id, p.nombre);
        divAcc.appendChild(btnElim);
      }

      tdAcciones.appendChild(divAcc);
    });

    renderizarCatalogoPOS();
  } else {
    tbody.innerHTML = `<tr><td colspan="8" class="txt-centrado txt-rojo">${res.json.mensaje || 'Error al cargar productos'}</td></tr>`;
  }
}

function abrirModalProducto(prod = null) {
  const modal = document.getElementById('modal-producto');
  const titulo = document.getElementById('modal-producto-titulo');
  const form = document.getElementById('form-producto');
  form.reset();

  // Cargar combo de proveedores
  const selProv = document.getElementById('prod-proveedor');
  selProv.innerHTML = '<option value="">Sin proveedor asignado</option>';
  estado.proveedores.forEach(pr => {
    const opt = document.createElement('option');
    opt.value = pr.id;
    opt.textContent = pr.empresa;
    selProv.appendChild(opt);
  });

  if (prod) {
    titulo.textContent = 'Editar Producto / Servicio';
    document.getElementById('prod-id').value = prod.id;
    document.getElementById('prod-nombre').value = prod.nombre;
    document.getElementById('prod-tipo').value = prod.tipo;
    document.getElementById('prod-categoria').value = prod.categoria;
    document.getElementById('prod-precio').value = prod.precio;
    document.getElementById('prod-stock').value = prod.stock;
    document.getElementById('prod-proveedor').value = prod.proveedor_id || '';
  } else {
    titulo.textContent = 'Registrar Producto / Servicio';
    document.getElementById('prod-id').value = '';
    document.getElementById('prod-tipo').value = 'producto';
    document.getElementById('prod-stock').value = 10;
  }

  modal.style.display = 'flex';
}

async function guardarProducto(e) {
  e.preventDefault();
  const id = document.getElementById('prod-id').value;
  const nombre = document.getElementById('prod-nombre').value.trim();
  const tipo = document.getElementById('prod-tipo').value;
  const categoria = document.getElementById('prod-categoria').value.trim() || 'Papelería';
  const precio = parseFloat(document.getElementById('prod-precio').value);
  const stock = parseInt(document.getElementById('prod-stock').value, 10) || 0;
  const provId = document.getElementById('prod-proveedor').value;

  const datos = {
    nombre,
    tipo,
    categoria,
    precio,
    stock,
    proveedor_id: provId ? parseInt(provId, 10) : null
  };

  let endpoint = '/productos/crear.php';
  if (id) {
    datos.id = parseInt(id, 10);
    endpoint = '/productos/actualizar.php';
  }

  const res = await apiFetch(endpoint, 'POST', datos);
  if (res.ok && res.json.exito) {
    mostrarAlerta(res.json.mensaje, true);
    document.getElementById('modal-producto').style.display = 'none';
    cargarProductos();
  } else {
    mostrarAlerta(res.json.datos || res.json.mensaje, false);
  }
}

async function eliminarProducto(id, nombre) {
  if (!confirm(`¿Desea desactivar el ítem '${nombre}'?`)) return;
  const res = await apiFetch('/productos/eliminar.php', 'POST', { id });
  if (res.ok && res.json.exito) {
    mostrarAlerta('Producto desactivado', true);
    cargarProductos();
  } else {
    mostrarAlerta(res.json.mensaje, false);
  }
}

// =============================================================================
// 5. MÓDULO: POS / NUEVA VENTA DE MOSTRADOR
// =============================================================================
function renderizarCatalogoPOS() {
  const contenedor = document.getElementById('pos-catalogo-grid');
  if (!contenedor) return;
  contenedor.innerHTML = '';

  const filtro = (document.getElementById('pos-buscar').value || '').toLowerCase();
  const filtrados = estado.productos.filter(p => p.nombre.toLowerCase().includes(filtro) || p.categoria.toLowerCase().includes(filtro));

  filtrados.forEach(p => {
    const card = document.createElement('div');
    card.className = 'tarjeta-item-pos';
    card.innerHTML = `
      <div>
        <span class="badge ${p.tipo}">${p.tipo}</span>
        <div class="item-nombre">${p.nombre}</div>
      </div>
      <div class="item-precio">$${Number(p.precio).toLocaleString('es-CO')}</div>
    `;
    card.onclick = () => agregarAlCarrito(p);
    contenedor.appendChild(card);
  });
}

function agregarAlCarrito(producto) {
  const itemExistente = estado.carrito.find(it => it.producto_id === producto.id);
  if (itemExistente) {
    itemExistente.cantidad += 1;
  } else {
    estado.carrito.push({
      producto_id: producto.id,
      nombre: producto.nombre,
      precio: Number(producto.precio),
      tipo: producto.tipo,
      cantidad: 1
    });
  }
  actualizarTablaCarrito();
}

function cambiarCantidadCarrito(indice, delta) {
  if (!estado.carrito[indice]) return;
  estado.carrito[indice].cantidad += delta;
  if (estado.carrito[indice].cantidad <= 0) {
    estado.carrito.splice(indice, 1);
  }
  actualizarTablaCarrito();
}

function actualizarTablaCarrito() {
  const tbody = document.getElementById('pos-items-body');
  const badgeTotal = document.getElementById('pos-badge-total');
  tbody.innerHTML = '';

  if (estado.carrito.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="txt-centrado">No hay ítems en la venta</td></tr>';
    badgeTotal.textContent = '$0 COP';
    return;
  }

  let total = 0;
  estado.carrito.forEach((it, idx) => {
    const subtotal = it.precio * it.cantidad;
    total += subtotal;

    const tr = tbody.insertRow();
    tr.insertCell().textContent = it.nombre;
    
    const tdCant = tr.insertCell();
    tdCant.innerHTML = `
      <button type="button" class="btn-sm" onclick="cambiarCantidadCarrito(${idx}, -1)">-</button>
      <strong>${it.cantidad}</strong>
      <button type="button" class="btn-sm" onclick="cambiarCantidadCarrito(${idx}, 1)">+</button>
    `;

    tr.insertCell().textContent = `$${it.precio.toLocaleString('es-CO')}`;
    tr.insertCell().textContent = `$${subtotal.toLocaleString('es-CO')}`;

    const tdElim = tr.insertCell();
    const btnDel = document.createElement('button');
    btnDel.className = 'btn-sm btn-peligro';
    btnDel.textContent = '✕';
    btnDel.onclick = () => {
      estado.carrito.splice(idx, 1);
      actualizarTablaCarrito();
    };
    tdElim.appendChild(btnDel);
  });

  badgeTotal.textContent = `$${total.toLocaleString('es-CO')} COP`;
}

async function procesarVenta(e) {
  e.preventDefault();
  if (estado.carrito.length === 0) {
    mostrarAlerta('Agregue al menos un producto o servicio al carrito', false);
    return;
  }

  const cliente_nombre = document.getElementById('pos-cliente').value.trim() || 'Estudiante';
  const cliente_ficha = document.getElementById('pos-ficha').value.trim() || null;
  const tipo_venta = document.querySelector('input[name="pos-tipo-venta"]:checked').value;
  const metodo_pago = document.getElementById('pos-metodo-pago').value;

  const payload = {
    cliente_nombre,
    cliente_ficha,
    tipo_venta,
    metodo_pago,
    items: estado.carrito.map(it => ({
      producto_id: it.producto_id,
      cantidad: it.cantidad
    }))
  };

  if (tipo_venta === 'credito') {
    const tel = document.getElementById('pos-telefono').value.trim();
    if (!tel) {
      mostrarAlerta('El teléfono es obligatorio para fiados a estudiantes', false);
      return;
    }
    payload.estudiante_telefono = tel;
    payload.fecha_limite = document.getElementById('pos-fecha-limite').value || null;
    payload.monto_pagado = parseFloat(document.getElementById('pos-abono').value) || 0;
    payload.observaciones = document.getElementById('pos-observaciones').value.trim() || 'Fiado mostrador';
  }

  const res = await apiFetch('/ventas/crear.php', 'POST', payload);
  if (res.ok && res.json.exito) {
    mostrarAlerta(res.json.mensaje + ` (Venta #${res.json.datos.venta_id})`, true);
    estado.carrito = [];
    actualizarTablaCarrito();
    document.getElementById('form-pos').reset();
    document.getElementById('pos-cliente').value = 'Estudiante Mostrador';
    document.querySelector('input[name="pos-tipo-venta"][value="contado"]').checked = true;
    document.getElementById('pos-seccion-credito').style.display = 'none';
    
    // Recargar datos actualizados
    cargarProductos();
    cargarCreditos();
    cargarAnalisisVentas();
  } else {
    mostrarAlerta(res.json.datos || res.json.mensaje, false);
  }
}

// =============================================================================
// 6. MÓDULO: FIADOS Y CRÉDITOS A ESTUDIANTES
// =============================================================================
async function cargarCreditos() {
  const estadoFiltro = document.getElementById('filtro-credito-estado').value;
  const buscar = document.getElementById('filtro-credito-buscar').value.trim();

  let url = '/creditos/listar.php';
  const params = [];
  if (estadoFiltro) params.push(`estado=${encodeURIComponent(estadoFiltro)}`);
  if (buscar) params.push(`buscar=${encodeURIComponent(buscar)}`);
  if (params.length) url += `?${params.join('&')}`;

  const res = await apiFetch(url);
  const tbody = document.querySelector('#tabla-creditos tbody');
  tbody.innerHTML = '';

  if (res.ok && res.json.exito && Array.isArray(res.json.datos)) {
    if (res.json.datos.length === 0) {
      tbody.innerHTML = '<tr><td colspan="10" class="txt-centrado">No hay fiados registrados con ese filtro</td></tr>';
      return;
    }

    res.json.datos.forEach(c => {
      const tr = tbody.insertRow();
      tr.insertCell().textContent = c.id;
      tr.insertCell().textContent = c.estudiante_nombre;
      tr.insertCell().textContent = c.estudiante_telefono;
      tr.insertCell().textContent = c.estudiante_ficha || '-';
      tr.insertCell().textContent = `$${Number(c.monto_total).toLocaleString('es-CO')}`;
      tr.insertCell().textContent = `$${Number(c.monto_abonado).toLocaleString('es-CO')}`;
      
      const tdSaldo = tr.insertCell();
      tdSaldo.innerHTML = `<strong class="${c.saldo > 0 ? 'txt-rojo' : 'txt-verde'}">$${Number(c.saldo).toLocaleString('es-CO')}</strong>`;

      const tdEstado = tr.insertCell();
      const badgeEst = document.createElement('span');
      badgeEst.className = `badge ${c.estado}`;
      badgeEst.textContent = c.estado;
      tdEstado.appendChild(badgeEst);

      tr.insertCell().textContent = c.fecha_limite || 'Sin límite';

      const tdAcc = tr.insertCell();
      if (c.estado === 'pendiente' && c.saldo > 0) {
        const btnAbonar = document.createElement('button');
        btnAbonar.className = 'btn-sm btn-accion-abono';
        btnAbonar.textContent = '💵 Abonar';
        btnAbonar.onclick = () => abrirModalAbono(c);
        tdAcc.appendChild(btnAbonar);
      } else {
        tdAcc.textContent = '✓ Pagado';
      }
    });
  } else {
    tbody.innerHTML = `<tr><td colspan="10" class="txt-centrado txt-rojo">${res.json.mensaje || 'Error al cargar fiados'}</td></tr>`;
  }
}

function abrirModalAbono(credito) {
  document.getElementById('abono-credito-id').value = credito.id;
  document.getElementById('abono-lbl-estudiante').textContent = `${credito.estudiante_nombre} (Tel: ${credito.estudiante_telefono})`;
  document.getElementById('abono-lbl-saldo').textContent = `$${Number(credito.saldo).toLocaleString('es-CO')} COP`;
  document.getElementById('abono-monto').value = Math.min(Number(credito.saldo), 5000);
  document.getElementById('abono-monto').max = credito.saldo;
  document.getElementById('modal-abono').style.display = 'flex';
}

async function registrarAbono(e) {
  e.preventDefault();
  const credito_id = parseInt(document.getElementById('abono-credito-id').value, 10);
  const monto = parseFloat(document.getElementById('abono-monto').value);
  const metodo_pago = document.getElementById('abono-metodo').value;
  const notas = document.getElementById('abono-notas').value.trim() || 'Abono de estudiante';

  const res = await apiFetch('/creditos/abonar.php', 'POST', {
    credito_id,
    monto,
    metodo_pago,
    notas
  });

  if (res.ok && res.json.exito) {
    mostrarAlerta('Abono registrado con éxito. Saldo actualizado.', true);
    document.getElementById('modal-abono').style.display = 'none';
    cargarCreditos();
    cargarAnalisisVentas();
  } else {
    mostrarAlerta(res.json.datos || res.json.mensaje, false);
  }
}

// =============================================================================
// 7. MÓDULO: PROVEEDORES MAYORISTAS
// =============================================================================
async function cargarProveedores() {
  const res = await apiFetch('/proveedores/listar.php');
  const tbody = document.querySelector('#tabla-proveedores tbody');
  tbody.innerHTML = '';

  if (res.ok && res.json.exito && Array.isArray(res.json.datos)) {
    estado.proveedores = res.json.datos;
    if (estado.proveedores.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8" class="txt-centrado">No hay proveedores registrados</td></tr>';
      return;
    }

    estado.proveedores.forEach(pr => {
      const tr = tbody.insertRow();
      tr.insertCell().textContent = pr.id;
      tr.insertCell().textContent = pr.empresa;
      tr.insertCell().textContent = pr.contacto || '-';
      tr.insertCell().textContent = pr.telefono;
      tr.insertCell().textContent = pr.email || '-';
      tr.insertCell().textContent = pr.direccion || '-';
      tr.insertCell().textContent = pr.productos_suministra || '-';

      const tdAcc = tr.insertCell();
      if (estado.usuario && estado.usuario.rol === 'jefe') {
        const btnEdit = document.createElement('button');
        btnEdit.className = 'btn-sm btn-accion-editar';
        btnEdit.textContent = '✏ Editar';
        btnEdit.onclick = () => abrirModalProveedor(pr);
        tdAcc.appendChild(btnEdit);
      } else {
        tdAcc.textContent = 'Solo lectura';
      }
    });
  } else {
    tbody.innerHTML = `<tr><td colspan="8" class="txt-centrado">${res.json.mensaje || 'Error'}</td></tr>`;
  }
}

function abrirModalProveedor(prov = null) {
  const modal = document.getElementById('modal-proveedor');
  const form = document.getElementById('form-proveedor');
  form.reset();

  if (prov) {
    document.getElementById('modal-proveedor-titulo').textContent = 'Editar Proveedor';
    document.getElementById('prov-id').value = prov.id;
    document.getElementById('prov-empresa').value = prov.empresa;
    document.getElementById('prov-contacto').value = prov.contacto || '';
    document.getElementById('prov-telefono').value = prov.telefono;
    document.getElementById('prov-email').value = prov.email || '';
    document.getElementById('prov-direccion').value = prov.direccion || '';
    document.getElementById('prov-suministra').value = prov.productos_suministra || '';
  } else {
    document.getElementById('modal-proveedor-titulo').textContent = 'Registrar Proveedor Mayorista';
    document.getElementById('prov-id').value = '';
  }

  modal.style.display = 'flex';
}

async function guardarProveedor(e) {
  e.preventDefault();
  const id = document.getElementById('prov-id').value;
  const datos = {
    empresa: document.getElementById('prov-empresa').value.trim(),
    contacto: document.getElementById('prov-contacto').value.trim() || null,
    telefono: document.getElementById('prov-telefono').value.trim(),
    email: document.getElementById('prov-email').value.trim() || null,
    direccion: document.getElementById('prov-direccion').value.trim() || null,
    productos_suministra: document.getElementById('prov-suministra').value.trim() || null
  };

  let endpoint = '/proveedores/crear.php';
  if (id) {
    datos.id = parseInt(id, 10);
    endpoint = '/proveedores/actualizar.php';
  }

  const res = await apiFetch(endpoint, 'POST', datos);
  if (res.ok && res.json.exito) {
    mostrarAlerta(res.json.mensaje, true);
    document.getElementById('modal-proveedor').style.display = 'none';
    cargarProveedores();
  } else {
    mostrarAlerta(res.json.datos || res.json.mensaje, false);
  }
}

// =============================================================================
// 8. MÓDULO: ANÁLISIS DE VENTAS (DASHBOARD)
// =============================================================================
async function cargarAnalisisVentas() {
  const res = await apiFetch('/ventas/analisis.php');
  if (res.ok && res.json.exito && res.json.datos) {
    const { resumen, por_metodo_pago, top_mas_vendidos } = res.json.datos;

    document.getElementById('stat-ventas-hoy').textContent = `$${Number(resumen.ventas_hoy).toLocaleString('es-CO')} COP`;
    document.getElementById('stat-ventas-hoy-cant').textContent = `${resumen.cantidad_ventas_hoy} transacciones hoy`;

    document.getElementById('stat-ventas-total').textContent = `$${Number(resumen.ventas_totales_historicas).toLocaleString('es-CO')} COP`;
    document.getElementById('stat-ventas-total-cant').textContent = `${resumen.total_operaciones} operaciones totales`;

    document.getElementById('stat-fiados-saldo').textContent = `$${Number(resumen.cartera_pendiente_estudiantes).toLocaleString('es-CO')} COP`;
    document.getElementById('stat-fiados-cant').textContent = `${resumen.estudiantes_con_deuda} estudiantes con saldo pendiente`;

    document.getElementById('stat-ratio-contado').textContent = `$${Number(resumen.total_contado).toLocaleString('es-CO')} / $${Number(resumen.total_fiados).toLocaleString('es-CO')}`;

    // Top productos
    const tbodyTop = document.querySelector('#tabla-top-productos tbody');
    tbodyTop.innerHTML = '';
    top_mas_vendidos.forEach(tp => {
      const tr = tbodyTop.insertRow();
      tr.insertCell().textContent = tp.nombre;
      
      const tdTipo = tr.insertCell();
      const b = document.createElement('span');
      b.className = `badge ${tp.tipo}`;
      b.textContent = tp.tipo;
      tdTipo.appendChild(b);

      tr.insertCell().textContent = tp.cantidad_vendida;
      tr.insertCell().textContent = `$${Number(tp.ingreso_generado).toLocaleString('es-CO')}`;
    });

    // Métodos de pago
    const tbodyMet = document.querySelector('#tabla-metodos-pago tbody');
    tbodyMet.innerHTML = '';
    por_metodo_pago.forEach(mp => {
      const tr = tbodyMet.insertRow();
      tr.insertCell().textContent = mp.metodo_pago.toUpperCase();
      tr.insertCell().textContent = mp.transacciones;
      tr.insertCell().textContent = `$${Number(mp.total_recaudado).toLocaleString('es-CO')}`;
    });
  }
}

// =============================================================================
// 9. CONSOLA INTERACTIVA PARA CONSUMIR LA API (SOLICITADO)
// =============================================================================
const PRESETS_API = {
  'login-jefe': {
    metodo: 'POST',
    url: '/auth/login.php',
    body: JSON.stringify({ email: 'jefe@papeleriasena.com', password: 'Jefe2026*' }, null, 2)
  },
  'login-empleado': {
    metodo: 'POST',
    url: '/auth/login.php',
    body: JSON.stringify({ email: 'empleado@papeleriasena.com', password: 'Empleado2026*' }, null, 2)
  },
  'perfil': {
    metodo: 'GET',
    url: '/auth/perfil.php',
    body: ''
  },
  'productos-listar': {
    metodo: 'GET',
    url: '/productos/listar.php',
    body: ''
  },
  'productos-crear': {
    metodo: 'POST',
    url: '/productos/crear.php',
    body: JSON.stringify({
      nombre: 'Marcador Permanente Sharpie Negro',
      categoria: 'Útiles',
      tipo: 'producto',
      precio: 4000,
      stock: 25,
      proveedor_id: 2
    }, null, 2)
  },
  'ventas-listar': {
    metodo: 'GET',
    url: '/ventas/listar.php',
    body: ''
  },
  'ventas-crear-contado': {
    metodo: 'POST',
    url: '/ventas/crear.php',
    body: JSON.stringify({
      cliente_nombre: 'Mariana Gómez',
      cliente_ficha: '2754123',
      tipo_venta: 'contado',
      metodo_pago: 'efectivo',
      items: [
        { producto_id: 1, cantidad: 1 },
        { producto_id: 11, cantidad: 4 }
      ]
    }, null, 2)
  },
  'ventas-crear-credito': {
    metodo: 'POST',
    url: '/ventas/crear.php',
    body: JSON.stringify({
      cliente_nombre: 'Andrés Felipe Morales',
      cliente_ficha: '2698741',
      tipo_venta: 'credito',
      estudiante_telefono: '3113456789',
      fecha_limite: '2026-11-28',
      monto_pagado: 1000,
      observaciones: 'Abonó $1000, paga el viernes con apoyo SENA',
      items: [
        { producto_id: 14, cantidad: 5 },
        { producto_id: 15, cantidad: 1 }
      ]
    }, null, 2)
  },
  'ventas-analisis': {
    metodo: 'GET',
    url: '/ventas/analisis.php',
    body: ''
  },
  'creditos-listar': {
    metodo: 'GET',
    url: '/creditos/listar.php?estado=pendiente',
    body: ''
  },
  'creditos-abonar': {
    metodo: 'POST',
    url: '/creditos/abonar.php',
    body: JSON.stringify({
      credito_id: 1,
      monto: 2000,
      metodo_pago: 'nequi',
      notas: 'Abono realizado desde Nequi'
    }, null, 2)
  },
  'proveedores-listar': {
    metodo: 'GET',
    url: '/proveedores/listar.php',
    body: ''
  },
  'usuarios-listar': {
    metodo: 'GET',
    url: '/usuarios/listar.php',
    body: ''
  }
};

function configurarConsolaApi() {
  const selPreset = document.getElementById('consola-preset');
  const selMetodo = document.getElementById('consola-metodo');
  const txtUrl = document.getElementById('consola-url');
  const txtBody = document.getElementById('consola-body');
  const grpBody = document.getElementById('consola-grupo-body');
  const btnEjecutar = document.getElementById('btn-ejecutar-fetch');
  const btnLimpiar = document.getElementById('btn-limpiar-consola');
  const btnCopiar = document.getElementById('btn-copiar-token');
  const badgeStatus = document.getElementById('consola-status');
  const lblTiempo = document.getElementById('consola-tiempo');
  const preOutput = document.getElementById('consola-output');

  selMetodo.addEventListener('change', () => {
    grpBody.style.display = selMetodo.value === 'POST' ? 'block' : 'none';
  });

  selPreset.addEventListener('change', () => {
    const val = selPreset.value;
    if (PRESETS_API[val]) {
      const preset = PRESETS_API[val];
      selMetodo.value = preset.metodo;
      txtUrl.value = preset.url;
      txtBody.value = preset.body;
      grpBody.style.display = preset.metodo === 'POST' ? 'block' : 'none';
    }
  });

  btnEjecutar.addEventListener('click', async () => {
    const metodo = selMetodo.value;
    const url = txtUrl.value.trim();
    let bodyData = null;

    if (metodo === 'POST') {
      try {
        bodyData = txtBody.value.trim() ? JSON.parse(txtBody.value.trim()) : {};
      } catch (e) {
        alert('El cuerpo no es un JSON válido: ' + e.message);
        return;
      }
    }

    preOutput.textContent = 'Enviando petición fetch()...';
    badgeStatus.textContent = 'Cargando...';
    badgeStatus.className = 'badge-status';

    const res = await apiFetch(url, metodo, bodyData);

    badgeStatus.textContent = `${res.status} ${res.ok ? 'OK' : 'Error'}`;
    badgeStatus.className = `badge-status s-${res.status}`;
    lblTiempo.textContent = `${res.tiempo} ms`;

    preOutput.textContent = JSON.stringify(res.json, null, 2);

    // Si fue login desde la consola, actualizar automáticamente la sesión
    if (url.includes('login.php') && res.ok && res.json.exito) {
      estado.token = res.json.datos.token;
      estado.usuario = res.json.datos.usuario;
      localStorage.setItem('papeleria_jwt_token', estado.token);
      localStorage.setItem('papeleria_usuario', JSON.stringify(estado.usuario));
      actualizarVistaAuth();
      mostrarAlerta(`Sesión iniciada desde consola como ${estado.usuario.nombre}`, true);
    }
  });

  btnLimpiar.addEventListener('click', () => {
    preOutput.textContent = 'Listo para enviar petición...';
    badgeStatus.textContent = '-';
    badgeStatus.className = 'badge-status';
    lblTiempo.textContent = '0 ms';
  });

  btnCopiar.addEventListener('click', () => {
    const input = document.getElementById('consola-token');
    if (input.value) {
      navigator.clipboard.writeText(input.value);
      mostrarAlerta('Token JWT copiado al portapapeles', true);
    }
  });
}

// =============================================================================
// 10. INICIALIZACIÓN DE LA APLICACIÓN
// =============================================================================
function inicializarEventos() {
  // Pestañas
  const pestanas = document.querySelectorAll('.pestana');
  pestanas.forEach(p => {
    p.addEventListener('click', () => {
      pestanas.forEach(x => x.classList.remove('activa'));
      document.querySelectorAll('.contenido-pestana').forEach(cp => cp.classList.remove('activa'));
      
      p.classList.add('activa');
      const targetId = p.getAttribute('data-tab');
      const target = document.getElementById(targetId);
      if (target) target.classList.add('activa');

      // Acciones por pestaña
      if (targetId === 'tab-analisis') cargarAnalisisVentas();
      if (targetId === 'tab-creditos') cargarCreditos();
      if (targetId === 'tab-proveedores') cargarProveedores();
      if (targetId === 'tab-pos') renderizarCatalogoPOS();
    });
  });

  // Botones de login rápido
  document.getElementById('btn-login-jefe').onclick = () => iniciarSesion('jefe@papeleriasena.com', 'Jefe2026*');
  document.getElementById('btn-login-empleado').onclick = () => iniciarSesion('empleado@papeleriasena.com', 'Empleado2026*');
  document.getElementById('btn-cerrar-sesion').onclick = cerrarSesion;
  document.getElementById('btn-login-manual').onclick = () => {
    document.getElementById('modal-login').style.display = 'flex';
  };

  // Formulario login manual
  document.getElementById('form-login-manual').onsubmit = (e) => {
    e.preventDefault();
    const email = document.getElementById('login-email').value.trim();
    const pass = document.getElementById('login-pass').value;
    iniciarSesion(email, pass);
    document.getElementById('modal-login').style.display = 'none';
  };

  // Modales cerrar
  document.querySelectorAll('.btn-cerrar-modal').forEach(btn => {
    btn.onclick = () => {
      const mid = btn.getAttribute('data-modal');
      document.getElementById(mid).style.display = 'none';
    };
  });

  // Filtros de Productos
  document.getElementById('filtro-tipo').onchange = cargarProductos;
  document.getElementById('filtro-buscar').oninput = cargarProductos;
  document.getElementById('btn-recargar-productos').onclick = cargarProductos;
  document.getElementById('btn-nuevo-producto').onclick = () => abrirModalProducto();
  document.getElementById('form-producto').onsubmit = guardarProducto;

  // POS
  document.getElementById('pos-buscar').oninput = renderizarCatalogoPOS;
  document.querySelectorAll('input[name="pos-tipo-venta"]').forEach(r => {
    r.onchange = () => {
      const esCredito = r.value === 'credito';
      document.getElementById('pos-seccion-credito').style.display = esCredito ? 'block' : 'none';
    };
  });
  document.getElementById('form-pos').onsubmit = procesarVenta;
  document.getElementById('btn-limpiar-pos').onclick = () => {
    estado.carrito = [];
    actualizarTablaCarrito();
  };

  // Créditos
  document.getElementById('filtro-credito-estado').onchange = cargarCreditos;
  document.getElementById('filtro-credito-buscar').oninput = cargarCreditos;
  document.getElementById('btn-recargar-creditos').onclick = cargarCreditos;
  document.getElementById('form-abono').onsubmit = registrarAbono;

  // Proveedores
  document.getElementById('btn-nuevo-proveedor').onclick = () => abrirModalProveedor();
  document.getElementById('form-proveedor').onsubmit = guardarProveedor;

  configurarConsolaApi();
}

async function cargarDatosIniciales() {
  await cargarProveedores();
  await cargarProductos();
  await cargarCreditos();
  await cargarAnalisisVentas();
}

// Arranque automático
document.addEventListener('DOMContentLoaded', () => {
  actualizarVistaAuth();
  inicializarEventos();

  // Si no hay sesión previa, iniciar automáticamente como Empleado para demostración inmediata
  if (!estado.token) {
    iniciarSesion('empleado@papeleriasena.com', 'Empleado2026*');
  } else {
    cargarDatosIniciales();
  }
});
