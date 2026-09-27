<?php
declare(strict_types=1);

namespace App\Core;

/** Envoltorio sencillo de la petición HTTP actual. */
final class Request
{
    public function metodo(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** Ruta solicitada, sin query string, sin el subdirectorio de la app y sin barra final. */
    public function ruta(): string
    {
        $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($base !== '' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
        return '/' . trim($uri, '/');
    }

    /** @return mixed */
    public function get(string $clave, $porDefecto = null)
    {
        return $_GET[$clave] ?? $porDefecto;
    }

    /** Valor POST (recortado si es cadena). @return mixed */
    public function post(string $clave, $porDefecto = null)
    {
        $v = $_POST[$clave] ?? $porDefecto;
        return is_string($v) ? trim($v) : $v;
    }

    public function postInt(string $clave, int $porDefecto = 0): int
    {
        $v = $_POST[$clave] ?? null;
        return is_numeric($v) ? (int) $v : $porDefecto;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
