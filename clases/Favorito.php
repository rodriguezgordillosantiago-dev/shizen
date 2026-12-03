<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Favorito
{
    public static function obtenerIdsMenuPorUsuario(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $statement = Database::getConnection()->prepare(
            'SELECT id_menu_item FROM favorito WHERE id_usuario = ? AND id_menu_item IS NOT NULL'
        );
        $statement->execute([$userId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }
}
