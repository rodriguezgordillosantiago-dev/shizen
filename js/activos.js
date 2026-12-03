
let pedidosActivos = [];
let currentIndex = 0;
let modalEntregaId = null;
let inputCode = '';
let llegadasLocales = {};

async function loadActivos() {
  try {
    const res = await cargarEntregas('active');
    pedidosActivos = res.items || [];

    // Badge nav
    const badge = document.getElementById('nav-badge-activos');
    if (badge) {
      badge.textContent = pedidosActivos.length;
      badge.style.display = pedidosActivos.length > 0 ? 'block' : 'none';
    }

    // Resumen header
    const totalGanancias = pedidosActivos.reduce((acc, p) => acc + Number(p.total || 0), 0);
    document.getElementById('header-resumen').textContent =
      pedidosActivos.length + ' de 4 pedidos · Ganas ' + fmt(totalGanancias);

    if (currentIndex >= pedidosActivos.length) {
      currentIndex = Math.max(0, pedidosActivos.length - 1);
    }

    renderTabs();
    renderDetailCard();
  } catch (err) {
    console.error(err);
    pedidosActivos = [];
    renderTabs();
    renderDetailCard();
  }
}

function getStepIndex(p) {
  const est = (p.entrega_estado || '').toLowerCase();
  if (est === 'entregado') return 4;
  if (est === 'en camino') return 3;
  if (est === 'recogido en negocio' || llegadasLocales[p.id_entrega]) return 2;
  return 1;
}

function renderTabs() {
  const container = document.getElementById('order-tabs');
  if (pedidosActivos.length === 0) {
    container.innerHTML = `
      <div class="tab-slot-libre" style="width:100%;height:80px">
        <span class="tab-slot-libre-texto">No tienes pedidos activos en curso</span>
      </div>`;
    return;
  }

  let html = '';
  for (let i = 0; i < 4; i++) {
    if (i < pedidosActivos.length) {
      const p = pedidosActivos[i];
      const isSel = (i === currentIndex);
      const step = getStepIndex(p);
      const barCls = isSel ? 'tab-barra-progreso-llena' : 'tab-barra-completada';

      html += `
        <button type="button" class="${isSel ? 'tab-pedido-activo' : 'tab-pedido-inactivo'}" onclick="switchTab(${i})">
          <div class="tab-pedido-header">
            <span class="${isSel ? 'tab-pedido-num-activo' : 'tab-pedido-num-inactivo'}">${i + 1}</span>
            <span class="tab-pedido-nombre">${p.cliente_nombre || 'Pedido'}</span>
          </div>
          <div class="tab-pedido-barras">
            <span class="${step >= 1 ? barCls : 'tab-barra-pendiente'}"></span>
            <span class="${step >= 2 ? barCls : 'tab-barra-pendiente'}"></span>
            <span class="${step >= 3 ? barCls : 'tab-barra-pendiente'}"></span>
            <span class="${step >= 4 ? barCls : 'tab-barra-pendiente'}"></span>
          </div>
        </button>`;
    } else {
      html += `
        <div class="tab-slot-libre">
          <span class="tab-slot-libre-texto">+ Libre</span>
        </div>`;
    }
  }
  container.innerHTML = html;
}

function switchTab(index) {
  currentIndex = index;
  renderTabs();
  renderDetailCard();
}

function renderDetailCard() {
  const container = document.getElementById('order-card-container');
  if (pedidosActivos.length === 0) {
    container.innerHTML = `
      <div class="tarjeta-detalle-pedido" style="text-align:center;padding:40px 16px;">
        <svg class="lucide-icon" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:block;margin:0 auto 12px"><circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><circle cx="15" cy="5" r="1"/><path d="m12 17-3-6 4-3 2 3h3"/></svg>
        <span class="pedido-negocio-nombre">Sin pedidos activos</span>
        <span class="modal-subtitulo" style="margin-top:6px;display:block">Acepta pedidos desde la pestaña Disponibles para ver la ruta aquí.</span>
      </div>`;
    return;
  }

  const p = pedidosActivos[currentIndex];
  const step = getStepIndex(p);
  const isMoving = (step >= 3);
  const isRecogido = (p.entrega_estado || '').toLowerCase() === 'recogido en negocio';
  const haLlegado = llegadasLocales[p.id_entrega] || isRecogido || isMoving;
  const statusText = step === 4 ? 'Entregado' : isMoving ? 'En camino' : haLlegado ? 'En local' : 'Por recoger';

  // SVG Mini Map
  const mapSvg = `
    <svg width="342" height="72" viewBox="0 0 342 72" class="mapa-svg-render" aria-hidden="true">
      <rect width="342" height="72" fill="#DCECD2"></rect>
      <rect x="0" y="0" width="120" height="72" fill="#CFE4C3"></rect>
      <rect x="190" y="0" width="110" height="60" rx="12" fill="#C9E2A8"></rect>
      <path d="M-10 24 L360 22" stroke="#FFFFFF" stroke-width="8" stroke-linecap="round" fill="none"></path>
      <path d="M-10 52 L360 50" stroke="#FFFFFF" stroke-width="8" stroke-linecap="round" fill="none"></path>
      <path d="M80 -10 L84 82" stroke="#FFFFFF" stroke-width="8" stroke-linecap="round" fill="none"></path>
      <path d="M210 -10 L214 82" stroke="#FFFFFF" stroke-width="8" stroke-linecap="round" fill="none"></path>
      <path d="M38 48 L140 48 L140 24 L284 24 L284 30" stroke="#FFFFFF" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" fill="none"></path>
      <path d="M38 48 L140 48 L140 24 L284 24 L284 30" stroke="#137A3E" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" fill="none"></path>
      <circle cx="38" cy="48" r="9" fill="#163820"></circle>
      <circle cx="38" cy="48" r="4" fill="#FFFFFF"></circle>
      <circle cx="284" cy="30" r="10" fill="#4c9540" stroke="#163820" stroke-width="2.5"></circle>
      <circle cx="284" cy="30" r="4" fill="#163820"></circle>
    </svg>`;

  // Stepper Tracker
  const stepTracker = `
    <div class="stepper-progreso">
      <div class="stepper-linea-fondo">
        <div class="${step === 1 ? 'stepper-linea-0' : step === 2 ? 'stepper-linea-33' : 'stepper-linea-100'}"></div>
      </div>
      <div class="tabs-pedidos">
        <div class="stepper-paso">
          <span class="${step >= 1 ? 'stepper-punto-completado' : 'stepper-punto-inactivo'}">
            ${step >= 1 ? '<svg width="10" height="8" viewBox="0 0 10 8" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"><path d="M1 4l3 3 5-6"/></svg>' : ''}
          </span>
          <span class="${step === 1 ? 'stepper-label-activo' : 'stepper-label-inactivo'}">Aceptado</span>
        </div>
        <div class="stepper-paso">
          <span class="${step >= 2 ? (step === 2 ? 'stepper-punto-activo' : 'stepper-punto-completado') : 'stepper-punto-inactivo'}">
            ${step > 2 ? '<svg width="10" height="8" viewBox="0 0 10 8" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"><path d="M1 4l3 3 5-6"/></svg>' : ''}
          </span>
          <span class="${step === 2 ? 'stepper-label-activo' : 'stepper-label-inactivo'}">En local</span>
        </div>
        <div class="stepper-paso">
          <span class="${step >= 3 ? (step === 3 ? 'stepper-punto-activo' : 'stepper-punto-completado') : 'stepper-punto-inactivo'}">
            ${step > 3 ? '<svg width="10" height="8" viewBox="0 0 10 8" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"><path d="M1 4l3 3 5-6"/></svg>' : ''}
          </span>
          <span class="${step === 3 ? 'stepper-label-activo' : 'stepper-label-inactivo'}">En camino</span>
        </div>
        <div class="stepper-paso">
          <span class="${step === 4 ? 'stepper-punto-activo' : 'stepper-punto-inactivo'}"></span>
          <span class="${step === 4 ? 'stepper-label-activo' : 'stepper-label-inactivo'}">Entregado</span>
        </div>
      </div>
    </div>`;

  // Pickup Code Box (if arrived at restaurant and not moving yet)
  let codeCardHtml = '';
  if (haLlegado && !isMoving) {
    const code = String(p.codigo_recogida || '0000');
    const digitsHtml = code.split('').map(d => `<span class="codigo-recogida-digito">${d}</span>`).join('');
    const avisoNegocio = isRecogido
      ? `<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:8px 12px;font-size:12px;color:#047857;font-weight:700;text-align:center">¡Negocio validó la entrega! Ya puedes continuar.</div>`
      : `<div style="background:#fef9c3;border:1px solid #fde047;border-radius:12px;padding:8px 12px;font-size:12px;color:#854d0e;text-align:center">Esperando que el negocio valide tu código</div>`;

    codeCardHtml = `
      <div class="codigo-recogida-box">
        <div class="codigo-recogida-header">
          <span class="codigo-recogida-titulo">Código de recogida</span>
          <span class="codigo-recogida-negocio">${p.negocio_nombre || ''}</span>
        </div>
        <div class="tabs-pedidos">${digitsHtml}</div>
        <span class="codigo-recogida-aviso">Muéstralo en el local para que te entreguen el pedido.</span>
      </div>
      ${avisoNegocio}`;
  }

  // Dishes summary
  const platos = Array.isArray(p.detalles) && p.detalles.length
    ? p.detalles.map(d => `${d.cantidad}× ${d.nombre}`).join(', ')
    : '2 productos · Pagado en app';

  // Action button
  let actionButton = '';
  if (isMoving) {
    actionButton = `
      <button type="button" class="btn-accion-pedido" onclick="openModal('${p.id_entrega}', '${p.cliente_nombre || ''} ${p.cliente_apellido || ''}', '${p.id_pedido}')">
        Ingresar código del cliente
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="M13 6l6 6-6 6"></path></svg>
      </button>`;
  } else if (!haLlegado) {
    actionButton = `
      <button type="button" class="btn-accion-pedido" onclick="marcarLlegadaLocal('${p.id_entrega}')">
        Llegué al local
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="M13 6l6 6-6 6"></path></svg>
      </button>`;
  } else {
    actionButton = `
      <button type="button" class="btn-accion-pedido" ${isRecogido ? '' : 'disabled style="opacity:0.55;background:#94a3b8;cursor:not-allowed"'} onclick="confirmPickup('${p.id_entrega}')">
        ${isRecogido ? 'Recogí el pedido' : 'Esperando validación del negocio'}
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="M13 6l6 6-6 6"></path></svg>
      </button>`;
  }

  container.innerHTML = `
    <div class="tarjeta-detalle-pedido">
      <!-- Mini Map -->
      <div class="mapa-miniatura">
        ${mapSvg}
        <span class="mapa-chip-pedido">Pedido #${p.id_pedido}</span>
        <span class="mapa-chip-estado">${statusText}</span>
      </div>

      <!-- Business & Amount -->
      <div class="pedido-info-fila">
        <div class="pedido-negocio-col">
          <span class="pedido-negocio-nombre">${p.negocio_nombre || 'Restaurante'}</span>
          <span class="pedido-detalles-platos">${platos}</span>
        </div>
        <div class="pedido-monto-col">
          <span class="pedido-ganas-label">Ganas</span>
          <span class="pedido-monto-valor">${fmt(p.total)}</span>
        </div>
      </div>

      <!-- Tracker -->
      ${stepTracker}

      <!-- Pickup Code Box (if arrived at restaurant) -->
      ${codeCardHtml}

      <!-- Addresses -->
      <div class="rutas-lista">
        <div class="${!isMoving ? 'ruta-item-activo' : 'ruta-item-pendiente'}">
          <span class="ruta-icono">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#163820" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1.5-5h15L21 9"></path><path d="M5 9v11h14V9"></path><path d="M3 9h18"></path><path d="M10 20v-6h4v6"></path></svg>
          </span>
          <span class="ruta-datos">
            <span class="pedido-ganas-label">Recoger</span>
            <span class="ruta-direccion">${p.negocio_nombre || 'Local'}</span>
          </span>
          <span class="ruta-distancia">0,6 km · 4 min</span>
        </div>
        <div class="${isMoving ? 'ruta-item-activo' : 'ruta-item-pendiente'}">
          <span class="ruta-icono">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#163820" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"></path><circle cx="12" cy="9.5" r="2.5"></circle></svg>
          </span>
          <span class="ruta-datos">
            <span class="pedido-ganas-label">Entregar a ${p.cliente_nombre || ''}</span>
            <span class="ruta-direccion">${p.direccion_entrega || 'Dirección de entrega'}</span>
          </span>
          <span class="ruta-distancia">2,4 km · 9 min</span>
        </div>
      </div>

      <!-- Action Button -->
      ${actionButton}

      <!-- Contact actions -->
      <div class="pedido-acciones-secundarias">
        <button type="button" class="btn-secundario-accion" onclick="alert('Contactando a soporte / cliente...')">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"></path></svg>
          Llamar
        </button>
        <button type="button" class="btn-secundario-accion" onclick="openChat()">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.1-4.6A8 8 0 1 1 21 12z"></path></svg>
          Chat
        </button>
        <button type="button" class="btn-secundario-accion" onclick="window.open('https://maps.google.com/?q=' + encodeURIComponent('${(p.direccion_entrega || "Bogota").replace(/'/g, "\\'")}'), '_blank')">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l18-8-8 18-2-8-8-2z"></path></svg>
          Navegar
        </button>
      </div>
    </div>`;
}

function marcarLlegadaLocal(deliveryId) {
  llegadasLocales[deliveryId] = true;
  renderTabs();
  renderDetailCard();
}

async function confirmPickup(deliveryId) {
  try {
    await actualizarEntrega('advance', deliveryId);
    await loadActivos();
  } catch (e) {
    alert(e.message);
  }
}

// ── Modal Numpad Functions ──
function openModal(deliveryId, clientName, pedidoId) {
  modalEntregaId = deliveryId;
  inputCode = '';
  document.getElementById('modal-instruccion').textContent =
    'Pídeselo a ' + (clientName.trim() || 'el cliente') + '. Lo ve en su app en el pedido #' + pedidoId + '.';
  updateModalDisplay();
  document.getElementById('modal-error-msg').textContent = 'Ingresa el código de 6 dígitos';
  document.getElementById('modal-error-msg').classList.remove('is-error');
  document.getElementById('modal-wrapper').classList.add('is-open');
}

function closeModal() {
  document.getElementById('modal-wrapper').classList.remove('is-open');
  modalEntregaId = null;
  inputCode = '';
}

function numpadInput(num) {
  if (inputCode.length >= 6) return;
  inputCode += num;
  updateModalDisplay();
}

function numpadDelete() {
  if (inputCode.length === 0) return;
  inputCode = inputCode.slice(0, -1);
  updateModalDisplay();
}

function updateModalDisplay() {
  for (let i = 0; i < 6; i++) {
    const el = document.getElementById('d' + i);
    if (!el) continue;
    if (i < inputCode.length) {
      el.textContent = inputCode[i];
      el.className = 'pin-casilla-llena';
    } else if (i === inputCode.length) {
      el.textContent = '';
      el.className = 'pin-casilla-activa';
    } else {
      el.textContent = '';
      el.className = 'pin-casilla-vacia';
    }
  }

  const btn = document.getElementById('modal-submit-btn');
  if (inputCode.length === 6) {
    btn.classList.add('is-ready');
  } else {
    btn.classList.remove('is-ready');
  }
}

async function submitDeliveryCode() {
  if (inputCode.length !== 6 || !modalEntregaId) {
    document.getElementById('modal-error-msg').textContent = 'El código debe tener 6 dígitos';
    document.getElementById('modal-error-msg').classList.add('is-error');
    return;
  }

  try {
    const body = new URLSearchParams({
      action: 'deliver_client_code',
      id_entrega: String(modalEntregaId),
      codigo_cliente: inputCode
    });
    const resp = await fetch('../php/entregas.php', { method: 'POST', body, credentials: 'same-origin' });
    const res = await resp.json();
    if (!resp.ok || res.error) {
      document.getElementById('modal-error-msg').textContent = res.error || 'Código incorrecto';
      document.getElementById('modal-error-msg').classList.add('is-error');
      inputCode = '';
      updateModalDisplay();
      return;
    }

    closeModal();
    alert('¡Entrega finalizada con éxito!');
    await loadActivos();
  } catch (err) {
    alert(err.message);
  }
}

loadActivos();
initChat();
