<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('SHIZEN_REPARTIDOR_SESSION');
    session_start();
}

require_once __DIR__ . '/../auth/ban_guard.php';
shizen_repartidor_bloquear_si_baneado();

$idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
if ($idUsuario <= 0 || strtolower((string) ($_SESSION['usuario_rol'] ?? '')) !== 'repartidor') {
    http_response_code(401);
    exit('Debes iniciar sesión como repartidor.');
}

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(503);
    exit('No están instaladas las dependencias para generar el PDF.');
}

require_once $autoload;
require_once __DIR__ . '/../BD/conexion.php';

function facturaRepartidorFecha(string $valor): ?DateTimeImmutable
{
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    $errores = DateTimeImmutable::getLastErrors();

    if (
        !$fecha ||
        ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0)) ||
        $fecha->format('Y-m-d') !== $valor
    ) {
        return null;
    }

    return $fecha;
}

function facturaRepartidorEscapar(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function facturaRepartidorDinero(mixed $valor): string
{
    return '$ ' . number_format((float) $valor, 0, ',', '.') . ' COP';
}

function facturaRepartidorFechaHora(?string $valor): string
{
    if (!$valor) {
        return 'No registrada';
    }

    $timestamp = strtotime($valor);
    return $timestamp === false ? 'No registrada' : date('d/m/Y H:i', $timestamp);
}

$desde = facturaRepartidorFecha((string) ($_GET['desde'] ?? ''));
$hasta = facturaRepartidorFecha((string) ($_GET['hasta'] ?? ''));
if (!$desde || !$hasta || $desde > $hasta || $desde->diff($hasta)->days > 365) {
    http_response_code(422);
    exit('Selecciona un rango válido de hasta 366 días.');
}

$conn = obtenerConexion();
$stmt = $conn->prepare(
    'SELECT r.id_repartidor, r.nombre, r.apellido, r.cedula, r.vehiculo, u.email
       FROM repartidor r
       JOIN usuario u ON u.id_usuario = r.id_usuario
      WHERE r.id_usuario = ?'
);
$stmt->execute([$idUsuario]);
$repartidor = $stmt->fetch();

if (!$repartidor) {
    http_response_code(404);
    exit('No se encontró el perfil del repartidor.');
}

$hastaExclusivo = $hasta->modify('+1 day')->format('Y-m-d');
$stmt = $conn->prepare(
    'SELECT e.id_entrega, e.fecha_asignacion, e.fecha_entrega, c.id_pedido, c.total,
            p.descripcion, n.nombre AS negocio
       FROM entrega e
       JOIN compra c ON c.id_compra = e.id_compra
       JOIN pedido p ON p.id_pedido = c.id_pedido
       LEFT JOIN negocios n ON n.id_negocio = p.id_negocio
      WHERE e.id_repartidor = :repartidor
        AND e.fecha_entrega >= CAST(:desde AS date)
        AND e.fecha_entrega < CAST(:hasta AS date)
      ORDER BY e.fecha_entrega, e.id_entrega'
);
$stmt->execute([
    'repartidor' => (int) $repartidor['id_repartidor'],
    'desde' => $desde->format('Y-m-d'),
    'hasta' => $hastaExclusivo,
]);
$completados = $stmt->fetchAll();

$stmt = $conn->prepare(
    'SELECT e.id_entrega, e.estado, e.fecha_asignacion, c.id_pedido, p.descripcion,
            n.nombre AS negocio
       FROM entrega e
       JOIN compra c ON c.id_compra = e.id_compra
       JOIN pedido p ON p.id_pedido = c.id_pedido
       LEFT JOIN negocios n ON n.id_negocio = p.id_negocio
      WHERE e.id_repartidor = :repartidor
        AND e.fecha_entrega IS NULL
        AND e.fecha_asignacion >= CAST(:desde AS date)
        AND e.fecha_asignacion < CAST(:hasta AS date)
      ORDER BY e.fecha_asignacion, e.id_entrega'
);
$stmt->execute([
    'repartidor' => (int) $repartidor['id_repartidor'],
    'desde' => $desde->format('Y-m-d'),
    'hasta' => $hastaExclusivo,
]);
$noCompletados = $stmt->fetchAll();

$totalReferencia = 0.0;
$tiempoOperativoSegundos = 0;
$filasCompletadas = '';
foreach ($completados as $entrega) {
    $totalEntrega = (float) $entrega['total'];
    $totalReferencia += $totalEntrega;

    $asignacion = !empty($entrega['fecha_asignacion']) ? strtotime((string) $entrega['fecha_asignacion']) : false;
    $finalizacion = !empty($entrega['fecha_entrega']) ? strtotime((string) $entrega['fecha_entrega']) : false;
    if ($asignacion !== false && $finalizacion !== false && $finalizacion >= $asignacion) {
        $tiempoOperativoSegundos += $finalizacion - $asignacion;
    }

    $filasCompletadas .= sprintf(
        '<tr><td>#%d</td><td>%s</td><td>%s</td><td>%s</td><td class="r">%s</td></tr>',
        (int) $entrega['id_pedido'],
        facturaRepartidorEscapar($entrega['negocio'] ?: 'Negocio Shizen'),
        facturaRepartidorEscapar($entrega['descripcion'] ?: 'Servicio de entrega'),
        facturaRepartidorEscapar(facturaRepartidorFechaHora($entrega['fecha_entrega'])),
        facturaRepartidorDinero($totalEntrega)
    );
}

$filasNoCompletadas = '';
foreach ($noCompletados as $entrega) {
    $filasNoCompletadas .= sprintf(
        '<tr><td>#%d</td><td>%s</td><td>%s</td><td>%s</td></tr>',
        (int) $entrega['id_pedido'],
        facturaRepartidorEscapar($entrega['negocio'] ?: 'Negocio Shizen'),
        facturaRepartidorEscapar($entrega['estado'] ?: 'Sin estado'),
        facturaRepartidorEscapar(facturaRepartidorFechaHora($entrega['fecha_asignacion']))
    );
}

if ($filasCompletadas === '') {
    $filasCompletadas = '<tr><td colspan="5" class="empty">No hay pedidos completados en este periodo.</td></tr>';
}
if ($filasNoCompletadas === '') {
    $filasNoCompletadas = '<tr><td colspan="4" class="empty">No hay pedidos no completados en este periodo.</td></tr>';
}

$horas = intdiv($tiempoOperativoSegundos, 3600);
$minutos = intdiv($tiempoOperativoSegundos % 3600, 60);
$tiempoOperativo = $horas . ' h ' . $minutos . ' min';
$numeroFactura = sprintf(
    'REP-%06d-%s-%s',
    (int) $repartidor['id_repartidor'],
    $desde->format('Ymd'),
    $hasta->format('Ymd')
);

$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
if (!preg_match('/\A[a-zA-Z0-9.\-\[\]:]+\z/', $host)) {
    http_response_code(400);
    exit('No se pudo crear el enlace de verificación del PDF.');
}
$esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$queryQr = http_build_query([
    'desde' => $desde->format('Y-m-d'),
    'hasta' => $hasta->format('Y-m-d'),
]);
$urlFactura = $esquema . '://' . $host . $_SERVER['SCRIPT_NAME'] . '?' . $queryQr;
$qr = (new chillerlan\QRCode\QRCode())->render($urlFactura);

$nombreCompleto = trim((string) $repartidor['nombre'] . ' ' . (string) $repartidor['apellido']);
$logoPath = __DIR__ . '/../assets/logo_negro.png';
$logoContents = file_get_contents($logoPath);
if ($logoContents === false) {
    http_response_code(500);
    exit('No se pudo cargar el logo oficial de Shizen.');
}
$logo = 'data:image/png;base64,' . base64_encode($logoContents);

$facturaCss = file_get_contents(__DIR__ . '/../pages/styles/factura.css');
if ($facturaCss === false) {
    http_response_code(500);
    exit('No se pudo cargar el diseño oficial de la factura.');
}

$html = sprintf(
    '<!doctype html>
     <html lang="es">
     <head>
       <meta charset="UTF-8">
       <style>%s</style>
     </head>
     <body>
       <main class="page">
         <img id="marca" src="%s" alt="">
         <header>
           <img src="%s" alt="Shizen Food">
           <div class="meta">
             <h1>Factura de actividad</h1>
             <p>N.º %s</p>
             <p>Periodo: %s al %s</p>
             <p>Bogot&aacute;, D.C., Colombia</p>
           </div>
         </header>

         <table class="info-table">
           <tbody>
             <tr>
               <td><label>Repartidor</label><div class="info-value">%s</div></td>
               <td><label>ID del repartidor</label><div class="info-value">#%d</div></td>
               <td><label>Identificaci&oacute;n</label><div class="info-value">%s</div></td>
             </tr>
             <tr>
               <td><label>Veh&iacute;culo</label><div class="info-value">%s</div></td>
               <td><label>Correo</label><div class="info-value">%s</div></td>
               <td><label>Generada el</label><div class="info-value">%s</div></td>
             </tr>
           </tbody>
         </table>

         <table class="summary">
           <tbody>
             <tr>
               <td><small>Pedidos completados</small><strong>%d</strong></td>
               <td><small>Ganancias reportadas*</small><strong>%s</strong></td>
               <td><small>Pedidos no completados</small><strong>%d</strong></td>
             </tr>
             <tr><td colspan="3"><small>Tiempo operativo acumulado**</small><strong>%s</strong></td></tr>
           </tbody>
         </table>

         <h2 class="section-title">Pedidos completados</h2>
         <table>
         <thead><tr><th>Pedido</th><th>Negocio</th><th>Detalle</th><th>Entrega</th><th class="r">Valor</th></tr></thead>
         <tbody>%s</tbody>
         <tfoot><tr><td colspan="4" class="r">Total de referencia</td><td class="r">%s</td></tr></tfoot>
       </table>
       <h2 class="section-title">Pedidos no completados</h2>
       <table>
         <thead><tr><th>Pedido</th><th>Negocio</th><th>Estado</th><th>Asignaci&oacute;n</th></tr></thead>
         <tbody>%s</tbody>
       </table>
       <div class="invoice-notes">
         <p>* El valor corresponde al total de compra de cada pedido completado; no representa una comisi&oacute;n registrada del repartidor.</p>
         <p>** El tiempo suma desde la asignaci&oacute;n hasta la entrega; no equivale a horas de turno.</p>
         <p>Documento informativo; no reemplaza una factura electr&oacute;nica validada por la DIAN.</p>
       </div>
       <div id="qr"><img src="%s" alt="QR para volver a descargar esta factura"></div>
       <footer>
         <span>Shizen Food &middot; Bogot&aacute;, Colombia</span>
         <span>Generada el %s</span>
       </footer>
       </main>
     </body>
     </html>',
    $facturaCss,
    facturaRepartidorEscapar($logo),
    facturaRepartidorEscapar($logo),
    facturaRepartidorEscapar($numeroFactura),
    facturaRepartidorEscapar($desde->format('d/m/Y')),
    facturaRepartidorEscapar($hasta->format('d/m/Y')),
    facturaRepartidorEscapar($nombreCompleto),
    (int) $repartidor['id_repartidor'],
    facturaRepartidorEscapar($repartidor['cedula']),
    facturaRepartidorEscapar($repartidor['vehiculo']),
    facturaRepartidorEscapar($repartidor['email']),
    date('d/m/Y H:i'),
    count($completados),
    facturaRepartidorEscapar(facturaRepartidorDinero($totalReferencia)),
    count($noCompletados),
    facturaRepartidorEscapar($tiempoOperativo),
    $filasCompletadas,
    facturaRepartidorEscapar(facturaRepartidorDinero($totalReferencia)),
    $filasNoCompletadas,
    facturaRepartidorEscapar($qr),
    date('d/m/Y H:i')
);

$options = new Dompdf\Options();
$options->setDefaultFont('DejaVu Sans');
$options->setDefaultMediaType('print');
$options->setIsRemoteEnabled(false);
$dompdf = new Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream(
    'factura-repartidor-' . (int) $repartidor['id_repartidor'] . '-' . $desde->format('Ymd') . '-' . $hasta->format('Ymd') . '.pdf',
    ['Attachment' => true]
);
