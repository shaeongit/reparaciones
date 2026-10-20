<?php
/** Arranque común de los scripts de cron: solo CLI, carga del autoload y de .env. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo puede ejecutarse desde la consola.\n");
}
define('BASE_PATH', dirname(__DIR__, 2));
require BASE_PATH . '/app/Core/autoload.php';
\App\Core\Config::cargar(BASE_PATH . '/.env');
date_default_timezone_set((string) \App\Core\Config::get('APP_TIMEZONE', 'Europe/Madrid'));

function cron_log(string $mensaje): void
{
    $linea = date('Y-m-d H:i:s') . ' ' . basename($_SERVER['SCRIPT_NAME']) . ': ' . $mensaje . "\n";
    echo $linea;
    file_put_contents(BASE_PATH . '/storage/logs/cron.log', $linea, FILE_APPEND);
}
