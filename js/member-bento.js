/* ── MEMBER BENTO COMPONENT ─────────────────────────────────────────────── */

window.CATEGORIES = window.CATEGORIES || [];

var memberBentoFeedIndex = 0;
var memberBentoTimer = null;
var memberBentoSwapTimer = null;
var MEMBER_BENTO_FEEDS = window.MEMBER_BENTO_FEEDS || [];

/**
 * Busca un producto por nombre dentro de CATEGORIES.
 */
function findMemberBentoItem(name) {
  var match = null;

  (window.CATEGORIES || []).some(function (category) {
    if (!category || !category.items) return false;
    var item = category.items.find(function (entry) {
      return entry.name === name;
    });

    if (!item) return false;

    match = item;
    return true;
  });

  return match;
}

/**
 * Modal para visualizar y comprar productos del Bento
 */
function openProductModal(item, hasPromo) {
  if (!item) return;
  var modal = document.getElementById("productModal");
  if (!modal) {
    if (typeof addToCart === "function") {
      addToCart({
        id: item.id || Date.now(),
        name: item.name,
        price: item.price || 0,
        restaurant: item.restaurant || "Shizen",
        businessId: item.businessId || 1,
        image: item.img || item.image || "assets/logo.png"
      });
    }
    return;
  }

  var img = document.getElementById("productModalImg");
  var title = document.getElementById("productModalTitle");
  var rest = document.getElementById("productModalRest");
  var desc = document.getElementById("productModalDesc");
  var rating = document.getElementById("productModalRating");
  var time = document.getElementById("productModalTime");
  var note = document.getElementById("productModalNote");
  var price = document.getElementById("productModalPrice");
  var favBtn = document.getElementById("productModalFav");
  var addBtn = document.getElementById("productModalAddBtn");
  var addLbl = document.getElementById("productModalAddLbl");

  var itemImg = item.img || item.image || "assets/logo.png";
  if (img) {
    img.src = itemImg;
    img.alt = item.name || "Plato";
  }
  if (title) title.textContent = item.name || "";
  if (rest) {
    rest.textContent = "\uD83C\uDFEA " + (item.restaurant || "Shizen") + " \u203A";
    rest.href = item.businessId ? "php/negocio.php?id=" + item.businessId : "javascript:void(0)";
  }
  if (desc) {
    desc.textContent = item.description || "Deliciosa opci\u00f3n 100% plant-based elaborada con ingredientes frescos y conscientes.";
  }
  if (rating) rating.textContent = "\u2B50 " + (item.rating || "4.8");
  if (time) time.textContent = "\uD83D\uDD52 " + (item.time || "25\u201335 min");
  if (note) note.value = "";

  if (price) {
    if (hasPromo && item.originalPrice) {
      price.innerHTML = formatMoney(item.price || 0) + ' <small style="text-decoration:line-through;color:#9ca3af;font-weight:500;font-size:0.7em;margin-left:6px;">' + formatMoney(item.originalPrice) + "</small>";
    } else {
      price.textContent = formatMoney(item.price || 0);
    }
  }

  if (favBtn) {
    favBtn.classList.remove("on");
    favBtn.setAttribute("aria-pressed", "false");
    favBtn.onclick = function () {
      favBtn.classList.toggle("on");
      favBtn.setAttribute("aria-pressed", favBtn.classList.contains("on") ? "true" : "false");
    };
  }

  if (addBtn) {
    addBtn.classList.remove("done");
    if (addLbl) addLbl.textContent = "A\u00f1adir al carrito";
    addBtn.onclick = function () {
      if (typeof addToCart === "function") {
        addToCart({
          id: item.id || Date.now(),
          name: item.name,
          price: item.price || 0,
          restaurant: item.restaurant || "Shizen",
          businessId: item.businessId || 1,
          image: itemImg,
          note: note ? note.value.trim() : ""
        });
      }
      addBtn.classList.add("done");
      if (addLbl) addLbl.textContent = "\u2713 A\u00f1adido";
      setTimeout(function () {
        closeProductModal();
        addBtn.classList.remove("done");
        if (addLbl) addLbl.textContent = "A\u00f1adir al carrito";
      }, 700);
    };
  }

  modal.classList.add("on");
  modal.setAttribute("aria-hidden", "false");
}

function closeProductModal() {
  var modal = document.getElementById("productModal");
  if (modal) {
    modal.classList.remove("on");
    modal.setAttribute("aria-hidden", "true");
  }
}

function handleProductOverlayClick(e) {
  if (e.target === document.getElementById("productModal")) {
    closeProductModal();
  }
}

/**
 * Actualiza una de las cuatro tarjetas.
 */
function updateMemberBentoCard(slot, config) {
  var card = document.getElementById("memberBento" + slot);
  var item = findMemberBentoItem(config.name);

  if (!card || !item) return;

  var rankEl = document.getElementById("memberBento" + slot + "Rank");
  if (rankEl) rankEl.textContent = config.rank;

  var labelEl = document.getElementById("memberBento" + slot + "Label");
  if (labelEl) labelEl.textContent = config.label;

  var nameEl = document.getElementById("memberBento" + slot + "Name");
  if (nameEl) nameEl.textContent = item.name;

  var metaEl = document.getElementById("memberBento" + slot + "Meta");
  if (metaEl) {
    metaEl.textContent =
      item.restaurant +
      " · " +
      item.rating +
      " · " +
      item.time;
  }

  card.style.backgroundImage = "url('" + item.img + "')";

  card.onclick = function () {
    openProductModal(item, !!item.originalPrice);
  };

  card.setAttribute("aria-label", "Ver " + item.name);
}

/**
 * Renderiza una vista completa del bento.
 */
function renderMemberBentoFeed(index, immediate) {
  var feeds = window.MEMBER_BENTO_FEEDS || MEMBER_BENTO_FEEDS;
  var feed = feeds[index];
  var grid = document.getElementById("memberBentoGrid");

  if (!feed || !grid) return;

  memberBentoFeedIndex = index;

  document
    .querySelectorAll("[data-bento-feed]")
    .forEach(function (button) {
      var active =
        parseInt(button.dataset.bentoFeed, 10) === index;

      button.classList.toggle("active", active);

      button.setAttribute(
        "aria-selected",
        active ? "true" : "false"
      );
    });

  clearTimeout(memberBentoSwapTimer);

  if (!immediate) {
    grid.classList.add("is-updating");
  }

  memberBentoSwapTimer = setTimeout(
    function () {
      var slots = [
        "Primary",
        "Second",
        "Third",
        "Fourth",
      ];

      slots.forEach(function (slot, itemIndex) {
        if (feed.items[itemIndex]) {
          updateMemberBentoCard(
            slot,
            feed.items[itemIndex]
          );
        }
      });

      var valEl = document.getElementById("memberBentoInsightValue");
      if (valEl) valEl.textContent = feed.insight.value;

      var lblEl = document.getElementById("memberBentoInsightLabel");
      if (lblEl) lblEl.textContent = feed.insight.label;

      var titEl = document.getElementById("memberBentoInsightTitle");
      if (titEl) titEl.textContent = feed.insight.title;

      var txtEl = document.getElementById("memberBentoInsightText");
      if (txtEl) txtEl.textContent = feed.insight.text;

      grid.classList.remove("is-updating");
    },
    immediate ? 0 : 180
  );

  restartMemberBentoProgress();
}

/**
 * Cambia de vista desde los tabs.
 */
function selectMemberBentoFeed(index, manual) {
  renderMemberBentoFeed(index, false);

  if (manual) {
    startMemberBentoRotation();
  }
}

/**
 * Reinicia la barra visual de ocho segundos.
 */
function restartMemberBentoProgress() {
  var progress = document.getElementById(
    "memberBentoProgress"
  );

  if (!progress) return;

  progress.classList.remove("running");

  // Fuerza el reinicio de la animación CSS.
  void progress.offsetWidth;

  progress.classList.add("running");
}

/**
 * Inicia la rotación automática.
 */
function startMemberBentoRotation() {
  stopMemberBentoRotation();
  restartMemberBentoProgress();

  if (
    window.matchMedia &&
    window.matchMedia(
      "(prefers-reduced-motion: reduce)"
    ).matches
  ) {
    return;
  }

  memberBentoTimer = setInterval(function () {
    var nextIndex =
      (memberBentoFeedIndex + 1) %
      MEMBER_BENTO_FEEDS.length;

    selectMemberBentoFeed(nextIndex, false);
  }, 8000);
}

/**
 * Detiene la rotación automática.
 */
function stopMemberBentoRotation() {
  if (memberBentoTimer) {
    clearInterval(memberBentoTimer);
  }

  memberBentoTimer = null;
}

/**
 * Muestra u oculta el componente según la sesión.
 */
function updateHomeMemberContent(isLoggedIn) {
  var joinSection = document.getElementById("joinSection") || document.getElementById("registro");
  var memberBento = document.getElementById("memberBento");

  if (joinSection) {
    joinSection.classList.toggle(
      "hidden",
      isLoggedIn
    );
  }

  if (memberBento) {
    memberBento.classList.toggle(
      "hidden",
      !isLoggedIn
    );
  }

  if (isLoggedIn) {
    renderMemberBentoFeed(
      memberBentoFeedIndex,
      true
    );

    startMemberBentoRotation();
  } else {
    stopMemberBentoRotation();
  }
}

// Auto-inicializar cuando se cargue la página
document.addEventListener("DOMContentLoaded", function () {
  if (document.getElementById("memberBento")) {
    var loggedIn = typeof window.shizenUserLoggedIn !== "undefined"
      ? window.shizenUserLoggedIn
      : false;
    updateHomeMemberContent(loggedIn);
  }
});