<?php
declare(strict_types=1);

namespace App\Core;

/** Sesión con cookies seguras (HttpOnly, SameSite, Secure en HTTPS) y mensajes flash. */
final class Session
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
            return;
        }
        $segura = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_name((string) Config::get('SESSION_NAME', 'repsession'));
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'secure' => $segura, 'httponly' => true, 'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** @return mixed */
    public static function get(string $clave, $porDefecto = null)
    {
        return $_SESSION[$clave] ?? $porDefecto;
    }

    /** @param mixed $valor */
    public static function set(string $clave, $valor): void
    {
        $_SESSION[$clave] = $valor;
    }

    public static function borrar(string $clave): void
    {
        unset($_SESSION[$clave]);
    }

    public static function regenerar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destruir(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            session_destroy();
        }
    }

    public static function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    /** Devuelve y vacía los mensajes flash. @return array<int,array{tipo:string,mensaje:string}> */
    public static function obtenerFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }
}
