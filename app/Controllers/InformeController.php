<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Informe;
use App\Services\LogService;

/** R15: informes por periodo y exportación a CSV. */
final class InformeController extends Controller
{
    public function index(): string
    {
        $this->requierePermiso('informes.ver');
        [$desde, $hasta] = $this->periodo();
        $m = new Informe();
        $porEstado = $m->porEstado($desde, $hasta);
        return $this->vista('informes/index', [
            'desde' => $desde, 'hasta' => $hasta,
            'resumen'      => $m->resumen($desde, $hasta),
            'presupuestos' => $m->presupuestos($desde, $hasta),
            'porEstado'    => $porEstado,
            'porTecnico'   => $m->porTecnico($desde, $hasta),
            'porTipo'      => $m->porTipoEquipo($desde, $hasta),
            'porMes'       => $m->porMes($desde, $hasta),
            'grafico'      => ['etiquetas' => array_column($porEstado, 'nombre'), 'valores' => array_map('intval', array_column($porEstado, 'total')), 'codigos' => array_column($porEstado, 'codigo')],
        ]);
    }

    /** CSV con BOM UTF-8 y separador ';' para que se abra bien en Excel/LibreOffice en español. */
    public function csv(string $tabla): string
    {
        $this->requierePermiso('informes.ver');
        if (!in_array($tabla, ['clientes', 'reparaciones', 'presupuestos'], true)) {
            $this->noEncontrado('Exportación no disponible');
        }
        [$desde, $hasta] = $this->periodo();
        $filas = (new Informe())->exportar($tabla, $desde, $hasta);
        $salida = fopen('php://temp', 'r+');
        fwrite($salida, "\xEF\xBB\xBF");
        if ($filas) {
            fputcsv($salida, array_keys($filas[0]), ';');
            foreach ($filas as $f) {
                fputcsv($salida, array_map(function ($v) { return is_null($v) ? '' : (string) $v; }, $f), ';');
            }
        }
        rewind($salida);
        $csv = (string) stream_get_contents($salida);
        fclose($salida);
        LogService::registrar('informe.csv', "$tabla $desde..$hasta (" . count($filas) . ' filas)');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $tabla . '-' . $desde . '_' . $hasta . '.csv"');
        return $csv;
    }

    /** @return array{0:string,1:string} periodo validado; por defecto, los últimos 12 meses */
    private function periodo(): array
    {
        $desde = (string) $this->request->get('desde', date('Y-m-d', strtotime('-12 months')));
        $hasta = (string) $this->request->get('hasta', date('Y-m-d'));
        $valida = function (string $d, string $def): string {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false ? $d : $def;
        };
        $desde = $valida($desde, date('Y-m-d', strtotime('-12 months')));
        $hasta = $valida($hasta, date('Y-m-d'));
        return $desde <= $hasta ? [$desde, $hasta] : [$hasta, $desde];
    }
}
