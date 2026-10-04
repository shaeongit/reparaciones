<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Intervencion;
use App\Models\Reparacion;
use App\Services\LogService;

final class IntervencionController extends Controller
{
    public function guardar(string $reparacionId): string
    {
        $this->requierePermiso('reparaciones.diagnostico');
        $this->requiereCsrf();
        $rep = (new Reparacion())->buscar((int) $reparacionId) ?? $this->noEncontrado('Reparación no encontrada');
        if (Auth::rol() === 'tecnico' && (int) $rep['tecnico_id'] !== (int) Auth::id()) {
            throw new \App\Core\HttpException(403, 'Esta reparación no está asignada a ti.');
        }
        $datos = $this->validar();
        if ($datos === null) {
            return $this->redirigir("/reparaciones/$reparacionId");
        }
        (new Intervencion())->insertar($datos + ['reparacion_id' => (int) $reparacionId, 'tecnico_id' => (int) Auth::id()]);
        Session::flash('success', 'Intervención registrada.');
        return $this->redirigir("/reparaciones/$reparacionId");
    }

    /** Formulario de corrección. Solo el técnico que la registró o administración. */
    public function editar(string $id): string
    {
        $this->requiereLogin();
        $i = $this->cargarEditable((int) $id);
        return $this->vista('intervenciones/editar', ['i' => $i]);
    }

    public function actualizar(string $id): string
    {
        $this->requiereLogin();
        $this->requiereCsrf();
        $i = $this->cargarEditable((int) $id);
        $datos = $this->validar();
        if ($datos === null) {
            return $this->redirigir('/intervenciones/' . $id . '/editar');
        }
        (new Intervencion())->actualizar((int) $id, $datos + ['modificado_por' => Auth::id(), 'modificado_en' => date('Y-m-d H:i:s')]);
        LogService::registrar('intervencion.editada', $i['codigo'] . ': intervención #' . $id . ' corregida');
        Session::flash('success', 'Intervención corregida.');
        return $this->redirigir('/reparaciones/' . $i['reparacion_id']);
    }

    public function borrar(string $id): string
    {
        $this->requiereLogin();
        $this->requiereCsrf();
        $i = $this->cargarEditable((int) $id);
        (new Intervencion())->borrar((int) $id);
        LogService::registrar('intervencion.borrada', $i['codigo'] . ': intervención #' . $id . ' eliminada (' . mb_substr($i['descripcion'], 0, 80) . ')');
        Session::flash('success', 'Intervención eliminada.');
        return $this->redirigir('/reparaciones/' . $i['reparacion_id']);
    }

    /** Regla: puede corregirla el técnico que la registró o cualquier usuario de administración; nadie más. */
    public static function puedeEditar(array $i): bool
    {
        return Auth::rol() === 'administracion' || (int) $i['tecnico_id'] === Auth::id();
    }

    private function cargarEditable(int $id): array
    {
        $i = (new Intervencion())->buscar($id) ?? $this->noEncontrado('Intervención no encontrada');
        if (!self::puedeEditar($i)) {
            LogService::registrar('acceso.denegado', 'Edición de intervención #' . $id . ' ajena');
            throw new \App\Core\HttpException(403, 'Solo el técnico que registró la intervención o administración pueden modificarla.');
        }
        return $i;
    }

    /** @return array|null datos validados (inicio, fin, descripcion) o null si hay error (ya anotado en flash) */
    private function validar(): ?array
    {
        $inicio = strtotime((string) $this->request->post('inicio', ''));
        $fin    = strtotime((string) $this->request->post('fin', ''));
        $desc   = (string) $this->request->post('descripcion', '');
        if ($inicio === false || $fin === false || $fin <= $inicio) {
            Session::flash('danger', 'La hora de fin debe ser posterior a la de inicio.');
            return null;
        }
        if (mb_strlen($desc) < 5) {
            Session::flash('danger', 'Describe la intervención.');
            return null;
        }
        return ['inicio' => date('Y-m-d H:i:s', $inicio), 'fin' => date('Y-m-d H:i:s', $fin), 'descripcion' => $desc];
    }
}
