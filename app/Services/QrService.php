<?php
declare(strict_types=1);

namespace App\Services;

/**
 * R09: genera códigos QR como SVG (sin depender de la extensión GD) a partir
 * de la matriz que devuelve phpqrcode. El contenido es la URL pública de la
 * reparación con su código opaco: nunca datos del cliente.
 */
final class QrService
{
    public static function urlReparacion(string $codigoPublico): string
    {
        return url('r/' . $codigoPublico);
    }

    /** QR como <img> con el SVG embebido en data URI (es lo que Dompdf renderiza en los PDF). */
    public static function img(string $contenido, int $tamano = 120): string
    {
        return sprintf('<img src="data:image/svg+xml;base64,%s" width="%d" height="%d" alt="QR">',
            base64_encode(self::svg($contenido, $tamano)), $tamano, $tamano);
    }

    /** Devuelve el QR como <svg> listo para incrustar (tamaño en px). */
    public static function svg(string $contenido, int $tamano = 160): string
    {
        // phpqrcode es una librería antigua: silenciamos sus avisos de obsolescencia en PHP 8
        // y capturamos cualquier salida para que nunca rompa las cabeceras HTTP de un PDF.
        $nivel = error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
        ob_start();
        try {
            require_once BASE_PATH . '/lib/phpqrcode/phpqrcode.php';
            $filas = \QRcode::text($contenido, false, QR_ECLEVEL_M);
        } finally {
            ob_end_clean();
            error_reporting($nivel);
        }
        $n = count($filas);
        $margen = 2;
        $modulo = $tamano / ($n + 2 * $margen);   // tamaño de cada módulo en px
        $f = function (float $v): string { return rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.'); };
        $svg = sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" shape-rendering="crispEdges">', $tamano, $tamano, $tamano, $tamano);
        $svg .= '<rect width="100%" height="100%" fill="#fff"/>';
        foreach ($filas as $y => $fila) {
            $x = 0;
            while ($x < $n) {               // agrupa módulos consecutivos en un solo rect
                if ($fila[$x] === '1') {
                    $inicio = $x;
                    while ($x < $n && $fila[$x] === '1') { $x++; }
                    $svg .= sprintf('<rect x="%s" y="%s" width="%s" height="%s" fill="#000"/>',
                        $f(($inicio + $margen) * $modulo), $f(($y + $margen) * $modulo), $f(($x - $inicio) * $modulo), $f($modulo));
                } else {
                    $x++;
                }
            }
        }
        return $svg . '</svg>';
    }
}
