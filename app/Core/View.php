<?php
declare(strict_types=1);

namespace App\Core;

/** Renderiza vistas PHP (app/Views) dentro de un layout. Las vistas escapan con e(). */
final class View
{
    /** @param string|null $layout Nombre del layout o null para no usar ninguno. */
    public static function render(string $vista, array $datos = [], ?string $layout = 'layout'): string
    {
        $contenido = self::parcial($vista, $datos);
        if ($layout === null) {
            return $contenido;
        }
        $datos['contenido'] = $contenido;
        return self::parcial($layout, $datos);
    }

    public static function parcial(string $vista, array $datos = []): string
    {
        $ruta = dirname(__DIR__) . '/Views/' . $vista . '.php';
        if (!is_file($ruta)) {
            throw new \RuntimeException('Vista no encontrada: ' . $vista);
        }
        extract($datos, EXTR_SKIP);
        ob_start();
        include $ruta;
        return (string) ob_get_clean();
    }
}
