<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Aviso;

/** R12: avisos internos del usuario (lista, JSON para la campanita y marcado como leído). */
final class AvisoController extends Controller
{
    public function index(): string
    {
        $this->requiereLogin();
        $filtro = (string) $this->request->get('filtro', 'todos');
        $avisos = (new Aviso())->listar(Auth::id(), 200);
        if ($filtro === 'noleidos') {
            $avisos = array_values(array_filter($avisos, function ($a) { return !$a['leido']; }));
        }
        return $this->vista('avisos/index', ['avisos' => $avisos, 'filtro' => $filtro]);
    }

    /** Consulta periódica desde app.js: devuelve el número de pendientes y los últimos. */
    public function json(): string
    {
        $this->requiereLogin();
        $m = new Aviso();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        return (string) json_encode([
            'pendientes' => $m->contarPendientes(Auth::id()),
            'avisos'     => array_map(function (array $a): array {
                return ['id' => (int) $a['id'], 'mensaje' => $a['mensaje'], 'codigo' => $a['codigo'],
                        'url' => $a['reparacion_id'] ? url('reparaciones/' . $a['reparacion_id']) : null, 'fecha' => fecha($a['creado_en'])];
            }, $m->pendientes(Auth::id())),
        ], JSON_UNESCAPED_UNICODE);
    }

    /** Marca como leído un aviso o todos. Si se llama por AJAX (campanita) responde JSON. */
    public function leer(string $id): string
    {
        $this->requiereLogin();
        $this->requiereCsrf();
        (new Aviso())->marcarLeido(Auth::id(), $id === 'todos' ? null : (int) $id);
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json; charset=utf-8');
            return (string) json_encode(['ok' => true, 'pendientes' => (new Aviso())->contarPendientes(Auth::id())]);
        }
        return $this->volver();
    }

    public function noLeido(string $id): string
    {
        $this->requiereLogin();
        $this->requiereCsrf();
        (new Aviso())->marcarNoLeido(Auth::id(), (int) $id);
        return $this->volver();
    }

    private function volver(): string
    {
        $volver = (string) $this->request->post('volver', '/avisos');
        return $this->redirigir(strpos($volver, '/') === 0 ? $volver : '/avisos');
    }
}
