<?php
declare(strict_types=1);
require_once __DIR__ . '/../BD/conexion.php';

if (session_status() === PHP_SESSION_NONE) { session_name('SHIZEN_CLIENTE_SESSION'); session_start(); }
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_bloquear_si_baneado();
if (empty($_SESSION['id_usuario'])) {
    header('Location: ../index.php?login_redirect=php%2Fpedidos.php#login');
    exit;
}

$pdo = obtenerConexion();
$stmt = $pdo->prepare(
    'SELECT p.id_pedido, p.descripcion, p.estado, p.fecha_creacion, n.nombre AS negocio_nombre,
            c.total, e.estado AS entrega_estado
     FROM pedido p
     LEFT JOIN negocios n ON n.id_negocio = p.id_negocio
     LEFT JOIN compra c ON c.id_pedido = p.id_pedido
     LEFT JOIN entrega e ON e.id_compra = c.id_compra
     WHERE p.id_usuario = ?
     ORDER BY p.fecha_creacion DESC'
);
$stmt->execute([(int) $_SESSION['id_usuario']]);
$orders = $stmt->fetchAll();
include __DIR__ . '/../forms/pedidos.php';
