<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
  session_name('SHIZEN_CLIENTE_SESSION');
  session_start();
}
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_bloquear_si_baneado();

if (empty($_SESSION['id_usuario'])) {
  header('Location: ../index.php?login_redirect=php%2Fnotificaciones.php#login');
  exit;
}

require_once __DIR__ . '/../BD/conexion.php';
$db = obtenerConexion();
$userId = (int) $_SESSION['id_usuario'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $db->prepare('UPDATE notificacion SET leida = 1 WHERE id_usuario = :usuario')
    ->execute(['usuario' => $userId]);
  header('Location: notificaciones.php');
  exit;
}

$stmt = $db->prepare(
  'SELECT id_notificacion, id_pedido, tipo, titulo, mensaje, leida, fecha_creacion
       FROM notificacion
      WHERE id_usuario = :usuario AND audiencia = \'cliente\'
      ORDER BY fecha_creacion DESC'
);
$stmt->execute(['usuario' => $userId]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['json']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
  header('Content-Type: application/json');
  $unreadCount = count(array_filter($notifications, fn(array $n): bool => !(bool) $n['leida']));
  echo json_encode([
    'success' => true,
    'unread_count' => $unreadCount,
    'notifications' => $notifications
  ]);
  exit;
}

// Agrupación de notificaciones por fecha
$meses = [
  1 => 'ene',
  2 => 'feb',
  3 => 'mar',
  4 => 'abr',
  5 => 'may',
  6 => 'jun',
  7 => 'jul',
  8 => 'ago',
  9 => 'sep',
  10 => 'oct',
  11 => 'nov',
  12 => 'dic'
];

$groupedNotifications = [];
foreach ($notifications as $n) {
  $timestamp = strtotime($n['fecha_creacion']);
  $dia = date('j', $timestamp);
  $mesNum = (int) date('n', $timestamp);
  $mes = $meses[$mesNum] ?? date('M', $timestamp);
  $anio = date('Y', $timestamp);
  $fechaGrupo = "{$dia} {$mes} {$anio}";

  $hora = date('g:i a', $timestamp);
  $n['hora_formato'] = str_replace(['am', 'pm'], ['a. m.', 'p. m.'], $hora);
  $n['fecha_iso'] = date('Y-m-d\TH:i', $timestamp);

  // Mapeo de tipos a las clases visuales del diseño
  $tipoStr = strtolower(trim((string) $n['tipo']));
  if (str_contains($tipoStr, 'preparado') || str_contains($tipoStr, 'ready')) {
    $n['visual_type'] = 'ready';
  } elseif (str_contains($tipoStr, 'acepto') || str_contains($tipoStr, 'accepted') || str_contains($tipoStr, 'asignado')) {
    $n['visual_type'] = 'accepted';
  } elseif (str_contains($tipoStr, 'tiempo') || str_contains($tipoStr, 'prep') || str_contains($tipoStr, 'cocina')) {
    $n['visual_type'] = 'prep';
  } else {
    $n['visual_type'] = 'ready';
  }

  $groupedNotifications[$fechaGrupo][] = $n;
}
include __DIR__ . '/../forms/notificaciones.php';