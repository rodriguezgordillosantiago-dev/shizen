<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/ban_guard.php';
shizen_repartidor_bloquear_si_baneado();
?>
<div id="chat-root"></div>
<script src="../js/chat.js"></script>
<script>
  initChat();
</script>