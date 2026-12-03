<?php
declare(strict_types=1);

function obtenerConexion(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $host = 'localhost';
        $port = '5432';
        $dbname = 'shizen'; // nombre de la BD
        $user = 'shizen';         // usuario
        $pass = '24120828';    // contraseña

        $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }

    return $pdo;
}

// Opcional: deja $pdo disponible también por si algún archivo viejo la usa sin llamar a la función
$pdo = obtenerConexion();
