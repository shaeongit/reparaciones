<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Equipo;
use App\Models\Estado;
use App\Models\Intervencion;
use App\Models\Presupuesto;
use App\Models\Reparacion;
use App\Models\Usuario;
use App\Services\LogService;
use App\Services\ReparacionService;

final class ReparacionController extends Controller
{
    public function index(): string
    {
        $this->requierePermiso('reparaciones.ver');
        $claves = ['q', 'estado', 'tecnico_id', 'tipo', 'desde', 'hasta', 'orden', 'dir', 'abiertas'];
        // Filtros persistentes (R14F04): si la petición trae algún filtro se guardan; si no, se recuperan de la sesión
        if ($this->request->get('limpiar') !== null) {
            Session::borrar('filtros_reparaciones');
        }
        $enviados = array_intersect_key($_GET, array_flip($claves));
        if ($enviados) {
            Session::set('filtros_reparaciones', $enviados);
        }
        $guardados = Session::get('filtros_reparaciones', []);
        $filtros = [];
        foreach ($claves as $k) {
            $filtros[$k] = trim((string) ($guardados[$k] ?? ''));
        }
        $filtros['tecnico_id'] = (int) $filtros['tecnico_id'];
        if (Auth::rol() === 'tecnico') {
            $filtros['tecnico_id'] = Auth::id(); // un técnico solo ve lo suyo
        }
        $pagina  = max(1, (int) $this->request->get('pagina', 1));
        $porPag  = 25;
        $modelo  = new Reparacion();
        $total   = $modelo->contar($filtros);
        return $this->vista('reparaciones/index', [
            'reparaciones' => $modelo->listar($filtros, $porPag, $pagina),
            'filtros'      => $filtros,
            'estados'      => (new Estado())->todos(),
            'tecnicos'     => (new Usuario())->tecnicos(),
            'tipos'        => $modelo->tiposEquipo(),
            'pagina'       => $pagina,
            'paginas'      => max(1, (int) ceil($total / $porPag)),
            'total'        => $total,
        ]);
    }

    public function crear(string $equipoId): string
    {
        $this->requierePermiso('reparaciones.crear');
        $equipo = (new Equipo())->buscar((int) $equipoId) ?? $this->noEncontrado('Equipo no encontrado');
        return $this->vista('reparaciones/formulario', ['equipo' => $equipo, 'datos' => [], 'errores' => [], 'tecnicos' => (new Usuario())->tecnicos()]);
    }

    public function guardar(string $equipoId): string
    {
        $this->requierePermiso('reparaciones.crear');
        $this->requiereCsrf();
        $equipo = (new Equipo())->buscar((int) $equipoId) ?? $this->noEncontrado('Equipo no encontrado');
        $datos = [
            'equipo_id'  => (int) $equipoId,
            'problema'   => (string) $this->request->post('problema', ''),
            'accesorios' => $this->request->post('accesorios') ?: null,
            'garantia'   => $this->request->post('garantia') ? 1 : 0,
            'tecnico_id' => $this->request->postInt('tecnico_id'),
        ];
        $errores = [];
        if (mb_strlen($datos['problema']) < 10) {
            $errores['problema'] = 'Describe el problema con al menos 10 caracteres.';
        }
        if ($errores) {
            return $this->vista('reparaciones/formulario', ['equipo' => $equipo, 'datos' => $datos, 'errores' => $errores, 'tecnicos' => (new Usuario())->tecnicos()]);
        }
        $id = (new ReparacionService())->crear($datos, (int) Auth::id());
        Session::flash('success', 'Reparación dada de alta.');
        return $this->redirigir("/reparaciones/$id");
    }

    public function ver(string $id): string
    {
        $this->requierePermiso('reparaciones.ver');
        $modelo = new Reparacion();
        $rep = $modelo->buscar((int) $id) ?? $this->noEncontrado('Reparación no encontrada');
        $this->comprobarAccesoTecnico($rep);
        $servicio = new ReparacionService();
        $intervenciones = new Intervencion();
        return $this->vista('reparaciones/ver', [
            'rep'            => $rep,
            'historial'      => $modelo->historial((int) $id),
            'intervenciones' => $intervenciones->deReparacion((int) $id),
            'minutosTotales' => $intervenciones->minutosTotales((int) $id),
            'presupuestos'   => (new Presupuesto())->deReparacion((int) $id),
            'imagenes'       => (new \App\Models\Imagen())->deReparacion((int) $id),
            'destinos'       => Auth::tiene('reparaciones.estado') ? $servicio->destinosDisponibles($rep['estado_codigo'], (string) Auth::rol(), $rep) : [],
            'tecnicos'       => (new Usuario())->tecnicos(),
        ]);
    }

    public function cambiarEstado(string $id): string
    {
        $this->requierePermiso('reparaciones.estado');
        $this->requiereCsrf();
        $rep = (new Reparacion())->buscar((int) $id) ?? $this->noEncontrado('Reparación no encontrada');
        $this->comprobarAccesoTecnico($rep);
        try {
            (new ReparacionService())->cambiarEstado((int) $id, (string) $this->request->post('estado', ''), (string) Auth::rol(), Auth::id(), 'web', $this->request->post('observaciones') ?: null);
            Session::flash('success', 'Estado actualizado.');
        } catch (\DomainException $e) {
            // La interfaz solo ofrece transiciones válidas: llegar aquí implica una petición manipulada
            throw new \App\Core\HttpException(403, $e->getMessage());
        }
        return $this->redirigir("/reparaciones/$id");
    }

    public function asignarTecnico(string $id): string
    {
        $this->requierePermiso('reparaciones.asignar');
        $this->requiereCsrf();
        $modelo = new Reparacion();
        $rep = $modelo->buscar((int) $id) ?? $this->noEncontrado('Reparación no encontrada');
        $tecnicoId = $this->request->postInt('tecnico_id');
        $modelo->actualizar((int) $id, ['tecnico_id' => $tecnicoId]);
        $nombre = 'sin asignar';
        foreach ((new Usuario())->tecnicos() as $t) {
            if ((int) $t['id'] === $tecnicoId) { $nombre = $t['nombre']; }
        }
        $modelo->registrarHistorial((int) $id, (int) $rep['estado_id'], (int) $rep['estado_id'], Auth::id(), 'web', "Técnico asignado: $nombre");
        LogService::registrar('reparacion.asignar', $rep['codigo'] . ": técnico $nombre");
        if ($tecnicoId > 0) {
            \App\Services\NotificacionService::avisar([$tecnicoId], (int) $id, 'Te han asignado la reparación ' . $rep['codigo'], Auth::id());
        }
        Session::flash('success', 'Técnico asignado.');
        return $this->redirigir("/reparaciones/$id");
    }

    public function guardarDiagnostico(string $id): string
    {
        $this->requierePermiso('reparaciones.diagnostico');
        $this->requiereCsrf();
        $modelo = new Reparacion();
        $rep = $modelo->buscar((int) $id) ?? $this->noEncontrado('Reparación no encontrada');
        $this->comprobarAccesoTecnico($rep);
        $modelo->actualizar((int) $id, ['diagnostico' => (string) $this->request->post('diagnostico', '')]);
        LogService::registrar('reparacion.diagnostico', $rep['codigo'] . ': diagnóstico actualizado');
        Session::flash('success', 'Diagnóstico guardado.');
        return $this->redirigir("/reparaciones/$id");
    }

    /**
     * Cambia la condición de garantía tras el diagnóstico (p. ej. daño físico: la garantía no procede).
     * Solo mientras la reparación no ha entrado en taller; exige motivo y queda en el historial.
     */
    public function cambiarGarantia(string $id): string
    {
        $this->requiereLogin();
        if (!Auth::tiene('reparaciones.diagnostico') && !Auth::tiene('reparaciones.estado')) {
            throw new \App\Core\HttpException(403, 'No tienes permiso para cambiar la garantía.');
        }
        $this->requiereCsrf();
        $modelo = new Reparacion();
        $rep = $modelo->buscar((int) $id) ?? $this->noEncontrado('Reparación no encontrada');
        $this->comprobarAccesoTecnico($rep);
        if (!in_array($rep['estado_codigo'], ['RECIBIDO', 'DIAGNOSTICO', 'PTE_PRESUP', 'PTE_APROB'], true)) {
            Session::flash('danger', 'La garantía solo puede cambiarse antes de que el equipo entre en reparación.');
            return $this->redirigir("/reparaciones/$id");
        }
        $nueva  = $this->request->post('garantia') === '1' ? 1 : 0;
        $motivo = trim((string) $this->request->post('motivo', ''));
        if ($nueva === (int) $rep['garantia']) {
            Session::flash('warning', 'La reparación ya estaba en esa condición.');
            return $this->redirigir("/reparaciones/$id");
        }
        if ($motivo === '') {
            Session::flash('danger', 'Indica el motivo del cambio de garantía.');
            return $this->redirigir("/reparaciones/$id");
        }
        $modelo->actualizar((int) $id, ['garantia' => $nueva, 'garantia_motivo' => mb_substr($motivo, 0, 255)]);
        $texto = $nueva ? 'Garantía concedida tras el diagnóstico' : 'Garantía denegada: no procede';
        $modelo->registrarHistorial((int) $id, (int) $rep['estado_id'], (int) $rep['estado_id'], Auth::id(), 'web', $texto . '. Motivo: ' . $motivo);
        LogService::registrar('reparacion.garantia', $rep['codigo'] . ': ' . $texto);
        $admins = array_map(function ($u) { return (int) $u['id']; }, (new Usuario())->porRol('administracion'));
        \App\Services\NotificacionService::avisar($admins, (int) $id, $rep['codigo'] . ': ' . $texto, Auth::id());
        Session::flash('success', $texto . '. ' . ($nueva ? 'Puede pasar a reparación sin presupuesto.' : 'A partir de ahora es necesario un presupuesto aprobado.'));
        return $this->redirigir("/reparaciones/$id");
    }

    /** Un técnico solo puede abrir las reparaciones que tiene asignadas. */
    private function comprobarAccesoTecnico(array $rep): void
    {
        if (Auth::rol() === 'tecnico' && (int) $rep['tecnico_id'] !== (int) Auth::id()) {
            throw new \App\Core\HttpException(403, 'Esta reparación no está asignada a ti.');
        }
    }
}
