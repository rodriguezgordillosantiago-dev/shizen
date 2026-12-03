<?php
declare(strict_types=1);
require_once __DIR__ . '/../BD/conexion.php';
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_repartidor_bloquear_si_baneado();
require_once __DIR__ . '/../php/nav.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_name('SHIZEN_REPARTIDOR_SESSION');
  session_start();
}
$userId = (int) ($_SESSION['id_usuario'] ?? 0);
if ($userId <= 0) {
  header('Location: ../index.html');
  exit;
}
$db = obtenerConexion();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $db->prepare("UPDATE notificacion SET leida = 1 WHERE id_usuario = :usuario AND audiencia = 'repartidor'")
    ->execute(['usuario' => $userId]);
}
$stmt = $db->prepare(
  "SELECT tipo, titulo, mensaje, leida, fecha_creacion
       FROM notificacion
      WHERE id_usuario = :usuario AND audiencia = 'repartidor'
      ORDER BY fecha_creacion DESC LIMIT 50"
);
$stmt->execute(['usuario' => $userId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

function iconoNotificacion(string $tipo): string
{
  $iconos = [
    'pedido_preparado' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/>',
    'tiempo_preparacion' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M12 5V3"/>',
    'pedido_entregado' => '<path d="m16 16 2 2 4-4"/><path d="M12 22V12"/><path d="m2 7 10 5 10-5"/><path d="M2 12v7l10 5 10-5v-7"/>',
  ];
  $trazados = $iconos[$tipo] ?? '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>';

  return '<svg class="lucide-icon notif-title-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
    $trazados . '</svg>';
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Shizen repartidor · Avisos</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles/styles.css?v=20261130-report-smiling-leaf-5">
  <link rel="stylesheet" href="styles/notificaciones.css?v=1">
</head>

<body>
  <div class="pantalla pantalla-marco">

    <!-- Leaf Decoration -->
    <svg width="390" height="300" viewBox="0 0 390 300" class="adorno-hojas-svg" aria-hidden="true">
      <g fill="none" stroke="#DCE5CF" stroke-width="1.5">
        <circle cx="390" cy="0" r="90"></circle>
        <circle cx="390" cy="0" r="140"></circle>
      </g>
      <g transform="translate(346,30) scale(0.7)">
        <path d="M0 80 C 0 40 40 0 80 0 C 80 40 40 80 0 80 Z" fill="#2d6a31"></path>
      </g>
    </svg>

    <div class="notif-wrap">
      <div class="activos-cabecera">
        <div class="activos-logo-fila">
          <img src="logos/shizen-color.png" alt="Shizen food" class="activos-logo-img">
          <?php if (array_filter($items, fn(array $n): bool => !(bool) $n['leida'])): ?>
            <form method="post" style="margin:0">
              <button type="submit" class="btn-readall">Marcar leídas</button>
            </form>
          <?php endif; ?>
        </div>
        <h1 class="activos-titulo">Avisos</h1>
        <p class="activos-resumen">Tus notificaciones y alertas de servicio</p>
      </div>

      <?php if (!$items): ?>
        <div class="tarjeta-detalle-pedido notif-empty-card">
        <p class="notif-empty-message">No tienes avisos por el momento.</p>
        </div>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <article class="notif-card <?= !(bool) $item['leida'] ? 'unread' : '' ?>">
            <h2 class="notif-title">
              <?= iconoNotificacion((string) $item['tipo']) ?>
              <?= htmlspecialchars(ltrim(str_replace(["\u{2705}", "\u{23F1}\u{FE0F}", "\u{23F1}", "\u{1F389}"], '', (string) $item['titulo'])), ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <p class="notif-msg"><?= htmlspecialchars((string) $item['mensaje'], ENT_QUOTES, 'UTF-8') ?></p>
            <time class="notif-time"><?= htmlspecialchars((string) $item['fecha_creacion'], ENT_QUOTES, 'UTF-8') ?></time>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Reusable Native HTML Navbar (Shizen App) -->
    <?php renderNav('avisos'); ?>

  </div>

  <script src="../js/data.js"></script>
  <script src="../js/reportes.js?v=20261130-report-smiling-leaf-2"></script>
</body>

</html>