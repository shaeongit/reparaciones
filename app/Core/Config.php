<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Carga la configuración desde el fichero .env (clave=valor) y la expone
 * mediante Config::get('CLAVE', valorPorDefecto).
 */
final class Config
{
    /** @var array<string,string> */
    private static $valores = [];

    public static function cargar(string $rutaEnv): void
    {
        if (!is_file($rutaEnv)) {
            throw new \RuntimeException('No existe el fichero de configuración ' . $rutaEnv . '. Copia .env.example a .env');
        }
        foreach (file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) {
                continue;
            }
            [$clave, $valor] = explode('=', $linea, 2);
            self::$valores[trim($clave)] = self::limpiarValor($valor);
        }
    }

    /**
     * Valor sin comillas envolventes. Si no va entre comillas, se ignora lo que sigue a un
     * " #" (comentario al final de la línea): MAIL_SECURE=   # vacío  ->  "".
     */
    private static function limpiarValor(string $valor): string
    {
        $valor = trim($valor);
        if ($valor !== '' && ($valor[0] === '"' || $valor[0] === "'")) {
            $fin = strpos($valor, $valor[0], 1);
            return $fin === false ? substr($valor, 1) : substr($valor, 1, $fin - 1);
        }
        if ($valor !== '' && $valor[0] === '#') {
            return '';
        }
        $pos = strpos($valor, ' #');
        if ($pos === false) {
            $pos = strpos($valor, "\t#");
        }
        return trim($pos === false ? $valor : substr($valor, 0, $pos));
    }

    /** @return mixed */
    public static function get(string $clave, $porDefecto = null)
    {
        return self::$valores[$clave] ?? $porDefecto;
    }

    public static function bool(string $clave, bool $porDefecto = false): bool
    {
        $v = self::get($clave);
        if ($v === null) {
            return $porDefecto;
        }
        return in_array(strtolower((string) $v), ['1', 'true', 'si', 'sí', 'yes', 'on'], true);
    }
}
