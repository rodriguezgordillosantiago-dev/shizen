<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <base href="../">
  <title>Notificaciones | Shizen</title>
  <link rel="stylesheet" href="css/styles.css?v=20261130-central-report">
  <link rel="stylesheet" href="css/nav.css?v=20261124-nav-1">
  <link rel="stylesheet" href="css/modals.css?v=20261124-modal-1">
  <link rel="stylesheet" href="css/notificaciones.css">
</head>
<body>
  <?php include __DIR__ . '/navegacion.php'; ?>

  <main>
    <header class="view-top-header">
      <a href="index.php" class="back" aria-label="Volver">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
          stroke-linejoin="round" aria-hidden="true">
          <path d="M19 12H5M11 6l-6 6 6 6" />
        </svg>
      </a>
      <h1>Notificaciones</h1>
      <?php if (array_filter($notifications, fn(array $n): bool => !(bool) $n['leida'])): ?>
        <form method="post">
          <button class="mark-read" type="submit">Marcar leídas</button>
        </form>
      <?php endif; ?>
    </header>

    <?php if (empty($groupedNotifications)): ?>
      <div class="empty-state">
        <p>No tienes notificaciones en este momento.</p>
      </div>
    <?php else: ?>
      <?php foreach ($groupedNotifications as $fechaGrupo => $lista): ?>
        <h3 class="day"><?= htmlspecialchars($fechaGrupo, ENT_QUOTES, 'UTF-8') ?></h3>

        <?php foreach ($lista as $n): ?>
          <?php
          $link = !empty($n['id_pedido']) ? 'php/pedido.php?id=' . (int) $n['id_pedido'] : '#';
          $dataType = $n['visual_type'];
          ?>
          <a class="item <?= !(bool) $n['leida'] ? 'unread' : '' ?>"
            href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" data-type="<?= $dataType ?>">
            <span class="icon">
              <?php if ($dataType === 'ready'): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <path d="M6 7h12l-1 13H7L6 7z" />
                  <path d="M9 7a3 3 0 0 1 6 0" />
                </svg>
              <?php elseif ($dataType === 'accepted'): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="9" />
                  <path d="M8 12.5l3 3 5-6" />
                </svg>
              <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="9" />
                  <path d="M12 7v5l3 2" />
                </svg>
              <?php endif; ?>
            </span>
            <span class="body">
              <span class="row">
                <h2><?= htmlspecialchars($n['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                <time datetime="<?= htmlspecialchars($n['fecha_iso'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($n['hora_formato'], ENT_QUOTES, 'UTF-8') ?></time>
              </span>
              <p>
                <?php if (!empty($n['id_pedido'])): ?>
                  <span class="order-pill">Pedido #<?= (int) $n['id_pedido'] ?></span>:
                <?php endif; ?>
                <?= htmlspecialchars($n['mensaje'], ENT_QUOTES, 'UTF-8') ?>
              </p>
            </span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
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
</body>
</html>
