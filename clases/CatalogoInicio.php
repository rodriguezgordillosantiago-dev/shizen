<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Categoria.php';
require_once __DIR__ . '/../funciones/funciones.php';

final class CatalogoInicio
{
    public static function obtenerDatos(bool $mostrarRecomendaciones): array
    {
        $pdo = Database::getConnection();
        $categorias = Categoria::obtenerTodas();

        $conteos = $pdo->query(
            'SELECT id_categoria, COUNT(*) AS total
             FROM menu_items
             WHERE id_categoria IS NOT NULL
             GROUP BY id_categoria'
        )->fetchAll(PDO::FETCH_ASSOC);

        $conteosPorCategoria = [];
        foreach ($conteos as $fila) {
            $conteosPorCategoria[(int) $fila['id_categoria']] = (int) $fila['total'];
        }

        $negocios = $pdo->query(
            'SELECT n.id_negocio, n.nombre, n.logo_url, n.direccion,
                    COALESCE(r.rating, 0) AS rating,
                    COALESCE(o.order_count, 0) AS order_count
             FROM negocios n
             JOIN menu_items m ON m.id_negocio = n.id_negocio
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
             GROUP BY n.id_negocio, n.nombre, n.logo_url, n.direccion, r.rating, o.order_count
             ORDER BY rating DESC, n.nombre'
        )->fetchAll(PDO::FETCH_ASSOC);

        $recomendaciones = $mostrarRecomendaciones
            ? self::obtenerRecomendaciones($pdo)
            : self::datosRecomendacionesVacios();

        return [
            'categorias' => $categorias,
            'conteosPorCategoria' => $conteosPorCategoria,
            'negocios' => $negocios,
            'categoriasDestacadas' => $recomendaciones['categorias'],
            'feeds' => $recomendaciones['feeds'],
            'feedPrincipal' => $recomendaciones['feedPrincipal'],
            'itemsDestacados' => $recomendaciones['itemsDestacados'],
            'insightPrincipal' => $recomendaciones['insightPrincipal'],
        ];
    }

    public static function datosVacios(): array
    {
        return [
            'categorias' => [],
            'conteosPorCategoria' => [],
            'negocios' => [],
            'categoriasDestacadas' => [],
            'feeds' => [],
            'feedPrincipal' => [],
            'itemsDestacados' => [null, null, null, null],
            'insightPrincipal' => [
                'value' => '40+',
                'label' => 'Esta semana',
                'title' => 'Pedidos de los favoritos',
                'text' => 'Los platos más pedidos por nuestra comunidad.',
            ],
        ];
    }

    private static function obtenerRecomendaciones(PDO $pdo): array
    {
        $productosBase = 'SELECT m.id_menu_item, m.nombre, m.descripcion, m.precio,
                                 m.precio_promocion, m.on_promo, m.imagen_url,
                                 n.id_negocio, n.nombre AS restaurant,
                                 ROUND(COALESCE(AVG(c.puntuacion), 4.8), 1) AS rating
                          FROM menu_items m
                          JOIN negocios n ON n.id_negocio = m.id_negocio
                          LEFT JOIN calificacion c ON c.id_negocio = n.id_negocio';

        $masPedidos = $pdo->query(
            'SELECT m.id_menu_item, m.nombre, m.descripcion, m.precio,
                    m.precio_promocion, m.on_promo, m.imagen_url,
                    n.id_negocio, n.nombre AS restaurant,
                    ROUND(COALESCE(r.rating, 4.8), 1) AS rating,
                    COALESCE(dp.total_pedidos, 0) AS total_pedidos
             FROM menu_items m
             JOIN negocios n ON n.id_negocio = m.id_negocio
             LEFT JOIN (
                 SELECT id_menu_item, SUM(cantidad) AS total_pedidos
                 FROM detalle_pedido
                 GROUP BY id_menu_item
             ) dp ON dp.id_menu_item = m.id_menu_item
             LEFT JOIN (
                 SELECT id_negocio, AVG(puntuacion) AS rating
                 FROM calificacion
                 GROUP BY id_negocio
             ) r ON r.id_negocio = n.id_negocio
             ORDER BY total_pedidos DESC, m.id_menu_item ASC
             LIMIT 4'
        )->fetchAll(PDO::FETCH_ASSOC);

        $recientes = $pdo->query(
            $productosBase . '
             GROUP BY m.id_menu_item, m.nombre, m.descripcion, m.precio,
                      m.precio_promocion, m.on_promo, m.imagen_url,
                      n.id_negocio, n.nombre
             ORDER BY m.id_menu_item DESC
             LIMIT 4'
        )->fetchAll(PDO::FETCH_ASSOC);

        $tendencias = $pdo->query(
            $productosBase . '
             WHERE m.on_promo = TRUE OR m.precio_promocion IS NOT NULL
             GROUP BY m.id_menu_item, m.nombre, m.descripcion, m.precio,
                      m.precio_promocion, m.on_promo, m.imagen_url,
                      n.id_negocio, n.nombre
             ORDER BY m.precio_promocion ASC, m.id_menu_item DESC
             LIMIT 4'
        )->fetchAll(PDO::FETCH_ASSOC);

        $totalPedidos = (int) $pdo->query(
            'SELECT COALESCE(SUM(cantidad), 0) FROM detalle_pedido'
        )->fetchColumn();

        $catalogo = [];
        $feedPrincipal = self::construirFeed(
            $masPedidos,
            $catalogo,
            '25–35 min',
            ['Más pedido esta semana', 'Segundo favorito', 'Completa el podio', 'Favorito de la comunidad'],
            ['#1', '#2', '#3', '#4']
        );
        $feedRecientes = self::construirFeed(
            $recientes,
            $catalogo,
            '20–30 min',
            ['Llegó recientemente', 'Recién agregado', 'Nuevo en el menú', 'De temporada'],
            ['Nuevo', 'Fresco', 'Destacado', 'Especial']
        );
        $feedTendencias = self::construirFeed(
            $tendencias,
            $catalogo,
            '15–25 min',
            ['La mejor promo', 'En tendencia', 'Favorito consciente', 'Subiendo rápido'],
            [],
            true
        );

        $feeds = [
            [
                'items' => $feedPrincipal,
                'insight' => [
                    'value' => $totalPedidos > 0 ? $totalPedidos . '+' : '40+',
                    'label' => 'Esta semana',
                    'title' => 'Pedidos de los favoritos',
                    'text' => 'Los bowls y platos frescos lideran las elecciones de la comunidad.',
                ],
            ],
            [
                'items' => $feedRecientes,
                'insight' => [
                    'value' => (string) count($recientes),
                    'label' => 'Últimos días',
                    'title' => 'Platos nuevos',
                    'text' => 'Las cocinas locales siguen renovando sus menús cada semana.',
                ],
            ],
            [
                'items' => $feedTendencias,
                'insight' => [
                    'value' => '🔥 Promos',
                    'label' => 'Ahorro semanal',
                    'title' => 'Más sabores en oferta',
                    'text' => 'Disfruta de promociones y descuentos activos en platos seleccionados.',
                ],
            ],
        ];

        return [
            'categorias' => [['category' => 'Tendencias Shizen', 'items' => $catalogo]],
            'feeds' => $feeds,
            'feedPrincipal' => $feedPrincipal,
            'itemsDestacados' => array_slice(array_pad($catalogo, 4, null), 0, 4),
            'insightPrincipal' => $feeds[0]['insight'],
        ];
    }

    private static function construirFeed(
        array $filas,
        array &$catalogo,
        string $tiempo,
        array $etiquetas,
        array $rangos,
        bool $calcularDescuento = false
    ): array {
        $items = [];

        foreach ($filas as $indice => $fila) {
            $item = self::formatearProducto($fila, $tiempo);
            $catalogo[] = $item;

            if ($calcularDescuento) {
                $descuento = 0;
                if ($item['originalPrice'] && $item['originalPrice'] > $item['price']) {
                    $descuento = (int) round(
                        (($item['originalPrice'] - $item['price']) / $item['originalPrice']) * 100
                    );
                }
                $rango = $descuento > 0 ? '-' . $descuento . '%' : '+35%';
            } else {
                $rango = $rangos[$indice] ?? ($indice === 0 ? 'Nuevo' : 'Nuevo');
            }

            $items[] = [
                'name' => $item['name'],
                'rank' => $rango,
                'label' => $etiquetas[$indice] ?? 'Recién llegado',
            ];
        }

        return $items;
    }

    private static function formatearProducto(array $fila, string $tiempo): array
    {
        $tienePromocion = !empty($fila['on_promo'])
            && !empty($fila['precio_promocion'])
            && (float) $fila['precio_promocion'] < (float) $fila['precio'];
        $precio = $tienePromocion ? (float) $fila['precio_promocion'] : (float) $fila['precio'];

        return [
            'id' => (int) $fila['id_menu_item'],
            'name' => (string) $fila['nombre'],
            'restaurant' => (string) $fila['restaurant'],
            'businessId' => (int) $fila['id_negocio'],
            'rating' => number_format((float) $fila['rating'], 1),
            'time' => $tiempo,
            'img' => resolverImagenUrl($fila['imagen_url'] ?? ''),
            'price' => $precio,
            'originalPrice' => $tienePromocion ? (float) $fila['precio'] : null,
            'description' => (string) ($fila['descripcion'] ?: 'Deliciosa opción 100% plant-based elaborada con ingredientes frescos y conscientes.'),
        ];
    }

    private static function datosRecomendacionesVacios(): array
    {
        return [
            'categorias' => [],
            'feeds' => [],
            'feedPrincipal' => [],
            'itemsDestacados' => [null, null, null, null],
            'insightPrincipal' => [
                'value' => '40+',
                'label' => 'Esta semana',
                'title' => 'Pedidos de los favoritos',
                'text' => 'Los platos más pedidos por nuestra comunidad.',
            ],
        ];
    }
}
