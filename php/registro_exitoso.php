<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/ban_guard.php';
shizen_bloquear_si_baneado();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Registro exitoso | Shizen</title>
  <link rel="stylesheet" href="../css/styles.css">
  <link rel="stylesheet" href="../css/registro_base.css">
</head>
<body>
  <main>
    <div class="join-page success-page">
      <div class="join-right">
        <div class="join-form-wrap success-state">
          <div class="success-icon">🎉</div>
          <h3>Registro completado</h3>
          <p>Bienvenido a la familia Shizen.</p>
          <a class="btn-primary-full" href="../index.php">Volver al inicio</a>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
