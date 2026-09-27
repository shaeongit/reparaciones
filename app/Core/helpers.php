<?php
/**
 * Funciones auxiliares globales para las vistas.
 */
declare(strict_types=1);

/** Escapa una cadena para HTML. Úsala SIEMPRE al imprimir datos. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Devuelve la URL completa a una ruta interna. */
function url(string $ruta = ''): string
{
    $base = rtrim(\App\Core\Config::get('APP_URL', ''), '/');
    return $base . '/' . ltrim($ruta, '/');
}

/** Formatea una fecha MySQL a formato español. */
function fecha(?string $valor, bool $conHora = true): string
{
    if ($valor === null || $valor === '') {
        return '';
    }
    $ts = strtotime($valor);
    return $ts === false ? '' : date($conHora ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

/** Formatea un importe con dos decimales y símbolo de euro. */
function euros($valor): string
{
    return number_format((float) $valor, 2, ',', '.') . ' €';
}

/** Campo oculto con el token CSRF para incluir en cada formulario. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Csrf::token()) . '">';
}
