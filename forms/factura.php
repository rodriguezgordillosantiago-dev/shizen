<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <base href="../">
    <title>Shizen · Factura de compra <?= facturaEscapar($f['numero']) ?></title>
    <link rel="stylesheet" href="css/styles.css?v=20261130-central-report">
    <link rel="stylesheet" href="css/nav.css?v=20260930-ingreso-icon-1">
    <link rel="stylesheet" href="css/modals.css?v=20261003-rating-fix-1">
    <link rel="stylesheet" href="css/orders.css?v=20261003-5steps-1">
    <link rel="stylesheet" href="css/factura.css">
</head>

<body>
    <?php include __DIR__ . '/navegacion.php'; ?>
    <div class="factura-nav no-print">
        <?php include __DIR__ . '/boton_volver.php'; ?>
        <button class="btn-print" type="button" onclick="window.print()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Imprimir / Guardar PDF
        </button>
    </div>
    <main class="page">
        <img id="marca" src="<?= facturaEscapar($logo) ?>" alt="">
        <header>
            <img src="<?= facturaEscapar($logo) ?>" alt="Shizen Food">
            <div class="meta">
                <h1>Factura de compra</h1>
                <p>N.º <?= facturaEscapar($f['numero']) ?></p>
                <p>Fecha: <?= facturaEscapar($fechaFactura) ?></p>
                <p>Bogotá, D.C., Colombia</p>
            </div>
        </header>

        <section class="info">
            <div><label>Cliente</label>
                <div><?= facturaEscapar($f['cliente']) ?></div>
            </div>
            <div><label>Negocio</label>
                <div><?= facturaEscapar($f['negocio']) ?></div>
            </div>
            <div><label>N.º de pedido</label>
                <div><?= facturaEscapar($f['pedido']) ?></div>
            </div>
            <div><label>ID del repartidor</label>
                <div><?= facturaEscapar($f['repartidor']) ?></div>
            </div>
            <div><label>Hora de entrega</label>
                <div><?= facturaEscapar($f['hora']) ?></div>
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>Plato</th>
                    <th class="r q">Cant.</th>
                    <th class="r m">Precio unit.</th>
                    <th class="r m">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($f['items'] as $i): ?>
                    <tr>
                        <td><?= facturaEscapar($i['plato']) ?></td>
                        <td class="r q"><?= (int) $i['cantidad'] ?></td>
                        <td class="r m"><?= facturaFormatearPrecio($i['precio']) ?></td>
                        <td class="r m"><?= facturaFormatearPrecio($i['cantidad'] * $i['precio']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="r">Total (COP)</td>
                    <td class="r"><?= facturaFormatearPrecio($total) ?></td>
                </tr>
            </tfoot>
        </table>

        <div id="qr"><?php if ($f['qr']): ?><img src="<?= facturaEscapar($f['qr']) ?>" alt="QR"><?php endif; ?></div>

        <footer>
            <span>Shizen Food · Bogotá, Colombia</span>
            <span>Generado el <?= facturaEscapar($hoy) ?></span>
        </footer>
    </main>
</body>

</html>