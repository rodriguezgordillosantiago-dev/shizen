<?php
declare(strict_types=1);
require_once __DIR__ . '/../BD/conexion.php';
require_once __DIR__ . '/../clases/Favorito.php';
require_once __DIR__ . '/../funciones/funciones.php';
if (session_status() === PHP_SESSION_NONE) {
  session_name('SHIZEN_CLIENTE_SESSION');
  session_start();
}
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: (int) ($_GET['id'] ?? 0);
$pdo = obtenerConexion();
$stmt = $pdo->prepare('SELECT n.id_negocio,n.nombre,n.logo_url,COALESCE(AVG(c.puntuacion),0) rating FROM negocios n LEFT JOIN calificacion c ON c.id_negocio=n.id_negocio WHERE n.id_negocio=? GROUP BY n.id_negocio,n.nombre,n.logo_url');
$stmt->execute([$id]);
$business = $stmt->fetch();
if (!$business) {
  http_response_code(404);
  exit('Negocio no encontrado.');
}
$stmt = $pdo->prepare('SELECT m.*,c.nombre categoria_nombre FROM menu_items m LEFT JOIN categorias c ON c.id_categoria=m.id_categoria WHERE m.id_negocio=? ORDER BY m.nombre');
$stmt->execute([$id]);
$dishes = $stmt->fetchAll();
foreach ($dishes as &$dish)
  $dish['imagen_url'] = resolverImagenUrl($dish['imagen_url'] ?? '');
unset($dish);
$business['logo_url'] = resolverImagenUrl($business['logo_url'] ?? '');
$isBusinessFavorite = false;
$favoriteItemIds = [];
if (!empty($_SESSION['id_usuario'])) {
  $favBiz = $pdo->prepare('SELECT 1 FROM favorito WHERE id_usuario = ? AND id_negocio = ? AND id_menu_item IS NULL');
  $favBiz->execute([(int) $_SESSION['id_usuario'], $id]);
  $isBusinessFavorite = (bool) $favBiz->fetchColumn();

  $favoriteItemIds = Favorito::obtenerIdsMenuPorUsuario((int) $_SESSION['id_usuario']);
}
include __DIR__ . '/../forms/negocio.php';