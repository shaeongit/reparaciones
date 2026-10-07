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
        return $this->vista('dashboard/index', [
            'contadores' => $rep->contarPorEstado($tecnicoId),
            'recientes'  => $rep->listar($tecnicoId ? ['tecnico_id' => $tecnicoId] : [], 10),
            'esTecnico'  => $esTecnico,
        ]);
    }
}
