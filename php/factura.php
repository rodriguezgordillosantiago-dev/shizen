<?php
date_default_timezone_set('America/Bogota');

// Librería del QR (la carpeta vendor/ está en la raíz del proyecto, un nivel arriba).
// Si no existe, la factura abre igual, solo que sin QR.
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
}

if (session_status() === PHP_SESSION_NONE) {
    session_name('SHIZEN_CLIENTE_SESSION');
    session_start();
}
if (empty($_SESSION['id_usuario'])) {
    header('Location: ../index.php?login_redirect=forms%2Fperfil.php#login');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../BD/conexion.php';
require_once __DIR__ . '/../funciones/funciones.php';
require_once __DIR__ . '/../funciones/factura.php';

$pdo = obtenerConexion();
$userId = (int) ($_SESSION['id_usuario'] ?? 0);
$idPedido = (int) ($_GET['id'] ?? 0);

// ============================================================
// DATOS DEL PEDIDO (solo si pertenece al usuario con sesión iniciada)
// ============================================================
$stmt = $pdo->prepare(
    'SELECT p.id_pedido, p.descripcion, p.fecha_creacion, n.nombre AS negocio_nombre,
            c.total AS factura_total, c.id_compra, e.id_repartidor
     FROM pedido p
     LEFT JOIN negocios n ON n.id_negocio = p.id_negocio
     LEFT JOIN compra c ON c.id_pedido = p.id_pedido
     LEFT JOIN entrega e ON e.id_compra = c.id_compra
     WHERE p.id_pedido = ? AND p.id_usuario = ?
     ORDER BY p.fecha_creacion DESC'
);
$stmt->execute([$idPedido, $userId]);
$orders = $stmt->fetch();

if (!$orders) {
    http_response_code(404);
    exit('Factura no encontrada');
}

$stmt = $pdo->prepare(
    'SELECT m.nombre AS plato, d.cantidad, d.valor AS precio
     FROM detalle_pedido d
     JOIN menu_items m ON m.id_menu_item = d.id_menu_item
     WHERE d.id_pedido = ?'
);
$stmt->execute([$idPedido]);
$platos = $stmt->fetchAll();

// ============================================================
// QR: enlace a esta misma factura (solo la abre el dueño del pedido)
// ============================================================
$esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$carpeta = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$enlace = $esquema . '://' . $_SERVER['HTTP_HOST'] . $carpeta . '/' . basename($_SERVER['SCRIPT_NAME']) . '?id=' . $idPedido;

$qr = '';
if (class_exists('\chillerlan\QRCode\QRCode')) {
    $qr = (new \chillerlan\QRCode\QRCode)->render($enlace);
}

// ============================================================
// ARREGLO CON LOS DATOS PARA LA FACTURA
// ============================================================
$tsPedido = !empty($orders['fecha_creacion']) ? strtotime($orders['fecha_creacion']) : time();

$f = [
    'numero' => $orders['id_compra'] ?? $orders['id_pedido'],
    'cliente' => trim(($_SESSION['usuario_nombre'] ?? '') . ' ' . ($_SESSION['usuario_apellido'] ?? '')),
    'negocio' => $orders['negocio_nombre'] ?? '',
    'pedido' => '#' . $orders['id_pedido'],
    'repartidor' => !empty($orders['id_repartidor']) ? '#' . $orders['id_repartidor'] : 'No asignado',
    'hora' => date('h:i A', $tsPedido),   // OJO: es la hora de creación del pedido (ver nota)
    'qr' => $qr,
    'items' => $platos,
];

$fechaFactura = facturaFechaLarga($tsPedido);
$hoy = facturaFechaLarga(time());

$total = 0;
foreach ($f['items'] as $i) {
    $total += $i['cantidad'] * $i['precio'];
}

$logo = 'assets/logo_negro.png';
include __DIR__ . '/../forms/factura.php';
