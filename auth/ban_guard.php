<?php
declare(strict_types=1);

function shizen_repartidor_bloquear_si_baneado(?int $idUsuario = null): void
{
    static $usuariosVerificados = [];

    if ($idUsuario === null) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('SHIZEN_REPARTIDOR_SESSION');
            session_start();
        }

        $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
    }

    if ($idUsuario <= 0) {
        return;
    }

    if (!array_key_exists($idUsuario, $usuariosVerificados)) {
        require_once __DIR__ . '/../BD/conexion.php';

        try {
            $statement = obtenerConexion()->prepare(
                'SELECT baneado, motivo_baneo, fecha_baneo, fecha_expiracion_baneo FROM usuario WHERE id_usuario = :id_usuario LIMIT 1'
            );
            $statement->execute(['id_usuario' => $idUsuario]);
            $usuariosVerificados[$idUsuario] = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $exception) {
            error_log('No se pudo verificar el baneo de la cuenta de repartidor: ' . $exception->getMessage());
            http_response_code(503);
            exit('No se pudo verificar el estado de tu cuenta. Inténtalo más tarde.');
        }
    }

    $usuario = $usuariosVerificados[$idUsuario];
    if (!is_array($usuario)) {
        return;
    }

    $estadoBaneo = strtolower((string) ($usuario['baneado'] ?? ''));
    if (!in_array($estadoBaneo, ['1', 't', 'true', 'yes', 'on'], true)) {
        return;
    }

    $fechaExpiracion = (string) ($usuario['fecha_expiracion_baneo'] ?? '');
    if ($fechaExpiracion !== '' && $fechaExpiracion < date('Y-m-d')) {
        $statement = obtenerConexion()->prepare(
            'UPDATE usuario SET baneado = false, motivo_baneo = NULL, fecha_baneo = NULL, fecha_expiracion_baneo = NULL WHERE id_usuario = :id_usuario'
        );
        $statement->execute(['id_usuario' => $idUsuario]);
        return;
    }

    $motivoBaneo = (string) ($usuario['motivo_baneo'] ?? '');
    $fechaBaneo = (string) ($usuario['fecha_baneo'] ?? '');
    $fechaExpiracionBaneo = $fechaExpiracion;
    http_response_code(403);
    header('Cache-Control: no-store, private');
    require __DIR__ . '/../pages/acceso_bloqueado.php';
    exit;
}
