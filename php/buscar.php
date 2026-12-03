<?php
declare(strict_types=1);

require_once __DIR__ . '/../BD/conexion.php';
require_once __DIR__ . '/../funciones/funciones.php';

if (session_status() === PHP_SESSION_NONE) {
  session_name('SHIZEN_CLIENTE_SESSION');
  session_start();
}

$term = trim((string) ($_GET['q'] ?? ''));
$like = '%' . $term . '%';
$pdo = obtenerConexion();

$categoryStmt = $pdo->prepare(
  'SELECT id_categoria, nombre, icon, descripcion
     FROM categorias
     WHERE nombre LIKE ?
     ORDER BY nombre'
);
$categoryStmt->execute([$like]);
$categories = $categoryStmt->fetchAll();

$businessStmt = $pdo->prepare(
  'SELECT n.id_negocio, n.nombre, n.logo_url, n.direccion,
            COALESCE(r.rating, 0) AS rating,
            COALESCE(o.order_count, 0) AS order_count
     FROM negocios n
     LEFT JOIN (
         SELECT id_negocio, AVG(puntuacion) AS rating
         FROM calificacion
         GROUP BY id_negocio
     ) r ON r.id_negocio = n.id_negocio
     LEFT JOIN (
         SELECT id_negocio, COUNT(*) AS order_count
         FROM pedido
         GROUP BY id_negocio
     ) o ON o.id_negocio = n.id_negocio
     WHERE n.nombre LIKE ? OR n.direccion LIKE ?
     GROUP BY n.id_negocio, n.nombre, n.logo_url, n.direccion, r.rating, o.order_count
     ORDER BY rating DESC, n.nombre'
);
$businessStmt->execute([$like, $like]);
$businesses = $businessStmt->fetchAll();
foreach ($businesses as &$business) {
  $business['logo_url_resolved'] = resolverImagenUrl($business['logo_url'] ?? '');
}
unset($business);

$dishStmt = $pdo->prepare(
  'SELECT m.id_menu_item, m.id_negocio, m.nombre, m.descripcion,
            m.precio, m.precio_promocion, m.on_promo, m.imagen_url,
            m.id_categoria, n.nombre AS negocio_nombre
     FROM menu_items m
     LEFT JOIN negocios n ON n.id_negocio = m.id_negocio
     WHERE m.nombre LIKE ? OR m.descripcion LIKE ?
     ORDER BY m.nombre'
);
$dishStmt->execute([$like, $like]);
$dishes = $dishStmt->fetchAll();
foreach ($dishes as &$dish) {
  $dish['imagen_url'] = resolverImagenUrl($dish['imagen_url'] ?? '');
}
unset($dish);
include __DIR__ . '/../forms/buscar.php';
