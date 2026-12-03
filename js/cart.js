/* ── Carrito y Checkout ────────────────────────────────────────────── */
var cart = JSON.parse(
  localStorage.getItem("shizenCart") || "[]",
);
var activeCartBusinessId = null;
var selectedCheckoutBusinessId = null;

var UI_TEXT = {
  emptyCart: "Tu carrito está vacío.",
  decrease: "Disminuir cantidad",
  increase: "Aumentar cantidad",
};

function formatMoney(value) {
  return "$" + Number(value).toLocaleString("es-CO");
}

function saveCart() {
  localStorage.setItem("shizenCart", JSON.stringify(cart));
  updateCartCount();
  syncCartToDB();
}

function syncCartToDB() {
  var syncUrl =
    window.shizenSyncCartUrl || "php/sync_carrito.php";
  fetch(syncUrl, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(cart),
  }).catch(function (err) {
    console.warn("Cart DB sync error:", err);
  });
}

function loadCartFromDB() {
  var syncUrl =
    window.shizenSyncCartUrl || "php/sync_carrito.php";
  fetch(syncUrl)
    .then(function (res) {
      if (!res.ok)
        throw new Error(
          "Error cargando carrito (" + res.status + ")",
        );
      return res.json();
    })
    .then(function (data) {
      if (
        data &&
        data.logged_in &&
        Array.isArray(data.items)
      ) {
        cart = data.items
          .map(function (item) {
            var id = Number(item.id);
            var quantity = Number(item.quantity);
            var price = Number(item.price);
            if (
              !Number.isFinite(id) ||
              id <= 0 ||
              !Number.isFinite(quantity) ||
              quantity <= 0 ||
              !Number.isFinite(price) ||
              price < 0
            ) {
              return null;
            }
            return {
              id: id,
              businessId: Number(item.businessId) || 0,
              quantity: quantity,
              price: price,
              name: String(item.name || "Producto"),
              image: String(
                item.image || "assets/logo.png",
              ),
              restaurant: String(
                item.restaurant || "Restaurante Shizen",
              ),
              addedAt: Number(item.addedAt) || Date.now(),
            };
          })
          .filter(function (item) {
            return item !== null;
          });

        localStorage.setItem(
          "shizenCart",
          JSON.stringify(cart),
        );
        updateCartCount();
        renderCart();
      }
    })
    .catch(function (err) {
      console.warn("Cart DB load error:", err);
    });
}

function updateCartCount() {
  var total = cart.reduce(function (sum, item) {
    return sum + item.quantity;
  }, 0);
  ["cartCount", "cartCountMenu"].forEach(function (id) {
    var count = document.getElementById(id);
    if (count) count.textContent = total;
  });
}

function groupCartByRestaurant() {
  var groupsMap = {};
  cart.forEach(function (item) {
    var key = String(
      item.businessId || item.restaurant || "general",
    );
    if (!groupsMap[key]) {
      groupsMap[key] = {
        businessId: item.businessId || 0,
        restaurantName:
          item.restaurant || "Restaurante Shizen",
        updatedAt: item.addedAt || 0,
        items: [],
      };
    }
    groupsMap[key].items.push(item);
    if ((item.addedAt || 0) > groupsMap[key].updatedAt) {
      groupsMap[key].updatedAt = item.addedAt || 0;
    }
  });

  var groupsArray = [];
  for (var k in groupsMap) {
    if (
      Object.prototype.hasOwnProperty.call(groupsMap, k)
    ) {
      groupsArray.push(groupsMap[k]);
    }
  }
  groupsArray.sort(function (a, b) {
    return b.updatedAt - a.updatedAt;
  });
  return groupsArray;
}

function showCartList() {
  activeCartBusinessId = null;
  selectedCheckoutBusinessId = null;
  renderCart();
}

function selectCartGroup(businessId) {
  activeCartBusinessId = businessId;
  selectedCheckoutBusinessId = businessId;
  renderCart();
}

function addToCart(product) {
  var busId = product.businessId || product.id_negocio || 0;
  var restName =
    product.restaurant ||
    (busId
      ? "Restaurante #" + busId
      : "Restaurante Shizen");
  var now = Date.now();

  var existing = cart.find(function (item) {
    return item.id === product.id;
  });
  if (existing) {
    existing.quantity += 1;
    existing.addedAt = now;
    if (!existing.businessId) existing.businessId = busId;
    if (!existing.restaurant)
      existing.restaurant = restName;
  } else {
    cart.push({
      id: product.id,
      name: product.name,
      price: product.price,
      restaurant: restName,
      businessId: busId,
      image: product.image || "assets/logo.png",
      quantity: 1,
      addedAt: now,
    });
  }
  saveCart();
  renderCart();

  if (typeof Swal !== "undefined") {
    Swal.fire({
      title: "¡Añadido!",
      text: "El producto se agregó a tu carrito.",
      icon: "success",
      showConfirmButton: false,
      timer: 1800,
      timerProgressBar: true
    });
  }
}

function renderCart() {
  var itemsContainer = document.getElementById("cartItems");
  var total = document.getElementById("cartTotal");
  var totalRow = document.getElementById("cartTotalRow");
  var checkout = document.getElementById("checkoutButton");
  if (!itemsContainer || !total) return;

  if (!cart.length) {
    activeCartBusinessId = null;
    itemsContainer.innerHTML =
      '<p class="cart-empty">' + UI_TEXT.emptyCart + "</p>";
    total.textContent = formatMoney(0);
    if (totalRow) totalRow.style.display = "none";
    if (checkout) {
      checkout.disabled = true;
      checkout.style.display = "none";
    }
    return;
  }

  var groups = groupCartByRestaurant();

  if (activeCartBusinessId !== null) {
    var targetGroup = groups.find(function (g) {
      return (
        String(g.businessId) ===
        String(activeCartBusinessId)
      );
    });

    if (!targetGroup) {
      activeCartBusinessId = null;
      renderCart();
      return;
    }

    var groupSubtotal = targetGroup.items.reduce(function (
      sum,
      item,
    ) {
      return sum + item.price * item.quantity;
    }, 0);

    var itemsHtml = targetGroup.items
      .map(function (item) {
        return (
          '<li class="row">' +
          '<div class="thumb">' +
          '<img src="' + (item.image || "assets/logo.png") + '" alt="' + item.name + '">' +
          '</div>' +
          '<div class="info"><p class="name">' + item.name + '</p>' +
          '<p class="unit">' + formatMoney(item.price) + ' / unidad</p></div>' +
          '<div class="ctrl">' +
          '<div class="stepper" role="group" aria-label="Cantidad de ' + item.name + '">' +
          '<button type="button" aria-label="' + UI_TEXT.decrease + '" onclick="changeCartQuantity(' + item.id + ',-1)"' +
          (item.quantity <= 1 ? ' disabled' : '') +
          '><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 12h12"/></svg></button>' +
          '<output>' + item.quantity + '</output>' +
          '<button type="button" aria-label="' + UI_TEXT.increase + '" onclick="changeCartQuantity(' + item.id + ',1)">' +
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 6v12M6 12h12"/></svg></button>' +
          '</div>' +
          '<div class="sub">' + formatMoney(item.price * item.quantity) + '</div>' +
          '</div>' +
          '</li>'
        );
      })
      .join("");

    itemsContainer.innerHTML =
      '<button type="button" class="back" onclick="showCartList()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>Volver a mis carritos</button>' +
      '<section class="cart-detail" data-business-id="' +
      targetGroup.businessId +
      '">' +
      '<div class="cart-head">' +
      '<h2>' + targetGroup.restaurantName + '</h2>' +
      '<div class="cart-head-actions"><button type="button" class="btn-cart-clear" aria-label="Vaciar" onclick="clearBusinessCart(' +
      targetGroup.businessId +
      ')"><svg viewBox="0 0 448 512" class="svgIcon" aria-hidden="true"><path d="M135.2 17.7L128 32H32C14.3 32 0 46.3 0 64S14.3 96 32 96H416c17.7 0 32-14.3 32-32s-14.3-32-32-32H320l-7.2-14.3C307.4 6.8 296.3 0 284.2 0H163.8c-12.1 0-23.2 6.8-28.6 17.7zM416 128H32L53.2 467c1.6 25.3 22.6 45 47.9 45H346.9c25.3 0 46.3-19.7 47.9-45L416 128z"></path></svg><span class="btn-cart-clear-label">Vaciar</span></button></div>' +
      '</div>' +
      '<ul class="cart-detail-list">' +
      itemsHtml +
      '</ul>' +
      '</section>';

    total.textContent = formatMoney(groupSubtotal);
    if (totalRow) totalRow.style.display = "";
    if (checkout) {
      checkout.disabled = false;
      checkout.style.display = "";
    }
    return;
  }

  itemsContainer.innerHTML = groups
    .map(function (group, gIdx) {
      var isNewestGroup = gIdx === 0 && groups.length > 1;
      var groupSubtotal = group.items.reduce(function (
        sum,
        item,
      ) {
        return sum + item.price * item.quantity;
      }, 0);
      var totalItemsCount = group.items.reduce(function (
        sum,
        item,
      ) {
        return sum + item.quantity;
      }, 0);
      var cartNumber = groups.length - gIdx;

      return (
        '<div class="cart" role="button" tabindex="0" onclick="selectCartGroup(' +
        group.businessId +
        ')">' +
        '<div class="top">' +
        '<h2>' +
        group.restaurantName +
        '</h2>' +
        '<span class="price">' +
        formatMoney(groupSubtotal) +
        '</span>' +
        '</div>' +
        '<p class="items">Carrito #' +
        cartNumber +
        ' · ' +
        totalItemsCount +
        ' plato(s)</p>' +
        '<div class="meta">' +
        (isNewestGroup ? '<span class="badge">Más reciente</span>' : "") +
        '<span class="action">Ver platos y pagar &rsaquo;</span>' +
        '</div>' +
        '</div>'
      );
    })
    .join("");

  if (totalRow) totalRow.style.display = "none";
  if (checkout) {
    checkout.disabled = true;
    checkout.style.display = "none";
  }
}

function clearBusinessCart(businessId) {
  cart = cart.filter(function (item) {
    return (
      String(item.businessId || 0) !== String(businessId)
    );
  });
  activeCartBusinessId = null;
  saveCart();
  renderCart();
}

function changeCartQuantity(id, delta) {
  var item = cart.find(function (entry) {
    return entry.id === id;
  });
  if (!item) return;
  item.quantity += delta;
  item.addedAt = Date.now();
  if (item.quantity <= 0) {
    cart = cart.filter(function (entry) {
      return entry.id !== id;
    });
  }
  saveCart();
  renderCart();
}

function openCart(event) {
  if (event) {
    event.preventDefault();
    event.stopPropagation();
  }
  [
    "loginModal",
    "profileModal",
    "notificationModal",
    "checkoutModal",
    "ratingModal",
  ].forEach(function (id) {
    var overlay = document.getElementById(id);
    if (overlay) overlay.classList.remove("open");
  });
  var modal = document.getElementById("cartModal");
  if (modal) {
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
  }
  renderCart();
}

function closeCart() {
  var modal = document.getElementById("cartModal");
  if (modal) {
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
  }
}

function handleCartOverlayClick(event) {
  if (event.target === document.getElementById("cartModal"))
    closeCart();
}

function openCheckout() {
  if (!cart.length) return;
  if (!window.shizenUser) {
    openAccessModal("index.php");
    return;
  }
  closeCart();
  var checkoutModal =
    document.getElementById("checkoutModal");
  if (checkoutModal) checkoutModal.classList.add("open");
}

function closeCheckout() {
  var checkoutModal =
    document.getElementById("checkoutModal");
  if (checkoutModal) checkoutModal.classList.remove("open");
}

function handleCheckoutOverlayClick(event) {
  if (
    event.target ===
    document.getElementById("checkoutModal")
  )
    closeCheckout();
}

function prepareCheckout(event) {
  if (!cart.length) {
    if (event) event.preventDefault();
    return;
  }
  var checkoutList = cart;
  if (selectedCheckoutBusinessId) {
    checkoutList = cart.filter(function (item) {
      return (
        String(item.businessId || 0) ===
        String(selectedCheckoutBusinessId)
      );
    });
  }
  if (!checkoutList.length) checkoutList = cart;

  var checkoutInput =
    document.getElementById("checkoutItems");
  if (checkoutInput) {
    checkoutInput.value = JSON.stringify(
      checkoutList.map(function (item) {
        return { id: item.id, quantity: item.quantity };
      }),
    );
  }
}

