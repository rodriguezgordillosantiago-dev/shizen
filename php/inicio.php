<?php
declare(strict_types=1);
require_once __DIR__ . '/../BD/conexion.php';
session_name('SHIZEN_REPARTIDOR_SESSION');
session_start();
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_repartidor_bloquear_si_baneado();

$userId = (int)($_SESSION['id_usuario'] ?? 0);
if ($userId <= 0 || strtolower((string)($_SESSION['usuario_rol'] ?? '')) !== 'repartidor') {
    header('Location: ../index.html');
    exit;
}

header('Location: ../pages/inicio.php');
exit;
