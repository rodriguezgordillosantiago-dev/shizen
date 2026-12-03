<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <base href="../">
  <title>Pedido #<?= (int)$order['id_pedido'] ?> | Shizen</title>
  <link rel="stylesheet" href="css/styles.css?v=20261130-central-report">
  <link rel="stylesheet" href="css/nav.css?v=20260930-ingreso-icon-1">
  <link rel="stylesheet" href="css/modals.css?v=20261003-rating-fix-1">
  <link rel="stylesheet" href="css/orders.css?v=pedido-v2-1">
  <link rel="stylesheet" href="css/order-cancel.css">
  <link rel="stylesheet" href="css/chat.css?v=20261125">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="pedido-v2-body">
<svg class="pedido-v2-icons" aria-hidden="true" focusable="false">
  <symbol id="pedido-map-pin" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></symbol>
  <symbol id="pedido-navigation" viewBox="0 0 24 24"><polygon points="3 11 22 2 13 21 11 13 3 11"/></symbol>
  <symbol id="pedido-user" viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
  <symbol id="pedido-star" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></symbol>
  <symbol id="pedido-message" viewBox="0 0 24 24"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></symbol>
  <symbol id="pedido-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></symbol>
  <symbol id="pedido-check" viewBox="0 0 24 24"><path d="m20 6-11 11-5-5"/></symbol>
  <symbol id="pedido-chef" viewBox="0 0 24 24"><path d="M17 21a1 1 0 0 0 1-1v-5.35c0-.457.316-.844.727-1.041a4 4 0 0 0-2.134-7.589 5 5 0 0 0-9.186 0 4 4 0 0 0-2.134 7.588c.411.198.727.585.727 1.041V20a1 1 0 0 0 1 1Z"/><path d="M6 17h12"/></symbol>
  <symbol id="pedido-package" viewBox="0 0 24 24"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></symbol>
  <symbol id="pedido-truck" viewBox="0 0 24 24"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></symbol>
  <symbol id="pedido-house" viewBox="0 0 24 24"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></symbol>
  <symbol id="pedido-shield" viewBox="0 0 24 24"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></symbol>
  <symbol id="pedido-flag" viewBox="0 0 24 24"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22V15"/></symbol>
  <symbol id="pedido-chevron" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
  <symbol id="pedido-x" viewBox="0 0 24 24"><path d="m18 6-12 12M6 6l12 12"/></symbol>
  <symbol id="pedido-store" viewBox="0 0 24 24"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2 2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"/></symbol>
  <symbol id="pedido-send" viewBox="0 0 24 24"><path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m21.854 2.147-10.94 10.939"/></symbol>
  <symbol id="pedido-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
</svg>

<?php include __DIR__ . '/navegacion.php'; ?>

<main class="pedido-v2-wrap">
  <?php $volverHref = 'php/pedidos.php'; $volverLabel = 'Volver a mis pedidos'; include __DIR__ . '/boton_volver.php'; ?>

  <header class="pedido-v2-header">
    <div>
      <h1>Pedido #<?= (int)$order['id_pedido'] ?></h1>
      <p class="pedido-v2-sub"><svg class="pedido-v2-icon"><use href="#pedido-map-pin"/></svg><?= htmlspecialchars((string)$order['direccion_entrega'], ENT_QUOTES, 'UTF-8') ?></p>
      <p class="pedido-v2-sub pedido-v2-description"><?= htmlspecialchars((string)($order['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <span class="pedido-v2-pill <?= $orderStatusClass ?>"><?= htmlspecialchars($orderStatusLabel, ENT_QUOTES, 'UTF-8') ?></span>
  </header>

  <section class="pedido-v2-card pedido-v2-delivery">
    <div class="pedido-v2-map">
      <span class="pedido-v2-map-tag"><svg class="pedido-v2-icon"><use href="#pedido-navigation"/></svg>Destino de entrega</span>
      <span class="pedido-v2-pin pedido-v2-pin-start"><svg class="pedido-v2-icon"><use href="#pedido-truck"/></svg></span>
      <span class="pedido-v2-pin pedido-v2-pin-end"><svg class="pedido-v2-icon"><use href="#pedido-house"/></svg></span>
    </div>
    <div class="pedido-v2-courier">
      <div class="pedido-v2-avatar">
        <?php if ($hasCourier && $courierPhoto !== 'assets/logo-repartidor.png'): ?>
          <img src="<?= htmlspecialchars($courierPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="Foto de <?= htmlspecialchars($courierName, ENT_QUOTES, 'UTF-8') ?>" onerror="this.replaceWith(Object.assign(document.createElement('span'), {innerHTML: '<svg class=&quot;pedido-v2-icon&quot;><use href=&quot;#pedido-user&quot;></use></svg>'}))">
        <?php else: ?>
          <svg class="pedido-v2-icon"><use href="#pedido-user"/></svg>
        <?php endif; ?>
      </div>
      <div class="pedido-v2-courier-info">
        <small>Tu repartidor</small>
        <b><?= htmlspecialchars($hasCourier ? $courierName : 'Buscando repartidor', ENT_QUOTES, 'UTF-8') ?></b>
        <?php if ($hasCourier): ?>
          <span class="pedido-v2-rating" aria-label="Calificación 5 de 5"><svg class="pedido-v2-icon"><use href="#pedido-star"/></svg>5.0</span>
        <?php else: ?>
          <span class="pedido-v2-rating">Aún no asignado</span>
        <?php endif; ?>
      </div>
      <?php if ($hasCourier && !$isDelivered): ?>
        <button type="button" class="pedido-v2-chat" aria-label="Chat con tu repartidor" onclick="openClientChat('pedido')"><svg class="pedido-v2-icon"><use href="#pedido-message"/></svg></button>
      <?php elseif ($isDelivered): ?>
        <button type="button" class="pedido-v2-chat" aria-label="Ayuda con este pedido" onclick="openClientChat('ayuda')"><svg class="pedido-v2-icon"><use href="#pedido-message"/></svg></button>
      <?php endif; ?>
    </div>
    <div class="pedido-v2-notice"><svg class="pedido-v2-icon"><use href="#pedido-info"/></svg><?= htmlspecialchars($courierNotice, ENT_QUOTES, 'UTF-8') ?></div>
  </section>

  <section class="pedido-v2-card pedido-v2-track">
    <div class="pedido-v2-track-heading">
      <h2>Rastreo del pedido</h2>
    </div>
    <?php if ($isCancelled): ?>
      <p class="pedido-v2-cancelled"><svg class="pedido-v2-icon"><use href="#pedido-info"/></svg>Este pedido fue cancelado y no se realizará la entrega.</p>
    <?php else: ?>
      <?php
      $trackingItems = [
          ['label' => 'Realizado', 'icon' => 'pedido-check'],
          ['label' => 'En preparación', 'icon' => 'pedido-chef'],
          ['label' => 'Recogido', 'icon' => 'pedido-package'],
          ['label' => 'En camino', 'icon' => 'pedido-truck'],
          ['label' => 'Entregado', 'icon' => 'pedido-house'],
      ];
      ?>
      <ol class="pedido-v2-steps" style="--pedido-v2-progress: <?= (int)(($trackingStep - 1) * 20) ?>%">
        <?php foreach ($trackingItems as $index => $step):
          $stepNumber = $index + 1;
          $stepClass = $stepNumber < $trackingStep ? 'is-done' : ($stepNumber === $trackingStep ? 'is-current' : '');
        ?>
          <li class="<?= $stepClass ?>">
            <span class="pedido-v2-dot"><svg class="pedido-v2-icon"><use href="#<?= htmlspecialchars($step['icon'], ENT_QUOTES, 'UTF-8') ?>"/></svg></span>
            <span><?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </section>

  <?php if (!$isCancelled): ?>
    <section class="pedido-v2-card pedido-v2-code">
      <h2>Tu código de entrega</h2>
      <?php if ($code !== null && $code !== ''): ?>
        <div class="pedido-v2-digits" aria-label="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>">
          <?php foreach (str_split((string)$code) as $digit): ?>
            <span><?= htmlspecialchars($digit, ENT_QUOTES, 'UTF-8') ?></span>
          <?php endforeach; ?>
        </div>
        <p><svg class="pedido-v2-icon"><use href="#pedido-shield"/></svg>Díctalo solo cuando el repartidor llegue.</p>
      <?php else: ?>
        <p><svg class="pedido-v2-icon"><use href="#pedido-clock"/></svg>El código aparecerá cuando la entrega esté asignada.</p>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if ($isCancelled): ?>
    <p class="order-cancel-error">El pedido está cancelado. No se realizará la entrega.</p>
  <?php elseif ($canCancelOrder): ?>
    <div class="pedido-v2-actions">
      <form class="order-cancel-form pedido-v2-cancel-form" method="post" action="php/cancelar_pedido.php" onsubmit="return confirm('¿Seguro que quieres cancelar este pedido? Esta acción no se puede deshacer.');">
        <input type="hidden" name="id_pedido" value="<?= (int)$order['id_pedido'] ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="pedido-v2-cancel-button"><svg class="pedido-v2-icon"><use href="#pedido-x"/></svg>Cancelar pedido</button>
        <p class="pedido-v2-hint">Puedes cancelar hasta que el repartidor recoja el pedido en el negocio.</p>
      </form>
    </div>
  <?php elseif ($isDelivered): ?>
    <section class="pedido-v2-card pedido-v2-rating">
      <?php if (!$businessRated || !$courierRated): ?>
        <div>
          <h2>Califica tu experiencia</h2>
          <?php if ($businessRated && !$courierRated): ?>
            <p>Ya calificaste al negocio. También puedes calificar la entrega de <strong><?= htmlspecialchars($courierName, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
          <?php elseif (!$businessRated && $courierRated): ?>
            <p>Ya calificaste al repartidor. También puedes calificar el pedido de <strong><?= htmlspecialchars((string)($order['negocio_nombre'] ?? 'Shizen'), ENT_QUOTES, 'UTF-8') ?></strong>.</p>
          <?php else: ?>
            <p>Cuéntanos cómo fue tu experiencia con el negocio y la entrega.</p>
          <?php endif; ?>
        </div>
        <a href="php/pedido.php?id=<?= (int)$order['id_pedido'] ?>#ratingModal" class="pedido-v2-rate-link"><svg class="pedido-v2-icon"><use href="#pedido-star"/></svg><?= ($businessRated || $courierRated) ? 'Completar calificación' : 'Calificar pedido' ?><svg class="pedido-v2-icon pedido-v2-go"><use href="#pedido-chevron"/></svg></a>
      <?php else: ?>
        <div>
          <h2>Pedido entregado</h2>
          <p>Ya calificaste al negocio y al repartidor. Gracias por tu valoración.</p>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</main>

<div id="overlays"><?php include __DIR__ . '/modales.php'; ?></div>
<script src="js/cart.js?v=20261127-split-1"></script>
<script src="js/notifications.js?v=20261127-split-1"></script>
<script src="js/modals.js?v=20261127-split-1"></script>
<script src="js/ui.js?v=20261127-split-1"></script>
<script src="js/ratings.js?v=20261127-split-1"></script>
<script src="js/member-bento.js?v=20261127-split-1"></script>
<script src="js/app.js?v=20261127-split-1"></script>
<script>
  if (window.location.hash === '#close' || (<?= json_encode($businessRated && $courierRated) ?> && window.location.hash === '#ratingModal')) {
    if (window.history.replaceState) {
      history.replaceState(null, '', window.location.pathname + window.location.search);
    }
  }
</script>
<?php if (isset($_GET['calificado'])): ?>
<script>
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      icon: 'success',
      title: '¡Muchas gracias!',
      text: 'Tu calificación ha sido registrada.',
      timer: 2500,
      showConfirmButton: false
    });
  }
  if (window.history.replaceState) {
    var cleanSearch = window.location.search.replace(/([?&])calificado=1(&|$)/, '$1').replace(/[?&]$/, '');
    window.history.replaceState(null, '', window.location.pathname + cleanSearch);
  }
</script>
<?php elseif (isset($_GET['error_calif'])): ?>
<script>
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      icon: 'warning',
      title: 'Atención',
      text: <?= json_encode((string)$_GET['error_calif']) ?>
    });
  }
</script>
<?php endif; ?>
<script src="js/chat.js?v=20261130-central-report"></script>
<?php if (!$isCancelled): ?>
<script>
  initClientChat({
    id: <?= json_encode((string)$order['id_pedido']) ?>,
    estado: <?= json_encode($isDelivered ? 'entregado' : ($onRoute ? 'en_camino' : $orderStatus)) ?>,
    repartidor: {
      nombre: <?= json_encode($courierName) ?>,
      foto: <?= json_encode($courierPhoto !== 'assets/logo-repartidor.png' ? $courierPhoto : null) ?>
    }
  });
</script>
<?php endif; ?>
</body>
</html>
