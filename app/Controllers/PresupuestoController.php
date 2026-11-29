<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Presupuesto;
use App\Models\Reparacion;
use App\Services\LogService;
use App\Services\PresupuestoService;

final class PresupuestoController extends Controller
{
    public function crear(string $reparacionId): string
    {
        $this->requierePermiso('presupuestos.editar');
        $rep = (new Reparacion())->buscar((int) $reparacionId) ?? $this->noEncontrado('Reparación no encontrada');
        $this->comprobarAccesoTecnico($rep);
        return $this->vista('presupuestos/formulario', ['rep' => $rep, 'ivaPct' => \App\Models\Parametro::get('iva_pct'), 'p' => null, 'lineas' => []]);
    }

    public function guardar(string $reparacionId): string
    {
        $this->requierePermiso('presupuestos.editar');
        $this->requiereCsrf();
        $rep = (new Reparacion())->buscar((int) $reparacionId) ?? $this->noEncontrado('Reparación no encontrada');
        $this->comprobarAccesoTecnico($rep);
        $lineas = $this->request->post('lineas', []);
        try {
            $id = (new PresupuestoService())->crear((int) $reparacionId, is_array($lineas) ? $lineas : [], Auth::id());
            Session::flash('success', 'Presupuesto creado. Revísalo y envíalo al cliente.');
            return $this->redirigir("/presupuestos/$id");
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
            return $this->redirigir("/reparaciones/$reparacionId/presupuestos/nuevo");
        }
    }

    public function editar(string $id): string
    {
        $this->requierePermiso('presupuestos.editar');
        $p = (new Presupuesto())->buscar((int) $id) ?? $this->noEncontrado('Presupuesto no encontrado');
        if ($p['estado'] !== 'borrador') {
            Session::flash('warning', 'Este presupuesto ya se envió y no puede modificarse. Puedes crear una nueva versión.');
            return $this->redirigir("/presupuestos/$id");
        }
        $rep = (new Reparacion())->buscar((int) $p['reparacion_id']);
        $this->comprobarAccesoTecnico($rep);
        return $this->vista('presupuestos/formulario', ['rep' => $rep, 'ivaPct' => \App\Models\Parametro::get('iva_pct'), 'p' => $p, 'lineas' => (new Presupuesto())->lineas((int) $id)]);
    }

    public function actualizar(string $id): string
    {
        $this->requierePermiso('presupuestos.editar');
        $this->requiereCsrf();
        $p = (new Presupuesto())->buscar((int) $id) ?? $this->noEncontrado('Presupuesto no encontrado');
        $rep = (new Reparacion())->buscar((int) $p['reparacion_id']);
        $this->comprobarAccesoTecnico($rep);
        $lineas = $this->request->post('lineas', []);
        try {
            (new PresupuestoService())->actualizar($p, is_array($lineas) ? $lineas : [], Auth::id());
            Session::flash('success', 'Presupuesto modificado.');
            return $this->redirigir("/presupuestos/$id");
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
            return $this->redirigir("/presupuestos/$id/editar");
        }
    }

    public function nuevaVersion(string $id): string
    {
        $this->requierePermiso('presupuestos.editar');
        $this->requiereCsrf();
        $p = (new Presupuesto())->buscar((int) $id) ?? $this->noEncontrado('Presupuesto no encontrado');
        $rep = (new Reparacion())->buscar((int) $p['reparacion_id']);
        $this->comprobarAccesoTecnico($rep);
        try {
            $nuevo = (new PresupuestoService())->nuevaVersion($p, Auth::id());
            Session::flash('success', 'Nueva versión creada a partir del ' . $p['numero'] . '. Revísala antes de enviarla.');
            return $this->redirigir("/presupuestos/$nuevo/editar");
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
            return $this->redirigir("/presupuestos/$id");
        }
    }

    /** Un técnico solo trabaja con presupuestos de reparaciones que tiene asignadas. */
    private function comprobarAccesoTecnico(?array $rep): void
    {
        if ($rep !== null && Auth::rol() === 'tecnico' && (int) $rep['tecnico_id'] !== Auth::id()) {
            throw new \App\Core\HttpException(403, 'Esta reparación no está asignada a ti.');
        }
    }

    public function ver(string $id): string
    {
        $this->requierePermiso('presupuestos.ver');
        $modelo = new Presupuesto();
        $p = $modelo->buscar((int) $id) ?? $this->noEncontrado('Presupuesto no encontrado');
        $rep = (new Reparacion())->buscar((int) $p['reparacion_id']);
        $enlace = Session::get('enlace_presupuesto_' . $id);
        Session::borrar('enlace_presupuesto_' . $id);
        return $this->vista('presupuestos/ver', ['p' => $p, 'lineas' => $modelo->lineas((int) $id), 'rep' => $rep, 'enlace' => $enlace]);
    }

    public function enviar(string $id): string
    {
        $this->requierePermiso('presupuestos.enviar');
        $this->requiereCsrf();
        $p = (new Presupuesto())->buscar((int) $id) ?? $this->noEncontrado('Presupuesto no encontrado');
        $rep = (new Reparacion())->buscar((int) $p['reparacion_id']);
        try {
            $enlace = (new PresupuestoService())->enviar($p, $rep, Auth::id());
            Session::set('enlace_presupuesto_' . $id, $enlace); // se muestra una sola vez
            Session::flash('success', 'Presupuesto enviado' . ($rep['cliente_email'] ? ' (correo encolado)' : ' (el cliente no tiene email: copia el enlace)') . '.');
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
        } catch (\PDOException $e) {
            // La transacción se ha deshecho: no ha quedado nada a medias
            LogService::registrar('presupuesto.error', 'Envío del presupuesto ' . $p['numero'] . ': ' . $e->getMessage(), Auth::id());
            Session::flash('danger', 'No se ha podido enviar el presupuesto. No se ha guardado ningún cambio; inténtalo de nuevo.');
        }
        return $this->redirigir("/presupuestos/$id");
    }

    public function respuestaManual(string $id): string
    {
        $this->requierePermiso('presupuestos.aprobar');
        $this->requiereCsrf();
        $p = (new Presupuesto())->buscar((int) $id) ?? $this->noEncontrado('Presupuesto no encontrado');
        $medio = (string) $this->request->post('medio', '');
        if (!in_array($medio, ['telefono', 'presencial'], true)) {
            Session::flash('danger', 'Indica el medio (teléfono o presencial).');
            return $this->redirigir("/presupuestos/$id");
        }
        try {
            (new PresupuestoService())->responder($p, $this->request->post('respuesta') === 'aprobar', $medio, Auth::id(), $this->request->ip(), $this->request->post('observaciones') ?: null);
            Session::flash('success', 'Respuesta registrada.');
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
        } catch (\PDOException $e) {
            LogService::registrar('presupuesto.error', 'Respuesta al presupuesto ' . $p['numero'] . ': ' . $e->getMessage(), Auth::id());
            Session::flash('danger', 'No se ha podido registrar la respuesta. No se ha guardado ningún cambio; inténtalo de nuevo.');
        }
        return $this->redirigir("/presupuestos/$id");
    }
}
