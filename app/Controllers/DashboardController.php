<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Reparacion;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $this->requiereLogin();
        $rep = new Reparacion();
        $esTecnico = Auth::rol() === 'tecnico';
        $tecnicoId = $esTecnico ? Auth::id() : null;
        $contadores = $rep->contarPorEstado($tecnicoId);
        $abiertas = array_filter($contadores, function ($c) { return !in_array($c['codigo'], ['CERRADO'], true); });
        return $this->vista('dashboard/index', [
            'contadores' => $contadores,
            'grafico'    => ['etiquetas' => array_column($abiertas, 'nombre'), 'valores' => array_map('intval', array_column($abiertas, 'total')), 'codigos' => array_column($abiertas, 'codigo')],
            'recientes'  => $rep->listar($tecnicoId ? ['tecnico_id' => $tecnicoId] : [], 10),
            'avisos'     => (new \App\Models\Aviso())->pendientes(Auth::id(), 5),
            'esTecnico'  => $esTecnico,
        ]);
    }
}
