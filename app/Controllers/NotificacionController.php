<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Estado;
use App\Models\Notificacion;
use App\Services\LogService;

/** R11: administración de reglas de notificación, plantillas y registro de envíos. */
final class NotificacionController extends Controller
{
    public function index(): string
    {
        $this->requierePermiso('notificaciones.gestionar');
        $m = new Notificacion();
        return $this->vista('notificaciones/index', [
            'reglas' => $m->reglas(), 'plantillas' => $m->plantillas(), 'estados' => (new Estado())->todos(), 'envios' => $m->registroEnvios(50),
        ]);
    }

    public function crearRegla(): string
    {
        $this->requierePermiso('notificaciones.gestionar');
        $this->requiereCsrf();
        $dest = (string) $this->request->post('destinatario', '');
        if (!in_array($dest, ['cliente', 'tecnico', 'administracion'], true)) {
            Session::flash('danger', 'Destinatario no válido.');
            return $this->redirigir('/notificaciones');
        }
        (new Notificacion())->crearRegla($this->request->postInt('estado_id'), $this->request->postInt('plantilla_id'), $dest);
        LogService::registrar('notificacion.regla', 'Nueva regla para ' . $dest);
        Session::flash('success', 'Regla creada.');
        return $this->redirigir('/notificaciones');
    }

    public function alternarRegla(string $id): string
    {
        $this->requierePermiso('notificaciones.gestionar');
        $this->requiereCsrf();
        (new Notificacion())->alternarRegla((int) $id);
        return $this->redirigir('/notificaciones');
    }

    public function borrarRegla(string $id): string
    {
        $this->requierePermiso('notificaciones.gestionar');
        $this->requiereCsrf();
        (new Notificacion())->borrarRegla((int) $id);
        Session::flash('success', 'Regla eliminada.');
        return $this->redirigir('/notificaciones');
    }

    public function editarPlantilla(string $id): string
    {
        $this->requierePermiso('notificaciones.gestionar');
        $p = $id === 'nueva' ? ['id' => null, 'nombre' => '', 'asunto' => '', 'cuerpo' => ''] : ((new Notificacion())->plantilla((int) $id) ?? $this->noEncontrado('Plantilla no encontrada'));
        return $this->vista('notificaciones/plantilla', ['p' => $p, 'errores' => []]);
    }

    public function guardarPlantilla(string $id): string
    {
        $this->requierePermiso('notificaciones.gestionar');
        $this->requiereCsrf();
        $datos = ['nombre' => (string) $this->request->post('nombre', ''), 'asunto' => (string) $this->request->post('asunto', ''), 'cuerpo' => (string) $this->request->post('cuerpo', '')];
        $errores = [];
        foreach ($datos as $k => $v) {
            if ($v === '') { $errores[$k] = 'Obligatorio.'; }
        }
        if ($errores) {
            return $this->vista('notificaciones/plantilla', ['p' => $datos + ['id' => $id === 'nueva' ? null : (int) $id], 'errores' => $errores]);
        }
        (new Notificacion())->guardarPlantilla($id === 'nueva' ? null : (int) $id, $datos);
        LogService::registrar('notificacion.plantilla', 'Plantilla guardada: ' . $datos['nombre']);
        Session::flash('success', 'Plantilla guardada.');
        return $this->redirigir('/notificaciones');
    }
}
