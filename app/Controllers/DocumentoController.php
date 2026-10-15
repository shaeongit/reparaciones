<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\View;
use App\Models\Intervencion;
use App\Models\Presupuesto;
use App\Models\Reparacion;
use App\Services\DocumentoService;
use App\Services\LogService;
use App\Services\QrService;

/** R08 y R09: PDF de consentimiento, presupuesto y justificante; etiqueta QR; acceso por QR. */
final class DocumentoController extends Controller
{
    public function consentimiento(string $id): string
    {
        $this->requierePermiso('documentos.generar');
        $rep = $this->reparacion($id);
        $pdf = DocumentoService::pdf('consentimiento', [
            'titulo'    => 'Hoja de recepción y consentimiento',
            'subtitulo' => $rep['codigo'],
            'rep'       => $rep,
            'qr'        => QrService::img(QrService::urlReparacion($rep['codigo_publico']), 110),
        ]);
        LogService::registrar('documento.consentimiento', $rep['codigo']);
        return DocumentoService::responder($pdf, 'consentimiento-' . $rep['codigo'] . '.pdf');
    }

    public function justificante(string $id): string
    {
        $this->requierePermiso('documentos.generar');
        $rep = $this->reparacion($id);
        $aprobado = null;
        foreach ((new Presupuesto())->deReparacion((int) $id) as $p) {
            if ($p['estado'] === 'aprobado') { $aprobado = $p; }
        }
        $pdf = DocumentoService::pdf('justificante', [
            'titulo'      => 'Justificante de entrega',
            'subtitulo'   => $rep['codigo'],
            'rep'         => $rep,
            'presupuesto' => $aprobado,
            'minutos'     => (new Intervencion())->minutosTotales((int) $id),
        ]);
        LogService::registrar('documento.justificante', $rep['codigo']);
        return DocumentoService::responder($pdf, 'justificante-' . $rep['codigo'] . '.pdf');
    }

    public function presupuesto(string $id): string
    {
        $this->requierePermiso('presupuestos.ver');
        $modelo = new Presupuesto();
        $p = $modelo->buscar((int) $id) ?? $this->noEncontrado('Presupuesto no encontrado');
        $rep = $this->reparacion((string) $p['reparacion_id']);
        $pdf = DocumentoService::pdf('presupuesto', [
            'titulo'    => 'Presupuesto ' . $p['numero'],
            'subtitulo' => 'Reparación ' . $rep['codigo'],
            'p'         => $p,
            'rep'       => $rep,
            'lineas'    => $modelo->lineas((int) $id),
        ]);
        return DocumentoService::responder($pdf, $p['numero'] . '.pdf');
    }

    /** Etiqueta imprimible (HTML con CSS de impresión): solo código, fecha, tipo de equipo y QR. */
    public function etiqueta(string $id): string
    {
        $this->requierePermiso('documentos.generar');
        $rep = $this->reparacion($id);
        return View::render('reparaciones/etiqueta', [
            'rep' => $rep,
            'qr'  => QrService::svg(QrService::urlReparacion($rep['codigo_publico']), 140),
        ], null);
    }

    /** Destino del QR: /r/{codigo_publico}. Exige sesión y redirige a la ficha. */
    public function porCodigoPublico(string $codigo): string
    {
        $this->requierePermiso('reparaciones.ver');
        $rep = (new Reparacion())->buscarPorCodigoPublico($codigo) ?? $this->noEncontrado('Reparación no encontrada');
        if (Auth::rol() === 'tecnico' && (int) $rep['tecnico_id'] !== Auth::id()) {
            throw new \App\Core\HttpException(403, 'Esta reparación no está asignada a ti.');
        }
        return $this->redirigir('/reparaciones/' . $rep['id']);
    }

    private function reparacion(string $id): array
    {
        $rep = (new Reparacion())->buscar((int) $id) ?? $this->noEncontrado('Reparación no encontrada');
        if (Auth::rol() === 'tecnico' && (int) $rep['tecnico_id'] !== Auth::id()) {
            throw new \App\Core\HttpException(403, 'Esta reparación no está asignada a ti.');
        }
        return $rep;
    }
}
