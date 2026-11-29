<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\View;
use App\Models\Presupuesto;
use App\Models\Reparacion;
use App\Services\LogService;
use App\Services\PresupuestoService;

/**
 * Página pública de aprobación de presupuestos. No requiere iniciar sesión: la seguridad se basa en un
 * token aleatorio de un solo uso con caducidad y, al responder, en el token CSRF de la sesión del visitante,
 * como el resto de formularios de la aplicación.
 */
final class PublicoController extends Controller
{
    public function presupuesto(string $token): string
    {
        return $this->mostrar($token);
    }

    public function responder(string $token): string
    {
        [$p, $resultado] = $this->resolver($token);
        if ($resultado !== 'ok') {
            return $this->mostrar($token);
        }
        // Mismo control CSRF que el resto de formularios. Si no cuadra (p. ej. la sesión caducó con la página
        // abierta, o la petición viene de otra web), no se registra nada y se vuelve a mostrar el presupuesto.
        if (!Csrf::validar($this->request->post('_csrf'))) {
            LogService::registrar('csrf.invalido', 'Respuesta al presupuesto ' . $p['numero'] . ' sin token CSRF válido', null, $this->request->ip());
            return $this->mostrar($token, 'La página ha caducado. Revise el presupuesto y vuelva a pulsar el botón para responder.');
        }
        $aprobado = $this->request->post('respuesta') === 'aprobar';
        try {
            (new PresupuestoService())->responder($p, $aprobado, 'enlace', null, $this->request->ip());
            $resultado = $aprobado ? 'aprobado' : 'rechazado';
        } catch (\DomainException $e) {
            // Si otra respuesta se registró justo antes (doble clic, dos pestañas), se informa de que ya está respondido
            $actual = (new Presupuesto())->buscar((int) $p['id']);
            $resultado = ($actual !== null && $actual['estado'] !== 'enviado') ? 'usado' : 'error';
            LogService::registrar('presupuesto.respuesta_fallida', 'Presupuesto ' . $p['numero'] . ': ' . $e->getMessage(), null, $this->request->ip());
        } catch (\PDOException $e) {
            // La transacción se ha deshecho: el enlace sigue sin usar y el cliente puede volver a intentarlo
            LogService::registrar('presupuesto.respuesta_fallida', 'Presupuesto ' . $p['numero'] . ' (error de base de datos): ' . $e->getMessage(), null, $this->request->ip());
            $resultado = 'error';
        }
        $rep = (new Reparacion())->buscar((int) $p['reparacion_id']);
        return View::render('publico/presupuesto', ['p' => $p, 'rep' => $rep, 'lineas' => [], 'resultado' => $resultado, 'token' => $token, 'aviso' => null], 'layout_publico');
    }

    private function mostrar(string $token, ?string $aviso = null): string
    {
        [$p, $resultado] = $this->resolver($token);
        $rep = $p ? (new Reparacion())->buscar((int) $p['reparacion_id']) : null;
        $lineas = $p ? (new Presupuesto())->lineas((int) $p['id']) : [];
        return View::render('publico/presupuesto', compact('p', 'rep', 'lineas', 'resultado', 'token', 'aviso'), 'layout_publico');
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
