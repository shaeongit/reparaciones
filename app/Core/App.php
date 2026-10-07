<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Arranque de la aplicación: configuración, sesión, rutas y despacho.
 */
final class App
{
    public function ejecutar(): void
    {
        Config::cargar(BASE_PATH . '/.env');
        date_default_timezone_set(Config::get('APP_TIMEZONE', 'Europe/Madrid'));
        $depurar = Config::get('APP_DEBUG', '0') === '1';
        ini_set('display_errors', $depurar ? '1' : '0');
        error_reporting(E_ALL);

        Session::iniciar();
        $request = new Request();
        $router = new Router();
        require BASE_PATH . '/config/rutas.php';

        try {
            $destino = $router->resolver($request->metodo(), $request->ruta());
            if ($destino === null) {
                throw new HttpException(404, 'Página no encontrada');
            }
            $clase = 'App\\Controllers\\' . $destino['controlador'];
            $controlador = new $clase($request);
            echo $controlador->{$destino['accion']}(...$destino['parametros']);
        } catch (HttpException $e) {
            $this->responderError($e->getCode(), $e->getMessage());
        } catch (\Throwable $e) {
            error_log($e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            $this->responderError(500, $depurar ? $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')' : 'Se ha producido un error interno.');
        }
    }

    private function responderError(int $codigo, string $mensaje): void
    {
        if ($codigo === 401) {
            header('Location: ' . url('login'));
            return;
        }
        http_response_code($codigo);
        echo View::render('errores/error', [
            'codigo'        => $codigo,
            'mensaje'       => $mensaje,
            'usuarioActual' => Auth::usuario(),
            'flash'         => [],
        ]);
    }
}
