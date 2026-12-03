<?php
declare(strict_types=1);
require_once __DIR__ . '/../BD/conexion.php';
if (session_status() === PHP_SESSION_NONE) { session_name('SHIZEN_CLIENTE_SESSION'); session_start(); }
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_bloquear_si_baneado();
if (empty($_SESSION['id_usuario'])) { header('Location: ../index.php?login_redirect=php%2Fpedidos.php#login'); exit; }
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pdo = obtenerConexion();
$stmt = $pdo->prepare(
    'SELECT p.*, c.id_compra, c.total, c.metodo_pago, e.id_entrega, e.id_repartidor, e.estado AS entrega_estado,
            e.codigo_entrega, e.fecha_confirmacion, e.fecha_entrega, n.nombre AS negocio_nombre, n.logo_url AS negocio_logo,
            r.nombre AS repartidor_nombre, r.apellido AS repartidor_apellido,
            r.foto_url AS repartidor_foto, r.vehiculo AS repartidor_vehiculo
     FROM pedido p
     LEFT JOIN compra c ON c.id_pedido = p.id_pedido
     LEFT JOIN entrega e ON e.id_compra = c.id_compra
     LEFT JOIN repartidor r ON r.id_repartidor = e.id_repartidor
     LEFT JOIN negocios n ON n.id_negocio = p.id_negocio
     WHERE p.id_pedido = ? AND p.id_usuario = ? LIMIT 1'
);
$stmt->execute([$orderId, (int) $_SESSION['id_usuario']]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); exit('Pedido no encontrado.'); }

$code = $order['codigo_entrega'] ?? null;
$deliveryStatus = strtolower(trim((string)($order['entrega_estado'] ?? '')));
$orderStatus = strtolower(trim((string)($order['estado'] ?? '')));
$isCancelled = $orderStatus === 'cancelado' || $deliveryStatus === 'cancelado';

// 5 estados de entrega:
// 1. Pedido realizado (Confirmado)
// 2. En preparación (Negocio preparando)
// 3. Recogido (Repartidor recogió pedido en el negocio)
// 4. En camino (Repartidor en ruta hacia dirección)
// 5. Entregado (Entrega completada y confirmada)
$isDelivered = !$isCancelled && (!empty($order['fecha_confirmacion']) || !empty($order['fecha_entrega']) || $orderStatus === 'entregado' || $deliveryStatus === 'entregado');
$onRoute = $isDelivered || in_array($deliveryStatus, ['en camino'], true) || in_array($orderStatus, ['en camino'], true);
$courierHasOrder = $onRoute || in_array($deliveryStatus, ['recogido en negocio', 'recogido'], true) || in_array($orderStatus, ['recogido en negocio', 'recogido'], true);
$isPrepared = $courierHasOrder || in_array($orderStatus, ['preparado', 'asignado'], true);
$hasCourier = (int)($order['id_repartidor'] ?? 0) > 0;
$trackingStep = $isDelivered ? 5 : ($onRoute ? 4 : ($courierHasOrder ? 3 : ($isPrepared ? 2 : 1)));
$orderStatusLabel = $isCancelled
    ? 'Cancelado'
    : ($isDelivered
        ? 'Entregado'
        : ($onRoute
            ? 'En camino'
            : ($courierHasOrder
                ? 'Recogido'
                : ($isPrepared ? 'En preparación' : ucfirst($orderStatus ?: 'Pendiente')))));
$orderStatusClass = $isCancelled ? 'pill--cancelled' : ($isDelivered ? 'pill--delivered' : 'pill--pending');
$courierNotice = $isDelivered
    ? 'Tu pedido fue entregado correctamente.'
    : ($onRoute
        ? 'Tu pedido va en camino hacia tu dirección.'
        : ($courierHasOrder
            ? 'El repartidor recogió tu pedido y pronto iniciará el recorrido.'
            : ($isPrepared
                ? 'Tu pedido está listo. Te avisaremos cuando el repartidor lo recoja.'
                : 'Te avisaremos cuando el repartidor recoja tu pedido.')));
$canCancelOrder = !$isCancelled && !$isDelivered && !$onRoute && !$courierHasOrder
    && in_array($deliveryStatus, ['pendiente', 'asignado'], true);

$businessRatingCheck = $pdo->prepare('SELECT 1 FROM calificacion WHERE id_usuario = ? AND id_negocio = ? LIMIT 1');
$businessRatingCheck->execute([(int) $_SESSION['id_usuario'], (int) $order['id_negocio']]);
$businessRated = (bool) $businessRatingCheck->fetchColumn();

$courierRatingCheck = $pdo->prepare('SELECT 1 FROM calificacion_repartidor WHERE id_usuario = ? AND id_pedido = ? LIMIT 1');
$courierRatingCheck->execute([(int) $_SESSION['id_usuario'], (int) $order['id_pedido']]);
$courierRated = (bool) $courierRatingCheck->fetchColumn();

$courierName = trim((string)($order['repartidor_nombre'] ?? '') . ' ' . (string)($order['repartidor_apellido'] ?? ''));
$courierName = $courierName !== '' ? $courierName : 'Repartidor asignado';

$businessLogo = trim((string)($order['negocio_logo'] ?? ''));
if ($businessLogo !== '' && !str_starts_with($businessLogo, 'http') && !str_starts_with($businessLogo, 'data:')) {
    $businessLogo = preg_replace('#^\.\./#', '', $businessLogo);
}
if ($businessLogo === '') {
    $businessLogo = 'assets/logo_negocio.png';
}

$courierPhoto = trim((string)($order['repartidor_foto'] ?? ''));
if ($courierPhoto !== '' && !str_starts_with($courierPhoto, 'http') && !str_starts_with($courierPhoto, 'data:')) {
    $courierPhoto = preg_replace('#^\.\./#', '', $courierPhoto);
}
if ($courierPhoto === '') {
    $courierPhoto = 'assets/logo-repartidor.png';
}
include __DIR__ . '/../forms/pedido.php';
