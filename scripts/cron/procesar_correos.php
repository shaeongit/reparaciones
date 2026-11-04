<?php
/** R13F01: envía los correos pendientes de la cola. Cron recomendado: cada 5 minutos. */
require __DIR__ . '/_comun.php';

[$ok, $ko] = \App\Services\CorreoService::procesarCola();
cron_log("correos enviados: $ok, fallidos: $ko");
