/* ── Modales de Usuario, Perfil y Accesos ────────────────────────── */
function openProfileModal() {
  var modal = document.getElementById("profileModal");
  if (!modal) return;
  ["loginModal", "notificationModal", "cartModal", "checkoutModal", "ratingModal"].forEach(function (id) {
    var other = document.getElementById(id);
    if (other) other.classList.remove("open");
  });
  modal.classList.add("open");
  modal.setAttribute("aria-hidden", "false");
}

function closeProfileModal() {
  var modal = document.getElementById("profileModal");
  if (modal) {
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
  }
}

function handleProfileOverlayClick(event) {
  if (event.target === document.getElementById("profileModal")) closeProfileModal();
}

function enableProfileEditing() {
  document.querySelectorAll("#profileModal .profile-field").forEach(function (field) {
    field.readOnly = false;
  });
  var editButton = document.getElementById("profileEditButton");
  var saveButton = document.getElementById("profileSaveButton");
  if (editButton) editButton.hidden = true;
  if (saveButton) saveButton.hidden = false;
}
var loginModalOpen = false;
function openLoginModal(redirectTo) {
  var modal = document.getElementById("loginModal");
  if (!modal) return;
  var redirectInput = document.getElementById("loginModalRedirect");
  if (redirectInput) redirectInput.value = redirectTo || "index.php";
  modal.classList.add("open");
  var ingresoButton = document.getElementById("ingresoBtn");
  if (ingresoButton) ingresoButton.classList.add("active");
  loginModalOpen = true;
}
function closeLoginModal() {
  var modal = document.getElementById("loginModal");
  if (modal) modal.classList.remove("open");
  var ingresoButton = document.getElementById("ingresoBtn");
  if (ingresoButton) ingresoButton.classList.remove("active");
  loginModalOpen = false;
}
function toggleLoginModal() {
  if (loginModalOpen) closeLoginModal();
  else openLoginModal();
}
function handleLoginOverlayClick(e) {
  if (e.target === document.getElementById("loginModal")) closeLoginModal();
}

function openAccessModal(redirectTo) {
  openLoginModal(redirectTo);
}

function goToRegistration() {
  closeLoginModal();
  var registrationSection =
    document.getElementById("registro");
  if (!registrationSection) {
    window.location.assign("index.php#registro");
    return;
  }
  registrationSection.scrollIntoView({
    behavior: "smooth",
    block: "start",
  });
}

