<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('SHIZEN_CLIENTE_SESSION');
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$logueado = !empty($_SESSION['id_usuario']);
$nombreUsuario = htmlspecialchars((string)($_SESSION['usuario_nombre'] ?? 'Mi cuenta'), ENT_QUOTES, 'UTF-8');
$correoUsuario = htmlspecialchars((string)($_SESSION['usuario_email'] ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
$avatarFiles = glob(__DIR__ . '/../assets/Perfil/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [];
$avatarDefault = $avatarFiles ? 'assets/Perfil/' . basename($avatarFiles[0]) : '';
$avatarUsuario = (string)($_SESSION['usuario_avatar'] ?? $avatarDefault);

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$scriptDirectory = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
$appRootPath = preg_replace('~/(?:forms|php)$~', '', $scriptDirectory);
$appRootPath = rtrim((string)$appRootPath, '/');
?>
<!-- Barra superior original (Logo y Buscador centrados y alineados) -->
<nav class="shizen-nav">
  <div class="nav-inner">
    <a class="nav-logo" href="index.php" aria-label="Shizen, inicio">
      <img src="assets/logo.png" alt="Shizen" />
    </a>

    <form class="nav-search" method="get" action="php/buscar.php" role="search">
      <label class="sr-only" for="navSearch">Buscar en Shizen</label>
      <button type="submit" aria-label="Buscar">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </button>
      <input id="navSearch" name="q" type="search" placeholder="¿Qué quieres comer?" value="<?= htmlspecialchars((string)($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    </form>

    <div class="nav-right-spacer" aria-hidden="true"></div>
  </div>
  <div class="nav-underline"></div>
</nav>

<!-- Definición de íconos SVG reutilizables para la barra de navegación -->
<svg width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true">
  <symbol id="leaf" viewBox="0 0 24 24"><path d="M5 19c0-8 5-13 14-14 0 9-5 14-13 14zM5 19l8-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="home" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7v9H4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="find" viewBox="0 0 24 24"><path d="M11 18a7 7 0 100-14 7 7 0 000 14zM16 16l4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="rec" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="cart" viewBox="0 0 24 24"><path d="M3 4h2l2 11h11l2-8H6M9 20h.01M17 20h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="bell" viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 1112 0v5l2 2H4zM10 21h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="cat" viewBox="0 0 24 24"><path d="M5 4l4 3h6l4-3v8a7 7 0 01-14 0zM9.5 12h.01M14.5 12h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="out" viewBox="0 0 24 24"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

<div class="shizen-nav-container" id="shizenNavContainer">
  <!-- Píldora flotante (Opción 1) -->
  <nav class="pill" aria-label="Navegación principal">
    <!-- Inicio -->
    <a href="index.php" class="it" aria-label="Inicio" <?= in_array($currentScript, ['index.php', '']) ? 'aria-current="true"' : '' ?>>
      <span class="ico"><svg class="ic"><use href="#home"/></svg></span>
      <span class="lb">Inicio</span>
    </a>

    <!-- Pedidos -->
    <?php if ($logueado): ?>
      <a href="php/pedidos.php" class="it" aria-label="Pedidos" <?= in_array($currentScript, ['pedidos.php', 'pedido.php']) ? 'aria-current="true"' : '' ?>>
        <span class="ico"><svg class="ic"><use href="#rec"/></svg></span>
        <span class="lb">Pedidos</span>
      </a>
    <?php else: ?>
      <a href="#login" onclick="openAccessModal('php/pedidos.php'); return false;" class="it" aria-label="Pedidos">
        <span class="ico"><svg class="ic"><use href="#rec"/></svg></span>
        <span class="lb">Pedidos</span>
      </a>
    <?php endif; ?>

    <!-- Carrito -->
    <button type="button" class="it" data-nav-cart onclick="openCart(event)" aria-label="Carrito">
      <span class="ico">
        <svg class="ic"><use href="#cart"/></svg>
        <b class="bd" id="cartCountMenu" style="display:none;">0</b>
      </span>
      <span class="lb">Carrito</span>
    </button>

    <!-- Notificaciones -->
    <?php if ($logueado): ?>
      <a href="php/notificaciones.php" class="it dsk" aria-label="Notificaciones" <?= ($currentScript === 'notificaciones.php') ? 'aria-current="true"' : '' ?>>
        <span class="ico">
          <svg class="ic"><use href="#bell"/></svg>
          <span class="nav-notification-dot" id="notifBadge" hidden></span>
        </span>
        <span class="lb">Notificaciones</span>
      </a>
    <?php else: ?>
      <a href="#login" onclick="openAccessModal('php/notificaciones.php'); return false;" class="it dsk" aria-label="Notificaciones">
        <span class="ico"><svg class="ic"><use href="#bell"/></svg></span>
        <span class="lb">Notificaciones</span>
      </a>
    <?php endif; ?>

    <!-- Perfil / Ingreso -->
    <button type="button" class="it" data-prof aria-label="<?= $logueado ? 'Perfil' : 'Ingreso' ?>" <?= ($currentScript === 'perfil.php') ? 'aria-current="true"' : '' ?>>
      <span class="ico">
        <span class="av">
          <?php if ($logueado && $avatarUsuario !== ''): ?>
            <img src="<?= htmlspecialchars($avatarUsuario, ENT_QUOTES, 'UTF-8') ?>" alt="Perfil">
          <?php else: ?>
            <svg class="ic"><use href="#cat"/></svg>
          <?php endif; ?>
        </span>
      </span>
      <span class="lb"><?= $logueado ? 'Perfil' : 'Ingreso' ?></span>
    </button>
  </nav>

  <!-- Menú desplegable del avatar/perfil -->
  <div class="menu" id="pillProfileMenu">
    <?php if ($logueado): ?>
      <div class="menu-user-header">
        <span class="menu-user-name"><?= $nombreUsuario ?></span>
        <?php if ($correoUsuario !== ''): ?><span class="menu-user-email"><?= $correoUsuario ?></span><?php endif; ?>
      </div>
      <a href="forms/perfil.php">
        <svg class="ic" style="width:18px;height:18px"><use href="#cat"/></svg>
        <span>Mi perfil</span>
      </a>
      <form class="nav-logout-form" action="auth/logout.php" method="post" style="margin:0;padding:0;">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
        <button type="submit" class="out">
          <svg class="ic" style="width:18px;height:18px"><use href="#out"/></svg>
          <span>Cerrar sesión</span>
        </button>
      </form>
    <?php else: ?>
      <button type="button" onclick="openAccessModal(); document.getElementById('shizenNavContainer')?.removeAttribute('data-open');">
        <svg class="ic" style="width:18px;height:18px"><use href="#cat"/></svg>
        <span>Iniciar sesión</span>
      </button>
      <a href="php/registro_usuario.php">
        <svg class="ic" style="width:18px;height:18px"><use href="#leaf"/></svg>
        <span>Crear cuenta</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<script>
  (function () {
    var container = document.getElementById('shizenNavContainer');
    if (!container) return;

    var profBtn = container.querySelector('[data-prof]');
    if (profBtn) {
      profBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        container.toggleAttribute('data-open');
      });
    }

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.menu')) {
        container.removeAttribute('data-open');
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        container.removeAttribute('data-open');
      }
    });

    // Control dinámico de estado activo para el carrito
    function initCartNavSync() {
      var cartModal = document.getElementById('cartModal');
      var pill = container.querySelector('.pill');
      var cartBtn = pill ? pill.querySelector('[data-nav-cart]') : null;
      if (!pill || !cartBtn) return;

      function updateCartNavState(isOpen) {
        if (isOpen) {
          var currentActive = pill.querySelector('.it[aria-current="true"]:not([data-nav-cart])');
          if (currentActive) {
            currentActive.setAttribute('data-was-active', 'true');
            currentActive.removeAttribute('aria-current');
          }
          cartBtn.setAttribute('aria-current', 'true');
        } else {
          cartBtn.removeAttribute('aria-current');
          var prevActive = pill.querySelector('.it[data-was-active="true"]');
          if (prevActive) {
            prevActive.setAttribute('aria-current', 'true');
            prevActive.removeAttribute('data-was-active');
          }
        }
      }

      if (cartModal && 'MutationObserver' in window) {
        var observer = new MutationObserver(function (mutations) {
          mutations.forEach(function (mutation) {
            if (mutation.attributeName === 'class' || mutation.attributeName === 'aria-hidden') {
              var isOpen = cartModal.classList.contains('open') && cartModal.getAttribute('aria-hidden') !== 'true';
              updateCartNavState(isOpen);
            }
          });
        });
        observer.observe(cartModal, { attributes: true, attributeFilter: ['class', 'aria-hidden'] });
      }

      cartBtn.addEventListener('click', function () {
        updateCartNavState(true);
      });
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initCartNavSync);
    } else {
      initCartNavSync();
    }
  })();
</script>
<?php if ($logueado): ?>
<script defer src="<?= htmlspecialchars($appRootPath, ENT_QUOTES, 'UTF-8') ?>/js/reportes.js?v=20261130-report-smiling-leaf-5"></script>
<?php endif; ?>
