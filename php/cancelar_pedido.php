<?php
declare(strict_types=1);

require_once __DIR__ . '/../BD/conexion.php';
if (session_status() === PHP_SESSION_NONE) {
    session_name('SHIZEN_CLIENTE_SESSION');
    session_start();
}
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_bloquear_si_baneado();

if (empty($_SESSION['id_usuario'])) {
    header('Location: ../index.php?login_redirect=php%2Fpedidos.php#login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$submittedToken = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $submittedToken)) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

$orderId = filter_var($_POST['id_pedido'] ?? null, FILTER_VALIDATE_INT);
if ($orderId === false || $orderId === null || $orderId <= 0) {
    http_response_code(422);
    exit('El pedido indicado no es válido.');
}

$redirect = static function (string $query) use ($orderId): void {
    header('Location: pedido.php?id=' . (int) $orderId . '&' . $query);
    exit;
};

$pdo = obtenerConexion();
try {
    $pdo->beginTransaction();
    $statement = $pdo->prepare(
        'SELECT p.id_pedido, p.estado AS pedido_estado,
                c.id_compra, c.estado AS compra_estado,
                e.id_entrega, e.estado AS entrega_estado,
                e.id_repartidor, e.fecha_confirmacion, e.fecha_entrega,
                n.id_usuario AS negocio_id, r.id_usuario AS repartidor_usuario_id
           FROM pedido p
           JOIN compra c ON c.id_pedido = p.id_pedido
           JOIN entrega e ON e.id_compra = c.id_compra
           JOIN negocios n ON n.id_negocio = p.id_negocio
      LEFT JOIN repartidor r ON r.id_repartidor = e.id_repartidor
          WHERE p.id_pedido = :pedido AND p.id_usuario = :cliente
          FOR UPDATE OF p, c, e'
    );
    $statement->execute([
        'pedido' => (int) $orderId,
        'cliente' => (int) $_SESSION['id_usuario'],
    ]);
    $order = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Pedido no encontrado.');
    }

    $orderStatus = strtolower(trim((string) $order['pedido_estado']));
    $deliveryStatus = strtolower(trim((string) $order['entrega_estado']));
    $purchaseStatus = strtolower(trim((string) $order['compra_estado']));
    $isCancelable = in_array($deliveryStatus, ['pendiente', 'asignado'], true)
        && !in_array($orderStatus, ['cancelado', 'entregado'], true)
        && !in_array($orderStatus, ['recogido en negocio', 'recogido', 'en camino'], true)
        && $purchaseStatus !== 'completado'
        && empty($order['fecha_confirmacion'])
        && empty($order['fecha_entrega']);

    if (!$isCancelable) {
        $pdo->rollBack();
        $redirect('cancel_error=state');
    }

    $updateDelivery = $pdo->prepare(
        "UPDATE entrega
            SET estado = 'cancelado', id_repartidor = NULL
          WHERE id_entrega = :entrega
            AND LOWER(BTRIM(estado)) IN ('pendiente', 'asignado')
            AND fecha_confirmacion IS NULL
            AND fecha_entrega IS NULL"
    );
    $updateDelivery->execute(['entrega' => (int) $order['id_entrega']]);

    if ($updateDelivery->rowCount() !== 1) {
        throw new RuntimeException('El pedido cambió de estado durante la cancelación.');
    }

    if (in_array($orderStatus, ['pendiente', 'recibido'], true)) {
        $restoreStock = $pdo->prepare(
            'UPDATE menu_items m
                SET stock = m.stock + d.cantidad
               FROM (
                    SELECT id_menu_item, SUM(cantidad) AS cantidad
                      FROM detalle_pedido
                     WHERE id_pedido = :pedido
                     GROUP BY id_menu_item
               ) d
              WHERE d.id_menu_item = m.id_menu_item
                AND m.stock IS NOT NULL'
        );
        $restoreStock->execute(['pedido' => (int) $order['id_pedido']]);
    }

    $notification = $pdo->prepare(
        'INSERT INTO notificacion
            (id_usuario, audiencia, id_pedido, tipo, titulo, mensaje)
         VALUES (:usuario, :audiencia, :pedido, :tipo, :titulo, :mensaje)'
    );
    $pedidoNum = (int) $order['id_pedido'];
    if ((int) $order['negocio_id'] > 0) {
        $notification->execute([
            'usuario' => (int) $order['negocio_id'],
            'audiencia' => 'negocio',
            'pedido' => $pedidoNum,
            'tipo' => 'pedido_cancelado',
            'titulo' => 'Pedido cancelado por el cliente',
            'mensaje' => 'El cliente canceló el pedido #' . $pedidoNum . '.',
        ]);
    }
    if ((int) ($order['repartidor_usuario_id'] ?? 0) > 0) {
        $notification->execute([
            'usuario' => (int) $order['repartidor_usuario_id'],
            'audiencia' => 'repartidor',
            'pedido' => $pedidoNum,
            'tipo' => 'pedido_cancelado',
            'titulo' => 'Pedido cancelado',
            'mensaje' => 'El cliente canceló el pedido #' . $pedidoNum . ' antes de la recogida.',
        ]);
    }

    $pdo->commit();
    $redirect('cancelled=1');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al cancelar pedido del cliente: ' . $exception->getMessage());
    $redirect('cancel_error=failed');
}
