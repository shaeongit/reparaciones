<?php
/**
 * Front controller: único punto de entrada de la aplicación.
 * Apache reescribe todas las peticiones hacia este fichero (ver .htaccess).
 */
declare(strict_types=1);

// Servidor de desarrollo (php -S): servir directamente los ficheros estáticos
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Core/autoload.php';

use App\Core\App;

$app = new App();
$app->ejecutar();
