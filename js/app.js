/* ── Inicialización ────────────────────────────────────────────────── */
function initializeApp() {
  updateCartCount();
  loadCartFromDB();
  iniciarNotificacionesEnVivo();
  initializeRatingStars();
  if (window.loginError || window.location.hash === "#login") {
    var redirectInput = document.getElementById("loginModalRedirect");
    openLoginModal(redirectInput ? redirectInput.value : "index.php");
  }
}

Promise.resolve(window.shizenLayoutReady).then(
  initializeApp,
);

