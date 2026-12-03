<?php
declare(strict_types=1);

require_once __DIR__ . '/../BD/conexion.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('SHIZEN_REPARTIDOR_SESSION');
    session_start();
}
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_repartidor_bloquear_si_baneado();
header('Content-Type: application/json; charset=utf-8');

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

$userId = (int) ($_SESSION['id_usuario'] ?? 0);
if ($userId <= 0 || strtolower((string) ($_SESSION['usuario_rol'] ?? '')) !== 'repartidor') {
    $respond(401, ['error' => 'Debes iniciar sesión como repartidor.']);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'csrf') {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $respond(200, ['csrf_token' => $_SESSION['csrf_token']]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respond(405, ['error' => 'Método no permitido.']);
}

$submittedToken = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $submittedToken)) {
    $respond(403, ['error' => 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.']);
}

$rawOrderId = $_POST['id_pedido'] ?? '';
$orderId = ($rawOrderId === '' || $rawOrderId === null)
    ? null
    : filter_var($rawOrderId, FILTER_VALIDATE_INT);
$targetType = is_string($_POST['tipo_reportado'] ?? null) ? $_POST['tipo_reportado'] : '';
$reason = is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '';
$description = is_string($_POST['descripcion'] ?? null) ? trim($_POST['descripcion']) : '';
$descriptionLength = preg_match_all('/./us', $description);
$validReasons = ['conducta', 'incumplimiento', 'pedido', 'seguridad', 'otro'];

if (
    $orderId === false || ($orderId !== null && $orderId <= 0)
    || ($targetType === 'general' ? $orderId !== null : ($orderId === null || !in_array($targetType, ['usuario', 'negocio'], true)))
    || !in_array($reason, $validReasons, true)
    || $descriptionLength === false || $descriptionLength < 10 || $descriptionLength > 1500
) {
    $respond(422, ['error' => 'Revisa el tipo de reporte, el pedido relacionado, el motivo y la descripción.']);
}

try {
    $db = obtenerConexion();
    $targetId = null;
    if ($targetType !== 'general') {
        $courierStmt = $db->prepare('SELECT id_repartidor FROM repartidor WHERE id_usuario = :usuario LIMIT 1');
        $courierStmt->execute(['usuario' => $userId]);
        $courierId = (int) $courierStmt->fetchColumn();
        if ($courierId <= 0) {
            $respond(403, ['error' => 'La cuenta no tiene un perfil de repartidor asociado.']);
        }

        $orderStmt = $db->prepare(
            'SELECT p.id_pedido, p.id_usuario, p.id_negocio
               FROM pedido p
               JOIN compra c ON c.id_pedido = p.id_pedido
               JOIN entrega e ON e.id_compra = c.id_compra
              WHERE p.id_pedido = :pedido AND e.id_repartidor = :repartidor
              LIMIT 1'
        );
        $orderStmt->execute(['pedido' => $orderId, 'repartidor' => $courierId]);
        $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            $respond(404, ['error' => 'Pedido no encontrado entre tus entregas.']);
        }

        $targetId = $targetType === 'usuario'
            ? (int) $order['id_usuario']
            : (int) $order['id_negocio'];
    }

    $reasonLabels = [
        'conducta' => 'Conducta inapropiada',
        'incumplimiento' => 'Incumplimiento',
        'pedido' => 'Problema con el pedido',
        'seguridad' => 'Seguridad',
        'otro' => 'Otro',
    ];
    if ($targetType === 'general') {
        $ticketSubject = 'Reporte general de repartidor';
        $ticketDescription = sprintf(
            "Tipo reportado: general\nMotivo: %s\n\nDescripción:\n%s",
            $reasonLabels[$reason],
            $description
        );
    } else {
        $targetLabel = $targetType === 'usuario' ? 'usuario' : 'negocio';
        $ticketSubject = sprintf('Reporte a %s · pedido #%d', $targetLabel, $orderId);
        $ticketDescription = sprintf(
            "Tipo reportado: %s\nID reportado: %d\nMotivo: %s\n\nDescripción:\n%s",
            $targetType,
            $targetId,
            $reasonLabels[$reason],
            $description
        );
    }

    $db->beginTransaction();
    $ticketStmt = $db->prepare(
        'INSERT INTO ticket (id_usuario, id_pedido, asunto, descripcion)
         VALUES (:usuario, :pedido, :asunto, :descripcion)
         RETURNING id_ticket'
    );
    $ticketStmt->execute([
        'usuario' => $userId,
        'pedido' => $orderId,
        'asunto' => $ticketSubject,
        'descripcion' => $ticketDescription,
    ]);
    $ticketId = (int) $ticketStmt->fetchColumn();

    $conversationStmt = $db->prepare(
        "INSERT INTO conversacion (tipo, id_ticket, id_pedido)
         VALUES ('SOPORTE', :ticket, :pedido)
         RETURNING id_conversacion"
    );
    $conversationStmt->execute(['ticket' => $ticketId, 'pedido' => $orderId]);
    $conversationId = (int) $conversationStmt->fetchColumn();

    $db->prepare(
        'INSERT INTO conversacion_participante (id_conversacion, id_usuario)
         VALUES (:conversacion, :usuario)'
    )->execute(['conversacion' => $conversationId, 'usuario' => $userId]);

    $db->prepare(
        'INSERT INTO mensaje (id_conversacion, id_remitente, contenido)
         VALUES (:conversacion, :remitente, :contenido)'
    )->execute([
                'conversacion' => $conversationId,
                'remitente' => $userId,
                'contenido' => $ticketDescription,
            ]);
    $db->commit();

    $apiKey = getenv('SHIZEN_INTERNAL_API_KEY');
    if ($apiKey === false || $apiKey === '') {
        error_log('No se pudo notificar el ticket: falta SHIZEN_INTERNAL_API_KEY.');
    } elseif (!function_exists('curl_init')) {
        error_log('No se pudo notificar el ticket: la extensión cURL no está habilitada.');
    } else {
        $curl = curl_init('http://127.0.0.1:8083/api/integracion/tickets/' . $ticketId . '/notificar');
        if ($curl === false) {
                error_log('No se pudo iniciar cURL para notificar el ticket.');
        } else {
                curl_setopt_array($curl, [
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => ['X-Internal-Api-Key: ' . $apiKey],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 5,
                ]);
                $responseBody = curl_exec($curl);
                $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
                if ($responseBody === false) {
                    error_log('Error al notificar el ticket a Java: ' . curl_error($curl));
                } elseif ($httpStatus < 200 || $httpStatus >= 300) {
                    error_log('Java rechazó la notificación. HTTP ' . $httpStatus . ': ' . $responseBody);
                }
                curl_close($curl);
        }
    }

    $respond(201, ['success' => true, 'mensaje' => 'Reporte enviado para revisión.']);
} catch (PDOException $exception) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Error al registrar un reporte de repartidor: ' . $exception->getMessage());
    if (in_array($exception->getCode(), ['42P01', '42501'], true)) {
        $respond(503, ['error' => 'No está disponible la creación de tickets de soporte.']);
    }
    $respond(500, ['error' => 'No se pudo enviar el reporte. Inténtalo más tarde.']);
}