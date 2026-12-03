<?php
declare(strict_types=1);

require_once __DIR__ . '/../BD/conexion.php';

/**
 * Database
 * ---------------------------------------------------------
 * Conecta centralizadamente con PostgreSQL delegando a BD/conexion.php
 * ---------------------------------------------------------
 */
class Database
{
    /** Obtiene la instancia única de conexión PDO */
    public static function getConnection(): PDO
    {
        return obtenerConexion();
    }
}