<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Perfil
{
    public static function obtenerDatos(int $usuarioId): array
    {
        if ($usuarioId <= 0) {
            return [
                'orders' => [],
                'reviews' => [],
                'businesses' => [],
                'dishes' => [],
            ];
        }

        $pdo = Database::getConnection();

        $ordersStatement = $pdo->prepare(
            "SELECT p.id_pedido, p.descripcion, p.estado, p.fecha_creacion, n.nombre AS negocio_nombre,
                    c.total, e.estado AS entrega_estado
             FROM pedido p
             LEFT JOIN negocios n ON n.id_negocio = p.id_negocio
             LEFT JOIN compra c ON c.id_pedido = p.id_pedido
             LEFT JOIN entrega e ON e.id_compra = c.id_compra
             WHERE p.id_usuario = ?
               AND (
                 LOWER(p.estado) IN ('en camino', 'entregado')
                 OR LOWER(COALESCE(e.estado, '')) IN ('en camino', 'entregado')
               )
             ORDER BY p.fecha_creacion DESC"
        );
        $ordersStatement->execute([$usuarioId]);

        $reviewsStatement = $pdo->prepare(
            'SELECT cal.id_calificacion, cal.puntuacion, cal.comentario, cal.fecha,
                    n.nombre AS negocio_nombre, n.logo_url
             FROM calificacion cal
             JOIN negocios n ON n.id_negocio = cal.id_negocio
             WHERE cal.id_usuario = ?
             ORDER BY cal.fecha DESC'
        );
        $reviewsStatement->execute([$usuarioId]);

        $businessesStatement = $pdo->prepare(
            'SELECT n.id_negocio, n.nombre, n.logo_url, COALESCE(AVG(c.puntuacion), 0) rating
             FROM favorito f
             JOIN negocios n ON n.id_negocio = f.id_negocio
             LEFT JOIN calificacion c ON c.id_negocio = n.id_negocio
             WHERE f.id_usuario = ? AND f.id_menu_item IS NULL
             GROUP BY n.id_negocio, n.nombre, n.logo_url
             ORDER BY n.nombre'
        );
        $businessesStatement->execute([$usuarioId]);

        $dishesStatement = $pdo->prepare(
            'SELECT m.id_menu_item, m.nombre AS plato_nombre, m.precio, m.imagen_url,
                    m.id_categoria, n.id_negocio, n.nombre AS negocio_nombre
             FROM favorito f
             JOIN menu_items m ON m.id_menu_item = f.id_menu_item
             LEFT JOIN negocios n ON n.id_negocio = m.id_negocio
             WHERE f.id_usuario = ? AND f.id_menu_item IS NOT NULL
             ORDER BY m.nombre'
        );
        $dishesStatement->execute([$usuarioId]);

        return [
            'orders' => $ordersStatement->fetchAll(PDO::FETCH_ASSOC),
            'reviews' => $reviewsStatement->fetchAll(PDO::FETCH_ASSOC),
            'businesses' => $businessesStatement->fetchAll(PDO::FETCH_ASSOC),
            'dishes' => $dishesStatement->fetchAll(PDO::FETCH_ASSOC),
        ];
    }
}
