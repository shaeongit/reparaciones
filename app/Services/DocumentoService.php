<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use App\Models\Parametro;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * R08: generación de documentos PDF con Dompdf a partir de vistas en app/Views/pdf.
 * Los documentos comparten la cabecera con los datos de la empresa (parámetros).
 */
final class DocumentoService
{
    /** Renderiza la vista indicada como PDF A4 y devuelve los bytes. */
    public static function pdf(string $vista, array $datos): string
    {
        require_once BASE_PATH . '/lib/dompdf/autoload.inc.php';
        $datos['empresa'] = self::empresa();
        $html = View::render('pdf/' . $vista, $datos, 'pdf/_base');
        $opciones = new Options();
        $opciones->set('isRemoteEnabled', false);     // sin recursos externos
        $opciones->set('defaultFont', 'DejaVu Sans'); // soporte UTF-8 (ñ, acentos)
        $opciones->set('chroot', BASE_PATH);
        $pdf = new Dompdf($opciones);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        return $pdf->output();
    }

    /** @return array<string,string> */
    public static function empresa(): array
    {
        return [
            'nombre'    => Parametro::get('empresa_nombre'),
            'nif'       => Parametro::get('empresa_nif'),
            'direccion' => Parametro::get('empresa_direccion'),
            'telefono'  => Parametro::get('empresa_telefono'),
            'email'     => Parametro::get('empresa_email'),
        ];
    }

    /** Envía el PDF al navegador (inline) con cabeceras adecuadas. */
    public static function responder(string $bytes, string $nombreFichero): string
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nombreFichero . '"');
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        return $bytes;
    }
}
