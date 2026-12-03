<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('SHIZEN_REPARTIDOR_SESSION');
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $respond = static function (int $status, array $payload): void {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    };

    if (isset($_POST['action']) && $_POST['action'] !== 'crear_ticket_baneo') {
        $respond(400, ['error' => 'Acción de soporte no válida.']);
    }

    $userId = (int) ($_SESSION['id_usuario'] ?? 0);
    if ($userId <= 0 || strtolower((string) ($_SESSION['usuario_rol'] ?? '')) !== 'repartidor') {
        $respond(401, ['error' => 'Inicia sesión como repartidor para contactar a soporte.']);
    }

    $sessionToken = $_SESSION['csrf_token'] ?? null;
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($sessionToken) || !is_string($submittedToken)
        || !hash_equals($sessionToken, $submittedToken)) {
        $respond(403, ['error' => 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.']);
    }

    $tipo = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';
    $correoInput = is_string($_POST['correo'] ?? null) ? trim($_POST['correo']) : '';
    $correo = filter_var($correoInput, FILTER_VALIDATE_EMAIL);
    $descripcion = is_string($_POST['descripcion'] ?? null) ? trim($_POST['descripcion']) : '';
    $longitudDescripcion = preg_match_all('/./us', $descripcion);
    $tiposSoporte = [
        'injusto' => 'Revisión de suspensión',
        'apelar' => 'Apelación de suspensión',
        'pregunta' => 'Consulta sobre suspensión',
        'otro' => 'Otro motivo de soporte',
    ];

    if (!isset($tiposSoporte[$tipo]) || $correo === false
        || $longitudDescripcion === false || $longitudDescripcion < 20 || $longitudDescripcion > 1000) {
        $respond(422, ['error' => 'Revisa el tipo, el correo y escribe al menos 20 caracteres.']);
    }

    $ticketDescription = sprintf(
        "Solicitud desde cuenta suspendida\nTipo: %s\nCorreo de contacto: %s\n\n%s",
        $tiposSoporte[$tipo],
        $correo,
        $descripcion
    );

    try {
        require_once __DIR__ . '/../BD/conexion.php';
        $db = obtenerConexion();
        $db->beginTransaction();

        $ticketStmt = $db->prepare(
            'INSERT INTO ticket (id_usuario, id_pedido, asunto, descripcion)
             VALUES (:usuario, NULL, :asunto, :descripcion)
             RETURNING id_ticket'
        );
        $ticketStmt->execute([
            'usuario' => $userId,
            'asunto' => $tiposSoporte[$tipo],
            'descripcion' => $ticketDescription,
        ]);
        $ticketId = (int) $ticketStmt->fetchColumn();

        $conversationStmt = $db->prepare(
            "INSERT INTO conversacion (tipo, id_ticket, id_pedido)
             VALUES ('SOPORTE', :ticket, NULL)
             RETURNING id_conversacion"
        );
        $conversationStmt->execute(['ticket' => $ticketId]);
        $conversationId = (int) $conversationStmt->fetchColumn();

        $db->prepare(
            'INSERT INTO conversacion_participante (id_conversacion, id_usuario)
             VALUES (:conversacion, :usuario)'
        )->execute(['conversacion' => $conversationId, 'usuario' => $userId]);

        $db->prepare(
            'INSERT INTO mensaje (id_conversacion, id_remitente, contenido)
             VALUES (:conversacion, :remitente, :contenido)'
        )->execute([
            'conversacion' => $conversationId,
            'remitente' => $userId,
            'contenido' => $ticketDescription,
        ]);
        $db->commit();

        $respond(201, ['success' => true, 'mensaje' => 'Tu solicitud fue enviada a soporte.']);
    } catch (PDOException $exception) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Error al crear un ticket desde una cuenta de repartidor suspendida: ' . $exception->getMessage());
        $respond(500, ['error' => 'No se pudo crear el ticket. Inténtalo más tarde.']);
    }
}
$motivoBaneo = trim((string) ($motivoBaneo ?? ''));
if ($motivoBaneo === '') {
    $motivoBaneo = 'No especificado';
}
$fechaBaneo = trim((string) ($fechaBaneo ?? ''));
$fechaExpiracionBaneo = trim((string) ($fechaExpiracionBaneo ?? ''));
$inicioSuspension = $fechaBaneo !== '' ? strtotime($fechaBaneo) : false;
$finSuspension = $fechaExpiracionBaneo !== '' ? strtotime($fechaExpiracionBaneo . ' +1 day') : false;
$esBaneoTemporal = $finSuspension !== false;
$duracionBaneo = 'No disponible';
if ($esBaneoTemporal && $inicioSuspension !== false && $finSuspension > $inicioSuspension) {
    $horasSuspension = max(1, (int) round(($finSuspension - $inicioSuspension) / 3600));
    $diasSuspension = max(1, (int) round(($finSuspension - $inicioSuspension) / 86400));
    $duracionBaneo = $horasSuspension >= 24
        ? $diasSuspension . ($diasSuspension === 1 ? ' día' : ' días')
        : $horasSuspension . ($horasSuspension === 1 ? ' hora' : ' horas');
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cuenta suspendida | Shizen Repartidor</title>
  <link rel="stylesheet" href="/shizen_repartidor/pages/styles/styles.css?v=20261009-final">
  <link rel="stylesheet" href="/shizen_repartidor/pages/styles/baneo.css?v=9">
</head>
<body>
  <div class="pantalla pantalla-marco">
  <header>
    <img src="/shizen_repartidor/assets/shizen-color.png" alt="Shizen Food">
  </header>

  <main>
    <div class="mascota">
      <img src="/shizen_repartidor/assets/mascota-baneo-repartidor.gif?v=3" alt="Mascota de Shizen repartiendo en bicicleta">
    </div>

    <section class="contenido" aria-labelledby="ban-title">
      <div class="estado" role="status">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="9"/>
          <path d="M5.6 5.6l12.8 12.8"/>
        </svg>
        <span><?= $esBaneoTemporal ? 'Suspensión temporal' : 'Cuenta suspendida' ?></span>
      </div>

      <?php if ($esBaneoTemporal): ?>
        <h1 id="ban-title">Tu cuenta está <span>descansando</span>.</h1>
        <p class="descripcion">Detectamos actividad que no cumple con los términos de uso de Shizen, así que pausamos tu cuenta por un tiempo. Se reactivará automáticamente cuando termine la cuenta regresiva.</p>

        <section class="reloj" id="reloj" data-fin="<?= (int) ($finSuspension * 1000) ?>" data-inicio="<?= $inicioSuspension !== false ? (int) ($inicioSuspension * 1000) : '' ?>" aria-label="Tiempo restante de la suspensión">
          <p class="reloj-titulo">Tu cuenta se reactiva en</p>
          <ul class="tiempo" role="timer" aria-live="off">
            <li id="li-d"><b id="d">00</b><span>días</span></li>
            <li><b id="h">00</b><span>horas</span></li>
            <li><b id="m">00</b><span>minutos</span></li>
            <li><b id="s">00</b><span>segundos</span></li>
          </ul>
          <div class="barra" id="barra" role="progressbar" aria-label="Progreso de la suspensión" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
            <i id="relleno"></i>
          </div>
          <p class="reactiva">Podrás volver a aceptar pedidos el <b><?= date('d/m/Y H:i', $finSuspension) ?></b></p>
        </section>
      <?php else: ?>
        <h1 id="ban-title">Tu cuenta está <span>en pausa</span>.</h1>
        <p class="descripcion">Detectamos actividad que no cumple con los términos de uso de Shizen. Mientras revisamos tu caso, no podrás aceptar ni gestionar pedidos de entrega desde la plataforma.</p>
      <?php endif; ?>

      <dl class="detalle">
        <div>
          <dt>Motivo</dt>
          <dd><?= htmlspecialchars($motivoBaneo, ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
        <?php if ($esBaneoTemporal): ?>
          <div>
            <dt>Duración</dt>
            <dd><?= htmlspecialchars($duracionBaneo, ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
        <?php endif; ?>
      </dl>

      <div class="acciones">
        <a class="btn btn-primario" href="#soporte">Contactar soporte</a>
        <a class="btn btn-secundario" href="/shizen_repartidor/php/logout.php">Cerrar sesión</a>
      </div>
    </section>
  </main>

  <dialog class="modal-soporte" id="modal-soporte" aria-labelledby="modal-titulo">
    <form class="form-soporte" id="form-soporte" action="/shizen_repartidor/pages/acceso_bloqueado.php" method="post" novalidate>
      <input type="hidden" name="action" value="crear_ticket_baneo">
      <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
      <div class="modal-cab">
        <div>
          <h2 id="modal-titulo">Contactar soporte</h2>
          <p>Cuéntanos qué pasó y revisaremos tu caso.</p>
        </div>
        <button type="button" class="cerrar" data-cerrar aria-label="Cerrar">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
      </div>

      <div class="campos">
        <div class="campo">
          <label for="f-tipo">¿Qué necesitas?</label>
          <select id="f-tipo" name="tipo" required>
            <option value="">Elige una opción</option>
            <option value="injusto">Creo que fue injusto o un error</option>
            <option value="apelar">Quiero apelar la decisión</option>
            <option value="pregunta">Tengo una pregunta sobre mi caso</option>
            <option value="otro">Otro</option>
          </select>
          <span class="error" id="e-tipo"></span>
        </div>

        <div class="campo">
          <label for="f-correo">Correo de contacto</label>
          <input type="email" id="f-correo" name="correo" autocomplete="email" placeholder="tucorreo@ejemplo.com" required>
          <span class="error" id="e-correo"></span>
        </div>

        <div class="campo">
          <label for="f-msg">Cuéntanos tu caso</label>
          <textarea id="f-msg" name="descripcion" maxlength="1000" required placeholder="Describe qué ocurrió y qué necesitas de nosotros."></textarea>
          <div class="fila-ayuda"><span class="error" id="e-msg"></span><span id="contador">0/1000</span></div>
        </div>

      </div>

      <p class="error-envio" id="e-envio" role="alert" hidden></p>

      <div class="modal-pie">
        <button type="button" class="btn btn-secundario" data-cerrar>Cancelar</button>
        <button type="submit" class="btn btn-primario" id="enviar">Crear ticket</button>
      </div>
    </form>
  </dialog>

  <footer><?= $esBaneoTemporal ? 'Tu cuenta se reactivará automáticamente al finalizar la suspensión.' : 'Si crees que se trata de un error, puedes apelar y revisaremos tu caso.' ?></footer>
  </div>
  <?php if ($esBaneoTemporal): ?>
    <script>
      (() => {
        const reloj = document.getElementById('reloj');
        const fin = Number(reloj.dataset.fin);
        const inicio = Number(reloj.dataset.inicio);
        const barra = document.getElementById('barra');
        const relleno = document.getElementById('relleno');
        let temporizador;

        if (!inicio || inicio >= fin) {
          barra.hidden = true;
        }

        const pad = (valor) => String(valor).padStart(2, '0');
        const actualizar = () => {
          const restante = Math.max(0, fin - Date.now());
          const progreso = inicio && inicio < fin
            ? Math.min(100, Math.max(0, ((Date.now() - inicio) / (fin - inicio)) * 100))
            : 0;
          const mostrarDias = restante >= 86400000;

          document.getElementById('li-d').hidden = !mostrarDias;
          document.querySelector('.tiempo').style.gridTemplateColumns = `repeat(${mostrarDias ? 4 : 3}, minmax(0, 1fr))`;
          document.getElementById('d').textContent = pad(Math.floor(restante / 86400000));
          document.getElementById('h').textContent = pad(Math.floor(restante / 3600000) % 24);
          document.getElementById('m').textContent = pad(Math.floor(restante / 60000) % 60);
          document.getElementById('s').textContent = pad(Math.floor(restante / 1000) % 60);
          relleno.style.width = `${progreso}%`;
          barra.setAttribute('aria-valuenow', String(Math.round(progreso)));

          if (restante === 0) {
            clearInterval(temporizador);
            window.location.reload();
          }
        };

        temporizador = window.setInterval(actualizar, 1000);
        actualizar();
      })();
    </script>
  <?php endif; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="/shizen_repartidor/js/modal-soporte.js?v=5"></script>
</body>
</html>
