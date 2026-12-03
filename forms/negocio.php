<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <base href="../">
  <title><?= htmlspecialchars($business['nombre']) ?> | Shizen</title>
  <link rel="stylesheet" href="css/styles.css?v=20261130-central-report">
  <link rel="stylesheet" href="css/nav.css?v=20260930-ingreso-icon-1">
  <link rel="stylesheet" href="css/pages.css">
  <link rel="stylesheet" href="css/modals.css?v=20261124-modal-1">
  <link rel="stylesheet" href="css/business-menu.css?v=20260923-1">
</head>

<body>
  <?php include __DIR__ . '/navegacion.php'; ?>
  <main class="business-menu-page">
    <?php
    $volverHref = 'index.php';
    $volverLabel = 'Volver a negocios';
    include __DIR__ . '/boton_volver.php';
    ?>
    <section class="business-menu-header">
      <img src="<?= htmlspecialchars($business['logo_url']) ?>"
        alt="Logo de <?= htmlspecialchars($business['nombre']) ?>">
      <div>
        <h1><?= htmlspecialchars($business['nombre']) ?></h1>
        <p class="business-rating">&#9733; <?= number_format((float) $business['rating'], 1) ?> · Menú disponible</p>
      </div>
      <?php if (!empty($_SESSION['id_usuario'])): ?>
        <form method="post" action="php/favorito.php" class="favorite-form">
          <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="id_negocio" value="<?= (int) $id ?>">
          <button class="favorite-button <?= $isBusinessFavorite ? 'is-favorite' : '' ?>" type="submit"
            aria-label="<?= $isBusinessFavorite ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>"
            title="<?= $isBusinessFavorite ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>">
            <?php include __DIR__ . '/icono_corazon.php'; ?>
          </button>
        </form>
      <?php else: ?>
        <a class="favorite-button" href="#login"
          onclick="openAccessModal('php/negocio.php?id=<?= (int) $id ?>'); return false;"
          aria-label="Inicia sesión para agregar a favoritos" title="Inicia sesión para agregar a favoritos">
          <?php include __DIR__ . '/icono_corazon.php'; ?>
        </a>
      <?php endif; ?>
    </section>
    <div class="items-grid">
      <?php foreach ($dishes as $dish): ?>
        <?php
        $tarjeta = [
          'id' => (int) $dish['id_menu_item'],
          'nombre' => (string) $dish['nombre'],
          'descripcion' => (string) ($dish['descripcion'] ?? ''),
          'imagen_url' => (string) $dish['imagen_url'],
          'negocio_nombre' => (string) ($dish['categoria_nombre'] ?: 'Especialidad Shizen'),
          'negocio_id' => (int) $id,
          'precio' => (float) $dish['precio'],
          'precio_promocion' => !empty($dish['precio_promocion']) ? (float) $dish['precio_promocion'] : null,
          'has_promo' => !empty($dish['on_promo']),
          'tag' => 'Vegano',
          'show_favorite' => true,
          'is_favorite' => in_array((int) $dish['id_menu_item'], $favoriteItemIds, true),
          'csrf_token' => (string) ($_SESSION['csrf_token'] ?? ''),
          'redirect_url' => 'php/negocio.php?id=' . (int) $id,
        ];
        include __DIR__ . '/tarjeta_plato.php';
        ?>
      <?php endforeach; ?>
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
