<?php
/**
 * Autocargador PSR-4 propio: App\Core\Router -> app/Core/Router.php
 * No depende de Composer para que la aplicación funcione en servidores
 * con versiones antiguas de Composer.
 */
declare(strict_types=1);

spl_autoload_register(function (string $clase): void {
    $prefijo = 'App\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $relativo = substr($clase, strlen($prefijo));
    $fichero = BASE_PATH . '/app/' . str_replace('\\', '/', $relativo) . '.php';
    if (is_file($fichero)) {
        require $fichero;
    }
});

require BASE_PATH . '/app/Core/helpers.php';
