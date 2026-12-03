<?php
declare(strict_types=1);

require_once __DIR__ . '/../BD/conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('SHIZEN_CLIENTE_SESSION');
    session_start();
}

require_once __DIR__ . '/../auth/ban_guard.php';
shizen_bloquear_si_baneado();

$isJson = isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json');

function responder(bool $success, string $mensaje, int $status = 200, ?int $pedidoId = null, bool $isJson = false): void
{
    if ($isJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $success, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($pedidoId) {
        header('Location: pedido.php?id=' . $pedidoId . ($success ? '&calificado=1#close' : '&error_calif=' . urlencode($mensaje) . '#close'));
    } else {
        header('Location: ../index.php');
    }
    exit;
}

$idPedido = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: (int)($_POST['id'] ?? 0);

if (empty($_SESSION['id_usuario'])) {
    responder(false, 'Debes iniciar sesión para calificar.', 401, $idPedido ?: null, $isJson);
}

$submittedToken = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $submittedToken)) {
    responder(false, 'Token CSRF inválido o expirado.', 403, $idPedido ?: null, $isJson);
}

if (!$idPedido) {
    responder(false, 'ID de pedido no válido.', 422, null, $isJson);
}

$scoreNegocio = filter_input(INPUT_POST, 'puntuacion_negocio', FILTER_VALIDATE_INT) ?: (int)($_POST['puntuacion_negocio'] ?? 0);
$comentarioNegocio = trim((string) ($_POST['comentario_negocio'] ?? ''));

$scoreRepartidor = filter_input(INPUT_POST, 'puntuacion_repartidor', FILTER_VALIDATE_INT) ?: (int)($_POST['puntuacion_repartidor'] ?? 0);
$comentarioRepartidor = trim((string) ($_POST['comentario_repartidor'] ?? ''));

if ((!$scoreNegocio || $scoreNegocio < 1 || $scoreNegocio > 5) && (!$scoreRepartidor || $scoreRepartidor < 1 || $scoreRepartidor > 5)) {
    responder(false, 'Debes seleccionar al menos una calificación con estrellas.', 422, $idPedido, $isJson);
}

$pdo = obtenerConexion();

// Validar pedido y pertenencia al usuario
$stmt = $pdo->prepare(
    "SELECT p.id_pedido, p.id_negocio, p.estado, e.id_entrega, e.id_repartidor, e.fecha_confirmacion
     FROM pedido p
     LEFT JOIN compra c ON c.id_pedido = p.id_pedido
     LEFT JOIN entrega e ON e.id_compra = c.id_compra
     WHERE p.id_pedido = ? AND p.id_usuario = ? LIMIT 1"
);
$stmt->execute([$idPedido, (int) $_SESSION['id_usuario']]);
$pedido = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pedido) {
    responder(false, 'Pedido no encontrado o no pertenece a tu cuenta.', 404, $idPedido, $isJson);
}

$ahora = date('Y-m-d H:i:s');

// 1. Guardar calificación de negocio si se envió
if ($scoreNegocio && $scoreNegocio >= 1 && $scoreNegocio <= 5 && !empty($pedido['id_negocio'])) {
    $chkNeg = $pdo->prepare('SELECT 1 FROM calificacion WHERE id_negocio = ? AND id_usuario = ? LIMIT 1');
    $chkNeg->execute([(int) $pedido['id_negocio'], (int) $_SESSION['id_usuario']]);
    if ($chkNeg->fetchColumn()) {
        $pdo->prepare(
            'UPDATE calificacion SET comentario = ?, fecha = ?, puntuacion = ? WHERE id_negocio = ? AND id_usuario = ?'
        )->execute([
            $comentarioNegocio !== '' ? $comentarioNegocio : null,
            $ahora,
            $scoreNegocio,
            (int) $pedido['id_negocio'],
            (int) $_SESSION['id_usuario']
        ]);
    } else {
        $pdo->prepare(
            'INSERT INTO calificacion (id_negocio, id_usuario, comentario, fecha, puntuacion) VALUES (?, ?, ?, ?, ?)'
        )->execute([
            (int) $pedido['id_negocio'],
            (int) $_SESSION['id_usuario'],
            $comentarioNegocio !== '' ? $comentarioNegocio : null,
            $ahora,
            $scoreNegocio
        ]);
    }
}

// 2. Guardar calificación de repartidor si se envió
if ($scoreRepartidor && $scoreRepartidor >= 1 && $scoreRepartidor <= 5) {
    $repartidorId = (int) ($pedido['id_repartidor'] ?? 0);
    if ($repartidorId <= 0) {
        $defaultRep = $pdo->query('SELECT id_repartidor FROM repartidor ORDER BY id_repartidor ASC LIMIT 1')->fetchColumn();
        $repartidorId = (int) ($defaultRep ?: 1);
        if (!empty($pedido['id_entrega'])) {
            $pdo->prepare('UPDATE entrega SET id_repartidor = ? WHERE id_entrega = ? AND id_repartidor IS NULL')
                ->execute([$repartidorId, (int) $pedido['id_entrega']]);
        }
    }

    $chkRep = $pdo->prepare('SELECT 1 FROM calificacion_repartidor WHERE id_repartidor = ? AND id_usuario = ? AND id_pedido = ? LIMIT 1');
    $chkRep->execute([$repartidorId, (int) $_SESSION['id_usuario'], $idPedido]);
    if ($chkRep->fetchColumn()) {
        $pdo->prepare(
            'UPDATE calificacion_repartidor SET comentario = ?, fecha = ?, puntuacion = ? WHERE id_repartidor = ? AND id_usuario = ? AND id_pedido = ?'
        )->execute([
            $comentarioRepartidor !== '' ? $comentarioRepartidor : null,
            $ahora,
            $scoreRepartidor,
            $repartidorId,
            (int) $_SESSION['id_usuario'],
            $idPedido
        ]);
    } else {
        $pdo->prepare(
            'INSERT INTO calificacion_repartidor (id_repartidor, id_usuario, id_pedido, comentario, fecha, puntuacion) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $repartidorId,
            (int) $_SESSION['id_usuario'],
            $idPedido,
            $comentarioRepartidor !== '' ? $comentarioRepartidor : null,
            $ahora,
            $scoreRepartidor
        ]);
    }
}

responder(true, '¡Gracias por calificar tu experiencia!', 200, $idPedido, $isJson);