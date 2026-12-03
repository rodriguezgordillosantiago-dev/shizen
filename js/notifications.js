/* ── Notificaciones de Pedidos en Vivo ────────────────────────────── */
function consultarNotificacionesEnVivo() {
  if (!window.shizenUser) return;
  var notifUrl =
    window.shizenNotifUrl ||
    "php/notificaciones.php?json=1";
  fetch(notifUrl, {
    headers: { Accept: "application/json" },
  })
    .then(function (res) {
      if (!res.ok) return null;
      return res.json();
    })
    .then(function (data) {
      if (data && data.success) {
        actualizarBadgeNotificaciones(
          data.unread_count || 0,
        );
      }
    })
    .catch(function (err) {
      console.warn(
        "Error consultando notificaciones en vivo:",
        err,
      );
    });
}

function actualizarBadgeNotificaciones(unreadCount) {
  var badge = document.getElementById("notifBadge");
  if (badge) {
    badge.hidden = unreadCount <= 0;
  }
}

function iniciarNotificacionesEnVivo() {
  if (window.shizenUser) {
    consultarNotificacionesEnVivo();
    setInterval(consultarNotificacionesEnVivo, 8000);
  }
}

function openNotificationModal() {
  var modal = document.getElementById("notificationModal");
  if (modal) modal.classList.add("open");
}

function closeNotificationModal() {
  var modal = document.getElementById("notificationModal");
  if (modal) modal.classList.remove("open");
}

function handleNotificationOverlayClick(event) {
  if (event.target.id === "notificationModal")
    closeNotificationModal();
}

