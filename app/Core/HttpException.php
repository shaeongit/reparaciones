<?php
declare(strict_types=1);

namespace App\Core;

/** Excepción que se traduce en una respuesta HTTP con código de error (403, 404...). */
final class HttpException extends \RuntimeException
{
    public function __construct(int $codigo, string $mensaje = '')
    {
        parent::__construct($mensaje, $codigo);
    }
}
