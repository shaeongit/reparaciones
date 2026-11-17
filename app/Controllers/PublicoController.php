<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Models\Presupuesto;
use App\Models\Reparacion;
use App\Services\LogService;
use App\Services\PresupuestoService;

/**
 * Página pública de aprobación de presupuestos. No requiere sesión: la
 * seguridad se basa en un token aleatorio de un solo uso con caducidad.
 */
final class PublicoController extends Controller
{
    public function presupuesto(string $token): string
    {
        [$p, $resultado] = $this->resolver($token);
        $rep = $p ? (new Reparacion())->buscar((int) $p['reparacion_id']) : null;
        $lineas = $p ? (new Presupuesto())->lineas((int) $p['id']) : [];
        return View::render('publico/presupuesto', compact('p', 'rep', 'lineas', 'resultado', 'token'), 'layout_publico');
    }

    public function responder(string $token): string
    {
        [$p, $resultado] = $this->resolver($token);
        if ($resultado !== 'ok') {
            return $this->presupuesto($token);
        }
        $aprobado = $this->request->post('respuesta') === 'aprobar';
        try {
            (new PresupuestoService())->responder($p, $aprobado, 'enlace', null, $this->request->ip());
            $resultado = $aprobado ? 'aprobado' : 'rechazado';
        } catch (\DomainException $e) {
            LogService::registrar('presupuesto.respuesta_fallida', 'Presupuesto ' . $p['numero'] . ': ' . $e->getMessage(), null, $this->request->ip());
            $resultado = 'error';
        }
        $rep = (new Reparacion())->buscar((int) $p['reparacion_id']);
        return View::render('publico/presupuesto', ['p' => $p, 'rep' => $rep, 'lineas' => [], 'resultado' => $resultado, 'token' => $token], 'layout_publico');
    }

    /** @return array{0:?array,1:string} */
    private function resolver(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            LogService::registrar('token.invalido', 'Token con formato no válido');
            return [null, 'invalido'];
        }
        $p = (new Presupuesto())->buscarPorTokenHash(hash('sha256', $token));
        if ($p === null) {
            LogService::registrar('token.invalido', 'Token desconocido');
            return [null, 'invalido'];
        }
        $resultado = PresupuestoService::validarToken($token, $p['token_hash'], $p['token_expira'], $p['token_usado_en']);
        if ($resultado === 'ok' && $p['estado'] !== 'enviado') {
            $resultado = $p['estado'] === 'caducado' ? 'caducado' : 'usado';
        }
        return [$p, $resultado];
    }
}
