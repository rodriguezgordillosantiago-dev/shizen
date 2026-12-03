/* ── UI Helpers (Password Toggle, Menu Móvil, Estrellas) ────────── */
function togglePassword(button) {
  var input = button.parentElement.querySelector("input");
  if (!input) return;
  var showPassword = input.type === "password";
  input.type = showPassword ? "text" : "password";
  button.classList.toggle("is-visible", showPassword);
  button.setAttribute(
    "aria-label",
    showPassword
      ? "Ocultar contraseña"
      : "Mostrar contraseña",
  );
  button.setAttribute(
    "title",
    showPassword
      ? "Ocultar contraseña"
      : "Mostrar contraseña",
  );
}

function toggleMobileMenu() {
  var menu = document.getElementById("mobileMenu");
  if (!menu) return;
  menu.classList.toggle("open");
  var btn = document.getElementById("hamburgerBtn");
  if (btn)
    btn.innerHTML = menu.classList.contains("open")
      ? "&#10005;"
      : "&#9776;";
}

function initializeRatingStars() {
  document
    .querySelectorAll(".rating-stars")
    .forEach(function (group) {
      var stars = Array.from(
        group.querySelectorAll(".rating-star"),
      );
      stars.forEach(function (star) {
        star
          .querySelector("input")
          .addEventListener("change", function () {
            var selected = Number(this.value);
            stars.forEach(function (entry) {
              entry.classList.toggle(
                "is-selected",
                Number(
                  entry.querySelector("input").value,
                ) <= selected,
              );
            });
          });
      });
    });
}

