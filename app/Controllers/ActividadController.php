<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\LogActividad;
use App\Models\Usuario;

final class ActividadController extends Controller
{
    public function index(): string
    {
        $this->requierePermiso('actividad.ver');
        $filtros = [
            'usuario_id' => (int) $this->request->get('usuario_id', 0),
            'tipo'       => (string) $this->request->get('tipo', ''),
            'desde'      => (string) $this->request->get('desde', ''),
            'hasta'      => (string) $this->request->get('hasta', ''),
        ];
        return $this->vista('actividad/index', [
            'registros' => (new LogActividad())->listar($filtros),
            'filtros'   => $filtros,
            'usuarios'  => (new Usuario())->listar(),
        ]);
    }
}
