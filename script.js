let CONFIG_TIENDA = {
  tipo_cambio_bob: 11.50,
  tipo_margen: 'fijo',
  valor_margen: 2.00,
  redes: [
    { id: 'tiktok', nombre: 'TikTok', color: '#00f2fe', logo: '', icono: '♪' },
    { id: 'instagram', nombre: 'Instagram', color: '#e1306c', logo: '', icono: '◈' },
    { id: 'facebook', nombre: 'Facebook', color: '#1877f2', logo: '', icono: 'f' }
  ],
  catalogo: []
};

let redActualId = 'tiktok';
let itemSeleccionado = null;
let pedidoEnProceso = null;
let intervaloVerificacion = null;

async function cargarConfiguracionServidor() {
  try {
    const resp = await fetch('api_publica.php?accion=config');
    const data = await resp.json();
    if (data.ok) {
      CONFIG_TIENDA = {
        tipo_cambio_bob: parseFloat(data.tipo_cambio_bob),
        tipo_margen: data.tipo_margen || 'fijo',
        valor_margen: parseFloat(data.valor_margen || 0),
        redes: data.redes || [],
        catalogo: data.catalogo || []
      };
    }
  } catch (e) {
    console.warn('No se pudo cargar configuración viva del servidor.');
  }

  renderizarBotonesRedes();
  if (CONFIG_TIENDA.redes.length > 0) {
    seleccionarRed(CONFIG_TIENDA.redes[0].id);
  }
}

function renderizarBotonesRedes() {
  const contenedor = document.getElementById('contenedorRedes');
  contenedor.innerHTML = '';

  CONFIG_TIENDA.redes.forEach(red => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'network-btn';
    btn.dataset.network = red.id;
    btn.onclick = () => seleccionarRed(red.id);

    const visualIcono = red.logo
      ? `<img src="${red.logo}" alt="${red.nombre}" style="width:24px; height:24px; border-radius:6px; object-fit:cover;" />`
      : `<span class="net-icon" style="background:${red.color || '#00f2fe'};">${red.icono || '★'}</span>`;

    btn.innerHTML = `${visualIcono} <span>${red.nombre}</span>`;
    contenedor.appendChild(btn);
  });
}

function seleccionarRed(redId) {
  redActualId = redId;
  const redObj = CONFIG_TIENDA.redes.find(r => r.id === redId);

  document.querySelectorAll('.network-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.network === redId);
  });

  // Aplicar brillo dinámico según el color elegido para esta red en el admin
  const tarjeta = document.getElementById('tarjetaPedido');
  const color = redObj ? redObj.color : '#00f2fe';
  tarjeta.style.borderColor = color;
  tarjeta.style.boxShadow = `0 15px 45px ${color}26`;

  // Llenar selector de servicios disponibles para esta red
  const serviciosDeRed = CONFIG_TIENDA.catalogo.filter(s => s.red_id === redId);
  const nombresUnicos = [...new Set(serviciosDeRed.map(s => s.servicio))];
  const selectServicio = document.getElementById('tipoServicio');

  selectServicio.innerHTML = '';
  if (nombresUnicos.length === 0) {
    selectServicio.innerHTML = '<option value="">Sin servicios configurados</option>';
    alCambiarServicio();
    return;
  }

  nombresUnicos.forEach(nombre => {
    const opt = document.createElement('option');
    opt.value = nombre;
    opt.textContent = nombre;
    selectServicio.appendChild(opt);
  });

  alCambiarServicio();
}

function alCambiarServicio() {
  const servicioElegido = document.getElementById('tipoServicio').value;
  const selectCategoria = document.getElementById('calidadServicio');

  const itemsCoincidentes = CONFIG_TIENDA.catalogo.filter(
    s => s.red_id === redActualId && s.servicio === servicioElegido
  );

  selectCategoria.innerHTML = '';
  if (itemsCoincidentes.length === 0) {
    selectCategoria.innerHTML = '<option value="">---</option>';
    alCambiarCategoria();
    return;
  }

  itemsCoincidentes.forEach(item => {
    const opt = document.createElement('option');
    opt.value = item.id; // Guardamos el ID único del servicio del catálogo
    opt.textContent = item.categoria;
    selectCategoria.appendChild(opt);
  });

  alCambiarCategoria();
}

function alCambiarCategoria() {
  const itemId = document.getElementById('calidadServicio').value;
  itemSeleccionado = CONFIG_TIENDA.catalogo.find(s => s.id === itemId) || null;

  const selectCantidad = document.getElementById('cantidadSolicitada');
  selectCantidad.innerHTML = '';

  if (!itemSeleccionado) {
    calcularPrecioFinal();
    return;
  }

  const listaCantidades = (itemSeleccionado.cantidades || '100, 500, 1000')
    .split(',')
    .map(c => parseInt(c.trim(), 10))
    .filter(n => !isNaN(n) && n > 0);

  listaCantidades.forEach(cant => {
    const opt = document.createElement('option');
    opt.value = cant;
    opt.textContent = `${cant.toLocaleString('es-BO')} ${itemSeleccionado.servicio.toLowerCase()}`;
    selectCantidad.appendChild(opt);
  });

  calcularPrecioFinal();
}

function calcularPrecioFinal() {
  const btnPagar = document.getElementById('btnGenerarQR');
  const avisoBox = document.getElementById('avisoDisponibilidad');

  if (!itemSeleccionado) {
    avisoBox.style.display = 'block';
    avisoBox.textContent = 'Aún no hay servicios activos para esta red social. Añádelos desde el panel administrador.';
    document.getElementById('precioFinalBs').textContent = '0.00';
    document.getElementById('detalleCalculo').textContent = 'Sin servicio seleccionado';
    btnPagar.disabled = true;
    return null;
  }

  avisoBox.style.display = 'none';
  btnPagar.disabled = false;

  const cantidad = parseInt(document.getElementById('cantidadSolicitada').value, 10) || 100;
  const costoUsd = (parseFloat(itemSeleccionado.usd_1000) / 1000) * cantidad;
  const costoBob = costoUsd * CONFIG_TIENDA.tipo_cambio_bob;

  let precioFinalBs = 0;
  if (CONFIG_TIENDA.tipo_margen === 'porcentaje') {
    precioFinalBs = costoBob * (1 + (CONFIG_TIENDA.valor_margen / 100));
  } else {
    precioFinalBs = costoBob + CONFIG_TIENDA.valor_margen;
  }

  const totalFormateado = precioFinalBs.toFixed(2);
  document.getElementById('precioFinalBs').textContent = totalFormateado;

  const redObj = CONFIG_TIENDA.redes.find(r => r.id === redActualId);
  const nombreRed = redObj ? redObj.nombre : redActualId;

  document.getElementById('detalleCalculo').textContent =
    `${nombreRed} • ${itemSeleccionado.servicio} (${itemSeleccionado.categoria}) • ${cantidad.toLocaleString('es-BO')} uds.`;

  return {
    servicio_item_id: itemSeleccionado.id,
    red: nombreRed,
    servicio: itemSeleccionado.servicio,
    calidad: itemSeleccionado.categoria,
    cantidad,
    totalBs: parseFloat(totalFormateado),
    totalBsTexto: totalFormateado
  };
}

async function iniciarPagoQR() {
  const enlace = document.getElementById('enlaceObjetivo').value.trim();
  if (!enlace) {
    alert('Por favor pega el enlace (link) de tu perfil o publicación.');
    document.getElementById('enlaceObjetivo').focus();
    return;
  }

  const resumen = calcularPrecioFinal();
  if (!resumen) return;

  const user = JSON.parse(localStorage.getItem('leo_service_user')) || { nombre: 'Invitado', correo: 'Invitado' };
  const ordenId = 'LEO-' + Math.floor(10000 + Math.random() * 90000);

  pedidoEnProceso = {
    id: ordenId,
    movimiento_id: null,
    ...resumen,
    enlace,
    fecha: new Date().toLocaleString('es-BO', { dateStyle: 'short', timeStyle: 'short' })
  };

  document.getElementById('qrResumenPedido').textContent =
    `${pedidoEnProceso.red} • ${pedidoEnProceso.cantidad.toLocaleString('es-BO')} ${pedidoEnProceso.servicio} (${pedidoEnProceso.calidad})`;
  document.getElementById('qrMontoBs').textContent = `${pedidoEnProceso.totalBsTexto} Bs.`;
  document.getElementById('contenedorQR').innerHTML = '<p style="color:#090d16; padding: 2rem; font-weight:700;">Generando código QR...</p>';
  document.getElementById('qrEstadoTexto').textContent = 'Conectando con Veripagos...';
  document.getElementById('modalQR').style.display = 'flex';

  try {
    const respuesta = await fetch('generar_qr.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        orden_id: ordenId,
        servicio_item_id: resumen.servicio_item_id,
        cantidad: resumen.cantidad,
        enlace: enlace,
        cliente_nombre: user.nombre,
        cliente_correo: user.correo
      })
    });

    const data = await respuesta.json();

    if (data.Codigo === 0 && data.Data && data.Data.qr) {
      pedidoEnProceso.movimiento_id = data.Data.movimiento_id;
      guardarCodigoLocal(pedidoEnProceso);

      const imgSrc = data.Data.qr.startsWith('data:image')
        ? data.Data.qr
        : 'data:image/png;base64,' + data.Data.qr;

      document.getElementById('contenedorQR').innerHTML = `
        <img src="${imgSrc}" alt="QR de Pago Veripagos" style="width: 210px; height: 210px; display: block;" />
        <span class="qr-api-tag">Orden #${ordenId} • Válido 15 min</span>
      `;
      document.getElementById('qrEstadoTexto').textContent = 'Escanea el QR. Verificando pago automáticamente...';

      iniciarVerificacionAutomatica(pedidoEnProceso.movimiento_id);
    } else {
      document.getElementById('contenedorQR').innerHTML =
        `<p style="color:#dc2626; padding: 1.5rem; font-weight:700;">Error: ${data.Mensaje || 'No se pudo generar el QR'}</p>`;
      document.getElementById('qrEstadoTexto').textContent = 'Verifica tus credenciales en config_veripagos.php';
    }
  } catch (error) {
    document.getElementById('contenedorQR').innerHTML =
      '<p style="color:#dc2626; padding: 1.5rem; font-weight:700;">Error de red al conectar con generar_qr.php</p>';
  }
}

function guardarCodigoLocal(orden) {
  const historial = JSON.parse(localStorage.getItem('leo_service_orders')) || [];
  const existe = historial.some(item => item.id === orden.id);
  if (!existe) {
    historial.unshift({
      id: orden.id,
      red: orden.red,
      servicio: orden.servicio,
      calidad: orden.calidad,
      cantidad: orden.cantidad,
      totalBs: orden.totalBsTexto,
      enlace: orden.enlace,
      estadoPago: 'Pendiente',
      estado: 'Esperando pago QR',
      claseEstado: 'st-pending'
    });
    localStorage.setItem('leo_service_orders', JSON.stringify(historial));
  }
}

function iniciarVerificacionAutomatica(movimientoId) {
  detenerVerificacion();
  intervaloVerificacion = setInterval(async () => {
    try {
      const resp = await fetch('verificar_qr.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ movimiento_id: movimientoId })
      });
      const res = await resp.json();

      if (res.Codigo === 0 && res.Data && res.Data.estado === 'Completado') {
        detenerVerificacion();
        finalizarPedidoPagado();
      }
    } catch (e) {
      console.error('Error verificando estado QR:', e);
    }
  }, 5000);
}

function detenerVerificacion() {
  if (intervaloVerificacion) {
    clearInterval(intervaloVerificacion);
    intervaloVerificacion = null;
  }
}

function cerrarModalQR() {
  detenerVerificacion();
  document.getElementById('modalQR').style.display = 'none';
  sincronizarOrdenesCliente();
}

function finalizarPedidoPagado() {
  if (!pedidoEnProceso) return;
  const ordenConfirmadaId = pedidoEnProceso.id;

  cerrarModalQR();
  document.getElementById('enlaceObjetivo').value = '';
  sincronizarOrdenesCliente();
  alert(`¡Pago QR confirmado! Guarda tu código de orden #${ordenConfirmadaId} para ver el progreso en la sección "Estado de tus Órdenes".`);
  pedidoEnProceso = null;
}

function confirmarPagoSimulado() {
  detenerVerificacion();
  finalizarPedidoPagado();
}

function traducirEstadoCliente(orden) {
  if (orden.estado_pago !== 'Pagado') {
    return { texto: 'Esperando pago QR', clase: 'st-pending' };
  }

  const live = (orden.smm_status_live || '').toLowerCase();
  if (live === 'completed') {
    return { texto: 'Procesada / Completada ✓', clase: 'st-completed' };
  }
  if (live === 'in progress' || live === 'processing') {
    const rest = orden.smm_remains ? ` (Faltan ${orden.smm_remains})` : '';
    return { texto: `En proceso${rest}`, clase: 'st-processing' };
  }
  if (live === 'partial') {
    return { texto: 'Completada parcialmente', clase: 'st-completed' };
  }
  if (live === 'canceled') {
    return { texto: 'Cancelada', clase: 'st-canceled' };
  }

  if (orden.estado_smm === 'Enviado a LatinoFollower') {
    return { texto: 'En proceso (Cola activa)', clase: 'st-processing' };
  }

  return { texto: 'Pago recibido • En cola', clase: 'st-processing' };
}

async function sincronizarOrdenesCliente() {
  const historialLocal = JSON.parse(localStorage.getItem('leo_service_orders')) || [];
  const user = JSON.parse(localStorage.getItem('leo_service_user')) || {};
  const codigos = historialLocal.map(o => o.id);

  if (codigos.length === 0 && !user.correo) {
    renderizarVistasOrdenes([]);
    return;
  }

  try {
    const resp = await fetch('api_publica.php?accion=mis_ordenes', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        codigos: codigos,
        correo: user.correo || ''
      })
    });
    const data = await resp.json();

    if (data.ok && Array.isArray(data.ordenes)) {
      const formateadas = data.ordenes.map(o => {
        const est = traducirEstadoCliente(o);
        return {
          id: o.orden_id,
          red: o.red,
          servicio: o.servicio,
          calidad: o.calidad,
          cantidad: parseInt(o.cantidad, 10),
          totalBs: parseFloat(o.precio_bob).toFixed(2),
          enlace: o.enlace,
          estadoPago: o.estado_pago,
          estado: est.texto,
          claseEstado: est.clase
        };
      });

      localStorage.setItem('leo_service_orders', JSON.stringify(formateadas));
      renderizarVistasOrdenes(formateadas);
    }
  } catch (e) {
    renderizarVistasOrdenes(historialLocal);
  }
}

function renderizarVistasOrdenes(lista) {
  const contenedorLateral = document.getElementById('listaPedidos');
  if (lista.length === 0) {
    contenedorLateral.innerHTML = '<p style="color: var(--text-muted); font-size: 0.84rem;">Aún no realizaste pedidos en este dispositivo.</p>';
  } else {
    contenedorLateral.innerHTML = '';
    lista.slice(0, 4).forEach(item => {
      const div = document.createElement('div');
      div.className = 'order-item';
      div.innerHTML = `
        <div class="order-item-top">
          <span>#${item.id} • ${item.red}</span>
          <span class="badge-status ${item.claseEstado || 'st-processing'}">${item.estado}</span>
        </div>
        <div>${item.cantidad.toLocaleString('es-BO')} ${item.servicio} (${item.calidad}) — <strong>${item.totalBs} Bs.</strong></div>
        <div class="order-link">${item.enlace}</div>
      `;
      contenedorLateral.appendChild(div);
    });
  }

  const tbody = document.getElementById('tablaOrdenesCliente');
  if (lista.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" style="text-align:center; color: var(--text-muted); padding: 1.5rem;">
          Aún no tienes órdenes registradas. Realiza un pedido arriba o busca por tu código #LEO-XXXXX.
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = '';
  lista.forEach(item => {
    const tr = document.createElement('tr');
    const pagoBadge = item.estadoPago === 'Pagado'
      ? '<span class="badge-status st-completed">Pagado</span>'
      : '<span class="badge-status st-pending">Pendiente</span>';

    tr.innerHTML = `
      <td><strong>#${item.id}</strong></td>
      <td><strong>${item.red}</strong> • ${item.cantidad.toLocaleString('es-BO')} ${item.servicio}<br><small style="color:var(--text-muted)">${item.calidad}</small></td>
      <td style="max-width: 210px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
        <a href="${item.enlace}" target="_blank" style="color: var(--accent); text-decoration: none;">${item.enlace}</a>
      </td>
      <td><strong>${item.totalBs} Bs.</strong></td>
      <td>${pagoBadge}</td>
      <td><span class="badge-status ${item.claseEstado || 'st-processing'}">${item.estado}</span></td>
    `;
    tbody.appendChild(tr);
  });
}

async function buscarOrdenPorCodigo(e) {
  e.preventDefault();
  const input = document.getElementById('inputBuscarOrden');
  const box = document.getElementById('resultadoBusquedaOrden');
  const codigo = input.value.trim();
  if (!codigo) return;

  box.style.display = 'block';
  box.innerHTML = 'Consultando estado en tiempo real...';

  try {
    const resp = await fetch(`api_publica.php?accion=consultar_orden&codigo=${encodeURIComponent(codigo)}`);
    const data = await resp.json();

    if (data.ok && data.orden) {
      const o = data.orden;
      const est = traducirEstadoCliente(o);
      box.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.8rem;">
          <div>
            <strong>Orden #${o.orden_id}</strong> • ${o.red} (${parseInt(o.cantidad, 10).toLocaleString('es-BO')} ${o.servicio} - ${o.calidad})<br>
            <small style="color: var(--text-muted);">Monto: ${parseFloat(o.precio_bob).toFixed(2)} Bs. • Pago QR: ${o.estado_pago}</small>
          </div>
          <span class="badge-status ${est.clase}" style="font-size:0.85rem; padding:0.35rem 0.9rem;">${est.texto}</span>
        </div>
      `;

      guardarCodigoLocal({
        id: o.orden_id,
        red: o.red,
        servicio: o.servicio,
        calidad: o.calidad,
        cantidad: parseInt(o.cantidad, 10),
        totalBsTexto: parseFloat(o.precio_bob).toFixed(2),
        enlace: o.enlace
      });
      sincronizarOrdenesCliente();
    } else {
      box.innerHTML = `<span style="color:#f87171;">${data.mensaje || 'Orden no encontrada.'}</span>`;
    }
  } catch (err) {
    box.innerHTML = '<span style="color:#f87171;">Error al consultar la orden en el servidor.</span>';
  }
}

function abrirModalAuth() {
  document.getElementById('modalAuth').style.display = 'flex';
}

function cerrarModalAuth() {
  document.getElementById('modalAuth').style.display = 'none';
}

async function guardarUsuarioOpcional(e) {
  e.preventDefault();
  const nombre = document.getElementById('authNombre').value.trim();
  const correo = document.getElementById('authCorreo').value.trim();

  try {
    await fetch('api_publica.php?accion=registrar_usuario', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ nombre, correo })
    });
  } catch (err) {
    console.warn('No se pudo sincronizar usuario en servidor');
  }

  localStorage.setItem('leo_service_user', JSON.stringify({ nombre, correo }));
  verificarSesionOpcional();
  sincronizarOrdenesCliente();
  cerrarModalAuth();
}

function verificarSesionOpcional() {
  const user = JSON.parse(localStorage.getItem('leo_service_user'));
  const btnAuth = document.getElementById('btnAbrirAuth');
  const pill = document.getElementById('usuarioLogueado');

  if (user) {
    btnAuth.style.display = 'none';
    pill.style.display = 'flex';
    document.getElementById('nombreUsuarioTexto').textContent = `Hola, ${user.nombre}`;
  } else {
    btnAuth.style.display = 'inline-block';
    pill.style.display = 'none';
  }
}

function cerrarSesion() {
  localStorage.removeItem('leo_service_user');
  verificarSesionOpcional();
}

verificarSesionOpcional();
cargarConfiguracionServidor();
sincronizarOrdenesCliente();