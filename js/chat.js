/* ── Shizen Repartidor: Chat con el cliente ─────────────────────────────── */

const quickRepartidorChips = [
  "Estoy en la puerta",
  "Llego en 5 min",
  "No encuentro la dirección",
  "Te llamo ahora"
];

function _getRepartidorMsgs(pedidoId) {
  try {
    const key = "shizen_chat_rep_" + (pedidoId || "default");
    const s = sessionStorage.getItem(key);
    return s ? JSON.parse(s) : [
      { from: "repartidor", text: "Hola, ya recogí tu pedido y voy en camino.", t: new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }) }
    ];
  } catch {
    return [];
  }
}

function _saveRepartidorMsgs(pedidoId, msgs) {
  try {
    const key = "shizen_chat_rep_" + (pedidoId || "default");
    sessionStorage.setItem(key, JSON.stringify(msgs));
  } catch {}
}

function initChat() {
  let root = document.getElementById("chat-root");
  if (!root) {
    root = document.createElement("div");
    root.id = "chat-root";
    document.body.appendChild(root);
  }

  root.innerHTML = `
    <div id="chat-rep-overlay" class="chat-repartidor-overlay" onclick="if(event.target===this)closeChat()">
      <div class="chat-repartidor-sheet">
        <!-- Top header -->
        <div class="chat-rep-top">
          <div>
            <b id="chat-rep-title">Pedido #PED-1042</b>
            <small id="chat-rep-sub">Cliente · Dirección de entrega</small>
          </div>
          <div class="chat-rep-actions">
            <button class="chat-rep-call" id="chat-rep-call-btn" onclick="callClient()" aria-label="Llamar al cliente">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                <path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/>
              </svg>
            </button>
            <button class="chat-rep-close" onclick="closeChat()" aria-label="Cerrar chat">✕</button>
          </div>
        </div>

        <!-- Info bar -->
        <div class="chat-rep-info" id="chat-rep-info-bar">
          <span>En camino al cliente</span>
          <button class="act" onclick="closeChat(); if(typeof openModalDelivery==='function')openModalDelivery();">Marcar entregado</button>
        </div>

        <!-- Messages -->
        <div class="chat-rep-msgs" id="chat-rep-msgs-list"></div>

        <!-- Chips -->
        <div class="chat-rep-chips" id="chat-rep-chips-box"></div>

        <!-- Input Form -->
        <form class="chat-rep-form" id="chat-rep-form" onsubmit="handleRepartidorSend(event)">
          <input class="chat-rep-in" id="chat-rep-input" placeholder="Escribe al cliente..." aria-label="Mensaje">
          <button type="submit" class="chat-rep-send" aria-label="Enviar">➤</button>
        </form>

        <!-- Done State -->
        <div class="chat-rep-done" id="chat-rep-done-box" style="display:none;">
          <h3>Pedido entregado</h3>
          <p>Este chat ya no está disponible. Cuando salgas con otro pedido, su chat aparecerá aquí.</p>
        </div>
      </div>
    </div>
  `;

  // Render quick chips
  const chipsBox = document.getElementById("chat-rep-chips-box");
  if (chipsBox) {
    chipsBox.innerHTML = quickRepartidorChips
      .map(c => `<button type="button" class="chat-rep-chip" onclick="sendRepartidorChip('${c}')">${c}</button>`)
      .join("");
  }
}

let activeChatOrder = null;

function openChat() {
  initChat();

  // Tomamos el pedido activo si existe en la pantalla de activos
  if (typeof pedidosActivos !== "undefined" && pedidosActivos.length > 0 && typeof currentIndex !== "undefined") {
    activeChatOrder = pedidosActivos[currentIndex] || pedidosActivos[0];
  }

  const p = activeChatOrder;
  const isDelivered = p && ((p.entrega_estado || '').toLowerCase() === 'entregado' || (p.pedido_estado || '').toLowerCase() === 'entregado');

  const titleEl = document.getElementById("chat-rep-title");
  const subEl = document.getElementById("chat-rep-sub");
  const doneBox = document.getElementById("chat-rep-done-box");
  const msgsList = document.getElementById("chat-rep-msgs-list");
  const chipsBox = document.getElementById("chat-rep-chips-box");
  const formBox = document.getElementById("chat-rep-form");
  const infoBar = document.getElementById("chat-rep-info-bar");
  const callBtn = document.getElementById("chat-rep-call-btn");

  if (p) {
    if (titleEl) titleEl.textContent = "Pedido #" + (p.id_pedido || "---");
    if (subEl) subEl.textContent = (p.cliente_nombre || "Cliente") + " · " + (p.direccion_entrega || "Bogotá");
  }

  if (isDelivered) {
    if (doneBox) doneBox.style.display = "flex";
    if (msgsList) msgsList.style.display = "none";
    if (chipsBox) chipsBox.style.display = "none";
    if (formBox) formBox.style.display = "none";
    if (infoBar) infoBar.style.display = "none";
    if (callBtn) callBtn.style.display = "none";
  } else {
    if (doneBox) doneBox.style.display = "none";
    if (msgsList) msgsList.style.display = "flex";
    if (chipsBox) chipsBox.style.display = "flex";
    if (formBox) formBox.style.display = "flex";
    if (infoBar) infoBar.style.display = "flex";
    if (callBtn) callBtn.style.display = "grid";
    renderRepartidorMessages();
  }

  const overlay = document.getElementById("chat-rep-overlay");
  if (overlay) overlay.classList.add("is-open");
}

function closeChat() {
  const overlay = document.getElementById("chat-rep-overlay");
  if (overlay) overlay.classList.remove("is-open");
}

function renderRepartidorMessages() {
  const list = document.getElementById("chat-rep-msgs-list");
  if (!list) return;

  const pedidoId = activeChatOrder ? activeChatOrder.id_pedido : "default";
  const msgs = _getRepartidorMsgs(pedidoId);

  list.innerHTML = msgs.map(m => {
    const isMe = m.from === "repartidor";
    return `
      <div class="chat-rep-b ${isMe ? 'me' : ''}">
        ${escapeHtml(m.text)}
        <small>${m.t || ''}</small>
      </div>
    `;
  }).join("");

  list.scrollTop = list.scrollHeight;
}

function handleRepartidorSend(e) {
  if (e) e.preventDefault();
  const input = document.getElementById("chat-rep-input");
  if (!input) return;
  const txt = input.value.trim();
  if (!txt) return;
  input.value = "";
  sendRepartidorMessage(txt);
}

function sendRepartidorChip(text) {
  sendRepartidorMessage(text);
}

function sendRepartidorMessage(text) {
  const pedidoId = activeChatOrder ? activeChatOrder.id_pedido : "default";
  const msgs = _getRepartidorMsgs(pedidoId);
  const time = new Date().toLocaleTimeString("es-CO", { hour: "2-digit", minute: "2-digit" });
  msgs.push({ from: "repartidor", text: text, t: time });
  _saveRepartidorMsgs(pedidoId, msgs);
  renderRepartidorMessages();
}

function callClient() {
  alert("Iniciando llamada al cliente...");
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

document.addEventListener("DOMContentLoaded", () => {
  initChat();
});