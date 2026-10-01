<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Services\LogService;

final class EquipoController extends Controller
{
    private const TIPOS = ['Portátil', 'Sobremesa', 'Impresora', 'Monitor', 'Servidor', 'Otro'];

    public function crear(string $clienteId): string
    {
        $this->requierePermiso('clientes.editar');
        $cliente = (new Cliente())->buscar((int) $clienteId) ?? $this->noEncontrado('Cliente no encontrado');
        return $this->vista('equipos/formulario', ['cliente' => $cliente, 'equipo' => [], 'errores' => [], 'tipos' => self::TIPOS]);
    }

    public function guardar(string $clienteId): string
    {
        $this->requierePermiso('clientes.editar');
        $this->requiereCsrf();
        $cliente = (new Cliente())->buscar((int) $clienteId) ?? $this->noEncontrado('Cliente no encontrado');
        [$datos, $errores] = $this->validar();
        if ($errores) {
            return $this->vista('equipos/formulario', ['cliente' => $cliente, 'equipo' => $datos, 'errores' => $errores, 'tipos' => self::TIPOS]);
        }
        $datos['cliente_id'] = (int) $clienteId;
        $id = (new Equipo())->insertar($datos);
        LogService::registrar('equipo.alta', "Alta del equipo #$id para " . $cliente['nombre']);
        Session::flash('success', 'Equipo registrado.');
        return $this->redirigir("/equipos/$id");
    }

    public function ver(string $id): string
    {
        $this->requierePermiso('clientes.ver');
        $modelo = new Equipo();
        $equipo = $modelo->buscar((int) $id) ?? $this->noEncontrado('Equipo no encontrado');
        return $this->vista('equipos/ver', ['equipo' => $equipo, 'reparaciones' => $modelo->reparaciones((int) $id)]);
    }

    public function editar(string $id): string
    {
        $this->requierePermiso('clientes.editar');
        $equipo = (new Equipo())->buscar((int) $id) ?? $this->noEncontrado('Equipo no encontrado');
        $cliente = (new Cliente())->buscar((int) $equipo['cliente_id']);
        return $this->vista('equipos/formulario', ['cliente' => $cliente, 'equipo' => $equipo, 'errores' => [], 'tipos' => self::TIPOS]);
    }

    public function actualizar(string $id): string
    {
        $this->requierePermiso('clientes.editar');
        $this->requiereCsrf();
        $modelo = new Equipo();
        $equipo = $modelo->buscar((int) $id) ?? $this->noEncontrado('Equipo no encontrado');
        [$datos, $errores] = $this->validar((int) $id);
        if ($errores) {
            $cliente = (new Cliente())->buscar((int) $equipo['cliente_id']);
            return $this->vista('equipos/formulario', ['cliente' => $cliente, 'equipo' => $datos + ['id' => $id], 'errores' => $errores, 'tipos' => self::TIPOS]);
        }
        $modelo->actualizar((int) $id, $datos);
        Session::flash('success', 'Equipo actualizado.');
        return $this->redirigir("/equipos/$id");
    }

    private function validar(?int $excluirId = null): array
    {
        $r = $this->request;
        $datos = [
            'tipo'          => (string) $r->post('tipo', ''),
            'marca'         => $r->post('marca') ?: null,
            'modelo'        => $r->post('modelo') ?: null,
            'num_serie'     => $r->post('num_serie') ?: null,
            'observaciones' => $r->post('observaciones') ?: null,
        ];
        $errores = [];
        if (!in_array($datos['tipo'], self::TIPOS, true)) {
            $errores['tipo'] = 'Selecciona un tipo de equipo.';
        }
        if ($datos['num_serie'] !== null && (new Equipo())->existeNumSerie($datos['num_serie'], $excluirId)) {
            $errores['num_serie'] = 'Ya existe un equipo con ese número de serie. Comprueba que no esté duplicado.';
        }
        return [$datos, $errores];
    }
}
