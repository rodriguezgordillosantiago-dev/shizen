<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><base href="../">
  <title>Mis pedidos | Shizen</title>
  <link rel="stylesheet" href="css/styles.css?v=20261130-central-report"><link rel="stylesheet" href="css/nav.css?v=20260930-ingreso-icon-1"><link rel="stylesheet" href="css/modals.css?v=20260930-cart-clear-1"><link rel="stylesheet" href="css/orders.css">
</head>
<body>
<?php include __DIR__ . '/navegacion.php'; ?>
<main class="orders-page">
  <?php $volverHref = 'index.php'; $volverLabel = 'Volver al inicio'; include __DIR__ . '/boton_volver.php'; ?>
  <h1>Mis pedidos</h1>
  <div class="orders-list">
    <?php foreach ($orders as $order): ?>
      <a class="order-card" href="php/pedido.php?id=<?= (int) $order['id_pedido'] ?>">
        <strong>Pedido #<?= (int) $order['id_pedido'] ?></strong>
        <span><?= htmlspecialchars($order['negocio_nombre'] ?? 'Shizen') ?></span>
        <small><?= htmlspecialchars($order['descripcion'] ?? '') ?></small>
        <b><?= htmlspecialchars($order['entrega_estado'] ?: $order['estado']) ?></b>
      </a>
    <?php endforeach; ?>
    <?php if (!$orders): ?><p>No tienes pedidos registrados.</p><?php endif; ?>
  </div>
</main>
<div id="overlays"><?php include __DIR__ . '/modales.php'; ?></div>
  <script src="js/cart.js?v=20261127-split-1"></script>
  <script src="js/notifications.js?v=20261127-split-1"></script>
  <script src="js/modals.js?v=20261127-split-1"></script>
  <script src="js/ui.js?v=20261127-split-1"></script>
  <script src="js/ratings.js?v=20261127-split-1"></script>
  <script src="js/member-bento.js?v=20261127-split-1"></script>
  <script src="js/app.js?v=20261127-split-1"></script>
</body>
</html>
