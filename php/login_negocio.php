<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/ban_guard.php';
shizen_bloquear_si_baneado();
header('Location: /shizennegocio/php/login.php');
exit;