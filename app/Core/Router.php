<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router minimalista: asocia METODO + patrón con Controlador::accion.
 * Los segmentos {nombre} se capturan y se pasan como argumentos a la acción.
 */
final class Router
{
    /** @var array<int,array{metodo:string,regex:string,controlador:string,accion:string}> */
    private $rutas = [];

    public function get(string $patron, string $controlador, string $accion): void
    {
        $this->anadir('GET', $patron, $controlador, $accion);
    }

    public function post(string $patron, string $controlador, string $accion): void
    {
        $this->anadir('POST', $patron, $controlador, $accion);
    }

    private function anadir(string $metodo, string $patron, string $controlador, string $accion): void
    {
        $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '([^/]+)', rtrim($patron, '/') ?: '/') . '$#';
        $this->rutas[] = compact('metodo', 'regex', 'controlador', 'accion');
    }

    /** @return array{controlador:string,accion:string,parametros:array}|null */
    public function resolver(string $metodo, string $ruta): ?array
    {
        foreach ($this->rutas as $r) {
            if ($r['metodo'] === $metodo && preg_match($r['regex'], $ruta, $m)) {
                array_shift($m);
                return ['controlador' => $r['controlador'], 'accion' => $r['accion'], 'parametros' => array_map('urldecode', $m)];
            }
        }
        return null;
    }
}
