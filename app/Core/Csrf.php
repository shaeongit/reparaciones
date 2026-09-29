<?php
declare(strict_types=1);

namespace App\Core;

/** Token CSRF único por sesión. Todo formulario POST lo incluye con csrf_field(). */
final class Csrf
{
    public static function token(): string
    {
        $t = Session::get('_csrf');
        if (!is_string($t) || $t === '') {
            $t = bin2hex(random_bytes(32));
            Session::set('_csrf', $t);
        }
        return $t;
    }

    /** @param mixed $recibido */
    public static function validar($recibido): bool
    {
        $esperado = Session::get('_csrf');
        return is_string($recibido) && is_string($esperado) && hash_equals($esperado, $recibido);
    }
}
