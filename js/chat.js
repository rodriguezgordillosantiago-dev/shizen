/* ── Shizen Cliente: Chat del pedido y ayuda ─────────────────────────────── */

const quickClienteChips = [
  "¿Cuánto falta?",
  "Déjalo en portería",
  "Baja por favor",
  "Ya bajo"
];

let clientChatMode = "pedido"; // "pedido" o "ayuda"
let clientOrderData = {
  id: "PED-1042",
  estado: "en_camino",
  repartidor: { nombre: "Repartidor Shizen", foto: null }
};

function _getCliMsgs(key) {
  try {
    const s = sessionStorage.getItem("shizen_chat_cli_" + key);
    return s ? JSON.parse(s) : (key === "repartidor" ? [
      { from: "repartidor", text: "Hola, ya recogí tu pedido y voy en camino.", t: new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }) }
    ] : []);
  } catch {
    return [];
  }
}

function _saveCliMsgs(key, msgs) {
  try {
    sessionStorage.setItem("shizen_chat_cli_" + key, JSON.stringify(msgs));
  } catch {}
}

function initClientChat(orderInfo) {
  if (orderInfo) {
    clientOrderData = Object.assign(clientOrderData, orderInfo);
  }

  let root = document.getElementById("chat-client-root");
  if (!root) {
    root = document.createElement("div");
    root.id = "chat-client-root";
    document.body.appendChild(root);
  }

  root.innerHTML = `
    <div id="chat-cli-overlay" class="chat-cliente-overlay" onclick="if(event.target===this)closeClientChat()">
      <div class="chat-cliente-sheet">
        <!-- Top header -->
        <div class="chat-cli-top">
          <div class="chat-cli-who" id="chat-cli-who-box">
            <span class="chat-cli-av" id="chat-cli-avatar">CR</span>
            <div>
              <b id="chat-cli-name">Carlos Ruiz</b>
              <small id="chat-cli-sub">Tu repartidor · Pedido #PED-1042</small>
            </div>
          </div>
          <div class="chat-cli-actions">
            <button class="chat-cli-call" id="chat-cli-call-btn" onclick="callCourier()" aria-label="Llamar al repartidor">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                <path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/>
              </svg>
            </button>
            <button class="chat-cli-close" onclick="closeClientChat()" aria-label="Cerrar chat">✕</button>
          </div>
        </div>

        <!-- Info bar -->
        <div class="chat-cli-info" id="chat-cli-info-bar">
          <span id="chat-cli-info-txt">Tu repartidor va en camino</span>
        </div>

        <!-- Messages -->
        <div class="chat-cli-msgs" id="chat-cli-msgs-list"></div>

        <!-- Chips -->
        <div class="chat-cli-chips" id="chat-cli-chips-box"></div>

        <!-- Input Form -->
        <form class="chat-cli-form" id="chat-cli-form" onsubmit="handleClientSend(event)">
          <input class="chat-cli-in" id="chat-cli-input" placeholder="Escribe un mensaje..." aria-label="Mensaje">
          <button type="submit" class="chat-cli-send" aria-label="Enviar">➤</button>
        </form>

        <!-- Done State -->
        <div class="chat-cli-done" id="chat-cli-done-box" style="display:none;">
          <h3>Pedido entregado</h3>
          <p>El chat con el repartidor ya no está disponible. Si algo salió mal con tu domicilio, cuéntanos y lo revisamos.</p>
          <div class="row">
            <button class="act-solid" onclick="openInvoice()">Ver factura</button>
          </div>
        </div>
      </div>
    </div>
  `;
}

function openClientChat(mode) {
  if (mode) clientChatMode = mode;
  initClientChat();

  const o = clientOrderData;
  const isDelivered = o.estado === "entregado";
  const pedidoMode = clientChatMode === "pedido";
  const showChat = !(pedidoMode && isDelivered);

  const whoBox = document.getElementById("chat-cli-who-box");
  const callBtn = document.getElementById("chat-cli-call-btn");
  const infoBar = document.getElementById("chat-cli-info-bar");
  const infoTxt = document.getElementById("chat-cli-info-txt");
  const msgsList = document.getElementById("chat-cli-msgs-list");
  const chipsBox = document.getElementById("chat-cli-chips-box");
  const formBox = document.getElementById("chat-cli-form");
  const doneBox = document.getElementById("chat-cli-done-box");

  if (pedidoMode) {
    const initials = (o.repartidor.nombre || "R").split(" ").map(w => w[0]).join("").slice(0, 2);
    const photo = o.repartidor.foto;
    whoBox.innerHTML = `
      <span class="chat-cli-av">${photo ? `<img src="${photo}" alt="">` : initials}</span>
      <div>
        <b>${escapeHtml(o.repartidor.nombre)}</b>
        <small>Tu repartidor · Pedido #${o.id}</small>
      </div>
    `;
    callBtn.style.display = isDelivered ? "none" : "grid";
    infoBar.style.display = showChat ? "flex" : "none";
    infoTxt.textContent = "Tu repartidor va en camino";
  } else {
    whoBox.innerHTML = `
      <span class="chat-cli-av">AY</span>
      <div>
        <b>Ayuda y Soporte</b>
        <small>Equipo Shizen</small>
      </div>
    `;
    callBtn.style.display = "none";
    infoBar.style.display = "flex";
    infoTxt.textContent = "Cuéntanos qué pasó con tu pedido";
  }

  if (showChat) {
    doneBox.style.display = "none";
    msgsList.style.display = "flex";
    chipsBox.style.display = pedidoMode ? "flex" : "none";
    formBox.style.display = "flex";

    if (chipsBox && pedidoMode) {
      chipsBox.innerHTML = quickClienteChips
        .map(c => `<button type="button" class="chat-cli-chip" onclick="sendClientChip('${c}')">${c}</button>`)
        .join("");
    }
    renderClientMessages();
  } else {
    doneBox.style.display = "flex";
    msgsList.style.display = "none";
    chipsBox.style.display = "none";
    formBox.style.display = "none";
    infoBar.style.display = "none";
  }

  const overlay = document.getElementById("chat-cli-overlay");
  if (overlay) overlay.classList.add("is-open");
}

function closeClientChat() {
  const overlay = document.getElementById("chat-cli-overlay");
  if (overlay) overlay.classList.remove("is-open");
}

function renderClientMessages() {
  const list = document.getElementById("chat-cli-msgs-list");
  if (!list) return;

  const key = clientChatMode === "pedido" ? "repartidor" : "soporte";
  const msgs = _getCliMsgs(key);

  list.innerHTML = msgs.map(m => {
    if (m.from === "sistema") {
      return `<div class="chat-cli-sys">${escapeHtml(m.text)}</div>`;
    }
    const isMe = m.from === "cliente";
    return `
      <div class="chat-cli-b ${isMe ? 'me' : ''}">
        ${escapeHtml(m.text)}
        <small>${m.from === 'admin' ? 'Equipo Shizen · ' : ''}${m.t || ''}</small>
      </div>
    `;
  }).join("");

  list.scrollTop = list.scrollHeight;
}

function handleClientSend(e) {
  if (e) e.preventDefault();
  const input = document.getElementById("chat-cli-input");
  if (!input) return;
  const txt = input.value.trim();
  if (!txt) return;
  input.value = "";
  sendClientMessage(txt);
}

function sendClientChip(text) {
  sendClientMessage(text);
}

function sendClientMessage(text) {
  const key = clientChatMode === "pedido" ? "repartidor" : "soporte";
  const msgs = _getCliMsgs(key);
  const time = new Date().toLocaleTimeString("es-CO", { hour: "2-digit", minute: "2-digit" });
  msgs.push({ from: "cliente", text: text, t: time });
  _saveCliMsgs(key, msgs);
  renderClientMessages();

  if (clientChatMode === "ayuda") {
    setTimeout(() => {
      const msgsSup = _getCliMsgs("soporte");
      msgsSup.push({
        from: "admin",
        text: "Hola, soy del equipo Shizen. Ya estamos revisando tu caso y te escribimos por aquí.",
        t: new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' })
      });
      _saveCliMsgs("soporte", msgsSup);
      renderClientMessages();
    }, 1200);
  }
}

function callCourier() {
  alert("Iniciando llamada al repartidor...");
}

function openInvoice() {
  alert("Abriendo detalle / factura del pedido #" + clientOrderData.id + "...");
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

document.addEventListener("DOMContentLoaded", () => {
  initClientChat();
});